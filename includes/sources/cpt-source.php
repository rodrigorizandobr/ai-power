<?php
defined('ABSPATH') or die('No script kiddies please!');

// Definir constantes necessárias se não existirem
if (!defined('ci9aip_CPT_AI_SOURCE')) {
    define('ci9aip_CPT_AI_SOURCE', 'aip_source');
}

if (!defined('ci9aip_CPT_AI_PROMPT')) {
    define('ci9aip_CPT_AI_PROMPT', 'aip_prompt');
}

// Definições para análise estática
if (!function_exists('__')) {
    function __($text, $domain = '') {
        return $text;
    }
}

if (!function_exists('register_post_type')) {
    function register_post_type($post_type, $args = array()) {
        return null;
    }
}

if (!function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $accepted_args = 1) {
        return null;
    }
}

if (!function_exists('add_filter')) {
    function add_filter($hook, $callback, $priority = 10, $accepted_args = 1) {
        return null;
    }
}

// A função add_meta_box já existe no WordPress core (template.php)
// Removendo a declaração duplicada que estava causando erro fatal
if (false) {
    // Esta função foi comentada para evitar conflito com o WordPress core
    // function add_meta_box($id, $title, $callback, $screen = null, $context = 'advanced', $priority = 'default', $callback_args = null) {
    //     return null;
    // }
}

if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key, $single = false) {
        return '';
    }
}

if (!function_exists('update_post_meta')) {
    function update_post_meta($post_id, $meta_key, $meta_value, $prev_value = '') {
        return false;
    }
}

if (!function_exists('get_posts')) {
    function get_posts($args = null) {
        return array();
    }
}

if (!function_exists('wp_nonce_field')) {
    function wp_nonce_field($action = -1, $name = '_wpnonce', $referer = true, $echo = true) {
        return '';
    }
}

if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce($nonce, $action = -1) {
        return false;
    }
}

if (!function_exists('wp_insert_post')) {
    function wp_insert_post($postarr, $wp_error = false) {
        return 0;
    }
}

if (!function_exists('wp_set_post_tags')) {
    function wp_set_post_tags($post_id, $tags, $append = false) {
        return false;
    }
}

if (!function_exists('get_current_user_id')) {
    function get_current_user_id() {
        return 1;
    }
}

if (!function_exists('get_edit_post_link')) {
    function get_edit_post_link($id, $context = 'display') {
        return '';
    }
}

if (!function_exists('get_permalink')) {
    function get_permalink($post = 0, $leavename = false) {
        return '';
    }
}

if (!function_exists('get_the_category')) {
    function get_the_category($id = false) {
        return array();
    }
}

if (!function_exists('get_the_tags')) {
    function get_the_tags($id = 0) {
        return array();
    }
}

if (!function_exists('get_the_title')) {
    function get_the_title($post = 0) {
        return '';
    }
}

if (!function_exists('get_post_status')) {
    function get_post_status($post = null) {
        return 'draft';
    }
}

if (!function_exists('get_post_type')) {
    function get_post_type($post = null) {
        return 'post';
    }
}

if (!function_exists('get_the_date')) {
    function get_the_date($format = '', $post = null) {
        return date($format);
    }
}

if (!function_exists('get_the_excerpt')) {
    function get_the_excerpt($post = null) {
        return '';
    }
}

if (!function_exists('wp_send_json_success')) {
    function wp_send_json_success($data = null, $status_code = null) {
        return null;
    }
}

if (!function_exists('wp_send_json_error')) {
    function wp_send_json_error($data = null, $status_code = null) {
        return null;
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return $str;
    }
}

if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url, $protocols = null) {
        return $url;
    }
}

if (!function_exists('wp_remote_get')) {
    function wp_remote_get($url, $args = array()) {
        return null;
    }
}

if (!function_exists('is_wp_error')) {
    function is_wp_error($thing) {
        return false;
    }
}

if (!function_exists('wp_remote_retrieve_response_code')) {
    function wp_remote_retrieve_response_code($response) {
        return 200;
    }
}

if (!function_exists('wp_remote_retrieve_response_message')) {
    function wp_remote_retrieve_response_message($response) {
        return '';
    }
}

if (!class_exists('WP_Error')) {
    class WP_Error {
        public $errors = array();
        public $error_data = array();
        public $code;
        public $message;
        public $data;
        
        public function __construct($code = '', $message = '', $data = '') {
            $this->code = $code;
            $this->message = $message;
            $this->data = $data;
            
            if (!empty($code)) {
                $this->errors[$code][] = $message;
                $this->error_data[$code] = $data;
            }
        }
        
        public function get_error_message($code = '') {
            if (empty($code)) {
                $code = $this->code;
            }
            if (isset($this->errors[$code]) && !empty($this->errors[$code])) {
                return $this->errors[$code][0];
            }
            return '';
        }
    }
}


// Função prefixada para download de URL
function ci9aip_wp_tempnam($url) {
    $tmpfname = tempnam(sys_get_temp_dir(), 'ci9aip-');
    return $tmpfname;
}

function ci9aip_simple_download_url($url) {
    // Criar arquivo temporário
    $tmpfname = ci9aip_wp_tempnam($url);
    if (!$tmpfname) {
        return false;
    }
    
    // Obter conteúdo da URL
    $response = file_get_contents($url);
    if ($response === false) {
        @unlink($tmpfname);
        return false;
    }
    
    // Salvar conteúdo no arquivo temporário
    file_put_contents($tmpfname, $response);
    return $tmpfname;
}

function ci9aip_download_url($url, $timeout = 300, $signature_verification = false) {
    // Usar a função nativa do WordPress se disponível
    if (function_exists('download_url') && function_exists('wp_remote_get')) {
        // Evitar recursão infinita verificando se a função é a nossa própria implementação
        $reflection = new ReflectionFunction('download_url');
        $filename = $reflection->getFileName();
        if (strpos($filename, 'cpt-source.php') === false) {
            return download_url($url, $timeout, $signature_verification);
        }
    }
    
    // Implementação alternativa caso a função nativa não esteja disponível
    if (!function_exists('wp_tempnam')) {
        // Função auxiliar para criar arquivo temporário
        function wp_tempnam($filename = '', $dir = '') {
            if (empty($dir)) {
                $dir = sys_get_temp_dir();
            }
            
            if (empty($filename) || '.' === $filename || '/' === $filename || '\\' === $filename) {
                $filename = uniqid('file_');
            }
            
            // Garantir que o diretório exista
            if (!is_dir($dir)) {
                if (file_exists($dir)) {
                    // Existe mas não é um diretório
                    return false;
                }
                if (!@mkdir($dir, 0777, true)) {
                    return false;
                }
            }
            
            $filename = $dir . '/' . basename($filename);
            $tmphandle = @fopen($filename, 'x');
            if ($tmphandle) {
                fclose($tmphandle);
                return $filename;
            }
            
            return false;
        }
    }
    
    // Criar arquivo temporário
    $tmpfname = wp_tempnam(basename($url));
    if (!$tmpfname) {
        return new WP_Error('http_no_file', 'Could not create temporary file.');
    }
    
    // Obter o conteúdo da URL
    $response = wp_remote_get($url, [
        'timeout'     => $timeout,
        'stream'      => true,
        'filename'    => $tmpfname,
        'headers'     => ['Accept-Encoding' => ''],
    ]);
    
    if (is_wp_error($response)) {
        @unlink($tmpfname);
        return $response;
    }
    
    $response_code = wp_remote_retrieve_response_code($response);
    if (200 != $response_code) {
        @unlink($tmpfname);
        return new WP_Error(
            'http_404',
            trim(wp_remote_retrieve_response_message($response))
        );
    }
    
    return $tmpfname;
}

if (!function_exists('ci9aip_media_handle_sideload')) {
    function ci9aip_media_handle_sideload($file_array, $post_id, $desc = null, $post_data = array()) {
        return 0;
    }
}

if (!function_exists('ci9aip_set_post_thumbnail')) {
    function ci9aip_set_post_thumbnail($post_id, $thumbnail_id) {
        return false;
    }
}

if (!function_exists('ci9aip_wp_remote_head')) {
    function ci9aip_wp_remote_head($url, $args = array()) {
        return array();
    }
}

if (!function_exists('wp_remote_retrieve_header')) {
    function wp_remote_retrieve_header($response, $header) {
        return '';
    }
}

if (!function_exists('is_wp_error')) {
    function is_wp_error($thing) {
        return $thing instanceof WP_Error;
    }
}

// Função get_current_screen já existe no WordPress core
// Removida para evitar conflito com wp-admin/includes/screen.php
if (false) {
    // Esta função não será declarada
}

if (!function_exists('sanitize_title')) {
    function sanitize_title($title, $fallback_title = '', $context = 'save') {
        return strtolower(str_replace(' ', '-', $title));
    }
}

if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

// Definir constantes ausentes
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/');
}

if (!defined('DOING_AUTOSAVE')) {
    define('DOING_AUTOSAVE', false);
}

if (!defined('ci9aip_CPT_AI_SOURCE')) {
    define('ci9aip_CPT_AI_SOURCE', 'ci9aip_source');
}

if (!defined('ci9aip_CPT_AI_PROMPT')) {
    define('ci9aip_CPT_AI_PROMPT', 'ci9aip_prompt');
}

if (!defined('PHP_URL_PATH')) {
    define('PHP_URL_PATH', 5);
}

// Definir classes ausentes para análise estática
if (!class_exists('WP_Error')) {
    class WP_Error {
        public $errors = array();
        public $error_data = array();
        
        public function __construct($code = '', $message = '', $data = '') {
            $this->errors[$code][] = $message;
            if (!empty($data)) {
                $this->error_data[$code] = $data;
            }
        }
        
        public function get_error_message($code = '') {
            if (empty($code)) {
                $code = array_keys($this->errors);
                $code = reset($code);
            }
            return isset($this->errors[$code][0]) ? $this->errors[$code][0] : '';
        }
        
        public function get_error_messages($code = '') {
            if (empty($code)) {
                return array_reduce($this->errors, function($carry, $item) {
                    return array_merge($carry, $item);
                }, array());
            }
            return isset($this->errors[$code]) ? $this->errors[$code] : array();
        }
    }
}

if (!class_exists('WP_Post')) {
    class WP_Post {
        public $ID = 0;
        public $post_title = '';
        public $post_content = '';
        public $post_excerpt = '';
        public $post_status = 'publish';
        public $post_type = '';
        public $post_author = 1;
        
        public function __construct($post = null) {
            if (is_object($post)) {
                foreach (get_object_vars($post) as $key => $value) {
                    $this->$key = $value;
                }
            }
        }
    }
}

if (!class_exists('stdClass')) {
    class stdClass {}
}

function ci9aip_register_ai_source_cpt() {
    $labels = [
        'name' => __('Sources', 'ai-power'),
        'singular_name' => __('Source', 'ai-power'),
        'menu_name' => __('Sources', 'ai-power'),
        'add_new' => __('New Source', 'ai-power'),
        'add_new_item' => __('Add New Source', 'ai-power'),
        'edit_item' => __('Edit Source', 'ai-power'),
        'new_item' => __('New Source', 'ai-power'),
        'view_item' => __('View Source', 'ai-power'),
        'search_items' => __('Search Sources', 'ai-power'),
        'not_found' => __('No sources found', 'ai-power'),
        'not_found_in_trash' => __('No source in the trash', 'ai-power'),
    ];

    $args = [
        'label' => __('Sources', 'ai-power'),
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => false, // Não mostrar como menu separado
        'capability_type' => 'post',
        'hierarchical' => false,
        'menu_position' => 21,
        'menu_icon' => 'dashicons-rss',
        'supports' => ['title'],
    ];

    register_post_type(ci9aip_CPT_AI_SOURCE, $args);
}

add_action('init', 'ci9aip_register_ai_source_cpt');

// Metabox para configuração da Source
add_action('add_meta_boxes', function() {
    add_meta_box('ci9aip_source_config', __('Source Configuration', 'ai-power'), 'ci9aip_render_source_metabox', ci9aip_CPT_AI_SOURCE, 'normal', 'high');
});

