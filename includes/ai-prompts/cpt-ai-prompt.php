<?php
defined('ABSPATH') or die('No script kiddies please!');

// Definir constantes necessárias se não existirem
if (!defined('ci9aip_CPT_AI_PROMPT')) {
    define('ci9aip_CPT_AI_PROMPT', 'aip_prompt');
}

if (!defined('ci9aip_CPT_AI_SOURCE')) {
    define('ci9aip_CPT_AI_SOURCE', 'aip_source');
}

if (!defined('ci9aip_SOURCES_DIR')) {
    define('ci9aip_SOURCES_DIR', plugin_dir_path(dirname(__FILE__)) . 'sources/');
}

if (!defined('ci9aip_PLUGIN_DIR')) {
    define('ci9aip_PLUGIN_DIR', plugin_dir_path(dirname(dirname(__FILE__))));
}

if (!defined('ci9aip_AI_PROMPTS_DIR')) {
    define('ci9aip_AI_PROMPTS_DIR', plugin_dir_path(__FILE__));
}

// Adiciona função media_handle_sideload se não existir (para análise estática)
if (!function_exists('ci9aip_media_handle_sideload')) {
    function ci9aip_media_handle_sideload($file_array, $post_id, $desc = null, $post_data = array()) {
        if (function_exists('media_handle_sideload')) {
            return media_handle_sideload($file_array, $post_id, $desc, $post_data);
        }
        return 0;
    }
}

// Adiciona função ci9aip_set_post_thumbnail se não existir (para análise estática)
if (!function_exists('ci9aip_set_post_thumbnail')) {
    function ci9aip_set_post_thumbnail($post_id, $thumbnail_id) {
        if (function_exists('set_post_thumbnail')) {
            return set_post_thumbnail($post_id, $thumbnail_id);
        }
        return false;
    }
}

// Adiciona função ci9aip_get_edit_post_link se não existir (para análise estática)
if (!function_exists('ci9aip_get_edit_post_link')) {
    function ci9aip_get_edit_post_link($post_id, $context = 'display') {
        if (function_exists('get_edit_post_link')) {
            return get_edit_post_link($post_id, $context);
        }
        return '';
    }
}

// Adiciona função ci9aip_get_permalink se não existir (para análise estática)
if (!function_exists('ci9aip_get_permalink')) {
    function ci9aip_get_permalink($post_id) {
        if (function_exists('get_permalink')) {
            return get_permalink($post_id);
        }
        return '';
    }
}

// Adiciona função ci9aip_is_wp_error se não existir (para análise estática)
if (!function_exists('ci9aip_is_wp_error')) {
    function ci9aip_is_wp_error($thing) {
        if (function_exists('is_wp_error')) {
            return is_wp_error($thing);
        }
        return false;
    }
}

function ci9aip_register_ai_prompt_cpt() {
    $labels = [
        'name' => 'AI Power',
        'singular_name' => 'AI Prompt',
        'menu_name' => 'AI Prompts',
        'add_new' => 'New AI Prompt',
        'add_new_item' => 'Add New Ai Prompt',
        'edit_item' => 'Edit Ai Prompt',
        'new_item' => 'New AI Prompt',
        'view_item' => 'View AI Prompt',
        'search_items' => 'Search AI Prompts',
        'not_found' => 'No prompts found',
        'not_found_in_trash' => 'No prompt in the trash',
    ];

    $args = [
        'label' => 'AI Power',
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => false,
        'capability_type' => 'post',
        'hierarchical' => false,
        'menu_position' => 20,
        'menu_icon' => 'dashicons-robot',
        'supports' => ['title'],
    ];

    register_post_type(ci9aip_CPT_AI_PROMPT, $args);
}

add_action('init', 'ci9aip_register_ai_prompt_cpt');

// Registra metaboxes
add_action('add_meta_boxes', function() {
    add_meta_box('ci9aip_prompt_config', __('Prompt Configuration', 'ai-power'), 'ci9aip_render_prompt_metabox', ci9aip_CPT_AI_PROMPT, 'normal', 'high');
    add_meta_box('ci9aip_variables_help', __('Available Variables for AI', 'ai-power'), 'ci9aip_render_variables_help_metabox', ci9aip_CPT_AI_PROMPT, 'normal', 'high');
    add_meta_box('ci9aip_agents_pipeline', __('Agents (pipeline)', 'ai-power'), 'ci9aip_render_agents_metabox', ci9aip_CPT_AI_PROMPT, 'normal', 'default');
});

// Remove metaboxes padrão do WordPress
add_action('add_meta_boxes', function() {
    remove_meta_box('slugdiv', ci9aip_CPT_AI_PROMPT, 'normal');
}, 20);

