<?php
defined('ABSPATH') or die('No script kiddies please!');

/**
 * AI Power Plugin Configuration
 * 
 * This file contains core configuration constants and helper functions
 * for the AI Power WordPress plugin.
 * 
 * @package AI_Power
 * @since 1.0.0
 */

// Definições para análise estática
if (!function_exists('plugin_dir_path')) {
    function plugin_dir_path($file) { return dirname($file) . '/'; }
}
if (!function_exists('get_option')) {
    function get_option($option, $default = false) { return $default; }
}
if (!function_exists('update_option')) {
    function update_option($option, $value) { return true; }
}
if (!function_exists('wp_json_encode')) {
    function wp_json_encode($data) { return json_encode($data); }
}
if (!function_exists('get_bloginfo')) {
    function get_bloginfo($show = '') { return ''; }
}
if (!function_exists('is_admin')) {
    function is_admin() { return false; }
}
if (!function_exists('get_current_user_id')) {
    function get_current_user_id() { return 0; }
}
if (!function_exists('wp_get_current_user')) {
    function wp_get_current_user() { return (object)['ID' => 0, 'user_login' => '']; }
}
if (!function_exists('get_post')) {
    function get_post($post = null) { return null; }
}
if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key, $single = false) { return ''; }
}
if (!function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $accepted_args = 1) {}
}
if (!function_exists('flush_rewrite_rules')) {
    function flush_rewrite_rules() {}
}
if (!defined('DOING_AJAX')) {
    define('DOING_AJAX', false);
}
if (!defined('DOING_CRON')) {
    define('DOING_CRON', false);
}
if (!defined('ci9aip_VERSION')) {
    define('ci9aip_VERSION', '1.0.0');
}
if (!defined('ci9aip_START_TIME')) {
    define('ci9aip_START_TIME', time());
}

if (!defined('ci9aip_PLUGIN_NAME')) {
    define('ci9aip_PLUGIN_NAME', 'AI Power');
}

// Plugin prefix for keys, options, transients, etc.
if (!defined('ci9aip_PREFIX')) {
    define('ci9aip_PREFIX', 'ci9aip');
}

if (!defined('ci9aip_INC_DIR')) {
    define('ci9aip_INC_DIR', plugin_dir_path(dirname(__FILE__)) . 'includes/');
}

if (!defined('ci9aip_AI_PROMPTS_DIR')) {
    define('ci9aip_AI_PROMPTS_DIR', plugin_dir_path(dirname(__FILE__)) . 'includes/ai-prompts/');
}

if (!defined('ci9aip_SOURCES_DIR')) {
    define('ci9aip_SOURCES_DIR', plugin_dir_path(dirname(__FILE__)) . 'includes/sources/');
}

if (!defined('ci9aip_PLUGIN_DIR')) {
    define('ci9aip_PLUGIN_DIR', plugin_dir_path(dirname(__FILE__)) . '');
}

/**
 * Get the plugin prefix
 * 
 * @return string Plugin prefix
 * @since 1.0.0
 */
if (!function_exists('ci9aip_prefix')) {
    function ci9aip_prefix(): string {
        return defined('ci9aip_PREFIX') ? ci9aip_PREFIX : 'ci9aip';
    }
}

// Custom Post Type names
if (!defined('ci9aip_CPT_AI_PROMPT')) {
    define('ci9aip_CPT_AI_PROMPT', 'aip_prompt');
}
if (!defined('ci9aip_CPT_AI_SOURCE')) {
    define('ci9aip_CPT_AI_SOURCE', 'aip_source');
}
if (!defined('ci9aip_LEGACY_CPT_AI_PROMPT')) {
    define('ci9aip_LEGACY_CPT_AI_PROMPT', 'ai_prompt');
}
if (!defined('ci9aip_LEGACY_CPT_AI_SOURCE')) {
    define('ci9aip_LEGACY_CPT_AI_SOURCE', 'ai_source');
}

if (!defined('ci9aip_DEBUG_LOG')) {
    define('ci9aip_DEBUG_LOG', (int) get_option('ci9aip_debug_log', 1) === 1);
}