function ci9aip_get_source_types() {
    return [
        'rss' => __('RSS Feed', 'ai-power'),
        'google_news' => __('Google News', 'ai-power'),
        'bing_news' => __('Bing News', 'ai-power'),
        'page' => __('Page scraper', 'ai-power'),
        'reddit' => __('Reddit', 'ai-power'),
        'reddit_search' => __('Reddit search', 'ai-power'),
        'youtube' => __('YouTube', 'ai-power'),
        'vimeo' => __('Vimeo', 'ai-power'),
        'dailymotion' => __('Dailymotion', 'ai-power'),
        'soundcloud' => __('SoundCloud', 'ai-power'),
        'itunes' => __('iTunes', 'ai-power'),
        'flickr' => __('Flickr', 'ai-power'),
        'medium_search' => __('Medium search', 'ai-power'),
        'medium_user' => __('Medium user', 'ai-power'),
        'nytimes' => __('NY Times', 'ai-power'),
        'bbc_news' => __('BBC News', 'ai-power')
    ];
}

function ci9aip_render_source_metabox($post) {
    // Verificar se $post é um objeto válido e tem a propriedade ID
    if (!is_object($post) || !isset($post->ID)) {
        $post = new WP_Post();
        $post->ID = 0;
    }
    
    $type = get_post_meta($post->ID, 'ci9aip_source_type', true) ?: 'rss';
    $query = get_post_meta($post->ID, 'ci9aip_source_query', true);
    $url = get_post_meta($post->ID, 'ci9aip_source_url', true);
    $region = get_post_meta($post->ID, 'ci9aip_source_region', true);
    $language = get_post_meta($post->ID, 'ci9aip_source_language', true);
    $category = get_post_meta($post->ID, 'ci9aip_source_category', true);
    $freshness = get_post_meta($post->ID, 'ci9aip_source_freshness', true);
    $selector = get_post_meta($post->ID, 'ci9aip_source_selector', true);
    $max_items = get_post_meta($post->ID, 'ci9aip_source_max_items', true) ?: 10;
    // Cron moved to AI Prompts - define empty for backwards compatibility
    $cron = '';
    // AI configuration moved to AI Prompts

    $source_types = ci9aip_get_source_types();
    $freshness_opts = [
        '' => '--',
        'day' => __('Day', 'ai-power'),
        'week' => __('Week', 'ai-power'),
        'month' => __('Month', 'ai-power'),
    ];

    // removido seletor manual de post type; o plugin define formato automaticamente

    // prompts para reescrita via IA
    $ai_prompts = get_posts([
        'post_type' => ci9aip_CPT_AI_PROMPT,
        'post_status' => ['publish', 'private'],
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'fields' => 'ids',
    ]);

    wp_nonce_field('ci9aip_save_source', 'ci9aip_source_nonce');
    ?>
    <style>
    /* Scope all styles to our wrapper to avoid affecting WordPress admin */
    .aip-source-wrapper {
        position: relative;
        width: 100%;
        box-sizing: border-box;
    }
    
    .aip-source-wrapper .source-layout {
        display: table;
        width: 100%;
        margin-top: 16px;
        table-layout: fixed;
        border-spacing: 24px 0;
    }
    
    .aip-source-wrapper .source-layout > div {
        display: table-cell;
        vertical-align: top;
    }
    
    .aip-source-wrapper .source-types-container {
        background: #ffffff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        width: 300px;
    }
    
    .aip-source-wrapper .source-types-title {
        margin: 0 0 16px 0;
        font-size: 15px;
        font-weight: 600;
        color: #1d2327;
        border-bottom: 1px solid #e0e0e0;
        padding-bottom: 8px;
    }
    
    .aip-source-wrapper .source-types-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    
    .aip-source-wrapper .source-type-option {
        background: #ffffff;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        padding: 12px 8px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        min-height: 70px;
        justify-content: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    
    .aip-source-wrapper .source-type-option:hover {
        border-color: #2271b1;
        box-shadow: 0 2px 8px rgba(34,113,177,0.15);
        transform: translateY(-1px);
    }
    
    .source-type-option.selected {
        border: 2px solid #2271b1;
        background: #f0f6fc;
        box-shadow: 0 3px 12px rgba(34,113,177,0.2);
        transform: translateY(-1px);
    }
    
    .source-type-icon {
        font-family: dashicons;
        font-size: 20px;
        color: #8c8f94;
        transition: color 0.2s ease;
    }
    
    .source-type-option:hover .source-type-icon,
    .source-type-option.selected .source-type-icon {
        color: #2271b1;
    }
    
    .source-type-label {
        font-size: 11px;
        color: #50575e;
        font-weight: 500;
        margin: 0;
        line-height: 1.2;
    }
    
    .source-type-option:hover .source-type-label,
    .source-type-option.selected .source-type-label {
        color: #1d2327;
        font-weight: 600;
    }
    
    .aip-source-wrapper .config-fields {
        background: #ffffff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        width: auto;
    }
    
    .field-group {
        margin-bottom: 20px;
    }
    
    .field-group:last-child {
        margin-bottom: 0;
    }
    
    .field-label {
        display: block;
        margin-bottom: 6px;
        font-size: 13px;
        font-weight: 600;
        color: #1d2327;
    }
    
    .field-input,
    .field-textarea,
    .field-select {
        width: 100%;
        padding: 10px 14px;
        font-size: 13px;
        border: 1px solid #c3c4c7;
        border-radius: 6px;
        background: white;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    
    .field-input:focus,
    .field-textarea:focus,
    .field-select:focus {
        border-color: #2271b1;
        outline: none;
        box-shadow: 0 0 0 2px rgba(34,113,177,0.1);
    }
    
    .field-textarea {
        min-height: 100px;
        resize: vertical;
        font-family: Consolas, Monaco, monospace;
    }
    
    .field-help {
        display: block;
        margin-top: 6px;
        font-size: 11px;
        color: #646970;
        line-height: 1.5;
        background: #f8f9fa;
        padding: 8px 10px;
        border-radius: 4px;
        border-left: 3px solid #2271b1;
    }
    
    .preview-section {
        margin-top: 24px;
        width: 100%;
        position: relative;
        z-index: 1;
    }
    
    .preview-card {
        background: #ffffff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }
    
    .preview-actions {
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 20px;
        padding-bottom: 16px;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .aip-source-wrapper .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 16px;
        min-height: 40px;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        border: 1px solid transparent;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        line-height: 1;
        vertical-align: middle;
    }
    
    .aip-source-wrapper .btn:focus {
        outline: 2px solid #2271b1;
        outline-offset: 2px;
    }
    
    .aip-source-wrapper .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .aip-source-wrapper .btn--primary {
        background: #2271b1;
        border-color: #2271b1;
        color: white;
    }
    
    .aip-source-wrapper .btn--primary:hover:not(:disabled) {
        background: #135e96;
        border-color: #135e96;
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(34,113,177,0.3);
    }
    
    .aip-source-wrapper .btn--secondary {
        background: #f6f7f7;
        border-color: #c3c4c7;
        color: #2c3338;
    }
    
    .aip-source-wrapper .btn--secondary:hover:not(:disabled) {
        background: #e9e9ea;
        border-color: #8c8f94;
        color: #2c3338;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0,0,0,0.15);
    }
    
    .aip-source-wrapper .btn--ai {
        background: #7b1fa2;
        border-color: #7b1fa2;
        color: white;
    }
    
    .aip-source-wrapper .btn--ai:hover:not(:disabled) {
        background: #6a1b9a;
        border-color: #6a1b9a;
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(123,31,162,0.3);
    }
    
    .aip-source-wrapper .btn--sm {
        padding: 8px 12px;
        min-height: 32px;
        font-size: 11px;
    }
    
    /* Dashicon alignment in buttons */
    .aip-source-wrapper .btn .dashicons {
        font-size: inherit;
        line-height: 1;
        vertical-align: middle;
        margin: 0;
        width: auto;
        height: auto;
    }
    
    .aip-source-wrapper .btn--sm .dashicons {
        font-size: 12px;
    }
    
    .aip-source-wrapper .spinner {
        display: inline-block;
        width: 18px;
        height: 18px;
        border: 2px solid #e0e0e0;
        border-radius: 50%;
        border-top-color: #2271b1;
        animation: spin 1s linear infinite;
        vertical-align: middle;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    .aip-source-wrapper .hidden { 
        display: none !important; 
    }
    
    .item-card {
        background: #ffffff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 16px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        transition: all 0.2s ease;
    }
    
    .item-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-1px);
    }
    
    .item-header {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 12px;
    }
    
    .item-content {
        flex: 1;
    }
    
    .item-title {
        font-size: 14px;
        font-weight: 600;
        color: #1d2327;
        margin: 0 0 8px 0;
        line-height: 1.4;
    }
    
    .item-meta {
        font-size: 11px;
        color: #8c8f94;
        margin-bottom: 8px;
    }
    
    .item-excerpt {
        font-size: 12px;
        color: #50575e;
        line-height: 1.5;
        margin: 0;
    }
    
    .item-image {
        width: 80px;
        height: 80px;
        border-radius: 6px;
        object-fit: cover;
        border: 1px solid #e0e0e0;
    }
    
    .item-actions {
        display: flex;
        gap: 8px;
        align-items: center;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #f0f0f0;
    }
    
    .ai-prompt-selector {
        background: #f8f9fa;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        padding: 12px;
        margin-top: 12px;
        display: none;
    }
    
    .ai-prompt-selector.visible {
        display: block;
        animation: slideDown 0.3s ease;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .ai-prompt-selector label {
        display: block;
        margin-bottom: 8px;
        font-size: 12px;
        font-weight: 600;
        color: #1d2327;
    }
    
    .ai-prompt-selector select {
        width: 100%;
        padding: 8px 12px;
        font-size: 12px;
        border: 1px solid #c3c4c7;
        border-radius: 4px;
        background: white;
        margin-bottom: 10px;
    }
    
    .ai-prompt-actions {
        display: flex;
        gap: 8px;
        align-items: center;
    }
    
    /* Simple clearfix without affecting WordPress layout */
    .aip-source-wrapper::after {
        content: "";
        display: table;
        clear: both;
    }
    
    @media (max-width: 768px) {
        .aip-source-wrapper .source-layout {
            display: block;
        }
        
        .aip-source-wrapper .source-layout > div {
            display: block;
            margin-bottom: 16px;
        }
        
        .aip-source-wrapper .source-types-container {
            width: 100%;
        }
        
        .aip-source-wrapper .source-types-grid {
            grid-template-columns: repeat(3, 1fr);
        }
        
        .aip-source-wrapper .item-header {
            flex-direction: column;
            gap: 12px;
        }
        
        .aip-source-wrapper .item-image {
            width: 100%;
            height: 120px;
        }
    }
    </style>
    
    <div class="aip-source-wrapper">
        <div class="source-layout">
            <!-- Left Column: Source Types -->
            <div class="source-types-container">
            <h3 class="source-types-title"><?php function_exists('_e') ? _e('Source Type', 'ai-power') : print('Source Type'); ?></h3>
            <div class="source-types-grid">
                <?php foreach ($source_types as $key => $label): 
                    $is_selected = ($type === $key);
                ?>
                    <div class="source-type-option <?php echo $is_selected ? 'selected' : ''; ?>" 
                         data-source-type="<?php echo esc_attr($key); ?>"
                         title="<?php echo esc_attr($label); ?>">
                        <span class="source-type-icon icon-<?php echo esc_attr($key); ?>"></span>
                        <span class="source-type-label"><?php echo esc_html($label); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" id="ci9aip_source_type" name="ci9aip_source_type" value="<?php echo esc_attr($type); ?>" />
        </div>
        
        <!-- Right Column: Configuration Fields -->
        <div class="config-fields">

            <div class="field-group" data-field="query">
                <label for="ci9aip_source_query" class="field-label"><?php function_exists('_e') ? _e('Keyword / Hashtag / Term', 'ai-power') : print('Keyword / Hashtag / Term'); ?></label>
                <input type="text" id="ci9aip_source_query" name="ci9aip_source_query" value="<?php echo esc_attr($query); ?>" class="field-input" />
            </div>

            <div class="field-group" data-field="url">
                <label for="ci9aip_source_url" class="field-label"><?php function_exists('_e') ? _e('Source URL(s)', 'ai-power') : print('Source URL(s)'); ?></label>
            <?php if ($type === 'rss'): ?>
                <textarea id="ci9aip_source_url" name="ci9aip_source_url" rows="6" class="field-textarea" placeholder="https://feeds.bbci.co.uk/news/world/rss.xml&#10;https://feeds.nbcnews.com/nbcnews/public/news-feed&#10;https://www.cnbc.com/id/100727362/device/rss/rss.html"><?php echo function_exists('esc_textarea') ? esc_textarea($url) : htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?></textarea>
                <small class="field-help">
                    <strong>Formato:</strong> Insira uma URL por linha. O sistema detectará automaticamente o separador.<br>
                    <strong>Exemplo:</strong><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://feeds.bbci.co.uk/news/world/rss.xml</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://feeds.nbcnews.com/nbcnews/public/news-feed</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.cnbc.com/id/100727362/device/rss/rss.html</code>
                </small>

            <?php elseif ($type === 'reddit'): ?>
                <input type="url" id="ci9aip_source_url" name="ci9aip_source_url" value="<?php echo function_exists('esc_url') ? esc_url($url) : htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" style="width:100%;" placeholder="https://www.reddit.com/r/subreddit" />
                <small style="display:block;margin-top:5px;color:#666;">
                    <strong>Formato:</strong> URL de um subreddit ou usuário do Reddit.<br>
                    <strong>Exemplos:</strong><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.reddit.com/r/BeAmazed</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.reddit.com/r/wordpress</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.reddit.com/u/username</code><br>
                    <strong>Nota:</strong> O sistema automaticamente converte para RSS feed (.rss).
                </small>
                <div id="reddit-url-validation" style="display:none;margin-top:5px;padding:8px;border-radius:4px;"></div>

            <?php elseif ($type === 'youtube'): ?>
                <input type="url" id="ci9aip_source_url" name="ci9aip_source_url" value="<?php echo function_exists('esc_url') ? esc_url($url) : htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" style="width:100%;" placeholder="https://www.youtube.com/@username" />
                <small style="display:block;margin-top:5px;color:#666;">
                    <strong>Formato:</strong> URL de um canal do YouTube.<br>
                    <strong>Exemplos:</strong><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.youtube.com/@rodrigohyper</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.youtube.com/channel/UCzHi44y4DFHD1Q9aA4hvuEA</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.youtube.com/c/username</code><br>
                    <strong>Nota:</strong> O sistema automaticamente extrai o ID do canal e converte para RSS feed.
                </small>
                <div id="youtube-url-validation" style="display:none;margin-top:5px;padding:8px;border-radius:4px;"></div>

            <?php elseif ($type === 'vimeo'): ?>
                <input type="url" id="ci9aip_source_url" name="ci9aip_source_url" value="<?php echo function_exists('esc_url') ? esc_url($url) : htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" style="width:100%;" placeholder="https://vimeo.com/username" />
                <small style="display:block;margin-top:5px;color:#666;">
                    <strong>Formato:</strong> URL de um canal do Vimeo.<br>
                    <strong>Exemplos:</strong><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://vimeo.com/artmanstudio</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://vimeo.com/username</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://vimeo.com/channel-name</code><br>
                    <strong>Nota:</strong> O sistema automaticamente converte para RSS feed (/videos/rss).
                </small>
                <div id="vimeo-url-validation" style="display:none;margin-top:5px;padding:8px;border-radius:4px;"></div>

            <?php elseif ($type === 'dailymotion'): ?>
                <input type="url" id="ci9aip_source_url" name="ci9aip_source_url" value="<?php echo function_exists('esc_url') ? esc_url($url) : htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" style="width:100%;" placeholder="https://www.dailymotion.com/user/USERNAME" />
                <small style="display:block;margin-top:5px;color:#666;">
                    <strong>Formato:</strong> URL de um usuário/canal do Dailymotion.<br>
                    <strong>Exemplos:</strong><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.dailymotion.com/user/USERNAME</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.dailymotion.com/CHANNEL</code><br>
                    <strong>Nota:</strong> O sistema detecta automaticamente o RSS do canal.
                </small>
                <div id="dailymotion-url-validation" style="display:none;margin-top:5px;padding:8px;border-radius:4px;"></div>

            <?php elseif ($type === 'flickr'): ?>
                <input type="url" id="ci9aip_source_url" name="ci9aip_source_url" value="<?php echo function_exists('esc_url') ? esc_url($url) : htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" style="width:100%;" placeholder="https://www.flickr.com/photos/USERNAME" />
                <small style="display:block;margin-top:5px;color:#666;">
                    <strong>Formato:</strong> URL de fotos/pessoas do Flickr.<br>
                    <strong>Exemplos:</strong><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.flickr.com/photos/USERNAME</code><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://www.flickr.com/people/USERNAME</code><br>
                    <strong>Nota:</strong> O sistema converte para o feed do usuário automaticamente.
                </small>
                <div id="flickr-url-validation" style="display:none;margin-top:5px;padding:8px;border-radius:4px;"></div>

            <?php elseif ($type === 'soundcloud'): ?>
                <input type="url" id="ci9aip_source_url" name="ci9aip_source_url" value="<?php echo function_exists('esc_url') ? esc_url($url) : htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" style="width:100%;" placeholder="https://soundcloud.com/USERNAME" />
                <small style="display:block;margin-top:5px;color:#666;">
                    <strong>Formato:</strong> URL de perfil do SoundCloud.<br>
                    <strong>Exemplos:</strong><br>
                    <code style="background:#f0f0f0;padding:2px 4px;border-radius:3px;">https://soundcloud.com/USERNAME</code><br>
                    <strong>Nota:</strong> O sistema descobre automaticamente o RSS (via tag rel=alternate ou heurísticas).
                </small>
                <div id="soundcloud-url-validation" style="display:none;margin-top:5px;padding:8px;border-radius:4px;"></div>

            <?php else: ?>
                <input type="url" id="ci9aip_source_url" name="ci9aip_source_url" value="<?php echo function_exists('esc_url') ? esc_url($url) : htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" class="field-input" />
            <?php endif; ?>
                </div>

                <div class="field-group" data-field="max_items">
                    <label for="ci9aip_source_max_items" class="field-label"><?php function_exists('_e') ? _e('Maximum items per URL', 'ai-power') : print('Maximum items per URL'); ?></label>
                    <input type="number" id="ci9aip_source_max_items" name="ci9aip_source_max_items" value="<?php echo function_exists('esc_attr') ? esc_attr($max_items) : htmlspecialchars($max_items, ENT_QUOTES, 'UTF-8'); ?>" min="1" max="100" class="field-input" placeholder="10" />
                    <small class="field-help">
                        <strong><?php function_exists('_e') ? _e('URL Limit:', 'ai-power') : print('URL Limit:'); ?></strong> <?php function_exists('_e') ? _e('Maximum number of items to process from each individual URL.', 'ai-power') : print('Maximum number of items to process from each individual URL.'); ?><br>
                        <strong><?php function_exists('_e') ? _e('Example:', 'ai-power') : print('Example:'); ?></strong> <?php function_exists('_e') ? _e('If set to 10, each RSS feed will return at most 10 items.', 'ai-power') : print('If set to 10, each RSS feed will return at most 10 items.'); ?><br>
                        <strong><?php function_exists('_e') ? _e('Useful for:', 'ai-power') : print('Useful for:'); ?></strong> <?php function_exists('_e') ? _e('Control AI tokens and avoid content overload.', 'ai-power') : print('Control AI tokens and avoid content overload.'); ?>
            </small>
                </div>

                <div class="field-group" data-field="selector">
                    <label for="ci9aip_source_selector" class="field-label"><?php function_exists('_e') ? _e('CSS Selector (for scraper)', 'ai-power') : print('CSS Selector (for scraper)'); ?></label>
                    <input type="text" id="ci9aip_source_selector" name="ci9aip_source_selector" value="<?php echo function_exists('esc_attr') ? esc_attr($selector) : htmlspecialchars($selector, ENT_QUOTES, 'UTF-8'); ?>" class="field-input" placeholder="<?php function_exists('esc_attr_e') ? esc_attr_e('Ex: .article-content, #main .entry', 'ai-power') : print(htmlspecialchars('Ex: .article-content, #main .entry', ENT_QUOTES, 'UTF-8')); ?>" />
                </div>

                <div class="field-group" data-field="region">
                    <label for="ci9aip_source_region" class="field-label"><?php function_exists('_e') ? _e('Country/Region', 'ai-power') : print('Country/Region'); ?></label>
                    <input type="text" id="ci9aip_source_region" name="ci9aip_source_region" value="<?php echo function_exists('esc_attr') ? esc_attr($region) : htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); ?>" class="field-input" placeholder="<?php function_exists('esc_attr_e') ? esc_attr_e('Ex: US, BR', 'ai-power') : print(htmlspecialchars('Ex: US, BR', ENT_QUOTES, 'UTF-8')); ?>" />
                </div>

                <div class="field-group" data-field="language">
                    <label for="ci9aip_source_language" class="field-label"><?php function_exists('_e') ? _e('Language', 'ai-power') : print('Language'); ?></label>
                    <input type="text" id="ci9aip_source_language" name="ci9aip_source_language" value="<?php echo function_exists('esc_attr') ? esc_attr($language) : htmlspecialchars($language, ENT_QUOTES, 'UTF-8'); ?>" class="field-input" placeholder="<?php function_exists('esc_attr_e') ? esc_attr_e('Ex: en, pt', 'ai-power') : print(htmlspecialchars('Ex: en, pt', ENT_QUOTES, 'UTF-8')); ?>" />
                </div>

                <div class="field-group" data-field="category">
                    <label for="ci9aip_source_category" class="field-label"><?php function_exists('_e') ? _e('Category (from source)', 'ai-power') : print('Category (from source)'); ?></label>
                    <input type="text" id="ci9aip_source_category" name="ci9aip_source_category" value="<?php echo function_exists('esc_attr') ? esc_attr($category) : htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>" class="field-input" />
                </div>

                <div class="field-group" data-field="freshness">
                    <label for="ci9aip_source_freshness" class="field-label"><?php function_exists('_e') ? _e('Freshness', 'ai-power') : print('Freshness'); ?></label>
                    <select id="ci9aip_source_freshness" name="ci9aip_source_freshness" class="field-select">
                <?php foreach ($freshness_opts as $key => $label): ?>
                    <option value="<?php echo function_exists('esc_attr') ? esc_attr($key) : htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" <?php function_exists('selected') ? selected($freshness, $key) : ($freshness == $key ? 'selected' : ''); ?>><?php echo function_exists('esc_html') ? esc_html($label) : htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
                </div>

        



        <!-- Cron scheduling moved to AI Prompts -->




        <!-- AI configuration removed - now handled in AI Prompts -->
        
            </div>
            
        </div>
        </div>
        
        <!-- Preview Section -->
        <div class="preview-section">
            <div class="preview-card">
                <div class="preview-actions">
                    <button type="button" id="ci9aip-source-preview-btn" class="btn btn--primary">
                        <span class="dashicons dashicons-controls-play"></span>
                        <?php function_exists('_e') ? _e('Execute Now', 'ai-power') : print('Execute Now'); ?>
                    </button>
                    <span id="ci9aip-source-preview-spinner" class="spinner hidden"></span>
                </div>
                <div id="ci9aip-source-preview-results"></div>
            </div>
        </div>
    </div>

    <script>
    (function(){
        // Initialize source type selection
        const sourceCards = document.querySelectorAll('.source-type-option');
        sourceCards.forEach(card => {
            card.addEventListener('click', function() {
                // Remove selected class from all cards
                sourceCards.forEach(c => c.classList.remove('selected'));
                // Add selected class to clicked card
                this.classList.add('selected');
                // Update hidden input
                const value = this.getAttribute('data-source-type');
                document.getElementById('ci9aip_source_type').value = value;
                toggle(); // Call existing toggle function
            });
        });
        
        const typeSel = document.getElementById('ci9aip_source_type');
        const field = (name) => document.querySelector(`[data-field="${name}"]`);
        // AI mode selection removed - now handled in AI Prompts
        function toggle() {
            const t = typeSel.value;
            const show = (el, yes) => { if (el) el.style.display = yes ? '' : 'none'; };

            const isNews = (t === 'google_news' || t === 'bing_news');
            const isScraper = (t === 'page');
            const isUrlBased = ['rss','page','reddit','flickr','youtube','vimeo','dailymotion','soundcloud','itunes'].includes(t);
            const isQueryBased = ['google_news','bing_news','twitter','itunes','google_trends','reddit_search'].includes(t);

            show(field('selector'), isScraper);
            show(field('region'), isNews || t === 'google_trends');
            show(field('language'), isNews);
            show(field('category'), isNews);
            show(field('freshness'), isNews || t === 'bing_news');
            show(field('url'), isUrlBased);
            show(field('max_items'), isUrlBased || isQueryBased);
            show(field('query'), isQueryBased);
        }
        typeSel && typeSel.addEventListener('change', toggle);
        document.addEventListener('DOMContentLoaded', toggle);
        toggle();

        // Preview handler
        const btn = document.getElementById('ci9aip-source-preview-btn');
        const spinner = document.getElementById('ci9aip-source-preview-spinner');
        const results = document.getElementById('ci9aip-source-preview-results');


        // Preview handler
        if (btn) {
            btn.addEventListener('click', function(){
                spinner.classList.add('is-active');
                spinner.style.display = 'inline-block';
                btn.disabled = true;
                results.innerHTML = '';

                const form = btn.closest('form');
                const formData = new FormData(form);
                formData.append('action', 'ci9aip_preview_source');
                formData.append('post_id', '<?php echo (int)$post->ID; ?>');
                formData.append('_wpnonce', '<?php echo function_exists('wp_create_nonce') ? wp_create_nonce('ci9aip_preview_source') : ''; ?>');
                // AI mode removed - sources only collect data

                fetch(ajaxurl, { method: 'POST', body: formData })
                    .then(r => {
                        if (!r.ok) throw new Error(`HTTP Error: ${r.status} ${r.statusText}`);
                        const ct = r.headers.get('content-type');
                        if (!ct || !ct.includes('application/json')) throw new Error('Response is not valid JSON. Check for PHP errors.');
                        return r.json();
                    })
                    .then(data => {
                        if (!data || !data.success) throw new Error(data && data.message ? data.message : 'Unknown error');
                        const items = Array.isArray(data.data) ? data.data : [];
                        if (items.length === 0) { results.innerHTML = '<p class="aip-text--muted">No items returned.</p>'; return; }

                        // Stats header, se existir
                        const stats = items.find(it => it.is_stats && it.statistics);
                        let html = '';
                        if (stats) {
                            const s = stats.statistics;
                            html += `
                                <div style="margin-bottom:15px;padding:15px;background:#e7f3ff;border:1px solid #0073aa;border-radius:6px;">
                                    <h4 style="margin:0 0 12px 0;color:#0073aa;">📊 Processing Statistics</h4>
                                    <div style="font-size:14px;color:#0073aa;line-height:1.5;">
                                        <p style="margin:0 0 10px 0;"><strong>Processed feeds:</strong> ${(s.successful_feeds||0)}/${(s.total_feeds||0)} successfully, ${(s.valid_items||0)} valid items found</p>
                                    </div>
                                </div>`;
                        }

                        // Render items with action buttons
                        html += items.map((it, index) => {
                            if (it.is_stats) return '';
                            if (it.is_error) {
                                return `<div class=\"aip-card\" style=\"border-left:4px solid #dc3232;\"><div class=\"notice notice-error\"><p>${it.title||'Error'}: ${it.content||''}</p></div></div>`;
                            }
                            
                            // Show raw data for debugging and verification
                            const rawDataFields = [];
                            if (it.title) rawDataFields.push(`<strong>Title:</strong> ${it.title}`);
                            if (it.url) rawDataFields.push(`<strong>URL:</strong> <a href="${it.url}" target="_blank">${it.url}</a>`);
                            if (it.date) rawDataFields.push(`<strong>Date:</strong> ${it.date}`);
                            if (it.author) rawDataFields.push(`<strong>Author:</strong> ${it.author}`);
                            if (it.category) rawDataFields.push(`<strong>Category:</strong> ${it.category}`);
                            if (it.source_type) rawDataFields.push(`<strong>Source Type:</strong> ${it.source_type}`);
                            if (it.content) rawDataFields.push(`<strong>Content Preview:</strong> ${it.content.substring(0, 200)}${it.content.length > 200 ? '...' : ''}`);
                            if (it.excerpt) rawDataFields.push(`<strong>Excerpt:</strong> ${it.excerpt}`);
                            
                            const fieldsList = rawDataFields.length > 0 ? rawDataFields.join('<br>') : 'No data available';
                            const imageHtml = it.image_url ? `<img src="${it.image_url}" style="width:80px;height:60px;object-fit:cover;border:1px solid #ddd;border-radius:4px;margin-left:15px;float:right;" alt="Thumbnail" onerror="this.style.display='none'"/>` : '';
                            
                            const itemData = JSON.stringify(it).replace(/"/g, '&quot;');
                            
                            return `
                                <div class=\"item-card\" data-item-index=\"${index}\">
                                    <div class=\"item-header\">
                                        <div class=\"item-content\">
                                            <h4 class="item-title">${it.title || '<?php echo function_exists('_e') ? _e('Untitled Item', 'ai-power') : print('Untitled Item'); ?>'}</h4>
                                            <div class="item-meta">
                                                <strong><?php echo function_exists('_e') ? _e('Source Type:', 'ai-power') : print('Source Type:'); ?></strong> ${it.source_type || 'N/A'} | 
                                                <strong><?php echo function_exists('_e') ? _e('Date:', 'ai-power') : print('Date:'); ?></strong> ${it.date || 'N/A'}
                                            </div>
                                            <p class="item-excerpt">${it.excerpt || it.content ? (it.excerpt || it.content).substring(0, 200) + '...' : '<?php echo function_exists('_e') ? _e('No content preview available', 'ai-power') : print('No content preview available'); ?>'}</p>
                                        </div>
                                        ${it.image_url ? `<img src=\"${it.image_url}\" class=\"item-image\" alt=\"\" onerror=\"this.style.display='none'\" />` : ''}
                                    </div>
                                    <div class=\"item-actions\">
                                        <button type=\"button\" class=\"btn btn--secondary btn--sm aip-create-direct\" data-item-data=\"${itemData}\">
                                            <span class=\"dashicons dashicons-edit\" style=\"font-size: 12px;\"></span> <?php _e('Create this post', 'ai-power'); ?>
                                        </button>
                                        <button type=\"button\" class=\"btn btn--ai btn--sm aip-create-with-ai\" data-item-data=\"${itemData}\">
                                            <span class=\"dashicons dashicons-superhero\" style=\"font-size: 12px;\"></span> <?php function_exists('_e') ? _e('Create this post with AI', 'ai-power') : print('Create this post with AI'); ?>
                                        </button>
                                        <div class=\"aip-item-status\"></div>
                                    </div>
                                    <div class=\"ai-prompt-selector\">
                                        <label><?php function_exists('_e') ? _e('Select AI Prompt:', 'ai-power') : print('Select AI Prompt:'); ?></label>
                                        <select class=\"aip-prompt-select\">
                                            <option value=""><?php function_exists('_e') ? _e('-- Select an AI Prompt --', 'ai-power') : print('-- Select an AI Prompt --'); ?></option>
                                            <?php foreach ($ai_prompts as $prompt_id): 
                                                $prompt_post = get_post($prompt_id);
                                                if ($prompt_post):
                                            ?>
                                                <option value="<?php echo function_exists('esc_attr') ? esc_attr($prompt_id) : htmlspecialchars($prompt_id, ENT_QUOTES, 'UTF-8'); ?>"><?php echo function_exists('esc_html') ? esc_html($prompt_post->post_title) : htmlspecialchars($prompt_post->post_title, ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endif; endforeach; ?>
                                        </select>
                                        <div class=\"ai-prompt-actions\">
                                            <button type=\"button\" class=\"btn btn--ai btn--sm ci9aip-confirm-ai-creation\">
                                                <span class=\"dashicons dashicons-yes-alt\" style=\"font-size: 12px;\"></span> <?php function_exists('_e') ? _e('Create with selected AI Prompt', 'ai-power') : print('Create with selected AI Prompt'); ?>
                                            </button>
                                            <button type=\"button\" class=\"btn btn--secondary btn--sm ci9aip-cancel-ai-creation\">
                                                <?php function_exists('_e') ? _e('Cancel', 'ai-power') : print('Cancel'); ?>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join('');

                        results.innerHTML = html;
                        
                        // Add event listeners for action buttons
                        setupActionButtons();
                        /*
                        results.querySelectorAll('.ci9aip-create-from-preview').forEach(b => {
                            b.addEventListener('click', function(e){
                                e.preventDefault();
                                const card = this.closest('.item-card');
                                const spinnerEl = card.querySelector('.ci9aip-inline-spinner');
                                const actionsEl = card.querySelector('.ci9aip-actions');
                                const ta = card.querySelector('.ci9aip-preview-json');
                                const payload = ta ? ta.value : '';

                                const fd = new FormData();
                                fd.append('action', 'ci9aip_create_post_from_preview');
                                fd.append('post_id', '<?php echo (int)$post->ID; ?>');
                                fd.append('_wpnonce', '<?php echo wp_create_nonce('ci9aip_create_post_from_preview'); ?>');
                                fd.append('preview_json', payload);

                                const originalText = this.textContent;
                                this.disabled = true;
                                if (spinnerEl) { spinnerEl.style.display = 'inline-block'; spinnerEl.classList.add('is-active'); }
                                this.textContent = 'Criando...';

                                fetch(ajaxurl, { method: 'POST', body: fd })
                                  .then(r => { if (!r.ok) throw new Error(`HTTP Error: ${r.status}`); return r.json(); })
                                  .then(d => {
                                      if (!d || !d.success) throw new Error(d && d.message ? d.message : 'Unknown error');
                                      const p = d.data && d.data.posts && d.data.posts[0] ? d.data.posts[0] : null;
                                                                              const links = p ? `<a href="${p.edit_url}" target="_blank" class="button button-secondary">✏️ Edit</a> <a href="${p.view_url}" target="_blank" class="button">👁️ View</a>` : '';
                                        // Hide button and show links in the card itself
                                        if (actionsEl) {
                                            actionsEl.innerHTML = links || '<span class="aip-text--muted">Post created.</span>';
                                        }
                                      results.insertAdjacentHTML('afterbegin', `<div class="notice notice-success is-dismissible"><p>✅ Post created successfully!</p></div>`);
                                  })
                                  .catch(err => { results.insertAdjacentHTML('afterbegin', `<div class="notice notice-error"><p>${err.message}</p></div>`); })
                                  .finally(()=>{ if (spinnerEl) { spinnerEl.classList.remove('is-active'); spinnerEl.style.display = 'none'; } });
                            });
                        });
                        */
                    })
                    .catch(err => {
                        results.innerHTML = `<div class="notice notice-error"><p>${err.message}</p></div>`;
                    })
                    .finally(() => {
                        spinner.classList.remove('is-active');
                        spinner.style.display = 'none';
                        btn.disabled = false;
                    });
            }, { once: false });
        }
        
        // Function to setup action buttons for each item
        function setupActionButtons() {
            // Direct post creation buttons
            document.querySelectorAll('.aip-create-direct').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const itemData = JSON.parse(this.getAttribute('data-item-data').replace(/&quot;/g, '"'));
                    const card = this.closest('.item-card');
                    const spinner = card.querySelector('.ci9aip-item-spinner');
                    const status = card.querySelector('.aip-item-status');
                    
                    createDirectPost(itemData, card, spinner, status, this);
                });
            });
            
            // AI post creation buttons
            document.querySelectorAll('.aip-create-with-ai').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const card = this.closest('.item-card');
                    const selector = card.querySelector('.ai-prompt-selector');
                    
                    // Show AI prompt selector
                    if (!selector.classList.contains('visible')) {
                        selector.classList.add('visible');
                        this.innerHTML = '<span class=\"dashicons dashicons-superhero\" style=\"font-size: 12px;\"></span> <?php function_exists('_e') ? _e('Hide AI options', 'ai-power') : print('Hide AI options'); ?>';
                    } else {
                        selector.classList.remove('visible');
                        this.innerHTML = '<span class=\"dashicons dashicons-superhero\" style=\"font-size: 12px;\"></span> <?php function_exists('_e') ? _e('Create this post with AI', 'ai-power') : print('Create this post with AI'); ?>';
                    }
                });
            });
            
            // AI prompt confirmation buttons
            document.querySelectorAll('.ci9aip-confirm-ai-creation').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const card = this.closest('.item-card');
                    const promptSelect = card.querySelector('.aip-prompt-select');
                    const promptId = promptSelect.value;
                    
                    if (!promptId) {
                        alert('<?php function_exists('_e') ? _e('Please select an AI Prompt first.', 'ai-power') : print('Please select an AI Prompt first.'); ?>');
                        return;
                    }
                    
                    const itemData = JSON.parse(card.querySelector('.aip-create-with-ai').getAttribute('data-item-data').replace(/&quot;/g, '"'));
                    const spinner = card.querySelector('.ci9aip-item-spinner');
                    const status = card.querySelector('.aip-item-status');
                    const selector = card.querySelector('.ci9aip-ai-prompt-selector') || card.querySelector('.ai-prompt-selector');
                    
                    if (selector) {
                        selector.style.display = 'none';
                    }
                    createAIPost(itemData, promptId, card, spinner, status, this);
                });
            });
            
            // Cancel AI creation buttons
            document.querySelectorAll('.ci9aip-cancel-ai-creation').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const card = this.closest('.item-card');
                    const selector = card.querySelector('.ai-prompt-selector');
                    const createBtn = card.querySelector('.aip-create-with-ai');
                    
                    if (selector) {
                        selector.classList.remove('visible');
                    }
                    createBtn.innerHTML = '<span class=\"dashicons dashicons-superhero\" style=\"font-size: 12px;\"></span> <?php function_exists('_e') ? _e('Create this post with AI', 'ai-power') : print('Create this post with AI'); ?>';
                });
            });
        }
        
        // Function to create direct post (without AI) - FIXED VERSION
                        function createDirectPost(itemData, card, spinner, status, button) {
                            // Verificações de segurança
                            if (!button || !card) {
                                console.error('Missing required elements for createDirectPost');
                                return;
                            }
                            
                            // Encontrar ou criar status element
                            let statusEl = status;
                            if (!statusEl) {
                                statusEl = card.querySelector('.aip-item-status');
                                if (!statusEl) {
                                    statusEl = document.createElement('div');
                                    statusEl.className = 'aip-item-status';
                                    card.appendChild(statusEl);
                                }
                            }
                            
                            // Verificar se ci9aip está disponível
                            if (typeof window.ci9aip !== 'undefined' && window.ci9aip.DesignSystem) {
                                // Use design system for loading state
                                ci9aip.DesignSystem.Button.setLoading(button, true, '<?php function_exists('_e') ? _e('Creating...', 'ai-power') : print('Creating...'); ?>');
                                
                                // Use design system AJAX utility
                                ci9aip.DesignSystem.Ajax.request({
                                    action: 'ci9aip_create_direct_post',
                                    data: {
                                        source_id: '<?php echo (int)$post->ID; ?>',
                                        item_data: JSON.stringify(itemData),
                                        _wpnonce: '<?php echo wp_create_nonce('ci9aip_create_direct_post'); ?>'
                                    },
                                    button: button,
                                    target: card,
                                    loadingText: '<?php function_exists('_e') ? _e('Creating post...', 'ai-power') : print('Creating post...'); ?>',
                                    onSuccess: function(data) {
                                        statusEl.innerHTML = '<div style="color: #0f5132; background: #d1e7dd; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">✅ Post created! <a href="' + data.edit_url + '" target="_blank" style="color: inherit; font-weight: 600;">Edit</a> | <a href="' + data.view_url + '" target="_blank" style="color: inherit; font-weight: 600;">View</a></div>';
                                        
                                        // Hide action buttons
                                        card.querySelectorAll('button').forEach(btn => {
                                            btn.style.display = 'none';
                                        });
                                    },
                                    onError: function(error) {
                                        statusEl.innerHTML = '<div style="color: #721c24; background: #f8d7da; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">❌ ' + error.message + '</div>';
                                    }
                                });
                            } else {
                                // Fallback sem design system
                                const originalText = button.textContent;
                                button.disabled = true;
                                button.innerHTML = '<span style="animation: spin 1s linear infinite; display: inline-block;">⟳</span> <?php function_exists('_e') ? _e('Creating...', 'ai-power') : print('Creating...'); ?>';
                                
                                // Make AJAX request
                                const formData = new FormData();
                                formData.append('action', 'ci9aip_create_direct_post');
                                formData.append('source_id', '<?php echo (int)$post->ID; ?>');
                                formData.append('item_data', JSON.stringify(itemData));
                                formData.append('_wpnonce', '<?php echo wp_create_nonce('ci9aip_create_direct_post'); ?>');
                                
                                fetch(ajaxurl, {
                                    method: 'POST',
                                    body: formData
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        statusEl.innerHTML = '<div style="color: #0f5132; background: #d1e7dd; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">✅ Post created! <a href="' + data.data.edit_url + '" target="_blank" style="color: inherit; font-weight: 600;">Edit</a> | <a href="' + data.data.view_url + '" target="_blank" style="color: inherit; font-weight: 600;">View</a></div>';
                                        card.querySelectorAll('button').forEach(btn => btn.style.display = 'none');
                                    } else {
                                        statusEl.innerHTML = '<div style="color: #721c24; background: #f8d7da; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">❌ ' + (data.data.message || 'Error creating post') + '</div>';
                                    }
                                })
                                .catch(error => {
                                    statusEl.innerHTML = '<div style="color: #721c24; background: #f8d7da; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">❌ ' + error.message + '</div>';
                                })
                                .finally(() => {
                                    button.disabled = false;
                                    button.innerHTML = originalText;
                                });
                            }
                        }
        
        // Function to create AI post - FIXED VERSION
                        function createAIPost(itemData, promptId, card, spinner, status, button) {
                            // Verificações de segurança
                            if (!button || !card || !promptId) {
                                console.error('Missing required elements for createAIPost');
                                return;
                            }
                            
                            // Encontrar ou criar status element
                            let statusEl = status;
                            if (!statusEl) {
                                statusEl = card.querySelector('.aip-item-status');
                                if (!statusEl) {
                                    statusEl = document.createElement('div');
                                    statusEl.className = 'aip-item-status';
                                    card.appendChild(statusEl);
                                }
                            }
                            
                            // Verificar se ci9aip está disponível
                            if (typeof window.ci9aip !== 'undefined' && window.ci9aip.DesignSystem) {
                                // Use design system for enhanced processing state
                                ci9aip.DesignSystem.Button.setLoading(button, true, '<?php function_exists('_e') ? _e('Creating with AI...', 'ai-power') : print('Creating with AI...'); ?>');
                                
                                // Use design system AJAX utility
                                ci9aip.DesignSystem.Ajax.request({
                                    action: 'ci9aip_create_ai_post',
                                    data: {
                                        source_id: '<?php echo (int)$post->ID; ?>',
                                        prompt_id: promptId,
                                        item_data: JSON.stringify(itemData),
                                        _wpnonce: '<?php echo wp_create_nonce('ci9aip_create_ai_post'); ?>'
                                    },
                                    button: button,
                                    target: card,
                                    loadingText: '<?php function_exists('_e') ? _e('Processing with AI...', 'ai-power') : print('Processing with AI...'); ?>',
                                    onSuccess: function(data) {
                                        statusEl.innerHTML = '<div style="color: #2e7d32; background: #e8f5e8; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">✨ AI Post created! <a href="' + data.edit_url + '" target="_blank" style="color: inherit; font-weight: 600;">Edit</a> | <a href="' + data.view_url + '" target="_blank" style="color: inherit; font-weight: 600;">View</a></div>';
                                        
                                        // Hide action buttons
                                        card.querySelectorAll('button').forEach(btn => {
                                            btn.style.display = 'none';
                                        });
                                        
                                        // Hide AI prompt selector
                                        const selector = card.querySelector('.ai-prompt-selector');
                                        if (selector) {
                                            selector.classList.remove('visible');
                                        }
                                    },
                                    onError: function(error) {
                                        statusEl.innerHTML = '<div style="color: #721c24; background: #f8d7da; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">❌ ' + error.message + '</div>';
                                    }
                                });
                            } else {
                                // Fallback sem design system
                                const originalText = button.textContent;
                                button.disabled = true;
                                button.innerHTML = '<span style="animation: spin 1s linear infinite; display: inline-block;">⟳</span> <?php function_exists('_e') ? _e('Creating with AI...', 'ai-power') : print('Creating with AI...'); ?>';
                                
                                // Make AJAX request
                                const formData = new FormData();
                                formData.append('action', 'ci9aip_create_ai_post');
                                formData.append('source_id', '<?php echo (int)$post->ID; ?>');
                                formData.append('prompt_id', promptId);
                                formData.append('item_data', JSON.stringify(itemData));
                                formData.append('_wpnonce', '<?php echo wp_create_nonce('ci9aip_create_ai_post'); ?>');
                                
                                fetch(ajaxurl, {
                                    method: 'POST',
                                    body: formData
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        statusEl.innerHTML = '<div style="color: #2e7d32; background: #e8f5e8; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">✨ AI Post created! <a href="' + data.data.edit_url + '" target="_blank" style="color: inherit; font-weight: 600;">Edit</a> | <a href="' + data.data.view_url + '" target="_blank" style="color: inherit; font-weight: 600;">View</a></div>';
                                        card.querySelectorAll('button').forEach(btn => btn.style.display = 'none');
                                        
                                        // Hide AI prompt selector
                                        const selector = card.querySelector('.ai-prompt-selector');
                                        if (selector) {
                                            selector.classList.remove('visible');
                                        }
                                    } else {
                                        statusEl.innerHTML = '<div style="color: #721c24; background: #f8d7da; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">❌ ' + (data.data.message || 'Error creating AI post') + '</div>';
                                    }
                                })
                                .catch(error => {
                                    statusEl.innerHTML = '<div style="color: #721c24; background: #f8d7da; padding: 6px 10px; border-radius: 4px; font-size: 12px; margin-top: 8px;">❌ ' + error.message + '</div>';
                                })
                                .finally(() => {
                                    button.disabled = false;
                                    button.innerHTML = originalText;
                                });
                            }
                        }
        
        // Run functionality removed - sources only collect data
    })();


    // Validação em tempo real para URLs do Reddit
    const redditUrlInput = document.getElementById('ci9aip_source_url');
    const redditValidation = document.getElementById('reddit-url-validation');
    
    if (redditUrlInput && redditValidation) {
        redditUrlInput.addEventListener('input', function() {
            const url = this.value.trim();
            if (url === '') {
                redditValidation.style.display = 'none';
                return;
            }

            // Valida se é uma URL válida do Reddit
            const isValidRedditUrl = validateRedditUrl(url);
            
            if (isValidRedditUrl) {
                redditValidation.style.display = 'block';
                redditValidation.style.background = '#d4edda';
                redditValidation.style.color = '#155724';
                redditValidation.style.border = '1px solid #c3e6cb';
                redditValidation.innerHTML = '✅ URL válida do Reddit. Será convertida automaticamente para RSS feed.';
            } else {
                redditValidation.style.display = 'block';
                redditValidation.style.background = '#f8d7da';
                redditValidation.style.color = '#721c24';
                redditValidation.style.border = '1px solid #f5c6cb';
                redditValidation.innerHTML = '❌ URL inválida do Reddit. Deve ser uma URL válida do Reddit (ex: https://www.reddit.com/r/subreddit)';
            }
        });
    }

    // Validação em tempo real para URLs do YouTube
    const youtubeUrlInput = document.getElementById('ci9aip_source_url');
    const youtubeValidation = document.getElementById('youtube-url-validation');
    
    if (youtubeUrlInput && youtubeValidation) {
        youtubeUrlInput.addEventListener('input', function() {
            const url = this.value.trim();
            if (url === '') {
                youtubeValidation.style.display = 'none';
                return;
            }

            // Valida se é uma URL válida do YouTube
            const isValidYoutubeUrl = validateYoutubeUrl(url);
            
            if (isValidYoutubeUrl) {
                youtubeValidation.style.display = 'block';
                youtubeValidation.style.background = '#d4edda';
                youtubeValidation.style.color = '#155724';
                youtubeValidation.style.border = '1px solid #c3e6cb';
                youtubeValidation.innerHTML = '✅ URL válida do YouTube. O sistema extrairá automaticamente o ID do canal e converterá para RSS feed.';
            } else {
                youtubeValidation.style.display = 'block';
                youtubeValidation.style.background = '#f8d7da';
                youtubeValidation.style.color = '#721c24';
                youtubeValidation.style.border = '1px solid #f5c6cb';
                youtubeValidation.innerHTML = '❌ URL inválida do YouTube. Deve ser uma URL válida de canal do YouTube (ex: https://www.youtube.com/@username)';
            }
        });
    }

    // Validação em tempo real para URLs do Vimeo
    const vimeoUrlInput = document.getElementById('ci9aip_source_url');
    const vimeoValidation = document.getElementById('vimeo-url-validation');
    
    if (vimeoUrlInput && vimeoValidation) {
        vimeoUrlInput.addEventListener('input', function() {
            const url = this.value.trim();
            if (url === '') {
                vimeoValidation.style.display = 'none';
                return;
            }

            // Valida se é uma URL válida do Vimeo
            const isValidVimeoUrl = validateVimeoUrl(url);
            
            if (isValidVimeoUrl) {
                vimeoValidation.style.display = 'block';
                vimeoValidation.style.background = '#d4edda';
                vimeoValidation.style.color = '#155724';
                vimeoValidation.style.border = '1px solid #c3e6cb';
                vimeoValidation.innerHTML = '✅ URL válida do Vimeo. Será convertida automaticamente para RSS feed (/videos/rss).';
            } else {
                vimeoValidation.style.display = 'block';
                vimeoValidation.style.background = '#f8d7da';
                vimeoValidation.style.color = '#721c24';
                vimeoValidation.style.border = '1px solid #f5c6cb';
                vimeoValidation.innerHTML = '❌ URL inválida do Vimeo. Deve ser uma URL válida de canal do Vimeo (ex: https://vimeo.com/username)';
            }
        });
    }

    // Validação em tempo real para URLs do Dailymotion
    const dailymotionUrlInput = document.getElementById('ci9aip_source_url');
    const dailymotionValidation = document.getElementById('dailymotion-url-validation');
    if (dailymotionUrlInput && dailymotionValidation) {
        dailymotionUrlInput.addEventListener('input', function(){
            const url = this.value.trim();
            if (!url) { dailymotionValidation.style.display = 'none'; return; }
            const ok = validateDailymotionUrl(url);
            dailymotionValidation.style.display = 'block';
            if (ok) {
                dailymotionValidation.style.background = '#d4edda';
                dailymotionValidation.style.color = '#155724';
                dailymotionValidation.style.border = '1px solid #c3e6cb';
                dailymotionValidation.innerHTML = '✅ URL válida do Dailymotion. O RSS será detectado automaticamente.';
            } else {
                dailymotionValidation.style.background = '#f8d7da';
                dailymotionValidation.style.color = '#721c24';
                dailymotionValidation.style.border = '1px solid #f5c6cb';
                dailymotionValidation.innerHTML = '❌ URL inválida do Dailymotion. Ex: https://www.dailymotion.com/user/USERNAME';
            }
        });
    }

    // Validação em tempo real para URLs do Flickr
    const flickrUrlInput = document.getElementById('ci9aip_source_url');
    const flickrValidation = document.getElementById('flickr-url-validation');
    if (flickrUrlInput && flickrValidation) {
        flickrUrlInput.addEventListener('input', function(){
            const url = this.value.trim();
            if (!url) { flickrValidation.style.display = 'none'; return; }
            const ok = validateFlickrUrl(url);
            flickrValidation.style.display = 'block';
            if (ok) {
                flickrValidation.style.background = '#d4edda';
                flickrValidation.style.color = '#155724';
                flickrValidation.style.border = '1px solid #c3e6cb';
                flickrValidation.innerHTML = '✅ URL válida do Flickr. O feed será convertido automaticamente.';
            } else {
                flickrValidation.style.background = '#f8d7da';
                flickrValidation.style.color = '#721c24';
                flickrValidation.style.border = '1px solid #f5c6cb';
                flickrValidation.innerHTML = '❌ URL inválida do Flickr. Ex: https://www.flickr.com/photos/USERNAME';
            }
        });
    }

    // Validação em tempo real para URLs do SoundCloud
    const soundcloudUrlInput = document.getElementById('ci9aip_source_url');
    const soundcloudValidation = document.getElementById('soundcloud-url-validation');
    if (soundcloudUrlInput && soundcloudValidation) {
        soundcloudUrlInput.addEventListener('input', function(){
            const url = this.value.trim();
            if (!url) { soundcloudValidation.style.display = 'none'; return; }
            const ok = validateSoundcloudUrl(url);
            soundcloudValidation.style.display = 'block';
            if (ok) {
                soundcloudValidation.style.background = '#d4edda';
                soundcloudValidation.style.color = '#155724';
                soundcloudValidation.style.border = '1px solid #c3e6cb';
                soundcloudValidation.innerHTML = '✅ URL válida do SoundCloud. O RSS será detectado automaticamente.';
            } else {
                soundcloudValidation.style.background = '#f8d7da';
                soundcloudValidation.style.color = '#721c24';
                soundcloudValidation.style.border = '1px solid #f5c6cb';
                soundcloudValidation.innerHTML = '❌ URL inválida do SoundCloud. Ex: https://soundcloud.com/USERNAME';
            }
        });
    }

    function validateRedditUrl(url) {
        try {
            // Verifica se é uma URL válida
            if (!url || url === '') return false;
            
            const urlObj = new URL(url);
            const host = urlObj.hostname.toLowerCase();
            
            // Verifica se é do domínio reddit.com
            if (host !== 'reddit.com' && host !== 'www.reddit.com' && host !== 'old.reddit.com') {
                return false;
            }
            
            // Verifica se tem um path válido
            const path = urlObj.pathname;
            if (!path || path === '/') return false;
            
            // Verifica se o path começa com /r/ (subreddit) ou /u/ (usuário)
            if (path.startsWith('/r/') || path.startsWith('/u/')) {
                return true;
            }
            
            return false;
        } catch (e) {
            return false;
        }
    }

    function validateYoutubeUrl(url) {
        try {
            // Verifica se é uma URL válida
            if (!url || url === '') return false;
            
            const urlObj = new URL(url);
            const host = urlObj.hostname.toLowerCase();
            
            // Verifica se é do domínio youtube.com
            if (host !== 'youtube.com' && host !== 'www.youtube.com' && host !== 'm.youtube.com') {
                return false;
            }
            
            // Verifica se tem um path válido
            const path = urlObj.pathname;
            if (!path || path === '/') return false;
            
            // Verifica se é um canal válido
            if (path.startsWith('/@') || path.startsWith('/channel/') || path.startsWith('/c/')) {
                const identifier = path.split('/')[2]; // Pega o segundo segmento após /
                if (identifier && identifier !== '') {
                    return true;
                }
            }
            
            return false;
        } catch (e) {
            return false;
        }
    }

    function validateVimeoUrl(url) {
        try {
            // Verifica se é uma URL válida
            if (!url || url === '') return false;
            
            const urlObj = new URL(url);
            const host = urlObj.hostname.toLowerCase();
            
            // Verifica se é do domínio vimeo.com
            if (host !== 'vimeo.com' && host !== 'www.vimeo.com') {
                return false;
            }
            
            // Verifica se tem um path válido
            const path = urlObj.pathname;
            if (!path || path === '/') return false;
            
            // Remove barras no início e fim
            const cleanPath = path.replace(/^\/+|\/+$/g, '');
            
            if (!cleanPath) return false;
            
            // Verifica se contém apenas caracteres válidos (alfanuméricos, hífens e underscores)
            if (!/^[a-zA-Z0-9_-]+$/.test(cleanPath)) {
                return false;
            }
            
            return true;
        } catch (e) {
            return false;
        }
    }

    function validateDailymotionUrl(url){
        try {
            const u = new URL(url); const h = u.hostname.toLowerCase();
            if (h !== 'dailymotion.com' && h !== 'www.dailymotion.com') return false;
            return !!u.pathname && u.pathname !== '/';
        } catch(e){ return false; }
    }
    function validateFlickrUrl(url){
        try {
            const u = new URL(url); const h = u.hostname.toLowerCase();
            if (h !== 'flickr.com' && h !== 'www.flickr.com') return false;
            return !!u.pathname && u.pathname !== '/';
        } catch(e){ return false; }
    }
    function validateSoundcloudUrl(url){
        try {
            const u = new URL(url); const h = u.hostname.toLowerCase();
            if (h !== 'soundcloud.com' && h !== 'www.soundcloud.com') return false;
            return !!u.pathname && u.pathname !== '/';
        } catch(e){ return false; }
    }

    jQuery(document).ready(function($) {
        $('.ci9aip-source-type-card').on('click', function() {
            // Remove selected class from all cards
            $('.ci9aip-source-type-card').removeClass('selected');
            
            $(this).addClass('selected');
            
            var sourceType = $(this).data('source-type');
            $('#ci9aip_source_type').val(sourceType);
            
            console.log('Source type changed to:', sourceType);
            
            $('#ci9aip_source_type').trigger('change');
            
            var event = new Event('change', { bubbles: true });
            document.getElementById('ci9aip_source_type').dispatchEvent(event);
        });
    });
    </script>
    <?php
}

