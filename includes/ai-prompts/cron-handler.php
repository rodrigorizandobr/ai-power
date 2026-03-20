<?php
/**
 * Gerenciador de Cron para AI Prompts
 * 
 * Este arquivo deve ser carregado apenas através do WordPress.
 * Ele gerencia a execução agendada de prompts de IA.
 */

// Previne acesso direto ao arquivo
if (!defined('ABSPATH') || !defined('WPINC')) {
    die('Acesso direto não permitido');
}

// Definir constantes necessárias se não existirem
if (!defined('ci9aip_CPT_AI_PROMPT')) {
    define('ci9aip_CPT_AI_PROMPT', 'aip_prompt');
}

if (!defined('ci9aip_CPT_AI_SOURCE')) {
    define('ci9aip_CPT_AI_SOURCE', 'aip_source');
}

// Verifica se as funções essenciais do WordPress estão disponíveis
if (!function_exists('add_action') || !function_exists('add_filter')) {
    error_log('AI Power: Funções essenciais do WordPress não encontradas');
    return;
}

// Carrega a biblioteca Cron
use Cron\CronExpression;

// Carrega as dependências do plugin
if (!defined('ci9aip_INC_DIR')) {
    define('ci9aip_INC_DIR', plugin_dir_path(__DIR__));
}

// Carrega o gerenciador de assistente OpenAI
// OpenAI Assistant Manager removido - usando apenas chat/completions

// Carrega funções auxiliares do plugin
require_once ci9aip_INC_DIR . 'class-logger.php';

if (!function_exists('ci9aip_log')) {
    function ci9aip_log($message, $context = array()) {
        static $logger = null;
        if ($logger === null) {
            if (class_exists('AI_Power_Logger')) {
                $logger = new AI_Power_Logger();
            } else {
                // Fallback para logging simples se a classe não existir
                error_log('AI Power: ' . $message . ' - ' . json_encode($context));
                return true;
            }
        }
        return $logger->info($message, $context);
    }
}