if (!defined('ci9aip_LOG_PROMPTS')) {
    define('ci9aip_LOG_PROMPTS', (int) get_option('ci9aip_log_prompts', 1) === 1);
}
if (!defined('ci9aip_LOG_RESPONSES')) {
    define('ci9aip_LOG_RESPONSES', (int) get_option('ci9aip_log_responses', 1) === 1);
}
if (!defined('ci9aip_LOG_MAX_CHARS')) {
    define('ci9aip_LOG_MAX_CHARS', 20000); // Limite fixo de caracteres para logs
}



// Buffer for logs that happen before WordPress is fully loaded
global $ci9aip_log_buffer;
$ci9aip_log_buffer = [];

/**
 * Log a message with optional context
 * 
 * @param mixed $message The message to log
 * @param array $context Optional context data
 * @return void
 * @since 1.0.0
 */
if (!function_exists('ci9aip_log')) {
    function ci9aip_log($message, $context = []) {
        // Enhanced logging system - structured like Kibana
        
        if (!ci9aip_DEBUG_LOG) {
            return;
        }
        try {
            $prefix = '[ci9aip] ';
            $original_message = $message;
            
            // Ensure message is string
            if (!is_string($message)) {
                $message = print_r($message, true);
            }
            
            // Safely encode context
            if (!empty($context)) {
                try {
                    if (function_exists('wp_json_encode')) {
                        $ctx = wp_json_encode($context, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                    } else {
                        $ctx = json_encode($context);
                    }
                    if ($ctx !== false) {
                        $message .= ' ' . $ctx;
                    }
                } catch (Exception $e) {
                    // If JSON encoding fails, use simple string representation
                    $message .= ' [context encoding failed]';
                }
            }
            
            // Always log to error_log (this should never fail)
            if (function_exists('error_log')) {
                error_log($prefix . $message);
            }
            
            // Handle database logging (optional)
            try {
                // Sempre usa o log do sistema, já que o custom post type foi removido
                ci9aip_create_database_log($original_message, $context);
                
                // Mantém o buffer para compatibilidade
                global $ci9aip_log_buffer;
                if (!isset($ci9aip_log_buffer)) {
                    $ci9aip_log_buffer = [];
                }
            } catch (Exception $e) {
                // Ignore database logging failures
            }
        } catch (Exception $e) {
            // Ultimate fallback - just try to log the basic message
            try {
                if (function_exists('error_log')) {
                    error_log('[ci9aip] Logging failed: ' . (is_string($message) ? $message : 'unknown message'));
                }
            } catch (Exception $e2) {
                // If even this fails, we give up silently
            }
        }
    }
}

/**
 * Create a database log entry
 * 
 * @param mixed $original_message The original message to log
 * @param array $context Optional context data
 * @return void
 * @since 1.0.0
 */
if (!function_exists('ci9aip_create_database_log')) {
    function ci9aip_create_database_log($original_message, $context = []) {
        try {
            // Enhanced structured logging with detailed context
            $structured_context = ci9aip_build_structured_log_context($original_message, $context);
            
            // Apenas registra no error_log já que o custom post type foi removido
            error_log('[ci9aip] Database log: ' . $structured_context['message'] . ' - ' . $structured_context['details_json']);
            
        } catch (Exception $e) {
            // Ignore log creation errors but log the failure
            error_log('[ci9aip] Failed to create database log: ' . $e->getMessage());
        }
    }
}

/**
 * Clean up old logs to maintain the maximum limit
 * 
 * @return void
 * @since 1.0.0
 */
if (!function_exists('ci9aip_cleanup_old_logs')) {
    function ci9aip_cleanup_old_logs() {
        // Função de limpeza de logs removida - não usa mais custom post type
        if (function_exists('error_log')) {
            error_log('[ci9aip] Log cleanup function called but has been disabled');
        }
        return;
    }
}

/**
 * Build structured log context similar to Kibana/ELK stack
 * 
 * @param mixed $original_message The original message
 * @param array $context Context data
 * @return array Structured log data
 */
if (!function_exists('ci9aip_build_structured_log_context')) {
    function ci9aip_build_structured_log_context($original_message, $context = []) {
        $message_str = is_string($original_message) ? $original_message : print_r($original_message, true);
        $message_lower = strtolower($message_str);
        
        // Determine log level/status
        $status = 'info';
        if (strpos($message_lower, 'error') !== false || strpos($message_lower, 'failed') !== false || strpos($message_lower, 'exception') !== false) {
            $status = 'error';
        } elseif (strpos($message_lower, 'warning') !== false || strpos($message_lower, 'warn') !== false) {
            $status = 'warning';
        } elseif (strpos($message_lower, 'success') !== false || strpos($message_lower, 'completed') !== false || strpos($message_lower, 'done') !== false) {
            $status = 'success';
        } elseif (strpos($message_lower, 'start') !== false || strpos($message_lower, 'begin') !== false) {
            $status = 'start';
        } elseif (strpos($message_lower, 'end') !== false || strpos($message_lower, 'finish') !== false) {
            $status = 'end';
        }
        
        // Determine component and type
        $component = 'system';
        $type = 'general';
        
        if (strpos($message_lower, 'agent') !== false || strpos($message_lower, 'pipeline') !== false) {
            $component = 'ai_agent';
            $type = 'pipeline';
        } elseif (strpos($message_lower, 'openai') !== false || strpos($message_lower, 'api') !== false) {
            $component = 'openai_api';
            $type = 'api_call';
        } elseif (strpos($message_lower, 'source') !== false) {
            $component = 'source';
            $type = 'data_fetch';
        } elseif (strpos($message_lower, 'prompt') !== false) {
            $component = 'ai_prompt';
            $type = 'execution';
        } elseif (strpos($message_lower, 'post') !== false && strpos($message_lower, 'creat') !== false) {
            $component = 'post_creation';
            $type = 'creation';
        } elseif (strpos($message_lower, 'image') !== false) {
            $component = 'image_generation';
            $type = 'generation';
        }
        
        // Override from context if provided
        if (!empty($context['component'])) {
            $component = $context['component'];
        }
        if (!empty($context['type'])) {
            $type = $context['type'];
        }
        
        // Build enhanced context with structured data
        $enhanced_context = array_merge($context, [
            // Timestamp and environment
            '@timestamp' => date('c'), // ISO 8601 format
            '@version' => AI_POWER_VERSION,
            'environment' => [
                'php_version' => PHP_VERSION,
                'wp_version' => get_bloginfo('version'),
                'plugin_version' => AI_POWER_VERSION,
                'memory_usage' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true),
                'execution_time' => microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']
            ],
            
            // Request context
            'request' => [
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                'uri' => $_SERVER['REQUEST_URI'] ?? 'CLI',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'localhost',
                'is_ajax' => defined('DOING_AJAX') && DOING_AJAX,
                'is_cron' => defined('DOING_CRON') && DOING_CRON,
                'is_admin' => is_admin()
            ],
            
            // User context
            'user' => [
                'id' => get_current_user_id(),
                'login' => wp_get_current_user()->user_login ?? 'guest',
                'roles' => wp_get_current_user()->roles ?? []
            ],
            
            // Log metadata
            'log' => [
                'level' => $status,
                'component' => $component,
                'type' => $type,
                'message' => $message_str,
                'file' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3)[1]['file'] ?? 'unknown',
                'line' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3)[1]['line'] ?? 0,
                'function' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3)[1]['function'] ?? 'unknown'
            ]
        ]);
        
        // Add specific context based on component
        switch ($component) {
            case 'ai_agent':
            case 'ai_prompt':
                if (isset($context['prompt_id'])) {
                    $prompt_post = get_post($context['prompt_id']);
                    if ($prompt_post) {
                        $enhanced_context['prompt'] = [
                            'id' => $prompt_post->ID,
                            'title' => $prompt_post->post_title,
                            'status' => $prompt_post->post_status,
                            'created' => $prompt_post->post_date,
                            'modified' => $prompt_post->post_modified
                        ];
                    }
                }
                if (isset($context['agent_id'])) {
                    $enhanced_context['agent'] = [
                        'id' => $context['agent_id'],
                        'name' => $context['agent_name'] ?? 'Unknown',
                        'model' => $context['model'] ?? 'Unknown'
                    ];
                }
                break;
                
            case 'source':
                if (isset($context['source_id'])) {
                    $source_post = get_post($context['source_id']);
                    if ($source_post) {
                        $source_type = get_post_meta($source_post->ID, 'ci9aip_source_type', true);
                        $enhanced_context['source'] = [
                            'id' => $source_post->ID,
                            'title' => $source_post->post_title,
                            'type' => $source_type,
                            'status' => $source_post->post_status,
                            'url' => get_post_meta($source_post->ID, 'ci9aip_source_url', true)
                        ];
                    }
                }
                break;
                
            case 'openai_api':
                $enhanced_context['api'] = [
                    'endpoint' => $context['endpoint'] ?? 'unknown',
                    'method' => $context['method'] ?? 'unknown',
                    'model' => $context['model'] ?? 'unknown',
                    'tokens_used' => $context['tokens_used'] ?? 0,
                    'response_time' => $context['response_time'] ?? 0
                ];
                break;
        }
        
        return [
            'component' => $component,
            'type' => $type,
            'status' => $status,
            'message' => $message_str,
            'context' => $enhanced_context,
            'details_json' => wp_json_encode($enhanced_context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
        ];
    }
}

