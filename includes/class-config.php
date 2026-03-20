<?php
/**
 * Configuration Class for AI Power
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Config
 * 
 * Handles all configuration and settings for the plugin
 */
class AI_Power_Config {
    
    /**
     * Plugin options name
     */
    const OPTION_NAME = 'ai_power_options';
    
    /**
     * Default configuration
     */
    private static $defaults = array(
        // General settings
        'enabled' => true,
        'debug_mode' => false,
        'log_level' => 'info',
        
        // OpenAI settings
        'openai_api_key' => '',
        'openai_model' => 'gpt-3.5-turbo',
        'openai_max_tokens' => 1000,
        'openai_temperature' => 0.7,
        
        // Content generation settings
        'auto_generate' => false,
        'generation_interval' => 3600, // 1 hour
        'max_posts_per_day' => 10,
        'post_status' => 'draft',
        'post_type' => 'post',
        
        // Image generation settings
        'generate_images' => true,
        'image_size' => '1024x1024',
        'image_quality' => 'standard',
        'image_style' => 'natural',
        
        // Source settings
        'sources_enabled' => array('rss', 'youtube', 'reddit'),
        'source_update_interval' => 1800, // 30 minutes
        'max_sources_per_post' => 3,
        
        // Cron settings
        'cron_enabled' => true,
        'cron_interval' => 'hourly',
        'cron_time' => '09:00',
        
        // Performance settings
        'batch_size' => 1,
                
        // Notification settings
        'email_notifications' => false,
        'admin_email' => '',
        'notification_events' => array('generation_start', 'generation_complete', 'error'),
        
        // Security settings
        'rate_limit_enabled' => true,
        'max_requests_per_hour' => 100,
        'allowed_ips' => array(),
        'blocked_ips' => array(),
        
        // Advanced settings
        'custom_prompts' => array(),
        'post_templates' => array(),
        'meta_fields' => array(),
        'taxonomies' => array(),
    );
    
    /**
     * Current configuration
     */
    private static $config = null;
    
    /**
     * Initialize configuration
     */
    public static function init() {
        add_action('admin_init', array(__CLASS__, 'register_settings'));
        add_action('wp_ajax_ai_power_save_settings', array(__CLASS__, 'ajax_save_settings'));
        add_action('wp_ajax_ai_power_reset_settings', array(__CLASS__, 'ajax_reset_settings'));
        add_action('wp_ajax_ai_power_export_settings', array(__CLASS__, 'ajax_export_settings'));
        add_action('wp_ajax_ai_power_import_settings', array(__CLASS__, 'ajax_import_settings'));
    }
    
    /**
     * Constructor
     */
    public function __construct() {
        // Initialize configuration
        self::init();
    }
    
    /**
     * Get configuration value
     * 
     * @param string $key Configuration key
     * @param mixed $default Default value if key not found
     * @return mixed Configuration value
     */
    public static function get($key, $default = null) {
        if (self::$config === null) {
            self::load_config();
        }
        
        if (isset(self::$config[$key])) {
            return self::$config[$key];
        }
        
        if ($default !== null) {
            return $default;
        }
        
        return self::$defaults[$key] ?? null;
    }
    
    /**
     * Set configuration value
     * 
     * @param string $key Configuration key
     * @param mixed $value Configuration value
     * @return bool True if set successfully, false otherwise
     */
    public static function set($key, $value) {
        if (self::$config === null) {
            self::load_config();
        }
        
        self::$config[$key] = $value;
        return self::save_config();
    }
    
    /**
     * Get all configuration
     * 
     * @return array All configuration
     */
    public static function get_all() {
        if (self::$config === null) {
            self::load_config();
        }
        
        return self::$config;
    }
    
    /**
     * Set multiple configuration values
     * 
     * @param array $config Configuration array
     * @return bool True if set successfully, false otherwise
     */
    public static function set_multiple($config) {
        if (self::$config === null) {
            self::load_config();
        }
        
        self::$config = array_merge(self::$config, $config);
        return self::save_config();
    }
    
    /**
     * Reset configuration to defaults
     * 
     * @return bool True if reset successfully, false otherwise
     */
    public static function reset() {
        self::$config = self::$defaults;
        return self::save_config();
    }
    
    /**
     * Load configuration from database
     */
    private static function load_config() {
        $saved_config = get_option(self::OPTION_NAME, array());
        self::$config = wp_parse_args($saved_config, self::$defaults);
    }
    
