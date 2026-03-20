<?php
// includes/plugin_includes.php

defined('ABSPATH') or die('No script kiddies please!');

// Registrar CPTs após o WordPress estar completamente inicializado
add_action('init', function() {
    if (file_exists(AI_POWER_PATH . 'includes/ai-prompts/cpt-ai-prompt.php')) {
        require_once AI_POWER_PATH . 'includes/ai-prompts/cpt-ai-prompt.php';
    }
}, 5);

// Criar menu principal do plugin - executar após os CPTs serem registrados
add_action('admin_menu', 'ci9aip_create_admin_menu', 20);
add_action('admin_menu', 'ci9aip_remove_duplicate_submenu', 999);

// Adicionar CSS para o ícone customizado do menu
add_action('admin_head', 'ci9aip_admin_menu_icon_css');

function ci9aip_create_admin_menu() {
    // Menu principal
    add_menu_page(
        __('AI Power', 'ai-power'),
        __('AI Power', 'ai-power'),
        'manage_options',
        'ci9aip-main',
        'ci9aip_main_page',
        AI_POWER_URL . 'icon.png',
        25
    );
    
    // Submenu AI Prompts (será gerenciado pelo CPT)
    add_submenu_page(
        'ci9aip-main',
        __('AI Prompts', 'ai-power'),
        __('AI Prompts', 'ai-power'),
        'manage_options',
        'edit.php?post_type=' . ci9aip_CPT_AI_PROMPT
    );
    
    // Submenu Sources (será gerenciado pelo CPT)
    add_submenu_page(
        'ci9aip-main',
        __('Sources', 'ai-power'),
        __('Sources', 'ai-power'),
        'manage_options',
        'edit.php?post_type=' . ci9aip_CPT_AI_SOURCE
    );
    
    // Submenu Settings
    add_submenu_page(
        'ci9aip-main',
        __('Settings', 'ai-power'),
        __('Settings', 'ai-power'),
        'manage_options',
        'ci9aip-settings',
        'ci9aip_settings_page'
    );
}

/**
 * Remove the automatic submenu created by WordPress
 */
function ci9aip_remove_duplicate_submenu() {
    remove_submenu_page('ci9aip-main', 'ci9aip-main');
}

/**
 * Add CSS for custom admin menu icon
 */
function ci9aip_admin_menu_icon_css() {
    // Try to use icon.png, fallback to icon.svg if available
    $icon_png = AI_POWER_PATH . 'icon.png';
    $icon_svg = AI_POWER_PATH . 'icon.svg';
    
    if (file_exists($icon_png)) {
        $icon_url = AI_POWER_URL . 'icon.png';
        $is_svg = false;
    } elseif (file_exists($icon_svg)) {
        $icon_url = AI_POWER_URL . 'icon.svg';
        $is_svg = true;
    } else {
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Custom menu icon not found', [
                'icon_png_path' => $icon_png,
                'icon_svg_path' => $icon_svg,
                'png_exists' => file_exists($icon_png),
                'svg_exists' => file_exists($icon_svg)
            ]);
        }
        return;
    }
    
    if (function_exists('ci9aip_log')) {
        ci9aip_log('Custom menu icon loaded', [
            'icon_url' => $icon_url,
            'is_svg' => $is_svg,
            'file_exists' => file_exists($is_svg ? $icon_svg : $icon_png)
        ]);
    }
    ?>
    <style>
    /* Custom icon for AI Power menu */
    #adminmenu .toplevel_page_ci9aip-main .wp-menu-image {
        background: url('<?php echo esc_url($icon_url); ?>') no-repeat center !important;
        background-size: 20px 20px !important;
    }
    
    #adminmenu .toplevel_page_ci9aip-main .wp-menu-image::before {
        display: none !important;
    }
    
    #adminmenu .toplevel_page_ci9aip-main .wp-menu-image img {
        display: none !important;
    }
    </style>
    <?php
}

/**
 * Main page function for AI Power menu
 */
function ci9aip_main_page() {
    // Redirect to AI Prompts as the default page
    wp_safe_redirect(admin_url('edit.php?post_type=' . ci9aip_CPT_AI_PROMPT));
    exit;
}
