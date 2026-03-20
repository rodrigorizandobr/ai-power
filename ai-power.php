<?php
/**
 * Plugin Name: AI Power
 * Description: Automatically generates posts using AI, including text and images. Completely lightweight, with custom wizards and cron jobs.
 * Version: 1.0.1
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Author: Rodrigo Matheus
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-power
 * Domain Path: /languages
 * Network: false
 * 
 * @package AI_Power
 * @version 1.0.1
 * @author Rodrigo Matheus
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    // Define ABSPATH for static analysis if not defined
    if (!defined('ABSPATH')) {
        define('ABSPATH', dirname(__FILE__) . '/');
    }
    // Only exit in a WordPress environment
    if (function_exists('wp_die')) {
        wp_die('Access denied.');
    } else {
        exit('Access denied.');
    }
}

// Define plugin constants
define('AI_POWER_VERSION', '1.0.1');
define('AI_POWER_FILE', __FILE__);

// Check if WordPress functions exist before using them
if (function_exists('plugin_dir_path')) {
    define('AI_POWER_PATH', plugin_dir_path(__FILE__));
} else {
    define('AI_POWER_PATH', dirname(__FILE__) . '/');
}

if (function_exists('plugin_dir_url')) {
    define('AI_POWER_URL', plugin_dir_url(__FILE__));
} else {
    define('AI_POWER_URL', '');
}

if (function_exists('plugin_basename')) {
    define('AI_POWER_BASENAME', plugin_basename(__FILE__));
} else {
    define('AI_POWER_BASENAME', basename(dirname(__FILE__)) . '/' . basename(__FILE__));
}

/**
 * Main Plugin Class
 * 
 * @package AI_Power
 * @since 1.0.1
 */
class AI_Power {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Plugin components
     */
    private $components = array();
    
    /**
     * Get plugin instance
     * 
     * @return AI_Power Plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_components();
        $this->init_hooks();
        
        // Initialize plugin immediately to avoid timing issues
        $this->init();
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        // Activation and deactivation hooks - check if functions exist first
        if (function_exists('register_activation_hook')) {
            register_activation_hook(__FILE__, array($this, 'activate'));
        }
        
        if (function_exists('register_deactivation_hook')) {
            register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        }
        
        // Uninstall hook must be static method or function
        if (function_exists('register_uninstall_hook')) {
            register_uninstall_hook(__FILE__, array('AI_Power', 'uninstall_static'));
        }
        
        // Plugin initialization - moved to constructor to avoid double initialization
        // add_action('plugins_loaded', array($this, 'init'));
        if (function_exists('add_action')) {
             add_action('init', array($this, 'load_textdomain'));
             
             // Admin hooks - Menu is handled by plugin_includes.php
             if (function_exists('is_admin') && is_admin()) {
                 // CPTs are now registered by individual files in includes/
                 // add_action('admin_menu', array($this, 'add_admin_menu')); // Removed - menu handled by plugin_includes.php
                 add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
                 add_action('admin_notices', array($this, 'admin_notices'));
             }
        }
        
        // Only register hooks if WordPress functions exist
        if (function_exists('add_action')) {
            // Suppress warnings from other plugins
            add_action('init', array($this, 'setup_error_suppression'), 1);
            
            // AJAX hooks
            add_action('wp_ajax_ai_power_action', array($this, 'handle_ajax_action'));
            add_action('wp_ajax_nopriv_ai_power_action', array($this, 'handle_ajax_action'));
            
            // Cron hooks
            add_action('ai_power_cron', array($this, 'run_cron_job'));
            add_action('ai_power_generation_cron', array($this, 'run_generation_cron'));
            
            // REST API
            add_action('rest_api_init', array($this, 'register_rest_routes'));
        }
        
        // Shortcode
        if (function_exists('add_shortcode')) {
            add_shortcode('ai_power', array($this, 'render_shortcode'));
        }
        
        // Widget
        // if (function_exists('add_action')) {
        //     add_action('widgets_init', array($this, 'register_widgets')); // Removed as per edit hint
        // }
        
        // Plugin action links and row meta
        if (function_exists('add_filter')) {
            // Plugin action links
            add_filter('plugin_action_links_' . AI_POWER_BASENAME, array($this, 'add_plugin_action_links'));
            
            // Plugin row meta
            add_filter('plugin_row_meta', array($this, 'add_plugin_row_meta'), 10, 2);
        }
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        // Define file_exists if not available (for static analysis)
        if (!function_exists('file_exists')) {
            function file_exists($filename) {
                return true; // For static analysis only
            }
        }
        
        // Load Composer autoloader if available
        $composer_autoload = AI_POWER_PATH . 'vendor/autoload.php';
        if (file_exists($composer_autoload)) {
            require_once $composer_autoload;
        }
        
        // Load configuration first (defines constants)
        $config_file = AI_POWER_PATH . 'includes/config.php';
        if (file_exists($config_file)) {
            require_once $config_file;
        }
        
        // Load core plugin classes
        $core_classes = array(
            'class-autoloader.php',
            'class-security.php',
            'class-logger.php',
            'class-config.php',
            'class-cache.php',
            'class-design-system.php',
            'class-notification.php',
            'class-cron.php',
            'class-activator.php',
        );
        
        foreach ($core_classes as $class_file) {
            $file_path = AI_POWER_PATH . 'includes/' . $class_file;
            if (file_exists($file_path)) {
                require_once $file_path;
            }
        }
        
        // Load legacy includes for backward compatibility
        $legacy_files = array(
            'plugin_includes.php', // Menu funcional
            'settings-page.php',
        );
        
        foreach ($legacy_files as $file) {
            $file_path = AI_POWER_PATH . 'includes/' . $file;
            if (file_exists($file_path)) {
                require_once $file_path;
            }
        }
        
        // Load AI prompts
        $ai_prompts_dir = AI_POWER_PATH . 'includes/ai-prompts/';
        if (is_dir($ai_prompts_dir)) {
            $this->load_directory_files($ai_prompts_dir);
        }
        
        // Load sources
        $sources_dir = AI_POWER_PATH . 'includes/sources/';
        if (is_dir($sources_dir)) {
            $this->load_directory_files($sources_dir);
        }
    }
    
    /**
     * Load all PHP files from a directory
     * 
     * @param string $directory Directory path
     */
    private function load_directory_files($directory) {
        static $loaded_files = array();
        
        $files = glob($directory . '*.php');
        foreach ($files as $file) {
            if (is_file($file) && !in_array($file, $loaded_files)) {
                require_once $file;
                $loaded_files[] = $file;
            }
        }
        
        // Load subdirectories
        $subdirs = glob($directory . '*/', GLOB_ONLYDIR);
        foreach ($subdirs as $subdir) {
            $this->load_directory_files($subdir);
        }
    }
    
