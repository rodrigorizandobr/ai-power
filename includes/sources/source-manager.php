<?php
defined('ABSPATH') or die('No script kiddies please!');

// Definir constantes necessárias se não existirem
if (!defined('ci9aip_SOURCES_DIR')) {
    define('ci9aip_SOURCES_DIR', plugin_dir_path(__FILE__));
}

if (!defined('ci9aip_CPT_AI_SOURCE')) {
    define('ci9aip_CPT_AI_SOURCE', 'aip_source');
}

if (!defined('ci9aip_CPT_AI_PROMPT')) {
    define('ci9aip_CPT_AI_PROMPT', 'aip_prompt');
}

if (!defined('ci9aip_AI_PROMPTS_DIR')) {
    define('ci9aip_AI_PROMPTS_DIR', plugin_dir_path(dirname(__FILE__)) . 'ai-prompts/');
}

// Adiciona funções do WordPress se não existirem (para análise estática)
if (!function_exists('set_post_format')) {
    function set_post_format($post_id, $format) {
        return false;
    }
}

if (!function_exists('ci9aip_set_post_thumbnail')) {
    function ci9aip_set_post_thumbnail($post_id, $thumbnail_id) {
        return false;
    }
}

if (!function_exists('ci9aip_wp_remote_head')) {
    function ci9aip_wp_remote_head($url, $args = array()) {
        return array();
    }
}

if (!function_exists('get_the_title')) {
    function get_the_title($post_id = 0) {
        return '';
    }
}

if (!function_exists('sanitize_title')) {
    function sanitize_title($title, $fallback_title = '', $context = 'save') {
        return $title;
    }
}

if (!function_exists('ci9aip_media_handle_sideload')) {
    function ci9aip_media_handle_sideload($file_array, $post_id, $desc = null, $post_data = array()) {
        return 0;
    }
}

if (!class_exists('WP_Error')) {
    class WP_Error {
        public function __construct($code = '', $message = '', $data = '') {
            $this->code = $code;
            $this->message = $message;
            $this->data = $data;
        }
    }
}

require_once ci9aip_SOURCES_DIR . 'source-interface.php';
require_once ci9aip_SOURCES_DIR . 'providers/common.php';
// OpenAI Assistant Manager removido - usando apenas chat/completions

class ci9aip_Source_Manager {

    private $providers = [];

    public function __construct() {
        // Registra providers existentes de forma condicional
        $this->providers = [];
        if (function_exists('ci9aip_log')) { ci9aip_log('Source Manager inicializado'); }
        $this->maybeRegister('rss', 'ci9aip_Rss_Source', 'providers/rss-source.php');
        $this->maybeRegister('google_news', 'ci9aip_Google_News_Source', 'providers/google-news.php');
        $this->maybeRegister('bing_news', 'ci9aip_Bing_News_Source', 'providers/bing-news.php');
        $this->maybeRegister('page', 'ci9aip_Page_Source', 'providers/page.php');
        $this->maybeRegister('reddit', 'ci9aip_Reddit_Source', 'providers/reddit.php');
        $this->maybeRegister('reddit_search', 'ci9aip_Reddit_Search_Source', 'providers/reddit-search.php');
        $this->maybeRegister('medium_search', 'ci9aip_Medium_Search_Source', 'providers/medium-search.php');
        $this->maybeRegister('medium_user', 'ci9aip_Medium_User_Source', 'providers/medium-user.php');
        $this->maybeRegister('nytimes', 'ci9aip_NYTimes_Source', 'providers/nytimes.php');
        $this->maybeRegister('bbc_news', 'ci9aip_BBC_News_Source', 'providers/bbc-news.php');
        $this->maybeRegister('youtube', 'ci9aip_Youtube_Source', 'providers/youtube.php');
        $this->maybeRegister('vimeo', 'ci9aip_Vimeo_Source', 'providers/vimeo.php');
        $this->maybeRegister('dailymotion', 'ci9aip_Dailymotion_Source', 'providers/dailymotion.php');
        $this->maybeRegister('soundcloud', 'ci9aip_Soundcloud_Source', 'providers/soundcloud.php');
        $this->maybeRegister('itunes', 'ci9aip_Itunes_Source', 'providers/itunes.php');
        $this->maybeRegister('flickr', 'ci9aip_Flickr_Source', 'providers/flickr.php');
        // craigslist removido
        // spintax removido
        // $this->maybeRegister('stubs', 'ci9aip_Stubs_Source', 'providers/stubs.php');
    }

    private function maybeRegister($key, $className, $relativePath) {
        if (!class_exists($className)) {
            $path = ci9aip_SOURCES_DIR . $relativePath;
            if (file_exists($path)) {
                require_once $path;
            }
        }
        if (class_exists($className)) {
            $this->providers[$key] = new $className();
        } else {
            // log removido
        }
    }