    /**
     * Save configuration to database
     * 
     * @return bool True if saved successfully, false otherwise
     */
    private static function save_config() {
        return update_option(self::OPTION_NAME, self::$config);
    }
    
    /**
     * Register WordPress settings
     */
    public static function register_settings() {
        register_setting(
            'ai_power_settings',
            self::OPTION_NAME,
            array(
                'type' => 'array',
                'sanitize_callback' => array(__CLASS__, 'sanitize_settings'),
                'default' => self::$defaults,
            )
        );
        
        // General settings section
        add_settings_section(
            'ai_power_general',
            __('General Settings', 'ai-power'),
            array(__CLASS__, 'render_general_section'),
            'ai_power_settings'
        );
        
        // OpenAI settings section
        add_settings_section(
            'ai_power_openai',
            __('OpenAI Settings', 'ai-power'),
            array(__CLASS__, 'render_openai_section'),
            'ai_power_settings'
        );
        
        // Content generation settings section
        add_settings_section(
            'ai_power_content',
            __('Content Generation Settings', 'ai-power'),
            array(__CLASS__, 'render_content_section'),
            'ai_power_settings'
        );
        
        // Source settings section
        add_settings_section(
            'ai_power_sources',
            __('Source Settings', 'ai-power'),
            array(__CLASS__, 'render_sources_section'),
            'ai_power_settings'
        );
        
        // Cron settings section
        add_settings_section(
            'ai_power_cron',
            __('Cron Settings', 'ai-power'),
            array(__CLASS__, 'render_cron_section'),
            'ai_power_settings'
        );
        
        // Performance settings section
        add_settings_section(
            'ai_power_performance',
            __('Performance Settings', 'ai-power'),
            array(__CLASS__, 'render_performance_section'),
            'ai_power_settings'
        );
        
        // Security settings section
        add_settings_section(
            'ai_power_security',
            __('Security Settings', 'ai-power'),
            array(__CLASS__, 'render_security_section'),
            'ai_power_settings'
        );
        
        // Register fields for each section
        self::register_settings_fields();
    }
    
