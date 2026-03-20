<?php
/**
 * Cron Class for AI Power
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Cron
 * 
 * Handles all cron job functionality for the plugin
 */
class AI_Power_Cron {
    
    /**
     * Cron hook names
     */
    const HOOK_MAIN = 'ai_power_cron';
    const HOOK_GENERATION = 'ai_power_generation_cron';
    const HOOK_SOURCE_UPDATE = 'ai_power_source_update_cron';
    const HOOK_CLEANUP = 'ai_power_cleanup_cron';
    const HOOK_HEALTH_CHECK = 'ai_power_health_check_cron';
    
    /**
     * Cron intervals
     */
    const INTERVAL_HOURLY = 'hourly';
    const INTERVAL_TWICE_DAILY = 'twicedaily';
    const INTERVAL_DAILY = 'daily';
    const INTERVAL_WEEKLY = 'weekly';
    const INTERVAL_CUSTOM = 'custom';
    
    /**
     * Initialize the cron class
     */
    public function __construct() {
        add_action('init', array($this, 'init_cron'));
        add_action('wp_ajax_ai_power_schedule_cron', array($this, 'ajax_schedule_cron'));
        add_action('wp_ajax_ai_power_clear_cron', array($this, 'ajax_clear_cron'));
        add_action('wp_ajax_ai_power_cron_status', array($this, 'ajax_cron_status'));
        add_action('wp_ajax_ai_power_cleanup_cron', array($this, 'ajax_cleanup_cron'));
        
        // Register custom cron intervals
        add_filter('cron_schedules', array($this, 'register_custom_intervals'));
        
        // Clear orphaned cron jobs on initialization
        add_action('init', array($this, 'clear_orphaned_cron_jobs'), 5);
        add_action('init', array($this, 'fix_invalid_schedules'), 6);
        
        // Register cron hooks
        add_action(self::HOOK_MAIN, array($this, 'run_main_cron'));
        add_action(self::HOOK_GENERATION, array($this, 'run_generation_cron'));
        add_action(self::HOOK_SOURCE_UPDATE, array($this, 'run_source_update_cron'));
        add_action(self::HOOK_CLEANUP, array($this, 'run_cleanup_cron'));
        add_action(self::HOOK_HEALTH_CHECK, array($this, 'run_health_check_cron'));
    }
    
    /**
     * Initialize cron jobs
     */
    public function init_cron() {
        // Check if cron is enabled
        if (!AI_Power_Config::get('cron_enabled', true)) {
            $this->clear_all_cron_jobs();
            return;
        }
        
        // Schedule main cron job
        if (!wp_next_scheduled(self::HOOK_MAIN)) {
            $this->schedule_main_cron();
        }
        
        // Schedule generation cron job
        if (AI_Power_Config::get('auto_generate', false)) {
            if (!wp_next_scheduled(self::HOOK_GENERATION)) {
                $this->schedule_generation_cron();
            }
        } else {
            wp_clear_scheduled_hook(self::HOOK_GENERATION);
        }
        
        // Schedule source update cron job
        if (!wp_next_scheduled(self::HOOK_SOURCE_UPDATE)) {
            $this->schedule_source_update_cron();
        }
        
        // Schedule cleanup cron job
        if (!wp_next_scheduled(self::HOOK_CLEANUP)) {
            $this->schedule_cleanup_cron();
        }
        
        // Schedule health check cron job
        if (!wp_next_scheduled(self::HOOK_HEALTH_CHECK)) {
            $this->schedule_health_check_cron();
        }
    }
    
    /**
     * Register custom cron intervals
     * 
     * @param array $schedules Existing cron schedules
     * @return array Modified cron schedules
     */
    public function register_custom_intervals($schedules) {
        // Custom intervals for the plugin
        $schedules['ai_power_15min'] = array(
            'interval' => 15 * MINUTE_IN_SECONDS,
            'display' => __('Every 15 minutes', 'ai-power'),
        );
        
        $schedules['ai_power_30min'] = array(
            'interval' => 30 * MINUTE_IN_SECONDS,
            'display' => __('Every 30 minutes', 'ai-power'),
        );
        
        $schedules['ai_power_2hours'] = array(
            'interval' => 2 * HOUR_IN_SECONDS,
            'display' => __('Every 2 hours', 'ai-power'),
        );
        
        $schedules['ai_power_6hours'] = array(
            'interval' => 6 * HOUR_IN_SECONDS,
            'display' => __('Every 6 hours', 'ai-power'),
        );
        
        // Legacy intervals that might be needed
        $schedules['aip_five_minutes'] = array(
            'interval' => 5 * MINUTE_IN_SECONDS,
            'display' => __('Every 5 minutes', 'ai-power'),
        );
        
        return $schedules;
    }
    
