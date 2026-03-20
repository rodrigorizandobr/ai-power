<?php
defined('ABSPATH') or die('No script kiddies please!');

// Definir constantes necessárias se não existirem
if (!defined('ci9aip_AI_PROMPTS_DIR')) {
    define('ci9aip_AI_PROMPTS_DIR', plugin_dir_path(__FILE__));
}

if (!defined('ci9aip_CPT_AI_PROMPT')) {
    define('ci9aip_CPT_AI_PROMPT', 'aip_prompt');
}

if (!defined('ci9aip_CPT_AI_SOURCE')) {
    define('ci9aip_CPT_AI_SOURCE', 'aip_source');
}

// Adiciona funções do WordPress se não existirem (para análise estática)
if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key, $single = false) {
        return '';
    }
}

if (!function_exists('ci9aip_is_wp_error')) {
    function ci9aip_is_wp_error($thing) {
        if (function_exists('is_wp_error')) {
            return is_wp_error($thing);
        }
        return false;
    }
}

if (!function_exists('ci9aip_log')) {
    function ci9aip_log($message, $context = array()) {
        error_log('AI Power: ' . $message . ' - ' . json_encode($context));
        return true;
    }
}

class ci9aip_Post_Generator {

    private $openai;

    public function __construct() {
        require_once ci9aip_AI_PROMPTS_DIR . 'openai-service.php';
require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
        $this->openai = new ci9aip_OpenAI_Service();
        if (function_exists('ci9aip_log')) { ci9aip_log('Post Generator inicializado'); }
    }

