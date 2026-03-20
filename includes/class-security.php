<?php
/**
 * Security Class for AI Power
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Security
 * 
 * Handles all security-related functionality for the plugin
 */
class AI_Power_Security {
    
    /**
     * Nonce action for forms
     */
    const NONCE_ACTION = 'ai_power_nonce';
    
    /**
     * Nonce name for forms
     */
    const NONCE_NAME = 'ai_power_nonce_field';
    
    /**
     * Capability required for admin access
     */
    const ADMIN_CAPABILITY = 'manage_options';
    
    /**
     * Capability required for content generation
     */
    const GENERATE_CAPABILITY = 'edit_posts';
    
    /**
     * Initialize the security class
     */
    public function __construct() {
        add_action('init', array($this, 'init_security'));
    }
    
    /**
     * Initialize security measures
     */
    public function init_security() {
        // Add security headers
        add_action('send_headers', array($this, 'add_security_headers'));
        
        // Sanitize inputs
        add_filter('wp_kses_allowed_html', array($this, 'filter_allowed_html'), 10, 2);
    }
    
    /**
     * Verify nonce for forms
     * 
     * @param string $nonce_value The nonce value to verify
     * @return bool True if nonce is valid, false otherwise
     */
    public static function verify_nonce($nonce_value) {
        if (empty($nonce_value)) {
            return false;
        }
        
        return wp_verify_nonce($nonce_value, self::NONCE_ACTION);
    }
    
    /**
     * Create nonce field for forms
     * 
     * @return string HTML nonce field
     */
    public static function create_nonce_field() {
        return wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME, true, false);
    }
    
    /**
     * Get nonce value from request
     * 
     * @return string|false Nonce value or false if not found
     */
    public static function get_nonce_from_request() {
        return isset($_POST[self::NONCE_NAME]) ? $_POST[self::NONCE_NAME] : false;
    }
    
    /**
     * Check if user has admin capability
     * 
     * @return bool True if user has capability, false otherwise
     */
    public static function user_can_admin() {
        return current_user_can(self::ADMIN_CAPABILITY);
    }
    
    /**
     * Check if user can generate content
     * 
     * @return bool True if user has capability, false otherwise
     */
    public static function user_can_generate() {
        return current_user_can(self::GENERATE_CAPABILITY);
    }
    
    /**
     * Sanitize text input
     * 
     * @param string $input The input to sanitize
     * @return string Sanitized input
     */
    public static function sanitize_text($input) {
        if (is_array($input)) {
            return array_map(array(__CLASS__, 'sanitize_text'), $input);
        }
        
        return sanitize_text_field($input);
    }
    
    /**
     * Sanitize URL input
     * 
     * @param string $input The input to sanitize
     * @return string Sanitized URL
     */
    public static function sanitize_url($input) {
        return esc_url_raw($input);
    }
    
    /**
     * Sanitize email input
     * 
     * @param string $input The input to sanitize
     * @return string Sanitized email
     */
    public static function sanitize_email($input) {
        return sanitize_email($input);
    }
    
    /**
     * Sanitize integer input
     * 
     * @param mixed $input The input to sanitize
     * @return int Sanitized integer
     */
    public static function sanitize_int($input) {
        return intval($input);
    }
    
    /**
     * Sanitize float input
     * 
     * @param mixed $input The input to sanitize
     * @return float Sanitized float
     */
    public static function sanitize_float($input) {
        return floatval($input);
    }
    
    /**
     * Sanitize boolean input
     * 
     * @param mixed $input The input to sanitize
     * @return bool Sanitized boolean
     */
    public static function sanitize_bool($input) {
        if (is_string($input)) {
            $input = strtolower($input);
            return in_array($input, array('true', '1', 'yes', 'on'));
        }
        
        return (bool) $input;
    }
    
    /**
     * Sanitize HTML content with allowed tags
     * 
     * @param string $input The input to sanitize
     * @return string Sanitized HTML
     */
    public static function sanitize_html($input) {
        $allowed_html = array(
            'p' => array(),
            'br' => array(),
            'strong' => array(),
            'em' => array(),
            'ul' => array(),
            'ol' => array(),
            'li' => array(),
            'h1' => array(),
            'h2' => array(),
            'h3' => array(),
            'h4' => array(),
            'h5' => array(),
            'h6' => array(),
            'a' => array(
                'href' => array(),
                'title' => array(),
                'target' => array(),
            ),
            'img' => array(
                'src' => array(),
                'alt' => array(),
                'title' => array(),
                'width' => array(),
                'height' => array(),
            ),
        );
        
        return wp_kses($input, $allowed_html);
    }
    
    /**
     * Validate and sanitize file upload
     * 
     * @param array $file The uploaded file array
     * @param array $allowed_types Allowed file types
     * @param int $max_size Maximum file size in bytes
     * @return array|WP_Error Sanitized file array or error
     */
    public static function validate_file_upload($file, $allowed_types = array(), $max_size = 0) {
        if (empty($file) || !is_array($file)) {
            return new WP_Error('invalid_file', __('Invalid file upload', 'ai-power'));
        }
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return new WP_Error('upload_error', __('File upload error', 'ai-power'));
        }
        
        // Check file size
        if ($max_size > 0 && $file['size'] > $max_size) {
            return new WP_Error('file_too_large', __('File is too large', 'ai-power'));
        }
        
        // Check file type
        if (!empty($allowed_types)) {
            $file_type = wp_check_filetype($file['name']);
            if (!in_array($file_type['type'], $allowed_types)) {
                return new WP_Error('invalid_file_type', __('Invalid file type', 'ai-power'));
            }
        }
        
        // Sanitize filename
        $file['name'] = sanitize_file_name($file['name']);
        
        return $file;
    }
    
    /**
     * Add security headers
     */
    public function add_security_headers() {
        if (!is_admin()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('X-XSS-Protection: 1; mode=block');
        }
    }
    
    /**
     * Filter allowed HTML tags
     * 
     * @param array $allowed_html Allowed HTML tags
     * @param string $context Context for filtering
     * @return array Modified allowed HTML tags
     */
    public function filter_allowed_html($allowed_html, $context) {
        if ($context === 'ai_power') {
            $allowed_html['script'] = array(
                'src' => array(),
                'type' => array(),
                'async' => array(),
                'defer' => array(),
            );
        }
        
        return $allowed_html;
    }
    
    /**
     * Log security events
     * 
     * @param string $event Event description
     * @param array $data Additional data
     */
    public static function log_security_event($event, $data = array()) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf(
                '[AI Power Security] %s - %s',
                $event,
                json_encode($data)
            ));
        }
    }
    
    /**
     * Check if request is AJAX
     * 
     * @return bool True if AJAX request, false otherwise
     */
    public static function is_ajax_request() {
        return wp_doing_ajax() || 
               (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    }
    
    /**
     * Check if request is REST API
     * 
     * @return bool True if REST API request, false otherwise
     */
    public static function is_rest_request() {
        return defined('REST_REQUEST') && REST_REQUEST;
    }
    
    /**
     * Rate limiting check
     * 
     * @param string $action Action identifier
     * @param int $max_attempts Maximum attempts allowed
     * @param int $time_window Time window in seconds
     * @return bool True if allowed, false if rate limited
     */
    public static function check_rate_limit($action, $max_attempts = 10, $time_window = 3600) {
        // Rate limiting removido
        return true;
    }
}

// Removed self-instantiation - handled by AI_Power::init_components()
