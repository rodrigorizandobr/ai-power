<?php
/**
 * Design System Manager
 * 
 * Manages the loading and configuration of the design system
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Design_System
 */
class AI_Power_Design_System {
    
    /**
     * Design system version for cache busting
     */
    const VERSION = '1.0.0';
    
    /**
     * Initialize design system
     */
    public static function init() {
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
        add_action('admin_head', [__CLASS__, 'inject_variables']);
    }
    
    /**
     * Enqueue design system assets
     */
    public static function enqueue_assets($hook) {
        // Only load on plugin pages
        if (!self::is_plugin_page($hook)) {
            return;
        }
        
        // Enqueue CSS
        wp_enqueue_style(
            'aip-design-system',
            AI_POWER_URL . 'includes/assets/design-system.css',
            [],
            self::VERSION
        );
        
        // Enqueue JavaScript
        wp_enqueue_script(
            'aip-design-system',
            AI_POWER_URL . 'includes/assets/design-system.js',
            ['jquery'],
            self::VERSION,
            true
        );
        
        // Localize script with translations and nonces
        wp_localize_script('aip-design-system', 'ci9aip_i18n', [
            'creating' => __('Creating...', 'ai-power'),
            'creating_post' => __('Creating post...', 'ai-power'),
            'creating_ai' => __('Creating with AI...', 'ai-power'),
            'processing_ai' => __('Processing with AI...', 'ai-power'),
            'post_created' => __('Post created!', 'ai-power'),
            'ai_post_created' => __('AI Post created!', 'ai-power'),
            'edit' => __('Edit', 'ai-power'),
            'view' => __('View', 'ai-power'),
            'cancel' => __('Cancel', 'ai-power'),
            'select_prompt' => __('Please select an AI Prompt first.', 'ai-power'),
            'error_occurred' => __('An error occurred', 'ai-power'),
            'success' => __('Success', 'ai-power'),
        ]);
        
        wp_localize_script('aip-design-system', 'ci9aip_nonces', [
            'create_direct_post' => wp_create_nonce('ci9aip_create_direct_post'),
            'create_ai_post' => wp_create_nonce('ci9aip_create_ai_post'),
            'preview_source' => wp_create_nonce('ci9aip_preview_source')
        ]);
    }
    
    /**
     * Inject CSS variables and configuration
     */
    public static function inject_variables() {
        if (!self::is_plugin_page()) {
            return;
        }
        
        // Get WordPress admin colors
        global $_wp_admin_css_colors;
        $admin_color_scheme = get_user_option('admin_color');
        $colors = $_wp_admin_css_colors[$admin_color_scheme] ?? $_wp_admin_css_colors['fresh'];
        
        ?>
        <style id="aip-design-system-vars">
        :root {
            /* WordPress Integration */
            --aip-wp-primary: <?php echo $colors->colors[2] ?? '#2271b1'; ?>;
            --aip-wp-secondary: <?php echo $colors->colors[3] ?? '#72aee6'; ?>;
            
            /* Plugin Specific */
            --aip-brand-primary: #2271b1;
            --aip-brand-ai: #7b1fa2;
            
            /* Current page context */
            --aip-page-type: '<?php echo self::get_current_page_type(); ?>';
        }
        
        /* Page-specific customizations */
        <?php if (self::get_current_page_type() === 'dashboard'): ?>
        .aip-dashboard {
            --aip-primary: var(--aip-brand-primary);
        }
        <?php endif; ?>
        </style>
        <?php
    }
    
    /**
     * Check if current page is a plugin page
     */
    private static function is_plugin_page($hook = null) {
        if ($hook === null) {
            $hook = $GLOBALS['hook_suffix'] ?? '';
        }
        
        // Plugin admin pages
        $plugin_pages = [
            'toplevel_page_aip-dashboard',
            'ai-power_page_aip-settings',
            'post.php',
            'post-new.php',
            'edit.php'
        ];
        
        if (in_array($hook, $plugin_pages)) {
            return true;
        }
        
        // Check for plugin post types
        if (isset($_GET['post_type'])) {
            $plugin_post_types = [
                ci9aip_CPT_AI_PROMPT,
                ci9aip_CPT_AI_SOURCE
            ];
            
            return in_array($_GET['post_type'], $plugin_post_types);
        }
        
        // Check for editing plugin posts
        if ($hook === 'post.php' && isset($_GET['post'])) {
            $post = get_post($_GET['post']);
            if ($post) {
                $plugin_post_types = [
                    ci9aip_CPT_AI_PROMPT,
                    ci9aip_CPT_AI_SOURCE
                ];
                
                return in_array($post->post_type, $plugin_post_types);
            }
        }
        
        return false;
    }
    
    /**
     * Get current page type for contextual styling
     */
    private static function get_current_page_type() {
        if (isset($_GET['page'])) {
            switch ($_GET['page']) {
                case 'aip-dashboard':
                    return 'dashboard';
                case 'aip-settings':
                    return 'settings';
            }
        }
        
        if (isset($_GET['post_type'])) {
            switch ($_GET['post_type']) {
                case ci9aip_CPT_AI_PROMPT:
                    return 'ai-prompts';
                case ci9aip_CPT_AI_SOURCE:
                    return 'sources';

            }
        }
        
        return 'general';
    }
    
