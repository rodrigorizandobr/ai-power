<?php
/**
 * Logger Class for AI Power
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Logger
 * 
 * Handles all logging functionality for the plugin
 */
class AI_Power_Logger {
    
    /**
     * Log levels
     */
    const LEVEL_DEBUG = 'debug';
    const LEVEL_INFO = 'info';
    const LEVEL_WARNING = 'warning';
    const LEVEL_ERROR = 'error';
    const LEVEL_CRITICAL = 'critical';
    
    /**
     * Log table name
     */
    private $log_table;
    
    /**
     * Maximum log entries to keep
     */
    private $max_logs = 10000;
    
    /**
     * Initialize the logger
     * 
     * Sets up the log table and hooks for automatic table creation
     * 
     * @since 1.0.0
     */
    public function __construct() {
        global $wpdb;
        $this->log_table = $wpdb->prefix . 'ai_power_logs';
        
        // Only add hooks if WordPress functions exist (prevents errors in static analysis)
        if (function_exists('add_action')) {
            add_action('init', array($this, 'maybe_create_log_table'));
            add_action('wp_ajax_ai_power_clear_logs', array($this, 'ajax_clear_logs'));
            add_action('wp_ajax_ai_power_export_logs', array($this, 'ajax_export_logs'));
        }
    }
    
    /**
     * Create log table if it doesn't exist
     * 
     * Creates the custom log table with proper charset and indexes
     * 
     * @since 1.0.0
     */
    public function maybe_create_log_table() {
        global $wpdb;
        
        $table_name = $this->log_table;
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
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
        
        // Check if WordPress functions exist before using them
        if (defined('ABSPATH') && function_exists('dbDelta')) {
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
        }
    }
    
    /**
     * Log a message
     * 
     * @param string $level Log level
     * @param string $message Log message
     * @param array $context Additional context
     * @return bool True if logged successfully, false otherwise
     */
    public function log($level, $message, $context = array()) {
        // Validate log level
        if (!in_array($level, array(self::LEVEL_DEBUG, self::LEVEL_INFO, self::LEVEL_WARNING, self::LEVEL_ERROR, self::LEVEL_CRITICAL))) {
            $level = self::LEVEL_INFO;
        }
        
        // Don't log debug messages in production
        if ($level === self::LEVEL_DEBUG && (!defined('WP_DEBUG') || !WP_DEBUG)) {
            return true;
        }
        
        // Prepare context data
        $context_data = array();
        if (!empty($context)) {
            $user_id = function_exists('get_current_user_id') ? get_current_user_id() : 0;
            $context_data = array_merge($context, array(
                'user_id' => $user_id,
                'ip_address' => $this->get_client_ip(),
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '',
                'request_uri' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '',
            ));
        }
        
        // Insert into database
        global $wpdb;
        $result = $wpdb->insert(
            $this->log_table,
            array(
                'level' => $level,
                'message' => $message,
                'context' => json_encode($context_data),
                'user_id' => $context_data['user_id'] ?? 0,
                'ip_address' => $context_data['ip_address'] ?? '',
                'user_agent' => $context_data['user_agent'] ?? '',
                'request_uri' => $context_data['request_uri'] ?? '',
            ),
            array('%s', '%s', '%s', '%d', '%s', '%s', '%s')
        );
        
        // Clean old logs if needed
        $this->cleanup_old_logs();
        
        // Also log to WordPress error log for critical errors
        if ($level === self::LEVEL_CRITICAL || $level === self::LEVEL_ERROR) {
            error_log(sprintf(
                '[AI Power %s] %s - %s',
                strtoupper($level),
                $message,
                json_encode($context_data)
            ));
        }
        
        return $result !== false;
    }
    
    /**
     * Log debug message
     * 
     * @param string $message Log message
     * @param array $context Additional context
     * @return bool True if logged successfully, false otherwise
     */
    public function debug($message, $context = array()) {
        return $this->log(self::LEVEL_DEBUG, $message, $context);
    }
    
