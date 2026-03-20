<?php
/**
 * Activator Class for AI Power
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Activator
 * 
 * Handles plugin activation and setup
 */
class AI_Power_Activator {
    
    /**
     * Plugin activation hook
     */
    public static function activate() {
        // Check system requirements
        self::check_requirements();
        
        // Create database tables
        self::create_tables();
        
        // Set default options
        self::set_default_options();
        
        // Create upload directories
        self::create_upload_directories();
        
        // Schedule cron jobs
        self::schedule_cron_jobs();
        
        // Set activation flag
        update_option('ai_power_activated', true);
        update_option('ai_power_activation_date', current_time('mysql'));
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Log activation
        if (class_exists('AI_Power_Logger')) {
            $logger = new AI_Power_Logger();
            $logger->info('Plugin activated successfully', array(
                'version' => AI_POWER_VERSION,
                'wordpress_version' => get_bloginfo('version'),
                'php_version' => PHP_VERSION,
                'mysql_version' => self::get_mysql_version(),
            ));
        }
    }
    
    /**
     * Check system requirements
     * 
     * @throws Exception If requirements not met
     */
    private static function check_requirements() {
        // Check WordPress version
        $wp_version = get_bloginfo('version');
        $min_wp_version = '5.0';
        
        if (version_compare($wp_version, $min_wp_version, '<')) {
            throw new Exception(
                sprintf(
                    'AI Power requires WordPress version %s or higher. Current version: %s',
                    $min_wp_version,
                    $wp_version
                )
            );
        }
        
        // Check PHP version
        $min_php_version = '7.4';
        
        if (version_compare(PHP_VERSION, $min_php_version, '<')) {
            throw new Exception(
                sprintf(
                    'AI Power requires PHP version %s or higher. Current version: %s',
                    $min_php_version,
                    PHP_VERSION
                )
            );
        }
        
        // Check PHP extensions
        $required_extensions = array('curl', 'json', 'mbstring');
        $missing_extensions = array();
        
        foreach ($required_extensions as $extension) {
            if (!extension_loaded($extension)) {
                $missing_extensions[] = $extension;
            }
        }
        
        if (!empty($missing_extensions)) {
            throw new Exception(
                sprintf(
                    'AI Power requires the following PHP extensions: %s',
                    implode(', ', $missing_extensions)
                )
            );
        }
        
        // Check memory limit
        $memory_limit = ini_get('memory_limit');
        $memory_limit_bytes = self::return_bytes($memory_limit);
        $min_memory = 64 * 1024 * 1024; // 64MB
        
        if ($memory_limit_bytes < $min_memory) {
            throw new Exception(
                sprintf(
                    'AI Power requires at least 64MB of memory. Current limit: %s',
                    $memory_limit
                )
            );
        }
        
        // Check if we can write to uploads directory
        $upload_dir = wp_upload_dir();
        if (!is_writable($upload_dir['basedir'])) {
            throw new Exception(
                sprintf(
                    'AI Power requires write access to the uploads directory: %s',
                    $upload_dir['basedir']
                )
            );
        }
    }
    