add_action('save_post_' . ci9aip_CPT_AI_SOURCE, function($post_id) {
    // Verificar se post_id é válido
    if (!$post_id || !is_numeric($post_id)) return;
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['ci9aip_source_nonce']) || !wp_verify_nonce($_POST['ci9aip_source_nonce'], 'ci9aip_save_source')) return;
    if (!function_exists('current_user_can') || !current_user_can('edit_post', $post_id)) return;

    $map = [
        'ci9aip_source_type',
        'ci9aip_source_query',
        'ci9aip_source_url',
        'ci9aip_source_region',
        'ci9aip_source_language',
        'ci9aip_source_category',
        'ci9aip_source_freshness',
        'ci9aip_source_selector',
        'ci9aip_source_max_items',
    ];

    foreach ($map as $field) {
        if (isset($_POST[$field])) {
            if ($field === 'ci9aip_source_url') {
                $value = wp_unslash($_POST[$field]);
                $value = wp_strip_all_tags($value);
                $value = sanitize_textarea_field($value);
                update_post_meta($post_id, $field, $value);
            } else {
                update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
            }
        }
    }

    update_post_meta($post_id, 'ci9aip_source_selector', sanitize_text_field($_POST['ci9aip_source_selector']));
    update_post_meta($post_id, 'ci9aip_source_max_items', (int) $_POST['ci9aip_source_max_items']);
    update_post_meta($post_id, 'ci9aip_use_source_images', isset($_POST['ci9aip_use_source_images']) ? '1' : '0');
});