/**
 * Enhanced API request logging with detailed context
 * 
 * @param string $endpoint API endpoint
 * @param array $request_data Request data
 * @param string $method HTTP method
 * @param string $model AI model being used
 * @param array $additional_context Additional context data
 * @return void
 */
if (!function_exists('ci9aip_log_api_request')) {
    function ci9aip_log_api_request($endpoint, $request_data = [], $method = 'POST', $model = '', $additional_context = []) {
        $context = array_merge([
            'component' => 'openai_api',
            'type' => 'request',
            'api' => [
                'endpoint' => $endpoint,
                'method' => $method,
                'model' => $model,
                'request_size' => strlen(json_encode($request_data)),
                'timestamp' => microtime(true),
                'request_id' => uniqid('req_', true)
            ],
            'request_data' => ci9aip_LOG_PROMPTS ? $request_data : ['logged' => false, 'reason' => 'disabled'],
            'environment' => [
                'memory_usage' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true)
            ]
        ], $additional_context);
        
        ci9aip_log('API Request: ' . $endpoint, $context);
    }
}

/**
 * Enhanced API response logging with detailed metrics
 * 
 * @param string $endpoint API endpoint
 * @param mixed $response_data Response data
 * @param float $response_time Response time in seconds
 * @param int $http_status HTTP status code
 * @param array $additional_context Additional context data
 * @return void
 */
