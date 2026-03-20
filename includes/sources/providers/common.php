<?php
defined('ABSPATH') or die('No script kiddies please!');

/**
 * Utilitários comuns para todos os providers de source
 * Baseado no padrão estabelecido pelo RSS source
 */
class ci9aip_Provider_Common {
    
    /**
     * Parse URLs do campo textarea, lidando com diferentes separadores
     * Reaproveitado do RSS source
     */
    public static function parse_urls_from_text($url_text) {
        if (empty($url_text)) {
            return [];
        }

        $urls = [];
        
        $separators = ["\n", "\r\n", "\r", ";", ","];
        
        foreach ($separators as $separator) {
            $urls = array_filter(array_map('trim', explode($separator, $url_text)));
            $urls = array_values(array_filter($urls, function($url) {
                return !empty($url) && filter_var($url, FILTER_VALIDATE_URL);
            }));
            
            if (!empty($urls)) {
                break;
            }
        }
        
        if (empty($urls)) {
            $urls = array_filter(array_map('trim', explode(' ', $url_text)));
            $urls = array_values(array_filter($urls, function($url) {
                return !empty($url) && filter_var($url, FILTER_VALIDATE_URL);
            }));
        }
        
        return $urls;
    }
    
    /**
     * HTTP GET com retry e timeout configurável
     */
    public static function http_get_with_retry($url, $timeout = 15, $max_retries = 2) {
        $attempt = 0;
        $last_error = null;
        
        while ($attempt < $max_retries) {
            $attempt++;
            
            try {
                $response = wp_remote_get($url, [
                    'timeout' => $timeout,
                    'sslverify' => true
                ]);
                
                if (is_wp_error($response)) {
                    $last_error = $response;
                    
                    if (strpos($response->get_error_message(), 'timeout') !== false) {
                        if ($attempt < $max_retries) {
                            sleep(2);
                            continue;
                        }
                    }
                    
                    return $response;
                }
                
                $body = wp_remote_retrieve_body($response);
                if (!empty($body)) {
                    return $body;
                }
                
                $last_error = new WP_Error('empty_response', 'Resposta vazia da URL: ' . $url);
                
            } catch (Exception $e) {
                $last_error = new WP_Error('exception', 'Exception on attempt ' . $attempt . ': ' . $e->getMessage());
                
                if ($attempt < $max_retries) {
                    sleep(2);
                    continue;
                }
            }
        }
        
        return $last_error;
    }
    