    /**
     * Get design tokens as PHP array
     */
    public static function get_tokens() {
        return [
            'colors' => [
                'primary' => '#2271b1',
                'primary_hover' => '#135e96',
                'primary_light' => '#f0f6fc',
                'secondary' => '#f0f0f1',
                'ai' => '#7b1fa2',
                'success' => '#00a32a',
                'warning' => '#f56e28',
                'error' => '#dc3232',
            ],
            'spacing' => [
                'xs' => '4px',
                'sm' => '8px',
                'base' => '12px',
                'lg' => '16px',
                'xl' => '20px',
                '2xl' => '24px',
            ],
            'radius' => [
                'sm' => '4px',
                'base' => '6px',
                'lg' => '8px',
                'xl' => '12px',
            ],
            'typography' => [
                'xs' => '11px',
                'sm' => '12px',
                'base' => '14px',
                'lg' => '16px',
                'xl' => '18px',
            ]
        ];
    }
    
    /**
     * Generate component HTML
     */
    public static function component($type, $options = []) {
        switch ($type) {
            case 'button':
                return self::render_button($options);
            case 'spinner':
                return self::render_spinner($options);
            case 'status':
                return self::render_status($options);
            case 'card':
                return self::render_card($options);
            default:
                return '';
        }
    }
    
    /**
     * Render button component
     */
    private static function render_button($options = []) {
        $defaults = [
            'text' => '',
            'variant' => 'primary',
            'size' => 'base',
            'icon' => '',
            'id' => '',
            'class' => '',
            'attributes' => []
        ];
        
        $options = array_merge($defaults, $options);
        
        $classes = [
            'aip-btn',
            "aip-btn--{$options['variant']}",
            "aip-btn--{$options['size']}"
        ];
        
        if ($options['class']) {
            $classes[] = $options['class'];
        }
        
        $attributes = [];
        if ($options['id']) {
            $attributes[] = 'id="' . esc_attr($options['id']) . '"';
        }
        
        foreach ($options['attributes'] as $attr => $value) {
            $attributes[] = esc_attr($attr) . '="' . esc_attr($value) . '"';
        }
        
        $html = '<button type="button" class="' . esc_attr(implode(' ', $classes)) . '"';
        if (!empty($attributes)) {
            $html .= ' ' . implode(' ', $attributes);
        }
        $html .= '>';
        
        if ($options['icon']) {
            $html .= '<span>' . esc_html($options['icon']) . '</span>';
        }
        
        if ($options['text']) {
            $html .= '<span>' . esc_html($options['text']) . '</span>';
        }
        
        $html .= '</button>';
        
        return $html;
    }
    
    /**
     * Render spinner component
     */
    private static function render_spinner($options = []) {
        $defaults = [
            'size' => 'base',
            'variant' => 'primary',
            'text' => ''
        ];
        
        $options = array_merge($defaults, $options);
        
        $classes = [
            'aip-spinner',
            "aip-spinner--{$options['size']}",
            "aip-spinner--{$options['variant']}"
        ];
        
        $html = '<div class="' . esc_attr(implode(' ', $classes)) . '"></div>';
        
        if ($options['text']) {
            $html = '<div class="aip-flex aip-flex--center">' . $html . '<span class="aip-text--sm">' . esc_html($options['text']) . '</span></div>';
        }
        
        return $html;
    }
    
    /**
     * Render status component
     */
    private static function render_status($options = []) {
        $defaults = [
            'text' => '',
            'variant' => 'processing',
            'icon' => ''
        ];
        
        $options = array_merge($defaults, $options);
        
        $classes = [
            'aip-status',
            "aip-status--{$options['variant']}"
        ];
        
        $html = '<div class="' . esc_attr(implode(' ', $classes)) . '">';
        
        if ($options['icon']) {
            $html .= '<span>' . esc_html($options['icon']) . '</span>';
        }
        
        if ($options['text']) {
            $html .= '<span>' . esc_html($options['text']) . '</span>';
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Render card component
     */
    private static function render_card($options = []) {
        $defaults = [
            'variant' => 'base',
            'content' => '',
            'class' => '',
            'id' => ''
        ];
        
        $options = array_merge($defaults, $options);
        
        $classes = [
            'aip-card',
            "aip-card--{$options['variant']}"
        ];
        
        if ($options['class']) {
            $classes[] = $options['class'];
        }
        
        $attributes = [];
        if ($options['id']) {
            $attributes[] = 'id="' . esc_attr($options['id']) . '"';
        }
        
        $html = '<div class="' . esc_attr(implode(' ', $classes)) . '"';
        if (!empty($attributes)) {
            $html .= ' ' . implode(' ', $attributes);
        }
        $html .= '>';
        
        $html .= $options['content'];
        $html .= '</div>';
        
        return $html;
    }
}

// Helper functions for templates
if (!function_exists('ci9aip_component')) {
    /**
     * Render design system component
     * 
     * @param string $type Component type
     * @param array $options Component options
     * @return string HTML output
     */
    function ci9aip_component($type, $options = []) {
        return AI_Power_Design_System::component($type, $options);
    }
}

if (!function_exists('ci9aip_button')) {
    /**
     * Render button component
     * 
     * @param array $options Button options
     * @return string HTML output
     */
    function ci9aip_button($options = []) {
        return AI_Power_Design_System::component('button', $options);
    }
}

if (!function_exists('ci9aip_spinner')) {
    /**
     * Render spinner component
     * 
     * @param array $options Spinner options
     * @return string HTML output
     */
    function ci9aip_spinner($options = []) {
        return AI_Power_Design_System::component('spinner', $options);
    }
}

if (!function_exists('ci9aip_status')) {
    /**
     * Render status component
     * 
     * @param array $options Status options
     * @return string HTML output
     */
    function ci9aip_status($options = []) {
        return AI_Power_Design_System::component('status', $options);
    }
}

if (!function_exists('ci9aip_card')) {
    /**
     * Render card component
     * 
     * @param array $options Card options
     * @return string HTML output
     */
    function ci9aip_card($options = []) {
        return AI_Power_Design_System::component('card', $options);
    }
}