if (!function_exists('ci9aip_log_api_response')) {
    function ci9aip_log_api_response($endpoint, $response_data = [], $response_time = 0, $http_status = 200, $additional_context = []) {
        $tokens_used = 0;
        if (isset($response_data['usage']['total_tokens'])) {
            $tokens_used = $response_data['usage']['total_tokens'];
        }
        
        $context = array_merge([
            'component' => 'openai_api',
            'type' => 'response',
            'api' => [
                'endpoint' => $endpoint,
                'http_status' => $http_status,
                'response_time' => $response_time,
                'response_size' => strlen(json_encode($response_data)),
                'tokens_used' => $tokens_used,
                'model_used' => $response_data['model'] ?? 'unknown',
                'timestamp' => microtime(true),
                'success' => $http_status >= 200 && $http_status < 300
            ],
            'response_data' => ci9aip_LOG_RESPONSES ? $response_data : ['logged' => false, 'reason' => 'disabled'],
            'performance' => [
                'memory_usage' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true)
            ]
        ], $additional_context);
        
        $status = $http_status >= 400 ? 'error' : 'success';
        ci9aip_log('API Response: ' . $endpoint . ' (' . $http_status . ')', $context);
    }
}

/**
 * Enhanced pipeline logging with execution tracking
 * 
 * @param string $event Event type (start, agent_start, agent_end, end)
 * @param array $pipeline_context Pipeline context data
 * @return void
 */