    public function run_source($source_post) {
        $start_time = microtime(true);
        $type = get_post_meta($source_post->ID, 'ci9aip_source_type', true) ?: 'rss';
        
        if (!isset($this->providers[$type])) {
            $error_msg = 'Provider não encontrado: ' . $type;
            ci9aip_create_source_log(
                $source_post->ID,
                'execution',
                'error',
                $error_msg,
                'Provider ' . $type . ' não encontrado',
                0,
                0
            );
            return new WP_Error('provider_not_found', $error_msg);
        }

        try {
            // Log source execution start with detailed context
        $execution_id = uniqid('src_', true);
        if (function_exists('ci9aip_log_source')) {
            ci9aip_log_source('start', [
                'source_id' => $source_post->ID,
                'source_title' => $source_post->post_title,
                'provider_type' => $type,
                'execution_id' => $execution_id
            ]);
        }
            // Busca itens do source
            // Log provider fetch start
            if (function_exists('ci9aip_log_source')) {
                ci9aip_log_source('fetch_start', [
                    'source_id' => $source_post->ID,
                    'provider_type' => $type,
                    'execution_id' => $execution_id,
                    'url' => get_post_meta($source_post->ID, 'ci9aip_source_url', true)
                ]);
            }
            $items = $this->providers[$type]->fetch_items($source_post);
            
            if (empty($items)) {
                // Log when no items found
        if (function_exists('ci9aip_log_source')) {
            ci9aip_log_source('fetch_end', [
                'source_id' => $source_post->ID,
                'provider_type' => $type,
                'execution_id' => $execution_id,
                'items_found' => 0,
                'status' => 'no_items'
            ]);
        }
                $error_msg = 'Nenhum item encontrado para este source';
                ci9aip_create_source_log(
                    $source_post->ID,
                    'execution',
                    'warning',
                    $error_msg,
                    'Source não retornou itens',
                    0,
                    microtime(true) - $start_time
                );
                return ['created' => 0, 'posts' => []];
            }

            // Filtra itens de erro e normais
            $error_items = [];
            $normal_items = [];
            
            foreach ($items as $item) {
                if (isset($item['is_error']) && $item['is_error']) {
                    $error_items[] = $item;
                } else {
                    $normal_items[] = $item;
                }
            }

            // Log de estatísticas
            
            
            if (!empty($error_items)) {
                $error_details = [];
                foreach ($error_items as $error_item) {
                    if (isset($error_item['errors']) && is_array($error_item['errors'])) {
                        $error_details = array_merge($error_details, $error_item['errors']);
                    }
                }
                
            }

            $ai_mode = get_post_meta($source_post->ID, 'ci9aip_ai_mode', true) ?: (get_post_meta($source_post->ID, 'ci9aip_use_ai', true) ? 'per_item' : 'none');
            $ai_prompt_id = (int) get_post_meta($source_post->ID, 'ci9aip_ai_prompt_id', true);
            if (function_exists('aip_log')) { aip_log('Run source: modo IA', ['source_id' => $source_post->ID, 'ai_mode' => $ai_mode, 'ai_prompt_id' => $ai_prompt_id]); }
            
            $posts_created = 0;
            $errors = [];
            $created_posts = []; // Array para armazenar informações dos posts criados
            $posts_without_image = 0; // Contador de posts sem imagem
            $image_generation_warnings = []; // Warnings sobre falhas de imagem

            // Processa itens normais
            if (!empty($normal_items)) {
                if ($ai_mode === 'aggregate' && $ai_prompt_id) {
                    if (function_exists('aip_log')) { aip_log('Modo agregado', ['items' => count($normal_items)]); }
                    // Modo agregado
                    // Obtém o limite de itens por URL do source
                    $max_items_per_url = (int) get_post_meta($source_post->ID, 'ci9aip_source_max_items', true) ?: 10;
                    $items_trimmed = $this->trim_items_for_aggregate($normal_items, $max_items_per_url, 'source-' . $source_post->ID);
                    $aggregate_payload = [ 'total_items' => count($items_trimmed), 'items' => $items_trimmed ];
                    
                    // Envia apenas os dados para o AI Prompt processar
                    $input_text = "SOURCES:\n" . wp_json_encode($aggregate_payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                    if (function_exists('aip_log')) { aip_log('Aggregate payload pronto', ['items' => $aggregate_payload['total_items']]); }
                    
                    
                    $prompt_post = get_post($ai_prompt_id);
                    if ($prompt_post) {
                        require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
                        $parsed = ci9aip_Agent_Pipeline::run_pipeline($prompt_post, '', $input_text, null, true); // generate_image = true para publicação
                        if (function_exists('aip_log')) { aip_log('Aggregate IA retorno', ['ok' => !is_wp_error($parsed)]); }
                        if (is_wp_error($parsed)) {
                            $errors[] = 'Falha no modo agregado: ' . $parsed->get_error_message();
                        } else {
                            $post_id = $this->create_aggregate_post($parsed, $source_post, $ai_prompt_id, $normal_items);
                            if (is_wp_error($post_id)) {
                                $errors[] = 'Error creating aggregated post: ' . $post_id->get_error_message();
                            } else {
                                // Atualiza o número correto de itens (após limite aplicado)
                                update_post_meta($post_id, 'ci9aip_total_items', count($items_trimmed));
                                $posts_created++;
                                
                                // Verifica se o post tem imagem
                                $has_featured_image = has_post_thumbnail($post_id);
                                if (!$has_featured_image && !empty($parsed['image_prompt'])) {
                                    $posts_without_image++;
                                    $image_generation_warnings[] = 'Post agregado criado sem imagem em destaque';
                                }
                                
                                // Adiciona informações do post criado
                                $created_posts[] = $this->get_post_info($post_id);
                            }
                        }
                    }
                } else {
                    // Modo individual
                    foreach ($normal_items as $item) {
                        try {
                            $ai_prompt_id_to_use = ($ai_mode === 'per_item') ? $ai_prompt_id : null;
                            $post_id = $this->create_post_from_item($item, $source_post, $ai_prompt_id_to_use);
                            
                            if (is_wp_error($post_id)) {
                                if (function_exists('aip_log')) { aip_log('Erro criando post', ['error' => $post_id->get_error_message()]); }
                                $errors[] = 'Error creating post: ' . $post_id->get_error_message();
                            } else {
                                $posts_created++;
                                if (function_exists('aip_log')) { aip_log('Post criado', ['post_id' => $post_id]); }
                                
                                // Verifica se o post tem imagem (apenas se deveria ter)
                                if ($ai_prompt_id_to_use) {
                                    $has_featured_image = has_post_thumbnail($post_id);
                                    if (!$has_featured_image) {
                                        $posts_without_image++;
                                        $image_generation_warnings[] = 'Post "' . substr($item['title'], 0, 50) . '" criado sem imagem em destaque';
                                    }
                                }
                                
                                // Adiciona informações do post criado
                                $created_posts[] = $this->get_post_info($post_id);
                            }
                        } catch (Exception $e) {
                            $errors[] = 'Exception creating post: ' . $e->getMessage();
                        }
                    }
                }
            }
            
            $execution_time = microtime(true) - $start_time;
            
            // Success log
            $success_msg = sprintf(
                'Source executed successfully. %d posts created in %.2f seconds.',
                $posts_created,
                $execution_time
            );
            
            if (!empty($errors)) {
                $success_msg .= ' Erros: ' . implode('; ', $errors);
            }
            
            if (!empty($error_items)) {
                $success_msg .= ' RSS errors: ' . count($error_items) . ' feeds com problemas';
            }
            
            if (!empty($image_generation_warnings)) {
                $success_msg .= ' Imagem warnings: ' . count($image_generation_warnings) . ' posts criados sem imagem em destaque';
            }
            
            $this->log($source_post->ID, $success_msg);
            if (function_exists('aip_log')) { aip_log('Run source completed', ['source_id' => $source_post->ID, 'created' => $posts_created]); }
            
            // Cria log estruturado
            $log_details = '';
            if (!empty($errors)) {
                $log_details .= "Erros encontrados:\n" . implode("\n", $errors) . "\n\n";
            }
            
            if (!empty($error_items)) {
                $log_details .= "Erros de RSS:\n";
                foreach ($error_items as $error_item) {
                    if (isset($error_item['errors']) && is_array($error_item['errors'])) {
                        $log_details .= "- " . implode("; ", $error_item['errors']) . "\n";
                    }
                }
            }
            
            ci9aip_create_source_log(
                $source_post->ID,
                'execution',
                empty($errors) ? 'success' : 'warning',
                $success_msg,
                $log_details,
                $posts_created,
                $execution_time
            );
            
            $return_data = [
                'created' => $posts_created, 
                'posts' => $created_posts,
                'posts_without_image' => $posts_without_image,
                'image_warnings' => $image_generation_warnings,
                'has_warnings' => !empty($image_generation_warnings),
                'stats' => [
                    'successful_sources' => count($normal_items),
                    'failed_sources' => count($error_items),
                    'valid_items' => count($normal_items),
                    'failed_urls' => $this->extract_failed_urls($error_items)
                ]
            ];
            
            
            
            return $return_data;
            
        } catch (Exception $e) {
            $execution_time = microtime(true) - $start_time;
            $error_msg = 'Exception during execution: ' . $e->getMessage();
            
            $this->log($source_post->ID, $error_msg);
            
            ci9aip_create_source_log(
                $source_post->ID,
                'execution',
                'error',
                $error_msg,
                $e->getTraceAsString(),
                0,
                $execution_time
            );
            
            if (function_exists('aip_log')) { aip_log('Exception in run_source', ['source_id' => $source_post->ID, 'error' => $e->getMessage()]); }
            return new WP_Error('execution_exception', $error_msg);
        }
    }

    /**
     * Fetch items from a source (for use by AI Prompts)
     */
    public function fetch_items_from_source($source_post) {
        $type = get_post_meta($source_post->ID, 'ci9aip_source_type', true) ?: 'rss';

        if (!isset($this->providers[$type])) {
            return new WP_Error('provider_not_found', 'Provider não encontrado: ' . $type);
        }

        if (function_exists('aip_log')) { aip_log('Fetching items from provider for AI Prompt', ['type' => $type, 'source_id' => $source_post->ID]); }
        $items = $this->providers[$type]->fetch_items($source_post);
        
        if (empty($items)) {
            return [];
        }
        
        // Mapear source_link para url para compatibilidade com format_sources_data
        $mapped_items = [];
        foreach ($items as $item) {
            if (is_array($item)) {
                // Adiciona url se não existir, usando source_link
                if (!isset($item['url']) && isset($item['source_link'])) {
                    $item['url'] = $item['source_link'];
                }
                $mapped_items[] = $item;
            } else {
                $mapped_items[] = $item;
            }
        }
        
        return $mapped_items;
    }

    public function preview_source($source_post) {
        $type = get_post_meta($source_post->ID, 'ci9aip_source_type', true) ?: 'rss';

        if (!isset($this->providers[$type])) {
            return new WP_Error('provider_not_found', 'Provider não encontrado: ' . $type);
        }

        $start_time = microtime(true);
        if (function_exists('aip_log')) { aip_log('Preview busca itens no provider', ['type' => $type]); }
        $items = $this->providers[$type]->fetch_items($source_post);
        
        // Se não há itens, retorna erro
        if (empty($items)) {
            $err = new WP_Error('no_items', 'Nenhum item encontrado para este source');
            if (function_exists('ci9aip_create_source_log')) {
                ci9aip_create_source_log(
                    $source_post->ID,
                    'execution',
                    'warning',
                    'Preview: nenhum item encontrado',
                    '',
                    0,
                    microtime(true) - $start_time
                );
            }
            return $err;
        }

        // Sources preview only shows raw data - no AI processing
        $preview = [];
        
        // Filtra itens de erro para exibição especial
        $error_items = [];
        $normal_items = [];
        $stats_item = null;
        
        foreach ($items as $item) {
            if (isset($item['is_error']) && $item['is_error']) {
                $error_items[] = $item;
            } elseif (isset($item['is_stats']) && $item['is_stats']) {
                $stats_item = $item;
            } else {
                $normal_items[] = $item;
            }
        }

        if (function_exists('aip_log')) { aip_log('Preview source: raw data only', ['source_id' => $source_post->ID, 'normal_items' => count($normal_items), 'errors' => count($error_items)]); }

        // Adiciona estatísticas sempre (já vem do provider)
        if ($stats_item) {
            // Adiciona URLs falhadas às estatísticas
            $failed_urls = $this->extract_failed_urls($error_items);
            $stats_item['failed_urls'] = $failed_urls;
            $preview[] = $stats_item;
        }

        // Add all normal items as raw data preview
        foreach ($normal_items as $item) {
            $preview[] = [
                'title' => $item['title'] ?? 'No title',
                'url' => $item['source_link'] ?? $item['url'] ?? '',
                'content' => !empty($item['content']) ? substr(wp_strip_all_tags($item['content']), 0, 200) . '...' : 'No content',
                'excerpt' => $item['excerpt'] ?? '',
                'date' => $item['date'] ?? '',
                'author' => $item['author'] ?? '',
                'category' => $item['category'] ?? '',
                'image_url' => $item['image_url'] ?? '',
                'source_type' => get_post_meta($source_post->ID, 'ci9aip_source_type', true),
                'is_raw_data' => true
            ];
        }

        // Add error items for debugging
        foreach ($error_items as $error_item) {
            $preview[] = [
                'title' => '❌ Error: ' . ($error_item['title'] ?? 'Unknown error'),
                'content' => $error_item['error'] ?? 'Unknown error',
                'is_error' => true
            ];
        }

        // Salva log de preview
        if (function_exists('ci9aip_create_source_log')) {
            $exec_time = microtime(true) - $start_time;
            $msg = 'Preview executado (raw data). Itens válidos: ' . count($normal_items) . ', erros: ' . count($error_items);
            ci9aip_create_source_log($source_post->ID, 'execution', 'success', $msg, '', 0, $exec_time);
        }

        return $preview;
    }

    // ORPHANED CODE REMOVED - the following code was part of AI processing
    // which was removed from preview_source function
    private function preview_source_old_code_removed() {
        // This function contains the old AI processing code that was removed
        // keeping it here for reference in case it's needed elsewhere
        /*
            if ($prompt_post) {
                $parsed = $this->call_ai_with_input_and_parse($prompt_post, $input_text);
                if (is_wp_error($parsed)) {
                    $preview[] = [ 'error' => $parsed->get_error_message(), 'title' => '(Agregado)' ];
                } else {
                    // Para preview, não gera imagem, apenas mostra o image_prompt
                    $item_preview = [
                        'title' => sanitize_text_field($parsed['title'] ?? ''),
                        'excerpt' => sanitize_textarea_field($parsed['excerpt'] ?? ''),
                        'content' => $parsed['content'] ?? '',
                        'image_prompt' => $parsed['image_prompt'] ?? '',
                        'image_url' => '', // Não gera imagem no preview
                        'tags' => (isset($parsed['tags']) && is_array($parsed['tags'])) ? array_values(array_filter($parsed['tags'])) : [],
                        'is_aggregate' => true,
                        'source_items_count' => count($normal_items)
                    ];
                    $preview[] = $item_preview;
                    $result_preview = $item_preview;
                }
            }
        } else {
            foreach ($normal_items as $item) {
                $item_preview = $item;
                if ($ai_mode === 'per_item' && $ai_prompt_id) {
                    $rewritten = $this->rewrite_with_ai($item, $ai_prompt_id);
                    if (!is_wp_error($rewritten) && is_array($rewritten) && !empty($rewritten['content'])) {
                        // Para preview, não gera imagem, apenas mostra o image_prompt
                        $item_preview['before'] = [
                            'title' => $item['title'] ?? '',
                            'excerpt' => $item['excerpt'] ?? '',
                            'content' => $item['content'] ?? '',
                        ];
                        $item_preview['title'] = sanitize_text_field($rewritten['title'] ?? ($item['title'] ?? ''));
                        $item_preview['excerpt'] = sanitize_textarea_field($rewritten['excerpt'] ?? ($item['excerpt'] ?? ''));
                        $item_preview['content'] = $rewritten['content'] ?? ($item['content'] ?? '');
                        $item_preview['image_prompt'] = $rewritten['image_prompt'] ?? '';
                        $item_preview['tags'] = (isset($rewritten['tags']) && is_array($rewritten['tags'])) ? array_values(array_filter($rewritten['tags'])) : [];
                        $item_preview['image_url'] = ''; // Não gera imagem no preview
                        $result_preview = $item_preview;
                    } else {
                        $err = is_wp_error($rewritten) ? $rewritten->get_error_message() : 'IA não retornou conteúdo válido';
                        $item_preview['error'] = $err;
                        // Não sobrescreve com original
                    }
                }
                $preview[] = $item_preview;
            }
        */
    }

    private function was_already_imported($source_id, $item_id) {
        $query = new WP_Query([
            'post_type' => 'any',
            'post_status' => 'any',
            'meta_query' => [
                'relation' => 'AND',
                [
                    'key' => '_ci9aip_source_id',
                    'value' => (string)$source_id,
                ],
                [
                    'key' => '_ci9aip_source_item_id',
                    'value' => (string)$item_id,
                ],
            ],
            'fields' => 'ids',
            'posts_per_page' => 1,
            'no_found_rows' => true,
        ]);
        $found = $query->have_posts();
        wp_reset_postdata();
        return $found;
    }

    private function create_post_from_item($item, $source_post, $ai_prompt_id = null) {
        $post_type = 'post';
        $status = get_post_meta($source_post->ID, 'ci9aip_source_status', true) ?: 'draft';
        $category = get_post_meta($source_post->ID, 'ci9aip_source_category', true);
        
        $title = $item['title'] ?? '';
        $content = $item['content'] ?? '';
        $excerpt = $item['excerpt'] ?? '';
        $parsed = null; // Inicializa como null
        
        // Se tem AI Prompt, processa o conteúdo
        if ($ai_prompt_id) {
            $parsed = $this->rewrite_with_ai($item, $ai_prompt_id);
            if (is_wp_error($parsed)) {
                return $parsed;
            }
            
            // Exige conteúdo válido vindo da IA para evitar republicar o texto original
            if (!is_array($parsed) || empty($parsed['content'])) {
                return new WP_Error('ai_empty_content', 'IA não retornou conteúdo válido para publicação');
            }
            
            $title = $parsed['title'] ?? $title;
            $content = $parsed['content'] ?? $content;
            $excerpt = $parsed['excerpt'] ?? $excerpt;
        }
        
        // Autor: respeita o autor definido no AI Prompt associado (quando existir)
        $author_id = 0;
        if (!empty($ai_prompt_id)) {
            $author_id = (int) get_post_meta((int) $ai_prompt_id, 'ci9aip_author_id', true);
        }

        $post_data = [
            'post_title' => sanitize_text_field($title),
            'post_content' => $content,
            'post_excerpt' => $excerpt,
            'post_status' => $status,
            'post_type' => $post_type,
            'post_author' => $author_id > 0 ? $author_id : get_current_user_id(),
        ];
        
        if ($category) {
            $post_data['post_category'] = [$category];
        }
        
        $post_id = wp_insert_post($post_data);
        
        if (is_wp_error($post_id)) {
            return $post_id;
        }
        // Define post format automaticamente conforme o tipo de source (quando suportado pelo tema)
        $this->maybe_set_post_format($post_id, $source_post);
        
        // Adiciona tags se fornecidas (apenas se $parsed existe)
        if ($parsed && !empty($parsed['tags']) && is_array($parsed['tags'])) {
            wp_set_post_tags($post_id, $parsed['tags']);
        }
        
        // Estratégia de imagem: prioriza source, fallback para IA
        $use_source_images = get_post_meta($source_post->ID, 'ci9aip_use_source_images', true) ?: '1';
        
        // Respeita opção de não gerar imagem no prompt
        $no_featured = ($ai_prompt_id && get_post_meta($ai_prompt_id, 'ci9aip_no_featured_image', true) === '1');

        // Verifica se deve gerar imagem baseado nos metadados do pipeline
        $should_generate_image = false;
        if ($parsed && isset($parsed['_pipeline_meta']['should_generate_image'])) {
            $should_generate_image = $parsed['_pipeline_meta']['should_generate_image'];
        }

        if ($use_source_images && !empty($item['image_url'])) {
            // Prioriza imagem do source
            $image_result = $this->set_featured_image_from_url($post_id, $item['image_url']);
            if (is_wp_error($image_result)) {
                // Fallback para IA se falhar e for o último agent
                if ($should_generate_image && !$no_featured && $parsed && !empty($parsed['image_prompt'])) {
                    $this->create_featured_image($post_id, $parsed['image_prompt'], $ai_prompt_id);
                }
            }
        } elseif ($should_generate_image && !$no_featured && $parsed && !empty($parsed['image_prompt'])) {
            // Gera com IA se não há imagem no source e for o último agent
            $image_result = $this->create_featured_image($post_id, $parsed['image_prompt'], $ai_prompt_id);
            if (is_wp_error($image_result)) {
                // Continua criando o post mesmo sem imagem
            }
        }
        
        // Adiciona meta do source
        update_post_meta($post_id, 'ci9aip_source_id', $source_post->ID);
        update_post_meta($post_id, 'ci9aip_source_link', $item['source_link'] ?? '');
        // Marca como criado pela IA (para o dashboard)
        update_post_meta($post_id, '_ai_power_created', '1');
        
        return $post_id;
    }

    /**
     * Cria um post agregado baseado em todos os itens do source
     */
    private function create_aggregate_post($parsed, $source_post, $ai_prompt_id, $items = []) {
        $post_type = 'post';
        $status = get_post_meta($source_post->ID, 'ci9aip_source_status', true) ?: 'draft';
        $category = get_post_meta($source_post->ID, 'ci9aip_source_category', true);

        // Autor do post agregado: respeita AI Prompt
        $author_id = 0;
        if (!empty($ai_prompt_id)) {
            $author_id = (int) get_post_meta((int) $ai_prompt_id, 'ci9aip_author_id', true);
        }
        
        $post_data = [
            'post_title' => sanitize_text_field($parsed['title'] ?? ''),
            'post_content' => $parsed['content'] ?? '',
            'post_excerpt' => $parsed['excerpt'] ?? '',
            'post_status' => $status,
            'post_type' => $post_type,
            'post_author' => $author_id > 0 ? $author_id : get_current_user_id(),
        ];
        
        if ($category) {
            $post_data['post_category'] = [$category];
        }
        
        $post_id = wp_insert_post($post_data);
        
        if (is_wp_error($post_id)) {
            return $post_id;
        }
        // Define post format automaticamente conforme o tipo de source (quando suportado pelo tema)
        $this->maybe_set_post_format($post_id, $source_post);
        
        // Adiciona tags se fornecidas
        if (!empty($parsed['tags']) && is_array($parsed['tags'])) {
            wp_set_post_tags($post_id, $parsed['tags']);
        }
        
        // Estratégia de imagem para post agregado
        $use_source_images = get_post_meta($source_post->ID, 'ci9aip_use_source_images', true) ?: '1';
        
        $no_featured = ($ai_prompt_id && get_post_meta($ai_prompt_id, 'ci9aip_no_featured_image', true) === '1');

        // Verifica se deve gerar imagem baseado nos metadados do pipeline
        $should_generate_image = false;
        if (isset($parsed['_pipeline_meta']['should_generate_image'])) {
            $should_generate_image = $parsed['_pipeline_meta']['should_generate_image'];
        }

        if ($use_source_images) {
            // Tenta usar imagens dos sources primeiro
            $image_result = $this->handle_aggregate_post_image($post_id, $source_post, $parsed, $ai_prompt_id);
            if (is_wp_error($image_result)) {
                // Fallback para IA se houver prompt disponível e for o último agent
                if ($should_generate_image && !$no_featured && !empty($parsed['image_prompt'])) {
                    $fallback_image = $this->create_featured_image($post_id, $parsed['image_prompt'], $ai_prompt_id);
                }
            }
        } elseif ($should_generate_image && !$no_featured && !empty($parsed['image_prompt'])) {
            // Gera com IA se não há imagem no source e for o último agent
            $image_result = $this->create_featured_image($post_id, $parsed['image_prompt'], $ai_prompt_id);
            if (is_wp_error($image_result)) {
            }
        }
        
        // Adiciona meta do source
        update_post_meta($post_id, 'ci9aip_source_id', $source_post->ID);
        update_post_meta($post_id, 'ci9aip_aggregate', 1);
        // Não usa $parsed['items'] pois $parsed vem da IA e não tem esse campo
        // O número de itens é passado como parâmetro separado
        update_post_meta($post_id, 'ci9aip_total_items', 0); // Será atualizado pelo caller
        // Marca como criado pela IA (para o dashboard)
        update_post_meta($post_id, '_ai_power_created', '1');
        
        return $post_id;
    }

    private function rewrite_with_ai($item, $ai_prompt_id) {
        $prompt_post = get_post($ai_prompt_id);
        if (!$prompt_post) return new WP_Error('invalid_prompt', 'Prompt inválido');

        $item_payload = [
            'title' => $item['title'] ?? '',
            'excerpt' => $item['excerpt'] ?? '',
            'content' => $item['content'] ?? '',
            'source_link' => $item['source_link'] ?? '',
            'image_url' => $item['image_url'] ?? '',
        ];
        $input_text = "SOURCES:\n" . wp_json_encode($item_payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

        // Usa o novo agent pipeline
        require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
        
        $max_attempts = 5;
        $last_error = '';
        $last_rate_limit_error = null;
        
        for ($attempt = 1; $attempt <= $max_attempts; $attempt++) {
            
            $result = ci9aip_Agent_Pipeline::run_pipeline($prompt_post, '', $input_text, null, false); // generate_image = false para rewrite individual
            
            if (is_wp_error($result)) {
                $error_code = $result->get_error_code();
                $last_error = $this->get_definitive_safe_string($result->get_error_message());
                
                // Tratamento especial para rate limits
                if ($error_code === 'rate_limit_exceeded') {
                    $last_rate_limit_error = $result;
                    $retry_after = $result->get_error_data('retry_after') ?: 5000;
                    
                    if ($attempt < $max_attempts) {
                        // Aguarda o tempo especificado + jitter para evitar thundering herd
                        $jitter = rand(100, 1000);
                        $wait_time = ($retry_after + $jitter) / 1000;
                        sleep($wait_time);
                        continue;
                    }
                } 
                // Tratamento especial para timeouts
                elseif (strpos($last_error, 'timeout') !== false || strpos($last_error, 'cURL error 28') !== false) {
                    
                    if ($attempt < $max_attempts) {
                        // Para timeouts, aguarda um pouco mais antes de tentar novamente
                        $wait_time = min(60 * $attempt, 300); // 60s, 120s, 180s, 240s, 300s
                        sleep($wait_time);
                        continue;
                    }
                } else {
                }
                
                // Para outros tipos de erro, continua para próxima tentativa
                if ($attempt < $max_attempts) {
                    continue;
                }
            }
            
            // If we got here, content was generated successfully
            if (!is_wp_error($result)) {
                return $result;
            }
            
            $last_error = $this->get_definitive_safe_string($result->get_error_message());
            
            // Proteção máxima - garante que last_error seja sempre uma string antes de qualquer uso
            $last_error = $this->get_definitive_safe_string($last_error);
            
            // Se a última tentativa foi rate limit, retorna erro específico
            if ($last_rate_limit_error) {
                $retry_after = $last_rate_limit_error->get_error_data('retry_after') ?: 5000;
                $wait_seconds = ceil($retry_after / 1000);
                $safe_last_error = $this->get_definitive_safe_string($last_error);
                
                return new WP_Error('rate_limit_final', 
                    "Rate limit atingido após {$max_attempts} tentativas. " .
                    "Aguarde {$wait_seconds} segundos e tente novamente. " .
                    "Último erro: " . $safe_last_error, [
                        'retry_after' => $retry_after,
                        'attempts' => $max_attempts,
                        'last_error' => $safe_last_error
                    ]
                );
            }
            
            return new WP_Error('ai_failed', 'Falha após 5 tentativas: ' . $this->get_definitive_safe_string($last_error));
        }
    }

    private function create_featured_image($post_id, $image_prompt, $ai_prompt_id = null) {
        if (empty($image_prompt)) {
            $image_prompt = $this->generate_fallback_image_prompt($post_id);
        }
        
        // Sistema de retry para geração de imagem
        $max_attempts = 5;
        $attempt = 1;
        $last_error = '';
        
        while ($attempt <= $max_attempts) {
            
            try {
                // Gera a imagem usando o prompt
                $image_url = $this->generate_image_from_prompt($image_prompt, $ai_prompt_id);
                
                if (is_wp_error($image_url)) {
                    $last_error = $this->get_definitive_safe_string($image_url->get_error_message());
                    if ($attempt < $max_attempts) {
                        $attempt++;
                        sleep(2); // Pausa de 2 segundos entre tentativas
                        continue;
                    }
                } else if (!empty($image_url)) {
                    // Success! Set the image as the post's featured image
                    $result = $this->set_featured_image($post_id, $image_url);
                    
                    if (is_wp_error($result)) {
                        $last_error = $this->get_definitive_safe_string($result->get_error_message());
                        if ($attempt < $max_attempts) {
                            $attempt++;
                            sleep(2);
                            continue;
                        }
                    } else {
                        return true;
                    }
                } else {
                    $last_error = 'API retornou URL vazia para a imagem';
                    
                    if ($attempt < $max_attempts) {
                        $attempt++;
                        sleep(2);
                        continue;
                    }
                }
            } catch (Exception $e) {
                $last_error = 'Exception: ' . $e->getMessage();
                
                if ($attempt < $max_attempts) {
                    $attempt++;
                    sleep(2);
                    continue;
                }
            }
            
            $attempt++;
        }
        
        // Todas as tentativas falharam - tenta prompts alternativos
        $fallback_prompts = $this->get_fallback_image_prompts($post_id);
        foreach ($fallback_prompts as $fallback_prompt) {
            $image_url = $this->generate_image_from_prompt($fallback_prompt, $ai_prompt_id);
            if (!is_wp_error($image_url) && !empty($image_url)) {
                $result = $this->set_featured_image($post_id, $image_url);
                if (!is_wp_error($result)) {
                    return true;
                }
            }
        }
        
        // Se chegou aqui, todas as tentativas falharam
        return new WP_Error('image_generation_failed', 'Falha na geração de imagem após todas as tentativas: ' . $this->get_definitive_safe_string($last_error));
    }
    
    /**
     * Gera um prompt de imagem alternativo baseado no título do post
     */
    private function generate_fallback_image_prompt($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return 'abstract digital art, technology, modern design';
        }
        
        $title = $post->post_title;
        $excerpt = $post->post_excerpt ?: substr(wp_strip_all_tags($post->post_content), 0, 200);
        
        // Extrai palavras-chave do título
        $keywords = $this->extract_keywords_from_text($title . ' ' . $excerpt);
        
        // Cria prompt alternativo
        $fallback_prompt = 'professional digital art, ' . implode(', ', $keywords) . ', modern design, high quality, detailed';
        
        return $fallback_prompt;
    }
    
    /**
     * Obtém lista de prompts alternativos para tentar
     */
    private function get_fallback_image_prompts($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return [
                'abstract digital art, technology, modern design',
                'professional business illustration, corporate style',
                'modern geometric design, technology theme'
            ];
        }
        
        $title = $post->post_title;
        $excerpt = $post->post_excerpt ?: substr(wp_strip_all_tags($post->post_content), 0, 200);
        $keywords = $this->extract_keywords_from_text($title . ' ' . $excerpt);
        
        $fallback_prompts = [];
        
        // Prompt baseado em palavras-chave
        if (!empty($keywords)) {
            $fallback_prompts[] = 'professional digital art, ' . implode(', ', $keywords) . ', modern design, high quality';
        }
        
        // Prompt baseado no tema geral
        if (strpos(strtolower($title . ' ' . $excerpt), 'ia') !== false || strpos(strtolower($title . ' ' . $excerpt), 'ai') !== false) {
            $fallback_prompts[] = 'artificial intelligence concept, digital art, futuristic design, technology theme, high quality';
        }
        
        if (strpos(strtolower($title . ' ' . $excerpt), 'tecnologia') !== false || strpos(strtolower($title . ' ' . $excerpt), 'tech') !== false) {
            $fallback_prompts[] = 'technology concept, digital innovation, modern design, professional illustration, high quality';
        }
        
        if (strpos(strtolower($title . ' ' . $excerpt), 'negócio') !== false || strpos(strtolower($title . ' ' . $excerpt), 'business') !== false) {
            $fallback_prompts[] = 'business concept, professional design, corporate style, modern illustration, high quality';
        }
        
        // Prompts genéricos como último recurso
        $fallback_prompts[] = 'abstract digital art, modern design, professional style, high quality';
        $fallback_prompts[] = 'geometric design, technology theme, clean illustration, high quality';
        $fallback_prompts[] = 'professional business illustration, modern corporate style, high quality';
        
        return array_unique($fallback_prompts);
    }
    