// Renderiza campos
function ci9aip_render_prompt_metabox($post) {
    $instructions = get_post_meta($post->ID, 'ci9aip_instructions', true);
    $model = get_post_meta($post->ID, 'ci9aip_model', true);
    $prompt_content = get_post_meta($post->ID, 'ci9aip_prompt_content', true);
    $cron = get_post_meta($post->ID, 'ci9aip_cron', true);
    $category = get_post_meta($post->ID, 'ci9aip_category', true);
    $status = get_post_meta($post->ID, 'ci9aip_status', true);
    $author_id = (int) get_post_meta($post->ID, 'ci9aip_author_id', true);
    $image_model = get_post_meta($post->ID, 'ci9aip_image_model', true);
    $no_featured_image = get_post_meta($post->ID, 'ci9aip_no_featured_image', true) === '1';
    $selected_sources = get_post_meta($post->ID, 'ci9aip_sources', true) ?: [];
    $ai_mode = get_post_meta($post->ID, 'ci9aip_ai_mode', true) ?: 'aggregate';

    $categories = get_categories(['hide_empty' => false, 'number' => 100]); // Limitar a 100 categorias
    $statuses = ['publish' => 'Publish', 'draft' => 'Draft', 'pending' => 'Pending'];
    
    // Buscar usuários
    $author_users = get_users([
        'role__in' => ['administrator','editor','author','contributor'],
        'orderby' => 'display_name',
        'order' => 'ASC',
        'fields' => ['ID','display_name','user_login'],
        'number' => 50 // Limitar a 50 usuários
    ]);
    
    // Buscar sources
    $available_sources = get_posts([
        'post_type' => ci9aip_CPT_AI_SOURCE,
        'posts_per_page' => 100, // Limitar a 100 sources em vez de -1
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
    
    // Enrich sources with type information
    $sources_with_types = [];
    foreach ($available_sources as $source) {
        $source_type = get_post_meta($source->ID, 'ci9aip_source_type', true) ?: 'rss';
        $sources_with_types[] = [
            'id' => $source->ID,
            'title' => $source->post_title,
            'type' => $source_type,
            'selected' => in_array($source->ID, $selected_sources)
        ];
    }
    
    // Get source type labels
    require_once ci9aip_SOURCES_DIR . 'cpt-source.php';
    $source_type_labels = ci9aip_get_source_types();

    $model_options = [];
    $image_model_options = [];
    
    // NOVO SISTEMA SIMPLIFICADO
    try {
        require_once ci9aip_PLUGIN_DIR . 'includes/ai-prompts/openai-service-simple.php';
        $simple_service = new ci9aip_OpenAI_Service_Simple();
        $model_options = $simple_service->get_all_models();
        
        if (function_exists('ci9aip_log')) {
            ci9aip_log('SIMPLE SYSTEM: All models loaded (dynamic from API)', [
                'count' => count($model_options),
                'models' => $model_options
            ]);
        }

        // Obter modelos de IMAGEM diretamente
        $image_model_options = [];
        if (!isset($service)) { require_once ci9aip_PLUGIN_DIR . 'includes/ai-prompts/openai-service.php'; $service = new ci9aip_OpenAI_Service(); }
        $imgFetched = $service->list_image_models();
        if (is_array($imgFetched) && !empty($imgFetched)) {
            $image_model_options = array_values(array_unique(array_filter($imgFetched, function($m){ return is_string($m) && $m !== ''; })));
        }
    } catch (Exception $e) {
        error_log('Error listing OpenAI models: ' . $e->getMessage());
    }

    wp_nonce_field('ci9aip_save_prompt', 'ci9aip_nonce');
    ?>
    <p>
        <label for="ci9aip_author_id"><strong><?php _e('Post Author', 'ai-power'); ?></strong></label><br />
        <select id="ci9aip_author_id" name="ci9aip_author_id" style="width:100%;">
            <option value="">— <?php _e('Current (user who executes)', 'ai-power'); ?> —</option>
            <?php foreach ($author_users as $u): ?>
                <option value="<?php echo esc_attr($u->ID); ?>" <?php selected($author_id, $u->ID); ?>>
                    <?php echo esc_html($u->display_name . ' (' . $u->user_login . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <div class="aip-field">
        <label class="aip-label"><strong><?php _e('Sources', 'ai-power'); ?></strong></label>
        
        <?php if (empty($sources_with_types)): ?>
            <div class="aip-card" style="text-align: center; padding: 24px;">
                <p style="margin-bottom: 12px;">
                    📭 <?php _e('No sources available.', 'ai-power'); ?>
                </p>
                <a href="<?php echo admin_url('post-new.php?post_type=' . ci9aip_CPT_AI_SOURCE); ?>" class="aip-btn aip-btn--primary aip-btn--sm">
                    ➕ <?php _e('Create your first source', 'ai-power'); ?>
                </a>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 12px; margin-top: 12px;">
                <?php foreach ($sources_with_types as $source): ?>
                    <div class="source-card <?php echo $source['selected'] ? 'selected' : ''; ?>" 
                         data-source-id="<?php echo esc_attr($source['id']); ?>"
                         style="background: white; border: 1px solid #dcdcde; border-radius: 4px; padding: 12px; cursor: pointer; transition: all 0.2s ease;">
                        
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span class="source-type-icon icon-<?php echo esc_attr($source['type']); ?>" style="font-size: 16px; color: #8c8f94; transition: color 0.2s ease;"></span>
                            <div>
                                <h4 style="margin: 0; font-size: 13px; font-weight: 600; line-height: 1.3; color: #1d2327;">
                                    <?php echo esc_html($source['title']); ?>
                                </h4>
                                <span style="font-size: 11px; color: #8c8f94;">
                                    <?php echo esc_html($source_type_labels[$source['type']] ?? ucfirst($source['type'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Hidden field to store selected sources -->
            <input type="hidden" id="ci9aip_sources_hidden" name="ci9aip_sources_hidden" value="<?php echo esc_attr(json_encode($selected_sources)); ?>" />
            

            
            <small class="aip-help-text aip-mt-2">
                <?php _e('Click to select/deselect sources. Selected sources will be processed and available to agents via [sources] variable.', 'ai-power'); ?>
            </small>
        <?php endif; ?>
    </div>
    <style>
    .ai-mode-card:hover {
        border-color: #2271b1 !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
    }
    
    .ai-mode-card.selected {
        border: 2px solid #2271b1 !important;
        background: #f0f6fc !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
    }
    
    .ai-mode-card:hover .dashicons,
    .ai-mode-card.selected .dashicons {
        color: #2271b1 !important;
    }
    
    .source-card:hover {
        border-color: #2271b1 !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
    }
    
    .source-card.selected {
        border: 2px solid #2271b1 !important;
        background: #f0f6fc !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
    }
    
    .source-card:hover .source-type-icon,
    .source-card.selected .source-type-icon {
        color: #2271b1 !important;
    }
    
    .image-model-card:hover {
        border-color: #2271b1 !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
    }
    
    .image-model-card.selected {
        border: 2px solid #2271b1 !important;
        background: #f0f6fc !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
    }
    
    .image-model-card:hover .dashicons,
    .image-model-card.selected .dashicons {
        color: #2271b1 !important;
    }
    
    .cron-preset:hover {
        border-color: #2271b1 !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
    }
    
    .cron-preset.selected {
        border: 2px solid #2271b1 !important;
        background: #f0f6fc !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1) !important;
    }
    
    .cron-preset:hover .dashicons,
    .cron-preset.selected .dashicons {
        color: #2271b1 !important;
    }
    
    /* Validate button */
    #ci9aip-validate-cron:hover {
        background: #008a20 !important;
        border-color: #008a20 !important;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0,138,32,0.3);
    }
    </style>

    <div class="aip-field">
        <label class="aip-label"><strong><?php _e('AI Mode', 'ai-power'); ?></strong></label>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 12px;">
            <!-- Per Item Mode -->
            <div class="ai-mode-card <?php echo $ai_mode === 'per_item' ? 'selected' : ''; ?>" 
                 data-ai-mode="per_item"
                 style="background: white; border: 1px solid #dcdcde; border-radius: 4px; padding: 16px; cursor: pointer; transition: all 0.2s ease; text-align: center;">
                
                <div class="dashicons dashicons-update" style="font-size: 24px; margin-bottom: 8px; color: #8c8f94; transition: color 0.2s ease;"></div>
                <h4 style="margin: 0 0 4px 0; font-size: 13px; font-weight: 600; color: #1d2327;">
                    <?php _e('Per Item Processing', 'ai-power'); ?>
                </h4>
                <p style="margin: 0; font-size: 11px; color: #8c8f94; line-height: 1.4;">
                    <?php _e('Rewrite each item individually with AI', 'ai-power'); ?>
                </p>
            </div>
            
            <!-- Aggregate Mode -->
            <div class="ai-mode-card <?php echo $ai_mode === 'aggregate' ? 'selected' : ''; ?>" 
                 data-ai-mode="aggregate"
                 style="background: white; border: 1px solid #dcdcde; border-radius: 4px; padding: 16px; cursor: pointer; transition: all 0.2s ease; text-align: center;">
                
                <div class="dashicons dashicons-analytics" style="font-size: 24px; margin-bottom: 8px; color: #8c8f94; transition: color 0.2s ease;"></div>
                <h4 style="margin: 0 0 4px 0; font-size: 13px; font-weight: 600; color: #1d2327;">
                    <?php _e('Aggregate Processing', 'ai-power'); ?>
                </h4>
                <p style="margin: 0; font-size: 11px; color: #8c8f94; line-height: 1.4;">
                    <?php _e('Create a single post from all items combined', 'ai-power'); ?>
                </p>
            </div>
        </div>
        
        <!-- Hidden field to store selected AI mode -->
        <input type="hidden" id="ci9aip_ai_mode" name="ci9aip_ai_mode" value="<?php echo esc_attr($ai_mode); ?>" />
        
        <small class="aip-help-text aip-mt-2">
            <?php _e('Choose how the AI will process the source data. Per item creates multiple posts, aggregate creates one comprehensive post.', 'ai-power'); ?>
        </small>
    </div>
    <div class="aip-field">
        <label class="aip-label"><strong><?php _e('Image Model (optional)', 'ai-power'); ?></strong></label>
        
        <div class="aip-image-model-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: var(--ci9aip-space-3); margin-top: var(--ci9aip-space-2);">
            <!-- Default Option -->
            <div class="image-model-card <?php echo empty($image_model) ? 'selected' : ''; ?>" 
                 data-image-model=""
                 style="background: white; border: 1px solid #dcdcde; border-radius: 4px; padding: 12px; cursor: pointer; transition: all 0.2s ease; text-align: center;">
                
                <div class="dashicons dashicons-format-image" style="font-size: 20px; margin-bottom: 4px; color: #8c8f94; transition: color 0.2s ease;"></div>
                <h5 style="margin: 0 0 2px 0; font-size: 12px; font-weight: 600;">
                    <?php _e('Default', 'ai-power'); ?>
                </h5>
                <span style="font-size: 10px; color: #8c8f94;">
                    DALL·E 3
                </span>
            </div>
            
            <?php foreach ($image_model_options as $option): ?>
                <div class="image-model-card <?php echo $image_model === $option ? 'selected' : ''; ?>" 
                     data-image-model="<?php echo esc_attr($option); ?>"
                     style="background: white; border: 1px solid #dcdcde; border-radius: 4px; padding: 12px; cursor: pointer; transition: all 0.2s ease; text-align: center;">
                    
                    <div class="dashicons <?php echo strpos(strtolower($option), 'dall-e-3') !== false ? 'dashicons-format-gallery' : 'dashicons-format-image'; ?>" style="font-size: 20px; margin-bottom: 4px; color: #8c8f94; transition: color 0.2s ease;"></div>
                    <h5 style="margin: 0 0 2px 0; font-size: 12px; font-weight: 600;">
                        <?php echo esc_html($option); ?>
                    </h5>
                    <span style="font-size: 10px; color: #8c8f94;">
                        <?php 
                        if (strpos(strtolower($option), 'dall-e-3') !== false) {
                            _e('High quality', 'ai-power');
                        } elseif (strpos(strtolower($option), 'dall-e-2') !== false) {
                            _e('Standard quality', 'ai-power');
                        } else {
                            _e('AI Image Model', 'ai-power');
                        }
                        ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Hidden field to store selected image model -->
        <input type="hidden" id="ci9aip_image_model_hidden" name="ci9aip_image_model" value="<?php echo esc_attr($image_model); ?>" />
        
        <div class="ci9aip-flex ci9aip-flex--center ci9aip-mt-3">
            <label class="ci9aip-flex ci9aip-flex--center">
                <input type="checkbox" name="ci9aip_no_featured_image" value="1" <?php checked($no_featured_image, true); ?> class="ci9aip-mr-1" /> 
                <span class="ci9aip-text ci9aip-text--sm"><?php _e('Do not generate AI image (use source image if available)', 'ai-power'); ?></span>
            </label>
        </div>
        
        <small class="aip-help-text aip-mt-2">
            <?php _e('Select the AI model to use for image generation. Models are loaded from OpenAI API. DALL·E 3 provides the highest quality images.', 'ai-power'); ?>
        </small>
    </div>
    <p>
        <label for="ci9aip_category"><strong><?php _e('Post Category', 'ai-power'); ?></strong></label><br />
        <select id="ci9aip_category" name="ci9aip_category" style="width:100%;">
            <option value="">-- <?php _e('None', 'ai-power'); ?> --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo esc_attr($cat->term_id); ?>" <?php selected($category, $cat->term_id); ?>>
                    <?php echo esc_html($cat->name); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="ci9aip_status"><strong><?php _e('Post Status', 'ai-power'); ?></strong></label><br />
        <select id="ci9aip_status" name="ci9aip_status" style="width:100%;">
            <?php foreach ($statuses as $key => $label): ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    
    <!-- Cron Configuration Field -->
    <div class="aip-field">
        <label class="aip-label"><strong><?php _e('Automatic Execution (Cron)', 'ai-power'); ?></strong></label>
        
        <div style="background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 6px; padding: 16px;">
            
            <!-- Quick Presets -->
            <div style="margin-bottom: 20px;">
                <h5 style="margin: 0 0 12px 0; font-size: 14px; font-weight: 600;"><?php _e('Quick Presets', 'ai-power'); ?></h5>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px;">
                    <?php 
                    $presets = [
                        // Alta frequência (mais frequente primeiro)
                        ['*/2 * * * *', 'dashicons-update-alt', 'Every 2 min', 'Very high frequency'],
                        ['*/5 * * * *', 'dashicons-update', 'Every 5 min', 'High frequency'],
                        ['*/30 * * * *', 'dashicons-update', 'Every 30 min', 'Frequent updates'],
                        ['0 */2 * * *', 'dashicons-clock', 'Every 2 hours', '12 times per day'],
                        
                        // Horas (frequência média)
                        ['0 */3 * * *', 'dashicons-performance', 'Every 3 hours', 'Intensive'],
                        ['0 */4 * * *', 'dashicons-clock', 'Every 4 hours', '6 times per day'],
                        ['0 */6 * * *', 'dashicons-clock', 'Every 6 hours', '4 times per day'],
                        ['0 */8 * * *', 'dashicons-performance', 'Every 8 hours', '3 times per day'],
                        
                        // Múltiplas vezes por dia
                        ['0 */12 * * *', 'dashicons-clock', 'Every 12 hours', '2 times per day'],
                        ['0 8,20 * * *', 'dashicons-performance', 'Twice daily', '8AM & 8PM'],
                        ['0 6,12,18 * * *', 'dashicons-performance', 'Triple daily', '6AM/Noon/6PM'],
                        ['0 0 * * *', 'dashicons-admin-home', 'Daily Midnight', '00:00'],
                        
                        // Diário (horários específicos)
                        ['0 6 * * *', 'dashicons-admin-home', 'Daily 6 AM', 'Early morning'],
                        ['0 9 * * *', 'dashicons-admin-home', 'Daily 9 AM', 'Business hours'],
                        ['0 12 * * *', 'dashicons-admin-home', 'Daily Noon', '12:00'],
                        ['0 18 * * *', 'dashicons-admin-home', 'Daily 6 PM', 'Evening'],
                        
                        // Semanal (menos frequente)
                        ['0 21 * * *', 'dashicons-admin-home', 'Daily 9 PM', 'Night'],
                        ['0 9 * * 1,3,5', 'dashicons-calendar-alt', 'Mon/Wed/Fri', '3x per week'],
                        ['0 9 * * 2,4', 'dashicons-calendar-alt', 'Tue/Thu', '2x per week'],
                        ['0 9 * * 1-5', 'dashicons-calendar-alt', 'Weekdays', 'Mon-Fri 9AM'],
                        
                        // Semanal específico
                        ['0 10 * * 6,0', 'dashicons-calendar-alt', 'Weekend', 'Sat/Sun 10AM'],
                        ['0 0 * * 1', 'dashicons-calendar-alt', 'Monday', 'Weekly'],
                        ['0 0 * * 0', 'dashicons-calendar-alt', 'Sunday', 'Weekend'],
                        ['0 9 1,15 * *', 'dashicons-calendar', 'Bi-monthly', '1st & 15th'],
                        
                        // Mensal (menos frequente)
                        ['0 0 1 * *', 'dashicons-calendar', 'Monthly', '1st day'],
                        ['0 0 15 * *', 'dashicons-calendar', 'Mid-month', '15th day'],
                        ['0 0 L * *', 'dashicons-calendar', 'Month end', 'Last day'],
                        
                        // Desabilitado
                        ['', 'dashicons-controls-pause', 'Disabled', 'Manual only']
                    ];
                    
                    foreach ($presets as $preset):
                        [$preset_cron, $icon, $title, $desc] = $preset;
                        $selected = ($cron === $preset_cron) ? 'selected' : '';
                    ?>
                    <div class="cron-preset <?php echo $selected; ?>" 
                         data-cron="<?php echo esc_attr($preset_cron); ?>" 
                         data-description="<?php echo esc_attr($title); ?>"
                         style="background: white; border: 1px solid #dcdcde; border-radius: 4px; padding: 12px; text-align: center; cursor: pointer; transition: all 0.2s ease;">
                        <div class="dashicons <?php echo esc_attr($icon); ?>" style="font-size: 20px; margin-bottom: 4px; color: #8c8f94;"></div>
                        <div style="font-size: 12px; font-weight: 500; margin-bottom: 2px;"><?php echo esc_html(__($title, 'ai-power')); ?></div>
                        <div style="font-size: 10px; color: #8c8f94;"><?php echo esc_html(__($desc, 'ai-power')); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Custom Cron Expression -->
            <div style="margin-bottom: 16px;">
                <h5 style="margin: 0 0 12px 0; font-size: 14px; font-weight: 600;"><?php _e('Custom Schedule', 'ai-power'); ?></h5>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input type="text" 
                           id="ci9aip_cron" 
                           name="ci9aip_cron" 
                           value="<?php echo esc_attr($cron); ?>" 
                           style="flex: 1; padding: 8px 12px; font-size: 13px; border: 1px solid #c3c4c7; border-radius: 4px; background: white; font-family: Consolas, Monaco, monospace;"
                           placeholder="0 */6 * * *" />
                    <button type="button" id="ci9aip-validate-cron" style="padding: 8px 16px; font-size: 13px; border: 1px solid #00a32a; background: #00a32a; color: white; border-radius: 4px; cursor: pointer; transition: all 0.2s ease; font-weight: 500; min-height: 40px; display: flex; align-items: center;">
                        <?php _e('Validate', 'ai-power'); ?>
                    </button>
                </div>
                
                <!-- Validation message area -->
                <div id="ci9aip-cron-validation" style="display: none; margin-top: 12px; padding: 12px; background: #f0f0f1; border: 1px solid #c3c4c7; border-radius: 4px; font-size: 13px;"></div>
            </div>
            
        </div>
        
        <small class="aip-help-text aip-mt-2">
            <?php _e('Configure automatic execution schedule. Leave empty to disable automatic execution. Use presets for common schedules or enter custom cron expression.', 'ai-power'); ?>
        </small>

    </div>
    
    <script>
    jQuery(document).ready(function($) {
        // Initialize AI Mode selection
        $('.ai-mode-card').on('click', function() {
            $('.ai-mode-card').removeClass('selected');
            $(this).addClass('selected');
            
            const selectedMode = $(this).data('ai-mode');
            $('#ci9aip_ai_mode').val(selectedMode);
        });
        
        // Initialize Image Model selection
        $('.image-model-card').on('click', function() {
            $('.image-model-card').removeClass('selected');
            $(this).addClass('selected');
            
            const selectedModel = $(this).data('image-model');
            $('#ci9aip_image_model_hidden').val(selectedModel);
        });
        
        // Initialize Sources selection
        $('.source-card').on('click', function() {
            const sourceId = parseInt($(this).data('source-id'));
            const hiddenField = $('#ci9aip_sources_hidden');
            let selectedSources = [];
            
            try {
                selectedSources = JSON.parse(hiddenField.val()) || [];
            } catch (e) {
                selectedSources = [];
            }
            
            // Toggle selection
            if ($(this).hasClass('selected')) {
                // Deselect
                $(this).removeClass('selected');
                selectedSources = selectedSources.filter(id => id !== sourceId);
            } else {
                // Select
                $(this).addClass('selected');
                selectedSources.push(sourceId);
            }
            
            hiddenField.val(JSON.stringify(selectedSources));
        });
        
        // Initialize Cron Presets
        $('.cron-preset').on('click', function() {
            $('.cron-preset').removeClass('selected');
            $(this).addClass('selected');
            
            const cronExpression = $(this).data('cron');
            $('#ci9aip_cron').val(cronExpression);
            
            // No need to show validation message
        });
        
        // Cron input change
        $('#ci9aip_cron').on('input', function() {
            const value = $(this).val().trim();
            
            // Update preset selection
            $('.cron-preset').removeClass('selected');
            $('.cron-preset').each(function() {
                if ($(this).data('cron') === value) {
                    $(this).addClass('selected');
                }
            });
            
            // Input changed - update preset selection
        });
        
        // Validate cron expression
        $('#ci9aip-validate-cron').on('click', function() {
            const cronExpr = $('#ci9aip_cron').val().trim();
            const $btn = $(this);
            const $validation = $('#ci9aip-cron-validation');
            
            console.log('Validating cron:', cronExpr); // Debug
            
            if (!cronExpr) {
                $validation.html('<div style="color: #ff9800; font-weight: 500;">⚠️ <?php _e('Cron expression is empty. Automatic execution will be disabled.', 'ai-power'); ?></div>').show();
                return;
            }
            
            const originalText = $btn.text();
            $btn.prop('disabled', true).text('🔄 <?php _e('Validating...', 'ai-power'); ?>');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ci9aip_validate_cron',
                    cron_expression: cronExpr,
                    _wpnonce: '<?php echo wp_create_nonce('ci9aip_validate_cron'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        const data = response.data;
                        $validation.html(`
                            <div style="color: #4caf50; font-weight: 500; margin-bottom: 8px;">✅ ${data.message}</div>
                            <div style="font-size: 12px; color: #666;">
                                <strong><?php _e('Next runs:', 'ai-power'); ?></strong><br>
                                ${data.next_runs.join('<br>')}
                            </div>
                        `).show();
                    } else {
                        $validation.html('<div style="color: #f44336; font-weight: 500;">❌ ' + response.data.message + '</div>').show();
                    }
                },
                error: function() {
                    $validation.html('<div style="color: #f44336; font-weight: 500;">❌ <?php _e('Error validating cron expression.', 'ai-power'); ?></div>').show();
                },
                complete: function() {
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });
        
        // Cron validation
        $('#ci9aip-validate-cron').on('click', function() {
            const cronExpr = $('#ci9aip_cron').val().trim();
            if (!cronExpr) {
                $('#ci9aip-cron-validation').html('<span style="color: #d63638;"><?php _e('Please enter a cron expression', 'ai-power'); ?></span>').show();
                return;
            }
            
            $.post(ajaxurl, {
                action: 'ci9aip_validate_cron',
                cron_expression: cronExpr,
                _wpnonce: '<?php echo wp_create_nonce('ci9aip_validate_cron'); ?>'
            })
            .done(function(response) {
                if (response.success) {
                    $('#ci9aip-cron-validation').html('<span style="color: #00a32a;">✅ ' + response.data.description + '</span>').show();
                } else {
                    $('#ci9aip-cron-validation').html('<span style="color: #d63638;">❌ ' + (response.data || '<?php _e('Invalid cron expression', 'ai-power'); ?>') + '</span>').show();
                }
            })
            .fail(function() {
                $('#ci9aip-cron-validation').html('<span style="color: #d63638;">❌ <?php _e('Validation failed', 'ai-power'); ?></span>').show();
            });
        });
        
        // Cron debug buttons
        $('#ci9aip-check-cron-status').on('click', function() {
            const btn = $(this);
            const originalText = btn.html();
            btn.prop('disabled', true).html('<span class="dashicons dashicons-update spinning"></span> <?php _e('Checking...', 'ai-power'); ?>');
            
            $.post(ajaxurl, {
                action: 'ci9aip_get_cron_status',
                _wpnonce: '<?php echo wp_create_nonce('ci9aip_get_cron_status'); ?>'
            })
            .done(function(response) {
                if (response.success) {
                    const status = response.data;
                    let html = '<div style="line-height: 1.6;">';
                    html += '<strong>Global Status:</strong><br>';
                    html += '• Executing: ' + (status.global_executing ? 'Yes' : 'No') + '<br>';
                    if (status.global_executing) {
                        html += '• Lock Age: ' + Math.round(status.global_lock_age / 60) + ' minutes<br>';
                    }
                    html += '• Next Scheduled Check: ' + (status.next_scheduled_check || 'Not scheduled') + '<br>';
                    html += '• Hook Registered: ' + (status.cron_hook_registered ? 'Yes' : 'No') + '<br><br>';
                    
                    html += '<strong>Prompts:</strong><br>';
                    Object.keys(status.prompts).forEach(promptId => {
                        const prompt = status.prompts[promptId];
                        html += '• Prompt #' + promptId + ': ';
                        html += 'Executing: ' + (prompt.executing ? 'Yes' : 'No') + ', ';
                        html += 'Last Run: ' + (prompt.last_run || 'Never') + ', ';
                        html += 'Cron: ' + (prompt.cron_expression || 'None') + '<br>';
                    });
                    html += '</div>';
                    
                    $('#ci9aip-cron-status-content').html(html);
                    $('#ci9aip-cron-status-display').show();
                } else {
                    $('#ci9aip-cron-status-content').html('<span style="color: #d63638;">Error: ' + (response.data?.message || 'Unknown error') + '</span>');
                    $('#ci9aip-cron-status-display').show();
                }
            })
            .fail(function() {
                $('#ci9aip-cron-status-content').html('<span style="color: #d63638;">Request failed</span>');
                $('#ci9aip-cron-status-display').show();
            })
            .always(function() {
                btn.prop('disabled', false).html(originalText);
            });
        });
        
        $('#ci9aip-force-cron-check').on('click', function() {
            const btn = $(this);
            const originalText = btn.html();
            btn.prop('disabled', true).html('<span class="dashicons dashicons-update spinning"></span> <?php _e('Executing...', 'ai-power'); ?>');
            
            $.post(ajaxurl, {
                action: 'ci9aip_force_cron_check',
                _wpnonce: '<?php echo wp_create_nonce('ci9aip_force_cron_check'); ?>'
            })
            .done(function(response) {
                if (response.success) {
                    $('#ci9aip-test-results-content').html('<span style="color: #00a32a;">✅ ' + response.data.message + '</span><br><br><pre>' + JSON.stringify(response.data.status, null, 2) + '</pre>');
                    $('#ci9aip-test-results').show();
                } else {
                    $('#ci9aip-test-results-content').html('<span style="color: #d63638;">❌ ' + (response.data?.message || 'Unknown error') + '</span>');
                    $('#ci9aip-test-results').show();
                }
            })
            .fail(function() {
                $('#ci9aip-test-results-content').html('<span style="color: #d63638;">Request failed</span>');
                $('#ci9aip-test-results').show();
            })
            .always(function() {
                btn.prop('disabled', false).html(originalText);
            });
        });
        
        $('#ci9aip-cleanup-locks').on('click', function() {
            const btn = $(this);
            const originalText = btn.html();
            btn.prop('disabled', true).html('<span class="dashicons dashicons-update spinning"></span> <?php _e('Cleaning...', 'ai-power'); ?>');
            
            $.post(ajaxurl, {
                action: 'ci9aip_cleanup_cron_locks',
                _wpnonce: '<?php echo wp_create_nonce('ci9aip_cleanup_cron_locks'); ?>'
            })
            .done(function(response) {
                if (response.success) {
                    $('#ci9aip-test-results-content').html('<span style="color: #00a32a;">✅ ' + response.data.message + '</span>');
                    $('#ci9aip-test-results').show();
                } else {
                    $('#ci9aip-test-results-content').html('<span style="color: #d63638;">❌ ' + (response.data?.message || 'Unknown error') + '</span>');
                    $('#ci9aip-test-results').show();
                }
            })
            .fail(function() {
                $('#ci9aip-test-results-content').html('<span style="color: #d63638;">Request failed</span>');
                $('#ci9aip-test-results').show();
            })
            .always(function() {
                btn.prop('disabled', false).html(originalText);
            });
        });
        
        $('#ci9aip-test-prompt').on('click', function() {
            const promptId = <?php echo (int)$post->ID; ?>;
            const btn = $(this);
            const originalText = btn.html();
            btn.prop('disabled', true).html('<span class="dashicons dashicons-update spinning"></span> <?php _e('Testing...', 'ai-power'); ?>');
            
            $.post(ajaxurl, {
                action: 'ci9aip_test_prompt_execution',
                prompt_id: promptId,
                _wpnonce: '<?php echo wp_create_nonce('ci9aip_test_prompt_execution'); ?>'
            })
            .done(function(response) {
                if (response.success) {
                    $('#ci9aip-test-results-content').html('<span style="color: #00a32a;">✅ ' + response.data.message + '</span><br><br><pre>' + JSON.stringify(response.data.result, null, 2) + '</pre>');
                    $('#ci9aip-test-results').show();
                } else {
                    $('#ci9aip-test-results-content').html('<span style="color: #d63638;">❌ ' + (response.data?.message || 'Unknown error') + '</span>');
                    $('#ci9aip-test-results').show();
                }
            })
            .fail(function() {
                $('#ci9aip-test-results-content').html('<span style="color: #d63638;">Request failed</span>');
                $('#ci9aip-test-results').show();
            })
            .always(function() {
                btn.prop('disabled', false).html(originalText);
            });
        });

        

    });
    </script>
    <?php
}

function ci9aip_render_variables_help_metabox() {
    echo '<div style="background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; border-radius: 4px;">';
    echo '<h4 style="margin-top: 0;">📝 Available Variables for AI</h4>';
    
    try {
        require_once ci9aip_AI_PROMPTS_DIR . 'variables-processor.php';
        ci9aip_Variables_Processor::render_variables_help();
    } catch (Exception $e) {
        echo '<p style="color: red;">Error loading variables: ' . esc_html($e->getMessage()) . '</p>';
        echo '<p>Debug info: AI_PROMPTS_DIR = ' . esc_html(ci9aip_AI_PROMPTS_DIR) . '</p>';
    }
    
    echo '</div>';
}

/**
 * Pré-processa as variáveis dos agents para exibir previews já processados
 */
function ci9aip_preprocess_agent_previews($agents, $post) {
    if (empty($agents) || !is_array($agents)) {
        return $agents;
    }
    
    // Obter contexto para processamento de variáveis
    $context = [];
    $selected_sources = get_post_meta($post->ID, 'ci9aip_sources', true);
    $ai_mode = get_post_meta($post->ID, 'ci9aip_ai_mode', true) ?: 'aggregate';
    
    if (!empty($selected_sources) && is_array($selected_sources)) {
        require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
        $sources_data = ci9aip_Agent_Pipeline::fetch_sources_data_for_preview($selected_sources, $ai_mode);
        if (!empty($sources_data)) {
            $context['sources'] = $sources_data;
            $context['ai_mode'] = $ai_mode;
        }
    }
    
    // Processar cada agent
    require_once ci9aip_AI_PROMPTS_DIR . 'variables-processor.php';
    
    foreach ($agents as &$agent) {
        if (!is_array($agent)) continue;
        
        // Processar instructions
        if (!empty($agent['instructions'])) {
            try {
                $agent['instructions_preview'] = ci9aip_Variables_Processor::process_variables($agent['instructions'], $context);
            } catch (Exception $e) {
                $agent['instructions_preview'] = $agent['instructions'];
            }
        } else {
            $agent['instructions_preview'] = '';
        }
        
        // Processar prompt_content
        if (!empty($agent['prompt_content'])) {
            try {
                $agent['prompt_content_preview'] = ci9aip_Variables_Processor::process_variables($agent['prompt_content'], $context);
            } catch (Exception $e) {
                $agent['prompt_content_preview'] = $agent['prompt_content'];
            }
        } else {
            $agent['prompt_content_preview'] = '';
        }
    }
    unset($agent); // Quebrar referência
    
    return $agents;
}

function ci9aip_render_agents_metabox($post) {
    echo '<div style="background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; border-radius: 4px;">';
    echo '<p style="margin-bottom: 10px;">Configure multiple AI agents to process content sequentially:</p>';
    
    try {
        // Usar novo sistema simples
        require_once ci9aip_PLUGIN_DIR . 'includes/ai-prompts/openai-service-simple.php';
        $simple_service = new ci9aip_OpenAI_Service_Simple();
        $model_options = $simple_service->get_all_models();

        require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
        $agents = ci9aip_Agent_Pipeline::get_agents($post);
        
        // Pré-processar variáveis para preview
        $agents = ci9aip_preprocess_agent_previews($agents, $post);
        // Normaliza IDs duplicados (id/assistant_id/thread_id) no LOAD
        try {
            $changed = false;
            $seenIds = [];
            $seenAssistant = [];
            $threads_map = get_post_meta($post->ID, 'ci9aip_agent_threads', true);
            if (!is_array($threads_map)) { $threads_map = []; }
            $new_threads_map = [];
            foreach ($agents as $agentIndex => &$currentAgent) {
                if (!is_array($currentAgent)) { continue; }
                // garante id único
                if (!isset($currentAgent['id']) || !is_string($currentAgent['id']) || $currentAgent['id'] === '' || isset($seenIds[$currentAgent['id']])) {
                    $currentAgent['id'] = wp_generate_uuid4();
                    $changed = true;
                }
                $seenIds[$currentAgent['id']] = true;
            }
            unset($currentAgent); // importante: quebra a referência do último elemento
            // Dedupe assistant_id: mantém o primeiro, limpa nos demais
            foreach ($agents as $agentIndex => &$currentAgent) {
                if (!empty($currentAgent['assistant_id']) && is_string($currentAgent['assistant_id'])) {
                    $aid = (string)$currentAgent['assistant_id'];
                    if (isset($seenAssistant[$aid])) {
                        $currentAgent['assistant_id'] = '';
                        $changed = true;
                    } else {
                        $seenAssistant[$aid] = true;
                    }
                }
            }
            unset($currentAgent); // importante: quebra a referência do último elemento
            // Reconstrói threads para apenas agent_ids existentes; não carrega para ids alterados
            foreach ($agents as $agItem) {
                $aid = (string)($agItem['id'] ?? '');
                if ($aid !== '' && isset($threads_map[$aid])) {
                    $thread = $threads_map[$aid];
                    // evita thread vazia e repetições
                    if (is_string($thread) && $thread !== '') {
                        if (!in_array($thread, $new_threads_map, true)) {
                            $new_threads_map[$aid] = $thread;
                        }
                    }
                }
            }
            if ($changed) {
                // Evitar sobrescrever meta durante o carregamento da tela (pode descartar edições recentes)
                if (function_exists('ci9aip_log')) { ci9aip_log('Agents normalized on load (no write)', ['post_id' => (int)$post->ID, 'agents' => count($agents), 'threads' => count($new_threads_map)]); }
            }
        } catch (Exception $e) { /* ignore */ }
        // Usar json_encode nativo com flags mais restritivas para garantir JSON válido
        $agents_json = json_encode($agents, JSON_HEX_QUOT | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE);
        
        // Validar se o JSON foi gerado corretamente
        if ($agents_json === false || json_last_error() !== JSON_ERROR_NONE) {
            // Fallback: tentar com flags ainda mais restritivas
            $agents_json = json_encode($agents);
            if ($agents_json === false) {
                // Último fallback: array vazio
                $agents_json = '[]';
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('Agents JSON encoding failed', [
                        'post_id' => (int)$post->ID,
                        'json_error' => json_last_error_msg(),
                        'agents_count' => count($agents)
                    ]);
                }
            }
        }
        
        if (function_exists('ci9aip_log')) { 
            ci9aip_log('Agents UI load', [
                'post_id' => (int)$post->ID, 
                'agents_count' => is_array($agents) ? count($agents) : 0,
                'agents_json_length' => strlen($agents_json),
                'agents_json_preview' => substr($agents_json, 0, 200),
                'json_valid' => json_decode($agents_json) !== null,
                'json_encoding_method' => 'native_json_encode_with_hex_flags'
            ]); 
        }
        ?>
        <div class="ci9aip-agents-ui">
            <div class="agents-header">
                <button type="button" class="btn btn--primary" id="aip-agent-add">
                    + <?php echo esc_html__('Add agent', 'ai-power'); ?>
                </button>
                <button type="button" class="btn btn--secondary" id="aip-test-pipeline">
                    <?php echo esc_html__('Execute Pipeline', 'ai-power'); ?>
                </button>
                <span id="aip-test-pipeline-status" class="pipeline-status"></span>
            </div>
            <div id="aip-agents-list"></div>
            <input type="hidden" id="ci9aip_agents_json" name="ci9aip_agents_json" value="<?php echo esc_attr($agents_json); ?>" />

        </div>
        <style>
            /* Agents Container */
            .ci9aip-agents-ui {
                background: #ffffff;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                padding: 20px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            }
            
            /* Agents Header */
            .agents-header {
                display: flex;
                gap: 12px;
                align-items: center;
                margin-bottom: 16px;
                padding-bottom: 12px;
                border-bottom: 1px solid #e0e0e0;
            }
            
            /* Ensure consistent button height in header */
            .agents-header .btn {
                min-height: 36px;
                height: 36px;
                box-sizing: border-box;
            }
            
            /* Control spinner size in header buttons */
            .agents-header .btn .spinner {
                width: 12px !important;
                height: 12px !important;
                min-height: 12px !important;
                flex-shrink: 0 !important;
                margin-left: 6px !important;
                vertical-align: middle !important;
                top: -2px !important;
            }
            
            .agents-status {
                margin: 8px 0;
                font-size: 12px;
                color: #646970;
                padding: 8px 12px;
                background: #f8f9fa;
                border-radius: 4px;
                border-left: 3px solid #2271b1;
            }
            
            .pipeline-status {
                font-size: 12px;
                color: #646970;
                margin-left: auto;
            }
            
            /* Button Styles */
            .btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 8px 16px;
                font-size: 13px;
                font-weight: 500;
                text-decoration: none;
                border: 1px solid transparent;
                border-radius: 6px;
                cursor: pointer;
                transition: all 0.2s ease;
                white-space: nowrap;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            }
            
            .btn:focus {
                outline: 2px solid #2271b1;
                outline-offset: 2px;
            }
            
            .btn:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }
            
            .btn--primary {
                background: #2271b1;
                border-color: #2271b1;
                color: white;
            }
            
            .btn--primary:hover:not(:disabled) {
                background: #135e96;
                border-color: #135e96;
                color: white;
                transform: translateY(-1px);
                box-shadow: 0 3px 8px rgba(34,113,177,0.3);
            }
            
            .btn--secondary {
                background: #f6f7f7;
                border-color: #c3c4c7;
                color: #2c3338;
            }
            
            .btn--secondary:hover:not(:disabled) {
                background: #e9e9ea;
                border-color: #8c8f94;
                color: #2c3338;
                transform: translateY(-1px);
                box-shadow: 0 3px 8px rgba(0,0,0,0.15);
            }
            
            /* Agent Cards */
            .aip-agent-card {
                background: #ffffff;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                margin-bottom: 16px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
                transition: all 0.2s ease;
                overflow: hidden;
            }
            
            .aip-agent-card:hover {
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                transform: translateY(-1px);
            }
            
            /* Agent Header */
            .aip-agent-head {
                background: #f8f9fa;
                border-bottom: 1px solid #e0e0e0;
                padding: 12px 16px;
                display: flex;
                align-items: center;
                gap: 12px;
                cursor: pointer;
                transition: background-color 0.2s ease;
            }
            
            .aip-agent-head:hover {
                background: #f0f1f2;
            }
            
            /* Agent Toggle (Expand/Collapse) */
            .aip-agent-toggle {
                cursor: pointer;
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 12px;
                font-weight: 500;
                color: #2271b1;
                transition: all 0.2s ease;
                user-select: none;
            }
            
            .aip-agent-toggle:hover {
                background: #e8f4fd;
                color: #135e96;
            }
            
            .aip-agent-head input[type="text"] {
                border: 1px solid #c3c4c7;
                border-radius: 4px;
                padding: 6px 10px;
                font-size: 13px;
                font-weight: 600;
                background: white;
                flex: 1;
                max-width: 200px;
            }
            
            .aip-agent-head input[type="text"]:focus {
                border-color: #2271b1;
                outline: none;
                box-shadow: 0 0 0 1px #2271b1;
            }
            
            .aip-agent-head input[type="checkbox"] {
                margin-right: 6px;
            }
            
            .aip-agent-head label {
                display: flex;
                align-items: center;
                font-size: 12px;
                color: #50575e;
                cursor: pointer;
            }
            
            .aip-agent-head button {
                padding: 4px 8px;
                font-size: 11px;
                border-radius: 4px;
                border: 1px solid #c3c4c7;
                background: white;
                color: #2c3338;
                cursor: pointer;
                transition: all 0.2s ease;
            }
            
            .aip-agent-head button:hover {
                border-color: #8c8f94;
                background: #f6f7f7;
            }
            
            .aip-agent-head .button-primary {
                background: #2271b1;
                border-color: #2271b1;
                color: white;
            }
            
            .aip-agent-head .button-primary:hover {
                background: #135e96;
                border-color: #135e96;
            }
            
            /* Agent Content */
            .aip-agent-content {
                padding: 16px;
                display: none;
                background: #fafbfc;
                border-top: 1px solid #e0e0e0;
            }
            
            .aip-agent-content.expanded {
                display: block;
            }
            
            .aip-agent-content .field-group {
                margin-bottom: 16px;
            }
            
            .aip-agent-content .field-group:last-child {
                margin-bottom: 0;
            }
            
            .aip-agent-content label {
                display: block;
                margin-bottom: 6px;
                font-size: 13px;
                font-weight: 600;
                color: #1d2327;
            }
            
            .aip-agent-content select,
            .aip-agent-content textarea {
                width: 100%;
                padding: 10px 12px;
                font-size: 13px;
                border: 1px solid #c3c4c7;
                border-radius: 6px;
                background: white;
                transition: border-color 0.2s ease, box-shadow 0.2s ease;
            }
            
            .aip-agent-content select:focus,
            .aip-agent-content textarea:focus {
                border-color: #2271b1;
                outline: none;
                box-shadow: 0 0 0 2px rgba(34,113,177,0.1);
            }
            
            .aip-agent-content textarea {
                min-height: 120px;
                resize: vertical;
                font-family: Consolas, Monaco, monospace;
                line-height: 1.5;
            }
            
            /* Test Output */
            .aip-test-box {
                background: #f8f9fa;
                border: 1px solid #e0e0e0;
                border-radius: 6px;
                padding: 16px;
                margin-top: 12px;
                border-left: 4px solid #2271b1;
            }
            
            .aip-test-box h3 {
                margin: 0 0 8px 0;
                font-size: 14px;
                color: #1d2327;
            }
            
            .aip-test-box p {
                margin: 0 0 8px 0;
                font-size: 12px;
                color: #50575e;
                line-height: 1.4;
            }
            
            .aip-post-content {
                background: white;
                border: 1px solid #e0e0e0;
                border-radius: 4px;
                padding: 12px;
                margin: 8px 0;
                font-size: 12px;
                line-height: 1.5;
            }
            
            /* Action Buttons */
            .aip-agent-actions {
                display: flex;
                gap: 6px;
                align-items: center;
                margin-left: auto;
            }
            
            .aip-agent-actions button {
                padding: 6px 10px;
                font-size: 11px;
                border-radius: 4px;
                border: 1px solid;
                cursor: pointer;
                transition: all 0.2s ease;
                display: inline-flex;
                align-items: center;
                gap: 4px;
                font-weight: 500;
            }
            
            .aip-mv-up,
            .aip-mv-down {
                background: #f6f7f7;
                border-color: #c3c4c7;
                color: #2c3338;
            }
            
            .aip-mv-up:hover,
            .aip-mv-down:hover {
                background: #e9e9ea;
                border-color: #8c8f94;
                transform: translateY(-1px);
            }
            
            .aip-duplicate {
                background: #2271b1;
                border-color: #2271b1;
                color: white;
            }
            
            .aip-duplicate:hover {
                background: #135e96;
                border-color: #135e96;
                transform: translateY(-1px);
            }
            
            .aip-test {
                background: #00a32a;
                border-color: #00a32a;
                color: white;
            }
            
            .aip-test:hover {
                background: #008a20;
                border-color: #008a20;
                transform: translateY(-1px);
            }
            
            .aip-remove {
                background: #dc3232;
                border-color: #dc3232;
                color: white;
            }
            
            .aip-remove:hover {
                background: #c32d2d;
                border-color: #c32d2d;
                transform: translateY(-1px);
            }
            
            /* Pipeline Test Output */
            #aip-test-output {
                background: #ffffff;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                padding: 16px;
                margin-top: 16px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            }
            
            /* Responsive */
            @media (max-width: 768px) {
                .agents-header {
                    flex-direction: column;
                    align-items: stretch;
                    gap: 8px;
                }
                
                .aip-agent-head {
                    flex-direction: column;
                    align-items: stretch;
                    gap: 8px;
                }
                
                .aip-agent-actions {
                    justify-content: center;
                    margin-left: 0;
                    margin-top: 8px;
                }
                
                .aip-agent-head input[type="text"] {
                    max-width: none;
                }
            }
            
            .aip-image-model-card--selected h5 {
                color: var(--ci9aip-accent-warning);
            }
            
            /* Cron preset selection cards */
            .aip-cron-preset:hover {
                border-color: var(--ci9aip-accent-success);
                box-shadow: var(--ci9aip-shadow-base);
                transform: translateY(-1px);
            }
            
            .aip-cron-preset--selected {
                border-color: var(--ci9aip-accent-success);
                background: var(--ci9aip-accent-success-light);
                box-shadow: var(--ci9aip-shadow-base);
                transform: translateY(-1px);
            }
            
            .aip-cron-preset--selected::after {
                content: '✓';
                position: absolute;
                top: var(--ci9aip-space-1);
                right: var(--ci9aip-space-1);
                background: var(--ci9aip-accent-success);
                color: white;
                width: 18px;
                height: 18px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
                font-weight: bold;
            }
            
            .ci9aip-agent-card { border:1px solid #e3e3e3; border-radius:6px; padding:12px; margin:10px 0; background:#fff; }
            .ci9aip-agent-head { display:flex; gap:8px; align-items:center; justify-content:space-between; }
            .ci9aip-agent-actions { display:flex; gap:6px; align-items:center; }
            .ci9aip-agent-content { display:none; margin-top:10px; }
            .ci9aip-agent-content.expanded { display:block; }
            .ci9aip-agent-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
            .ci9aip-agent-grid .full { grid-column:1 / -1; }
            .ci9aip-preview-box { background:#fafafa; border:1px dashed #ddd; padding:8px; border-radius:4px; font-size:12px; color:#444; margin-top:5px; white-space:pre-wrap; }
            
            /* Enhanced preview formatting */
            .aip-preview-box {
                background: #f8f9fa;
                border: 1px solid #e0e0e0;
                border-radius: 6px;
                padding: 12px;
                margin-top: 8px;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                line-height: 1.6;
            }
            
            .aip-preview-box .preview-text {
                 display: block;
                 font-size: 13px;
                 color: #2c3338;
                 white-space: pre-wrap;
                 word-wrap: break-word;
                 line-height: 1.6;
             }
            
            .aip-preview-box .preview-text strong {
                font-weight: 600;
                color: #1d2327;
            }
            
            .aip-preview-box .preview-text h1,
            .aip-preview-box .preview-text h2,
            .aip-preview-box .preview-text h3,
            .aip-preview-box .preview-text h4,
            .aip-preview-box .preview-text h5,
            .aip-preview-box .preview-text h6 {
                margin: 12px 0 6px 0;
                font-weight: 600;
                color: #1d2327;
                line-height: 1.3;
            }
            
            .aip-preview-box .preview-text h1 { font-size: 16px; }
            .aip-preview-box .preview-text h2 { font-size: 15px; }
            .aip-preview-box .preview-text h3 { font-size: 14px; }
            .aip-preview-box .preview-text h4,
            .aip-preview-box .preview-text h5,
            .aip-preview-box .preview-text h6 { font-size: 13px; }
            
            .aip-preview-box .preview-text br {
                line-height: 1.8;
            }
            
            /* Preview collapse/expand styles */
            .aip-preview-header {
                cursor: pointer;
                user-select: none;
                transition: all 0.2s ease;
            }
            
            .aip-preview-header:hover {
                background-color: #f0f0f0;
                border-radius: 3px;
                padding: 2px 4px;
                margin: -2px -4px;
            }
            
            .aip-preview-toggle {
                font-weight: bold;
            }
            
            .aip-toggle-icon {
                transition: transform 0.2s ease;
                display: inline-block;
            }
            
            .aip-preview-box.collapsed .aip-toggle-icon {
                transform: rotate(-90deg);
            }
            
            .aip-preview-content {
                transition: all 0.3s ease;
                overflow: hidden;
            }
            
            .aip-preview-box.collapsed .aip-preview-content {
                display: none !important;
            }
            
            .aip-preview-box:not(.collapsed) .aip-preview-content {
                display: block !important;
                animation: slideDown 0.3s ease;
            }
            
            @keyframes slideDown {
                from {
                    opacity: 0;
                    max-height: 0;
                }
                to {
                    opacity: 1;
                    max-height: 500px;
                }
            }
            .ci9aip-agent-toggle { cursor:pointer; color:#0073aa; text-decoration:underline; }
            .ci9aip-agent-summary { font-size:12px; color:#666; margin-left:10px; }
            .ci9aip-drag-handle { cursor:move; user-select:none; font-size:18px; color:#666; }
            .ci9aip-drag-handle:active { cursor:grabbing; }
            .ci9aip-agent-card.dragging { opacity:0.5; transform:rotate(2deg); }
            .ci9aip-agent-card.drag-over { border:2px dashed #0073aa; }
            .ci9aip-sort-placeholder { border:2px dashed #bbb; background:#f6f7f7; height:48px; border-radius:6px; }
            /* Validation styles */
            .ci9aip-invalid { border-color:#dc3232 !important; box-shadow:0 0 0 1px rgba(220,50,50,.25) !important; }
            .ci9aip-error { color:#dc3232; font-size:12px; margin-top:4px; display:block; }
            /* Test output styles */
            .ci9aip-test-box { border:1px solid #ddd; background:#fff; padding:10px; border-radius:6px; margin-top:8px; }
            .ci9aip-test-pre { background:#f7f7f7; border:1px dashed #ddd; padding:8px; white-space:pre-wrap; overflow:auto; border-radius:4px; }
            /* Preview de post (resultado dos testes) */
            .ci9aip-post-content { line-height:1.6; font-size:14px; color:#222; }
            .ci9aip-post-content p { margin:0 0 10px !important; }
            .ci9aip-post-content h1 { font-size:22px !important; font-weight:700 !important; margin:0.8em 0 0.4em !important; line-height:1.25 !important; color:#222 !important; }
            .ci9aip-post-content h2 { font-size:18px !important; font-weight:700 !important; margin:0.8em 0 0.4em !important; line-height:1.3 !important; color:#222 !important; }
            .ci9aip-post-content h3 { font-size:16px !important; font-weight:700 !important; margin:0.8em 0 0.4em !important; line-height:1.35 !important; color:#222 !important; }
            .ci9aip-post-content ul, .ci9aip-post-content ol { margin:0.6em 0 0.6em 1.4em; }
            .ci9aip-post-content li { margin:0.2em 0; }
            .ci9aip-post-content a { color:#0073aa; text-decoration:underline; }
            .ci9aip-post-content img { max-width:100%; height:auto; }
            /* Model Row - Flex layout para select + botão refresh */
            .aip-model-row {
                display: flex;
                align-items: stretch;
                gap: 0;
                border: 1px solid #8c8f94;
                border-radius: 4px;
                overflow: hidden;
                background: #fff;
            }
            
            .aip-model-row select.aip-model {
                flex: 1;
                border: none;
                border-radius: 0;
                outline: none;
                padding: 8px 12px;
                background: #fff;
                font-size: 14px;
                line-height: 1.4;
                height: auto;
                min-height: 36px;
            }
            
            .aip-model-row select.aip-model:focus {
                box-shadow: none;
                border: none;
            }
            
            /* Botão Refresh */
            .aip-refresh-models {
                border: none;
                border-left: 1px solid #8c8f94;
                background: #f6f7f7;
                padding: 8px 12px;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                min-width: 40px;
                transition: all 0.2s ease;
                color: #50575e;
            }
            
            .aip-refresh-models:hover {
                background: #e8e9ea;
                color: #2271b1;
            }
            
            .aip-refresh-models:disabled {
                opacity: 0.6;
                cursor: not-allowed;
                background: #f6f7f7;
            }
            
            .aip-refresh-models .dashicons {
                width: 18px;
                height: 18px;
                font-size: 18px;
                line-height: 1;
            }
            
            /* Animação de spinning */
            .aip-spinning {
                animation: aip-spin 1s linear infinite;
            }
            
            @keyframes aip-spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            /* Estado de loading */
            .aip-loading {
                background: #e8e9ea !important;
            }
            
            /* Focus state para toda a row */
            .aip-model-row:focus-within {
                border-color: #2271b1;
                box-shadow: 0 0 0 1px #2271b1;
            }
            
            @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            @media (max-width: 900px) { .ci9aip-agent-grid { grid-template-columns:1fr; } }
        </style>
        <?php
        // Enqueue external JS and pass data
        wp_enqueue_script('ci9aip-admin-agents', plugin_dir_url(__FILE__) . 'assets/ai-prompt-admin.js', ['jquery','jquery-ui-sortable'], null, true);
        
        // Debug log for models being passed to JavaScript
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Models being passed to JavaScript', [
                'model_count' => count($model_options),
                'models' => $model_options
            ]);
        }
        
        wp_localize_script('ci9aip-admin-agents', 'ci9aipData', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'livePreviewNonce' => wp_create_nonce('ci9aip_live_preview'),
            'saveNonce' => wp_create_nonce('ci9aip_save_agents'),
            'postId' => (int) $post->ID,
            'testNonce' => wp_create_nonce('ci9aip_test_agent'),
            'createNonce' => wp_create_nonce('ci9aip_create_post_from_agent_preview'),
            'modelOptions' => array_values($model_options),
            'i18n' => [
                'agentName' => __('Agent name', 'ai-power'),
                'enabled' => __('Enabled', 'ai-power'),
                'collapse' => __('Collapse', 'ai-power'),
                'expand' => __('Expand', 'ai-power'),
                'duplicate' => __('Duplicate', 'ai-power'),
                'testThisAgent' => __('Test this agent', 'ai-power'),
                'testThisAgentTooltip' => __('Executes all previous agents if needed, then tests this agent', 'ai-power'),
                'remove' => __('Remove', 'ai-power'),
                'model' => __('Model', 'ai-power'),
        
                'contentPrompt' => __('Content Prompt', 'ai-power'),
                'saving' => __('Saving…', 'ai-power'),
                'saved' => __('Saved', 'ai-power'),
                'saveError' => __('Save failed', 'ai-power'),
                'fixRequired' => __('Please fill Content Prompt for all agents.', 'ai-power'),
        
                'errorPromptRequired' => __('Content Prompt is required.', 'ai-power'),
                'testing' => __('Testing…', 'ai-power'),
                'testDone' => __('Test completed', 'ai-power'),
                'testFailed' => __('Test failed', 'ai-power'),
                'testPipeline' => __('Test post (pipeline)', 'ai-power'),
                'createThisPost' => __('Create this post', 'ai-power'),
                'creating' => __('Creating…', 'ai-power'),
                'edit' => __('Edit', 'ai-power'),
                'view' => __('View', 'ai-power'),
                'createdSuccess' => __('Post created successfully!', 'ai-power'),
                'refreshModels' => __('Refresh model list', 'ai-power'),
            ],
            'initialAgentsJSON' => $agents_json,
        ]);
        ?>
        <?php
        
    } catch (Exception $e) {
        echo '<p style="color: red;">Error loading agents: ' . esc_html($e->getMessage()) . '</p>';
        echo '<p>Debug info: AI_PROMPTS_DIR = ' . esc_html(ci9aip_AI_PROMPTS_DIR) . '</p>';
    }
    
    echo '</div>';
}

// AJAX: processa variáveis de um texto e retorna o resultado (para live preview)
add_action('wp_ajax_ci9aip_preview_variables', function(){
    check_ajax_referer('ci9aip_live_preview');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $text = isset($_POST['text']) ? (string) wp_unslash($_POST['text']) : '';
    $prompt_id = isset($_POST['prompt_id']) ? (int) $_POST['prompt_id'] : 0;
    
    $context = [];
    
    // Add sources context if prompt ID is provided and sources tag is detected
    if ($prompt_id > 0 && strpos($text, '[sources]') !== false) {
        $prompt_post = get_post($prompt_id);
        if ($prompt_post && $prompt_post->post_type === ci9aip_CPT_AI_PROMPT) {
            $selected_sources = get_post_meta($prompt_id, 'ci9aip_sources', true);
            $ai_mode = get_post_meta($prompt_id, 'ci9aip_ai_mode', true) ?: 'aggregate';
            
            if (!empty($selected_sources) && is_array($selected_sources)) {
                require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
                $sources_data = ci9aip_Agent_Pipeline::fetch_sources_data_for_preview($selected_sources, $ai_mode);
                if (!empty($sources_data)) {
                    $context['sources'] = $sources_data;
                    $context['ai_mode'] = $ai_mode;
                    if (function_exists('ci9aip_log')) { 
                        ci9aip_log('Sources data loaded for preview', [
                            'prompt_id' => $prompt_id, 
                            'source_count' => count($selected_sources),
                            'ai_mode' => $ai_mode
                        ]); 
                    }
                }
            }
        }
    }
    
    require_once ci9aip_AI_PROMPTS_DIR . 'variables-processor.php';
    $processed = ci9aip_Variables_Processor::process_variables($text, $context);
    wp_send_json_success($processed);
});

// AJAX: buscar dados reais das variáveis para preview
add_action('wp_ajax_ci9aip_get_variable_data', function(){
    check_ajax_referer('ci9aip_live_preview');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }
    
    $variable = isset($_POST['variable']) ? (string) wp_unslash($_POST['variable']) : '';
    if (function_exists('ci9aip_log')) { 
        ci9aip_log('Variable data requested', ['variable' => $variable]); 
    }
    $data = '';
    
    switch ($variable) {
        case 'categories':
            // Buscar categorias
            $categories = get_categories(['hide_empty' => false, 'number' => 100]);
            $data = [];
            foreach ($categories as $cat) {
                $data[] = [
                    'name' => $cat->name,
                    'description' => $cat->description,
                    'count' => (int)$cat->count
                ];
            }
            break;
        case 'site-name':
            $data = get_bloginfo('name');
            break;
        case 'site-url':
            $data = get_bloginfo('url');
            break;
        case 'site-description':
            $data = get_bloginfo('description');
            break;
        case 'date-now':
            $data = date_i18n(get_option('date_format'), current_time('timestamp'));
            break;
        case 'time-now':
            $data = date_i18n(get_option('time_format'), current_time('timestamp'));
            break;
        case 'day-name':
            $data = date_i18n('l', current_time('timestamp'));
            break;
        case 'month-name':
            $data = date_i18n('F', current_time('timestamp'));
            break;
        case 'author-1':
            $current_user = wp_get_current_user();
            $data = $current_user ? $current_user->display_name : '';
            break;
        case 'post-count':
            $counts = wp_count_posts();
            $data = isset($counts->publish) ? (int)$counts->publish : 0;
            break;
        case 'comment-count':
            $cc = wp_count_comments();
            $data = isset($cc->total_comments) ? (int)$cc->total_comments : 0;
            break;
        default:
            // Dynamic variables
            if (preg_match('/^recent-posts-status-(\w+)-max-(\d+)$/', $variable, $matches)) {
                $status = $matches[1];
                $max = (int)$matches[2];
                $args = [
                    'numberposts' => $max,
                    'orderby' => 'date',
                    'order' => 'DESC',
                ];
                if ($status !== 'any') { $args['post_status'] = $status; }
                $posts = get_posts($args);
                $data = [];
                foreach ($posts as $post) {
                    $data[] = [
                        'title' => $post->post_title,
                        'excerpt' => wp_trim_words($post->post_excerpt ?: $post->post_content, 20),
                        'status' => $post->post_status,
                        'date' => get_the_date('', $post->ID)
                    ];
                }
            } elseif (preg_match('/^recent-posts-max-(\d+)$/', $variable, $matches)) {
                $max = (int)$matches[1];
                $posts = get_posts([
                    'numberposts' => $max,
                    'post_status' => 'publish',
                    'orderby' => 'date',
                    'order' => 'DESC'
                ]);
                $data = [];
                foreach ($posts as $post) {
                    $data[] = [
                        'title' => $post->post_title,
                        'excerpt' => wp_trim_words($post->post_excerpt ?: $post->post_content, 20),
                        'status' => $post->post_status,
                        'date' => get_the_date('', $post->ID)
                    ];
                }
            } elseif (preg_match('/^popular-posts-max-(\d+)$/', $variable, $matches)) {
                $max = (int)$matches[1];
                $posts = get_posts([
                    'numberposts' => $max,
                    'post_status' => 'publish',
                    'orderby' => 'comment_count',
                    'order' => 'DESC'
                ]);
                $data = [];
                foreach ($posts as $post) {
                    $data[] = [
                        'title' => $post->post_title,
                        'excerpt' => wp_trim_words($post->post_excerpt ?: $post->post_content, 20),
                        'comments' => (int)$post->comment_count,
                        'date' => get_the_date('', $post->ID)
                    ];
                }
            }
            break;
    }
    
    if (function_exists('ci9aip_log')) { 
        ci9aip_log('Variable data response', ['variable' => $variable, 'data_type' => gettype($data), 'data_length' => is_string($data) ? strlen($data) : (is_array($data) ? count($data) : 0)]); 
    }
    wp_send_json_success($data);
});

// AJAX: salvar agents (autosave)
add_action('wp_ajax_ci9aip_save_agents', function(){
    check_ajax_referer('ci9aip_save_agents');
    $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    if (!$post_id) { wp_send_json_error(['message'=>'missing post_id'], 400); }
    if (!current_user_can('edit_post', $post_id)) { wp_send_json_error(['message'=>'forbidden'], 403); }
    $raw = isset($_POST['agents_json']) ? (string) wp_unslash($_POST['agents_json']) : '';
    if (function_exists('ci9aip_log')) { ci9aip_log('Agents autosave: incoming JSON', ['post_id' => (int)$post_id, 'length' => strlen($raw)]); }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $raw);
        $decoded = json_decode($clean, true);
        if (!is_array($decoded)) {
            if (function_exists('ci9aip_log')) { ci9aip_log('Agents autosave: decode failed', ['post_id' => (int)$post_id, 'error' => json_last_error_msg()]); }
            wp_send_json_error(['message'=>'invalid json'], 400);
        }
    }
    // Ensure at least one enabled
    $anyEnabled = false; 
    foreach ($decoded as $tempIndex => &$tempAgent) { 
        if (!empty($tempAgent['enabled'])) { $anyEnabled = true; break; } 
    }
    unset($tempAgent);
    if (!$anyEnabled && isset($decoded[0])) { $decoded[0]['enabled'] = true; }
    // Normalize duplicated ids and assistant ids on SAVE (autosave)
    try {
        $seenIds = [];
        $seenAssistant = [];
        $seenThreads = [];
        foreach ($decoded as $idx => &$currentAgent) {
            if (!is_array($currentAgent)) continue;
            
            // Check for duplicate or invalid IDs and regenerate
            $originalId = isset($currentAgent['id']) ? (string)$currentAgent['id'] : '';
            if ($originalId === '' || isset($seenIds[$originalId])) {
                $newId = wp_generate_uuid4();
                if (function_exists('ci9aip_log')) {
            ci9aip_log('Agent ID collision detected, regenerating', [
                        'original_id' => $originalId, 
                        'new_id' => $newId, 
                        'agent_name' => $currentAgent['name'] ?? 'Unknown'
                    ]); 
                }
                $currentAgent['id'] = $newId;
                // Clear assistant/thread data when ID changes
                $currentAgent['assistant_id'] = '';
                $currentAgent['thread_id'] = '';
            }
            $seenIds[$currentAgent['id']] = true;
        }
        unset($currentAgent);
        
        // Check for duplicate assistant IDs and clear them
        foreach ($decoded as $idx => &$currentAgent) {
            if (!empty($currentAgent['assistant_id']) && is_string($currentAgent['assistant_id'])) {
                $aid = (string)$currentAgent['assistant_id'];
                if (isset($seenAssistant[$aid])) { 
                    if (function_exists('ci9aip_log')) {
            ci9aip_log('Duplicate assistant_id detected, clearing', [
                            'assistant_id' => $aid,
                            'agent_id' => $currentAgent['id'] ?? 'unknown',
                            'agent_name' => $currentAgent['name'] ?? 'Unknown'
                        ]); 
                    }
                    $currentAgent['assistant_id'] = ''; 
                } else { 
                    $seenAssistant[$aid] = true; 
                }
            }
            
            // Check for duplicate thread IDs and clear them
            if (!empty($currentAgent['thread_id']) && is_string($currentAgent['thread_id'])) {
                $tid = (string)$currentAgent['thread_id'];
                if (isset($seenThreads[$tid])) {
                    if (function_exists('ci9aip_log')) {
            ci9aip_log('Duplicate thread_id detected, clearing', [
                            'thread_id' => $tid,
                            'agent_id' => $currentAgent['id'] ?? 'unknown',
                            'agent_name' => $currentAgent['name'] ?? 'Unknown'
                        ]); 
                    }
                    $currentAgent['thread_id'] = '';
                } else {
                    $seenThreads[$tid] = true;
                }
            }
        }
        unset($currentAgent);
        // Rebuild threads for existing ids only
        $threads_map = get_post_meta($post_id, 'ci9aip_agent_threads', true);
        if (is_array($threads_map)) {
            $new_map = [];
            foreach ($decoded as $ag) { $aid = (string)($ag['id'] ?? ''); if ($aid !== '' && isset($threads_map[$aid])) { $new_map[$aid] = $threads_map[$aid]; } }
            update_post_meta($post_id, 'ci9aip_agent_threads', $new_map);
        }
    } catch (Exception $e) { /* ignore */ }
    // Se houver assistant_ids antigos em agents que não existem mais, apagar assistentes na OpenAI
    try {
        $existing = get_post_meta($post_id, 'ci9aip_agents', true);
        $existing = is_array($existing) ? $existing : [];
        $existingById = [];
        foreach ($existing as $e) { if (is_array($e) && !empty($e['id'])) { $existingById[(string)$e['id']] = $e; } }
        $newIds = [];
        foreach ($decoded as $n) { if (is_array($n) && !empty($n['id'])) { $newIds[(string)$n['id']] = true; } }
        foreach ($existingById as $eid => $edata) {
            if (!isset($newIds[$eid]) && !empty($edata['assistant_id']) && strpos((string)$edata['assistant_id'], 'asst_') === 0) {
                // Assistants removidos - não é mais necessário deletar
                if (function_exists('ci9aip_log')) { 
                    ci9aip_log('Agent removed (assistants disabled)', [
                        'post_id' => $post_id,
                        'agent_id' => $eid,
                        'assistant_id' => (string)$edata['assistant_id']
                    ]);
                }
            }
        }
        // Limpa threads de agentes removidos
        $threads_map = get_post_meta($post_id, 'ci9aip_agent_threads', true);
        if (is_array($threads_map)) {
            $changed = false;
            foreach (array_keys($threads_map) as $aid) {
                if (!isset($newIds[(string)$aid])) { unset($threads_map[$aid]); $changed = true; }
            }
            if ($changed) { update_post_meta($post_id, 'ci9aip_agent_threads', $threads_map); }
        }
    } catch (Exception $e) { /* ignore */ }
    $saved = update_post_meta($post_id, 'ci9aip_agents', $decoded);
    if (function_exists('ci9aip_log')) { ci9aip_log('Agents autosave: updated meta (array)', ['post_id' => (int)$post_id, 'saved' => (bool)$saved, 'count' => count($decoded)]); }
    wp_send_json_success(['saved' => (bool)$saved, 'count' => count($decoded)]);
});

// AJAX: testar pipeline (post completo)
add_action('wp_ajax_ci9aip_test_pipeline', function(){
    check_ajax_referer('ci9aip_test_agent');
    $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    if (!$post_id) { wp_send_json_error(['message'=>'missing post_id'], 400); }
    if (!current_user_can('edit_post', $post_id)) { wp_send_json_error(['message'=>'forbidden'], 403); }
    $prompt_post = get_post($post_id);
    if (!$prompt_post || $prompt_post->post_type !== ci9aip_CPT_AI_PROMPT) { wp_send_json_error(['message'=>'invalid prompt'], 400); }
    require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
    
    // CACHE CLEANUP: Limpar todos os dados temporários antes de iniciar
    delete_post_meta($prompt_post->ID, 'ci9aip_agents_temp');
    
    // CACHE CLEANUP: Limpar qualquer cache relacionado ao prompt
    $cache_keys_to_clear = [
        'ci9aip_prompt_cache_' . $prompt_post->ID,
        'ci9aip_agent_results_' . $prompt_post->ID,
        'ci9aip_variables_cache_' . $prompt_post->ID
    ];
    foreach ($cache_keys_to_clear as $key) {
        delete_transient($key);
    }
    
    // CACHE CLEANUP: Limpar cache de modelos OpenAI para forçar atualização
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_ci9aip_openai_models_%' OR option_name LIKE '_transient_timeout_ci9aip_openai_models_%' OR option_name LIKE '_transient_ci9aip_simple_models_%' OR option_name LIKE '_transient_timeout_ci9aip_simple_models_%'");
    
    // CACHE CLEANUP: Limpar cache de modelos OpenAI para forçar atualização
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_ci9aip_openai_models_%' OR option_name LIKE '_transient_timeout_ci9aip_openai_models_%' OR option_name LIKE '_transient_ci9aip_simple_models_%' OR option_name LIKE '_transient_timeout_ci9aip_simple_models_%'");
    
    // Verificar se há dados atuais dos agentes enviados da tela
    $current_agents_data = isset($_POST['current_agents_data']) ? $_POST['current_agents_data'] : '';
    $current_instructions = isset($_POST['current_instructions']) ? $_POST['current_instructions'] : '';
    $current_prompt_content = isset($_POST['current_prompt_content']) ? $_POST['current_prompt_content'] : '';
    $use_current_data = false;
    
    if (!empty($current_agents_data)) {
        $decoded_agents = json_decode(stripslashes($current_agents_data), true);
        if (is_array($decoded_agents) && !empty($decoded_agents)) {
            // Temporariamente salvar os dados atuais para uso no pipeline
            update_post_meta($prompt_post->ID, 'ci9aip_agents_temp', $current_agents_data);
            $use_current_data = true;
        }
    }
    
    // Salvar temporariamente dados atuais de instruções e prompt content se fornecidos
    if (!empty($current_instructions)) {
        update_post_meta($prompt_post->ID, 'ci9aip_instructions_temp', $current_instructions);
    }
    
    if (!empty($current_prompt_content)) {
        update_post_meta($prompt_post->ID, 'ci9aip_prompt_content_temp', $current_prompt_content);
    }
    
    $result = ci9aip_Agent_Pipeline::run_pipeline($prompt_post, '', null, null, true);
    
    // Limpar dados temporários após execução
    if ($use_current_data) {
        delete_post_meta($prompt_post->ID, 'ci9aip_agents_temp');
    }
    // Limpar sempre os dados temporários de instruções e prompt content
    delete_post_meta($prompt_post->ID, 'ci9aip_instructions_temp');
    delete_post_meta($prompt_post->ID, 'ci9aip_prompt_content_temp');
    
    if (ci9aip_is_wp_error($result)) { wp_send_json_error(['message'=>$result->get_error_message()], 500); }
    // O resultado é gerado dinamicamente pelo pipeline para o último agente
    wp_send_json_success(['result' => $result]);
});

// AJAX: testar um agent até o alvo (executa todos os anteriores se necessário)
add_action('wp_ajax_ci9aip_test_agent', function(){
    check_ajax_referer('ci9aip_test_agent');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $prompt_id = isset($_POST['prompt_id']) ? (int) $_POST['prompt_id'] : 0;
    $agent_id = isset($_POST['agent_id']) ? (string) $_POST['agent_id'] : '';
    if (!$prompt_id || !$agent_id) {
        wp_send_json_error(['message' => 'missing params'], 400);
    }
    $prompt_post = get_post($prompt_id);
    if (!$prompt_post || $prompt_post->post_type !== ci9aip_CPT_AI_PROMPT) {
        wp_send_json_error(['message' => 'invalid prompt'], 400);
    }
    require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
    
    // CACHE CLEANUP: Limpar todos os dados temporários antes de iniciar
    delete_post_meta($prompt_post->ID, 'ci9aip_agents_temp');
    
    // CACHE CLEANUP: Limpar qualquer cache relacionado ao prompt
    $cache_keys_to_clear = [
        'ci9aip_prompt_cache_' . $prompt_post->ID,
        'ci9aip_agent_results_' . $prompt_post->ID,
        'ci9aip_variables_cache_' . $prompt_post->ID
    ];
    foreach ($cache_keys_to_clear as $key) {
        delete_transient($key);
    }
    
    // Verificar se há dados atuais dos agentes enviados da tela
    $current_agents_data = isset($_POST['current_agents_data']) ? $_POST['current_agents_data'] : '';
    $current_instructions = isset($_POST['current_instructions']) ? $_POST['current_instructions'] : '';
    $current_prompt_content = isset($_POST['current_prompt_content']) ? $_POST['current_prompt_content'] : '';
    $use_current_data = false;
    
    if (!empty($current_agents_data)) {
        $decoded_agents = json_decode(stripslashes($current_agents_data), true);
        if (is_array($decoded_agents) && !empty($decoded_agents)) {
            // Temporariamente salvar os dados atuais para uso no pipeline
            update_post_meta($prompt_post->ID, 'ci9aip_agents_temp', $current_agents_data);
            $use_current_data = true;
            
            if (function_exists('ci9aip_log')) {
                ci9aip_log('Using current agents data from screen', [
                    'prompt_id' => $prompt_id,
                    'agents_count' => count($decoded_agents),
                    'target_agent_id' => $agent_id
                ]);
            }
        }
    }
    
    // Salvar temporariamente dados atuais de instruções e prompt content se fornecidos
    if (!empty($current_instructions)) {
        update_post_meta($prompt_post->ID, 'ci9aip_instructions_temp', $current_instructions);
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Using current instructions from screen', ['prompt_id' => $prompt_id]);
        }
    }
    
    if (!empty($current_prompt_content)) {
        update_post_meta($prompt_post->ID, 'ci9aip_prompt_content_temp', $current_prompt_content);
        if (function_exists('ci9aip_log')) {
            ci9aip_log('Using current prompt content from screen', ['prompt_id' => $prompt_id]);
        }
    }
    
    if (function_exists('ci9aip_log')) {
            ci9aip_log('Test agent requested', [
            'prompt_id' => $prompt_id,
            'target_agent_id' => $agent_id,
            'using_current_data' => $use_current_data
        ]);
    }
    
    // Executa o pipeline ATÉ o agente alvo (incluindo agentes anteriores se necessário)
    // O pipeline vai automaticamente executar todos os agentes anteriores necessários
    $result = ci9aip_Agent_Pipeline::run_pipeline($prompt_post, '', null, $agent_id, true); // generate_image = true para permitir imagem no teste
    
    // Limpar dados temporários após execução
    if ($use_current_data) {
        delete_post_meta($prompt_post->ID, 'ci9aip_agents_temp');
    }
    if (ci9aip_is_wp_error($result)) {
        wp_send_json_error(['message' => $result->get_error_message()], 500);
    }
    
    if (function_exists('aip_log')) {
        aip_log('Test agent completed', [
            'prompt_id' => $prompt_id,
            'target_agent_id' => $agent_id,
            'result_type' => gettype($result)
        ]);
    }
    
    // Manually encode and send JSON to debug potential wp_send_json_success issues
    header('Content-Type: application/json; charset=' . get_option('blog_charset'));
    echo json_encode(['success' => true, 'data' => ['result' => $result]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    wp_die(); // Terminate script cleanly
});



// AJAX: verificar se agente pode ser executado (pré-requisitos)
add_action('wp_ajax_ci9aip_check_agent_prerequisites', function(){
    check_ajax_referer('ci9aip_test_agent');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $prompt_id = isset($_POST['prompt_id']) ? (int) $_POST['prompt_id'] : 0;
    $agent_id = isset($_POST['agent_id']) ? (string) $_POST['agent_id'] : '';
    if (!$prompt_id || !$agent_id) {
        wp_send_json_error(['message' => 'missing params'], 400);
    }
    $prompt_post = get_post($prompt_id);
    if (!$prompt_post || $prompt_post->post_type !== ci9aip_CPT_AI_PROMPT) {
        wp_send_json_error(['message' => 'invalid prompt'], 400);
    }
    require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
    
    $can_execute = ci9aip_Agent_Pipeline::can_execute_agent($prompt_post, $agent_id);
    wp_send_json_success(['can_execute' => $can_execute]);
});

// AJAX: criar post a partir do preview do agente (na tela de AI Prompt)
add_action('wp_ajax_ci9aip_create_post_from_agent_preview', function(){
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }
    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'ci9aip_create_post_from_agent_preview')) {
        wp_send_json_error(['message' => 'invalid nonce'], 403);
    }
    $prompt_id = isset($_POST['prompt_id']) ? (int) $_POST['prompt_id'] : 0;
    $prompt_post = get_post($prompt_id);
    if (!$prompt_post || $prompt_post->post_type !== ci9aip_CPT_AI_PROMPT) {
        wp_send_json_error(['message' => 'invalid prompt'], 400);
    }
    $raw = isset($_POST['payload']) ? (string) wp_unslash($_POST['payload']) : '';
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        wp_send_json_error(['message' => 'invalid payload'], 400);
    }
    $title = sanitize_text_field($data['title'] ?? '');
    $content = (string)($data['content'] ?? '');
    $excerpt = sanitize_text_field($data['excerpt'] ?? '');
    $tags = isset($data['tags']) && is_array($data['tags']) ? array_map('sanitize_text_field', $data['tags']) : [];
    $image_url = isset($data['image_url']) ? esc_url_raw($data['image_url']) : '';

    // Autor, status e categoria do AI Prompt
    $status = get_post_meta($prompt_id, 'ci9aip_status', true) ?: 'draft';
    $author_id = (int) get_post_meta($prompt_id, 'ci9aip_author_id', true);
    if (!$author_id) { $author_id = get_current_user_id(); }
    $category = get_post_meta($prompt_id, 'ci9aip_category', true);

    $post_data = [
        'post_title' => $title ?: __('Untitled', 'ai-power'),
        'post_content' => $content,
        'post_excerpt' => $excerpt,
        'post_status' => $status,
        'post_type' => 'post',
        'post_author' => $author_id,
    ];
    if ($category) { $post_data['post_category'] = [$category]; }
    $new_id = wp_insert_post($post_data);
    if (ci9aip_is_wp_error($new_id)) {
        wp_send_json_error(['message' => $new_id->get_error_message()], 500);
    }
    if (!empty($tags)) { wp_set_post_tags($new_id, $tags); }

    if (!empty($image_url)) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $tmp = ci9aip_download_url($image_url);
        if (!ci9aip_is_wp_error($tmp)) {
            $clean_name = sanitize_title($title) . '-' . time() . '.png';
            $file_array = [ 'name' => $clean_name, 'tmp_name' => $tmp ];
            $att_id = ci9aip_media_handle_sideload($file_array, $new_id);
            if (!ci9aip_is_wp_error($att_id)) { ci9aip_set_post_thumbnail($new_id, $att_id); } else { @unlink($tmp); }
        }
    }

    $resp = [
        'post' => [
            'id' => $new_id,
            'edit_url' => ci9aip_get_edit_post_link($new_id, 'raw'),
            'view_url' => ci9aip_get_permalink($new_id),
        ]
    ];
    wp_send_json_success($resp);
});

// AJAX: refresh model list from OpenAI API (VERSÃO SIMPLIFICADA)
add_action('wp_ajax_ci9aip_refresh_models', function(){
    check_ajax_referer('ci9aip_save_agents', '_wpnonce');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }
    
    // Usar o novo sistema simples
    require_once ci9aip_PLUGIN_DIR . 'includes/ai-prompts/openai-service-simple.php';
    $simple_service = new ci9aip_OpenAI_Service_Simple();
    
    // Buscar novos modelos
    $model_options = $simple_service->get_all_models();
    
    if (!is_array($model_options) || empty($model_options)) {
        wp_send_json_error(['message' => 'Failed to fetch models from OpenAI API'], 500);
    }
    
    if (function_exists('ci9aip_log')) {
        ci9aip_log('SIMPLE REFRESH: Model list refreshed', ['count' => count($model_options)]);
    }
    
    wp_send_json_success($model_options);
});

// Botão lateral: Criar post agora


// Salvar campos e tratar clique do botão "Criar um post agora"
add_action('save_post_' . ci9aip_CPT_AI_PROMPT, function($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['ci9aip_nonce']) || !wp_verify_nonce($_POST['ci9aip_nonce'], 'ci9aip_save_prompt')) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $fields = ['ci9aip_instructions','ci9aip_model','ci9aip_prompt_content','ci9aip_cron','ci9aip_category','ci9aip_status','ci9aip_author_id','ci9aip_image_model','ci9aip_ai_mode'];
    foreach ($fields as $field) {
        if (isset($_POST[$field])) {
            if ($field === 'ci9aip_instructions' || $field === 'ci9aip_prompt_content') {
                update_post_meta($post_id, $field, sanitize_textarea_field($_POST[$field]));
            } else {
                update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
            }
        }
    }

    // Checkbox: não gerar imagem de destaque
    if (isset($_POST['ci9aip_no_featured_image']) && $_POST['ci9aip_no_featured_image'] === '1') {
        update_post_meta($post_id, 'ci9aip_no_featured_image', '1');
    } else {
        delete_post_meta($post_id, 'ci9aip_no_featured_image');
    }

    // Sources selection (from hidden field)
    if (isset($_POST['ci9aip_sources_hidden'])) {
        $sources_json = wp_unslash($_POST['ci9aip_sources_hidden']);
        $sources = json_decode($sources_json, true);
        if (is_array($sources)) {
            $sources = array_map('intval', $sources);
            $sources = array_filter($sources, function($id) { return $id > 0; });
            update_post_meta($post_id, 'ci9aip_sources', $sources);
        } else {
            delete_post_meta($post_id, 'ci9aip_sources');
        }
    } else {
        delete_post_meta($post_id, 'ci9aip_sources');
    }

    // Salva agents (pipeline)
    if (isset($_POST['ci9aip_agents_json'])) {
        $raw = isset($_POST['ci9aip_agents_json']) ? (string) wp_unslash($_POST['ci9aip_agents_json']) : '';
        if (function_exists('aip_log')) { aip_log('Agents submit save: incoming JSON', ['post_id' => (int)$post_id, 'length' => strlen($raw), 'tail' => substr($raw, -200)]); }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            // Tenta uma segunda vez removendo caracteres de controle e BOM
            $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $raw);
            $decoded = json_decode($clean, true);
            if (!is_array($decoded)) {
                if (function_exists('aip_log')) { aip_log('Agents submit save: decode failed', ['post_id' => (int)$post_id, 'error' => json_last_error_msg(), 'clean_tail' => substr($clean, -200)]); }
            }
        }
        if (is_array($decoded)) {
            if (function_exists('aip_log')) {
                $dbg = [];
                foreach ($decoded as $i => $ag) { $dbg[] = ['i' => $i, 'id' => (string)($ag['id'] ?? ''), 'name' => mb_substr((string)($ag['name'] ?? ''), 0, 60), 'enabled' => !empty($ag['enabled'])]; }
                aip_log('Agents submit save: decoded summary BEFORE processing', ['post_id' => (int)$post_id, 'count' => count($decoded), 'agents' => $dbg]);
            }
            // Normalização: alguns ambientes entregam espaços como '+' no corpo x-www-form-urlencoded
            // Garante consistência visual dos campos textuais
            foreach ($decoded as $idx => &$ag) {
                if (!is_array($ag)) { continue; }
                foreach (['name','instructions','prompt_content','image_model','created_at','updated_at'] as $key) {
                    if (isset($ag[$key]) && is_string($ag[$key])) {
                        $ag[$key] = str_replace('+', ' ', $ag[$key]);
                    }
                }
            }
            unset($ag);
            // Sanitize: remover campos temporários, garantir IDs únicos, mapear threads
            $seenIds = [];
            $dupCount = 0;
            $idMap = [];
            foreach ($decoded as $idx => &$currentAgent) {
                // Preservar __lastTestResult para manter preview após refresh
                // if (isset($currentAgent['__lastTestResult'])) { unset($currentAgent['__lastTestResult']); }
                $oldId = isset($currentAgent['id']) && is_string($currentAgent['id']) ? $currentAgent['id'] : '';
                if ($oldId === '' || isset($seenIds[$oldId])) {
                    $newId = wp_generate_uuid4();
                    $idMap[$oldId] = $newId;
                    $currentAgent['id'] = $newId;
                    $dupCount++;
                    unset($currentAgent['assistant_id']); // se gerou novo id, não herda assistant
                }
                $seenIds[$currentAgent['id']] = true;
            }
            unset($currentAgent);
            if ($dupCount > 0 && function_exists('aip_log')) { aip_log('Agents submit save: fixed duplicate IDs', ['post_id' => (int)$post_id, 'duplicates_fixed' => $dupCount]); }
            // Deduplicar assistant_id: mantém o primeiro
            $seenAssistant = [];
            foreach ($decoded as $idx => &$currentAgent) {
                if (!empty($currentAgent['assistant_id']) && is_string($currentAgent['assistant_id'])) {
                    $aid = (string)$currentAgent['assistant_id'];
                    if (isset($seenAssistant[$aid])) { unset($currentAgent['assistant_id']); }
                    else { $seenAssistant[$aid] = true; }
                }
            }
            unset($currentAgent);
            // Remapear threads conforme idMap
            if (!empty($idMap)) {
                $threads_map = get_post_meta($post_id, 'ci9aip_agent_threads', true);
                if (is_array($threads_map)) {
                    $new_threads = [];
                    foreach ($threads_map as $aid => $thread) {
                        $newKey = isset($idMap[$aid]) ? $idMap[$aid] : $aid;
                        if (is_string($newKey) && $newKey !== '' && is_string($thread) && $thread !== '') {
                            $new_threads[$newKey] = $thread;
                        }
                    }
                    update_post_meta($post_id, 'ci9aip_agent_threads', $new_threads);
                }
            }
            // Limpa Assistants de agentes removidos na OpenAI (save_post)
            try {
                $existing = get_post_meta($post_id, 'ci9aip_agents', true);
                $existing = is_array($existing) ? $existing : [];
                $existingById = [];
                foreach ($existing as $e) { if (is_array($e) && !empty($e['id'])) { $existingById[(string)$e['id']] = $e; } }
                $newIds = [];
                foreach ($decoded as $n) { if (is_array($n) && !empty($n['id'])) { $newIds[(string)$n['id']] = true; } }
                foreach ($existingById as $eid => $edata) {
                    if (!isset($newIds[$eid]) && !empty($edata['assistant_id']) && strpos((string)$edata['assistant_id'], 'asst_') === 0) {
                        // Assistants removidos - não é mais necessário deletar
                        if (function_exists('aip_log')) { 
                            aip_log('Agent removed (assistants disabled - submit)', [
                                'post_id' => $post_id,
                                'agent_id' => $eid,
                                'assistant_id' => (string)$edata['assistant_id']
                            ]);
                        }
                    }
                }
            } catch (Exception $e) { /* ignore */ }
            // Garante ao menos um habilitado
            $anyEnabled = false; 
            foreach ($decoded as $tempIdx => &$tempAg) { 
                if (!empty($tempAg['enabled'])) { $anyEnabled = true; break; } 
            }
            unset($tempAg);
            if (!$anyEnabled && isset($decoded[0])) { $decoded[0]['enabled'] = true; }
            // Log final antes de salvar
            if (function_exists('aip_log')) {
                $finalDbg = [];
                foreach ($decoded as $i => $ag) { $finalDbg[] = ['i' => $i, 'id' => (string)($ag['id'] ?? ''), 'name' => mb_substr((string)($ag['name'] ?? ''), 0, 60), 'enabled' => !empty($ag['enabled'])]; }
                aip_log('Agents submit save: FINAL data before save', ['post_id' => (int)$post_id, 'count' => count($decoded), 'agents' => $finalDbg]);
            }
            $saved = update_post_meta($post_id, 'ci9aip_agents', $decoded);
            if (function_exists('aip_log')) { aip_log('Agents submit save: updated meta (array)', ['post_id' => (int)$post_id, 'saved' => (bool)$saved, 'count' => count($decoded)]); }
        }
    } else {
        if (function_exists('aip_log')) { aip_log('Agents submit save: missing ci9aip_agents_json', ['post_id' => (int)$post_id]); }
    }

});

// AJAX: Refresh image models from OpenAI API
add_action('wp_ajax_ci9aip_refresh_image_models', function(){
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => __('Permission denied', 'ai-power')], 403);
    }
    
    check_ajax_referer('ci9aip_refresh_image_models');
    
    try {
        // Force reload from API
        require_once ci9aip_PLUGIN_DIR . 'includes/ai-prompts/openai-service.php';
        $service = new ci9aip_OpenAI_Service();
        $models = $service->list_image_models();
        
        if (empty($models)) {
            wp_send_json_error(['message' => __('No image models found in OpenAI API', 'ai-power')], 400);
        }
        
        wp_send_json_success([
            'models' => $models,
            'message' => sprintf(__('Found %d image models from OpenAI API', 'ai-power'), count($models))
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => $e->getMessage()], 500);
    }
});