// AJAX: preview do source
add_action('wp_ajax_ci9aip_preview_source', function(){
    if (!function_exists('current_user_can') || !current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'Permissão negada'], 403);
    }
    
    if (function_exists('check_ajax_referer')) {
        check_ajax_referer('ci9aip_preview_source');
    }
    
    $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    
    if (!function_exists('get_post')) {
        wp_send_json_error(['message' => 'Função get_post não disponível'], 500);
        return;
    }
    
    $post = get_post($post_id);
    if (!is_object($post) || !isset($post->post_type) || $post->post_type !== ci9aip_CPT_AI_SOURCE) {
        wp_send_json_error(['message' => 'Source inválida'], 400);
    }

    require_once ci9aip_SOURCES_DIR . 'source-manager.php';
    $manager = new ci9aip_Source_Manager();

    $override_keys = [
        'ci9aip_source_type',
        'ci9aip_source_query',
        'ci9aip_source_url',
        'ci9aip_source_region',
        'ci9aip_source_language',
        'ci9aip_source_category',
        'ci9aip_source_freshness',
        'ci9aip_source_selector',
        'ci9aip_source_max_items',
        'ci9aip_force_refresh',
    ];
    $overrides = [];
    foreach ($override_keys as $k) {
        if (isset($_POST[$k])) {
            if ($k === 'ci9aip_source_url') {
                $value = wp_unslash($_POST[$k]);
                $value = wp_strip_all_tags($value);
                $overrides[$k] = sanitize_textarea_field($value);
            } else {
                $overrides[$k] = sanitize_text_field(wp_unslash($_POST[$k]));
            }
        }
    }
    $overrides['ci9aip_source_selector'] = sanitize_text_field($_POST['ci9aip_source_selector']);
    $overrides['ci9aip_source_max_items'] = (int) $_POST['ci9aip_source_max_items'];
    // AI mode removed - handled in AI Prompts now
    $overrides['ci9aip_use_source_images'] = isset($_POST['ci9aip_use_source_images']) ? '1' : '0';

    $filter = function($value, $object_id, $meta_key, $single) use ($post_id, $overrides) {
        if ((int)$object_id !== (int)$post_id) return $value;
        if (!array_key_exists($meta_key, $overrides)) return $value;
        $v = $overrides[$meta_key];
        return $single ? $v : [$v];
    };
    add_filter('get_post_metadata', $filter, 10, 4);
    
    try {
        $items = $manager->preview_source($post);
    } finally {
        // CACHE CLEANUP: Garantir remoção do filtro mesmo em caso de erro
        remove_filter('get_post_metadata', $filter, 10);
    }
    
    if (is_wp_error($items)) {
        wp_send_json_error(['message' => $items->get_error_message()], 400);
    }
    wp_send_json_success($items);
});

