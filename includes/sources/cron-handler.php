<?php
use Cron\CronExpression;

defined('ABSPATH') or die('No script kiddies please!');

require_once ci9aip_SOURCES_DIR . 'source-manager.php';

class ci9aip_Cron_Handler {
    public function __construct() {
        // Sources cron disabled - only AI Prompts have cron scheduling now
        // add_action('ci9aip_cron_execute_sources', [$this, 'execute_sources']);
        if (function_exists('ci9aip_log')) { ci9aip_log('Sources Cron Handler disabled - only AI Prompts have cron scheduling'); }
    }

    public function execute_sources() {
        if (function_exists('ci9aip_log')) { ci9aip_log('Executing sources cron'); }
        try {
            $source_manager = new ci9aip_Source_Manager();
            
            $sources = get_posts([
                'post_type' => ci9aip_CPT_AI_SOURCE,
                'post_status' => 'publish',
                'numberposts' => -1,
                // Apenas sources publicadas; a execução por horário será filtrada abaixo
            ]);

            if (empty($sources)) {
                if (function_exists('ci9aip_log')) { ci9aip_log('Nenhuma source publicada com status publish'); }
                return;
            }

            foreach ($sources as $source) {
                try {
                    // Lê expressão cron da source (meta key ci9aip_source_cron)
                    $cron_expr = get_post_meta($source->ID, 'ci9aip_source_cron', true);
                    if (empty($cron_expr)) {
                        // Sem cron: pula
                        continue;
                    }
                    $cron = new Cron\CronExpression($cron_expr);
                    $now = new DateTime('now', wp_timezone());
                    if (!$cron->isDue($now)) {
                        continue;
                    }
                    // Evita múltiplas execuções na mesma janela
                    $previous = $cron->getPreviousRunDate($now, 0, true);
                    $last_run_ts = (int) get_post_meta($source->ID, 'ci9aip_last_cron_run', true);
                    if ($last_run_ts && $previous && $last_run_ts >= $previous->getTimestamp()) {
                        continue;
                    }

                    // run_source espera um WP_Post (objeto)
                    $result = $source_manager->run_source($source);
                    
                    if (is_wp_error($result)) {
                        if (function_exists('ci9aip_log')) { ci9aip_log('Erro na execução da source', ['source_id' => $source->ID, 'error' => $result->get_error_message()]); }
                        $this->log_source_execution($source->ID, 'error', $result->get_error_message());
                    } else {
                                    if (function_exists('ci9aip_log')) { ci9aip_log('Source executed successfully', ['source_id' => $source->ID]); }
            $this->log_source_execution($source->ID, 'success', 'Source executed successfully');
                        update_post_meta($source->ID, 'ci9aip_last_cron_run', time());
                    }
                } catch (Exception $e) {
                    if (function_exists('ci9aip_log')) { ci9aip_log('Exception in sources loop', ['source_id' => $source->ID, 'exception' => $e->getMessage()]); }
                    $this->log_source_execution($source->ID, 'error', $e->getMessage());
                }
            }
        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) { ci9aip_log('General error in sources cron', ['exception' => $e->getMessage()]); }
            $this->log_source_execution(0, 'error', 'General cron error: ' . $e->getMessage());
        }
    }

    private function log_source_execution($source_id, $status, $message) {
        $log_data = [
            'source_id' => $source_id,
            'status' => $status,
            'message' => $message,
            'timestamp' => current_time('mysql'),
            'execution_type' => 'cron'
        ];

        $log_post = wp_insert_post([
            'post_type' => 'source_log',
            'post_title' => 'Cron Execution - Source ' . $source_id,
            'post_content' => $message,
            'post_status' => 'publish',
            'meta_input' => $log_data
        ]);

        if (is_wp_error($log_post)) {
            return false;
        }

        return $log_post;
    }
}

new ci9aip_Cron_Handler();



