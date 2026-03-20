<?php
defined('ABSPATH') or die('No script kiddies please!');

// Definir WP_DEBUG se não estiver definido
if (!defined('WP_DEBUG')) {
    define('WP_DEBUG', false);
}

// Adiciona função ci9aip_is_wp_error se não existir (para análise estática)
if (!function_exists('ci9aip_is_wp_error')) {
    function ci9aip_is_wp_error($thing) {
        if (function_exists('is_wp_error')) {
            return is_wp_error($thing);
        }
        return false;
    }
}

// Funções de compatibilidade para análise estática
if (!function_exists('ci9aip_get_transient')) {
    function ci9aip_false() {
        if (function_exists('get_transient')) {
            return false;
        }
        return false;
    }
}

if (!function_exists('ci9aip_aip_log')) {
    function ci9aip_aip_log($message, $context = []) {
        if (function_exists('aip_log')) {
            return aip_log($message, $context);
        }
    }
}

if (!function_exists('ci9aip_current_time')) {
    function ci9aip_current_time($type, $gmt = 0) {
        if (function_exists('current_time')) {
            return current_time($type, $gmt);
        }
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('ci9aip_wp_remote_request')) {
    function ci9aip_wp_remote_request($url, $args = []) {
        if (function_exists('wp_remote_request')) {
            return wp_remote_request($url, $args);
        }
        // Retornar um objeto WP_Error para análise estática
        if (class_exists('WP_Error')) {
            return new WP_Error('not_implemented', 'wp_remote_request não está disponível');
        }
        // Fallback se WP_Error não existir
        return (object) ['get_error_message' => function() { return 'wp_remote_request não está disponível'; }];
    }
}

if (!function_exists('ci9aip_wp_remote_retrieve_response_code')) {
    function ci9aip_wp_remote_retrieve_response_code($response) {
        if (function_exists('wp_remote_retrieve_response_code')) {
            return wp_remote_retrieve_response_code($response);
        }
        return 0;
    }
}

if (!function_exists('ci9aip_wp_remote_retrieve_body')) {
    function ci9aip_wp_remote_retrieve_body($response) {
        if (function_exists('wp_remote_retrieve_body')) {
            return wp_remote_retrieve_body($response);
        }
        return '';
    }
}

/**
 * Função de compatibilidade para get_option
 */
if (!function_exists('ci9aip_get_option')) {
    function ci9aip_get_option($option, $default = false) {
        if (function_exists('get_option')) {
            return get_option($option, $default);
        }
        return $default;
    }
}

/**
 * Função de compatibilidade para ci9aip_log_api_response
 */
if (!function_exists('ci9aip_log_api_response')) {
    function ci9aip_log_api_response($action, $status, $message, $data = []) {
        if (function_exists('ci9aip_aip_log')) {
            return ci9aip_aip_log($message, $data);
        }
        return false;
    }
}

class ci9aip_OpenAI_Service {
    private $api_key;
    private $base_url = 'https://api.openai.com/v1';

    public function __construct() {
        // Lê a opção nova (ci9aip_api_key) com fallback para a antiga (ci9aip_openai_api_key)
        $key = ci9aip_get_option('ci9aip_api_key');
        if (empty($key)) {
            $key = ci9aip_get_option('ci9aip_openai_api_key');
        }
        // Fallback opcional por variável de ambiente
        if (empty($key)) {
            $key = getenv('ci9aip_OPENAI_API_KEY') ?: '';
        }
        $this->api_key = $key;
        if (function_exists('ci9aip_aip_log')) { ci9aip_aip_log('OpenAI Service inicializado', ['has_key' => !empty($this->api_key)]); }
    }

    // Função create_assistant removida - usando apenas chat/completions

    /**
     * Executa geração de texto usando Chat Completions.
     * Mantém assinatura compatível (primeiro param ignorado), e aceita modelo/mensagens opcionais.
     */
    public function run_assistant($assistant_id, $input_text, $model = null, $messages = null) {
        if (empty($this->api_key)) {
            return ci9aip_is_wp_error(new WP_Error('no_api_key', 'OpenAI API key ausente'));
        }

        $resolvedModel = is_string($model) && $model !== '' ? $model : 'gpt-4o-mini';
        
        // Validate model exists - fix common typos/invalid models
        $validModels = [
            'gpt-4o-mini', 'gpt-4o', 'gpt-4-turbo', 'gpt-3.5-turbo', 'gpt-4',
            'gpt-5-mini', 'gpt-5', 'gpt-5o', 'gpt-5o-mini', // Adicionar modelos GPT-5
            'claude-3-5-sonnet', 'claude-3-opus', 'claude-3-haiku' // Adicionar modelos Claude
        ];
        
        if (!in_array($resolvedModel, $validModels, true)) {
            if (function_exists('ci9aip_aip_log')) { 
                ci9aip_aip_log('Invalid model detected, using fallback', [
                    'invalid_model' => $resolvedModel, 
                    'fallback' => 'gpt-4o-mini'
                ]); 
            }
            $resolvedModel = 'gpt-4o-mini';
        }
        $resolvedMessages = is_array($messages) && !empty($messages)
            ? $messages
            : [ ['role' => 'user', 'content' => (string) $input_text] ];

        // Garante que haja uma instrução explícita contendo a palavra 'json' quando usamos response_format json_object
        $prependJsonGuard = [
            'role' => 'system',
            'content' => 'You must output a json object only as the final answer. No explanations, no markdown. The word json is present here to satisfy validation.'
        ];

        // Esquema JSON obrigatório para todas as respostas
        $jsonSchemaMessage = [
            'role' => 'user',
            'content' => 'IMPORTANTE: Você DEVE retornar APENAS um objeto JSON válido com EXATAMENTE esta estrutura:

{
  "title": "Título do post",
  "excerpt": "Resumo do post",
  "content": "Conteúdo completo do post",
  "tags": ["tag1", "tag2", "tag3", "tag4"],
  "image_prompt": "Descrição para geração de imagem"
}

REGRAS:
- O conteúdo deve estar em HTML para o WordPress
- NÃO use markdown
- NÃO adicione vírgulas finais
- JSON deve ser minificado (sem espaços extras)
- NÃO adicione explicações antes ou depois do JSON
- NÃO use ```json ou ```
- MANTENHA o conteúdo CONCISO para evitar truncamento'
        ];
        
        $messagesWithJson = $resolvedMessages;
        // Insere no início para reforçar as políticas
        array_unshift($messagesWithJson, $prependJsonGuard);
        // Adiciona o esquema JSON como mensagem final
        $messagesWithJson[] = $jsonSchemaMessage;

        $data = [
            'model' => $resolvedModel,
            'messages' => $messagesWithJson,
            'response_format' => [ 'type' => 'json_object' ],
        ];

        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Chamando chat.completions', [
                'model' => $resolvedModel,
                'data_type' => gettype($data),
                'data_valid' => !empty($data),
                'messages_count' => isset($data['messages']) ? count($data['messages']) : 0
            ]); 
        }
        $response = $this->make_request('/chat/completions', $data, 'POST');

        if ($response === false) {
            if (function_exists('ci9aip_log')) { ci9aip_log('Erro em chat.completions', ['error' => 'API request failed']); }
            return ci9aip_is_wp_error(new WP_Error('api_request_failed', 'Error executing chat.completions via API'));
        }

        if (isset($response['choices'][0]['message']['content'])) {
            $content = $response['choices'][0]['message']['content'];
            
            // Log detalhado do conteúdo retornado
            if (function_exists('ci9aip_log')) {
                ci9aip_log('OpenAI response content - DETAILED', [
                    'content_length' => strlen($content),
                    'content_type' => gettype($content),
                    'content_full' => $content, // Log completo do conteúdo
                    'is_numeric' => is_numeric($content),
                    'equals_one' => ($content === '1'),
                    'first_char' => strlen($content) > 0 ? $content[0] : 'EMPTY',
                    'last_char' => strlen($content) > 0 ? $content[strlen($content) - 1] : 'EMPTY',
                    'char_codes' => array_map('ord', str_split(substr($content, 0, 10))),
                    'response_structure' => [
                        'has_choices' => isset($response['choices']),
                        'choices_count' => isset($response['choices']) ? count($response['choices']) : 0,
                        'has_message' => isset($response['choices'][0]['message']),
                        'has_content' => isset($response['choices'][0]['message']['content'])
                    ]
                ]);
            }
            
            // CORREÇÃO: Verificar se a resposta é inválida (apenas números)
            if (trim($content) === '1' || trim($content) === '0' || (is_numeric(trim($content)) && strlen(trim($content)) < 5)) {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('OpenAI returned invalid numeric response', [
                        'content' => $content,
                        'api_key_present' => !empty($this->api_key),
                        'api_key_length' => strlen($this->api_key ?? ''),
                        'model_used' => $resolvedModel ?? 'unknown'
                    ]);
                }
                return ci9aip_is_wp_error(new WP_Error('api_invalid_response', 'OpenAI API retornou resposta inválida: "' . $content . '". Verifique se a API key está correta e válida.'));
            }
            
            return $content;
        }

        // Log quando não há conteúdo válido na resposta
        if (function_exists('ci9aip_log')) {
            ci9aip_log('OpenAI response missing content', [
                'response_structure' => array_keys($response),
                'full_response' => $response
            ]);
        }

        return ci9aip_is_wp_error(new WP_Error('invalid_response', 'Resposta inválida da API'));
    }

    /**
     * Lista modelos disponíveis na conta via API da OpenAI.
     * Retorna um array de IDs de modelos. Em caso de erro, retorna uma lista padrão.
     *
     * @return string[]
     */
    public function list_models() {
        // VERSÃO SIMPLIFICADA - Retorna TODOS os modelos sem filtro complexo

        // Fallback
        $fallbackModels = ['gpt-4o', 'gpt-4o-mini', 'gpt-4-turbo', 'gpt-3.5-turbo', 'o1-preview', 'o1-mini'];

        // CACHE: Verificar se temos modelos em cache (1 dia)
        $cache_key = 'ci9aip_openai_models_' . md5($this->api_key ?? 'no_key');
        $cached_models = get_transient($cache_key);
        
        if ($cached_models !== false && is_array($cached_models) && !empty($cached_models)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('CACHE: Using cached models', [
                    'cache_key' => $cache_key,
                    'models_count' => count($cached_models),
                    'models_sample' => array_slice($cached_models, 0, 5)
                ]);
            }
            return $cached_models;
        }

        if (empty($this->api_key)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('SIMPLE: No API key, using fallback');
            }
            // Cache fallback por 1 hora apenas (para não fazer muitas requisições desnecessárias)
            set_transient($cache_key, $fallbackModels, HOUR_IN_SECONDS);
            return $fallbackModels;
        }

        if (function_exists('ci9aip_log')) { 
            ci9aip_log('SIMPLE: Fetching from API');
        }
        $response = $this->make_request('/models', null, 'GET');

        if ($response === false) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log_api_response('list_models', 'error', 'API request returned false', null);
            }
            return $fallbackModels;
        }

        if (!isset($response['data']) || !is_array($response['data'])) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log_api_response('list_models', 'error', 'Invalid response structure', $response);
            }
            return $fallbackModels;
        }

        $modelIds = [];
        foreach ($response['data'] as $modelEntry) {
            if (!empty($modelEntry['id'])) {
                $modelIds[] = $modelEntry['id'];
            }
        }
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log_api_response('list_models', 'success', 'Models retrieved', [
                'total_models' => count($modelIds),
                'sample_models' => array_slice($modelIds, 0, 10),
                'all_models_debug' => $modelIds
            ]);
        }

        // Remover duplicados e ordenar de forma previsível
        $modelIds = array_values(array_unique($modelIds));
        sort($modelIds, SORT_NATURAL | SORT_FLAG_CASE);

        // Filtrar para manter apenas modelos de TEXTO (excluir imagem/áudio/embeddings/etc.)
        $excludeTokens = ['dall-e', 'whisper', 'tts', 'embedding', 'moderation', 'realtime', 'audio', 'speech', 'clip'];
        $textModels = array_values(array_filter($modelIds, function($id) use ($excludeTokens) {
            $id_lower = strtolower($id);
            
            // Excluir modelos específicos
            foreach ($excludeTokens as $token) {
                if (stripos($id, $token) !== false) {
                    return false;
                }
            }
            
            // Incluir famílias de modelos de texto conhecidas
            $textFamilies = ['gpt', 'o1', 'text-', 'chatgpt', 'claude', 'llama', 'gemini'];
            foreach ($textFamilies as $family) {
                if (strpos($id_lower, $family) === 0 || strpos($id_lower, $family) !== false) {
                    return true;
                }
            }
            
            // Se não reconheceu a família, incluir por segurança (pode ser modelo novo)
            return true;
        }));

        // Log dos modelos filtrados
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Text models filtered', [
                'original_count' => count($modelIds),
                'filtered_count' => count($textModels),
                'filtered_models' => $textModels,
                'excluded_tokens' => $excludeTokens
            ]);
        }

        if (empty($textModels)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('No text models found after filtering', [
                    'total_models' => count($modelIds),
                    'all_models' => $modelIds,
                    'using_fallback' => $fallbackModels
                ]);
            }
            return $fallbackModels;
        }

        if (function_exists('ci9aip_log')) {
            ci9aip_log('Text models filtered and ready', [
                'total_raw_models' => count($modelIds),
                'filtered_text_models' => count($textModels),
                'final_models' => $textModels
            ]);
        }

        // CACHE: Salvar modelos no cache por 1 dia (24 horas)
        $cache_key = 'ci9aip_openai_models_' . md5($this->api_key ?? 'no_key');
        set_transient($cache_key, $textModels, DAY_IN_SECONDS);
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('CACHE: Models saved to cache', [
                'cache_key' => $cache_key,
                'models_count' => count($textModels),
                'cache_duration' => '24 hours'
            ]);
        }

        return $textModels;
    }

    /**
     * Limpa o cache de modelos da OpenAI
     * Útil quando a API key é alterada ou quando se quer forçar uma nova busca
     */
    public function clear_models_cache() {
        $cache_key = 'ci9aip_openai_models_' . md5($this->api_key ?? 'no_key');
        delete_transient($cache_key);
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('CACHE: Models cache cleared', [
                'cache_key' => $cache_key
            ]);
        }
    }

    /**
     * Lista modelos de IMAGEM disponíveis (ex.: dall-e-3, gpt-image-1)
     * Retorna um array de IDs. Em erro, retorna uma lista padrão.
     *
     * @return string[]
     */
    public function list_image_models() {
        // Updated fallback with current OpenAI image models
        $fallback = ['dall-e-3', 'dall-e-2'];

        if (empty($this->api_key)) {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('Image models: using fallback (no API key)', ['models' => $fallback]); 
            }
            return $fallback;
        }

        // Log API request
        if (function_exists('ci9aip_log_api_request')) {
            ci9aip_log_api_request('/models', [], 'GET', 'image_models');
        }
        
        $start_time = microtime(true);
        $response = $this->make_request('/models', 'GET');
        $response_time = microtime(true) - $start_time;

        if ($response === false) {
            if (function_exists('ci9aip_log_api_response')) {
                ci9aip_log_api_response('/models', ['error' => 'Request failed'], $response_time, 500);
            }
            return $fallback;
        }

        if (!isset($response['data']) || !is_array($response['data'])) {
            if (function_exists('ci9aip_log_api_response')) {
                ci9aip_log_api_response('/models', $response, $response_time, 400);
            }
            return $fallback;
        }

        $ids = [];
        foreach ($response['data'] as $entry) {
            if (!empty($entry['id']) && is_string($entry['id'])) {
                $ids[] = $entry['id'];
            }
        }
        $ids = array_values(array_unique($ids));

        // Mantém apenas modelos relacionados a imagem
        $includeTokens = ['dall-e', 'image', 'gpt-image'];
        $imageModels = array_values(array_filter($ids, function($id) use ($includeTokens) {
            $idLower = strtolower($id);
            foreach ($includeTokens as $tok) {
                if (strpos($idLower, $tok) !== false) {
                    return true;
                }
            }
            return false;
        }));

        if (empty($imageModels)) {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('Image models: no image models found in API, using fallback', [
                    'total_models' => count($ids),
                    'filtered_models' => count($imageModels),
                    'fallback' => $fallback
                ]); 
            }
            return $fallback;
        }

        sort($imageModels, SORT_NATURAL | SORT_FLAG_CASE);
        
        // Log successful API response
        if (function_exists('ci9aip_log_api_response')) {
            ci9aip_log_api_response('/models', [
                'total_models' => count($ids),
                'image_models_filtered' => count($imageModels),
                'models' => $imageModels
            ], $response_time, 200);
        }
        
        return $imageModels;
    }

    private function make_request($endpoint, $data = null, $method = 'POST') {
        // Use the same API key logic as constructor
        if (empty($this->api_key)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('make_request failed - no API key', [
                    'endpoint' => $endpoint,
                    'method' => $method,
                    'has_key' => !empty($this->api_key)
                ]);
            }
            return false;
        }

        $url = 'https://api.openai.com/v1' . $endpoint;
        
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
                'OpenAI-Beta' => 'assistants=v2'
            ),
            'timeout' => 300,
            'httpversion' => '1.1',
            'blocking' => true
        );
        
        // Only add body for non-GET requests
        if ($method !== 'GET') {
            $args['body'] = '{}';
        }

        // Process data if provided (only for non-GET requests)
        if ($method !== 'GET' && $data !== null && $data !== false) {
            // Sanitizar dados para evitar problemas de codificação UTF-8
            $sanitized_data = $this->sanitize_data_for_json($data);

            $json_encoded = json_encode($sanitized_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json_encoded === false) {
                if (function_exists('ci9aip_aip_log')) {
                    ci9aip_aip_log('JSON encode failed', ['data' => $data, 'json_error' => json_last_error_msg()]);
                }
                // Fallback: tentar com dados limpos
                $clean_data = $this->deep_clean_data($data);
                $json_encoded = json_encode($clean_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                if ($json_encoded === false) {
                    $args['body'] = '{}';
                } else {
                    $args['body'] = $json_encoded;
                }
            } else {
                $args['body'] = $json_encoded;
            }
        }

        // Log request details (without sensitive data) - FORMATADO
        if (function_exists('aip_log')) {
            $log_data = array(
                'endpoint' => $endpoint,
                'method' => $method,
                'data_type' => gettype($data),
                'data_valid' => $data !== null && $data !== false,
                'body_length' => strlen($args['body']),
                'timestamp' => ci9aip_current_time('mysql')
            );
            
            if (is_array($data)) {
                $log_data['messages_count'] = isset($data['messages']) ? count($data['messages']) : 0;
                $log_data['model'] = isset($data['model']) ? $data['model'] : 'unknown';
                
                // Log formatado das mensagens (sem conteúdo sensível)
                if (isset($data['messages']) && is_array($data['messages'])) {
                    $messages_summary = [];
                    foreach ($data['messages'] as $i => $msg) {
                        if (is_array($msg) && isset($msg['role'])) {
                            $content_length = isset($msg['content']) ? strlen($msg['content']) : 0;
                            $messages_summary[] = [
                                'index' => $i,
                                'role' => $msg['role'],
                                'content_length' => $content_length,
                                'content_preview' => isset($msg['content']) ? substr($msg['content'], 0, 100) . '...' : ''
                            ];
                        }
                    }
                    $log_data['messages_summary'] = $messages_summary;
                }
            }
            
            ci9aip_aip_log('🚀 OpenAI REQUEST', $log_data);
            
            // Log do request completo formatado (apenas em debug)
            if (defined('WP_DEBUG') && WP_DEBUG && function_exists('ci9aip_aip_log')) {
                ci9aip_aip_log('📤 OpenAI REQUEST BODY (DEBUG)', [
                    'endpoint' => $endpoint,
                    'body_formatted' => json_decode($args['body'], true) ?: $args['body']
                ]);
            }
        }

        // Implement retry logic for JSON truncation issues
        $max_retries = 3;
        $retry_delay = 1; // seconds
        
        // Check WordPress memory and execution limits
        if (function_exists('ci9aip_aip_log')) {
            $memory_limit = ini_get('memory_limit');
            $max_execution_time = ini_get('max_execution_time');
            $post_max_size = ini_get('post_max_size');
            $upload_max_filesize = ini_get('upload_max_filesize');
            
            ci9aip_aip_log('WordPress limits check', [
                'memory_limit' => $memory_limit,
                'max_execution_time' => $max_execution_time,
                'post_max_size' => $post_max_size,
                'upload_max_filesize' => $upload_max_filesize
            ]);
        }
        
        // Set higher limits for this request
        @ini_set('max_execution_time', 300);
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);
        
        // Clear any output buffers that might interfere
        if (function_exists('ob_get_level')) {
            $ob_level = ob_get_level();
            if ($ob_level > 0) {
                for ($i = 0; $i < $ob_level; $i++) {
                    ob_end_clean();
                }
                if (function_exists('ci9aip_aip_log')) {
                    ci9aip_aip_log('Cleared output buffers', ['levels_cleared' => $ob_level]);
                }
            }
        }
        
        for ($attempt = 1; $attempt <= $max_retries; $attempt++) {
            if (function_exists('ci9aip_aip_log')) {
                ci9aip_aip_log('OpenAI request attempt', [
                    'attempt' => $attempt,
                    'max_retries' => $max_retries,
                    'endpoint' => $endpoint
                ]);
            }

            // Try wp_remote_request first
            $response = ci9aip_wp_remote_request($url, $args);
            
            // If that fails, try direct cURL as fallback
            if (ci9aip_is_wp_error($response) && function_exists('curl_init')) {
                if (function_exists('ci9aip_aip_log')) {
                    ci9aip_aip_log('wp_remote_request failed, trying cURL fallback', [
                        'error' => $response->get_error_message()
                    ]);
                }
                
                $response = $this->make_curl_request($url, $args);
            }

            if (ci9aip_is_wp_error($response)) {
                if (function_exists('ci9aip_aip_log')) {
                    ci9aip_aip_log('OpenAI request failed', [
                        'attempt' => $attempt,
                        'error' => $response->get_error_message()
                    ]);
                }
                
                if ($attempt < $max_retries) {
                    sleep($retry_delay);
                    $retry_delay *= 2; // Exponential backoff
                    continue;
                }
                
                return false;
            }

            $status_code = ci9aip_wp_remote_retrieve_response_code($response);
            $body = ci9aip_wp_remote_retrieve_body($response);

            // Log response details - FORMATADO
            if (function_exists('aip_log')) {
                $response_log = array(
                    'endpoint' => $endpoint,
                    'status' => $status_code,
                    'body_length' => strlen($body),
                    'attempt' => $attempt,
                    'timestamp' => ci9aip_current_time('mysql')
                );
                
                // Tenta decodificar o JSON para log mais legível
                $decoded_preview = null;
                if ($status_code === 200) {
                    $decoded = json_decode($body, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $decoded_preview = [
                            'has_choices' => isset($decoded['choices']),
                            'choices_count' => isset($decoded['choices']) ? count($decoded['choices']) : 0,
                            'model' => isset($decoded['model']) ? $decoded['model'] : 'unknown',
                            'usage' => isset($decoded['usage']) ? $decoded['usage'] : null
                        ];
                        
                        // Preview do conteúdo da resposta
                        if (isset($decoded['choices'][0]['message']['content'])) {
                            $content = $decoded['choices'][0]['message']['content'];
                            $decoded_preview['content_length'] = strlen($content);
                            $decoded_preview['content_preview'] = substr($content, 0, 200) . (strlen($content) > 200 ? '...' : '');
                        }
                    }
                }
                
                $response_log['decoded_preview'] = $decoded_preview;
                $response_log['body_preview'] = substr($body, 0, 200) . (strlen($body) > 200 ? '...' : '');
                
                ci9aip_aip_log('📥 OpenAI RESPONSE', $response_log);
                
                // Log completo da resposta (apenas em debug)
                if (defined('WP_DEBUG') && WP_DEBUG && $status_code === 200 && function_exists('ci9aip_aip_log')) {
                    $decoded_full = json_decode($body, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        ci9aip_aip_log('📥 OpenAI RESPONSE BODY (DEBUG)', [
                            'endpoint' => $endpoint,
                            'response_formatted' => $decoded_full
                        ]);
                    }
                }
            }

            if ($status_code !== 200) {
                if (function_exists('ci9aip_aip_log')) {
                    ci9aip_aip_log('OpenAI API error', [
                        'status' => $status_code,
                        'body' => $body,
                        'endpoint' => $endpoint,
                        'attempt' => $attempt
                    ]);
                }
                
                if ($attempt < $max_retries) {
                    sleep($retry_delay);
                    $retry_delay *= 2;
                    continue;
                }
                
                return false;
            }

            // Validate JSON response integrity
            $decoded = json_decode($body, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                if (function_exists('ci9aip_aip_log')) {
                    ci9aip_aip_log('JSON decode error in response', [
                        'attempt' => $attempt,
                        'json_error' => json_last_error_msg(),
                        'body_length' => strlen($body),
                        'body_preview' => substr($body, 0, 500) . '...',
                        'body_tail' => substr($body, -200)
                    ]);
                }
                
                // Check if this looks like a truncated response
                if (strlen($body) > 100 && !$this->is_json_complete($body)) {
                    if (function_exists('ci9aip_aip_log')) {
                        ci9aip_aip_log('Detected truncated JSON response, retrying', [
                            'attempt' => $attempt,
                            'body_length' => strlen($body),
                            'last_chars' => substr($body, -50)
                        ]);
                    }
                    
                    if ($attempt < $max_retries) {
                        sleep($retry_delay);
                        $retry_delay *= 2;
                        continue;
                    }
                }
                
                // Try to recover truncated JSON
                $recovered = $this->recover_truncated_json($body);
                if ($recovered !== false) {
                    if (function_exists('ci9aip_aip_log')) {
                        ci9aip_aip_log('JSON recovered from truncated response', [
                            'original_length' => strlen($body),
                            'recovered_length' => strlen(json_encode($recovered))
                        ]);
                    }
                    return $recovered;
                }
                
                return false;
            }

            // Success - log and return
            if (function_exists('ci9aip_aip_log')) {
                ci9aip_aip_log('OpenAI request successful', [
                    'attempt' => $attempt,
                    'endpoint' => $endpoint,
                    'response_size' => strlen($body)
                ]);
            }
            
            // Log successful response before returning
            if (function_exists('ci9aip_aip_log') && strpos($endpoint, '/models') !== false) {
                ci9aip_log_api_response('make_request_success', 'success', 'API response decoded successfully', [
                    'endpoint' => $endpoint,
                    'data_count' => isset($decoded['data']) ? count($decoded['data']) : 0,
                    'has_data_key' => isset($decoded['data']),
                    'response_keys' => array_keys($decoded)
                ]);
            }
            
            return $decoded;
        }

        // All retries exhausted
        if (function_exists('ci9aip_aip_log')) {
            ci9aip_aip_log('OpenAI request failed after all retries', [
                'endpoint' => $endpoint,
                'max_retries' => $max_retries
            ]);
        }
        
        return false;
    }

    /**
     * Check if a JSON string appears to be complete
     */
    private function is_json_complete($json_string) {
        // Remove whitespace and check basic structure
        $trimmed = trim($json_string);
        
        // Check if it starts and ends with proper brackets/braces
        if (empty($trimmed)) return false;
        
        $first_char = $trimmed[0];
        $last_char = $trimmed[strlen($trimmed) - 1];
        
        // Basic validation for common JSON structures
        if ($first_char === '{' && $last_char === '}') {
            // Count braces to check balance
            $open_braces = substr_count($trimmed, '{');
            $close_braces = substr_count($trimmed, '}');
            return $open_braces === $close_braces;
        }
        
        if ($first_char === '[' && $last_char === ']') {
            // Count brackets to check balance
            $open_brackets = substr_count($trimmed, '[');
            $close_brackets = substr_count($trimmed, ']');
            return $open_brackets === $close_brackets;
        }
        
        return false;
    }
    
    /**
     * Attempt to recover truncated JSON response
     */
    private function recover_truncated_json($truncated_body) {
        if (function_exists('ci9aip_aip_log')) {
            ci9aip_aip_log('Attempting to recover truncated JSON', [
                'body_length' => strlen($truncated_body),
                'body_preview' => substr($truncated_body, 0, 300) . '...',
                'body_tail' => substr($truncated_body, -100)
            ]);
        }
        
        // Clean the response
        $clean = $truncated_body;
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $clean); // Remove BOM
        $clean = str_replace(["```json", "```JSON", "```"], '', $clean);
        $clean = trim($clean);
        
        // Try to find the last complete JSON structure
        $last_brace_pos = strrpos($clean, '}');
        if ($last_brace_pos !== false) {
            $candidate = substr($clean, 0, $last_brace_pos + 1);
            
            // Try to decode this candidate
            $decoded = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                if (function_exists('ci9aip_aip_log')) {
                    ci9aip_aip_log('Successfully recovered JSON from truncated response', [
                        'original_length' => strlen($clean),
                        'recovered_length' => strlen($candidate),
                        'recovered_keys' => array_keys($decoded)
                    ]);
                }
                return $decoded;
            }
        }
        
        // Try to find JSON by looking for balanced braces
        $start = strpos($clean, '{');
        if ($start !== false) {
            $depth = 0;
            $in_string = false;
            $escaped = false;
            $end = null;
            
            for ($i = $start; $i < strlen($clean); $i++) {
                $char = $clean[$i];
                
                if ($in_string) {
                    if ($escaped) {
                        $escaped = false;
                        continue;
                    }
                    if ($char === '\\') {
                        $escaped = true;
                        continue;
                    }
                    if ($char === '"') {
                        $in_string = false;
                        continue;
                    }
                    continue;
                } else {
                    if ($char === '"') {
                        $in_string = true;
                        continue;
                    }
                    if ($char === '{') {
                        $depth++;
                        continue;
                    }
                    if ($char === '}') {
                        $depth--;
                        if ($depth === 0) {
                            $end = $i;
                            break;
                        }
                    }
                }
            }
            
            if ($end !== null && $end > $start) {
                $candidate = substr($clean, $start, $end - $start + 1);
                $decoded = json_decode($candidate, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    if (function_exists('ci9aip_aip_log')) {
                        ci9aip_aip_log('Successfully recovered JSON using brace balancing', [
                            'original_length' => strlen($clean),
                            'recovered_length' => strlen($candidate),
                            'recovered_keys' => array_keys($decoded)
                        ]);
                    }
                    return $decoded;
                }
            }
        }
        
        if (function_exists('ci9aip_aip_log')) {
            ci9aip_aip_log('Failed to recover truncated JSON', [
                'body_length' => strlen($truncated_body)
            ]);
        }
        
        return false;
    }

    /**
     * Sanitiza dados para evitar problemas de codificação UTF-8
     * 
     * @param mixed $data Dados a serem sanitizados
     * @return mixed Dados sanitizados
     */
    private function sanitize_data_for_json($data) {
        if (is_string($data)) {
            // Remove caracteres problemáticos e normaliza UTF-8
            $data = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $data);
            $data = mb_convert_encoding($data, 'UTF-8', 'UTF-8');
            return $data;
        }
        
        if (is_array($data)) {
            $sanitized = [];
            foreach ($data as $key => $value) {
                $sanitized[$this->sanitize_data_for_json($key)] = $this->sanitize_data_for_json($value);
            }
            return $sanitized;
        }
        
        return $data;
    }

    /**
     * Limpeza profunda de dados para JSON
     * 
     * @param mixed $data Dados a serem limpos
     * @return mixed Dados limpos
     */
    private function deep_clean_data($data) {
        if (is_string($data)) {
            // Remove todos os caracteres não-ASCII problemáticos
            $data = preg_replace('/[^\x20-\x7E]/', '', $data);
            return $data;
        }
        
        if (is_array($data)) {
            $clean = [];
            foreach ($data as $key => $value) {
                if (is_string($key)) {
                    $clean_key = preg_replace('/[^\x20-\x7E]/', '', $key);
                } else {
                    $clean_key = $key;
                }
                $clean[$clean_key] = $this->deep_clean_data($value);
            }
            return $clean;
        }
        
        return $data;
    }

    /**
     * Gera uma imagem usando DALL-E 3
     * 
     * @param string $prompt Descrição da imagem a ser gerada
     * @param string $size Tamanho da imagem (1024x1024, 1792x1024, 1024x1792)
     * @param string $quality Qualidade da imagem (standard, hd)
     * @return string|WP_Error URL da imagem gerada ou erro
     */
    public function generate_image($prompt, $size = '1024x1024', $quality = 'standard', $model = null) {
        if (empty($this->api_key)) {
            return ci9aip_is_wp_error(new WP_Error('no_api_key', 'OpenAI API key ausente'));
        }

        if (empty($prompt)) {
            return ci9aip_is_wp_error(new WP_Error('empty_prompt', 'Prompt da imagem não pode estar vazio'));
        }

        $resolvedModel = is_string($model) && $model !== '' ? $model : 'dall-e-3';
        $data = [
            'model' => $resolvedModel,
            'prompt' => $prompt,
            'size' => $size,
            'quality' => $quality,
            'n' => 1
        ];

        if (function_exists('ci9aip_aip_log')) { ci9aip_aip_log('Gerando imagem', ['model' => $resolvedModel, 'size' => $size, 'quality' => $quality]); }
        $response = $this->make_request('/images/generations', $data, 'POST');

        if ($response === false) {
            return ci9aip_is_wp_error(new WP_Error('api_request_failed', 'Error generating image via API'));
        }

        if (isset($response['data'][0]['url'])) {
            return $response['data'][0]['url'];
        }

        return ci9aip_is_wp_error(new WP_Error('invalid_image_response', 'Resposta inválida da API de geração de imagem'));
    }
    
    /**
     * Fallback cURL request method
     */
    private function make_curl_request($url, $args) {
        if (!function_exists('curl_init')) {
            return ci9aip_is_wp_error(new WP_Error('curl_not_available', 'cURL not available'));
        }
        
        $ch = curl_init();
        
        // Set cURL options
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $args['headers']);
        curl_setopt($ch, CURLOPT_POST, $args['method'] === 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $args['body']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'WordPress/AI-power');
        
        // Execute request
        $body = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            return ci9aip_is_wp_error(new WP_Error('curl_error', 'cURL error: ' . $error));
        }
        
        if ($http_code !== 200) {
            return ci9aip_is_wp_error(new WP_Error('http_error', 'HTTP error: ' . $http_code));
        }
        
        // Return response in wp_remote_request format
        return array(
            'body' => $body,
            'response' => array('code' => $http_code)
        );
    }
}