// AJAX: Create direct post (without AI)
add_action('wp_ajax_ci9aip_create_direct_post', function(){
    if (!function_exists('current_user_can') || !current_user_can('edit_posts')) {
        wp_send_json_error(['message' => __('Permission denied', 'ai-power')], 403);
    }
    
    if (function_exists('check_ajax_referer')) {
        check_ajax_referer('ci9aip_create_direct_post');
    }
    
    $source_id = isset($_POST['source_id']) ? (int) $_POST['source_id'] : 0;
    $item_data = isset($_POST['item_data']) ? json_decode(wp_unslash($_POST['item_data']), true) : null;
    
    if (!$source_id || !is_array($item_data)) {
        wp_send_json_error(['message' => __('Invalid data provided', 'ai-power')], 400);
    }
    
    if (!function_exists('get_post')) {
        wp_send_json_error(['message' => __('Function get_post not available', 'ai-power')], 500);
        return;
    }
    
    $source_post = get_post($source_id);
    if (!is_object($source_post) || !isset($source_post->post_type) || $source_post->post_type !== ci9aip_CPT_AI_SOURCE) {
        wp_send_json_error(['message' => __('Invalid source', 'ai-power')], 400);
    }
    
    // Create post directly from item data
    $post_data = [
        'post_title' => function_exists('sanitize_text_field') ? sanitize_text_field($item_data['title'] ?? __('Untitled Post', 'ai-power')) : ($item_data['title'] ?? __('Untitled Post', 'ai-power')),
        'post_content' => function_exists('wp_kses_post') ? wp_kses_post($item_data['content'] ?? '') : ($item_data['content'] ?? ''),
        'post_excerpt' => function_exists('sanitize_textarea_field') ? sanitize_textarea_field($item_data['excerpt'] ?? '') : ($item_data['excerpt'] ?? ''),
        'post_status' => 'draft',
        'post_type' => 'post',
        'meta_input' => [
            'ci9aip_source_id' => $source_id,
            'ci9aip_source_url' => function_exists('esc_url_raw') ? esc_url_raw($item_data['url'] ?? '') : ($item_data['url'] ?? ''),
            'ci9aip_source_date' => function_exists('sanitize_text_field') ? sanitize_text_field($item_data['date'] ?? '') : ($item_data['date'] ?? ''),
            'ci9aip_source_author' => function_exists('sanitize_text_field') ? sanitize_text_field($item_data['author'] ?? '') : ($item_data['author'] ?? ''),
            'ci9aip_created_method' => 'direct',
            '_ai_power_created' => '1',
        ]
    ];
    
    if (!function_exists('wp_insert_post')) {
        wp_send_json_error(['message' => __('Function wp_insert_post not available', 'ai-power')], 500);
        return;
    }
    
    $post_id = wp_insert_post($post_data);
    
    if (!$post_id || (is_object($post_id) && method_exists($post_id, 'get_error_message'))) {
        $error_message = is_object($post_id) && method_exists($post_id, 'get_error_message') ? $post_id->get_error_message() : __('Failed to create post', 'ai-power');
        wp_send_json_error(['message' => $error_message], 500);
    }
    
    // Set featured image if available from source
    if (!empty($item_data['image_url'])) {
        if (function_exists('ci9aip_download_and_set_featured_image')) {
            $image_id = ci9aip_download_and_set_featured_image($post_id, $item_data['image_url']);
            if (!is_object($image_id) || !method_exists($image_id, 'get_error_message')) {
                if (function_exists('set_post_thumbnail')) {
                    ci9aip_set_post_thumbnail($post_id, $image_id);
                }
                if (function_exists('update_post_meta')) {
                    update_post_meta($post_id, 'ci9aip_image_source', 'source');
                }
                
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Source image set as featured image', [
                        'post_id' => $post_id,
                        'source_image_url' => $item_data['image_url'],
                        'attachment_id' => $image_id
                    ]);
                }
            } else {
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Failed to set source image as featured', [
                        'post_id' => $post_id,
                        'source_image_url' => $item_data['image_url'],
                        'error' => $image_id->get_error_message()
                    ]);
                }
            }
        }
    }
    
    // Ensure post data is available
    $edit_url = function_exists('admin_url') ? admin_url('post.php?post=' . $post_id . '&action=edit') : 'post.php?post=' . $post_id . '&action=edit';
    $view_url = function_exists('get_permalink') ? get_permalink($post_id) : '';
    $title = function_exists('get_the_title') ? get_the_title($post_id) : '';
    
    if (function_exists('ci9aip_log')) {
        ci9aip_log('Direct post created successfully', [
            'post_id' => $post_id,
            'title' => $title,
            'has_source_image' => !empty($item_data['image_url']),
            'edit_url' => $edit_url,
            'view_url' => $view_url
        ]);
    }
    
    if (function_exists('wp_send_json_success')) {
        wp_send_json_success([
            'post_id' => $post_id,
            'edit_url' => $edit_url,
            'view_url' => $view_url,
            'title' => $title
        ]);
    }
});