if (!function_exists('ci9aip_log_pipeline')) {
    function ci9aip_log_pipeline($event, $pipeline_context = []) {
        $context = array_merge([
            'component' => 'ai_agent',
            'type' => 'pipeline',
            'pipeline' => [
                'event' => $event,
                'timestamp' => microtime(true),
                'execution_id' => $pipeline_context['execution_id'] ?? uniqid('exec_', true)
            ],
            'prompt' => [
                'id' => $pipeline_context['prompt_id'] ?? null,
                'title' => $pipeline_context['prompt_title'] ?? null,
                'model' => $pipeline_context['model'] ?? null
            ],
            'agent' => [
                'id' => $pipeline_context['agent_id'] ?? null,
                'name' => $pipeline_context['agent_name'] ?? null
            ],
            'environment' => [
                'memory_usage' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true)
            ]
        ], $pipeline_context);
        
        ci9aip_log('Pipeline ' . ucfirst($event), $context);
    }
}

/**
 * Enhanced source logging with provider details
 * 
 * @param string $event Event type (fetch_start, fetch_end, parse, error)
 * @param array $source_context Source context data
 * @return void
 */
if (!function_exists('ci9aip_log_source')) {
    function ci9aip_log_source($event, $source_context = []) {
        $context = array_merge([
            'component' => 'source',
            'type' => 'processing',
            'source' => [
                'event' => $event,
                'timestamp' => microtime(true),
                'execution_id' => $source_context['execution_id'] ?? uniqid('src_', true)
            ],
            'provider' => [
                'type' => $source_context['provider_type'] ?? null,
                'url' => $source_context['url'] ?? null,
                'items_found' => $source_context['items_found'] ?? 0
            ],
            'performance' => [
                'execution_time' => $source_context['execution_time'] ?? null,
                'memory_usage' => memory_get_usage(true)
            ],
            'environment' => [
                'memory_usage' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true)
            ]
        ], $source_context);
        
        ci9aip_log('Source ' . ucfirst($event), $context);
    }
}

/**
 * Process buffered logs when WordPress is fully loaded
 * 
 * @since 1.0.0
 */
add_action('wp_loaded', function() {
    global $ci9aip_log_buffer;
    if (!empty($ci9aip_log_buffer)) {
        foreach ($ci9aip_log_buffer as $log_entry) {
            ci9aip_create_database_log($log_entry['message'], $log_entry['context']);
        }
        // Clear buffer after processing
        $ci9aip_log_buffer = [];
    }
}, 999); // High priority to ensure all other plugins are loaded

/**
 * Migrate legacy post types to new naming convention
 * 
 * @return void
 * @since 1.0.0
 */
if (!function_exists('ci9aip_migrate_post_types')) {
    function ci9aip_migrate_post_types() {
        global $wpdb;
        
        // Check if migration is needed and hasn't been done
        $migration_done = get_option('ci9aip_post_types_migrated', false);
        if ($migration_done) {
            return; // Migration already completed
        }
        

        // Migrate AI prompts: ai_prompt -> aip_prompt
        $prompts_updated = $wpdb->update(
            $wpdb->posts,
            ['post_type' => ci9aip_CPT_AI_PROMPT],
            ['post_type' => ci9aip_LEGACY_CPT_AI_PROMPT]
        );
        
        // Migrate AI sources: ai_source -> aip_source
        $sources_updated = $wpdb->update(
            $wpdb->posts,
            ['post_type' => ci9aip_CPT_AI_SOURCE],
            ['post_type' => ci9aip_LEGACY_CPT_AI_SOURCE]
        );
        
        // Log migration results
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Post type migration completed', [
                'logs_migrated' => $logs_migrated, // Logs migration removed - no longer using custom post type
                'prompts_migrated' => (int)$prompts_updated,
                'sources_migrated' => (int)$sources_updated
            ]);
        }
        
        // Mark migration as completed
        update_option('ci9aip_post_types_migrated', true);
        
        // Flush rewrite rules to ensure new post types work correctly
        flush_rewrite_rules();
    }
}