    /**
     * Create database tables
     */
    private static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Sources table
        $sources_table = $wpdb->prefix . 'ai_power_sources';
        $sources_sql = "CREATE TABLE $sources_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            type varchar(50) NOT NULL,
            url text,
            config longtext,
            status varchar(20) DEFAULT 'active',
            last_update datetime DEFAULT CURRENT_TIMESTAMP,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY type (type),
            KEY status (status),
            KEY last_update (last_update)
        ) $charset_collate;";
        
        // Prompts table
        $prompts_table = $wpdb->prefix . 'ai_power_prompts';
        $prompts_sql = "CREATE TABLE $prompts_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            prompt text NOT NULL,
            variables longtext,
            category varchar(100),
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY category (category),
            KEY status (status)
        ) $charset_collate;";
        
        // Generation history table
        $history_table = $wpdb->prefix . 'ai_power_history';
        $history_sql = "CREATE TABLE $history_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            post_id bigint(20),
            prompt text NOT NULL,
            source_id bigint(20),
            status varchar(20) DEFAULT 'completed',
            generated_at datetime DEFAULT CURRENT_TIMESTAMP,
            completed_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY post_id (post_id),
            KEY source_id (source_id),
            KEY status (status),
            KEY generated_at (generated_at)
        ) $charset_collate;";
        
        // Logs table
        $logs_table = $wpdb->prefix . 'ai_power_logs';
        $logs_sql = "CREATE TABLE $logs_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            timestamp datetime DEFAULT CURRENT_TIMESTAMP,
            level varchar(20) NOT NULL,
            message text NOT NULL,
            context text,
            user_id bigint(20),
            ip_address varchar(45),
            user_agent text,
            request_uri text,
            PRIMARY KEY (id),
            KEY level (level),
            KEY timestamp (timestamp),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        // Statistics table
        $stats_table = $wpdb->prefix . 'ai_power_statistics';
        $stats_sql = "CREATE TABLE $stats_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            date date NOT NULL,
            posts_generated int(11) DEFAULT 0,
            api_calls int(11) DEFAULT 0,
            errors int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY date (date)
        ) $charset_collate;";
        
        // API usage table
        $api_usage_table = $wpdb->prefix . 'ai_power_api_usage';
        $api_usage_sql = "CREATE TABLE $api_usage_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            service varchar(50) NOT NULL,
            endpoint varchar(100) NOT NULL,
            tokens_used int(11) DEFAULT 0,
            cost decimal(10,6) DEFAULT 0.000000,
            timestamp datetime DEFAULT CURRENT_TIMESTAMP,
            user_id bigint(20),
            PRIMARY KEY (id),
            KEY service (service),
            KEY endpoint (endpoint),
            KEY timestamp (timestamp),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Create tables
        dbDelta($sources_sql);
        dbDelta($prompts_sql);
        dbDelta($history_sql);
        dbDelta($logs_sql);
        dbDelta($stats_sql);
        dbDelta($api_usage_sql);
        
        // Check for errors
        $errors = $wpdb->last_error;
        if (!empty($errors)) {
            throw new Exception('Failed to create database tables: ' . $errors);
        }
    }
    
    /**
     * Set default options
     */
    private static function set_default_options() {
        $default_options = array(
            'enabled' => true,
            'debug_mode' => false,
            'log_level' => 'info',
            'openai_api_key' => '',
            'openai_model' => 'gpt-3.5-turbo',
            'openai_max_tokens' => 1000,
            'openai_temperature' => 0.7,
            'auto_generate' => false,
            'generation_interval' => 3600,
            'max_posts_per_day' => 10,
            'post_status' => 'draft',
            'post_type' => 'post',
            'generate_images' => true,
            'image_size' => '1024x1024',
            'image_quality' => 'standard',
            'image_style' => 'natural',
            'sources_enabled' => array('rss', 'youtube', 'reddit'),
            'source_update_interval' => 1800,
            'max_sources_per_post' => 3,
            'cron_enabled' => true,
            'cron_interval' => 'hourly',
            'cron_time' => '09:00',
            
            'batch_size' => 5,
            'email_notifications' => false,
            'admin_email' => get_option('admin_email'),
            'notification_events' => array('generation_start', 'generation_complete', 'error'),
            'rate_limit_enabled' => true,
            'max_requests_per_hour' => 100,
            'allowed_ips' => array(),
            'blocked_ips' => array(),
            'custom_prompts' => array(),
            'post_templates' => array(),
            'meta_fields' => array(),
            'taxonomies' => array(),
        );
        
        // Only set options if they don't exist
        $existing_options = get_option('ai_power_options', array());
        $options_to_set = array_diff_key($default_options, $existing_options);
        
        if (!empty($options_to_set)) {
            $merged_options = array_merge($existing_options, $options_to_set);
            update_option('ai_power_options', $merged_options);
        }
        
        // Set version
        update_option('ai_power_version', AI_POWER_VERSION);
    }
    
    /**
     * Create upload directories
     */
    private static function create_upload_directories() {
        $upload_dir = wp_upload_dir();
        
        // Main plugin directory
        $plugin_dir = $upload_dir['basedir'] . '/ai-power/';
        if (!is_dir($plugin_dir)) {
            wp_mkdir_p($plugin_dir);
        }
        
        // Temporary files directory
        $temp_dir = $plugin_dir . 'temp/';
        if (!is_dir($temp_dir)) {
            wp_mkdir_p($temp_dir);
        }
        
        // Generated images directory
        $images_dir = $plugin_dir . 'images/';
        if (!is_dir($images_dir)) {
            wp_mkdir_p($images_dir);
        }
        
                
        // Create .htaccess files for security
        self::create_htaccess_files($plugin_dir);
        
        // Create index.php files to prevent directory listing
        self::create_index_files($plugin_dir);
    }
    
    /**
     * Create .htaccess files for security
     * 
     * @param string $base_dir Base directory
     */
    private static function create_htaccess_files($base_dir) {
        $htaccess_content = "# BEGIN AI Power Security\n";
        $htaccess_content .= "Order Deny,Allow\n";
        $htaccess_content .= "Deny from all\n";
        $htaccess_content .= "# END AI Power Security\n";
        
        // Create .htaccess in main directory
        $htaccess_file = $base_dir . '.htaccess';
        if (!file_exists($htaccess_file)) {
            file_put_contents($htaccess_file, $htaccess_content);
        }
        
        // Create .htaccess in temp directory
        $temp_htaccess = $base_dir . 'temp/.htaccess';
        if (!file_exists($temp_htaccess)) {
            file_put_contents($temp_htaccess, $htaccess_content);
        }
        
            }
    
    /**
     * Create index.php files to prevent directory listing
     * 
     * @param string $base_dir Base directory
     */
    private static function create_index_files($base_dir) {
        $index_content = "<?php\n// Silence is golden.\n";
        
        $directories = array(
            $base_dir,
            $base_dir . 'temp/',
            $base_dir . 'images/',
            
        );
        
        foreach ($directories as $dir) {
            $index_file = $dir . 'index.php';
            if (!file_exists($index_file)) {
                file_put_contents($index_file, $index_content);
            }
        }
    }
    
    /**
     * Schedule cron jobs
     */
    private static function schedule_cron_jobs() {
        // Clear any existing cron jobs
        wp_clear_scheduled_hook('ai_power_cron');
        wp_clear_scheduled_hook('ai_power_generation_cron');
        wp_clear_scheduled_hook('ai_power_source_update_cron');
        wp_clear_scheduled_hook('ai_power_cleanup_cron');
        wp_clear_scheduled_hook('ai_power_health_check_cron');
        
        // Schedule main cron job
        $cron_time = get_option('ai_power_cron_time', '09:00');
        $time_parts = explode(':', $cron_time);
        $hour = intval($time_parts[0]);
        $minute = intval($time_parts[1] ?? 0);
        
        $timestamp = mktime($hour, $minute, 0, date('n'), date('j'), date('Y'));
        
        // If time has passed today, schedule for tomorrow
        if ($timestamp < time()) {
            $timestamp += DAY_IN_SECONDS;
        }
        
        $cron_interval = get_option('ai_power_cron_interval', 'hourly');
        wp_schedule_event($timestamp, $cron_interval, 'ai_power_cron');
        
        // Schedule other cron jobs
        wp_schedule_event(time(), 'hourly', 'ai_power_source_update_cron');
        wp_schedule_event(time(), 'daily', 'ai_power_cleanup_cron');
        wp_schedule_event(time(), 'hourly', 'ai_power_health_check_cron');
        
        // Schedule generation cron if auto generation is enabled
        if (get_option('ai_power_auto_generate', false)) {
            $generation_interval = get_option('ai_power_generation_interval', 3600);
            $cron_interval = self::seconds_to_cron_interval($generation_interval);
            wp_schedule_event(time(), $cron_interval, 'ai_power_generation_cron');
        }
    }
    
    /**
     * Convert seconds to WordPress cron interval
     * 
     * @param int $seconds Seconds
     * @return string Cron interval
     */
    private static function seconds_to_cron_interval($seconds) {
        if ($seconds <= 15 * MINUTE_IN_SECONDS) {
            return 'ai_power_15min';
        } elseif ($seconds <= 30 * MINUTE_IN_SECONDS) {
            return 'ai_power_30min';
        } elseif ($seconds <= HOUR_IN_SECONDS) {
            return 'hourly';
        } elseif ($seconds <= 2 * HOUR_IN_SECONDS) {
            return 'ai_power_2hours';
        } elseif ($seconds <= 6 * HOUR_IN_SECONDS) {
            return 'ai_power_6hours';
        } elseif ($seconds <= 12 * HOUR_IN_SECONDS) {
            return 'twicedaily';
        } else {
            return 'daily';
        }
    }
    
    /**
     * Get MySQL version
     * 
     * @return string MySQL version
     */
    private static function get_mysql_version() {
        global $wpdb;
        
        $version = $wpdb->get_var($wpdb->prepare("SELECT VERSION()"));
        return $version ?: 'Unknown';
    }
    
    /**
     * Convert memory string to bytes
     * 
     * @param string $val Memory string (e.g., '64M', '1G')
     * @return int Bytes
     */
    private static function return_bytes($val) {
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
     * Check if plugin is properly activated
     * 
     * @return bool True if properly activated, false otherwise
     */
    public static function is_properly_activated() {
        // Check if activation flag exists
        if (!get_option('ai_power_activated')) {
            return false;
        }
        
        // Check if required tables exist
        global $wpdb;
        
        $required_tables = array(
            $wpdb->prefix . 'ai_power_sources',
            $wpdb->prefix . 'ai_power_prompts',
            $wpdb->prefix . 'ai_power_history',
            $wpdb->prefix . 'ai_power_logs',
            $wpdb->prefix . 'ai_power_statistics',
            $wpdb->prefix . 'ai_power_api_usage',
        );
        
        foreach ($required_tables as $table) {
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
            if (!$table_exists) {
                return false;
            }
        }
        
        // Check if upload directories exist
        $upload_dir = wp_upload_dir();
        $plugin_dir = $upload_dir['basedir'] . '/ai-power/';
        
        if (!is_dir($plugin_dir)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Repair plugin installation
     */
    public static function repair_installation() {
        try {
            // Recreate tables
            self::create_tables();
            
            // Recreate upload directories
            self::create_upload_directories();
            
            // Reschedule cron jobs
            self::schedule_cron_jobs();
            
            // Set activation flag
            update_option('ai_power_activated', true);
            update_option('ai_power_activation_date', current_time('mysql'));
            
            return true;
            
        } catch (Exception $e) {
            return false;
        }
    }
}