    /**
     * Extrai palavras-chave relevantes do texto
     */
    private function extract_keywords_from_text($text) {
        // Remove palavras comuns
        $stop_words = ['a', 'o', 'e', 'de', 'da', 'do', 'em', 'um', 'uma', 'para', 'com', 'não', 'na', 'no', 'se', 'que', 'por', 'mais', 'as', 'dos', 'como', 'mas', 'foi', 'ele', 'das', 'tem', 'à', 'seu', 'sua', 'ou', 'ser', 'quando', 'muito', 'há', 'nos', 'já', 'está', 'eu', 'também', 'só', 'pelo', 'pela', 'até', 'isso', 'ela', 'entre', 'era', 'depois', 'sem', 'mesmo', 'aos', 'ter', 'seus', 'suas', 'minha', 'têm', 'naquela', 'nem', 'eu', 'também', 'só', 'pelo', 'pela', 'até', 'isso', 'ela', 'entre', 'era', 'depois', 'sem', 'mesmo', 'aos', 'ter', 'seus', 'suas', 'minha', 'têm', 'naquela', 'nem'];
        
        // Limpa o texto
        $text = strtolower($text);
        $text = preg_replace('/[^\w\s]/', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        
        // Divide em palavras
        $words = explode(' ', trim($text));
        
        // Filtra palavras relevantes
        $keywords = [];
        foreach ($words as $word) {
            $word = trim($word);
            if (strlen($word) > 2 && !in_array($word, $stop_words) && !is_numeric($word)) {
                $keywords[] = $word;
            }
        }
        
        // Retorna até 5 palavras mais relevantes
        return array_slice(array_unique($keywords), 0, 5);
    }

    private function generate_image_from_prompt($image_prompt, $ai_prompt_id = null) {
        if (empty($image_prompt)) {
            return new WP_Error('empty_prompt', 'Prompt de imagem vazio');
        }
        
        try {
            $openai = new ci9aip_OpenAI_Service();
            $model = '';
            if ($ai_prompt_id) {
                $model = (string) get_post_meta($ai_prompt_id, 'ci9aip_image_model', true);
            }
            $image_url = $openai->generate_image($image_prompt, '1024x1024', 'standard', $model ?: null);
            
            if (is_wp_error($image_url)) {
                return $image_url;
            }
            
            if (empty($image_url)) {
                return new WP_Error('no_image_url', 'API retornou URL vazia para a imagem');
            }
            
            return $image_url;
        } catch (Exception $e) {
            return new WP_Error('image_generation_exception', 'Exceção ao gerar imagem: ' . $e->getMessage());
        }
    }

    private function maybe_set_post_format($post_id, $source_post) {
        if (!function_exists('set_post_format')) {
            return;
        }
        $type = get_post_meta($source_post->ID, 'ci9aip_source_type', true) ?: '';
        $format = '';
        switch ($type) {
            // Vídeo
            case 'youtube':
            case 'vimeo':
            case 'dailymotion':
            case 'tiktok':
                $format = 'video';
                break;
            // Áudio
            case 'itunes':
            case 'soundcloud':
                $format = 'audio';
                break;
            // Imagem
            case 'flickr':
            case 'instagram':
            case 'pinterest':
                $format = 'image';
                break;
            // Links/externos
            case 'craigslist':
            case 'amazon':
            case 'ebay':
            case 'aliexpress':
            case 'envato':
            case 'careerjet':
            case 'reddit':
                $format = 'link';
                break;
            // Conteúdo textual (padrão)
            case 'rss':
            case 'google_news':
            case 'bing_news':
            case 'page':
            case 'spintax':
            default:
                $format = '';
        }
        if ($format) {
            set_post_format($post_id, $format);
        }
    }

    private function set_featured_image($post_id, $image_url) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        // Validação: só tenta baixar se for imagem
        if (!$this->is_valid_image_url($image_url)) {
            return new WP_Error('invalid_image_url', 'URL não é uma imagem válida: ' . $image_url);
        }

        $tmp = ci9aip_download_url($image_url);
        if (is_wp_error($tmp)) {
            return $tmp;
        }

        $clean_name = sanitize_title(get_the_title($post_id)) . '-' . time() . '.png';
        $file_array = [ 'name' => $clean_name, 'tmp_name' => $tmp ];
        $attachment_id = ci9aip_media_handle_sideload($file_array, $post_id);
        if (is_wp_error($attachment_id)) {
            @unlink($tmp);
            return $attachment_id;
        }
        ci9aip_set_post_thumbnail($post_id, $attachment_id);
        return true;
    }