    public function generate_post($prompt_post) {

        $post_id = $prompt_post->ID;

        $instructions_user = get_post_meta($post_id, 'ci9aip_instructions', true);
        $instructions = $instructions_user;

        $model = get_post_meta($post_id, 'ci9aip_model', true);
        $content_prompt = get_post_meta($post_id, 'ci9aip_prompt_content', true);
        $image_prompt = get_post_meta($post_id, 'ci9aip_prompt_image', true);
        $image_model = get_post_meta($post_id, 'ci9aip_image_model', true);
        $no_featured_image = get_post_meta($post_id, 'ci9aip_no_featured_image', true) === '1';
        $category = get_post_meta($post_id, 'ci9aip_category', true);
        $status = get_post_meta($post_id, 'ci9aip_status', true);
        $author_meta = (int) get_post_meta($post_id, 'ci9aip_author_id', true);

        // Processa variáveis nos prompts
        require_once ci9aip_AI_PROMPTS_DIR . 'variables-processor.php';
        $instructions = ci9aip_Variables_Processor::process_variables($instructions);
        $content_prompt = ci9aip_Variables_Processor::process_variables($content_prompt);
        if (!empty($image_prompt)) {
            $image_prompt = ci9aip_Variables_Processor::process_variables($image_prompt);
        }

        // Executa pipeline de agents; o prompt_content e instruções são consumidos dentro de cada agent
        // Log post creation start with detailed context
        $creation_id = uniqid('post_', true);
        if (function_exists('ci9aip_log_post_creation')) {
            ci9aip_log_post_creation('start', [
                'prompt_id' => $post_id,
                'prompt_title' => get_the_title($post_id),
                'creation_id' => $creation_id,
                'method' => 'ai_pipeline'
            ]);
        }
        $json = ci9aip_Agent_Pipeline::run_pipeline($prompt_post, '', null, null, true); // generate_image = true para publicação
        if (ci9aip_is_wp_error($json)) { return $json; }

        $post_title = sanitize_text_field($json['title'] ?? $prompt_post->post_title);
        $post_excerpt = sanitize_textarea_field($json['excerpt'] ?? '');
        $post_content = $json['content'] ?? $cleaned_content;
        $tags = array_map('sanitize_text_field', $json['tags'] ?? []);

        // Verifica se deve gerar imagem baseado nos metadados do pipeline
        $should_generate_image = false;
        if (isset($json['_pipeline_meta']['should_generate_image'])) {
            $should_generate_image = $json['_pipeline_meta']['should_generate_image'];
        }

        $stored_image_prompt = get_post_meta($post_id, 'ci9aip_prompt_image', true);
        $generated_image_prompt = $json['image_prompt'] ?? '';

        $image_prompt_raw = trim($stored_image_prompt . ' ' . $generated_image_prompt);

        // Só gera imagem se for o último agent e não estiver desabilitado
        if ($should_generate_image && !$no_featured_image && !empty($image_prompt_raw)) {
            $image_prompt_final = str_replace(
                ['[POST_TITLE]', '[POST_CONTENT]', '[POST_excerpt]'],
                [$post_title, $post_content, $post_excerpt],
                $image_prompt_raw
            );

            if (function_exists('ci9aip_log')) { ci9aip_log('Gerando imagem de destaque', ['prompt_id' => $post_id, 'image_prompt' => $image_prompt_final]); }
            $image_url = $this->openai->generate_image($image_prompt_final, '1024x1024', 'standard', $image_model ?: null);
        } else {
            if (function_exists('ci9aip_log')) { ci9aip_log('Pulando geração de imagem', ['prompt_id' => $post_id, 'should_generate' => $should_generate_image, 'no_featured' => $no_featured_image, 'has_prompt' => !empty($image_prompt_raw)]); }
            $image_url = '';
        }

        if (ci9aip_is_wp_error($image_url)) {
            $image_url = '';
        }

        $new_post = [
            'post_title'   => $post_title,
            'post_content' => $post_content,
            'post_excerpt' => $post_excerpt,
            'post_status'  => $status ?: 'draft',
            'post_type'    => 'post',
        ];
        if ($author_meta > 0) {
            $new_post['post_author'] = $author_meta;
        }

        if (!empty($category) && term_exists((int)$category, 'category')) {
            $new_post['post_category'] = [(int)$category];
        }

        $post_id_created = wp_insert_post($new_post);
        // Log successful post creation
        if (function_exists('ci9aip_log_post_creation')) {
            ci9aip_log_post_creation('created', [
                'prompt_id' => $post_id,
                'prompt_title' => get_the_title($post_id),
                'new_post_id' => $post_id_created,
                'new_post_title' => get_the_title($post_id_created),
                'creation_id' => $creation_id,
                'method' => 'ai_pipeline'
            ]);
        }

        if (ci9aip_is_wp_error($post_id_created) || $post_id_created == 0) {
            return new WP_Error('post_create_failed', 'Failed to create post');
        }

        if (!empty($tags)) {
            wp_set_post_tags($post_id_created, $tags);
        }
        
        // Mark post as AI-generated for dashboard display
        update_post_meta($post_id_created, '_ai_power_created', '1');

        if (!empty($image_url)) {
            $imgResult = $this->set_featured_image($post_id_created, $image_url);
            if (ci9aip_is_wp_error($imgResult)) {
                if (function_exists('ci9aip_log')) { ci9aip_log('Error setting featured image', ['post_id' => $post_id_created, 'error' => $imgResult->get_error_message()]); }
            }
        }

        return $post_id_created;

    }

