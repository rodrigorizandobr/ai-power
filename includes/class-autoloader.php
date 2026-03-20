<?php
/**
 * Autoloader Class for AI Power
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Autoloader
 * 
 * Handles automatic class loading for the plugin
 */
class AI_Power_Autoloader {
    
    /**
     * Plugin base directory
     */
    private $base_dir;
    
    /**
     * Class map for direct mapping
     */
    private $class_map = array(
        // Classes antigas (AI_Power_*)
        'AI_Power_Security' => 'class-security.php',
        'AI_Power_Logger' => 'class-logger.php',
        'AI_Power_Config' => 'class-config.php',
        'AI_Power_Admin' => 'class-admin.php',
        'AI_Power_AJAX' => 'class-ajax.php',
        'AI_Power_Cron' => 'class-cron.php',
        'AI_Power_Notification' => 'class-notification.php',
        'AI_Power_Design_System' => 'class-design-system.php',
        'AI_Power_OpenAI' => 'class-openai.php',
        'AI_Power_Post_Generator' => 'class-power.php',
        'AI_Power_Source_Manager' => 'class-source-manager.php',
        'AI_Power_Variables_Processor' => 'class-variables-processor.php',
        'AI_Power_Agent_Pipeline' => 'class-agent-pipeline.php',
        'AI_Power_Assistant_Manager' => 'class-assistant-manager.php',
        
        // Classes novas (ci9aip_*)
        'ci9aip_Agent_Pipeline' => 'ai-prompts/agent-pipeline.php',
        'ci9aip_Variables_Processor' => 'ai-prompts/variables-processor.php',
        'ci9aip_Post_Generator' => 'ai-prompts/power.php',
        'ci9aip_OpenAI_Service' => 'ai-prompts/openai-service.php',
        'ci9aip_OpenAI_Assistant_Manager' => 'ai-prompts/openai-assistant-manager.php',
        'ci9aip_AI_Prompt_Cron_Handler' => 'ai-prompts/cron-handler.php',
        'ci9aip_Source_Manager' => 'sources/source-manager.php',
        'ci9aip_Cron_Handler' => 'sources/cron-handler.php',
        'ci9aip_Provider_Common' => 'sources/providers/common.php',
        'ci9aip_Stub_Source' => 'sources/providers/stubs.php',
        'ci9aip_RSS_Source' => 'sources/providers/rss-source.php',
        'ci9aip_Page_Source' => 'sources/providers/page.php',
        'ci9aip_Single_Page_Source' => 'sources/providers/single-page.php',
        'ci9aip_Page_Scraper_Source' => 'sources/providers/page-scraper.php',
        'ci9aip_Reddit_Source' => 'sources/providers/reddit.php',
        'ci9aip_Reddit_Search_Source' => 'sources/providers/reddit-search.php',
        'ci9aip_YouTube_Source' => 'sources/providers/youtube.php',
        'ci9aip_Vimeo_Source' => 'sources/providers/vimeo.php',
        'ci9aip_SoundCloud_Source' => 'sources/providers/soundcloud.php',
        'ci9aip_Flickr_Source' => 'sources/providers/flickr.php',
        'ci9aip_Medium_Search_Source' => 'sources/providers/medium-search.php',
        'ci9aip_Medium_User_Source' => 'sources/providers/medium-user.php',
        'ci9aip_Google_News_Source' => 'sources/providers/google-news.php',
        'ci9aip_Bing_News_Source' => 'sources/providers/bing-news.php',
        'ci9aip_BBC_News_Source' => 'sources/providers/bbc-news.php',
        'ci9aip_NYTimes_Source' => 'sources/providers/nytimes.php',
        'ci9aip_iTunes_Source' => 'sources/providers/itunes.php',
        'ci9aip_Dailymotion_Source' => 'sources/providers/dailymotion.php',
        'ci9aip_Amazon_Source' => 'sources/providers/stubs.php',
        'ci9aip_eBay_Source' => 'sources/providers/stubs.php',
        'ci9aip_AliExpress_Source' => 'sources/providers/stubs.php',
        'ci9aip_ClickBank_Source' => 'sources/providers/stubs.php',
        'ci9aip_Envato_Source' => 'sources/providers/stubs.php',
        'ci9aip_CareerJet_Source' => 'sources/providers/stubs.php',
        'ci9aip_Facebook_Source' => 'sources/providers/stubs.php',
        'ci9aip_Twitter_Source' => 'sources/providers/stubs.php',
        'ci9aip_Instagram_Source' => 'sources/providers/stubs.php',
        'ci9aip_Pinterest_Source' => 'sources/providers/stubs.php',
        'ci9aip_TikTok_Source' => 'sources/providers/stubs.php',
        'ci9aip_Telegram_Source' => 'sources/providers/stubs.php',
        'ci9aip_Google_Maps_Source' => 'sources/providers/stubs.php',
        'ci9aip_Google_Trends_Source' => 'sources/providers/stubs.php',
    );
    