// AJAX: Validate cron expression
add_action('wp_ajax_ci9aip_validate_cron', function(){
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => __('Permission denied', 'ai-power')], 403);
    }
    
    check_ajax_referer('ci9aip_validate_cron');
    
    $cron_expression = sanitize_text_field($_POST['cron_expression'] ?? '');
    
    if (empty($cron_expression)) {
        wp_send_json_error(['message' => __('Cron expression cannot be empty', 'ai-power')], 400);
    }
    
    try {
        // Use the Cron library to validate
        $cron = new \Cron\CronExpression($cron_expression);
        
        // Get next 5 run times (using UTC for consistency)
        $now = new DateTime('now', new DateTimeZone('UTC'));
        $next_runs = [];
        
        for ($i = 0; $i < 5; $i++) {
            $next_run = $cron->getNextRunDate($now, $i);
            // Convert to WordPress timezone for display
            $next_run->setTimezone(wp_timezone());
            $next_runs[] = $next_run->format('Y-m-d H:i:s T');
        }
        
        // Get human-readable description
        $description = ci9aip_get_cron_description($cron_expression);
        
        wp_send_json_success([
            'message' => sprintf(__('Valid cron expression: %s', 'ai-power'), $description),
            'next_runs' => $next_runs,
            'description' => $description
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => sprintf(__('Invalid cron expression: %s', 'ai-power'), $e->getMessage())], 400);
    }
});