    /**
     * Remove itens duplicados baseado em título e conteúdo
     * Reaproveitado do RSS source
     */
    public static function remove_duplicate_items($items) {
        if (empty($items) || !is_array($items)) {
            return [];
        }

        $seen = [];
        $unique_items = [];
        
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            
            $key = $item['id'] ?? md5($item['title'] ?? $item['content'] ?? microtime(true));
            
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique_items[] = $item;
            }
        }
        
        return $unique_items;
    }
    
    /**
     * Limita itens por URL baseado em feed_url
     */
    public static function apply_items_limit($items, $max_items_per_url, $feed_url) {
        if ($max_items_per_url <= 0 || empty($items)) {
            return $items;
        }
        
        if (count($items) > $max_items_per_url) {
            $items = array_slice($items, 0, $max_items_per_url);
        }
        
        return $items;
    }
    
    /**
     * Cria item de estatísticas
     */
    public static function build_stats_item($success_count, $total_count, $items_count, $source_type) {
        return [
            'id' => 'stats_' . $source_type . '_' . time(),
            'title' => 'Estatísticas: ' . $success_count . '/' . $total_count . ' sources processados',
            'content' => 'Total de itens válidos: ' . $items_count,
            'excerpt' => 'Stats: ' . $success_count . '/' . $total_count . ' sources, ' . $items_count . ' itens',
            'image_url' => '',
            'source_link' => '',
            'feed_url' => $source_type,
            'is_stats' => true
        ];
    }
    
    /**
     * Cria item de erro consolidado
     */
    public static function build_error_item($errors, $source_type) {
        if (empty($errors)) {
            return null;
        }
        
        $error_message = is_array($errors) ? implode('; ', $errors) : $errors;
        
        return [
            'id' => 'error_' . $source_type . '_' . time(),
            'title' => 'Erro em ' . $source_type,
            'content' => $error_message,
            'excerpt' => 'Erro: ' . substr($error_message, 0, 100),
            'image_url' => '',
            'source_link' => '',
            'feed_url' => $source_type,
            'is_error' => true
        ];
    }
    
    /**
     * Agrupa erros similares para melhor apresentação
     * Reaproveitado do RSS source
     */
    public static function group_similar_errors($errors) {
        $grouped = [];
        $error_types = [
            '404' => [],
            'timeout' => [],
            'ssl' => [],
            'other' => []
        ];
        
        foreach ($errors as $error) {
            if (strpos($error, '404') !== false) {
                $error_types['404'][] = $error;
            } elseif (strpos($error, 'timeout') !== false || strpos($error, 'timed out') !== false) {
                $error_types['timeout'][] = $error;
            } elseif (strpos($error, 'SSL') !== false || strpos($error, 'certificate') !== false) {
                $error_types['ssl'][] = $error;
            } else {
                $error_types['other'][] = $error;
            }
        }
        
        // Adiciona grupos de erros de forma simplificada
        if (!empty($error_types['404'])) {
            $grouped[] = '<strong>URLs não encontradas (404):</strong> ' . count($error_types['404']) . ' URL(s)';
        }
        
        if (!empty($error_types['timeout'])) {
            $grouped[] = '<strong>URLs com timeout:</strong> ' . count($error_types['timeout']) . ' URL(s)';
        }
        
        if (!empty($error_types['ssl'])) {
            $grouped[] = '<strong>Problemas de SSL:</strong> ' . count($error_types['ssl']) . ' URL(s)';
        }
        
        if (!empty($error_types['other'])) {
            $grouped[] = '<strong>Outros erros:</strong> ' . count($error_types['other']) . ' URL(s)';
        }
        
        return $grouped;
    }
    
    /**
     * Gera resumo dos erros para exibição
     * Reaproveitado do RSS source
     */
    public static function generate_error_summary($errors) {
        $summary = [];
        
        // Conta tipos de erro
        $error_counts = [
            '404' => 0,
            'timeout' => 0,
            'ssl' => 0,
            'other' => 0
        ];
        
        foreach ($errors as $error) {
            if (strpos($error, '404') !== false) {
                $error_counts['404']++;
            } elseif (strpos($error, 'timeout') !== false || strpos($error, 'timed out') !== false) {
                $error_counts['timeout']++;
            } elseif (strpos($error, 'SSL') !== false || strpos($error, 'certificate') !== false) {
                $error_counts['ssl']++;
            } else {
                $error_counts['other']++;
            }
        }
        
        // Cria resumo conciso
        if ($error_counts['404'] > 0) {
            $summary[] = $error_counts['404'] . ' URL(s) não encontrada(s)';
        }
        if ($error_counts['timeout'] > 0) {
            $summary[] = $error_counts['timeout'] . ' URL(s) com timeout';
        }
        if ($error_counts['ssl'] > 0) {
            $summary[] = $error_counts['ssl'] . ' URL(s) com problema SSL';
        }
        if ($error_counts['other'] > 0) {
            $summary[] = $error_counts['other'] . ' outro(s) erro(s)';
        }
        
        return implode(', ', $summary);
    }
    
    /**
     * Extrai URLs falhadas dos erros
     * Reaproveitado do RSS source
     */
    public static function extract_failed_urls_from_errors($errors) {
        $failed_urls = [];
        foreach ($errors as $error) {
            if (strpos($error, 'URL ') !== false) {
                $url_part = explode(':', $error)[1];
                $url_part = trim($url_part);
                if (filter_var($url_part, FILTER_VALIDATE_URL)) {
                    $failed_urls[] = $url_part;
                }
            }
        }
        return array_unique($failed_urls);
    }
    

    
    /**
     * Normaliza item para formato padrão
     */
    public static function normalize_item($item, $feed_url, $source_url) {
        $normalized = [
            'id' => $item['id'] ?? md5($item['title'] ?? $item['content'] ?? microtime(true)),
            'title' => wp_strip_all_tags($item['title'] ?? 'Sem título'),
            'content' => $item['content'] ?? 'Conteúdo não disponível',
            'excerpt' => wp_strip_all_tags($item['excerpt'] ?? ''),
            'image_url' => $item['image_url'] ?? '',
            'source_link' => $item['source_link'] ?? $source_url,
            'feed_url' => $feed_url
        ];
        
        if (empty($normalized['excerpt']) && !empty($normalized['content'])) {
            $normalized['excerpt'] = wp_trim_words(wp_strip_all_tags($normalized['content']), 20);
        }
        
        return $normalized;
    }

    /**
     * Limita a quantidade de itens por URL (com base em feed_url) para cenários agregados.
     * Mantém no máximo $max_items por feed_url, preservando a ordem original.
     */
    public static function limit_items_per_url(array $items, int $max_items = 10) : array {
        if ($max_items <= 0 || empty($items)) {
            return $items;
        }
        $counts = [];
        $result = [];
        foreach ($items as $it) {
            if (!is_array($it)) { continue; }
            $url = isset($it['feed_url']) ? (string)$it['feed_url'] : 'unknown';
            $counts[$url] = ($counts[$url] ?? 0);
            if ($counts[$url] < $max_items) {
                $result[] = $it;
                $counts[$url]++;
            }
        }
        return $result;
    }
}