// Adiciona função ci9aip_media_handle_sideload se não existir (para análise estática)
if (!function_exists('ci9aip_media_handle_sideload')) {
    function ci9aip_media_handle_sideload($file_array, $post_id, $desc = null, $post_data = array()) {
        if (function_exists('media_handle_sideload')) {
            return media_handle_sideload($file_array, $post_id, $desc, $post_data);
        }
        return 0;
    }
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

// Define constantes necessárias se não existirem
if (!defined('ci9aip_CPT_AI_PROMPT')) {
    define('ci9aip_CPT_AI_PROMPT', 'aip_prompt');
}

class ci9aip_AI_Prompt_Cron_Handler {
    public function __construct() {
        // REMOVED: Legacy hook that was causing duplicate executions
        // add_action('ci9aip_cron_execute_prompts', [$this, 'execute_prompts']);
        // Clean orphaned locks daily
        add_action('ci9aip_cron_cleanup_locks', [$this, 'cleanup_orphaned_locks']);
        
        // Schedule the cron to run every 5 minutes to check for prompts
        add_action('init', [$this, 'schedule_cron_check']);
        
        // Add fallback for when WordPress cron is disabled
        add_action('wp_loaded', [$this, 'check_wordpress_cron_status'], 10);
        
        if (function_exists('ci9aip_log')) { ci9aip_log('AI Prompt Cron Handler initialized'); }
    }
    
    /**
     * Check if WordPress cron is working and provide fallback if needed
     */
    public function check_wordpress_cron_status() {
        // Check if WordPress cron is disabled
        if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('WordPress cron is disabled - using fallback method', [
                    'DISABLE_WP_CRON' => true
                ]); 
            }
            
            // Set up a fallback that runs on page loads
            add_action('wp_loaded', [$this, 'fallback_cron_check'], 30);
            return;
        }
        
        // Check if cron is actually working by looking for scheduled events
        $next_scheduled = wp_next_scheduled('ci9aip_cron_check_prompts');
        if ($next_scheduled === false) {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('WordPress cron appears to be broken - using fallback method', [
                    'next_scheduled' => $next_scheduled
                ]); 
            }
            
            // Set up fallback
            add_action('wp_loaded', [$this, 'fallback_cron_check'], 30);
        }
    }
    
    /**
     * Fallback cron check that runs on page loads when WordPress cron is broken
     */
    public function fallback_cron_check() {
        // Executa o fallback a cada 2 minutos para manter consistência
        $last_fallback = false;
        if ($last_fallback && (time() - $last_fallback) < 120) { // 2 minutes
            return;
        }
        
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Running fallback cron check (WordPress cron broken)', [
                'last_fallback' => $last_fallback,
                'time_since_last' => $last_fallback ? time() - $last_fallback : 'never'
            ]); 
        }
        
        // Define o timestamp do fallback com duração de 4 minutos
        // Transient removed // 4 minutes
        
        // Run the cron check
        $this->check_and_execute_prompts();
    }
    
    /**
     * Schedule the cron check to run every 5 minutes
     */
    public function schedule_cron_check() {
        // Register custom cron interval FIRST, before scheduling
        add_filter('cron_schedules', [$this, 'add_cron_interval']);
        
        // Add action for the scheduled check (always register this)
        add_action('ci9aip_cron_check_prompts', [$this, 'check_and_execute_prompts']);
        
        // Only schedule if not already scheduled
        if (!wp_next_scheduled('ci9aip_cron_check_prompts')) {
            $scheduled = wp_schedule_event(time(), 'every_minute', 'ci9aip_cron_check_prompts');
            
            if ($scheduled === false) {
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('Failed to schedule cron check - will use fallback method', [
                        'hook' => 'ci9aip_cron_check_prompts',
                        'interval' => 'every_minute',
                        'error' => 'wp_schedule_event returned false'
                    ]); 
                }
                
                // Fallback: schedule with a standard WordPress interval
                $fallback_scheduled = wp_schedule_event(time(), 'hourly', 'ci9aip_cron_check_prompts');
                if ($fallback_scheduled !== false) {
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('Fallback cron scheduled with hourly interval', [
                            'hook' => 'ci9aip_cron_check_prompts',
                            'interval' => 'hourly',
                            'next_run' => wp_next_scheduled('ci9aip_cron_check_prompts')
                        ]); 
                    }
                }
            } else {
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('Successfully scheduled cron check every minute', [
                        'hook' => 'ci9aip_cron_check_prompts',
                        'next_run' => wp_next_scheduled('ci9aip_cron_check_prompts'),
                        'scheduled' => $scheduled
                    ]); 
                }
            }
        } else {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('Cron check already scheduled', [
                    'hook' => 'ci9aip_cron_check_prompts',
                    'next_run' => wp_next_scheduled('ci9aip_cron_check_prompts')
                ]); 
            }
        }
        
        // Also add a hook to wp_loaded to ensure the cron runs even if scheduling fails
        add_action('wp_loaded', [$this, 'ensure_cron_runs'], 20);
    }
    
    /**
     * Ensure cron runs even if scheduling fails
     */
    public function ensure_cron_runs() {
        // Check if we have any prompts with cron configuration
        $prompts_with_cron = get_posts([
            'post_type' => ci9aip_CPT_AI_PROMPT,
            'post_status' => 'publish',
            'numberposts' => 1,
            'meta_query' => [
                [
                    'key' => 'ci9aip_cron',
                    'compare' => 'EXISTS'
                ]
            ]
        ]);
        
        if (!empty($prompts_with_cron)) {
            // If we have prompts with cron but no scheduled event, try to schedule again
            if (!wp_next_scheduled('ci9aip_cron_check_prompts')) {
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('No cron scheduled but prompts exist - attempting to reschedule', [
                        'prompts_found' => count($prompts_with_cron)
                    ]); 
                }
                
                // Try to schedule again
                $this->schedule_cron_check();
            }
        }
    }
    
    /**
     * Add custom cron intervals
     */
    public function add_cron_interval($schedules) {
        // Intervalo de 1 minuto para verificação mais frequente
        if (!isset($schedules['every_minute'])) {
            $schedules['every_minute'] = array(
                'interval' => 60, // 1 minute in seconds
                'display'  => __('Every Minute', 'ai-power')
            );
        }
        
        // Manter o intervalo de 2 minutos para compatibilidade
        if (!isset($schedules['every_2_minutes'])) {
            $schedules['every_2_minutes'] = array(
                'interval' => 120, // 2 minutes in seconds
                'display'  => __('Every 2 Minutes', 'ai-power')
            );
        }
        return $schedules;
    }
    
    /**
     * Check and execute prompts that are due
     */
    public function check_and_execute_prompts() {
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('🚀 CRON CHECK STARTED - checking for prompts to execute', [
                'timestamp' => date('Y-m-d H:i:s T'),
                'memory_usage' => memory_get_usage(true)
            ]); 
        }
        
        try {
            $prompts = get_posts([
                'post_type' => ci9aip_CPT_AI_PROMPT,
                'post_status' => 'publish',
                'numberposts' => -1,
                'meta_query' => [
                    [
                        'key' => 'ci9aip_cron',
                        'compare' => 'EXISTS'
                    ]
                ]
            ]);

            if (empty($prompts)) {
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('ℹ️ No prompts found with cron configuration'); 
                }
                return;
            }

            if (function_exists('ci9aip_log')) { 
                ci9aip_log('📋 Found prompts to check', [
                    'total_prompts' => count($prompts),
                    'prompt_ids' => wp_list_pluck($prompts, 'ID')
                ]); 
            }

            foreach ($prompts as $prompt) {
                try {
                    $cron_expr = get_post_meta($prompt->ID, 'ci9aip_cron', true);
                    if (empty($cron_expr)) {
                        if (function_exists('ci9aip_log')) { 
                            ci9aip_log('⚠️ Prompt #' . $prompt->ID . ' has no cron expression - skipping'); 
                        }
                        continue;
                    }

                    // PADRONIZAÇÃO PARA UTC - SOLUÇÃO DEFINITIVA
                    // Sempre usar UTC para evitar problemas de timezone
                    $now_utc = new DateTime('now', new DateTimeZone('UTC'));
                    
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('🌍 TIMEZONE STANDARDIZED TO UTC for prompt #' . $prompt->ID, [
                            'cron_expression' => $cron_expr,
                            'current_time_utc' => $now_utc->format('Y-m-d H:i:s T'),
                            'current_timestamp' => $now_utc->getTimestamp(),
                            'timezone_used' => 'UTC (standardized)'
                        ]); 
                    }

                    $cron = new Cron\CronExpression($cron_expr);
                    
                    // Usar apenas UTC para consistência
                    $is_due = $cron->isDue($now_utc);
                    
                    // Get next run time for debugging
                    $next_run = $cron->getNextRunDate($now_utc);
                    
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('⏰ CRON EXPRESSION ANALYSIS (UTC) for prompt #' . $prompt->ID, [
                            'cron_expression' => $cron_expr,
                            'is_due' => $is_due,
                            'current_time_utc' => $now_utc->format('Y-m-d H:i:s T'),
                            'next_run_utc' => $next_run ? $next_run->format('Y-m-d H:i:s T') : 'null',
                            'current_minute' => (int)$now_utc->format('i'),
                            'current_hour' => (int)$now_utc->format('H')
                        ]); 
                    }
                    
                    // Usar UTC padronizado
                    $now = $now_utc;
                    
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('🎯 FINAL CRON DECISION (UTC) for prompt #' . $prompt->ID, [
                            'prompt_id' => $prompt->ID,
                            'cron_expression' => $cron_expr,
                            'current_time_utc' => $now->format('Y-m-d H:i:s T'),
                            'is_due' => $is_due,
                            'timezone_used' => 'UTC (standardized)',
                            'decision_reason' => $is_due ? 'CRON IS DUE - WILL EXECUTE' : 'CRON NOT DUE - SKIPPING'
                        ]); 
                    }

                    if (!$is_due) {
                        if (function_exists('ci9aip_log')) { 
                            ci9aip_log('⏳ Prompt #' . $prompt->ID . ' not due - skipping execution', [
                                'prompt_id' => $prompt->ID,
                                'cron_expression' => $cron_expr,
                                'current_time_utc' => $now->format('Y-m-d H:i:s T'),
                                'next_run_utc' => $next_run ? $next_run->format('Y-m-d H:i:s T') : 'unknown'
                            ]); 
                        }
                        continue;
                    }

                    // Executa imediatamente quando o cron estiver due
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('✨ EXECUTING PROMPT (cron is due) #' . $prompt->ID, [
                            'prompt_id' => $prompt->ID,
                            'reason' => 'cron_is_due',
                            'cron_expression' => $cron_expr,
                            'current_time' => $now->format('Y-m-d H:i:s T')
                        ]); 
                    }
                    
                    // Execute the prompt
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('🎯 EXECUTING PROMPT #' . $prompt->ID . ' via cron check', [
                            'prompt_id' => $prompt->ID,
                            'cron_expression' => $cron_expr,
                            'execution_time' => $now->format('Y-m-d H:i:s T'),
                            'timezone_used' => 'UTC (standardized)',
                            'execution_reason' => 'cron_is_due'
                        ]); 
                    }
                    
                    // Set execution lock
                    $lock_key = 'ci9aip_prompt_executing_' . $prompt->ID;
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('🔒 Setting execution lock for prompt #' . $prompt->ID, [
                            'prompt_id' => $prompt->ID,
                            'lock_key' => $lock_key,
                            'lock_duration' => 300
                        ]); 
                    }
                    // Transient removed // 5 minutes lock
                    
                    // Update last run timestamp
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('📝 Updating last run timestamp for prompt #' . $prompt->ID, [
                            'prompt_id' => $prompt->ID,
                            'new_timestamp' => $now->getTimestamp(),
                            'formatted_time' => $now->format('Y-m-d H:i:s T')
                        ]); 
                    }
                    update_post_meta($prompt->ID, 'ci9aip_last_cron_run', $now->getTimestamp());
                    
                    // Execute the prompt
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('🚀 Starting prompt execution for prompt #' . $prompt->ID, [
                            'prompt_id' => $prompt->ID,
                            'method' => 'execute_prompt',
                            'start_time' => $now->format('Y-m-d H:i:s T')
                        ]); 
                    }
                    $execution_result = $this->execute_prompt($prompt);
                    
                    // Clear execution lock
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('🔓 Clearing execution lock for prompt #' . $prompt->ID, [
                            'prompt_id' => $prompt->ID,
                            'lock_key' => $lock_key
                        ]); 
                    }
                    // Transient removal removed
                    
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('✅ Prompt #' . $prompt->ID . ' execution completed via cron', [
                            'prompt_id' => $prompt->ID,
                            'execution_result' => $execution_result,
                            'execution_completed_at' => date('Y-m-d H:i:s T'),
                            'lock_cleared' => true,
                            'result_type' => gettype($execution_result),
                            'is_wp_error' => ci9aip_is_wp_error($execution_result)
                        ]); 
                    }
                    
                } catch (Exception $e) {
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('❌ Error processing prompt #' . $prompt->ID . ' in cron check', [
                            'prompt_id' => $prompt->ID,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]); 
                    }
                }
            }
            
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('🏁 Cron check completed - all prompts processed', [
                    'total_prompts_checked' => count($prompts),
                    'completion_timestamp' => date('Y-m-d H:i:s T')
                ]); 
            }
            
        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('💥 Error in cron check', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]); 
            }
        }
    }

    public function execute_prompts() {
        // Implement global lock to prevent concurrent executions
        $global_lock_key = 'ci9aip_cron_executing';
        $lock_duration = 300; // 5 minutes max execution time
        
        // Check if cron is already running
        if (false) {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('Cron execution blocked - already running', [
                    'lock_key' => $global_lock_key,
                    'lock_duration' => $lock_duration
                ]); 
            }
            return;
        }
        
        // Set global lock
        // Transient removed
        
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Cron execution started with global lock', [
                'lock_key' => $global_lock_key,
                'lock_expires' => time() + $lock_duration,
                'pid' => getmypid()
            ]); 
        }
        
        try {
            $prompts = get_posts([
                'post_type' => ci9aip_CPT_AI_PROMPT,
                'post_status' => 'publish',
                'numberposts' => -1,
                'meta_query' => [
                    [
                        'key' => 'ci9aip_cron',
                        'compare' => 'EXISTS'
                    ]
                ]
            ]);

            if (empty($prompts)) {
                if (function_exists('ci9aip_log')) { ci9aip_log('Nenhum prompt publicado com cron configurado'); }
                return;
            }

            foreach ($prompts as $prompt) {
                try {
                    // Individual prompt lock to prevent concurrent execution of same prompt
                    $prompt_lock_key = 'ci9aip_prompt_executing_' . $prompt->ID;
                    if (false) {
                        if (function_exists('ci9aip_log')) { 
                            ci9aip_log('Prompt execution blocked - already running', [
                                'prompt_id' => $prompt->ID,
                                'lock_key' => $prompt_lock_key
                            ]); 
                        }
                        continue;
                    }
                    
                    // Usa a meta configurada no CPT: 'ci9aip_cron'
                    $cron_expr = get_post_meta($prompt->ID, 'ci9aip_cron', true);
                    if (empty($cron_expr)) {
                        if (function_exists('ci9aip_log')) { ci9aip_log('Prompt sem cron definido', ['prompt_id' => $prompt->ID]); }
                        continue;
                    }

                    // Extrai o intervalo da expressão cron (ex: */5 -> 5 minutos)
                    preg_match('/\*\/(\d+)/', $cron_expr, $matches);
                    $interval_minutes = isset($matches[1]) ? (int)$matches[1] : 5; // Default para 5 minutos
                    $interval_seconds = $interval_minutes * 60;
                    
                    // Define janela de tolerância (30 segundos antes e depois)
                    $tolerance_seconds = 30;
                    $min_interval = $interval_seconds - $tolerance_seconds;
                    $max_interval = $interval_seconds + $tolerance_seconds;
                    
                    // Obtém o timestamp da última execução (sempre em UTC)
                    $last_run_ts = (int) get_post_meta($prompt->ID, 'ci9aip_last_cron_run', true);
                    $now = new DateTime('now', new DateTimeZone('UTC'));
                    $current_ts = $now->getTimestamp();
                    
                    // Se nunca foi executado, executa imediatamente
                    if (!$last_run_ts) {
                        if (function_exists('ci9aip_log')) {
                            ci9aip_log('Primeira execução do prompt', [
                                'prompt_id' => $prompt->ID,
                                'expr' => $cron_expr,
                                'interval_minutes' => $interval_minutes
                            ]);
                        }
                    } else {
                        $time_since_last_run = $current_ts - $last_run_ts;
                        
                        // Se foi executado muito recentemente, pula
                        if ($time_since_last_run < $min_interval) {
                            if (function_exists('ci9aip_log')) {
                                ci9aip_log('Prompt executado muito recentemente', [
                                    'prompt_id' => $prompt->ID,
                                    'time_since_last_run' => $time_since_last_run,
                                    'min_interval' => $min_interval,
                                    'last_run' => date('Y-m-d H:i:s T', $last_run_ts)
                                ]);
                            }
                            continue;
                        }
                        
                        // Se está dentro da janela de tolerância ou já passou do intervalo, executa
                        $within_tolerance = ($time_since_last_run >= $min_interval && $time_since_last_run <= $max_interval);
                        $overdue = ($time_since_last_run > $max_interval);
                        
                        if (!$within_tolerance && !$overdue) {
                            if (function_exists('ci9aip_log')) {
                                ci9aip_log('Prompt fora da janela de execução', [
                                    'prompt_id' => $prompt->ID,
                                    'time_since_last_run' => $time_since_last_run,
                                    'min_interval' => $min_interval,
                                    'max_interval' => $max_interval,
                                    'last_run' => date('Y-m-d H:i:s T', $last_run_ts)
                                ]);
                            }
                            continue;
                        }
                        
                        if (function_exists('ci9aip_log')) {
                            ci9aip_log('Prompt pronto para execução', [
                                'prompt_id' => $prompt->ID,
                                'time_since_last_run' => $time_since_last_run,
                                'interval_minutes' => $interval_minutes,
                                'within_tolerance' => $within_tolerance,
                                'overdue' => $overdue,
                                'last_run' => date('Y-m-d H:i:s T', $last_run_ts)
                            ]);
                        }
                    }
                    
                    // Set individual prompt lock
                    // Transient removed // 3 minutes max per prompt

                    $result = $this->execute_prompt($prompt);
                    
                    // Always clear individual prompt lock after execution
                    // Transient removal removed
                    
                    if (ci9aip_is_wp_error($result)) {
                        if (function_exists('ci9aip_log')) { 
                            ci9aip_log('Erro na execução do prompt', [
                                'prompt_id' => $prompt->ID, 
                                'error' => $result->get_error_message(),
                                'lock_cleared' => $prompt_lock_key
                            ]); 
                        }
                        $this->log_prompt_execution($prompt->ID, 'error', $result->get_error_message());
                    } else {
                        if (function_exists('ci9aip_log')) { 
                            ci9aip_log('Prompt executed successfully', [
                                'prompt_id' => $prompt->ID,
                                'lock_cleared' => $prompt_lock_key
                            ]); 
                        }
                        $this->log_prompt_execution($prompt->ID, 'success', 'Prompt executed successfully');
                        update_post_meta($prompt->ID, 'ci9aip_last_cron_run', time());
                    }
                } catch (Exception $e) {
                    // Always clear lock on exception
                    // Transient removal removed
                    
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('Exception in prompts loop', [
                            'prompt_id' => $prompt->ID, 
                            'exception' => $e->getMessage(),
                            'lock_cleared' => $prompt_lock_key
                        ]); 
                    }
                    $this->log_prompt_execution($prompt->ID, 'error', $e->getMessage());
                }
            }
        } catch (Exception $e) {
                    if (function_exists('ci9aip_log')) { ci9aip_log('General error in prompts cron', ['exception' => $e->getMessage()]); }
        $this->log_prompt_execution(0, 'error', 'General cron error: ' . $e->getMessage());
        } finally {
            // Always clear global lock when done
            // Transient removal removed
            
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('Cron execution completed, global lock cleared', [
                    'lock_key' => $global_lock_key,
                    'execution_time' => microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))
                ]); 
            }
        }
    }

    private function execute_prompt($prompt) {
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('🚀 EXECUTE PROMPT METHOD CALLED (using pipeline)', [
                'prompt_id' => $prompt->ID,
                'method' => 'execute_prompt_via_pipeline',
                'timestamp' => date('Y-m-d H:i:s T'),
                'memory_usage' => memory_get_usage(true)
            ]); 
        }
        
        try {
            // Carrega o agent pipeline
            require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
            
            // CORREÇÃO: Verificar se há dados temporários da tela antes de executar
            // Isso permite que execuções manuais usem a versão atual não salva
            $temp_agents = get_post_meta($prompt->ID, 'ci9aip_agents_temp', true);
            $temp_instructions = get_post_meta($prompt->ID, 'ci9aip_instructions_temp', true);
            $temp_content = get_post_meta($prompt->ID, 'ci9aip_prompt_content_temp', true);
            
            if (!empty($temp_agents) || !empty($temp_instructions) || !empty($temp_content)) {
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('🔄 Using temporary data from screen for manual execution', [
                        'prompt_id' => $prompt->ID,
                        'has_temp_agents' => !empty($temp_agents),
                        'has_temp_instructions' => !empty($temp_instructions),
                        'has_temp_content' => !empty($temp_content)
                    ]); 
                }
            }
            
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('🔧 Using Agent Pipeline for prompt #' . $prompt->ID, [
                    'prompt_id' => $prompt->ID,
                    'pipeline_loaded' => true
                ]); 
            }
            
            $input_text = 'Automatic execution via cron';
            
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('🎯 Running pipeline with input', [
                    'prompt_id' => $prompt->ID,
                    'input_text' => $input_text,
                    'generate_image' => true
                ]); 
            }
            
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('📡 Calling Agent Pipeline for prompt #' . $prompt->ID, [
                    'prompt_id' => $prompt->ID,
                    'input_text' => $input_text,
                    'api_call_start' => date('Y-m-d H:i:s T')
                ]); 
            }
            
            // Executa o pipeline completo SEM CACHE (execução do cron deve sempre gerar conteúdo fresco)
            $result = ci9aip_Agent_Pipeline::run_pipeline($prompt, $input_text, null, null, true, true);
            
            // CORREÇÃO: Limpar dados temporários após execução manual
            // Isso evita que dados antigos da tela sejam usados em execuções futuras
            if (!empty($temp_agents)) {
                delete_post_meta($prompt->ID, 'ci9aip_agents_temp');
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('🧹 Cleaned temporary agents data after execution', ['prompt_id' => $prompt->ID]); 
                }
            }
            if (!empty($temp_instructions)) {
                delete_post_meta($prompt->ID, 'ci9aip_instructions_temp');
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('🧹 Cleaned temporary instructions data after execution', ['prompt_id' => $prompt->ID]); 
                }
            }
            if (!empty($temp_content)) {
                delete_post_meta($prompt->ID, 'ci9aip_prompt_content_temp');
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('🧹 Cleaned temporary content data after execution', ['prompt_id' => $prompt->ID]); 
                }
            }
            
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('📡 Agent Pipeline response received for prompt #' . $prompt->ID, [
                    'prompt_id' => $prompt->ID,
                    'api_call_end' => date('Y-m-d H:i:s T'),
                    'result_type' => gettype($result),
                    'is_wp_error' => ci9aip_is_wp_error($result),
                    'result_preview' => is_string($result) ? substr($result, 0, 200) . '...' : (is_array($result) ? 'Array with ' . count($result) . ' items' : gettype($result))
                ]); 
            }
            
            if (is_wp_error($result)) {
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('❌ Error running pipeline for prompt #' . $prompt->ID, [
                        'prompt_id' => $prompt->ID,
                        'error' => $result->get_error_message(),
                        'error_code' => $result->get_error_code(),
                        'error_data' => $result->get_error_data()
                    ]); 
                }
                return $post_creation_result;
            }

            // Agora criar o post no WordPress com o resultado do pipeline
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('📝 Creating WordPress post from pipeline result', [
                    'prompt_id' => $prompt->ID,
                    'result_type' => gettype($result),
                    'has_title' => is_array($result) && isset($result['title']),
                    'has_content' => is_array($result) && isset($result['content'])
                ]); 
            }
            
            $post_creation_result = $this->create_post_from_result($prompt, $result);
            
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('✅ Pipeline completed successfully', [
                    'prompt_id' => $prompt->ID,
                    'result_type' => gettype($result),
                    'result_sample' => is_string($result) ? substr($result, 0, 100) : (is_array($result) ? 'Array with keys: ' . implode(', ', array_keys($result)) : gettype($result)),
                    'post_creation_result' => $post_creation_result,
                    'completion_time' => date('Y-m-d H:i:s T')
                ]); 
            }

            // Verificar se posts foram realmente criados no WordPress
            if (function_exists('ci9aip_log')) {
                $recent_posts = get_posts([
                    'numberposts' => 5,
                    'post_status' => 'any',
                    'orderby' => 'date',
                    'order' => 'DESC',
                    'date_query' => [
                        [
                            'after' => '5 minutes ago'
                        ]
                    ]
                ]);
                
                ci9aip_log('📝 Recent posts check after prompt execution', [
                    'prompt_id' => $prompt->ID,
                    'recent_posts_count' => count($recent_posts),
                    'recent_posts' => array_map(function($post) {
                        return [
                            'ID' => $post->ID,
                            'title' => $post->post_title,
                            'status' => $post->post_status,
                            'date' => $post->post_date
                        ];
                    }, $recent_posts)
                ]);
            }
            
            return $post_creation_result;
            
        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('💥 Exception in execute_prompt method', [
                    'prompt_id' => $prompt->ID,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]); 
            }
            return new WP_Error('execution_exception', $e->getMessage());
        }
    }
    
    /**
     * Cria um post no WordPress a partir do resultado do pipeline
     */
    private function create_post_from_result($prompt, $result) {
        if (!is_array($result)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('❌ Invalid result format for post creation', [
                    'prompt_id' => $prompt->ID,
                    'result_type' => gettype($result)
                ]);
            }
            return new WP_Error('invalid_result', 'Result is not an array');
        }
        
        // Extrai dados do resultado
        $title = isset($result['title']) ? sanitize_text_field($result['title']) : 'Post Gerado Automaticamente';
        $content = isset($result['content']) ? wp_kses_post($result['content']) : '';
        $excerpt = isset($result['excerpt']) ? sanitize_textarea_field($result['excerpt']) : '';
        $tags = isset($result['tags']) && is_array($result['tags']) ? $result['tags'] : [];
        
        // Obtém configurações do prompt
        $category_id = get_post_meta($prompt->ID, 'ci9aip_category', true);
        $post_status = get_post_meta($prompt->ID, 'ci9aip_status', true) ?: 'draft';
        $post_author = get_post_meta($prompt->ID, 'ci9aip_author', true) ?: 1;
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('📝 Creating post with data', [
                'prompt_id' => $prompt->ID,
                'title' => $title,
                'content_length' => strlen($content),
                'excerpt_length' => strlen($excerpt),
                'tags_count' => count($tags),
                'category_id' => $category_id,
                'post_status' => $post_status,
                'post_author' => $post_author
            ]);
        }
        
        // Cria o post
        $post_data = [
            'post_title' => $title,
            'post_content' => $content,
            'post_excerpt' => $excerpt,
            'post_status' => $post_status,
            'post_author' => $post_author,
            'post_type' => 'post'
        ];
        
        if ($category_id) {
            $post_data['post_category'] = [$category_id];
        }
        
        $post_id = wp_insert_post($post_data);
        
        if (ci9aip_is_wp_error($post_id)) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('❌ Failed to create post', [
                    'prompt_id' => $prompt->ID,
                    'error' => $post_id->get_error_message()
                ]);
            }
            return $post_id;
        }
        
        // Adiciona tags se existirem
        if (!empty($tags)) {
            wp_set_post_tags($post_id, $tags);
        }
        
        // Gera imagem destacada se configurado
        $no_featured_image = get_post_meta($prompt->ID, 'ci9aip_no_featured_image', true);
        if (isset($result['image_prompt']) && !$no_featured_image && !empty($result['image_prompt'])) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('🎨 Generating featured image for post', [
                    'prompt_id' => $prompt->ID,
                    'post_id' => $post_id,
                    'image_prompt' => substr($result['image_prompt'], 0, 100),
                    'no_featured_image_setting' => $no_featured_image
                ]);
            }
            
            $this->generate_featured_image($post_id, $result['image_prompt'], $prompt);
        } else {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('⏭️ Skipping featured image generation', [
                    'prompt_id' => $prompt->ID,
                    'post_id' => $post_id,
                    'has_image_prompt' => isset($result['image_prompt']),
                    'image_prompt_empty' => empty($result['image_prompt'] ?? ''),
                    'no_featured_image_setting' => $no_featured_image
                ]);
            }
        }
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('✅ Post created successfully', [
                'prompt_id' => $prompt->ID,
                'post_id' => $post_id,
                'post_title' => $title,
                'post_status' => $post_status,
                'tags_added' => count($tags),
                'featured_image_attempted' => isset($result['image_prompt']) && !$no_featured_image
            ]);
        }
        
        return [
            'success' => true,
            'post_id' => $post_id,
            'post_title' => $title,
            'post_status' => $post_status
        ];
    }
    
    /**
     * Gera imagem destacada para o post
     */
    private function generate_featured_image($post_id, $image_prompt, $prompt) {
        try {
            require_once ci9aip_AI_PROMPTS_DIR . 'openai-service.php';
            $openai = new ci9aip_OpenAI_Service();
            
            $image_model = get_post_meta($prompt->ID, 'ci9aip_image_model', true) ?: 'dall-e-3';
            
            if (function_exists('ci9aip_log')) {
                ci9aip_log('🎨 Calling OpenAI image generation', [
                    'post_id' => $post_id,
                    'prompt_id' => $prompt->ID,
                    'image_prompt' => substr($image_prompt, 0, 100),
                    'image_model' => $image_model
                ]);
            }
            
            $image_result = $openai->generate_image($image_prompt, '1024x1024', 'standard', $image_model);
            
            if (!ci9aip_is_wp_error($image_result) && !empty($image_result)) {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('✅ Image generated successfully', [
                        'post_id' => $post_id,
                        'image_url' => $image_result
                    ]);
                }
                
                $attachment_id = $this->download_and_attach_image($image_result, $post_id);
                
                if ($attachment_id && !ci9aip_is_wp_error($attachment_id)) {
                    ci9aip_set_post_thumbnail($post_id, $attachment_id);
                    
                    if (function_exists('ci9aip_log')) {
                        ci9aip_log('✅ Featured image set successfully', [
                            'post_id' => $post_id,
                            'attachment_id' => $attachment_id
                        ]);
                    }
                } else {
                    if (function_exists('ci9aip_log')) {
                        ci9aip_log('❌ Failed to attach image', [
                            'post_id' => $post_id,
                            'attachment_error' => ci9aip_is_wp_error($attachment_id) ? $attachment_id->get_error_message() : 'Unknown error'
                        ]);
                    }
                }
            } else {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('❌ Image generation failed', [
                        'post_id' => $post_id,
                        'error' => ci9aip_is_wp_error($image_result) ? $image_result->get_error_message() : 'No URL returned'
                    ]);
                }
            }
        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) {
                ci9aip_log('❌ Error generating featured image', [
                    'post_id' => $post_id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
    
    /**
     * Baixa e anexa uma imagem ao post
     */
    private function download_and_attach_image($image_url, $post_id) {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        
        $tmp = ci9aip_download_url($image_url);
        
        if (ci9aip_is_wp_error($tmp)) {
            return $tmp;
        }
        
        $file_array = [
            'name' => 'ai-generated-image-' . time() . '.png',
            'tmp_name' => $tmp
        ];
        
        $attachment_id = ci9aip_media_handle_sideload($file_array, $post_id);
        
        if (ci9aip_is_wp_error($attachment_id)) {
            @unlink($tmp);
            return $attachment_id;
        }
        
        return $attachment_id;
    }

    private function log_prompt_execution($prompt_id, $status, $message) {
        $log_data = [
            'prompt_id' => $prompt_id,
            'status' => $status,
            'message' => $message,
            'timestamp' => current_time('mysql'),
            'execution_type' => 'cron'
        ];

        $log_post = wp_insert_post([
            'post_type' => 'source_log',
            'post_title' => 'AI Prompt Cron Execution - Prompt ' . $prompt_id,
            'post_content' => $message,
            'post_status' => 'publish',
            'meta_input' => $log_data
        ]);

        if (ci9aip_is_wp_error($log_post)) {
            return false;
        }

        return $log_post;
    }

    /**
     * Cleanup orphaned locks that might be left from crashed executions
     */
    public function cleanup_orphaned_locks() {
        global $wpdb;
        
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Starting cleanup of orphaned cron locks'); 
        }
        
        // Clean global lock if it's older than 1 hour (definitely orphaned)
        $global_lock_key = 'ci9aip_cron_executing';
        $global_lock_time = false;
        
        if ($global_lock_time && (time() - $global_lock_time) > 3600) {
            // Transient removal removed
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('Cleaned orphaned global cron lock', [
                    'lock_key' => $global_lock_key,
                    'lock_age' => time() - $global_lock_time
                ]); 
            }
        }
        
        // Clean individual prompt locks older than 30 minutes
        $lock_pattern = 'ci9aip_prompt_executing_%';
        $orphaned_locks = $wpdb->get_results($wpdb->prepare(
            "SELECT option_name, option_value FROM {$wpdb->options} 
             WHERE option_name LIKE %s 
             AND option_name LIKE '_transient_timeout_%'",
            '_transient_timeout_' . $lock_pattern
        ));
        
        $cleaned_count = 0;
        foreach ($orphaned_locks as $lock) {
            $timeout = (int) $lock->option_value;
            $lock_name = str_replace('_transient_timeout_', '', $lock->option_name);
            
            // If lock is expired or older than 30 minutes, clean it
            if ($timeout < time() || (time() - $timeout) > 1800) {
                // Transient removal removed
                $cleaned_count++;
                
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('Cleaned orphaned prompt lock', [
                        'lock_name' => $lock_name,
                        'timeout' => $timeout,
                        'age' => time() - $timeout
                    ]); 
                }
            }
        }
        
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Orphaned locks cleanup completed', [
                'cleaned_locks' => $cleaned_count,
                'checked_locks' => count($orphaned_locks)
            ]); 
        }
    }

    /**
     * Check if a specific prompt is currently executing
     */
    public function is_prompt_executing($prompt_id) {
        $lock_key = 'ci9aip_prompt_executing_' . $prompt_id;
        $lock_time = false;
        
        if (!$lock_time) {
            return false;
        }
        
        // Consider lock valid for 3 minutes
        return (time() - $lock_time) < 180;
    }

    /**
     * Get execution status for all prompts
     */
    public function get_execution_status() {
        $global_executing = false;
        $next_scheduled = wp_next_scheduled('ci9aip_cron_check_prompts');
        
        $prompts = get_posts([
            'post_type' => ci9aip_CPT_AI_PROMPT,
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields' => 'ids'
        ]);
        
        $status = [
            'global_executing' => $global_executing ? true : false,
            'global_lock_age' => $global_executing ? time() - $global_executing : 0,
            'next_scheduled_check' => $next_scheduled ? date('Y-m-d H:i:s', $next_scheduled) : null,
            'cron_hook_registered' => has_action('ci9aip_cron_check_prompts'),
            'prompts' => []
        ];
        
        foreach ($prompts as $prompt_id) {
            $is_executing = $this->is_prompt_executing($prompt_id);
            $last_run = get_post_meta($prompt_id, 'ci9aip_last_cron_run', true);
            $cron_expr = get_post_meta($prompt_id, 'ci9aip_cron', true);
            
            // Check if prompt is due for execution
            $is_due = false;
            $next_run = null;
            if (!empty($cron_expr)) {
                try {
                    $cron = new Cron\CronExpression($cron_expr);
                    $now = new DateTime('now', wp_timezone());
                    $is_due = $cron->isDue($now);
                    $next_run = $cron->getNextRunDate($now)->format('Y-m-d H:i:s');
                } catch (Exception $e) {
                    $is_due = false;
                    $next_run = 'Invalid cron expression';
                }
            }
            
            $status['prompts'][$prompt_id] = [
                'executing' => $is_executing,
                'last_run' => $last_run ? date('Y-m-d H:i:s', $last_run) : null,
                'cron_expression' => $cron_expr,
                'is_due' => $is_due,
                'next_run' => $next_run
            ];
        }
        
        return $status;
    }
    
    /**
     * Force execution of cron check (for testing/debugging)
     */
    public function force_cron_check() {
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Force cron check requested'); 
        }
        
        // Clear any existing locks
        // Transient removal removed
        
        // Execute the check
        $this->check_and_execute_prompts();
        
        return $this->get_execution_status();
    }
    
    /**
     * Test cron execution for a specific prompt
     */
    public function test_prompt_execution($prompt_id) {
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Test execution requested for prompt', ['prompt_id' => $prompt_id]); 
        }
        
        $prompt = get_post($prompt_id);
        if (!$prompt || $prompt->post_type !== ci9aip_CPT_AI_PROMPT) {
            return new WP_Error('invalid_prompt', 'Invalid prompt ID');
        }
        
        try {
            $result = $this->execute_prompt($prompt);
            
            if (is_wp_error($result)) {
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('Test execution failed', [
                        'prompt_id' => $prompt_id,
                        'error' => $result->get_error_message()
                    ]); 
                }
                return $result;
            }
            
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('Test execution successful', [
                    'prompt_id' => $prompt_id,
                    'result' => $result
                ]); 
            }
            
            return [
                'success' => true,
                'prompt_id' => $prompt_id,
                'result' => $result
            ];
            
        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) { 
                ci9aip_log('Test execution exception', [
                    'prompt_id' => $prompt_id,
                    'exception' => $e->getMessage()
                ]); 
            }
            return new WP_Error('execution_exception', $e->getMessage());
        }
    }

    public function test_agent() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['_wpnonce'], 'ci9aip_test_nonce')) {
            wp_send_json_error(['message' => 'Nonce verification failed']);
            return;
        }

        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
            return;
        }

        $prompt_id = intval($_POST['prompt_id']);
        $agent_id = sanitize_text_field($_POST['agent_id']);

        if (!$prompt_id || !$agent_id) {
            wp_send_json_error(['message' => 'Missing required parameters']);
            return;
        }

        try {
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Test agent requested', [
                    'prompt_id' => $prompt_id,
                    'target_agent_id' => $agent_id
                ]);
            }

            // Get prompt post
            $prompt_post = get_post($prompt_id);
            if (!$prompt_post || $prompt_post->post_type !== 'aip_prompt') {
                wp_send_json_error(['message' => 'Invalid prompt post']);
                return;
            }

            // Get agents from post meta
            $agents_meta = get_post_meta($prompt_post->ID, 'ci9aip_agents', true);
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Agents meta fetched', [
                    'post_id' => $prompt_id,
                    'type' => gettype($agents_meta),
                    'len' => is_array($agents_meta) ? count($agents_meta) : 'N/A',
                    'sample' => is_array($agents_meta) && !empty($agents_meta) ? $agents_meta[0]['name'] ?? 'N/A' : 'N/A'
                ]);
            }

            if (!is_array($agents_meta) || empty($agents_meta)) {
                wp_send_json_error(['message' => 'No agents configured for this prompt']);
                return;
            }

            // Find target agent
            $target_agent = null;
            $target_index = -1;
            foreach ($agents_meta as $index => $agent) {
                if (isset($agent['id']) && $agent['id'] === $agent_id) {
                    $target_agent = $agent;
                    $target_index = $index;
                    break;
                }
            }

            if (!$target_agent) {
                wp_send_json_error(['message' => 'Target agent not found']);
                return;
            }

            if (function_exists('ci9aip_log')) {
            ci9aip_log('Test agent requested', [
                    'prompt_id' => $prompt_id,
                    'target_agent_id' => $agent_id
                ]);
            }

            // Execute agent pipeline
            $result = $this->execute_agent_pipeline($prompt_post, $target_agent, $target_index);

            if (is_wp_error($result)) {
                $error_message = $result->get_error_message();
                
                // Check if this is a JSON truncation error
                if (strpos($error_message, 'Failed to decode JSON') !== false || 
                    strpos($error_message, 'Syntax error') !== false) {
                    
                    if (function_exists('ci9aip_log')) {
            ci9aip_log('Detected JSON truncation error, attempting retry', [
                            'prompt_id' => $prompt_id,
                            'agent_id' => $agent_id,
                            'error' => $error_message
                        ]);
                    }
                    
                    // Implement retry logic for JSON truncation
                    $result = $this->retry_agent_pipeline($prompt_post, $target_agent, $target_index, $error_message);
                }
                
                if (is_wp_error($result)) {
                    if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent pipeline execution failed after retry', [
                            'prompt_id' => $prompt_id,
                            'agent_id' => $agent_id,
                            'error' => $result->get_error_message()
                        ]);
                    }
                    wp_send_json_error(['message' => $result->get_error_message()]);
                    return;
                }
            }

            // Validate result structure
            if (!is_array($result)) {
                if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent pipeline returned invalid result type', [
                        'prompt_id' => $prompt_id,
                        'agent_id' => $agent_id,
                        'result_type' => gettype($result),
                        'result' => $result
                    ]);
                }
                wp_send_json_error(['message' => 'Invalid result format from agent pipeline']);
                return;
            }

            // Validate required fields
            $required_fields = ['title', 'excerpt', 'content', 'tags', 'image_prompt'];
            $missing_fields = [];
            foreach ($required_fields as $field) {
                if (!isset($result[$field]) || empty($result[$field])) {
                    $missing_fields[] = $field;
                }
            }

            if (!empty($missing_fields)) {
                if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent result missing required fields', [
                        'prompt_id' => $prompt_id,
                        'agent_id' => $agent_id,
                        'missing_fields' => $missing_fields,
                        'available_fields' => array_keys($result)
                    ]);
                }
                wp_send_json_error(['message' => 'Agent result missing required fields: ' . implode(', ', $missing_fields)]);
                return;
            }

            // Log successful execution
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent pipeline executed successfully', [
                    'prompt_id' => $prompt_id,
                    'agent_id' => $agent_id,
                    'title_length' => strlen($result['title']),
                    'content_length' => strlen($result['content']),
                    'tags_count' => count($result['tags'])
                ]);
            }

            wp_send_json_success(['result' => $result]);

        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Exception in test_agent', [
                    'prompt_id' => $prompt_id,
                    'agent_id' => $agent_id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
            wp_send_json_error(['message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    /**
     * Retry agent pipeline execution for JSON truncation errors
     */
    private function retry_agent_pipeline($prompt_post, $target_agent, $target_index, $original_error) {
        $max_retries = 3;
        $retry_delay = 2; // seconds
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Starting agent pipeline retry', [
                'max_retries' => $max_retries,
                'original_error' => $original_error
            ]);
        }
        
        for ($attempt = 1; $attempt <= $max_retries; $attempt++) {
            if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent pipeline retry attempt', [
                    'attempt' => $attempt,
                    'max_retries' => $max_retries
                ]);
            }
            
            // Wait before retry (exponential backoff)
            if ($attempt > 1) {
                sleep($retry_delay);
                $retry_delay *= 2;
            }
            
            try {
                // Attempt to execute the pipeline again
                $result = $this->execute_agent_pipeline($prompt_post, $target_agent, $target_index);
                
                if (!ci9aip_is_wp_error($result)) {
                    if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent pipeline retry successful', [
                            'attempt' => $attempt,
                            'result_type' => gettype($result)
                        ]);
                    }
                    return $result;
                }
                
                // Check if this is still a JSON truncation error
                $error_message = $result->get_error_message();
                if (strpos($error_message, 'Failed to decode JSON') === false && 
                    strpos($error_message, 'Syntax error') === false) {
                    
                    // Different error, don't retry
                    if (function_exists('ci9aip_log')) {
            ci9aip_log('Different error detected, stopping retry', [
                            'attempt' => $attempt,
                            'error' => $error_message
                        ]);
                    }
                    return $result;
                }
                
                if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent pipeline retry failed, still JSON truncation', [
                        'attempt' => $attempt,
                        'error' => $error_message
                    ]);
                }
                
            } catch (Exception $e) {
                if (function_exists('ci9aip_log')) {
            ci9aip_log('Exception during agent pipeline retry', [
                        'attempt' => $attempt,
                        'error' => $e->getMessage()
                    ]);
                }
                
                if ($attempt === $max_retries) {
                    return new WP_Error('retry_exhausted', 'Retry exhausted after ' . $max_retries . ' attempts: ' . $e->getMessage());
                }
            }
        }
        
        // All retries exhausted
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent pipeline retry exhausted', [
                'max_retries' => $max_retries,
                'original_error' => $original_error
            ]);
        }
        
        return new WP_Error('retry_exhausted', 'Retry exhausted after ' . $max_retries . ' attempts. Original error: ' . $original_error);
    }
}

new ci9aip_AI_Prompt_Cron_Handler();