    /**
     * Log info message
     * 
     * @param string $message Log message
     * @param array $context Additional context
     * @return bool True if logged successfully, false otherwise
     */
    public function info($message, $context = array()) {
        return $this->log(self::LEVEL_INFO, $message, $context);
    }
    
    /**
     * Log warning message
     * 
     * @param string $message Log message
     * @param array $context Additional context
     * @return bool True if logged successfully, false otherwise
     */
    public function warning($message, $context = array()) {
        return $this->log(self::LEVEL_WARNING, $message, $context);
    }
    
    /**
     * Log error message
     * 
     * @param string $message Log message
     * @param array $context Additional context
     * @return bool True if logged successfully, false otherwise
     */
    public function error($message, $context = array()) {
        return $this->log(self::LEVEL_ERROR, $message, $context);
    }
    
    /**
     * Log critical message
     * 
     * @param string $message Log message
     * @param array $context Additional context
     * @return bool True if logged successfully, false otherwise
     */
    public function critical($message, $context = array()) {
        return $this->log(self::LEVEL_CRITICAL, $message, $context);
    }
    
    /**
     * Get logs with filters
     * 
     * @param array $args Query arguments
     * @return array Array of log entries
     */
    public function get_logs($args = array()) {
        global $wpdb;
        
        $defaults = array(
            'level' => '',
            'user_id' => '',
            'date_from' => '',
            'date_to' => '',
            'limit' => 100,
            'offset' => 0,
            'orderby' => 'timestamp',
            'order' => 'DESC',
        );
        
        // Use wp_parse_args if available, otherwise implement the functionality
        if (function_exists('wp_parse_args')) {
            $args = wp_parse_args($args, $defaults);
        } else {
            // Simple implementation of wp_parse_args
            $args = array_merge($defaults, (array) $args);
        }
        
        $where = array('1=1');
        $values = array();
        
        if (!empty($args['level'])) {
            $where[] = 'level = %s';
            $values[] = $args['level'];
        }
        
        if (!empty($args['user_id'])) {
            $where[] = 'user_id = %d';
            $values[] = $args['user_id'];
        }
        
        if (!empty($args['date_from'])) {
            $where[] = 'timestamp >= %s';
            $values[] = $args['date_from'];
        }
        
        if (!empty($args['date_to'])) {
            $where[] = 'timestamp <= %s';
            $values[] = $args['date_to'];
        }
        
        $where_clause = implode(' AND ', $where);
        $order_clause = $args['orderby'] . ' ' . $args['order'];
        
        $query = $wpdb->prepare(
            "SELECT * FROM {$this->log_table} WHERE {$where_clause} ORDER BY {$order_clause} LIMIT %d OFFSET %d",
            array_merge($values, array($args['limit'], $args['offset']))
        );
        
        $results = $wpdb->get_results($query);
        
        // Decode context JSON
        foreach ($results as $result) {
            if (!empty($result->context)) {
                $result->context = json_decode($result->context, true);
            }
        }
        
        return $results;
    }
    
    /**
     * Get log statistics
     * 
     * @return array Log statistics
     */
    public function get_log_stats() {
        global $wpdb;
        
        $stats = array();
        
        // Total logs
        $stats['total'] = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", $this->log_table));
        
        // Logs by level
        $level_stats = $wpdb->get_results(
            "SELECT level, COUNT(*) as count FROM {$this->log_table} GROUP BY level"
        );
        
        foreach ($level_stats as $stat) {
            $stats['by_level'][$stat->level] = $stat->count;
        }
        
        // Logs by date (last 30 days)
        $date_stats = $wpdb->get_results(
            "SELECT DATE(timestamp) as date, COUNT(*) as count 
             FROM {$this->log_table} 
             WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
             GROUP BY DATE(timestamp) 
             ORDER BY date DESC"
        );
        
        $stats['by_date'] = $date_stats;
        
        return $stats;
    }
    