// AJAX: Create AI post
add_action('wp_ajax_ci9aip_create_ai_post', function(){
    if (!function_exists('current_user_can') || !current_user_can('edit_posts')) {
        wp_send_json_error(['message' => __('Permission denied', 'ai-power')], 403);
    }
    
    if (function_exists('check_ajax_referer')) {
        check_ajax_referer('ci9aip_create_ai_post');
    }
    
    $source_id = isset($_POST['source_id']) ? (int) $_POST['source_id'] : 0;
    $prompt_id = isset($_POST['prompt_id']) ? (int) $_POST['prompt_id'] : 0;
    $item_data = isset($_POST['item_data']) ? json_decode(wp_unslash($_POST['item_data']), true) : null;
    
    if (!$source_id || !$prompt_id || !is_array($item_data)) {
        wp_send_json_error(['message' => __('Invalid data provided', 'ai-power')], 400);
    }
    
    if (!function_exists('get_post')) {
        wp_send_json_error(['message' => __('Function get_post not available', 'ai-power')], 500);
        return;
    }
    
    $source_post = get_post($source_id);
    if (!is_object($source_post) || !isset($source_post->post_type) || $source_post->post_type !== ci9aip_CPT_AI_SOURCE) {
        wp_send_json_error(['message' => __('Invalid source', 'ai-power')], 400);
    }
    
    $prompt_post = get_post($prompt_id);
    if (!is_object($prompt_post) || !isset($prompt_post->post_type) || $prompt_post->post_type !== ci9aip_CPT_AI_PROMPT) {
        wp_send_json_error(['message' => __('Invalid AI Prompt', 'ai-power')], 400);
    }
    
    // Load required classes
    require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
    require_once ci9aip_AI_PROMPTS_DIR . 'power.php';
    
    try {
        // Create initial input from item data
        $initial_input = sprintf(
            "Title: %s\nURL: %s\nContent: %s\nExcerpt: %s\nDate: %s\nAuthor: %s",
            $item_data['title'] ?? '',
            $item_data['url'] ?? '',
            $item_data['content'] ?? '',
            $item_data['excerpt'] ?? '',
            $item_data['date'] ?? '',
            $item_data['author'] ?? ''
        );
        
        // Run AI pipeline
        $ai_result = ci9aip_Agent_Pipeline::run_pipeline($prompt_post, $initial_input, null, null, true);
        
        if (is_wp_error($ai_result)) {
            wp_send_json_error(['message' => $ai_result->get_error_message()], 500);
        }
        
        // Create post from AI result
        $power = new ci9aip_Post_Generator();
        $created_post = $power->create_post_from_ai_result($ai_result, [
            'ci9aip_source_id' => $source_id,
            'ci9aip_prompt_id' => $prompt_id,
            'ci9aip_source_url' => esc_url_raw($item_data['url'] ?? ''),
            'ci9aip_created_method' => 'ai',
            '_ai_power_created' => '1',
        ], $item_data); // Pass source item data for image reuse
        
        if (is_wp_error($created_post)) {
            wp_send_json_error(['message' => $created_post->get_error_message()], 500);
        }
        
        // Ensure post data is available
        $edit_url = function_exists('admin_url') ? admin_url('post.php?post=' . $created_post . '&action=edit') : 'post.php?post=' . $created_post . '&action=edit';
        $view_url = function_exists('get_permalink') ? get_permalink($created_post) : '';
        $title = function_exists('get_the_title') ? get_the_title($created_post) : '';
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('AI post created successfully', [
                'post_id' => $created_post,
                'prompt_id' => $prompt_id,
                'source_id' => $source_id,
                'title' => $title,
                'edit_url' => $edit_url,
                'view_url' => $view_url
            ]);
        }
        
        if (function_exists('wp_send_json_success')) {
            wp_send_json_success([
                'post_id' => $created_post,
                'edit_url' => $edit_url,
                'view_url' => $view_url,
                'title' => $title
            ]);
        }
        
    } catch (Exception $e) {
        if (function_exists('wp_send_json_error')) {
            wp_send_json_error(['message' => $e->getMessage()], 500);
        }
    }
});