    /**
     * Register settings fields
     */
    private static function register_settings_fields() {
        // General fields
        add_settings_field(
            'enabled',
            __('Enable Plugin', 'ai-power'),
            array(__CLASS__, 'render_checkbox_field'),
            'ai_power_settings',
            'ai_power_general',
            array(
                'key' => 'enabled',
                'description' => __('Enable or disable the plugin', 'ai-power'),
            )
        );
        
        add_settings_field(
            'debug_mode',
            __('Debug Mode', 'ai-power'),
            array(__CLASS__, 'render_checkbox_field'),
            'ai_power_settings',
            'ai_power_general',
            array(
                'key' => 'debug_mode',
                'description' => __('Enable debug mode for development', 'ai-power'),
            )
        );
        
        add_settings_field(
            'log_level',
            __('Log Level', 'ai-power'),
            array(__CLASS__, 'render_select_field'),
            'ai_power_settings',
            'ai_power_general',
            array(
                'key' => 'log_level',
                'options' => array(
                    'debug' => __('Debug', 'ai-power'),
                    'info' => __('Info', 'ai-power'),
                    'warning' => __('Warning', 'ai-power'),
                    'error' => __('Error', 'ai-power'),
                    'critical' => __('Critical', 'ai-power'),
                ),
                'description' => __('Minimum log level to record', 'ai-power'),
            )
        );
        
        // OpenAI fields
        add_settings_field(
            'openai_api_key',
            __('OpenAI API Key', 'ai-power'),
            array(__CLASS__, 'render_password_field'),
            'ai_power_settings',
            'ai_power_openai',
            array(
                'key' => 'openai_api_key',
                'description' => __('Your OpenAI API key', 'ai-power'),
            )
        );
        
        add_settings_field(
            'openai_model',
            __('OpenAI Model', 'ai-power'),
            array(__CLASS__, 'render_select_field'),
            'ai_power_settings',
            'ai_power_openai',
            array(
                'key' => 'openai_model',
                'options' => array(
                    'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
                    'gpt-4' => 'GPT-4',
                    'gpt-4-turbo' => 'GPT-4 Turbo',
                ),
                'description' => __('OpenAI model to use for content generation', 'ai-power'),
            )
        );
        
        // Content generation fields
        add_settings_field(
            'auto_generate',
            __('Auto Generation', 'ai-power'),
            array(__CLASS__, 'render_checkbox_field'),
            'ai_power_settings',
            'ai_power_content',
            array(
                'key' => 'auto_generate',
                'description' => __('Automatically generate posts', 'ai-power'),
            )
        );
        
        add_settings_field(
            'generation_interval',
            __('Generation Interval (seconds)', 'ai-power'),
            array(__CLASS__, 'render_number_field'),
            'ai_power_settings',
            'ai_power_content',
            array(
                'key' => 'generation_interval',
                'min' => 300,
                'max' => 86400,
                'description' => __('Interval between automatic generations (5 minutes to 24 hours)', 'ai-power'),
            )
        );
        
        // Source fields
        add_settings_field(
            'sources_enabled',
            __('Enabled Sources', 'ai-power'),
            array(__CLASS__, 'render_checkbox_group_field'),
            'ai_power_settings',
            'ai_power_sources',
            array(
                'key' => 'sources_enabled',
                'options' => array(
                    'rss' => __('RSS Feeds', 'ai-power'),
                    'youtube' => __('YouTube', 'ai-power'),
                    'reddit' => __('Reddit', 'ai-power'),
                    'twitter' => __('Twitter', 'ai-power'),
                    'news' => __('News APIs', 'ai-power'),
                ),
                'description' => __('Select which content sources to use', 'ai-power'),
            )
        );
        
        // Cron fields
        add_settings_field(
            'cron_enabled',
            __('Enable Cron Jobs', 'ai-power'),
            array(__CLASS__, 'render_checkbox_field'),
            'ai_power_settings',
            'ai_power_cron',
            array(
                'key' => 'cron_enabled',
                'description' => __('Enable WordPress cron jobs for automation', 'ai-power'),
            )
        );
        
        add_settings_field(
            'cron_interval',
            __('Cron Interval', 'ai-power'),
            array(__CLASS__, 'render_select_field'),
            'ai_power_settings',
            'ai_power_cron',
            array(
                'key' => 'cron_interval',
                'options' => array(
                    'hourly' => __('Hourly', 'ai-power'),
                    'twicedaily' => __('Twice Daily', 'ai-power'),
                    'daily' => __('Daily', 'ai-power'),
                ),
                'description' => __('How often to run cron jobs', 'ai-power'),
            )
        );
        
        // Performance fields
                
        // Security fields
        add_settings_field(
            'rate_limit_enabled',
            __('Enable Rate Limiting', 'ai-power'),
            array(__CLASS__, 'render_checkbox_field'),
            'ai_power_settings',
            'ai_power_security',
            array(
                'key' => 'rate_limit_enabled',
                'description' => __('Limit API requests per hour', 'ai-power'),
            )
        );
        
        add_settings_field(
            'max_requests_per_hour',
            __('Max Requests per Hour', 'ai-power'),
            array(__CLASS__, 'render_number_field'),
            'ai_power_settings',
            'ai_power_security',
            array(
                'key' => 'max_requests_per_hour',
                'min' => 10,
                'max' => 1000,
                'description' => __('Maximum API requests allowed per hour', 'ai-power'),
            )
        );
    }
    