    /**
     * Create post from AI result data
     * Used when creating posts from source items with AI processing
     */
    public function create_post_from_ai_result($ai_result, $additional_meta = [], $source_item_data = null) {
        if (ci9aip_is_wp_error($ai_result)) {
            return $ai_result;
        }
        
        if (!is_array($ai_result)) {
            return new WP_Error('invalid_ai_result', __('Invalid AI result format', 'ai-power'));
        }
        
        // Extract data from AI result
        $post_title = sanitize_text_field($ai_result['title'] ?? __('Untitled AI Post', 'ai-power'));
        $post_content = wp_kses_post($ai_result['content'] ?? '');
        $post_excerpt = sanitize_textarea_field($ai_result['excerpt'] ?? '');
        $tags = array_map('sanitize_text_field', $ai_result['tags'] ?? []);
        $ai_generated_image = esc_url_raw($ai_result['image_url'] ?? '');
        
        // Create post data
        $post_data = [
            'post_title' => $post_title,
            'post_content' => $post_content,
            'post_excerpt' => $post_excerpt,
            'post_status' => 'draft',
            'post_type' => 'post',
            'meta_input' => array_merge([
                'ci9aip_ai_generated' => '1',
                'ci9aip_generation_date' => current_time('mysql'),
            ], $additional_meta)
        ];
        
        // Insert post
        $post_id = wp_insert_post($post_data);
        
        if (ci9aip_is_wp_error($post_id)) {
            return $post_id;
        }
        
        // Set tags
        if (!empty($tags)) {
            wp_set_post_tags($post_id, $tags);
        }
        
        // Mark post as AI-generated for dashboard display
        update_post_meta($post_id, '_ai_power_created', '1');
        
        // Handle featured image based on settings
        $prompt_id = $additional_meta['ci9aip_prompt_id'] ?? null;
        $no_featured_image = false;
        
        if ($prompt_id) {
            $no_featured_image = get_post_meta($prompt_id, 'ci9aip_no_featured_image', true) === '1';
        }
        
        $final_image_url = '';
        
        if (!$no_featured_image) {
            // Use AI generated image if available
            if (!empty($ai_generated_image)) {
                $final_image_url = $ai_generated_image;
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Using AI generated image for post', [
                        'component' => 'image_generation',
                        'type' => 'ai_generated',
                        'post_id' => $post_id,
                        'image_url' => $final_image_url
                    ]);
                }
            }
        } else {
            // When "Do not generate featured image" is checked, try to use source image
            if ($source_item_data && !empty($source_item_data['image_url'])) {
                $final_image_url = esc_url_raw($source_item_data['image_url']);
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Using source image (no AI generation)', [
                        'component' => 'image_generation',
                        'type' => 'source_image',
                        'post_id' => $post_id,
                        'source_image_url' => $final_image_url,
                        'no_featured_image' => $no_featured_image
                    ]);
                }
            }
        }
        
        // Set featured image if we have one
        if (!empty($final_image_url)) {
            $image_result = $this->set_featured_image($post_id, $final_image_url);
            if (ci9aip_is_wp_error($image_result)) {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Error setting featured image for AI post', [
                        'post_id' => $post_id,
                        'image_url' => $final_image_url,
                        'is_source_image' => $no_featured_image,
                        'error' => $image_result->get_error_message()
                    ]);
                }
            } else {
                // Add meta to track image source
                update_post_meta($post_id, 'ci9aip_image_source', $no_featured_image ? 'source' : 'ai_generated');
            }
        }
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('AI post created from result', [
                'post_id' => $post_id,
                'title' => $post_title,
                'has_image' => !empty($final_image_url),
                'image_source' => $no_featured_image ? 'source' : 'ai_generated',
                'tags_count' => count($tags)
            ]);
        }
        
        return $post_id;
    }

    private function process_agent_response($response, $agent_id, $agent_name) {
        if (ci9aip_is_wp_error($response)) {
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
        if (function_exists('ci9aip_log')) {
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

    private function set_featured_image($post_id, $image_url) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        // valida se é imagem antes de baixar
        $path = parse_url($image_url, PHP_URL_PATH) ?: '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $ok = in_array($ext, ['jpg','jpeg','png','webp','gif','bmp','svg'], true);
        if (!$ok) {
            $resp = wp_remote_head($image_url, ['timeout' => 10]);
            if (!ci9aip_is_wp_error($resp)) {
                $ct = strtolower((string) wp_remote_retrieve_header($resp, 'content-type'));
                $ok = strpos($ct, 'image/') === 0;
            }
        }
        if (!$ok) {
            return new WP_Error('invalid_image_url', 'URL não é uma imagem válida: ' . $image_url);
        }
        $tmp = ci9aip_download_url($image_url);
        if (ci9aip_is_wp_error($tmp)) {
            return $tmp;
        }

        $clean_name = sanitize_title(get_the_title($post_id)) . '-' . time() . '.png';

        $file_array = [
            'name'     => $clean_name,
            'tmp_name' => $tmp,
        ];

        $attachment_id = ci9aip_media_handle_sideload($file_array, $post_id);

        if (ci9aip_is_wp_error($attachment_id)) {
            @unlink($tmp);
            return $attachment_id;
        }

        ci9aip_set_post_thumbnail($post_id, $attachment_id);

        return true;
    }
}