/**
 * Get human-readable description of cron expression
 */
function ci9aip_get_cron_description($cron_expression) {
    $descriptions = [
        '0 */6 * * *' => __('Every 6 hours', 'ai-power'),
        '0 */12 * * *' => __('Every 12 hours', 'ai-power'),
        '0 0 * * *' => __('Daily at midnight', 'ai-power'),
        '0 9 * * *' => __('Daily at 9 AM', 'ai-power'),
        '0 0 * * 1' => __('Weekly on Monday at midnight', 'ai-power'),
        '0 0 1 * *' => __('Monthly on the 1st at midnight', 'ai-power'),
        '*/15 * * * *' => __('Every 15 minutes', 'ai-power'),
        '*/30 * * * *' => __('Every 30 minutes', 'ai-power'),
        '0 */1 * * *' => __('Every hour', 'ai-power'),
        '0 */2 * * *' => __('Every 2 hours', 'ai-power'),
        '0 */4 * * *' => __('Every 4 hours', 'ai-power'),
        '0 */8 * * *' => __('Every 8 hours', 'ai-power'),
    ];
    
    if (isset($descriptions[$cron_expression])) {
        return $descriptions[$cron_expression];
    }
    
    // Try to parse and describe
    $parts = explode(' ', $cron_expression);
    if (count($parts) === 5) {
        list($minute, $hour, $day, $month, $dow) = $parts;
        
        $desc_parts = [];
        
        // Minute
        if ($minute === '*') {
            $desc_parts[] = __('every minute', 'ai-power');
        } elseif (strpos($minute, '*/') === 0) {
            $interval = substr($minute, 2);
            $desc_parts[] = sprintf(__('every %d minutes', 'ai-power'), $interval);
        } elseif (is_numeric($minute)) {
            $desc_parts[] = sprintf(__('at minute %d', 'ai-power'), $minute);
        }
        
        // Hour
        if ($hour === '*') {
            $desc_parts[] = __('every hour', 'ai-power');
        } elseif (strpos($hour, '*/') === 0) {
            $interval = substr($hour, 2);
            $desc_parts[] = sprintf(__('every %d hours', 'ai-power'), $interval);
        } elseif (is_numeric($hour)) {
            $desc_parts[] = sprintf(__('at %d:00', 'ai-power'), $hour);
        }
        
        return ucfirst(implode(', ', $desc_parts));
    }
    
    return __('Custom schedule', 'ai-power');
}