// Helper function to download and set featured image
function ci9aip_download_and_set_featured_image($post_id, $image_url) {
    if (empty($image_url)) {
        if (class_exists('WP_Error')) {
            return new WP_Error('no_image_url', __('No image URL provided', 'ai-power'));
        }
        return false;
    }
    
    // Download image
    if (!function_exists('ci9aip_download_url')) {
        if (class_exists('WP_Error')) {
            return new WP_Error('function_missing', __('Function ci9aip_download_url not available', 'ai-power'));
        }
        return false;
    }
    
    $tmp = ci9aip_download_url($image_url);
    if (is_object($tmp) && method_exists($tmp, 'get_error_message')) {
        return $tmp;
    }
    
    // Get file info
    $file_array = [
        'name' => function_exists('basename') ? basename($image_url) : $image_url,
        'tmp_name' => $tmp
    ];
    
    // Upload to media library
    if (!function_exists('media_handle_sideload')) {
        if (class_exists('WP_Error')) {
            return new WP_Error('function_missing', __('Function media_handle_sideload not available', 'ai-power'));
        }
        return false;
    }
    
    $attachment_id = ci9aip_media_handle_sideload($file_array, $post_id);
    
    // Clean up temp file
    if (function_exists('unlink')) {
        @unlink($tmp);
    }
    
    return $attachment_id;
}