    /**
     * Clear logs
     * 
     * @param array $args Clear arguments
     * @return bool True if cleared successfully, false otherwise
     */
    public function clear_logs($args = array()) {
        global $wpdb;
        
        $defaults = array(
            'level' => '',
            'date_before' => '',
            'all' => false,
        );
        
        $args = wp_parse_args($args, $defaults);
        
        if ($args['all']) {
            $result = $wpdb->query($wpdb->prepare("TRUNCATE TABLE %i", $this->log_table));
        } else {
            $where = array();
            $values = array();
            
            if (!empty($args['level'])) {
                $where[] = 'level = %s';
                $values[] = $args['level'];
            }
            
            if (!empty($args['date_before'])) {
                $where[] = 'timestamp < %s';
                $values[] = $args['date_before'];
            }
            
            if (empty($where)) {
                return false;
            }
            
            $where_clause = implode(' AND ', $where);
            $query = $wpdb->prepare(
                "DELETE FROM {$this->log_table} WHERE {$where_clause}",
                $values
            );
            
            $result = $wpdb->query($query);
        }
        
        return $result !== false;
    }
    
    /**
     * Export logs to CSV
     * 
     * @param array $args Export arguments
     * @return string CSV content
     */
    public function export_logs_csv($args = array()) {
        $logs = $this->get_logs($args);
        
        $csv = array();
        $csv[] = array('ID', 'Timestamp', 'Level', 'Message', 'User ID', 'IP Address', 'User Agent', 'Request URI', 'Context');
        
        foreach ($logs as $log) {
            $context = !empty($log->context) ? json_encode($log->context) : '';
            $csv[] = array(
                $log->id,
                $log->timestamp,
                $log->level,
                $log->message,
                $log->user_id,
                $log->ip_address,
                $log->user_agent,
                $log->request_uri,
                $context,
            );
        }
        
        $output = '';
        foreach ($csv as $row) {
            $output .= '"' . implode('","', array_map('addslashes', $row)) . '"' . "\n";
        }
        
        return $output;
    }
    
    /**
     * Clean up old logs
     */
    private function cleanup_old_logs() {
        global $wpdb;
        
        $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", $this->log_table));
        
        if ($count > $this->max_logs) {
            $delete_count = $count - $this->max_logs;
            $wpdb->query(
                $wpdb->prepare("DELETE FROM %i ORDER BY timestamp ASC LIMIT %d", $this->log_table, $delete_count)
            );
        }
    }
    
    /**
     * Get client IP address
     * 
     * @return string Client IP address
     */
    private function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '';
    }
    
    /**
     * AJAX handler for clearing logs
     */
    public function ajax_clear_logs() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_die(__('Security check failed', 'ai-power'));
        }
        
        $args = array();
        
        if (isset($_POST['clear_all']) && $_POST['clear_all'] === 'true') {
            $args['all'] = true;
        } else {
            if (!empty($_POST['level'])) {
                $args['level'] = sanitize_text_field($_POST['level']);
            }
            if (!empty($_POST['date_before'])) {
                $args['date_before'] = sanitize_text_field($_POST['date_before']);
            }
        }
        
        $result = $this->clear_logs($args);
        
        if ($result) {
            wp_send_json_success(__('Logs cleared successfully', 'ai-power'));
        } else {
            wp_send_json_error(__('Failed to clear logs', 'ai-power'));
        }
    }
    
    /**
     * AJAX handler for exporting logs
     */
    public function ajax_export_logs() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_die(__('Security check failed', 'ai-power'));
        }
        
        $args = array();
        
        if (!empty($_POST['level'])) {
            $args['level'] = sanitize_text_field($_POST['level']);
        }
        if (!empty($_POST['date_from'])) {
            $args['date_from'] = sanitize_text_field($_POST['date_from']);
        }
        if (!empty($_POST['date_to'])) {
            $args['date_to'] = sanitize_text_field($_POST['date_to']);
        }
        
        $csv_content = $this->export_logs_csv($args);
        
        // Send file download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="ai-power-logs-' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv_content));
        
        echo $csv_content;
        exit;
    }
}

// Removed self-instantiation - handled by AI_Power::init_components()