// AJAX: Get cron execution status
add_action('wp_ajax_ci9aip_get_cron_status', function(){
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => __('Permission denied', 'ai-power')], 403);
    }
    
    check_ajax_referer('ci9aip_get_cron_status');
    
    try {
        require_once ci9aip_AI_PROMPTS_DIR . 'cron-handler.php';
        $cron_handler = new ci9aip_AI_Prompt_Cron_Handler();
        $status = $cron_handler->get_execution_status();
        
        wp_send_json_success($status);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => $e->getMessage()], 500);
    }
});

// AJAX: Force cleanup orphaned locks
add_action('wp_ajax_ci9aip_cleanup_cron_locks', function(){
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'ai-power')], 403);
    }
    
    check_ajax_referer('ci9aip_cleanup_cron_locks');
    
    try {
        require_once ci9aip_AI_PROMPTS_DIR . 'cron-handler.php';
        $cron_handler = new ci9aip_AI_Prompt_Cron_Handler();
        $result = $cron_handler->cleanup_orphaned_locks();
        
        wp_send_json_success([
            'message' => __('Orphaned locks cleaned up successfully', 'ai-power'),
            'result' => $result
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => $e->getMessage()], 500);
    }
});

// AJAX: Force cron check execution
add_action('wp_ajax_ci9aip_force_cron_check', function(){
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'ai-power')], 403);
    }
    
    check_ajax_referer('ci9aip_force_cron_check');
    
    try {
        require_once ci9aip_AI_PROMPTS_DIR . 'cron-handler.php';
        $cron_handler = new ci9aip_AI_Prompt_Cron_Handler();
        $status = $cron_handler->force_cron_check();
        
        wp_send_json_success([
            'message' => __('Cron check executed successfully', 'ai-power'),
            'status' => $status
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => $e->getMessage()], 500);
    }
});

