<?php

class ci9aip_OpenAI_Service_Simple {
    private $api_key;

    public function __construct() {
        $this->api_key = get_option('ci9aip_api_key') ?: get_option('ci9aip_openai_api_key');
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Simple OpenAI Service initialized', ['has_key' => !empty($this->api_key)]);
        }
    }

    /**
     * Lista modelos SIMPLIFICADA - sem filtros complexos
     */
    public function get_all_models() {
        // Verificar cache primeiro
        $cache_key = 'ci9aip_simple_models_' . md5($this->api_key ?: 'no_key');
        $cached_models = get_transient($cache_key);
        
        if ($cached_models !== false && is_array($cached_models)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('Simple models loaded from cache', [
                    'cache_key' => $cache_key,
                    'count' => count($cached_models)
                ]);
            }
            return $cached_models;
        }

        // Fallback simples em ordem alfabética
        $fallback = ['gpt-3.5-turbo', 'gpt-4-turbo', 'gpt-4o', 'gpt-4o-mini', 'o1-mini', 'o1-preview'];

        if (empty($this->api_key)) {
            // Cache fallback por 1 hora
            set_transient($cache_key, $fallback, HOUR_IN_SECONDS);
            return $fallback;
        }

        // API call direto
        $url = 'https://api.openai.com/v1/models';
        $response = wp_remote_get($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json'
            ],
            'timeout' => 30
        ]);

        if (is_wp_error($response)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('Simple API error', ['error' => $response->get_error_message()]);
            }
            // Cache fallback por 1 hora em caso de erro
            set_transient($cache_key, $fallback, HOUR_IN_SECONDS);
            return $fallback;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!isset($data['data']) || !is_array($data['data'])) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('Simple API invalid response', ['body_length' => strlen($body)]);
            }
            // Cache fallback por 1 hora em caso de resposta inválida
            set_transient($cache_key, $fallback, HOUR_IN_SECONDS);
            return $fallback;
        }

        // Extrair todos os IDs
        $all_models = [];
        foreach ($data['data'] as $model) {
            if (isset($model['id']) && is_string($model['id'])) {
                $all_models[] = $model['id'];
            }
        }

        if (empty($all_models)) {
            // Cache fallback por 1 hora se não há modelos
            set_transient($cache_key, $fallback, HOUR_IN_SECONDS);
            return $fallback;
        }

        // Filtro MÍNIMO - remove apenas modelos obviamente problemáticos
        $exclude_patterns = ['dall-e', 'whisper', 'tts-'];  // Apenas 3 tipos óbvios
        
        $filtered = [];
        
        foreach ($all_models as $model) {
            // Verificar se deve ser excluído (filtro muito permissivo)
            $should_exclude = false;
            foreach ($exclude_patterns as $pattern) {
                if (stripos($model, $pattern) !== false) {
                    $should_exclude = true;
                    break;
                }
            }
            
            // Se não foi excluído, incluir (quase todos os modelos)
            if (!$should_exclude) {
                $filtered[] = $model;
            }
        }

        // Ordenação simples: apenas alfabética
        sort($filtered);
        $final = $filtered;

        // Cache por 24 horas (1 dia)
        set_transient($cache_key, $final, DAY_IN_SECONDS);

        if (function_exists('ci9aip_log')) {
            ci9aip_log('Simple models cached successfully', [
                'total_from_api' => count($all_models),
                'after_minimal_filter' => count($filtered),
                'excluded_only' => ['dall-e', 'whisper', 'tts-'],
                'final_count' => count($final),
                'sorting' => 'alphabetical',
                'cache_key' => $cache_key,
                'cache_duration' => '24 hours',
                'all_models' => $final
            ]);
        }

        return $final;
    }

    /**
     * Limpa o cache de modelos
     */
    public function clear_models_cache() {
        $cache_key = 'ci9aip_simple_models_' . md5($this->api_key ?: 'no_key');
        delete_transient($cache_key);
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Simple models cache cleared', ['cache_key' => $cache_key]);
        }
    }
}