    /**
     * Namespace prefix
     */
    private $namespace_prefix = 'AI_Power_';
    
    /**
     * Initialize the autoloader
     */
    public function __construct() {
        $this->base_dir = plugin_dir_path(AI_POWER_FILE);
        
        spl_autoload_register(array($this, 'autoload'));
    }
    
    /**
     * Autoload callback
     * 
     * @param string $class_name Class name to load
     */
    public function autoload($class_name) {
        // Check if this is our plugin's class (AI_Power_*)
        if (strpos($class_name, $this->namespace_prefix) === 0) {
            $this->load_ai_power_class($class_name);
            return;
        }
        
        // Check if this is a ci9aip_* class
        if (strpos($class_name, 'ci9aip_') === 0) {
            $this->load_ci9aip_class($class_name);
            return;
        }
    }
    
    /**
     * Load AI_Power_* classes
     */
    private function load_ai_power_class($class_name) {
        
        // Try direct class mapping first
        if (isset($this->class_map[$class_name])) {
            $file_path = $this->base_dir . 'includes/' . $this->class_map[$class_name];
            if (file_exists($file_path)) {
                require_once $file_path;
                return;
            }
        }
        
        // Try PSR-4 style autoloading
        $relative_class = substr($class_name, strlen($this->namespace_prefix));
        $file_path = $this->base_dir . 'includes/' . str_replace('_', '/', strtolower($relative_class)) . '.php';
        
        if (file_exists($file_path)) {
            require_once $file_path;
            return;
        }
        
        // Try alternative naming conventions
        $file_path = $this->base_dir . 'includes/class-' . str_replace('_', '-', strtolower($relative_class)) . '.php';
        
        if (file_exists($file_path)) {
            require_once $file_path;
            return;
        }
        
        // Try subdirectory structure
        $file_path = $this->base_dir . 'includes/' . str_replace('_', '/', strtolower($relative_class)) . '/class-' . strtolower($relative_class) . '.php';
        
        if (file_exists($file_path)) {
            require_once $file_path;
            return;
        }
        
        // Log missing class for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf(
                '[AI Power Autoloader] Could not load class: %s',
                $class_name
            ));
        }
    }
    
    /**
     * Get class map
     * 
     * @return array Class map
     */
    public function get_class_map() {
        return $this->class_map;
    }
    
    /**
     * Add class to class map
     * 
     * @param string $class_name Class name
     * @param string $file_path File path relative to includes directory
     */
    public function add_class($class_name, $file_path) {
        $this->class_map[$class_name] = $file_path;
    }
    
    /**
     * Remove class from class map
     * 
     * @param string $class_name Class name
     */
    public function remove_class($class_name) {
        unset($this->class_map[$class_name]);
    }
    
    /**
     * Check if class exists and is loadable
     * 
     * @param string $class_name Class name
     * @return bool True if class exists and is loadable, false otherwise
     */
    public function class_exists($class_name) {
        // Try to load the class
        $this->autoload($class_name);
        
        return class_exists($class_name);
    }
    
    /**
     * Get all available classes
     * 
     * @return array Array of available class names
     */
    public function get_available_classes() {
        $available_classes = array();
        
        foreach ($this->class_map as $class_name => $file_path) {
            $full_path = $this->base_dir . 'includes/' . $file_path;
            if (file_exists($full_path)) {
                $available_classes[] = $class_name;
            }
        }
        
        return $available_classes;
    }
    
    /**
     * Get class file path
     * 
     * @param string $class_name Class name
     * @return string|false File path or false if not found
     */
    public function get_class_file_path($class_name) {
        if (isset($this->class_map[$class_name])) {
            return $this->base_dir . 'includes/' . $this->class_map[$class_name];
        }
        
        return false;
    }
    
    /**
     * Load all classes
     * 
     * @return array Array of loaded class names
     */
    public function load_all_classes() {
        $loaded_classes = array();
        
        foreach ($this->class_map as $class_name => $file_path) {
            $full_path = $this->base_dir . 'includes/' . $file_path;
            if (file_exists($full_path)) {
                require_once $full_path;
                if (class_exists($class_name)) {
                    $loaded_classes[] = $class_name;
                }
            }
        }
        
        return $loaded_classes;
    }
    
    /**
     * Validate class map
     * 
     * @return array Array of validation errors
     */
    public function validate_class_map() {
        $errors = array();
        
        foreach ($this->class_map as $class_name => $file_path) {
            $full_path = $this->base_dir . 'includes/' . $file_path;
            
            if (!file_exists($full_path)) {
                $errors[] = sprintf(
                    'Class file not found: %s -> %s',
                    $class_name,
                    $full_path
                );
            } else {
                // Try to load the class
                require_once $full_path;
                
                if (!class_exists($class_name)) {
                    $errors[] = sprintf(
                        'Class not found in file: %s -> %s',
                        $class_name,
                        $full_path
                    );
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Get autoloader statistics
     * 
     * @return array Autoloader statistics
     */
    public function get_stats() {
        $stats = array(
            'total_classes' => count($this->class_map),
            'available_classes' => count($this->get_available_classes()),
            'base_directory' => $this->base_dir,
            'namespace_prefix' => $this->namespace_prefix,
        );
        
        return $stats;
    }
    
    /**
     * Load ci9aip_* classes
     */
    private function load_ci9aip_class($class_name) {
        // Try direct class mapping first
        if (isset($this->class_map[$class_name])) {
            $file_path = $this->base_dir . 'includes/' . $this->class_map[$class_name];
            if (file_exists($file_path)) {
                require_once $file_path;
                return;
            }
        }
        
        // Try PSR-4 style autoloading for ci9aip classes
        $relative_class = substr($class_name, 8); // Remove 'ci9aip_' prefix
        $file_path = $this->base_dir . 'includes/' . str_replace('_', '/', strtolower($relative_class)) . '.php';
        
        if (file_exists($file_path)) {
            require_once $file_path;
            return;
        }
        
        // Try alternative naming conventions
        $file_path = $this->base_dir . 'includes/' . str_replace('_', '-', strtolower($relative_class)) . '.php';
        
        if (file_exists($file_path)) {
            require_once $file_path;
            return;
        }
        
        // Try subdirectory structure
        $file_path = $this->base_dir . 'includes/' . str_replace('_', '/', strtolower($relative_class)) . '/class-' . strtolower($relative_class) . '.php';
        
        if (file_exists($file_path)) {
            require_once $file_path;
            return;
        }
        
        // Log failed autoload attempts
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("AI Power Autoloader: Could not load ci9aip class: {$class_name}");
        }
    }
}

// Initialize autoloader - moved to after classes are loaded
// new AI_Power_Autoloader();