// Run migration on admin_init to ensure database is ready
add_action('admin_init', 'ci9aip_migrate_post_types', 5);

/**
 * Get environment context for logging
 * 
 * @return array Environment context data
 */
if (!function_exists('ci9aip_get_environment_context')) {
    function ci9aip_get_environment_context() {
        return [
            'plugin_version' => defined('ci9aip_VERSION') ? ci9aip_VERSION : 'unknown',
            'php_version' => PHP_VERSION,
            'wp_version' => function_exists('get_bloginfo') ? get_bloginfo('version') : 'unknown',
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'execution_time' => microtime(true) - (defined('ci9aip_START_TIME') ? ci9aip_START_TIME : $_SERVER['REQUEST_TIME_FLOAT'] ?? time()),
            'timestamp' => time(),
            'microtime' => microtime(true)
        ];
    }
}

/**
 * Enhanced post creation logging
 * 
 * @param string $event Event type (start, created, error)
 * @param array $post_context Post context data
 * @return void
 */
if (!function_exists('ci9aip_log_post_creation')) {
    function ci9aip_log_post_creation($event, $post_context = []) {
        $context = [
            'component' => 'post_creation',
            'type' => 'content_generation',
            'post' => array_merge([
                'event' => $event,
                'timestamp' => time(),
                'creation_id' => $post_context['creation_id'] ?? uniqid('post_', true)
            ], $post_context),
            'source' => [
                'id' => $post_context['source_id'] ?? null,
                'title' => $post_context['source_title'] ?? null,
                'url' => $post_context['source_url'] ?? null
            ],
            'prompt' => [
                'id' => $post_context['prompt_id'] ?? null,
                'title' => $post_context['prompt_title'] ?? null
            ],
            'environment' => ci9aip_get_environment_context()
        ];
        
        ci9aip_log('Post Creation ' . ucfirst($event), $context);
    }
}

/**
 * Log a large text blob (prompt or response) with size limits
 * 
 * @param string $label Label for the log entry
 * @param mixed $text The text to log
 * @param string $kind Type of content ('prompt' or 'response')
 * @param array $additional_context Additional context data
 * @return void
 */
if (!function_exists('ci9aip_log_blob')) {
    function ci9aip_log_blob(string $label, $text, string $kind = 'prompt', $additional_context = []) {
        // Check if logging is enabled for this type
        if ($kind === 'prompt' && !ci9aip_LOG_PROMPTS) { return; }
        if ($kind === 'response' && !ci9aip_LOG_RESPONSES) { return; }
        
        // Convert to string and limit size
        $text_str = is_string($text) ? $text : print_r($text, true);
        $original_size = strlen($text_str);
        $max = (int) ci9aip_LOG_MAX_CHARS;
        $truncated = false;
        
        if ($original_size > $max) {
            $text_str = substr($text_str, 0, $max) . '... [TRUNCATED]';
            $truncated = true;
        }
        
        $context = array_merge([
            'component' => 'content_blob',
            'type' => $kind,
            'blob' => [
                'type' => $kind,
                'content' => $text_str,
                'original_size' => $original_size,
                'truncated' => $truncated,
                'max_chars' => $max
            ],
            'environment' => ci9aip_get_environment_context()
        ], $additional_context);
        
        ci9aip_log($label, $context);
    }
}




/**
 * Filtro para permitir controle dinâmico do contexto persistente
 * 
 * Este filtro permite que outros plugins ou temas controlem dinamicamente
 * se o contexto persistente deve ser usado ou não.
 * 
 * @param bool $enabled Se o contexto persistente está habilitado
 * @return bool
 */
if (!function_exists('ci9aip_is_agent_persistent_context_enabled')) {
    function ci9aip_is_agent_persistent_context_enabled() {
        // Sempre habilitado - contexto persistente é nativo e não pode ser desabilitado
        return true;
    }
}