// AJAX: Test prompt execution
add_action('wp_ajax_ci9aip_test_prompt_execution', function(){
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission denied', 'ai-power')], 403);
    }
    
    check_ajax_referer('ci9aip_test_prompt_execution');
    
    $prompt_id = intval($_POST['prompt_id'] ?? 0);
    if (!$prompt_id) {
        wp_send_json_error(['message' => __('Invalid prompt ID', 'ai-power')], 400);
    }
    
    try {
        require_once ci9aip_AI_PROMPTS_DIR . 'cron-handler.php';
        $cron_handler = new ci9aip_AI_Prompt_Cron_Handler();
        $result = $cron_handler->test_prompt_execution($prompt_id);
        
        if (ci9aip_is_wp_error($result)) {
            wp_send_json_error([
                'message' => __('Test execution failed', 'ai-power'),
                'error' => $result->get_error_message()
            ], 500);
        }
        
        wp_send_json_success([
            'message' => __('Test execution completed successfully', 'ai-power'),
            'result' => $result
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => $e->getMessage()], 500);
    }
});

// Limpar Assistants da OpenAI quando AI Prompt é deletado
add_action('before_delete_post', function($post_id) {
    $post = get_post($post_id);
    if (!$post || $post->post_type !== ci9aip_CPT_AI_PROMPT) {
        return;
    }

    if (function_exists('aip_log')) { 
        aip_log('AI Prompt being deleted, cleaning up Assistants', ['post_id' => $post_id]); 
    }

    try {
        require_once ci9aip_AI_PROMPTS_DIR . 'agent-pipeline.php';
        $agents = ci9aip_Agent_Pipeline::get_agents($post);
        
        if (!empty($agents)) {
            require_once ci9aip_PLUGIN_DIR . 'includes/ai-prompts/openai-service.php';
            $openai = new ci9aip_OpenAI_Service();
            
            $deleted_count = 0;
            foreach ($agents as $agent) {
                if (!empty($agent['assistant_id']) && strpos((string)$agent['assistant_id'], 'asst_') === 0) {
                    // Assistants removidos - não é mais necessário deletar
                    if (function_exists('aip_log')) { 
                        aip_log('Assistant cleanup skipped (assistants disabled)', [
                            'post_id' => $post_id,
                            'agent_id' => (string)($agent['id'] ?? ''),
                            'assistant_id' => (string)$agent['assistant_id']
                        ]); 
                    }
                }
            }

            if (function_exists('aip_log')) { 
                aip_log('Assistant cleanup completed', [
                    'post_id' => $post_id, 
                    'total_agents' => count($agents),
                    'deleted_assistants' => $deleted_count
                ]); 
            }
        }

        // Limpa metadados relacionados aos agentes
        delete_post_meta($post_id, 'ci9aip_agents');
        delete_post_meta($post_id, 'ci9aip_agent_threads');
        delete_post_meta($post_id, 'ci9aip_agent_context');

    } catch (Exception $e) {
        if (function_exists('aip_log')) { 
            aip_log('Error during Assistant cleanup', [
                'post_id' => $post_id,
                'error' => $e->getMessage()
            ]); 
        }
    }
});

