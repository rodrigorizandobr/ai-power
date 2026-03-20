<?php
/**
 * Agent Pipeline Class
 *
 * Handles the processing and execution of AI agents in the pipeline.
 *
 * @package AI-Power
 * @since 1.0.0
 */

defined('ABSPATH') or die('No script kiddies please!');

// Dependencies will be loaded by autoloader

/**
 * Class ci9aip_Agent_Pipeline
 *
 * Manages the execution pipeline for AI agents, including processing inputs,
 * handling responses, and managing the flow between multiple agents.
 */
class ci9aip_Agent_Pipeline {

    /**
     * Retrieves the configured agents for a given prompt post.
     *
     * @param WP_Post $prompt_post The prompt post object.
     * @return array List of configured agents.
     */
    public static function get_agents(WP_Post $prompt_post): array {
        // Safety check for post object
        if (!$prompt_post || !is_object($prompt_post) || !isset($prompt_post->ID)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('Invalid prompt post object in get_agents', ['post' => $prompt_post]);
            }
            return [];
        }
        
        // Safe meta retrieval with error handling
        $raw = '';
        try {
            // Primeiro verificar se há dados temporários (da tela atual)
            $temp_meta = get_post_meta($prompt_post->ID, 'ci9aip_agents_temp', true);
            if (!empty($temp_meta) && !is_wp_error($temp_meta)) {
                $raw = $temp_meta;
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Using temporary agents data from screen', ['post_id' => $prompt_post->ID]);
                }
            } else {
                // Usar dados salvos normalmente
                $raw_meta = get_post_meta($prompt_post->ID, 'ci9aip_agents', true);
                $raw = is_wp_error($raw_meta) ? '' : $raw_meta;
            }
        } catch (Exception $e) {
            $raw = '';
        }
        if (function_exists('ci9aip_log')) {
            try {
                $type = gettype($raw);
                $len = is_string($raw) ? strlen($raw) : (is_array($raw) ? count($raw) : 0);
                $sample = is_string($raw) ? substr($raw, 0, 120) : '';
                $post_id = is_object($prompt_post) && isset($prompt_post->ID) ? (int)$prompt_post->ID : 'unknown';
                ci9aip_log('Agents meta fetched', ['post_id' => $post_id, 'type' => $type, 'len' => $len, 'sample' => $sample]);
            } catch (Exception $e) {
                // Silently ignore logging errors
            }
        }
        $agents = [];
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $agents = $decoded;
                if (function_exists('ci9aip_log')) { 
                try {
                    $post_id = is_object($prompt_post) && isset($prompt_post->ID) ? (int)$prompt_post->ID : 'unknown';
                    ci9aip_log('Agents meta json decoded', ['post_id' => $post_id, 'count' => count($agents)]); 
                } catch (Exception $e) {
                    // Silently ignore logging errors
                }
            }
            } else {
                if (function_exists('ci9aip_log')) { 
                    try {
                        $post_id = is_object($prompt_post) && isset($prompt_post->ID) ? (int)$prompt_post->ID : 'unknown';
                        ci9aip_log('Agents meta json decode failed', ['post_id' => $post_id, 'error' => json_last_error_msg()]); 
                    } catch (Exception $e) {
                        // Silently ignore logging errors
                    }
                }
            }
        } elseif (is_array($raw)) {
            // Meta may be stored as array already
            $agents = $raw;
            if (function_exists('ci9aip_log')) { 
                try {
                    $post_id = is_object($prompt_post) && isset($prompt_post->ID) ? (int)$prompt_post->ID : 'unknown';
                    ci9aip_log('Agents meta is array', ['post_id' => $post_id, 'count' => count($agents)]); 
                } catch (Exception $e) {
                    // Silently ignore logging errors
                }
            }
        }

        if (empty($agents)) {
            // Migração: cria um agent principal a partir dos campos antigos
            // Safe meta retrieval with error handling
            $instructions = '';
            $prompt_content = '';
            $model = '';
            $image_model = '';
            $no_featured = false;
            $assistant_id = '';
            
            try {
                // Verificar se há dados temporários de instruções (da tela atual)
                $temp_instructions = get_post_meta($prompt_post->ID, 'ci9aip_instructions_temp', true);
                if (!empty($temp_instructions) && !is_wp_error($temp_instructions)) {
                    $instructions = (string) $temp_instructions;
                } else {
                    $instructions_meta = get_post_meta($prompt_post->ID, 'ci9aip_instructions', true);
                    $instructions = is_wp_error($instructions_meta) ? '' : (string) $instructions_meta;
                }
                
                // Verificar se há dados temporários de prompt content (da tela atual)
                $temp_prompt_content = get_post_meta($prompt_post->ID, 'ci9aip_prompt_content_temp', true);
                if (!empty($temp_prompt_content) && !is_wp_error($temp_prompt_content)) {
                    $prompt_content = (string) $temp_prompt_content;
                } else {
                    $prompt_content_meta = get_post_meta($prompt_post->ID, 'ci9aip_prompt_content', true);
                    $prompt_content = is_wp_error($prompt_content_meta) ? '' : (string) $prompt_content_meta;
                }
                
                $model_meta = get_post_meta($prompt_post->ID, 'ci9aip_model', true);
                $model = is_wp_error($model_meta) ? '' : (string) $model_meta;
                
                $image_model_meta = get_post_meta($prompt_post->ID, 'ci9aip_image_model', true);
                $image_model = is_wp_error($image_model_meta) ? '' : (string) $image_model_meta;
                
                $no_featured_meta = get_post_meta($prompt_post->ID, 'ci9aip_no_featured_image', true);
                $no_featured = is_wp_error($no_featured_meta) ? false : ($no_featured_meta === '1');
                
                $assistant_id_meta = get_post_meta($prompt_post->ID, 'ci9aip_assistant_id', true);
                $assistant_id = is_wp_error($assistant_id_meta) ? '' : (string) $assistant_id_meta;
            } catch (Exception $e) {
                // Use defaults if meta retrieval fails
            }
            
            $agents = [[
                'id' => function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('agent-', true),
                'name' => 'Main Agent',
                'enabled' => true,
                'model' => $model ?: 'gpt-4o-mini',
                'instructions' => $instructions,
                'prompt_content' => $prompt_content,
                'image_model' => $image_model,
                'no_featured_image' => $no_featured,
                'assistant_id' => $assistant_id,
                'created_at' => function_exists('current_time') ? current_time('mysql') : date('Y-m-d H:i:s'),
                'updated_at' => function_exists('current_time') ? current_time('mysql') : date('Y-m-d H:i:s'),
            ]];
            if (function_exists('ci9aip_log')) { 
                $post_id = is_object($prompt_post) && isset($prompt_post->ID) ? (int)$prompt_post->ID : 'unknown';
                ci9aip_log('Agents meta empty, migrated fallback created', ['post_id' => $post_id]); 
            }
        }

        // Normaliza estrutura mínima
        $norm = [];
        foreach ($agents as $index => $originalAgent) {
            if (!is_array($originalAgent)) { continue; }
            $normalizedAgent = [];
            $normalizedAgent['id'] = isset($originalAgent['id']) && is_string($originalAgent['id']) && $originalAgent['id'] !== '' ? $originalAgent['id'] : (function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('agent-', true));
            $normalizedAgent['name'] = isset($originalAgent['name']) ? (string)$originalAgent['name'] : 'Agent';
            $normalizedAgent['enabled'] = isset($originalAgent['enabled']) ? (bool)$originalAgent['enabled'] : true;
            $normalizedAgent['model'] = isset($originalAgent['model']) && $originalAgent['model'] ? (string)$originalAgent['model'] : 'gpt-4o-mini';
            $normalizedAgent['instructions'] = isset($originalAgent['instructions']) ? (string)$originalAgent['instructions'] : '';
            $normalizedAgent['prompt_content'] = isset($originalAgent['prompt_content']) ? (string)$originalAgent['prompt_content'] : '';
            $normalizedAgent['image_model'] = isset($originalAgent['image_model']) ? (string)$originalAgent['image_model'] : '';
            $normalizedAgent['no_featured_image'] = !empty($originalAgent['no_featured_image']);
            $normalizedAgent['assistant_id'] = isset($originalAgent['assistant_id']) ? (string)$originalAgent['assistant_id'] : '';
            $normalizedAgent['created_at'] = isset($originalAgent['created_at']) ? (string)$originalAgent['created_at'] : (function_exists('current_time') ? current_time('mysql') : date('Y-m-d H:i:s'));
            $normalizedAgent['updated_at'] = function_exists('current_time') ? current_time('mysql') : date('Y-m-d H:i:s');
            $norm[] = $normalizedAgent;
            if (function_exists('ci9aip_log')) { 
                try {
                    $post_id = is_object($prompt_post) && isset($prompt_post->ID) ? (int)$prompt_post->ID : 'unknown';
                    ci9aip_log('Agent normalized', [
                        'post_id' => $post_id, 
                        'index' => $index, 
                        'original_name' => isset($originalAgent['name']) ? (string)$originalAgent['name'] : 'N/A',
                        'normalized_name' => $normalizedAgent['name'],
                        'original_id' => isset($originalAgent['id']) ? (string)$originalAgent['id'] : 'N/A',
                        'normalized_id' => $normalizedAgent['id']
                    ]); 
                } catch (Exception $e) {
                    // Silently ignore logging errors
                }
            }
        }
        if (function_exists('ci9aip_log')) { 
            try {
                $post_id = is_object($prompt_post) && isset($prompt_post->ID) ? (int)$prompt_post->ID : 'unknown';
                ci9aip_log('Agents normalization complete', [
                    'post_id' => $post_id, 
                    'input_count' => count($agents),
                    'output_count' => count($norm),
                    'final_names' => array_map(function($a) { return $a['name']; }, $norm)
                ]); 
            } catch (Exception $e) {
                // Silently ignore logging errors
            }
        }
        return $norm;
    }

    private static function process_variables_text(string $text, ?WP_Post $prompt_post = null): string {
        $context = [];
        // Add sources data to context if AI Prompt has sources selected
        if ($prompt_post) {
            $selected_sources = [];
            $ai_mode = 'aggregate';
            
            try {
                // Obtém os metadados diretamente
                $sources_meta = get_post_meta($prompt_post->ID, 'ci9aip_sources', true);
                $selected_sources = is_wp_error($sources_meta) ? [] : $sources_meta;
                
                $ai_mode_meta = get_post_meta($prompt_post->ID, 'ci9aip_ai_mode', true);
                $ai_mode = is_wp_error($ai_mode_meta) ? 'aggregate' : ($ai_mode_meta ?: 'aggregate');
                
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Sources meta retrieved (NO CACHE)', [
                        'prompt_id' => $prompt_post->ID,
                        'sources_meta_raw' => $sources_meta,
                        'selected_sources' => $selected_sources,
                        'ai_mode_meta_raw' => $ai_mode_meta,
                        'ai_mode' => $ai_mode,
                        'timestamp' => current_time('mysql')
                    ]);
                }
            } catch (Exception $e) {
                $selected_sources = [];
                $ai_mode = 'aggregate';
                
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Error retrieving sources meta', [
                        'prompt_id' => $prompt_post->ID,
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            if (!empty($selected_sources) && is_array($selected_sources)) {
                $sources_data = self::fetch_sources_data($selected_sources, $ai_mode);
                
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Variables processing debug', [
                        'prompt_id' => $prompt_post->ID,
                        'selected_sources' => $selected_sources,
                        'ai_mode' => $ai_mode,
                        'sources_data_count' => is_array($sources_data) ? count($sources_data) : 0,
                        'sources_data_sample' => is_array($sources_data) && !empty($sources_data) ? array_keys($sources_data) : 'empty'
                    ]);
                }
                
                if (!empty($sources_data)) {
                    $context['sources'] = $sources_data;
                    $context['ai_mode'] = $ai_mode;
                } else {
                    if (function_exists('ci9aip_log')) {
                        ci9aip_log('No sources data returned', [
                            'prompt_id' => $prompt_post->ID,
                            'selected_sources' => $selected_sources
                        ]);
                    }
                }
            } else {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('No sources selected for variables processing', [
                        'prompt_id' => $prompt_post->ID,
                        'selected_sources' => $selected_sources
                    ]);
                }
            }
        }
        
        // Process variables with context
        try {
            return ci9aip_Variables_Processor::process_variables($text, $context);
        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('Variables processing failed', [
                    'error' => $e->getMessage(),
                    'text_length' => strlen($text),
                    'context_keys' => array_keys($context)
                ]);
            }
            // Return original text if processing fails
            return $text;
        }
    }

    private static function build_messages(array $agent, string $initial_input, ?array $post_json, $sources_payload, array $thread_messages = [], ?WP_Post $prompt_post = null): array {
        // IMPORTANTE: Processamento de variáveis SEMPRE em tempo real
        // As variáveis são processadas dinamicamente a cada execução para garantir dados atualizados
        $instructions = self::process_variables_text((string)$agent['instructions'], $prompt_post);
        $prompt_content = self::process_variables_text((string)$agent['prompt_content'], $prompt_post);

        $parts = [];
        if ($prompt_content !== '') { $parts[] = "CONTENT PROMPT:\n" . $prompt_content; }
        if ($post_json) { $parts[] = "CONTEXT POST JSON:\n" . wp_json_encode($post_json, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); }
        if ($sources_payload) { $parts[] = "SOURCES:\n" . (is_string($sources_payload) ? $sources_payload : wp_json_encode($sources_payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)); }
        if ($initial_input !== '') { $parts[] = "INITIAL INPUT:\n" . $initial_input; }

        $user_content = implode("\n\n", $parts);

        $messages = [];
        // Mensagens históricas (pseudo-thread) antes
        foreach ($thread_messages as $m) {
            if (!is_array($m) || empty($m['role']) || empty($m['content'])) { continue; }
            $messages[] = [ 'role' => (string)$m['role'], 'content' => (string)$m['content'] ];
        }
        // Mensagens atuais
        $messages[] = [ 'role' => 'system', 'content' => (string)$instructions ];
        $messages[] = [ 'role' => 'user', 'content' => (string)$user_content ];
        return $messages;
    }

    private static function clean_and_decode_json(string $content) {
        // Base cleaning
        $clean = (string) $content;
        // Remove BOM
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $clean);
        // Strip code-fence markers but keep inner content
        $clean = str_replace(["```json", "```JSON", "```"], '', $clean);
        $clean = trim($clean);
        // Normalize quotes and remove control chars
        $clean = str_replace(["\u201C", "\u201D", "\u2018", "\u2019"], '"', $clean);
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $clean);
        
        // CORREÇÃO ESPECÍFICA: Se a resposta é apenas "1", isso indica um problema na API
        if ($clean === '1' || $clean === '0' || (is_numeric($clean) && strlen($clean) < 5)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('API returned invalid numeric response', [
                    'response' => $clean,
                    'length' => strlen($clean),
                    'is_numeric' => is_numeric($clean)
                ]);
            }
            return new WP_Error('api_invalid_response', 'API retornou resposta inválida: "' . $clean . '". Verifique a API key do OpenAI e tente novamente.');
        }

        // Log the cleaned content for debugging
        if (function_exists('ci9aip_log')) {
            ci9aip_log('JSON cleaning debug - DETAILED', [
                'original_length' => strlen($content),
                'cleaned_length' => strlen($clean),
                'original_content' => $content, // Log completo do conteúdo original
                'cleaned_content' => $clean,    // Log completo do conteúdo limpo
                'content_type' => gettype($content),
                'is_numeric' => is_numeric($clean),
                'equals_one' => ($clean === '1'),
                'first_char' => strlen($clean) > 0 ? $clean[0] : 'EMPTY',
                'last_char' => strlen($clean) > 0 ? $clean[strlen($clean) - 1] : 'EMPTY',
                'char_codes' => array_map('ord', str_split(substr($clean, 0, 10))),
                'cleaned_preview' => substr($content, 0, 500) . '...',
                'cleaned_tail' => substr($content, -200),
                'cleaned_preview_clean' => substr($clean, 0, 500) . '...',
                'cleaned_tail_clean' => substr($clean, -200)
            ]);
        }

        // Try direct decode first
        $json = json_decode($clean, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            return $json;
        }

        // Check if response appears to be truncated
        if (strlen($clean) > 100) {
            $last_char = substr($clean, -1);
            if ($last_char !== '}' && $last_char !== ']') {
                if (function_exists('ci9aip_log')) {
            ci9aip_log('JSON appears truncated', [
                        'last_char' => $last_char,
                        'content_length' => strlen($clean),
                        'content_tail' => substr($clean, -100)
                    ]);
                }
                
                // Try to find the last complete JSON structure
                $last_brace_pos = strrpos($clean, '}');
                if ($last_brace_pos !== false) {
                    $candidate = substr($clean, 0, $last_brace_pos + 1);
                    $json_truncated = json_decode($candidate, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($json_truncated)) {
                        if (function_exists('ci9aip_log')) {
            ci9aip_log('JSON truncated but recovered', [
                                'original_length' => strlen($clean),
                                'recovered_length' => strlen($candidate),
                                'recovered_keys' => array_keys($json_truncated)
                            ]);
                        }
                        return $json_truncated;
                    }
                }
            }
        }
        
        // Additional check: if the content seems to be cut off in the middle of a field
        if (strlen($clean) > 200) {
            $last_quote_pos = strrpos($clean, '"');
            if ($last_quote_pos !== false) {
                $after_last_quote = substr($clean, $last_quote_pos + 1);
                if (strlen($after_last_quote) < 50 && !str_contains($after_last_quote, '}')) {
                    if (function_exists('ci9aip_log')) {
            ci9aip_log('JSON appears to be cut off in middle of field', [
                            'content_length' => strlen($clean),
                            'after_last_quote' => $after_last_quote,
                            'last_quote_pos' => $last_quote_pos
                        ]);
                    }
                    
                    // Try to find the last complete field
                    $last_complete_field = self::find_last_complete_json_field($clean);
                    if ($last_complete_field !== false) {
                        if (function_exists('ci9aip_log')) {
            ci9aip_log('JSON field recovery attempted', [
                                'original_length' => strlen($clean),
                                'recovered_length' => strlen($last_complete_field)
                            ]);
                        }
                        return $last_complete_field;
                    }
                }
            }
        }

        // Try to extract the first balanced JSON object using a safe scanner
        $len = strlen($clean);
        $start = strpos($clean, '{');
        if ($start !== false) {
            $depth = 0; $inStr = false; $esc = false; $end = null;
            for ($i = $start; $i < $len; $i++) {
                $ch = $clean[$i];
                if ($inStr) {
                    if ($esc) { $esc = false; continue; }
                    if ($ch === '\\') { $esc = true; continue; }
                    if ($ch === '"') { $inStr = false; continue; }
                    continue;
                } else {
                    if ($ch === '"') { $inStr = true; continue; }
                    if ($ch === '{') { $depth++; continue; }
                    if ($ch === '}') { $depth--; if ($depth === 0) { $end = $i; break; } }
                }
            }
            if ($end !== null && $end > $start) {
                $candidate = substr($clean, $start, $end - $start + 1);
                $json2 = json_decode($candidate, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($json2)) { return $json2; }
            }
        }

        // Attempt to remove trailing commas before } or ] and retry
        $fixed = preg_replace('/,(\s*[\]}])/', '$1', $clean);
        if (is_string($fixed)) {
            $json3 = json_decode($fixed, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json3)) {
                return $json3;
            }
        }

        // Try to fix common JSON issues
        $fixed2 = $clean;
        // Remove any trailing content after the last }
        $last_brace = strrpos($fixed2, '}');
        if ($last_brace !== false) {
            $fixed2 = substr($fixed2, 0, $last_brace + 1);
            $json4 = json_decode($fixed2, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json4)) {
                if (function_exists('ci9aip_log')) {
            ci9aip_log('JSON fixed by removing trailing content', [
                        'original_length' => strlen($clean),
                        'fixed_length' => strlen($fixed2)
                    ]);
                }
                return $json4;
            }
        }

        // Final attempt: try to create a minimal valid JSON from what we have
        $minimal_json = self::create_minimal_json_from_truncated($clean);
        if ($minimal_json !== false) {
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Created minimal JSON as last resort', [
                    'original_length' => strlen($clean),
                    'minimal_json' => $minimal_json
                ]);
            }
            return $minimal_json;
        }
        
        // Fallback: return detailed error with snippet
        $snippet = mb_substr($clean, 0, 400);
        return new WP_Error('json_decode_failed', 'Failed to decode JSON: ' . json_last_error_msg() . '. Snippet: ' . $snippet);
    }

    /**
     * Processa a resposta de um agente.
     *
     * @param mixed  $response    A resposta do agente.
     * @param string $agent_id    ID do agente.
     * @param string $agent_name  Nome do agente.
     * @return mixed|WP_Error A resposta processada ou objeto de erro.
     */
    private function process_agent_response($response, $agent_id, $agent_name) {
        if (is_wp_error($response)) {
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent response error', [
                    'agent_id' => $agent_id,
                    'agent_name' => $agent_name,
                    'error' => $response->get_error_message()
                ]);
            }
            return $response;
        }

        if (!is_array($response)) {
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent response invalid format', [
                    'agent_id' => $agent_id,
                    'agent_name' => $agent_name,
                    'response_type' => gettype($response),
                    'response' => $response
                ]);
            }
            return new WP_Error('invalid_response_format', 'Formato de resposta inválido do agente');
        }

        // Log response details for debugging
        if (function_exists('aip_log')) {
            $response_log = array(
                'agent_id' => $agent_id,
                'agent_name' => $agent_name,
                'response_keys' => array_keys($response),
                'response_length' => strlen(json_encode($response))
            );
            
            // Check for content field
            if (isset($response['content'])) {
                $response_log['content_length'] = strlen($response['content']);
                $response_log['content_preview'] = substr($response['content'], 0, 100) . '...';
            }
            
            ci9aip_log('Agent RAW RESPONSE', $response_log);
        }

        // Validate required fields
        $required_fields = ['title', 'excerpt', 'content', 'tags', 'image_prompt'];
        foreach ($required_fields as $field) {
            if (!isset($response[$field])) {
                if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent response missing required field', [
                        'agent_id' => $agent_id,
                        'agent_name' => $agent_name,
                        'missing_field' => $field,
                        'available_fields' => array_keys($response)
                    ]);
                }
                return new WP_Error('missing_required_field', 'Campo obrigatório ausente: ' . $field);
            }
        }

        // Validate content field specifically
        if (empty($response['content']) || strlen($response['content']) < 50) {
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent response content too short', [
                    'agent_id' => $agent_id,
                    'agent_name' => $agent_name,
                    'content_length' => strlen($response['content']),
                    'content_preview' => substr($response['content'], 0, 200)
                ]);
            }
            return new WP_Error('content_too_short', 'Conteúdo do agente muito curto ou vazio');
        }

        // Log successful response
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent response processed successfully', [
                'agent_id' => $agent_id,
                'agent_name' => $agent_name,
                'title_length' => strlen($response['title']),
                'excerpt_length' => strlen($response['excerpt']),
                'content_length' => strlen($response['content']),
                'tags_count' => count($response['tags'])
            ]);
        }

        return $response;
    }







    /**
     * Verifica se o agente pode ser executado
     * Esta função está simplificada para sempre permitir execução,
     * pois o run_pipeline automaticamente executa todos os agentes anteriores
     */
    public static function can_execute_agent(WP_Post $prompt_post, string $target_agent_id): bool {
        $agents = self::get_agents($prompt_post);
        $enabled_agents = array_values(array_filter($agents, function($a){ return !empty($a['enabled']); }));
        
        if (empty($enabled_agents)) return false;

        // O primeiro agente sempre pode executar (não tem pré-requisitos)
        if (!empty($enabled_agents) && (string)$enabled_agents[0]['id'] === $target_agent_id) {
            return true;
        }

        // Permitir execução de qualquer agente porque o pipeline automaticamente
        // executa todos os agentes anteriores
        if (function_exists('ci9aip_log')) {
            ci9aip_log('can_execute_agent: allowing execution (pipeline will handle dependencies)', [
                'prompt_id' => $prompt_post->ID,
                'target_agent' => $target_agent_id
            ]); 
        }
        
        return true;
    }

    /**
     * Obtém o resultado de um agente específico
     */
    /**
     * Obtém o resultado de um agente específico.
     *
     * @param WP_Post $prompt_post    O objeto post do prompt.
     * @param string  $agent_id       O ID do agente a ser executado.
     * @param string  $initial_input  A entrada inicial para o agente.
     * @param mixed   $sources_payload Dados de fontes adicionais (opcional).
     * @return mixed|null Resultado do agente ou null.
     */
    public static function get_agent_result(WP_Post $prompt_post, string $agent_id, string $initial_input = '', $sources_payload = null) {
        if (function_exists('ci9aip_log')) {
            ci9aip_log('get_agent_result START', [
                'prompt_id' => $prompt_post->ID,
                'agent_id' => $agent_id,
                'initial_input' => substr($initial_input, 0, 100)
            ]);
        }
        
                return null;
    }

    /**
     * Fetch and process data from selected sources for preview
     * Public method for use in AJAX preview
     */
    /**
     * Busca e processa dados das fontes selecionadas para preview.
     * Método público para uso em preview AJAX.
     *
     * @param array  $source_ids IDs das fontes a serem buscadas.
     * @param string $ai_mode    Modo de IA a ser utilizado.
     * @return array Dados processados das fontes.
     */
    public static function fetch_sources_data_for_preview(array $source_ids, string $ai_mode): array {
        return self::fetch_sources_data($source_ids, $ai_mode);
    }

    /**
     * Fetch and process data from selected sources
     * Returns structured data for use in variables processor
     */
    /**
     * Busca e processa dados das fontes selecionadas.
     *
     * @param array  $source_ids IDs das fontes a serem buscadas.
     * @param string $ai_mode    Modo de IA a ser utilizado.
     * @return array Dados processados das fontes.
     */
    private static function fetch_sources_data(array $source_ids, string $ai_mode): array {
        if (empty($source_ids)) {
            return [];
        }

        require_once ci9aip_PLUGIN_DIR . 'includes/sources/source-manager.php';
        $source_manager = new ci9aip_Source_Manager();

        $sources_data = [];
        
        foreach ($source_ids as $source_id) {
            $source_post = get_post($source_id);
            if (!$source_post || $source_post->post_type !== ci9aip_CPT_AI_SOURCE) {
                continue;
            }

            try {
                $items = $source_manager->fetch_items_from_source($source_post);
                if (!empty($items) && is_array($items)) {
                    $sources_data[] = $items; // Each source as a separate array
                    if (function_exists('ci9aip_log')) {
                        ci9aip_log('Source items fetched', [
                            'source_id' => $source_id,
                            'source_title' => $source_post->post_title,
                            'items_count' => count($items)
                        ]);
                    }
                }
            } catch (Exception $e) {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Error fetching source items', [
                        'source_id' => $source_id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        return $sources_data;
    }

    /**
     * Executa o pipeline de agentes para um prompt específico.
     *
     * Processa a entrada inicial através de uma série de agentes configurados,
     * gerenciando o fluxo de dados entre eles e retornando o resultado final.
     *
     * @param WP_Post $prompt_post    O objeto post do prompt.
     * @param string  $initial_input  A entrada inicial para o primeiro agente.
     * @param mixed   $sources_payload Dados de fontes adicionais (opcional).
     * @param string|null $until_agent_id ID do agente até onde executar o pipeline (opcional).
     * @param bool    $generate_image   Se deve gerar imagem no último agente (opcional).
     * @return array|WP_Error Resultado do processamento do pipeline ou erro.
     */
    public static function run_pipeline(WP_Post $prompt_post, string $initial_input, $sources_payload = null, $until_agent_id = null, bool $generate_image = false) {
        // CACHE CLEANUP: Limpar prompts de imagem armazenados para garantir geração única
        delete_post_meta($prompt_post->ID, 'ci9aip_prompt_image');
        
        $agents = self::get_agents($prompt_post);
        $enabled_agents = array_values(array_filter($agents, function($a){ return !empty($a['enabled']); }));
        if (empty($enabled_agents)) {
            return new WP_Error('no_agents', 'No enabled agents.');
        }

        // Sources are now handled via [sources] tag in variables processor
        // No automatic concatenation

        $openai = new ci9aip_OpenAI_Service();
        $post_json = null; // contexto encadeado
        $last_result = null;
        $total_agents = count($enabled_agents);
        $current_agent_index = 0;

        // Carrega contexto persistente por agente (pseudo-thread) - apenas se habilitado
        $context_map = [];
        $persistent_context_enabled = function_exists('ci9aip_is_agent_persistent_context_enabled') ? ci9aip_is_agent_persistent_context_enabled() : true;
        
        if ($persistent_context_enabled) {
            $context_map = get_post_meta($prompt_post->ID, 'ci9aip_agent_context', true);
            if (!is_array($context_map)) { $context_map = []; }
        }
        
        $max_messages_per_agent = function_exists('apply_filters') ? (int) apply_filters('ci9aip_max_thread_messages', 6) : 6;
        $max_chars_per_message = function_exists('apply_filters') ? (int) apply_filters('ci9aip_max_thread_message_chars', 2000) : 2000;

        // Log pipeline start with detailed context
        if (function_exists('ci9aip_log_pipeline')) {
            ci9aip_log_pipeline('start', [
                'prompt_id' => $prompt_post->ID,
                'prompt_title' => $prompt_post->post_title,
                'total_agents' => $total_agents,
                'persistent_context_enabled' => $persistent_context_enabled,
                'enabled_agents' => count($enabled_agents),
                'generate_image' => $generate_image,
                'initial_input_length' => strlen($initial_input),
                'has_sources_payload' => !empty($sources_payload),
                'until_agent_id' => $until_agent_id
            ]);
        }

        foreach ($enabled_agents as $agent) {
            $current_agent_index++;
            $is_last_agent = ($current_agent_index === $total_agents);

            $agent_id = (string)$agent['id'];
            $agent_name = (string)($agent['name'] ?? 'Agent');
            $thread_messages = isset($context_map[$agent_id]) && is_array($context_map[$agent_id]) ? $context_map[$agent_id] : [];
            
            // Log agent start with detailed context
            if (function_exists('ci9aip_log_pipeline')) {
                ci9aip_log_pipeline('agent_start', [
                    'prompt_id' => $prompt_post->ID,
                    'agent_id' => $agent_id,
                    'agent_name' => $agent_name,
                    'agent_index' => $current_agent_index,
                    'is_last_agent' => $is_last_agent,
                    'model' => $agent['model'] ?? 'gpt-4o-mini',
                    'instructions_length' => strlen($agent['instructions'] ?? ''),
                    'prompt_content_length' => strlen($agent['prompt_content'] ?? ''),
                    'thread_messages_count' => count($thread_messages),
                    'assistant_id' => $agent['assistant_id'] ?? ''
                ]);
            }

            // Modelo selecionado no agent
            $model = is_string($agent['model']) && $agent['model'] !== '' ? $agent['model'] : 'gpt-4o-mini';
            // Assistants só se o modelo for suportado pela Assistants API v2
            $assistants_supported = false;
            if (is_object($openai) && method_exists($openai, 'resolve_assistants_model')) {
                $assistants_supported = ($openai->resolve_assistants_model($model) === $model);
            }

            // Carrega/gera assistant_id por agent apenas se suportado; caso contrário, força Chat Completions
            $assistant_id = isset($agent['assistant_id']) ? (string)$agent['assistant_id'] : '';
            if (!$assistants_supported) {
                if (function_exists('ci9aip_log')) { ci9aip_log('Assistants disabled for this agent due to unsupported model', ['prompt_id' => $prompt_post->ID, 'agent_id' => $agent_id, 'model' => $model]); }
                $assistant_id = '';
            }
            // Valida formato de assistant_id (API v2 exige prefixo 'asst_')
            if ($assistant_id !== '' && strpos($assistant_id, 'asst_') !== 0) {
                if (function_exists('ci9aip_log')) { ci9aip_log('Agent assistant_id invalid, will recreate', ['prompt_id' => $prompt_post->ID, 'agent_id' => $agent_id, 'assistant_id' => $assistant_id]); }
                $assistant_id = '';
            }
            // Criação/atualização do assistant
            $name = isset($agent['name']) ? (string)$agent['name'] : 'Agent';
            $instr = self::process_variables_text((string)$agent['instructions'], $prompt_post);
            
            // Assistants removidos - usando apenas chat/completions
            $assistants_supported = false;
            $assistant_id = '';
            $thread_id = '';
            if (function_exists('ci9aip_log')) { ci9aip_log('Agent thread loaded', ['prompt_id' => $prompt_post->ID, 'agent_id' => $agent_id, 'thread_id' => $thread_id ? $thread_id : '(none)']); }

            $messages = self::build_messages($agent, $initial_input, $post_json, $sources_payload, $thread_messages, $prompt_post);
            

            $is_target_agent = $until_agent_id && (string)$agent['id'] === (string)$until_agent_id;

            // Usando apenas chat/completions (assistants removidos)
            if (function_exists('ci9aip_log')) { ci9aip_log('Agent START (chat completions)', [ 'agent_id' => (string)$agent['id'], 'name' => (string)$agent['name'], 'model' => $model, 'is_last' => $is_last_agent ]); }
            $result = $openai->run_assistant(null, null, $model, $messages);
            if (is_wp_error($result)) { return $result; }
            if (function_exists('ci9aip_log_blob') && defined('ci9aip_LOG_RESPONSES') && ci9aip_LOG_RESPONSES) { ci9aip_log_blob('Agent RAW RESPONSE', (string)$result, 'response'); }
            $parsed = self::clean_and_decode_json((string)$result);
            if (is_wp_error($parsed)) { return $parsed; }

            // Se é o último agente e tem image_prompt, gera a imagem
            if ($is_last_agent && $generate_image && is_array($parsed) && !empty($parsed['image_prompt']) && empty($parsed['image_url'])) {
                $no_featured = get_post_meta($prompt_post->ID, 'ci9aip_no_featured_image', true) === '1';
                if (!$no_featured) {
                    $image_model = get_post_meta($prompt_post->ID, 'ci9aip_image_model', true) ?: '';
                    $img = $openai->generate_image((string)$parsed['image_prompt'], '1024x1024', 'standard', $image_model ?: null);
                    if (!is_wp_error($img) && is_string($img) && $img !== '') {
                        $parsed['image_url'] = $img;
                        if (function_exists('ci9aip_log')) { ci9aip_log('Image generated for last agent', ['prompt_id' => $prompt_post->ID, 'agent_id' => $agent_id, 'image_url' => $img]); }
                    }
                }
            }

            // Atualiza contexto com um resumo útil da interação
            // Recorta conteúdo para limitar crescimento
            $assistant_summary = '';
            if (is_array($parsed)) {
                if (!empty($parsed['title'])) { $assistant_summary = (string)$parsed['title']; }
                elseif (!empty($parsed['excerpt'])) { $assistant_summary = (string)$parsed['excerpt']; }
                elseif (!empty($parsed['content'])) { 
                    $content_string = (string)$parsed['content'];
                    $assistant_summary = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($content_string) : strip_tags($content_string);
                    $assistant_summary = mb_substr($assistant_summary, 0, 500); // Limit summary length
                }
                $assistant_summary = mb_substr($assistant_summary, 0, $max_chars_per_message);
            }

            // Guarda a última interação (user summary e assistant summary)
            $to_append = [];
            // Último user message (conteúdo passado na rodada atual)
            $last_user = end($messages);
            if (is_array($last_user) && isset($last_user['role']) && $last_user['role'] === 'user') {
                $to_append[] = [ 'role' => 'user', 'content' => mb_substr((string)$last_user['content'], 0, $max_chars_per_message) ];
            }
            if ($assistant_summary !== '') {
                $to_append[] = [ 'role' => 'assistant', 'content' => $assistant_summary ];
            }
            if (!empty($to_append)) {
                $thread_messages = array_merge($thread_messages, $to_append);
                // Limita o número de mensagens no pseudo-thread
                if (count($thread_messages) > $max_messages_per_agent) {
                    $thread_messages = array_slice($thread_messages, -1 * $max_messages_per_agent);
                }
                $context_map[$agent_id] = $thread_messages;
                
                // Salva contexto apenas se habilitado
                if ($persistent_context_enabled) {
                    update_post_meta($prompt_post->ID, 'ci9aip_agent_context', $context_map);
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('Agent context updated', [
                            'prompt_id' => $prompt_post->ID, 
                            'agent_id' => $agent_id, 
                            'messages' => count($thread_messages),
                            'persistent_context_enabled' => $persistent_context_enabled
                        ]); 
                    }
                } else {
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('Agent context not saved (disabled)', [
                            'prompt_id' => $prompt_post->ID, 
                            'agent_id' => $agent_id, 
                            'messages' => count($thread_messages),
                            'persistent_context_enabled' => $persistent_context_enabled
                        ]); 
                    }
                }
            }

            // Atualiza contexto encadeado do pipeline
            if (is_array($parsed)) {
                $post_json = $parsed;
                $last_result = $parsed;

                // Adiciona metadados sobre o pipeline
                $post_json['_pipeline_meta'] = [
                    'is_last_agent' => $is_last_agent,
                    'total_agents' => $total_agents,
                    'current_agent_index' => $current_agent_index,
                    'should_generate_image' => $generate_image && $is_last_agent
                ];

                if (function_exists('ci9aip_log')) { ci9aip_log('Agent DONE', [ 'agent_id' => (string)$agent['id'], 'name' => (string)$agent['name'], 'is_last' => $is_last_agent ]); }
            }

            if ($until_agent_id && (string)$agent['id'] === (string)$until_agent_id) {
                break;
            }
        }

        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Agent pipeline END', [ 'prompt_id' => $prompt_post->ID, 'ok' => is_array($last_result), 'generate_image' => $generate_image ]); 
        }
        return is_array($last_result) ? $last_result : new WP_Error('empty_pipeline_result', 'Pipeline returned empty result.');
    }

    /**
     * Attempts to find the last complete JSON field when content is truncated
     */
    /**
     * Tenta encontrar o último campo JSON completo quando o conteúdo está truncado.
     *
     * @param string $truncated_content O conteúdo JSON truncado.
     * @return string|null O último campo JSON completo ou null se não encontrado.
     */
    private static function find_last_complete_json_field($truncated_content) {
        // Look for the last complete field by finding the last "key": "value" pattern
        $pattern = '/"([^"]+)"\s*:\s*"([^"]*)"\s*,?\s*$/';
        if (preg_match($pattern, $truncated_content, $matches)) {
            $field_name = $matches[1];
            $field_value = $matches[2];
            
            // Try to construct a minimal valid JSON with the last complete field
            $minimal_json = '{"' . $field_name . '":"' . $field_value . '"}';
            $decoded = json_decode($minimal_json, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                if (function_exists('ci9aip_log')) {
                ci9aip_log('Created minimal JSON from last complete field', [
                        'field_name' => $field_name,
                        'field_value_length' => strlen($field_value),
                        'minimal_json' => $minimal_json
                    ]);
                }
                return $decoded;
            }
        }
        
        // If that fails, try to find any complete JSON structure
        $last_brace = strrpos($truncated_content, '}');
        if ($last_brace !== false) {
            $candidate = substr($truncated_content, 0, $last_brace + 1);
            $decoded = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Recovered JSON from last brace position', [
                        'original_length' => strlen($truncated_content),
                        'recovered_length' => strlen($candidate),
                        'recovered_keys' => array_keys($decoded)
                    ]);
                }
                return $decoded;
            }
        }
        
        return false;
    }
    
    /**
     * Creates a minimal valid JSON from truncated content as a last resort
     */
    private static function create_minimal_json_from_truncated($truncated_content) {
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Attempting to create minimal JSON from truncated content', [
                'content_length' => strlen($truncated_content),
                'content_preview' => substr($truncated_content, 0, 300) . '...'
            ]);
        }
        
        // Try to extract any complete fields we can find
        $fields = [];
        
        // Look for title field
        if (preg_match('/"title"\s*:\s*"([^"]+)"/', $truncated_content, $matches)) {
            $fields['title'] = $matches[1];
        }
        
        // Look for excerpt field
        if (preg_match('/"excerpt"\s*:\s*"([^"]+)"/', $truncated_content, $matches)) {
            $fields['excerpt'] = $matches[1];
        }
        
        // Look for tags field
        if (preg_match('/"tags"\s*:\s*\[([^\]]+)\]/', $truncated_content, $matches)) {
            $tags_content = $matches[1];
            $tags = [];
            if (preg_match_all('/"([^"]+)"/', $tags_content, $tag_matches)) {
                $tags = $tag_matches[1];
            }
            $fields['tags'] = $tags;
        }
        
        // Look for image_prompt field
        if (preg_match('/"image_prompt"\s*:\s*"([^"]+)"/', $truncated_content, $matches)) {
            $fields['image_prompt'] = $matches[1];
        }
        
        // For content, try to get as much as possible
        if (preg_match('/"content"\s*:\s*"([^"]*)/', $truncated_content, $matches)) {
            $content_start = $matches[1];
            // Try to find where the content field ends
            $content_pos = strpos($truncated_content, '"content"');
            if ($content_pos !== false) {
                $after_content = substr($truncated_content, $content_pos);
                $next_quote_pos = strpos($after_content, '",');
                if ($next_quote_pos !== false) {
                    $content = substr($after_content, 9, $next_quote_pos - 9); // 9 = length of '"content"'
                    $fields['content'] = $content;
                } else {
                    // If we can't find the end, use what we have
                    $fields['content'] = $content_start;
                }
            }
        }
        
        // If we have at least some fields, create a minimal JSON
        if (count($fields) >= 3) { // Require at least title, excerpt, and content
            $minimal_json = json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($minimal_json !== false) {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Successfully created minimal JSON', [
                        'fields_found' => array_keys($fields),
                        'minimal_json_length' => strlen($minimal_json)
                    ]);
                }
                return $fields;
            }
        }
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Failed to create minimal JSON', [
                'fields_found' => array_keys($fields),
                'required_fields' => 3
            ]);
        }
        
        return false;
    }
}