    /**
     * Sanitize settings before saving
     * 
     * @param array $input Raw input
     * @return array Sanitized input
     */
    public static function sanitize_settings($input) {
        $sanitized = array();
        
        foreach ($input as $key => $value) {
            switch ($key) {
                case 'enabled':
                case 'debug_mode':
                case 'auto_generate':
                case 'generate_images':
                case 'cron_enabled':
                case 'email_notifications':
                case 'rate_limit_enabled':
                    $sanitized[$key] = (bool) $value;
                    break;
                    
                case 'openai_api_key':
                    $sanitized[$key] = sanitize_text_field($value);
                    break;
                    
                case 'openai_model':
                    $allowed_models = array('gpt-3.5-turbo', 'gpt-4', 'gpt-4-turbo');
                    $sanitized[$key] = in_array($value, $allowed_models) ? $value : 'gpt-3.5-turbo';
                    break;
                    
                case 'openai_max_tokens':
                case 'openai_temperature':
                case 'generation_interval':
                case 'max_posts_per_day':
                case 'source_update_interval':
                case 'max_sources_per_post':
                case 'batch_size':
                case 'max_requests_per_hour':
                    $sanitized[$key] = intval($value);
                    break;
                    
                case 'log_level':
                    $allowed_levels = array('debug', 'info', 'warning', 'error', 'critical');
                    $sanitized[$key] = in_array($value, $allowed_levels) ? $value : 'info';
                    break;
                    
                case 'post_status':
                    $allowed_statuses = array('draft', 'pending', 'publish', 'private');
                    $sanitized[$key] = in_array($value, $allowed_statuses) ? $value : 'draft';
                    break;
                    
                case 'post_type':
                    $sanitized[$key] = sanitize_key($value);
                    break;
                    
                case 'image_size':
                    $allowed_sizes = array('256x256', '512x512', '1024x1024', '1792x1024', '1024x1792');
                    $sanitized[$key] = in_array($value, $allowed_sizes) ? $value : '1024x1024';
                    break;
                    
                case 'image_quality':
                    $allowed_qualities = array('standard', 'hd');
                    $sanitized[$key] = in_array($value, $allowed_qualities) ? $value : 'standard';
                    break;
                    
                case 'image_style':
                    $allowed_styles = array('natural', 'vivid');
                    $sanitized[$key] = in_array($value, $allowed_styles) ? $value : 'natural';
                    break;
                    
                case 'cron_interval':
                    $allowed_intervals = array('hourly', 'twicedaily', 'daily');
                    $sanitized[$key] = in_array($value, $allowed_intervals) ? $value : 'hourly';
                    break;
                    
                case 'cron_time':
                    $sanitized[$key] = sanitize_text_field($value);
                    break;
                    
                case 'sources_enabled':
                case 'notification_events':
                case 'allowed_ips':
                case 'blocked_ips':
                case 'custom_prompts':
                case 'post_templates':
                case 'meta_fields':
                case 'taxonomies':
                    if (is_array($value)) {
                        $sanitized[$key] = array_map('sanitize_text_field', $value);
                    } else {
                        $sanitized[$key] = array();
                    }
                    break;
                    
                case 'admin_email':
                    $sanitized[$key] = sanitize_email($value);
                    break;
                    
                default:
                    $sanitized[$key] = sanitize_text_field($value);
                    break;
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Render checkbox field
     * 
     * @param array $args Field arguments
     */
    public static function render_checkbox_field($args) {
        $key = $args['key'];
        $value = self::get($key);
        $description = $args['description'] ?? '';
        
        printf(
            '<input type="checkbox" id="%1$s" name="%2$s[%1$s]" value="1" %3$s />',
            esc_attr($key),
            esc_attr(self::OPTION_NAME),
            checked(1, $value, false)
        );
        
        if ($description) {
            printf('<p class="description">%s</p>', esc_html($description));
        }
    }
    
    /**
     * Render select field
     * 
     * @param array $args Field arguments
     */
    public static function render_select_field($args) {
        $key = $args['key'];
        $value = self::get($key);
        $options = $args['options'] ?? array();
        $description = $args['description'] ?? '';
        
        printf('<select id="%1$s" name="%2$s[%1$s]">', esc_attr($key), esc_attr(self::OPTION_NAME));
        
        foreach ($options as $option_value => $option_label) {
            printf(
                '<option value="%1$s" %2$s>%3$s</option>',
                esc_attr($option_value),
                selected($option_value, $value, false),
                esc_html($option_label)
            );
        }
        
        echo '</select>';
        
        if ($description) {
            printf('<p class="description">%s</p>', esc_html($description));
        }
    }
    
    /**
     * Render number field
     * 
     * @param array $args Field arguments
     */
    public static function render_number_field($args) {
        $key = $args['key'];
        $value = self::get($key);
        $min = $args['min'] ?? '';
        $max = $args['max'] ?? '';
        $description = $args['description'] ?? '';
        
        printf(
            '<input type="number" id="%1$s" name="%2$s[%1$s]" value="%3$s" %4$s %5$s />',
            esc_attr($key),
            esc_attr(self::OPTION_NAME),
            esc_attr($value),
            $min ? 'min="' . esc_attr($min) . '"' : '',
            $max ? 'max="' . esc_attr($max) . '"' : ''
        );
        
        if ($description) {
            printf('<p class="description">%s</p>', esc_html($description));
        }
    }
    
    /**
     * Render password field
     * 
     * @param array $args Field arguments
     */
    public static function render_password_field($args) {
        $key = $args['key'];
        $value = self::get($key);
        $description = $args['description'] ?? '';
        
        printf(
            '<input type="password" id="%1$s" name="%2$s[%1$s]" value="%3$s" class="regular-text" />',
            esc_attr($key),
            esc_attr(self::OPTION_NAME),
            esc_attr($value)
        );
        
        if ($description) {
            printf('<p class="description">%s</p>', esc_html($description));
        }
    }
    
    /**
     * Render checkbox group field
     * 
     * @param array $args Field arguments
     */
    public static function render_checkbox_group_field($args) {
        $key = $args['key'];
        $value = self::get($key);
        $options = $args['options'] ?? array();
        $description = $args['description'] ?? '';
        
        if (!is_array($value)) {
            $value = array();
        }
        
        foreach ($options as $option_value => $option_label) {
            printf(
                '<label><input type="checkbox" name="%1$s[%2$s][]" value="%3$s" %4$s /> %5$s</label><br>',
                esc_attr(self::OPTION_NAME),
                esc_attr($key),
                esc_attr($option_value),
                checked(in_array($option_value, $value), true, false),
                esc_html($option_label)
            );
        }
        
        if ($description) {
            printf('<p class="description">%s</p>', esc_html($description));
        }
    }
    
    /**
     * Render section descriptions
     */
    public static function render_general_section() {
        echo '<p>' . esc_html__('Configure general plugin settings and behavior.', 'ai-power') . '</p>';
    }
    
    public static function render_openai_section() {
        echo '<p>' . esc_html__('Configure OpenAI API settings for content generation.', 'ai-power') . '</p>';
    }
    
    public static function render_content_section() {
        echo '<p>' . esc_html__('Configure content generation settings and automation.', 'ai-power') . '</p>';
    }
    
    public static function render_sources_section() {
        echo '<p>' . esc_html__('Configure content sources and update intervals.', 'ai-power') . '</p>';
    }
    
    public static function render_cron_section() {
        echo '<p>' . esc_html__('Configure WordPress cron job settings for automation.', 'ai-power') . '</p>';
    }
    
    public static function render_performance_section() {
        echo '<p>' . esc_html__('Configure performance and caching settings.', 'ai-power') . '</p>';
    }
    
    public static function render_security_section() {
        echo '<p>' . esc_html__('Configure security and rate limiting settings.', 'ai-power') . '</p>';
    }
    
    /**
     * AJAX handler for saving settings
     * 
     * Handles secure saving of plugin settings via AJAX
     * 
     * @since 1.0.0
     */
    public static function ajax_save_settings() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $settings = $_POST['settings'] ?? array();
        $sanitized_settings = self::sanitize_settings($settings);
        
        $result = self::set_multiple($sanitized_settings);
        
        if ($result) {
            wp_send_json_success(__('Settings saved successfully', 'ai-power'));
        } else {
            wp_send_json_error(__('Failed to save settings', 'ai-power'));
        }
    }
    
    /**
     * AJAX handler for resetting settings
     * 
     * Resets all plugin settings to their default values
     * 
     * @since 1.0.0
     */
    public static function ajax_reset_settings() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $result = self::reset();
        
        if ($result) {
            wp_send_json_success(__('Settings reset to defaults', 'ai-power'));
        } else {
            wp_send_json_error(__('Failed to reset settings', 'ai-power'));
        }
    }
    
    /**
     * AJAX handler for exporting settings
     * 
     * Exports plugin settings as a JSON file for backup/migration
     * 
     * @since 1.0.0
     */
    public static function ajax_export_settings() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $settings = self::get_all();
        $export_data = array(
            'version' => '1.0.1',
            'export_date' => current_time('mysql'),
            'settings' => $settings,
        );
        
        $json_content = json_encode($export_data, JSON_PRETTY_PRINT);
        
        // Send file download
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="ai-power-settings-' . date('Y-m-d') . '.json"');
        header('Content-Length: ' . strlen($json_content));
        
        echo $json_content;
        exit;
    }
    
    /**
     * AJAX handler for importing settings
     * 
     * Imports plugin settings from a JSON file with validation
     * 
     * @since 1.0.0
     */
    public static function ajax_import_settings() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $import_data = $_POST['import_data'] ?? '';
        
        if (empty($import_data)) {
            wp_send_json_error(__('No import data provided', 'ai-power'));
        }
        
        $decoded_data = json_decode($import_data, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error(__('Invalid JSON data', 'ai-power'));
        }
        
        if (!isset($decoded_data['settings']) || !is_array($decoded_data['settings'])) {
            wp_send_json_error(__('Invalid settings data', 'ai-power'));
        }
        
        $sanitized_settings = self::sanitize_settings($decoded_data['settings']);
        $result = self::set_multiple($sanitized_settings);
        
        if ($result) {
            wp_send_json_success(__('Settings imported successfully', 'ai-power'));
        } else {
            wp_send_json_error(__('Failed to import settings', 'ai-power'));
        }
    }
}

// Initialize configuration class
AI_Power_Config::init();