// AJAX: run now
add_action('wp_ajax_ci9aip_run_source_now', function(){
    if (!function_exists('current_user_can') || !current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'Permissão negada'], 403);
    }
    
    if (function_exists('check_ajax_referer')) {
        check_ajax_referer('ci9aip_run_source_now');
    }
    
    $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    
    if (!function_exists('get_post')) {
        wp_send_json_error(['message' => 'Função get_post não disponível'], 500);
        return;
    }
    
    $post = get_post($post_id);
    if (!is_object($post) || !isset($post->post_type) || $post->post_type !== ci9aip_CPT_AI_SOURCE) {
        wp_send_json_error(['message' => 'Source inválida'], 400);
    }
    require_once ci9aip_SOURCES_DIR . 'source-manager.php';
    $manager = new ci9aip_Source_Manager();

    $override_keys = [
        'ci9aip_source_type',
        'ci9aip_source_query',
        'ci9aip_source_url',
        'ci9aip_source_region',
        'ci9aip_source_language',
        'ci9aip_source_category',
        'ci9aip_source_freshness',
        'ci9aip_source_selector',
        'ci9aip_force_refresh',
    ];
    $overrides = [];
    foreach ($override_keys as $k) {
        if (isset($_POST[$k])) {
            if (function_exists('sanitize_text_field') && function_exists('wp_unslash')) {
                $overrides[$k] = sanitize_text_field(wp_unslash($_POST[$k]));
            } else {
                $overrides[$k] = $_POST[$k];
            }
        }
    }
    $overrides['ci9aip_source_selector'] = sanitize_text_field($_POST['ci9aip_source_selector']);
    $overrides['ci9aip_source_max_items'] = (int) $_POST['ci9aip_source_max_items'];
    // AI mode removed - handled in AI Prompts now
    $overrides['ci9aip_use_source_images'] = isset($_POST['ci9aip_use_source_images']) ? '1' : '0';
    $filter = function($value, $object_id, $meta_key, $single) use ($post_id, $overrides) {
        if ((int)$object_id !== (int)$post_id) return $value;
        if (!array_key_exists($meta_key, $overrides)) return $value;
        $v = $overrides[$meta_key];
        return $single ? $v : [$v];
    };
    add_filter('get_post_metadata', $filter, 10, 4);
    
    try {
        // run_source aceita apenas o objeto do post (WP_Post)
        $created = $manager->run_source($post);
    } finally {
        // CACHE CLEANUP: Garantir remoção do filtro mesmo em caso de erro
        remove_filter('get_post_metadata', $filter, 10);
    }
    
    if (is_wp_error($created)) {
        wp_send_json_error(['message' => $created->get_error_message()], 400);
    }
    if (is_array($created)) {
        wp_send_json_success($created);
    } else {
        wp_send_json_success(['created' => (int)$created]);
    }
});



// AJAX: criar post a partir do preview
add_action('wp_ajax_ci9aip_create_post_from_preview', function(){
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'Permissão negada'], 403);
    }
    check_ajax_referer('ci9aip_create_post_from_preview');

    $source_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    $source_post = get_post($source_id);
    if (!$source_post || $source_post->post_type !== ci9aip_CPT_AI_SOURCE) {
        wp_send_json_error(['message' => 'Source inválida'], 400);
    }

    $payload = isset($_POST['preview_json']) ? wp_unslash($_POST['preview_json']) : '';
    if (empty($payload)) {
        wp_send_json_error(['message' => 'Payload vazio'], 400);
    }
    $data = json_decode($payload, true);
    if (!is_array($data)) {
        wp_send_json_error(['message' => 'Payload inválido'], 400);
    }

    // Metas do source para criação
    $post_type = get_post_meta($source_id, 'ci9aip_source_post_type', true) ?: 'post';
    // Status removed - now handled by AI Prompts
    $category = get_post_meta($source_id, 'ci9aip_source_category', true);

    $title = sanitize_text_field($data['title'] ?? 'Sem título');
    $content = $data['content'] ?? '';
    $excerpt = $data['excerpt'] ?? '';
    $tags = isset($data['tags']) && is_array($data['tags']) ? array_map('sanitize_text_field', $data['tags']) : [];
    $image_url = isset($data['image_url']) ? esc_url_raw($data['image_url']) : '';

    $post_data = [
        'post_title' => $title,
        'post_content' => $content,
        'post_excerpt' => $excerpt,
        'post_status' => 'draft', // Default status - AI Prompts now control this
        'post_type' => $post_type,
        'post_author' => get_current_user_id(),
    ];
    if ($category) {
        $post_data['post_category'] = [$category];
    }

    $new_post_id = wp_insert_post($post_data);
    if (is_wp_error($new_post_id)) {
        wp_send_json_error(['message' => $new_post_id->get_error_message()], 500);
    }

    if (!empty($tags)) {
        wp_set_post_tags($new_post_id, $tags);
    }

    // Define imagem em destaque a partir da URL, se disponível
    if (!empty($image_url)) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        // Validação simples: evita baixar URLs que não são imagem
        $isImage = (function($u){
            $path = parse_url($u, PHP_URL_PATH) ?: '';
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp','gif','bmp','svg'], true)) return true;
            $resp = ci9aip_wp_remote_head($u, ['timeout' => 10]);
            if (is_wp_error($resp)) return false;
            $ct = strtolower((string) wp_remote_retrieve_header($resp, 'content-type'));
            return strpos($ct, 'image/') === 0;
        })($image_url);
        if (!$isImage) {
            // Prepara links e metadados antes de responder
            $edit_url = get_edit_post_link($new_post_id, 'raw');
            $view_url = get_permalink($new_post_id);
            $categories = get_the_category($new_post_id);
            $category_name = !empty($categories) ? $categories[0]->name : 'Sem categoria';
            $tags_terms = get_the_tags($new_post_id);
            $tag_names = $tags_terms ? array_map(function($t){ return $t->name; }, $tags_terms) : [];

            wp_send_json_success([
                'created' => 1,
                'posts' => [[
                    'id' => $new_post_id,
                    'title' => get_the_title($new_post_id),
                    'status' => get_post_status($new_post_id),
                    'type' => get_post_type($new_post_id),
                    'category' => $category_name,
                    'tags' => $tag_names,
                    'edit_url' => $edit_url,
                    'view_url' => $view_url,
                    'created_date' => get_the_date('d/m/Y H:i', $new_post_id),
                    'excerpt' => get_the_excerpt($new_post_id)
                ]],
                'image_skipped' => true
            ]);
        }
        $tmp = ci9aip_download_url($image_url);
        if (!is_wp_error($tmp)) {
            $clean_name = sanitize_title($title) . '-' . time() . '.png';
            $file_array = [ 'name' => $clean_name, 'tmp_name' => $tmp ];
            $attachment_id = ci9aip_media_handle_sideload($file_array, $new_post_id);
            if (is_wp_error($attachment_id)) {
                @unlink($tmp);
            } else {
                ci9aip_set_post_thumbnail($new_post_id, $attachment_id);
            }
        }
    }

    // Metas básicas
    update_post_meta($new_post_id, 'ci9aip_source_id', $source_id);

    $edit_url = get_edit_post_link($new_post_id, 'raw');
    $view_url = get_permalink($new_post_id);
    $categories = get_the_category($new_post_id);
    $category_name = !empty($categories) ? $categories[0]->name : 'Sem categoria';
    $tags_terms = get_the_tags($new_post_id);
    $tag_names = $tags_terms ? array_map(function($t){ return $t->name; }, $tags_terms) : [];

    wp_send_json_success([
        'created' => 1,
        'posts' => [[
            'id' => $new_post_id,
            'title' => get_the_title($new_post_id),
            'status' => get_post_status($new_post_id),
            'type' => get_post_type($new_post_id),
            'category' => $category_name,
            'tags' => $tag_names,
            'edit_url' => $edit_url,
            'view_url' => $view_url,
            'created_date' => get_the_date('d/m/Y H:i', $new_post_id),
            'excerpt' => get_the_excerpt($new_post_id)
        ]]
    ]);
});

// Adiciona colunas personalizadas na lista
add_filter('manage_' . ci9aip_CPT_AI_SOURCE . '_posts_columns', function($columns) {
    $new_columns = [];
    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'title') {
            $new_columns['source_type'] = 'Tipo de Source';
        }
    }
    return $new_columns;
});

// Preenche as colunas personalizadas
add_action('manage_' . ci9aip_CPT_AI_SOURCE . '_posts_custom_column', function($column, $post_id) {
    if ($column === 'source_type') {
        $type = get_post_meta($post_id, 'ci9aip_source_type', true) ?: 'rss';
        $source_types = ci9aip_get_source_types();
        echo '<span class="ci9aip-source-type ci9aip-source-type-' . (function_exists('esc_attr') ? esc_attr($type) : htmlspecialchars($type, ENT_QUOTES, 'UTF-8')) . '">' . (function_exists('esc_html') ? esc_html($source_types[$type] ?? $type) : htmlspecialchars($source_types[$type] ?? $type, ENT_QUOTES, 'UTF-8')) . '</span>';
    }
}, 10, 2);

// Adiciona CSS para as colunas
add_action('admin_head', function() {
    if (get_current_screen()->post_type === ci9aip_CPT_AI_SOURCE) {
        echo '<style>
        .ci9aip-source-type {
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            background: #f0f0f0;
            color: #333;
        }
        .ci9aip-source-type-rss { background: #e3f2fd; color: #1976d2; }
        .ci9aip-source-type-google_news { background: #f3e5f5; color: #7b1fa2; }
        .ci9aip-source-type-bing_news { background: #e8f5e8; color: #388e3c; }
        .ci9aip-source-type-page { background: #fff3e0; color: #f57c00; }
        
        /* Animação de spin para loading */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Melhorar design dos botões */
        .aip-btn, .btn {
            display: inline-flex !important;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: #fff;
            color: #333;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
        }
        
        .aip-btn:hover, .btn:hover {
            border-color: #2271b1;
            color: #2271b1;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .aip-btn:disabled, .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn--primary, .aip-btn--primary {
            background: #2271b1 !important;
            color: #fff !important;
            border-color: #2271b1 !important;
        }
        
        .btn--primary:hover, .aip-btn--primary:hover {
            background: #135e96 !important;
            border-color: #135e96 !important;
            color: #fff !important;
        }
        
        .btn--secondary, .aip-btn--secondary {
            background: #f6f7f7 !important;
            border-color: #dcdcde !important;
            color: #50575e !important;
        }
        
        .btn--secondary:hover, .aip-btn--secondary:hover {
            background: #fff !important;
            border-color: #8c8f94 !important;
        }
        
        .btn--ai, .aip-btn--ai {
            background: linear-gradient(135deg, #7b1fa2 0%, #9c27b0 100%) !important;
            color: #fff !important;
            border-color: #7b1fa2 !important;
        }
        
        .btn--ai:hover, .aip-btn--ai:hover {
            background: linear-gradient(135deg, #6a1b9a 0%, #8e24aa 100%) !important;
            border-color: #6a1b9a !important;
            color: #fff !important;
        }
        
        .btn--sm, .aip-btn--sm {
            padding: 6px 10px !important;
            font-size: 12px !important;
        }
        
        .btn .dashicons, .aip-btn .dashicons {
            font-size: 16px !important;
            width: 16px !important;
            height: 16px !important;
            line-height: 1 !important;
        }
        
        .btn--sm .dashicons, .aip-btn--sm .dashicons {
            font-size: 14px !important;
            width: 14px !important;
            height: 14px !important;
        }
        
        /* Item cards improvements */
        .item-card {
            border: 1px solid #e0e0e0 !important;
            border-radius: 8px !important;
            padding: 16px !important;
            margin-bottom: 16px !important;
            background: #fff !important;
            transition: all 0.2s ease !important;
        }
        
        .item-card:hover {
            border-color: #2271b1 !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
        }
        
        .item-actions {
            display: flex !important;
            gap: 8px !important;
            margin-top: 12px !important;
            flex-wrap: wrap !important;
        }
        
        .ai-prompt-selector {
            margin-top: 12px !important;
            padding: 12px !important;
            background: #f8f9fa !important;
            border-radius: 6px !important;
            border: 1px solid #e9ecef !important;
            display: none !important;
        }
        
        .ai-prompt-selector.visible {
            display: block !important;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .ai-prompt-actions {
            display: flex !important;
            gap: 8px !important;
            margin-top: 8px !important;
        }
        
        .aip-prompt-select {
             width: 100% !important;
             padding: 8px !important;
             border: 1px solid #ddd !important;
             border-radius: 4px !important;
             font-size: 13px !important;
             margin-bottom: 8px !important;
         }
         
         /* Footer hidden on Sources edit page for cleaner layout */
         .post-type-aip_source #wpfooter {
             display: none !important;
         }
         </style>';
    }
});

// Correções aplicadas diretamente no arquivo principal