    /**
     * Schedule main cron job
     */
    private function schedule_main_cron() {
        $interval = AI_Power_Config::get('cron_interval', self::INTERVAL_HOURLY);
        $time = AI_Power_Config::get('cron_time', '09:00');
        
        // Parse time and schedule
        $time_parts = explode(':', $time);
        $hour = intval($time_parts[0]);
        $minute = intval($time_parts[1] ?? 0);
        
        $timestamp = mktime($hour, $minute, 0, date('n'), date('j'), date('Y'));
        
        // If time has passed today, schedule for tomorrow
        if ($timestamp < time()) {
            $timestamp += DAY_IN_SECONDS;
        }
        
        wp_schedule_event($timestamp, $interval, self::HOOK_MAIN);
        
        // Log cron scheduling
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Main cron job scheduled', array(
                'interval' => $interval,
                'next_run' => date('Y-m-d H:i:s', $timestamp),
            ));
        }
    }
    
    /**
     * Schedule generation cron job
     */
    private function schedule_generation_cron() {
        $interval = AI_Power_Config::get('generation_interval', 3600);
        
        // Convert seconds to WordPress cron interval
        $cron_interval = $this->seconds_to_cron_interval($interval);
        
        wp_schedule_event(time(), $cron_interval, self::HOOK_GENERATION);
        
        // Log cron scheduling
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Generation cron job scheduled', array(
                'interval' => $cron_interval,
                'next_run' => date('Y-m-d H:i:s', wp_next_scheduled(self::HOOK_GENERATION)),
            ));
        }
    }
    
    /**
     * Schedule source update cron job
     */
    private function schedule_source_update_cron() {
        $interval = AI_Power_Config::get('source_update_interval', 1800);
        $cron_interval = $this->seconds_to_cron_interval($interval);
        
        wp_schedule_event(time(), $cron_interval, self::HOOK_SOURCE_UPDATE);
        
        // Log cron scheduling
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Source update cron job scheduled', array(
                'interval' => $cron_interval,
                'next_run' => date('Y-m-d H:i:s', wp_next_scheduled(self::HOOK_SOURCE_UPDATE)),
            ));
        }
    }
    
    /**
     * Schedule cleanup cron job
     */
    private function schedule_cleanup_cron() {
        wp_schedule_event(time(), self::INTERVAL_DAILY, self::HOOK_CLEANUP);
        
        // Log cron scheduling
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Cleanup cron job scheduled', array(
                'interval' => self::INTERVAL_DAILY,
                'next_run' => date('Y-m-d H:i:s', wp_next_scheduled(self::HOOK_CLEANUP)),
            ));
        }
    }
    
    /**
     * Schedule health check cron job
     */
    private function schedule_health_check_cron() {
        wp_schedule_event(time(), self::INTERVAL_HOURLY, self::HOOK_HEALTH_CHECK);
        
        // Log cron scheduling
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Health check cron job scheduled', array(
                'interval' => self::INTERVAL_HOURLY,
                'next_run' => date('Y-m-d H:i:s', wp_next_scheduled(self::HOOK_HEALTH_CHECK)),
            ));
        }
    }
    
    /**
     * Convert seconds to WordPress cron interval
     * 
     * @param int $seconds Seconds
     * @return string Cron interval
     */
    private function seconds_to_cron_interval($seconds) {
        if ($seconds <= 15 * MINUTE_IN_SECONDS) {
            return 'ai_power_15min';
        } elseif ($seconds <= 30 * MINUTE_IN_SECONDS) {
            return 'ai_power_30min';
        } elseif ($seconds <= HOUR_IN_SECONDS) {
            return self::INTERVAL_HOURLY;
        } elseif ($seconds <= 2 * HOUR_IN_SECONDS) {
            return 'ai_power_2hours';
        } elseif ($seconds <= 6 * HOUR_IN_SECONDS) {
            return 'ai_power_6hours';
        } elseif ($seconds <= 12 * HOUR_IN_SECONDS) {
            return self::INTERVAL_TWICE_DAILY;
        } else {
            return self::INTERVAL_DAILY;
        }
    }
    
    /**
     * Run main cron job
     */
    public function run_main_cron() {
        // Log cron start
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Main cron job started');
        }
        
        try {
            // Check system health
            $this->check_system_health();
            
            // Update plugin statistics
            $this->update_plugin_stats();
            
            // Check for updates
            $this->check_for_updates();
            
            // Log cron completion
            if (isset($this->components['logger'])) {
                $this->components['logger']->info('Main cron job completed successfully');
            }
            
        } catch (Exception $e) {
            // Log cron error
            if (isset($this->components['logger'])) {
                $this->components['logger']->error('Main cron job failed', array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ));
            }
            
            // Send notification
            if (isset($this->components['notification'])) {
                $this->components['notification']->notify_system_error(array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'context' => 'main_cron',
                ));
            }
        }
    }
    
    /**
     * Run generation cron job
     */
    public function run_generation_cron() {
        // Check if auto generation is enabled
        if (!AI_Power_Config::get('auto_generate', false)) {
            return;
        }
        
        // Log cron start
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Generation cron job started');
        }
        
        try {
            // Check daily limit
            $posts_today = $this->get_posts_generated_today();
            $max_posts = AI_Power_Config::get('max_posts_per_day', 10);
            
            if ($posts_today >= $max_posts) {
                if (isset($this->components['logger'])) {
                    $this->components['logger']->info('Daily post limit reached', array(
                        'posts_today' => $posts_today,
                        'max_posts' => $max_posts,
                    ));
                }
                return;
            }
            
            // Get active sources
            $sources = $this->get_active_sources();
            
            foreach ($sources as $source) {
                try {
                    $this->generate_post_from_source($source);
                    
                    // Check if we've reached the daily limit
                    $posts_today = $this->get_posts_generated_today();
                    if ($posts_today >= $max_posts) {
                        break;
                    }
                    
                } catch (Exception $e) {
                    if (isset($this->components['logger'])) {
                        $this->components['logger']->error('Failed to generate post from source', array(
                            'source' => $source,
                            'error' => $e->getMessage(),
                        ));
                    }
                }
            }
            
            // Log cron completion
            if (isset($this->components['logger'])) {
                $this->components['logger']->info('Generation cron job completed', array(
                    'posts_generated' => $this->get_posts_generated_today() - $posts_today,
                ));
            }
            
        } catch (Exception $e) {
            // Log cron error
            if (isset($this->components['logger'])) {
                $this->components['logger']->error('Generation cron job failed', array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ));
            }
        }
    }
    
    /**
     * Run source update cron job
     */
    public function run_source_update_cron() {
        // Log cron start
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Source update cron job started');
        }
        
        try {
            // Update all active sources
            $sources = $this->get_active_sources();
            $updated_count = 0;
            
            foreach ($sources as $source) {
                try {
                    $result = $this->update_source($source);
                    if ($result) {
                        $updated_count++;
                    }
                } catch (Exception $e) {
                    if (isset($this->components['logger'])) {
                        $this->components['logger']->error('Failed to update source', array(
                            'source' => $source,
                            'error' => $e->getMessage(),
                        ));
                    }
                }
            }
            
            // Log cron completion
            if (isset($this->components['logger'])) {
                $this->components['logger']->info('Source update cron job completed', array(
                    'sources_updated' => $updated_count,
                    'total_sources' => count($sources),
                ));
            }
            
            // Send notification
            if (isset($this->components['notification'])) {
                $this->components['notification']->notify_source_update(array(
                    'sources_updated' => $updated_count,
                    'total_sources' => count($sources),
                ));
            }
            
        } catch (Exception $e) {
            // Log cron error
            if (isset($this->components['logger'])) {
                $this->components['logger']->error('Source update cron job failed', array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ));
            }
        }
    }
    
    /**
     * Run cleanup cron job
     */
    public function run_cleanup_cron() {
        // Log cron start
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Cleanup cron job started');
        }
        
        try {
            // Clean up old logs
            $this->cleanup_old_logs();
            
            // Clean up old temporary files
            $this->cleanup_temp_files();
            
            // Clean up old database records
            $this->cleanup_old_records();
            
            // Log cron completion
            if (isset($this->components['logger'])) {
                $this->components['logger']->info('Cleanup cron job completed successfully');
            }
            
        } catch (Exception $e) {
            // Log cron error
            if (isset($this->components['logger'])) {
                $this->components['logger']->error('Cleanup cron job failed', array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ));
            }
        }
    }
    
    /**
     * Run health check cron job
     */
    public function run_health_check_cron() {
        try {
            // Check system resources
            $this->check_system_resources();
            
            // Check API quotas
            $this->check_api_quotas();
            
            // Check database health
            $this->check_database_health();
            
            // Check file system health
            $this->check_filesystem_health();
            
        } catch (Exception $e) {
            // Log health check error
            if (isset($this->components['logger'])) {
                $this->components['logger']->error('Health check cron job failed', array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ));
            }
        }
    }
    
    /**
     * Check system health
     */
    private function check_system_health() {
        // Check WordPress version
        $wp_version = get_bloginfo('version');
        $min_wp_version = '5.0';
        
        if (version_compare($wp_version, $min_wp_version, '<')) {
            throw new Exception("WordPress version {$wp_version} is below minimum required version {$min_wp_version}");
        }
        
        // Check PHP version
        $php_version = PHP_VERSION;
        $min_php_version = '7.4';
        
        if (version_compare($php_version, $min_php_version, '<')) {
            throw new Exception("PHP version {$php_version} is below minimum required version {$min_php_version}");
        }
        
        // Check memory limit
        $memory_limit = ini_get('memory_limit');
        $memory_limit_bytes = $this->return_bytes($memory_limit);
        $min_memory = 64 * 1024 * 1024; // 64MB
        
        if ($memory_limit_bytes < $min_memory) {
            throw new Exception("Memory limit {$memory_limit} is below minimum required 64M");
        }
    }
    
    /**
     * Update plugin statistics
     */
    private function update_plugin_stats() {
        $stats = array(
            'last_cron_run' => current_time('mysql'),
            'posts_generated_today' => $this->get_posts_generated_today(),
            'total_posts_generated' => $this->get_total_posts_generated(),
            'active_sources' => count($this->get_active_sources()),
            
            'system_memory_usage' => memory_get_usage(true),
            'system_memory_peak' => memory_get_peak_usage(true),
        );
        
        update_option('ai_power_stats', $stats);
    }
    
    /**
     * Check for updates
     */
    private function check_for_updates() {
        // Check for plugin updates
        if (!function_exists('get_site_transient')) {
            return;
        }
        
        $update_plugins = get_site_transient('update_plugins');
        if ($update_plugins && isset($update_plugins->response)) {
            foreach ($update_plugins->response as $plugin_file => $plugin_data) {
                if (strpos($plugin_file, 'ai-power') !== false) {
                    // Log update available
                    if (isset($this->components['logger'])) {
                        $this->components['logger']->info('Plugin update available', array(
                            'current_version' => AI_POWER_VERSION,
                            'new_version' => $plugin_data->new_version,
                        ));
                    }
                }
            }
        }
    }
    
    /**
     * Get posts generated today
     * 
     * @return int Number of posts generated today
     */
    private function get_posts_generated_today() {
        $args = array(
            'post_type' => AI_Power_Config::get('post_type', 'post'),
            'post_status' => 'any',
            'meta_query' => array(
                array(
                    'key' => '_ai_power_generated',
                    'value' => date('Y-m-d'),
                    'compare' => 'LIKE',
                ),
            ),
            'posts_per_page' => -1,
            'fields' => 'ids',
        );
        
        $query = new WP_Query($args);
        return $query->found_posts;
    }
    
    /**
     * Get total posts generated
     * 
     * @return int Total number of posts generated
     */
    private function get_total_posts_generated() {
        $args = array(
            'post_type' => AI_Power_Config::get('post_type', 'post'),
            'post_status' => 'any',
            'meta_query' => array(
                array(
                    'key' => '_ai_power_generated',
                    'compare' => 'EXISTS',
                ),
            ),
            'posts_per_page' => -1,
            'fields' => 'ids',
        );
        
        $query = new WP_Query($args);
        return $query->found_posts;
    }
    
    /**
     * Get active sources
     * 
     * @return array Active sources
     */
    private function get_active_sources() {
        // This would typically come from the source manager
        // For now, return empty array
        return array();
    }
    
    /**
     * Generate post from source
     * 
     * @param array $source Source data
     * @return bool True if successful, false otherwise
     */
    private function generate_post_from_source($source) {
        // This would typically use the post generator
        // For now, return false
        return false;
    }
    
    /**
     * Update source
     * 
     * @param array $source Source data
     * @return bool True if successful, false otherwise
     */
    private function update_source($source) {
        // This would typically use the source manager
        // For now, return false
        return false;
    }
    
    /**
     * Clean up old logs
     */
    private function cleanup_old_logs() {
        // This would typically use the logger
        // For now, do nothing
    }
    
    /**
     * Clean up temporary files
     */
    private function cleanup_temp_files() {
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/ai-power-temp/';
        
        if (is_dir($temp_dir)) {
            $files = glob($temp_dir . '*');
            $cutoff_time = time() - (24 * 60 * 60); // 24 hours
            
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < $cutoff_time) {
                    unlink($file);
                }
            }
        }
    }
    
    /**
     * Clean up old database records
     */
    private function cleanup_old_records() {
        global $wpdb;
        
        // Limpeza de logs removida
    }
    
    /**
     * Check system resources
     */
    private function check_system_resources() {
        // Check memory usage
        $memory_usage = memory_get_usage(true);
        $memory_limit = $this->return_bytes(ini_get('memory_limit'));
        $memory_percentage = ($memory_usage / $memory_limit) * 100;
        
        if ($memory_percentage > 80) {
            if (isset($this->components['logger'])) {
                $this->components['logger']->warning('High memory usage detected', array(
                    'usage' => $this->format_bytes($memory_usage),
                    'limit' => ini_get('memory_limit'),
                    'percentage' => round($memory_percentage, 2),
                ));
            }
        }
        
        // Check execution time
        $max_execution_time = ini_get('max_execution_time');
        if ($max_execution_time > 0) {
            $elapsed_time = time() - $_SERVER['REQUEST_TIME'];
            $time_percentage = ($elapsed_time / $max_execution_time) * 100;
            
            if ($time_percentage > 80) {
                if (isset($this->components['logger'])) {
                    $this->components['logger']->warning('High execution time detected', array(
                        'elapsed' => $elapsed_time,
                        'limit' => $max_execution_time,
                        'percentage' => round($time_percentage, 2),
                    ));
                }
            }
        }
    }
    
    /**
     * Check API quotas
     */
    private function check_api_quotas() {
        // This would typically check OpenAI API quotas
        // For now, do nothing
    }
    
    /**
     * Check database health
     */
    private function check_database_health() {
        global $wpdb;
        
        // Check database connection
        $result = $wpdb->get_var($wpdb->prepare("SELECT %s", '1'));
        if ($result !== '1') {
            throw new Exception('Database connection failed');
        }
        
        // Check table sizes (using WordPress posts table for CPTs)
        $tables = array(
            $wpdb->posts, // All our CPTs use the standard posts table
        );
        
        foreach ($tables as $table) {
            $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", $table));
            if ($count > 10000) {
                if (isset($this->components['logger'])) {
                    $this->components['logger']->warning('Large table detected', array(
                        'table' => $table,
                        'count' => $count,
                    ));
                }
            }
        }
    }
    
    /**
     * Check filesystem health
     */
    private function check_filesystem_health() {
        $upload_dir = wp_upload_dir();
        
        // Check upload directory permissions
        if (!is_writable($upload_dir['basedir'])) {
            if (isset($this->components['logger'])) {
                $this->components['logger']->warning('Upload directory not writable', array(
                    'path' => $upload_dir['basedir'],
                ));
            }
        }
        
        // Check available disk space
        $free_space = disk_free_space($upload_dir['basedir']);
        $total_space = disk_total_space($upload_dir['basedir']);
        $used_percentage = (($total_space - $free_space) / $total_space) * 100;
        
        if ($used_percentage > 90) {
            if (isset($this->components['logger'])) {
                $this->components['logger']->warning('Low disk space detected', array(
                    'free_space' => $this->format_bytes($free_space),
                    'total_space' => $this->format_bytes($total_space),
                    'used_percentage' => round($used_percentage, 2),
                ));
            }
        }
    }
    
    /**
     * Convert memory string to bytes
     * 
     * @param string $val Memory string (e.g., '64M', '1G')
     * @return int Bytes
     */
    private function return_bytes($val) {
        $val = trim($val);
        $last = strtolower($val[strlen($val) - 1]);
        $val = (int) $val;
        
        switch ($last) {
            case 'g':
                $val *= 1024;
            case 'm':
                $val *= 1024;
            case 'k':
                $val *= 1024;
        }
        
        return $val;
    }
    
    /**
     * Format bytes to human readable format
     * 
     * @param int $bytes Bytes
     * @return string Formatted string
     */
    private function format_bytes($bytes) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
    
    /**
     * Clear all cron jobs
     */
    public function clear_all_cron_jobs() {
        wp_clear_scheduled_hook(self::HOOK_MAIN);
        wp_clear_scheduled_hook(self::HOOK_GENERATION);
        wp_clear_scheduled_hook(self::HOOK_SOURCE_UPDATE);
        wp_clear_scheduled_hook(self::HOOK_CLEANUP);
        wp_clear_scheduled_hook(self::HOOK_HEALTH_CHECK);
        
        // Log cron clearing
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('All cron jobs cleared');
        }
    }
    
    /**
     * Get cron status
     * 
     * @return array Cron status information
     */
    public function get_cron_status() {
        $status = array();
        
        $hooks = array(
            self::HOOK_MAIN => __('Main Cron', 'ai-power'),
            self::HOOK_GENERATION => __('Generation Cron', 'ai-power'),
            self::HOOK_SOURCE_UPDATE => __('Source Update Cron', 'ai-power'),
            self::HOOK_CLEANUP => __('Cleanup Cron', 'ai-power'),
            self::HOOK_HEALTH_CHECK => __('Health Check Cron', 'ai-power'),
        );
        
        foreach ($hooks as $hook => $name) {
            $next_run = wp_next_scheduled($hook);
            $status[$hook] = array(
                'name' => $name,
                'scheduled' => $next_run !== false,
                'next_run' => $next_run ? date('Y-m-d H:i:s', $next_run) : null,
                'status' => $next_run !== false ? 'active' : 'inactive',
            );
        }
        
        return $status;
    }
    
    /**
     * AJAX handler for scheduling cron
     */
    public function ajax_schedule_cron() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $this->init_cron();
        
        wp_send_json_success(__('Cron jobs scheduled successfully', 'ai-power'));
    }
    
    /**
     * AJAX handler for clearing cron
     */
    public function ajax_clear_cron() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $this->clear_all_cron_jobs();
        
        wp_send_json_success(__('Cron jobs cleared successfully', 'ai-power'));
    }
    
    /**
     * AJAX handler for cron status
     */
    public function ajax_cron_status() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $status = $this->get_cron_status();
        wp_send_json_success($status);
    }
    
    /**
     * AJAX handler for cron cleanup
     */
    public function ajax_cleanup_cron() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $this->clear_orphaned_cron_jobs();
        $fixed_count = $this->fix_invalid_schedules();
        
        wp_send_json_success(array(
            'message' => sprintf(__('Cron cleanup completed. Fixed %d invalid schedules.', 'ai-power'), $fixed_count),
            'fixed_count' => $fixed_count,
        ));
    }
    
    /**
     * Clear orphaned cron jobs
     */
    public function clear_orphaned_cron_jobs() {
        // Clear legacy cron jobs that might be causing issues
        $legacy_hooks = array(
            'ci9aip_cron_execute_prompts',
            'ci9aip_cron_execute_sources',
            'aip_cron_execute_prompts',
            'aip_cron_execute_sources',
        );
        
        foreach ($legacy_hooks as $hook) {
            wp_clear_scheduled_hook($hook);
            
            // Also clear any specific scheduled events
            $timestamp = wp_next_scheduled($hook);
            while ($timestamp) {
                wp_unschedule_event($timestamp, $hook);
                $timestamp = wp_next_scheduled($hook);
            }
        }
        
        // Log cleanup
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Orphaned cron jobs cleared', array(
                'hooks_cleared' => $legacy_hooks,
            ));
        }
    }
    
    /**
     * Fix invalid cron schedules
     */
    public function fix_invalid_schedules() {
        // Get all cron events
        $cron_events = _get_cron_array();
        $fixed_count = 0;
        
        if ($cron_events) {
            foreach ($cron_events as $timestamp => $events) {
                foreach ($events as $hook => $args) {
                    foreach ($args as $key => $data) {
                        if (isset($data['schedule']) && !wp_get_schedule($hook)) {
                            // Schedule doesn't exist, remove the event
                            wp_unschedule_event($timestamp, $hook, $data['args']);
                            $fixed_count++;
                            
                            // Log the fix
                            if (isset($this->components['logger'])) {
                                $this->components['logger']->warning('Removed invalid cron schedule', array(
                                    'hook' => $hook,
                                    'schedule' => $data['schedule'],
                                    'timestamp' => $timestamp,
                                ));
                            }
                        }
                    }
                }
            }
        }
        
        // Log fix summary
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Invalid cron schedules fixed', array(
                'events_fixed' => $fixed_count,
            ));
        }
        
        return $fixed_count;
    }
}

// Removed self-instantiation - handled by AI_Power::init_components()