    private function is_valid_image_url($url) {
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp','gif','bmp','svg'], true)) {
            return true;
        }
        // HEAD para checar content-type quando extensão não ajuda
        $resp = ci9aip_wp_remote_head($url, ['timeout' => 10]);
        if (is_wp_error($resp)) { return false; }
        $ct = strtolower((string) wp_remote_retrieve_header($resp, 'content-type'));
        return strpos($ct, 'image/') === 0;
    }

    private function log($source_id, $message) {
        $timestamped = '[' . current_time('mysql') . '] ' . $message;
        $prev = get_post_meta($source_id, 'ci9aip_last_log', true);
        if (!is_array($prev)) $prev = [];
        $prev[] = $timestamped;
        if (count($prev) > 50) { $prev = array_slice($prev, -50); }
        update_post_meta($source_id, 'ci9aip_last_log', $prev);
    }

    private function call_ai_with_input_and_parse($prompt_post, $input_text) {
        require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
        $max_attempts = 5;
        $last_error = '';
        $last_rate_limit_error = null;
        
        for ($attempt = 1; $attempt <= $max_attempts; $attempt++) {
            $result_array = ci9aip_Agent_Pipeline::run_pipeline($prompt_post, '', $input_text, null, true); // generate_image = true para publicação
            
            if (is_wp_error($result_array)) {
                $error_code = $result_array->get_error_code();
                $last_error = $this->get_definitive_safe_string($result_array->get_error_message());
                
                // Tratamento especial para rate limits
                if ($error_code === 'rate_limit_exceeded') {
                    $last_rate_limit_error = $result_array;
                    $retry_after = $result_array->get_error_data('retry_after') ?: 5000;
                    
                    if ($attempt < $max_attempts) {
                        // Aguarda o tempo especificado + jitter para evitar thundering herd
                        $jitter = rand(100, 1000);
                        $wait_time = ($retry_after + $jitter) / 1000;
                        sleep($wait_time);
                        continue;
                    }
                } 
                // Tratamento especial para timeouts
                elseif (strpos($last_error, 'timeout') !== false || strpos($last_error, 'cURL error 28') !== false) {
                    if ($attempt < $max_attempts) {
                        // Para timeouts, aguarda um pouco mais antes de tentar novamente
                        $wait_time = min(60 * $attempt, 300); // 60s, 120s, 180s, 240s, 300s
                        sleep($wait_time);
                        continue;
                    }
                } else {
                }
                
                // Para outros tipos de erro, continua para próxima tentativa
                if ($attempt < $max_attempts) {
                    continue;
                }
            }
            
            // If we got here, content was generated successfully
            $parsed = is_wp_error($result_array) ? $result_array : $result_array;
            if (!is_wp_error($parsed)) {
                return $parsed;
            }
            
            $last_error = $this->get_definitive_safe_string($parsed->get_error_message());
            
            // Proteção máxima - garante que last_error seja sempre uma string antes de qualquer uso
            $last_error = $this->get_definitive_safe_string($last_error);
            
            // Se a última tentativa foi rate limit, retorna erro específico
            if ($last_rate_limit_error) {
                $retry_after = $last_rate_limit_error->get_error_data('retry_after') ?: 5000;
                $wait_seconds = ceil($retry_after / 1000);
                
                return new WP_Error('rate_limit_final', 
                    "Rate limit atingido após {$max_attempts} tentativas. " .
                    "Aguarde {$wait_seconds} segundos e tente novamente. " .
                    "Último erro: " . $last_error, [
                        'retry_after' => $retry_after,
                        'attempts' => $max_attempts,
                        'last_error' => $last_error
                    ]
                );
            }
            
            return new WP_Error('ai_failed', 'Falha após 5 tentativas: ' . $this->get_definitive_safe_string($last_error));
        }
    }

    private function parse_ai_json($generated_content) {
        $cleaned_content = (string)$generated_content;
        $cleaned_content = trim($cleaned_content);
        
        // Remove markdown code blocks
        $cleaned_content = preg_replace('/^```(?:json)?|```$/m', '', $cleaned_content);
        
        // Substitui caracteres especiais Unicode
        $cleaned_content = strtr($cleaned_content, [
            "\xE2\x80\x9C" => '"', // aspas curvas
            "\xE2\x80\x9D" => '"', // aspas curvas
            "\xE2\x80\x98" => "'", // aspas simples
            "\xE2\x80\x99" => "'", // aspas simples
            "\xE2\x80\x93" => '-', // hífens
            "\xE2\x80\x94" => '-', // hífens
            "\xE2\x80\xA6" => '...', // reticências
            "\xC2\xA0" => ' ', // espaço não-quebrável
            "\xE2\x80\xB2" => '"', // aspas duplas
            "\xE2\x80\xB3" => '"', // aspas duplas
        ]);
        
        // Remove caracteres de controle
        $cleaned_content = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $cleaned_content);
        
        // Remove quebras de linha e tabs
        $cleaned_content = strtr($cleaned_content, [
            "\r" => ' ',
            "\t" => ' ',
            "\n" => ' '
        ]);
        
        // Remove espaços múltiplos
        $cleaned_content = preg_replace('/\s+/', ' ', $cleaned_content);
        
        // Tenta parse direto primeiro
        $json = json_decode($cleaned_content, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            return $json;
        }
        
        $original_error = json_last_error_msg();
        if (defined('ci9aip_DEBUG_JSON') && ci9aip_DEBUG_JSON) {
        }
        
        // Estratégia 1: Tenta reparar JSON comum primeiro (melhor custo/benefício)
        $repaired = $this->repair_common_json_issues($cleaned_content);
        if ($repaired) {
            $try = json_decode($repaired, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($try)) {
                return $try;
            }
        }
        
        // Estratégia 2: Procura por JSON válido no conteúdo (candidatos)
        $json_candidates = $this->extract_json_candidates($cleaned_content);
        
        foreach ($json_candidates as $index => $candidate) {
            $try = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($try)) {
                return $try;
            }
        }
        
        // Estratégia 3: Tenta extrair apenas os campos essenciais
        $fallback = $this->extract_essential_fields($cleaned_content);
        if ($fallback) {
            return $fallback;
        }
        
        return new WP_Error('json_decode_failed', 'Failed to decode JSON: ' . $original_error . '. Conteúdo: ' . substr($cleaned_content, 0, 200));
    }
    
    /**
     * Extrai candidatos JSON do conteúdo
     */
    private function extract_json_candidates($content) {
        $candidates = [];
        
        // Estratégia 1: Procura por chaves { } balanceadas
        $brace_count = 0;
        $start_pos = -1;
        
        for ($i = 0; $i < strlen($content); $i++) {
            if ($content[$i] === '{') {
                if ($brace_count === 0) {
                    $start_pos = $i;
                }
                $brace_count++;
            } elseif ($content[$i] === '}') {
                $brace_count--;
                if ($brace_count === 0 && $start_pos !== -1) {
                    $candidate = substr($content, $start_pos, $i - $start_pos + 1);
                    $candidates[] = $candidate;
                    $start_pos = -1;
                }
            }
        }
        
        // Estratégia 2: Procura por padrões JSON comuns
        if (preg_match_all('/\{[^{}]*"[^"]*"[^{}]*\}/', $content, $matches)) {
            foreach ($matches[0] as $match) {
                if (!in_array($match, $candidates)) {
                    $candidates[] = $match;
                }
            }
        }
        
        // Estratégia 3: Procura por JSON truncado (pode estar no final)
        if (preg_match('/\{.*"[^"]*"[^}]*$/', $content, $matches)) {
            $candidates[] = $matches[0] . '}';
        }
        
        // Remove duplicatas e ordena por tamanho (maior primeiro)
        $candidates = array_unique($candidates);
        usort($candidates, function($a, $b) {
            return strlen($b) - strlen($a);
        });
        
        return $candidates;
    }
    
    /**
     * Repara problemas comuns de JSON
     */
    private function repair_common_json_issues($content) {
        $repaired = $content;
        
        // Remove vírgulas à direita antes de } ou ]
        $repaired = preg_replace('/,\s*([}\]])/m', '$1', $repaired);
        
        // Remove vírgulas à direita no final
        $repaired = preg_replace('/,\s*$/', '', $repaired);
        
        // Adiciona aspas em chaves que podem estar sem
        $repaired = preg_replace('/(\w+):/', '"$1":', $repaired);
        
        // Remove caracteres inválidos no final
        $repaired = rtrim($repaired, " \t\n\r\0\x0B.,;");
        
        return $repaired;
    }
    
    /**
     * Extrai campos essenciais como fallback
     */
    private function extract_essential_fields($content) {
        $fields = [];
        
        // Tenta extrair título (tolerante a aspas não escapadas dentro do valor)
        if (preg_match('/"title"\s*:\s*"([\s\S]*?)"(?=\s*,\s*"(?:excerpt|content|tags|image_prompt)"\s*:|\s*\})/u', $content, $matches)) {
            $fields['title'] = $this->json_unescape_string($matches[1]);
        }
        
        // Tenta extrair excerpt
        if (preg_match('/"excerpt"\s*:\s*"([\s\S]*?)"(?=\s*,\s*"(?:title|content|tags|image_prompt)"\s*:|\s*\})/u', $content, $matches)) {
            $fields['excerpt'] = $this->json_unescape_string($matches[1]);
        }
        
        // Tenta extrair content (pode ser muito longo e conter quebras de linha)
        if (preg_match('/"content"\s*:\s*"([\s\S]*?)"(?=\s*,\s*"(?:title|excerpt|tags|image_prompt)"\s*:|\s*\})/u', $content, $matches)) {
            $fields['content'] = $this->json_unescape_string($matches[1]);
        }
        
        // Tenta extrair tags
        if (preg_match('/"tags"\s*:\s*\[([\s\S]*?)\]/u', $content, $matches)) {
            $tags_str = $matches[1] ?? '';
            $tags = [];
            if ($tags_str !== '' && preg_match_all('/"([^"]+)"/u', $tags_str, $tag_matches)) {
                $tags = array_map([$this, 'json_unescape_string'], $tag_matches[1]);
            }
            $fields['tags'] = $tags;
        }
        
        // Tenta extrair image_prompt
        if (preg_match('/"image_prompt"\s*:\s*"([\s\S]*?)"(?=\s*,\s*"(?:title|excerpt|content|tags)"\s*:|\s*\})/u', $content, $matches)) {
            $fields['image_prompt'] = $this->json_unescape_string($matches[1]);
        }
        
        // Se temos pelo menos título e conteúdo, retorna
        if (!empty($fields['title']) && !empty($fields['content'])) {
            return $fields;
        }
        
        return null;
    }

    /**
     * Desescapa sequências típicas de JSON (\\n, \\t, \\r, \\") para seus caracteres reais
     */
    private function json_unescape_string($s) {
        if ($s === null || $s === '') return $s;
        // Primeiro trata Unicode simples \\uXXXX se existir
        $s = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($m) {
            $code = hexdec($m[1]);
            // Converte para UTF-8
            return mb_convert_encoding(pack('n', $code), 'UTF-8', 'UTF-16BE');
        }, $s);
        // Converte escapes comuns
        $map = [
            '\\n' => "\n",
            '\\r' => "\r",
            '\\t' => "\t",
            '\\f' => "\f",
            '\\b' => "\b",
            '\\"' => '"',
            "\\'" => "'",
            '\\\\' => '\\',
        ];
        return strtr($s, $map);
    }

    private function trim_items_for_aggregate(array $items, $max_items_per_url = 10, $group_fallback_key = 'global') {
        // Usa o utilitário comum para limitar itens por URL
        return ci9aip_Provider_Common::limit_items_per_url($items, $max_items_per_url);
    }

    private function get_post_info($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return null;
        }
        
        // Obtém URLs de edição e visualização
        $edit_url = get_edit_post_link($post_id, 'raw');
        $view_url = get_permalink($post_id);
        
        // Obtém categoria
        $categories = get_the_category($post_id);
        $category_name = !empty($categories) ? $categories[0]->name : 'Sem categoria';
        
        // Obtém tags
        $tags = get_the_tags($post_id);
        $tag_names = $tags ? array_map(function($tag) { return $tag->name; }, $tags) : [];
        
        return [
            'id' => $post_id,
            'title' => $post->post_title ?: 'Sem título',
            'status' => $post->post_status,
            'type' => $post->post_type,
            'category' => $category_name,
            'tags' => $tag_names,
            'edit_url' => $edit_url,
            'view_url' => $view_url,
            'created_date' => get_the_date('d/m/Y H:i', $post_id),
            'excerpt' => $post->post_excerpt ?: substr(wp_strip_all_tags($post->post_content), 0, 100) . '...'
        ];
    }

    private function extract_failed_urls($error_items) {
        $failed_urls = [];
        
        foreach ($error_items as $item) {
            // Se o item tem failed_urls (do RSS source), usa diretamente
            if (isset($item['failed_urls']) && is_array($item['failed_urls'])) {
                $failed_urls = array_merge($failed_urls, $item['failed_urls']);
                continue;
            }
            
            // Extrai URLs de diferentes tipos de erros
            if (isset($item['errors']) && is_array($item['errors'])) {
                $extracted_urls = ci9aip_Provider_Common::extract_failed_urls_from_errors($item['errors']);
                $failed_urls = array_merge($failed_urls, $extracted_urls);
            }
        }
        
        return array_unique($failed_urls);
    }

    /**
     * Define imagem em destaque a partir de uma URL externa
     */
    private function set_featured_image_from_url($post_id, $image_url) {
        if (empty($image_url)) {
            return new WP_Error('empty_url', 'URL da imagem está vazia');
        }

        // Verifica se a URL é válida
        if (!filter_var($image_url, FILTER_VALIDATE_URL)) {
            return new WP_Error('invalid_url', 'URL da imagem inválida: ' . $image_url);
        }

        // Verifica se já existe uma imagem com esta URL
        $existing_attachment = $this->get_attachment_by_url($image_url);
        if ($existing_attachment) {
            ci9aip_set_post_thumbnail($post_id, $existing_attachment);
            return $existing_attachment;
        }

        // Faz download da imagem
        $upload = $this->download_image_from_url($image_url);
        if (is_wp_error($upload)) {
            return $upload;
        }

        // Cria o attachment
        $attachment_id = $this->create_attachment_from_upload($upload, $post_id);
        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }

        // Define como imagem em destaque
        ci9aip_set_post_thumbnail($post_id, $attachment_id);
        
        return $attachment_id;
    }

    /**
     * Verifica se já existe um attachment com a URL especificada
     */
    private function get_attachment_by_url($url) {
        global $wpdb;
        
        $attachment_id = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} 
             WHERE meta_key = '_wp_attached_file' 
             AND meta_value LIKE %s",
            '%' . basename($url) . '%'
        ));
        
        return $attachment_id ? (int)$attachment_id : false;
    }

    /**
     * Faz download de uma imagem de uma URL externa
     */
    private function download_image_from_url($url) {
        // Configura timeout e user agent
        $args = [
            'timeout' => 30,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
        ];

        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            return new WP_Error('download_failed', 'Failed to download: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            return new WP_Error('http_error', 'Erro HTTP ' . $response_code . ' ao fazer download');
        }

        $image_data = wp_remote_retrieve_body($response);
        if (empty($image_data)) {
            return new WP_Error('empty_response', 'Resposta vazia do servidor');
        }

        // Verifica se é uma imagem válida
        $image_info = getimagesizefromstring($image_data);
        if (!$image_info) {
            return new WP_Error('invalid_image', 'Dados não correspondem a uma imagem válida');
        }

        // Gera nome único para o arquivo
        $filename = sanitize_file_name(basename($url));
        if (empty($filename) || strpos($filename, '.') === false) {
            $extension = $this->get_extension_from_mime($image_info['mime']);
            $filename = 'source-image-' . uniqid() . '.' . $extension;
        }

        return [
            'data' => $image_data,
            'filename' => $filename,
            'mime_type' => $image_info['mime']
        ];
    }

    /**
     * Cria attachment a partir de dados de upload
     */
    private function create_attachment_from_upload($upload, $post_id) {
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['path'] . '/' . $upload['filename'];
        
        // Salva o arquivo
        $file_saved = file_put_contents($file_path, $upload['data']);
        if ($file_saved === false) {
            return new WP_Error('file_save_failed', 'Failed to save file on server');
        }

        // Cria o attachment
        $attachment = [
            'post_mime_type' => $upload['mime_type'],
            'post_title' => sanitize_file_name($upload['filename']),
            'post_content' => '',
            'post_status' => 'inherit',
            'post_parent' => $post_id
        ];

        $attachment_id = wp_insert_post($attachment);
        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }

        // Atualiza metadados do attachment
        update_post_meta($attachment_id, '_wp_attached_file', $upload_dir['subdir'] . '/' . $upload['filename']);
        
        // Gera metadados da imagem
        $attachment_data = wp_generate_attachment_metadata($attachment_id, $file_path);
        wp_update_attachment_metadata($attachment_id, $attachment_data);

        return $attachment_id;
    }

    /**
     * Obtém extensão do arquivo baseado no MIME type
     */
    private function get_extension_from_mime($mime_type) {
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/bmp' => 'bmp'
        ];
        
        return $extensions[$mime_type] ?? 'jpg';
    }

    /**
     * Gerencia imagem para post agregado (estratégia inteligente)
     */
    private function handle_aggregate_post_image($post_id, $source_post, $parsed, $ai_prompt_id) {
        // Busca itens do source para obter imagens
        $type = get_post_meta($source_post->ID, 'ci9aip_source_type', true) ?: 'rss';
        
        if (!isset($this->providers[$type])) {
            return new WP_Error('provider_not_found', 'Provider não encontrado para buscar imagens');
        }

        // Busca itens novamente para obter imagens
        $items = $this->providers[$type]->fetch_items($source_post);
        if (empty($items)) {
            return new WP_Error('no_items', 'Nenhum item encontrado para extrair imagens');
        }

        // Filtra apenas itens válidos
        $valid_items = array_filter($items, function($item) {
            return !(isset($item['is_error']) && $item['is_error']);
        });

        if (empty($valid_items)) {
            return new WP_Error('no_valid_items', 'Nenhum item válido encontrado para extrair imagens');
        }

        // Seleciona a melhor imagem
        $best_image = $this->select_best_image_from_sources($valid_items);
        if ($best_image) {
            return $this->set_featured_image_from_url($post_id, $best_image);
        }

        // Fallback para IA se não há imagens nos sources e for o último agent
        if (!empty($parsed['image_prompt'])) {
            // Verifica se deve gerar imagem baseado nos metadados do pipeline
            $should_generate_image = false;
            if (isset($parsed['_pipeline_meta']['should_generate_image'])) {
                $should_generate_image = $parsed['_pipeline_meta']['should_generate_image'];
            }
            
            if ($should_generate_image) {
                return $this->create_featured_image($post_id, $parsed['image_prompt'], $ai_prompt_id);
            }
        }

        return new WP_Error('no_image_available', 'Nenhuma imagem disponível nos sources e nenhum prompt de imagem fornecido');
    }

    /**
     * Seleciona a melhor imagem de uma lista de itens
     */
    private function select_best_image_from_sources($items) {
        $scored_images = [];
        
        foreach ($items as $item) {
            if (empty($item['image_url'])) continue;
            
            $score = 0;
            
            // Score por qualidade da imagem (URL indica qualidade)
            $score += $this->get_image_quality_score($item['image_url']);
            
            // Score por relevância do conteúdo
            $score += $this->get_content_relevance_score($item);
            
            // Score por tamanho/resolução (se disponível)
            $score += $this->get_image_size_score($item['image_url']);
            
            // Score por prioridade da fonte
            $score += $this->get_source_priority_score($item);
            
            $scored_images[] = [
                'url' => $item['image_url'],
                'score' => $score,
                'item' => $item
            ];
        }
        
        if (empty($scored_images)) {
            return null;
        }
        
        // Ordena por score e retorna a melhor
        usort($scored_images, function($a, $b) {
            return $b['score'] - $a['score'];
        });
        
        return $scored_images[0]['url'];
    }

    /**
     * Calcula score de qualidade da imagem baseado na URL
     */
    private function get_image_quality_score($image_url) {
        $score = 0;
        
        // URLs que indicam imagens de alta qualidade
        if (strpos($image_url, 'high') !== false || strpos($image_url, 'hd') !== false) {
            $score += 10;
        }
        if (strpos($image_url, 'original') !== false || strpos($image_url, 'full') !== false) {
            $score += 8;
        }
        if (strpos($image_url, 'large') !== false) {
            $score += 6;
        }
        if (strpos($image_url, 'medium') !== false) {
            $score += 4;
        }
        if (strpos($image_url, 'thumb') !== false || strpos($image_url, 'small') !== false) {
            $score += 2;
        }
        
        // Extensões de alta qualidade
        $extension = strtolower(pathinfo($image_url, PATHINFO_EXTENSION));
        if (in_array($extension, ['png', 'webp'])) {
            $score += 3;
        } elseif ($extension === 'jpg' || $extension === 'jpeg') {
            $score += 2;
        }
        
        return $score;
    }

    /**
     * Calcula score de relevância do conteúdo
     */
    private function get_content_relevance_score($item) {
        $score = 0;
        
        // Título mais longo = mais relevante
        if (!empty($item['title'])) {
            $title_length = strlen($item['title']);
            if ($title_length > 50) $score += 5;
            elseif ($title_length > 30) $score += 3;
            elseif ($title_length > 10) $score += 1;
        }
        
        // Conteúdo mais longo = mais relevante
        if (!empty($item['content'])) {
            $content_length = strlen($item['content']);
            if ($content_length > 500) $score += 3;
            elseif ($content_length > 200) $score += 2;
            elseif ($content_length > 50) $score += 1;
        }
        
        return $score;
    }

    /**
     * Calcula score baseado no tamanho da imagem
     */
    private function get_image_size_score($image_url) {
        // Por padrão, assume que imagens maiores são melhores
        // Em uma implementação real, você poderia fazer uma requisição HEAD para obter dimensões
        return 5; // Score base
    }

    /**
     * Calcula score de prioridade da fonte
     */
    private function get_source_priority_score($item) {
        // Por padrão, todos os sources têm a mesma prioridade
        // Em uma implementação futura, você poderia implementar um sistema de prioridades
        return 3; // Score base
    }
    

    
    /**
     * Função de segurança definitiva - sempre retorna string válida
     * Protege contra qualquer tipo de conflito ou sobrescrita de variável
     */
    private function get_definitive_safe_string($input) {
        // Proteção máxima - sempre retorna string válida
        $safe_string = '';
        
        try {
            // Se é string válida
            if (is_string($input) && !empty(trim($input))) {
                $safe_string = trim($input);
            }
            // Se é WP_Error
            elseif (is_object($input) && method_exists($input, 'get_error_message')) {
                $message = $input->get_error_message();
                if (is_string($message) && !empty(trim($message))) {
                    $safe_string = trim($message);
                } else {
                    $safe_string = 'Unknown error';
                }
            }
            // Se é null, vazio ou qualquer outro tipo
            else {
                $safe_string = 'Falha ao gerar conteúdo com IA';
            }
        } catch (Exception $e) {
            $safe_string = 'Unknown error';
        } catch (Error $e) {
            $safe_string = 'Unknown error';
        } catch (Throwable $e) {
            $safe_string = 'Unknown error';
        }
        
        // Final guarantee - if for some reason it's still not a valid string
        if (!is_string($safe_string) || empty(trim($safe_string))) {
            $safe_string = 'Failed to generate content with AI';
        }
        
        return $safe_string;
    }
    
    /**
     * Função de segurança máxima para evitar conflitos com outros plugins
     * Sempre retorna uma string válida para uso em concatenações
     */
    private function get_ultra_safe_string($input) {
        try {
            // Se é string válida
            if (is_string($input) && !empty(trim($input))) {
                return trim($input);
            }
            
            // Se é WP_Error
            if (is_object($input) && method_exists($input, 'get_error_message')) {
                $message = $input->get_error_message();
                if (is_string($message) && !empty(trim($message))) {
                    return trim($message);
                }
            }
            
            // Safe fallback
            return 'Unknown error';
            
        } catch (Exception $e) {
            return 'Unknown error';
        } catch (Error $e) {
            return 'Unknown error';
        }
    }
}