// Permitir upload de arquivos .png
add_filter('upload_mimes', function($mimes) {
    $mimes['png'] = 'image/png';
    return $mimes;
});


// Handler para Refresh de modelos (recarrega da API)
add_action('load-post.php', function() {
    if (!isset($_GET['ci9aip_refresh_models'])) {
        return;
    }
    $post_id = isset($_GET['post']) ? intval($_GET['post']) : 0;
    if (!$post_id) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'ci9aip_refresh_models')) {
        return;
    }
    // Recarrega modelos da API
            // Redirect removing the parameter and adding success flag
    $redirect = remove_query_arg(['ci9aip_refresh_models', '_wpnonce']);
    $redirect = add_query_arg('ci9aip_models_refreshed', '1', $redirect);
    wp_safe_redirect($redirect);
    exit;
});

// Aviso visual após refresh dos modelos
add_action('admin_notices', function() {
    if (!isset($_GET['ci9aip_models_refreshed'])) return;
    $screen = get_current_screen();
    if (!$screen || $screen->base !== 'post') return;
    if (get_post_type() !== ci9aip_CPT_AI_PROMPT) return;
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Models refreshed. Fetched from OpenAI API.', 'ai-power') . '</p></div>';
});

// Enqueue jQuery UI Sortable for drag & drop in agents UI
add_action('admin_enqueue_scripts', function($hook){
	$screen = get_current_screen();
	if (!$screen) { return; }
	if ($screen->base === 'post' && isset($screen->post_type) && $screen->post_type === ci9aip_CPT_AI_PROMPT) {
		wp_enqueue_script('jquery-ui-sortable');
	}
});