    /**
     * Initialize plugin components
     */
    private function init_components() {
        try {
            // Initialize core components
            if (class_exists('AI_Power_Security')) {
                $this->components['security'] = new AI_Power_Security();
            }
            
            if (class_exists('AI_Power_Logger')) {
                $this->components['logger'] = new AI_Power_Logger();
            }
            
            if (class_exists('AI_Power_Config')) {
                $this->components['config'] = new AI_Power_Config();
            }
            
            if (class_exists('AI_Power_Design_System')) {
                AI_Power_Design_System::init();
            }
            
            // Initialize other components if they exist
            $component_classes = array(
                'admin' => 'AI_Power_Admin',
                'ajax' => 'AI_Power_AJAX',
                'cron' => 'AI_Power_Cron',
                'notification' => 'AI_Power_Notification',
                'openai' => 'AI_Power_OpenAI',
                'power' => 'AI_Power_Post_Generator',
                'source_manager' => 'AI_Power_Source_Manager',
                'variables_processor' => 'AI_Power_Variables_Processor',
                'agent_pipeline' => 'AI_Power_Agent_Pipeline',
                'assistant_manager' => 'AI_Power_Assistant_Manager',
            );
            
            foreach ($component_classes as $key => $class_name) {
                if (class_exists($class_name)) {
                    try {
                        $this->components[$key] = new $class_name();
                    } catch (Exception $e) {
                        // Log error but continue
                        if (isset($this->components['logger'])) {
                            $this->components['logger']->error('Failed to initialize component', array(
                                'component' => $key,
                                'class' => $class_name,
                                'error' => $e->getMessage(),
                            ));
                        }
                    }
                }
            }
            
            // Log component initialization
            if (isset($this->components['logger'])) {
                $this->components['logger']->info('Plugin components initialized', array(
                    'components' => array_keys($this->components),
                    'version' => AI_POWER_VERSION,
                ));
            }
            
        } catch (Exception $e) {
            // Log error but don't crash the plugin
            error_log('AI Power: Failed to initialize components: ' . $e->getMessage());
        }
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Check if plugin is enabled
        if (!AI_Power_Config::get('enabled', true)) {
            return;
        }
        
        // Initialize cron jobs
        $this->init_cron_jobs();
        
        // Initialize REST API
        $this->init_rest_api();
        
        // Initialize admin interface
        if (is_admin()) {
            $this->init_admin();
        }
        
        // Log plugin initialization
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Plugin initialized successfully', array(
                'version' => AI_POWER_VERSION,
                'wordpress_version' => get_bloginfo('version'),
                'php_version' => PHP_VERSION,
            ));
        }
    }
    
    /**
     * Initialize cron jobs
     */
    private function init_cron_jobs() {
        if (!AI_Power_Config::get('cron_enabled', true)) {
            return;
        }
        
        // Schedule main cron job
        if (!wp_next_scheduled('ai_power_cron')) {
            wp_schedule_event(time(), AI_Power_Config::get('cron_interval', 'hourly'), 'ai_power_cron');
        }
        
        // Schedule generation cron job
        if (AI_Power_Config::get('auto_generate', false)) {
            $interval = AI_Power_Config::get('generation_interval', 3600);
            if (!wp_next_scheduled('ai_power_generation_cron')) {
                wp_schedule_event(time(), $interval, 'ai_power_generation_cron');
            }
        }
        
        // Schedule lock cleanup job (daily)
        if (!wp_next_scheduled('ci9aip_cron_cleanup_locks')) {
            wp_schedule_event(time(), 'daily', 'ci9aip_cron_cleanup_locks');
        }
    }
    
    /**
     * Initialize REST API
     */
    private function init_rest_api() {
        // Register REST API routes
        add_action('rest_api_init', function() {
            // Content generation endpoint
            register_rest_route('ai-power/v1', '/generate', array(
                'methods' => 'POST',
                'callback' => array($this, 'rest_generate_content'),
                'permission_callback' => array($this, 'rest_check_permission'),
                'args' => array(
                    'prompt' => array(
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => function_exists('sanitize_textarea_field') ? 'sanitize_textarea_field' : 'trim',
                    ),
                    'source' => array(
                        'required' => false,
                        'type' => 'string',
                        'sanitize_callback' => function_exists('sanitize_text_field') ? 'sanitize_text_field' : 'trim',
                    ),
                ),
            ));
            
            // Settings endpoint
            if (function_exists('register_rest_route')) {
                register_rest_route('ai-power/v1', '/settings', array(
                    'methods' => 'GET',
                    'callback' => array($this, 'rest_get_settings'),
                    'permission_callback' => array($this, 'rest_check_admin_permission'),
                ));
            }
            
            // Logs endpoint
            if (function_exists('register_rest_route')) {
                register_rest_route('ai-power/v1', '/logs', array(
                    'methods' => 'GET',
                    'callback' => array($this, 'rest_get_logs'),
                    'permission_callback' => array($this, 'rest_check_admin_permission'),
                    'args' => array(
                        'level' => array(
                            'required' => false,
                            'type' => 'string',
                            'enum' => array('debug', 'info', 'warning', 'error', 'critical'),
                        ),
                        'limit' => array(
                            'required' => false,
                            'type' => 'integer',
                            'default' => 100,
                            'minimum' => 1,
                            'maximum' => 1000,
                        ),
                    ),
                ));
            }
        });
    }
    
    /**
     * Initialize admin interface
     */
    private function init_admin() {
        // Hooks already registered in init_hooks(), no need to duplicate
        // Only add hooks not already registered
        if (function_exists('add_action')) {
            // Add dashboard widget
            add_action('wp_dashboard_setup', array($this, 'add_dashboard_widget'));
        }
    }
    
    /**
     * Load text domain for internationalization
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'ai-power',
            false,
            dirname(AI_POWER_BASENAME) . '/languages'
        );
    }
    
    /**
     * Add admin menu - REMOVED: Menu is now handled by plugin_includes.php
     * This method was causing issues and has been replaced by the functional menu
     * in the legacy includes file.
     */
    /*
    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            __('AI Power', 'ai-power'),
            __('AI Power', 'ai-power'),
            'manage_options',
            'ai-power',
            array($this, 'render_admin_page'),
            'dashicons-admin-generic',
            30
        );
        
        // Submenus
        add_submenu_page(
            'ai-power',
            __('Dashboard', 'ai-power'),
            __('Dashboard', 'ai-power'),
            'manage_options',
            'ai-power',
            array($this, 'render_admin_page')
        );
        
        add_submenu_page(
            'ai-power',
            __('Settings', 'ai-power'),
            __('Settings', 'ai-power'),
            'manage_options',
            'ci9aip-settings',
            array($this, 'render_settings_page')
        );
        
        add_submenu_page(
            'ai-power',
            __('Logs', 'ai-power'),
            __('Logs', 'ai-power'),
            'manage_options',
            'ai-power-logs',
            array($this, 'render_admin_page')
        );
        
        add_submenu_page(
            'ai-power',
            __('Sources', 'ai-power'),
            __('Sources', 'ai-power'),
            'manage_options',
            'ai-power-sources',
            array($this, 'render_sources_page')
        );
        
        add_submenu_page(
            'ai-power',
            __('Logs', 'ai-power'),
            __('Logs', 'ai-power'),
            'manage_options',
            'ai-power-logs',
            array($this, 'render_logs_page')
        );
        
        add_submenu_page(
            'ai-power',
            __('Sources', 'ai-power'),
            __('Sources', 'ai-power'),
            'manage_options',
            'ai-power-sources',
            array($this, 'render_sources_page')
        );
        
        add_submenu_page(
            'ai-power',
            __('Prompts', 'ai-power'),
            __('Prompts', 'ai-power'),
            'manage_options',
            'ai-power-prompts',
            array($this, 'render_prompts_page')
        );
    }
    */
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'ai-power') === false) {
            return;
        }
        
        wp_enqueue_script(
            'ai-power-admin',
            AI_POWER_URL . 'includes/ai-prompts/assets/ai-prompt-admin.js',
            array('jquery', 'wp-util'),
            AI_POWER_VERSION,
            true
        );
        
        wp_localize_script('ai-power-admin', 'aiPostGenerator', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ai_power_nonce'),
            'strings' => array(
                'confirmDelete' => __('Are you sure you want to delete this item?', 'ai-power'),
                'saving' => __('Saving...', 'ai-power'),
                'saved' => __('Saved successfully!', 'ai-power'),
                'error' => __('An error occurred. Please try again.', 'ai-power'),
            ),
        ));
        
        wp_enqueue_style(
            'ai-power-admin',
            AI_POWER_URL . 'assets/css/admin.css',
            array(),
            AI_POWER_VERSION
        );
    }
    
    /**
     * Render admin page
     */
    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'ai-power'));
        }
        
        echo '<div class="wrap">';
        echo '<h1>' . __('AI Power - Dashboard', 'ai-power') . '</h1>';
        
        $dashboard_file = AI_POWER_PATH . 'includes/admin/dashboard.php';
        if (file_exists($dashboard_file)) {
            include $dashboard_file;
        } else {
            echo '<div class="notice notice-info"><p>' . __('Dashboard interface is being loaded...', 'ai-power') . '</p></div>';
            echo '<p>' . __('Welcome to AI Power! The plugin is working correctly.', 'ai-power') . '</p>';
        }
        
        echo '</div>';
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'ai-power'));
        }
        
        $settings_file = AI_POWER_PATH . 'includes/settings-page.php';
        if (file_exists($settings_file)) {
            // Include the settings file to register settings and functions
            include $settings_file;
            
            // Call the settings function directly
            if (function_exists('ci9aip_settings_page')) {
                ci9aip_settings_page();
            } else {
                echo '<div class="wrap">';
                echo '<h1>' . __('AI Power - Settings', 'ai-power') . '</h1>';
                echo '<div class="notice notice-error"><p>' . __('Settings function not found. Please check the plugin installation.', 'ai-power') . '</p></div>';
                echo '</div>';
            }
        } else {
            echo '<div class="wrap">';
            echo '<h1>' . __('AI Power - Settings', 'ai-power') . '</h1>';
            echo '<div class="notice notice-error"><p>' . __('Settings file not found. Please check the plugin installation.', 'ai-power') . '</p></div>';
            echo '</div>';
        }
    }
    
    /**
     * Render logs page
     */
    public function render_logs_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'ai-power'));
        }
        
        echo '<div class="wrap">';
        echo '<h1>' . __('AI Power - Logs', 'ai-power') . '</h1>';
        
        $logs_file = AI_POWER_PATH . 'includes/admin/logs.php';
        if (file_exists($logs_file)) {
            include $logs_file;
        } else {
            echo '<div class="notice notice-info"><p>' . __('Logs interface is being loaded...', 'ai-power') . '</p></div>';
            echo '<p>' . __('Log management functionality is available.', 'ai-power') . '</p>';
        }
        
        echo '</div>';
    }
    
    /**
     * Render sources page
     */
    public function render_sources_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'ai-power'));
        }
        
        echo '<div class="wrap">';
        echo '<h1>' . __('AI Power - Sources', 'ai-power') . '</h1>';
        
        $sources_file = AI_POWER_PATH . 'includes/admin/sources.php';
        if (file_exists($sources_file)) {
            include $sources_file;
        } else {
            echo '<div class="notice notice-info"><p>' . __('Sources interface is being loaded...', 'ai-power') . '</p></div>';
            echo '<p>' . __('Content sources management is available.', 'ai-power') . '</p>';
        }
        
        echo '</div>';
    }
    
    /**
     * Render prompts page
     */
    public function render_prompts_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'ai-power'));
        }
        
        echo '<div class="wrap">';
        echo '<h1>' . __('AI Power - Prompts', 'ai-power') . '</h1>';
        
        $prompts_file = AI_POWER_PATH . 'includes/admin/prompts.php';
        if (file_exists($prompts_file)) {
            include $prompts_file;
        } else {
            echo '<div class="notice notice-info"><p>' . __('Prompts interface is being loaded...', 'ai-power') . '</p></div>';
            echo '<p>' . __('AI prompts management is available.', 'ai-power') . '</p>';
        }
        
        echo '</div>';
    }
    
    /**
     * Add admin notices
     */
    public function admin_notices() {
        // Migrate old API key if exists
        $this->migrate_old_api_key();
        
        // Check for required configuration - use the correct option key
        $api_key = get_option('ci9aip_openai_api_key');
        
        // Debug temporário
        if (current_user_can('manage_options') && defined('ci9aip_DEBUG_LOG') && ci9aip_DEBUG_LOG) {
            error_log('AIP Debug - API Key value: ' . (empty($api_key) ? 'EMPTY' : 'SET (' . strlen($api_key) . ' chars)'));
        }
        
        if (empty($api_key)) {
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p>' . sprintf(
                __('AI Power: Please configure your OpenAI API key in the <a href="%s">settings page</a>.', 'ai-power'),
                admin_url('admin.php?page=ci9aip-settings')
            ) . '</p>';
            echo '</div>';
        }
        
        // Check for errors
        if (isset($_GET['ai_power_error'])) {
            $error = sanitize_text_field($_GET['ai_power_error']);
            echo '<div class="notice notice-error is-dismissible">';
            echo '<p>' . esc_html($error) . '</p>';
            echo '</div>';
        }
        
        // Check for success messages
        if (isset($_GET['ai_power_success'])) {
            $message = sanitize_text_field($_GET['ai_power_success']);
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p>' . esc_html($message) . '</p>';
            echo '</div>';
        }
    }
    
    /**
     * Add dashboard widget
     */
    public function add_dashboard_widget() {
        wp_add_dashboard_widget(
            'ai_power_dashboard_widget',
            __('AI Power', 'ai-power'),
            array($this, 'render_dashboard_widget')
        );
    }
    
    /**
     * Render dashboard widget
     */
    public function render_dashboard_widget() {
        $widget_file = AI_POWER_PATH . 'includes/admin/dashboard-widget.php';
        if (file_exists($widget_file)) {
            include $widget_file;
        } else {
            echo '<div class="dashboard-widget-content">';
            echo '<h4>' . __('AI Power Status', 'ai-power') . '</h4>';
            echo '<p>' . __('Plugin is active and working correctly.', 'ai-power') . '</p>';
            if (isset($this->components['logger'])) {
                $logs = $this->components['logger']->get_logs(array('limit' => 5));
                if (!empty($logs)) {
                    echo '<h5>' . __('Recent Activity:', 'ai-power') . '</h5>';
                    echo '<ul>';
                    foreach ($logs as $log) {
                        echo '<li><strong>' . esc_html($log['level']) . ':</strong> ' . esc_html($log['message']) . '</li>';
                    }
                    echo '</ul>';
                }
            }
            echo '</div>';
        }
    }
    
    /**
     * Handle AJAX actions
     */
    public function handle_ajax_action() {
        // Verify nonce
        if (!AI_Power_Security::verify_nonce($_POST['nonce'])) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $action = sanitize_text_field($_POST['action_type']);
        
        switch ($action) {
            case 'generate_post':
                $this->handle_generate_post();
                break;
                
            case 'test_connection':
                $this->handle_test_connection();
                break;
                
            default:
                if (function_exists('wp_send_json_error')) {
                    wp_send_json_error(function_exists('__') ? __('Invalid action', 'ai-power') : 'Invalid action');
                } else {
                    echo json_encode(['success' => false, 'data' => 'Invalid action']);
                    exit;
                }
                break;
        }
    }
    
    /**
     * Handle generate post AJAX action
     */
    private function handle_generate_post() {
        if (!AI_Power_Security::user_can_generate()) {
            if (function_exists('wp_send_json_error')) {
                wp_send_json_error(function_exists('__') ? __('Insufficient permissions', 'ai-power') : 'Insufficient permissions');
            } else {
                echo json_encode(['success' => false, 'data' => 'Insufficient permissions']);
                exit;
            }
        }
        
        // Sanitize input with fallbacks for static analysis
        $prompt = isset($_POST['prompt']) ? (function_exists('sanitize_textarea_field') ? 
            sanitize_textarea_field($_POST['prompt']) : trim($_POST['prompt'])) : '';
        $source = isset($_POST['source']) ? (function_exists('sanitize_text_field') ? 
            sanitize_text_field($_POST['source']) : trim($_POST['source'])) : '';
        
        if (empty($prompt)) {
            if (function_exists('wp_send_json_error')) {
                wp_send_json_error(function_exists('__') ? __('Prompt is required', 'ai-power') : 'Prompt is required');
            } else {
                echo json_encode(['success' => false, 'data' => 'Prompt is required']);
                exit;
            }
        }
        
        // Check rate limiting
        if (AI_Power_Config::get('rate_limit_enabled', true)) {
            if (!AI_Power_Security::check_rate_limit('generate_post', 10, 3600)) {
                wp_send_json_error(__('Rate limit exceeded. Please try again later.', 'ai-power'));
            }
        }
        
        // Generate post
        try {
            $result = $this->generate_post($prompt, $source);
            if (function_exists('wp_send_json_success')) {
                wp_send_json_success($result);
            } else {
                echo json_encode(['success' => true, 'data' => $result]);
                exit;
            }
        } catch (Exception $e) {
            if (function_exists('wp_send_json_error')) {
                wp_send_json_error($e->getMessage());
            } else {
                echo json_encode(['success' => false, 'data' => $e->getMessage()]);
                exit;
            }
        }
    }
    
    /**
     * Handle test connection AJAX action
     */
    private function handle_test_connection() {
        if (!AI_Power_Security::user_can_admin()) {
            if (function_exists('wp_send_json_error')) {
                wp_send_json_error(function_exists('__') ? __('Insufficient permissions', 'ai-power') : 'Insufficient permissions');
            } else {
                echo json_encode(['success' => false, 'data' => 'Insufficient permissions']);
                exit;
            }
        }
        
        $api_key = AI_Power_Config::get('openai_api_key');
        
        if (empty($api_key)) {
            wp_send_json_error(__('API key not configured', 'ai-power'));
        }
        
        // Test OpenAI connection
        try {
            $result = $this->test_openai_connection($api_key);
            wp_send_json_success($result);
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    

    
    /**
     * Generate post
     * 
     * @param string $prompt Generation prompt
     * @param string $source Content source
     * @return array Generation result
     */
    public function generate_post($prompt, $source = '') {
        // Log generation start
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Post generation started', array(
                'prompt' => $prompt,
                'source' => $source,
                'user_id' => get_current_user_id(),
            ));
        }
        
        // Check if OpenAI service is available
        if (!class_exists('AI_Power_OpenAI')) {
            throw new Exception(__('OpenAI service not available', 'ai-power'));
        }
        
        $openai = new AI_Power_OpenAI();
        $content = $openai->generate_content($prompt);
        
        if (empty($content)) {
            throw new Exception(__('Failed to generate content', 'ai-power'));
        }
        
        // Create post
        $post_data = array(
            'post_title' => $this->generate_title($content),
            'post_content' => $content,
            'post_status' => AI_Power_Config::get('post_status', 'draft'),
            'post_type' => AI_Power_Config::get('post_type', 'post'),
            'post_author' => get_current_user_id(),
        );
        
        $post_id = wp_insert_post($post_data);
        
        if (is_wp_error($post_id)) {
            throw new Exception($post_id->get_error_message());
        }
        
        // Add source meta
        if (!empty($source)) {
            update_post_meta($post_id, '_ai_power_source', $source);
        }
        
        // Add generation meta
        update_post_meta($post_id, '_ai_power_generated', current_time('mysql'));
        update_post_meta($post_id, '_ai_power_prompt', $prompt);
        
        // Log generation success
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Post generated successfully', array(
                'post_id' => $post_id,
                'prompt' => $prompt,
                'source' => $source,
            ));
        }
        
        return array(
            'post_id' => $post_id,
            'title' => $post_data['post_title'],
            'content' => $content,
            'url' => get_permalink($post_id),
        );
    }
    
    /**
     * Generate title from content
     * 
     * @param string $content Post content
     * @return string Generated title
     */
    private function generate_title($content) {
        // Extract first sentence or first 60 characters
        $title = wp_strip_all_tags($content);
        $title = substr($title, 0, 60);
        
        // Find the last complete word
        $last_space = strrpos($title, ' ');
        if ($last_space !== false) {
            $title = substr($title, 0, $last_space);
        }
        
        return $title . '...';
    }
    
    /**
     * Test OpenAI connection
     * 
     * @param string $api_key API key
     * @return array Test result
     */
    private function test_openai_connection($api_key) {
        if (!class_exists('AI_Power_OpenAI')) {
            throw new Exception(__('OpenAI service not available', 'ai-power'));
        }
        
        $openai = new AI_Power_OpenAI();
        return $openai->test_connection($api_key);
    }
    

    
    /**
     * Run cron job
     */
    public function run_cron_job() {
        // Log cron start
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Cron job started');
        }
        
        // Update sources
        if (isset($this->components['source_manager'])) {
            $this->components['source_manager']->update_sources();
        }
        
        // Log cron completion
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Cron job completed');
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
        
        // Log generation cron start
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Generation cron job started');
        }
        
        // Get sources and generate posts
        if (isset($this->components['source_manager'])) {
            $sources = $this->components['source_manager']->get_active_sources();
            
            foreach ($sources as $source) {
                try {
                    $this->generate_post_from_source($source);
                } catch (Exception $e) {
                    if (isset($this->components['logger'])) {
                        $this->components['logger']->error('Failed to generate post from source', array(
                            'source' => $source,
                            'error' => $e->getMessage(),
                        ));
                    }
                }
            }
        }
        
        // Log generation cron completion
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Generation cron job completed');
        }
    }
    
    /**
     * Generate post from source
     * 
     * @param array $source Source data
     * @return bool True if successful, false otherwise
     */
    private function generate_post_from_source($source) {
        // Check daily limit
        $posts_today = $this->get_posts_generated_today();
        $max_posts = AI_Power_Config::get('max_posts_per_day', 10);
        
        if ($posts_today >= $max_posts) {
            return false;
        }
        
        // Generate prompt from source
        $prompt = $this->generate_prompt_from_source($source);
        
        if (empty($prompt)) {
            return false;
        }
        
        // Generate post
        $result = $this->generate_post($prompt, $source['id']);
        
        return !empty($result);
    }
    
    /**
     * Generate prompt from source
     * 
     * @param array $source Source data
     * @return string Generated prompt
     */
    private function generate_prompt_from_source($source) {
        // Use source content to generate prompt
        $content = $source['content'] ?? '';
        $title = $source['title'] ?? '';
        
        if (empty($content) && empty($title)) {
            return '';
        }
        
        $prompt = "Create an engaging blog post based on the following information:\n\n";
        
        if (!empty($title)) {
            $prompt .= "Title: {$title}\n\n";
        }
        
        if (!empty($content)) {
            $prompt .= "Content: {$content}\n\n";
        }
        
        $prompt .= "Please create a well-structured, informative, and engaging blog post that expands on this information. Include relevant details, examples, and insights to make it valuable for readers.";
        
        return $prompt;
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
     * Render shortcode
     * 
     * @param array $atts Shortcode attributes
     * @return string Shortcode output
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'type' => 'form',
            'prompt' => '',
            'source' => '',
        ), $atts, 'ai_power');
        
        ob_start();
        
        switch ($atts['type']) {
            case 'form':
                include AI_POWER_PATH . 'includes/shortcodes/generation-form.php';
                break;
                
            case 'status':
                include AI_POWER_PATH . 'includes/shortcodes/generation-status.php';
                break;
                
            default:
                echo '<p>' . esc_html__('Invalid shortcode type', 'ai-power') . '</p>';
                break;
        }
        
        return ob_get_clean();
    }
    
    /**
     * Register widgets
     */
    public function register_widgets() {
        // This method is no longer needed as per the edit hint.
    }
    
    /**
     * Register REST routes
     */
    public function register_rest_routes() {
        // This is handled in init_rest_api()
    }
    
    /**
     * REST API permission check
     * 
     * @return bool True if user can access, false otherwise
     */
    public function rest_check_permission() {
        return AI_Power_Security::user_can_generate();
    }
    
    /**
     * REST API admin permission check
     * 
     * @return bool True if user can access, false otherwise
     */
    public function rest_check_admin_permission() {
        return AI_Power_Security::user_can_admin();
    }
    
    /**
     * REST API generate content
     * 
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response object
     */
    public function rest_generate_content($request) {
        $prompt = $request->get_param('prompt');
        $source = $request->get_param('source');
        
        try {
            $result = $this->generate_post($prompt, $source);
            return new WP_REST_Response($result, 200);
        } catch (Exception $e) {
            return new WP_REST_Response(array(
                'error' => $e->getMessage(),
            ), 400);
        }
    }
    
    /**
     * REST API get settings
     * 
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response object
     */
    public function rest_get_settings($request) {
        $settings = AI_Power_Config::get_all();
        
        // Remove sensitive information
        unset($settings['openai_api_key']);
        
        return new WP_REST_Response($settings, 200);
    }
    
    /**
     * REST API get logs
     * 
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response object
     */
    public function rest_get_logs($request) {
        if (!isset($this->components['logger'])) {
            return new WP_REST_Response(array('error' => 'Logger not available'), 500);
        }
        
        $level = $request->get_param('level');
        $limit = $request->get_param('limit');
        
        $args = array();
        if ($level) {
            $args['level'] = $level;
        }
        if ($limit) {
            $args['limit'] = $limit;
        }
        
        $logs = $this->components['logger']->get_logs($args);
        
        return new WP_REST_Response($logs, 200);
    }
    
    /**
     * Add plugin action links
     * 
     * @param array $links Plugin action links
     * @return array Modified plugin action links
     */
    public function add_plugin_action_links($links) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=ci9aip-settings'),
            __('Settings', 'ai-power')
        );
        
        array_unshift($links, $settings_link);
        
        return $links;
    }
    
    /**
     * Add plugin row meta
     * 
     * @param array $links Plugin row meta links
     * @param string $file Plugin file
     * @return array Modified plugin row meta links
     */
    public function add_plugin_row_meta($links, $file) {
        if (AI_POWER_BASENAME === $file) {
            // No external links
        }
        
        return $links;
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Use the activator class
        if (class_exists('AI_Power_Activator')) {
            AI_Power_Activator::activate();
        } else {
            // Fallback activation
            $this->create_tables();
            AI_Power_Config::reset();
            
            if (!wp_next_scheduled('ai_power_cron')) {
                wp_schedule_event(time(), 'hourly', 'ai_power_cron');
            }
            
            flush_rewrite_rules();
        }
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clear scheduled cron jobs
        wp_clear_scheduled_hook('ai_power_cron');
        wp_clear_scheduled_hook('ai_power_generation_cron');
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Log deactivation
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Plugin deactivated');
        }
    }
    
    /**
     * Plugin uninstall
     */
    public function uninstall() {
        // Remove options
        delete_option('ai_power_options');
        
        // Remove database tables
        $this->drop_tables();
        
        // Remove generated posts (optional)
        $remove_posts = get_option('ai_power_remove_posts_on_uninstall', false);
        if ($remove_posts) {
            $this->remove_generated_posts();
        }
    }
    
    /**
     * Static uninstall method for WordPress hook
     */
    public static function uninstall_static() {
        // Remove options
        delete_option('ai_power_options');
        
        // Remove generated posts (optional)
        $remove_posts = get_option('ai_power_remove_posts_on_uninstall', false);
        if ($remove_posts) {
            // Note: We can't use instance methods in static context
            // This is a simplified cleanup for the uninstall hook
            global $wpdb;
            
            // Remove posts with specific meta
            $wpdb->query($wpdb->prepare(
                "DELETE FROM %i WHERE ID IN (
                    SELECT post_id FROM %i 
                    WHERE meta_key LIKE %s OR meta_key LIKE %s
                )",
                $wpdb->posts,
                $wpdb->postmeta,
                'ci9aip_%',
                'ai_power_%'
            ));
            
            // Remove post meta
            $wpdb->query($wpdb->prepare(
                "DELETE FROM %i 
                WHERE meta_key LIKE %s OR meta_key LIKE %s",
                $wpdb->postmeta,
                'ci9aip_%',
                'ai_power_%'
            ));
        }
    }
    
    /**
     * Create database tables
     */
    private function create_tables() {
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
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sources_sql);
        dbDelta($prompts_sql);
        dbDelta($history_sql);
    }
    
    /**
     * Drop database tables
     */
    private function drop_tables() {
        global $wpdb;
        
        $tables = array(
            $wpdb->prefix . 'ai_power_sources',
            $wpdb->prefix . 'ai_power_prompts',
            $wpdb->prefix . 'ai_power_history',
            $wpdb->prefix . 'ai_power_logs',
        );
        
        foreach ($tables as $table) {
            $wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS %i", $table));
        }
    }
    
    /**
     * Remove generated posts
     */
    private function remove_generated_posts() {
        $args = array(
            'post_type' => 'any',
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
        
        foreach ($query->posts as $post_id) {
            wp_delete_post($post_id, true);
        }
    }
    
    /**
     * Get plugin component
     * 
     * @param string $component Component name
     * @return mixed Component instance or null
     */
    public function get_component($component) {
        return $this->components[$component] ?? null;
    }
    
    /**
     * Get all components
     * 
     * @return array All components
     */
    public function get_components() {
        return $this->components;
    }
    
    /**
     * Check if component exists
     * 
     * @param string $component Component name
     * @return bool True if component exists, false otherwise
     */
    public function has_component($component) {
        return isset($this->components[$component]);
    }

    /**
     * Migrate old API key if exists
     */
    private function migrate_old_api_key() {
        $old_api_key = get_option('ci9aip_api_key');
        if (!empty($old_api_key)) {
            update_option('ci9aip_openai_api_key', $old_api_key);
            delete_option('ci9aip_api_key');
            if (isset($this->components['logger'])) {
                $this->components['logger']->info('Migrated old API key to new option name.');
            }
        }
    }

    /**
     * Setup error suppression for external plugins
     */
    public function setup_error_suppression() {
        // Multiple approaches to suppress external plugin warnings
        
        // Method 1: WordPress error filter
        add_filter('wp_php_error_message', array($this, 'filter_external_plugin_errors'), 10, 2);
        
        // Method 2: Custom error handler for specific cases
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // Only in debug mode, set up custom handler
            $original_handler = set_error_handler(array($this, 'custom_error_handler'), E_WARNING);
            // Store original handler to restore if needed
            if ($original_handler) {
                $this->original_error_handler = $original_handler;
            }
        }
        
        // Method 3: Hook into WordPress logging
        add_action('wp_php_error_log', array($this, 'filter_error_log'), 10, 2);
    }
    
    /**
     * Filter external plugin errors from logs
     */
    public function filter_external_plugin_errors($message, $error) {
        // Suppress warnings from social-media-auto-publish plugin
        if (isset($error['file']) && strpos($error['file'], 'social-media-auto-publish') !== false) {
            if (isset($error['message']) && strpos($error['message'], 'Trying to access array offset on null') !== false) {
                // Return empty string to suppress this error from logs
                return '';
            }
        }
        
        // Return original message for other errors
        return $message;
    }
    
    /**
     * Custom error handler to suppress specific warnings
     */
    public function custom_error_handler($errno, $errstr, $errfile, $errline) {
        // Suppress warnings from social-media-auto-publish plugin
        if (strpos($errfile, 'social-media-auto-publish') !== false) {
            if (strpos($errstr, 'Trying to access array offset on null') !== false) {
                // Suppress this specific warning
                return true;
            }
        }
        
        // Call original handler if it exists
        if (isset($this->original_error_handler) && is_callable($this->original_error_handler)) {
            return call_user_func($this->original_error_handler, $errno, $errstr, $errfile, $errline);
        }
        
        // Let PHP handle other errors normally
        return false;
    }
    
    /**
     * Filter error log entries
     */
    public function filter_error_log($message, $error) {
        // Don't log social-media-auto-publish warnings
        if (strpos($message, 'social-media-auto-publish') !== false && 
            strpos($message, 'Trying to access array offset on null') !== false) {
            return; // Don't log this error
        }
    }
    
    /**
     * Legacy CPT registration removed
     * Post types are now registered by individual files with shorter names:
     * - aip_prompt (was ai_power_prompt - 23 chars, too long!)
     * - aip_source (was ai_power_source - 23 chars, too long!)
     */
}

// Initialize plugin
function ai_power_init() {
    return AI_Power::get_instance();
}

// Start the plugin
add_action('plugins_loaded', 'ai_power_init');

// Global function for backward compatibility
if (!function_exists('ai_power')) {
    function ai_power() {
        return AI_Power::get_instance();
    }
}
