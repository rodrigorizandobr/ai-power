<?php
defined('ABSPATH') or die('No script kiddies please!');

// Adiciona função ci9aip_is_wp_error se não existir (para análise estática)
if (!function_exists('ci9aip_is_wp_error')) {
    function ci9aip_is_wp_error($thing) {
        if (function_exists('is_wp_error')) {
            return is_wp_error($thing);
        }
        return false;
    }
}

class ci9aip_Variables_Processor {
    
    /**
     * Lista todas as variáveis disponíveis com suas descrições
     */
    public static function get_available_variables() {
        return [
            // Categorias
            'categories' => [
                'tag' => '[categories]',
                'description' => __('List of all site categories', 'ai-power'),
                'example' => __('Available categories: [categories]', 'ai-power')
            ],
            'category-id' => [
                'tag' => '[category-$id]',
                'description' => __('Specific category name by ID', 'ai-power'),
                'example' => __('Category: [category-5]', 'ai-power')
            ],
            'category-description' => [
                'tag' => '[category-description-$id]',
                'description' => __('Description of the specific category', 'ai-power'),
                'example' => __('Description: [category-description-5]', 'ai-power')
            ],
            'category-count' => [
                'tag' => '[category-count-$id]',
                'description' => __('Total number of posts in the category', 'ai-power'),
                'example' => __('Total: [category-count-5] posts', 'ai-power')
            ],
            'category-posts' => [
                'tag' => '[category-posts-$id-status-$status-max-$max]',
                'description' => __('List of post titles from a category (limited by max). Optional status: publish|draft|pending|private|any (pt-BR: publicados|rascunho|pendente|privado|todos). Default: publish.', 'ai-power'),
                'example' => __('Category posts: [category-posts-5-max-10] or [category-posts-5-status-any-max-10]', 'ai-power')
            ],
            
            // Data e Hora
            'date-now' => [
                'tag' => '[date-now]',
                'description' => __('Current date in WordPress default format', 'ai-power'),
                'example' => __('Today is [date-now]', 'ai-power')
            ],
            'date-now-formatted' => [
                'tag' => '[date-now:Y-m-d]',
                'description' => __('Current date with custom format (PHP date format)', 'ai-power'),
                'example' => __('Date: [date-now:d/m/Y]', 'ai-power')
            ],
            'time-now' => [
                'tag' => '[time-now]',
                'description' => __('Current time', 'ai-power'),
                'example' => __('Current time: [time-now]', 'ai-power')
            ],
            'time-now-formatted' => [
                'tag' => '[time-now:H:i]',
                'description' => __('Time with custom format', 'ai-power'),
                'example' => __('Time: [time-now:H:i:s]', 'ai-power')
            ],
            'day-name' => [
                'tag' => '[day-name]',
                'description' => __('Day of the week name', 'ai-power'),
                'example' => __('Today is [day-name]', 'ai-power')
            ],
            'month-name' => [
                'tag' => '[month-name]',
                'description' => __('Month name', 'ai-power'),
                'example' => __('Month: [month-name]', 'ai-power')
            ],
            'season' => [
                'tag' => '[season]',
                'description' => __('Season of the year', 'ai-power'),
                'example' => __('Season: [season]', 'ai-power')
            ],
            
            // Usuário e Site
            'author' => [
                'tag' => '[author-$id]',
                'description' => __('Specific user name by ID', 'ai-power'),
                'example' => __('Author: [author-1]', 'ai-power')
            ],
            'author-email' => [
                'tag' => '[author-email-$id]',
                'description' => __('Specific user email by ID', 'ai-power'),
                'example' => __('Email: [author-email-1]', 'ai-power')
            ],
            'author-bio' => [
                'tag' => '[author-bio-$id]',
                'description' => __('Biography of the specific user', 'ai-power'),
                'example' => __('Bio: [author-bio-1]', 'ai-power')
            ],
            'site-name' => [
                'tag' => '[site-name]',
                'description' => __('Site name configured in WordPress', 'ai-power'),
                'example' => __('Site: [site-name]', 'ai-power')
            ],
            'site-url' => [
                'tag' => '[site-url]',
                'description' => __('Site base URL', 'ai-power'),
                'example' => __('URL: [site-url]', 'ai-power')
            ],
            'site-description' => [
                'tag' => '[site-description]',
                'description' => __('Site description', 'ai-power'),
                'example' => __('Description: [site-description]', 'ai-power')
            ],
            'site-tagline' => [
                'tag' => '[site-tagline]',
                'description' => __('Site slogan/tagline', 'ai-power'),
                'example' => __('Tagline: [site-tagline]', 'ai-power')
            ],
            
            // Sources e Conteúdo
            'sources' => [
                'tag' => '[sources]',
                'description' => __('Displays all data from selected sources in the AI Prompt configuration. Shows titles, content, URLs, dates, authors, and other available fields in a well-formatted structure.', 'ai-power'),
                'example' => __('Use sources data: [sources]', 'ai-power')
            ],
            
            // Conteúdo e Contexto
            'recent-posts' => [
                'tag' => '[recent-posts-status-$status-max-$max]',
                'description' => __('List of recent post titles. Optional status: publish|draft|pending|private|any (pt-BR: publicados|rascunho|pendente|privado|todos). Default: publish.', 'ai-power'),
                'example' => __('Recent posts: [recent-posts-max-5] or [recent-posts-status-any-max-10]', 'ai-power')
            ],
            'popular-posts' => [
                'tag' => '[popular-posts-status-$status-max-$max]',
                'description' => __('List of popular post titles (by comments). Optional status (default: publish).', 'ai-power'),
                'example' => __('Popular posts: [popular-posts-max-5] or [popular-posts-status-draft-max-5]', 'ai-power')
            ],
            'popular-posts-category' => [
                'tag' => '[popular-posts-category-$category_id-status-$status-max-$max]',
                'description' => __('Popular posts from a specific category. Optional status (default: publish).', 'ai-power'),
                'example' => __('Popular posts from category: [popular-posts-category-5-max-5] or [popular-posts-category-5-status-any-max-5]', 'ai-power')
            ],
            'popular-posts-tag' => [
                'tag' => '[popular-posts-tag-$tag_id-status-$status-max-$max]',
                'description' => __('Popular posts from a specific tag. Optional status (default: publish).', 'ai-power'),
                'example' => __('Popular posts from tag: [popular-posts-tag-10-max-5] or [popular-posts-tag-10-status-any-max-5]', 'ai-power')
            ],
            'related-posts' => [
                'tag' => '[related-posts-$category_id-status-$status-max-$max]',
                'description' => __('Related posts from a specific category. Optional status (default: publish).', 'ai-power'),
                'example' => __('Related: [related-posts-5-max-3] or [related-posts-5-status-any-max-3]', 'ai-power')
            ],
            'post-count' => [
                'tag' => '[post-count]',
                'description' => __('Total number of published posts on the site', 'ai-power'),
                'example' => __('Total: [post-count] posts', 'ai-power')
            ],
            'comment-count' => [
                'tag' => '[comment-count]',
                'description' => __('Total number of comments on the site', 'ai-power'),
                'example' => __('Total: [comment-count] comments', 'ai-power')
            ],
            
            // SEO e Meta
            'focus-keyword' => [
                'tag' => '[focus-keyword-$category_id]',
                'description' => __('Main keyword suggested for the category', 'ai-power'),
                'example' => __('Focus: [focus-keyword-5]', 'ai-power')
            ],
            'seo-title' => [
                'tag' => '[seo-title-$category_id]',
                'description' => __('SEO title suggested for the category', 'ai-power'),
                'example' => __('SEO Title: [seo-title-5]', 'ai-power')
            ],
            'meta-description' => [
                'tag' => '[meta-description-$category_id]',
                'description' => __('Meta description suggested for the category', 'ai-power'),
                'example' => __('Meta: [meta-description-5]', 'ai-power')
            ],
            
            // Estatísticas e Analytics
            'views-today' => [
                'tag' => '[views-today]',
                'description' => __('Site views today (if available)', 'ai-power'),
                'example' => __('Views today: [views-today]', 'ai-power')
            ],
            'trending-topics' => [
                'tag' => '[trending-topics-status-$status-max-$max]',
                'description' => __('Trending topics based on recent posts. Optional status (default: publish).', 'ai-power'),
                'example' => __('Trending topics: [trending-topics-max-5] or [trending-topics-status-any-max-10]', 'ai-power')
            ],
            
            // Configurações do Site
            'language' => [
                'tag' => '[language]',
                'description' => __('Main site language', 'ai-power'),
                'example' => __('Language: [language]', 'ai-power')
            ],
            'timezone' => [
                'tag' => '[timezone]',
                'description' => __('Configured timezone', 'ai-power'),
                'example' => __('Timezone: [timezone]', 'ai-power')
            ],
            'admin-email' => [
                'tag' => '[admin-email]',
                'description' => __('Site administrator email', 'ai-power'),
                'example' => __('Admin: [admin-email]', 'ai-power')
            ],
            
            // Posts & Content (variáveis específicas de posts)
            'post-$id' => [
                'tag' => '[post-$id]',
                'description' => __('Complete post data by ID (title, content, excerpt, date, author)', 'ai-power'),
                'example' => __('Post data: [post-123]', 'ai-power')
            ],
            'post-title-$id' => [
                'tag' => '[post-title-$id]',
                'description' => __('Post title by ID', 'ai-power'),
                'example' => __('Title: [post-title-123]', 'ai-power')
            ],
            'post-content-$id' => [
                'tag' => '[post-content-$id]',
                'description' => __('Post content by ID', 'ai-power'),
                'example' => __('Content: [post-content-123]', 'ai-power')
            ],
            'post-excerpt-$id' => [
                'tag' => '[post-excerpt-$id]',
                'description' => __('Post excerpt by ID', 'ai-power'),
                'example' => __('Excerpt: [post-excerpt-123]', 'ai-power')
            ],
            'posts-recent-max-$max' => [
                'tag' => '[posts-recent-max-$max]',
                'description' => __('Recent posts with full data (title, content, excerpt) limited by max', 'ai-power'),
                'example' => __('Recent posts: [posts-recent-max-5]', 'ai-power')
            ],
            'posts-popular-max-$max' => [
                'tag' => '[posts-popular-max-$max]',
                'description' => __('Popular posts with full data (title, content, excerpt) limited by max', 'ai-power'),
                'example' => __('Popular posts: [posts-popular-max-5]', 'ai-power')
            ],
            
            // Technical & Meta (variáveis técnicas e meta)
            'wp-version' => [
                'tag' => '[wp-version]',
                'description' => __('WordPress version', 'ai-power'),
                'example' => __('WordPress: [wp-version]', 'ai-power')
            ],
            'php-version' => [
                'tag' => '[php-version]',
                'description' => __('PHP version', 'ai-power'),
                'example' => __('PHP: [php-version]', 'ai-power')
            ],
            'current-user' => [
                'tag' => '[current-user]',
                'description' => __('Current logged user name', 'ai-power'),
                'example' => __('User: [current-user]', 'ai-power')
            ],
            'current-user-email' => [
                'tag' => '[current-user-email]',
                'description' => __('Current logged user email', 'ai-power'),
                'example' => __('Email: [current-user-email]', 'ai-power')
            ],
            'meta-$key' => [
                'tag' => '[meta-$key]',
                'description' => __('Custom meta field value by key', 'ai-power'),
                'example' => __('Meta: [meta-custom_field]', 'ai-power')
            ],
            'option-$key' => [
                'tag' => '[option-$key]',
                'description' => __('WordPress option value by key', 'ai-power'),
                'example' => __('Option: [option-blogname]', 'ai-power')
            ]
        ];
    }
    
    /**
     * Processa as variáveis em um texto
     */
    public static function process_variables($text, $context = []) {
        if (empty($text)) return $text;
        
        $original_text = $text;
        $replacements_made = [];
        
        // Log início do processamento
        if (function_exists('ci9aip_log')) {
            ci9aip_log('🔄 Variables processing started', [
                'text_length' => strlen($text),
                'context_keys' => array_keys($context),
                'full_prompt' => $text
            ]);
        }
        
        // Variáveis básicas do site - SEMPRE EM TEMPO REAL
        $site_vars = [
            '[site-name]' => get_bloginfo('name'),
            '[site-url]' => get_bloginfo('url'),
            '[site-description]' => get_bloginfo('description'),
            '[site-tagline]' => get_bloginfo('tagline'),
            '[language]' => get_bloginfo('language'),
            '[timezone]' => wp_timezone_string(),
            '[admin-email]' => get_option('admin_email')
        ];
        
        foreach ($site_vars as $tag => $value) {
            if (strpos($text, $tag) !== false) {
                $text = str_replace($tag, $value, $text);
                $replacements_made[$tag] = $value;
            }
        }
        
        // Data e hora (corrige uso de formatos) - SEMPRE EM TEMPO REAL
        $nowTs = current_time('timestamp');
        $date_vars = [
            '[date-now]' => date_i18n(get_option('date_format'), $nowTs),
            '[time-now]' => date_i18n(get_option('time_format'), $nowTs),
            '[day-name]' => date_i18n('l', $nowTs),
            '[month-name]' => date_i18n('F', $nowTs),
            '[season]' => self::get_current_season()
        ];
        
        foreach ($date_vars as $tag => $value) {
            if (strpos($text, $tag) !== false) {
                $text = str_replace($tag, $value, $text);
                $replacements_made[$tag] = $value;
            }
        }
        
        // Processa formatos personalizados de data
        $text = preg_replace_callback('/\[date-now:([^\]]+)\]/', function($matches) use ($nowTs) {
            $format = trim($matches[1]);
            return date_i18n($format ?: get_option('date_format'), $nowTs);
        }, $text);
        
        // Processa formatos personalizados de hora
        $text = preg_replace_callback('/\[time-now:([^\]]+)\]/', function($matches) use ($nowTs) {
            $format = trim($matches[1]);
            return date_i18n($format ?: get_option('time_format'), $nowTs);
        }, $text);
        
        // Sources (se especificado no contexto) - SEMPRE EM TEMPO REAL
        if (strpos($text, '[sources]') !== false) {
            if (isset($context['sources']) && !empty($context['sources'])) {
                $sources_formatted = self::format_sources_data($context['sources'], $context);
                $text = str_replace('[sources]', $sources_formatted, $text);
                $replacements_made['[sources]'] = 'Sources data (' . count($context['sources']) . ' sources)';
                
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('📊 Sources tag processed', [
                        'sources_count' => count($context['sources']),
                        'formatted_length' => strlen($sources_formatted),
                        'ai_mode' => isset($context['ai_mode']) ? $context['ai_mode'] : 'unknown'
                    ]);
                }
            } else {
                // Remove a tag se não há sources
                $text = str_replace('[sources]', '', $text);
                $replacements_made['[sources]'] = '(removed - no sources available)';
                
                if (function_exists('ci9aip_log')) {
                    ci9aip_log('⚠️ Sources tag removed - no sources available', []);
                }
            }
        }
        
        // Categorias
        $text = str_replace('[categories]', self::get_categories_list(), $text);
        
        // Processa categoria por ID
        $text = preg_replace_callback('/\[category-(\d+)\]/', function($matches) {
            $cat = get_term($matches[1], 'category');
            return $cat && !ci9aip_is_wp_error($cat) ? $cat->name : '';
        }, $text);
        
        // Processa descrição da categoria
        $text = preg_replace_callback('/\[category-description-(\d+)\]/', function($matches) {
            $cat = get_term($matches[1], 'category');
            return $cat && !ci9aip_is_wp_error($cat) ? $cat->description : '';
        }, $text);
        
        // Processa contagem de posts por categoria
        $text = preg_replace_callback('/\[category-count-(\d+)\]/', function($matches) {
            $cat = get_term($matches[1], 'category');
            if ($cat && !ci9aip_is_wp_error($cat)) {
                return get_posts(['category' => $matches[1], 'numberposts' => -1, 'post_status' => 'publish']);
            }
            return 0;
        }, $text);
        
        // Processa posts por categoria com limite (status opcional)
        $text = preg_replace_callback('/\[category-posts-(\d+)-(?:status-([a-zA-ZçÇãõáéíóúâêîôûàèìòù]+)-)?max-(\d+)\]/', function($m) {
            $status = isset($m[2]) ? self::normalize_status_token($m[2]) : 'publish';
            return self::get_category_posts_titles($m[1], (int)$m[3], $status);
        }, $text);
        
        // Posts recentes (status opcional)
        $text = preg_replace_callback('/\[recent-posts-(?:status-([a-zA-ZçÇãõáéíóúâêîôûàèìòù]+)-)?max-(\d+)\]/', function($m) {
            $status = isset($m[1]) ? self::normalize_status_token($m[1]) : 'publish';
            return self::get_recent_posts_titles((int)$m[2], $status);
        }, $text);
        
        // Posts populares
        $text = preg_replace_callback('/\[popular-posts-(?:status-([a-zA-ZçÇãõáéíóúâêîôûàèìòù]+)-)?max-(\d+)\]/', function($m) {
            $status = isset($m[1]) ? self::normalize_status_token($m[1]) : 'publish';
            return self::get_popular_posts_titles((int)$m[2], $status);
        }, $text);
        
        // Posts populares por categoria
        $text = preg_replace_callback('/\[popular-posts-category-(\d+)-(?:status-([a-zA-ZçÇãõáéíóúâêîôûàèìòù]+)-)?max-(\d+)\]/', function($m) {
            $status = isset($m[2]) ? self::normalize_status_token($m[2]) : 'publish';
            return self::get_popular_posts_by_category($m[1], (int)$m[3], $status);
        }, $text);
        
        // Posts populares por tag
        $text = preg_replace_callback('/\[popular-posts-tag-(\d+)-(?:status-([a-zA-ZçÇãõáéíóúâêîôûàèìòù]+)-)?max-(\d+)\]/', function($m) {
            $status = isset($m[2]) ? self::normalize_status_token($m[2]) : 'publish';
            return self::get_popular_posts_by_tag($m[1], (int)$m[3], $status);
        }, $text);
        
        // Posts relacionados
        $text = preg_replace_callback('/\[related-posts-(\d+)-(?:status-([a-zA-ZçÇãõáéíóúâêîôûàèìòù]+)-)?max-(\d+)\]/', function($m) {
            $status = isset($m[2]) ? self::normalize_status_token($m[2]) : 'publish';
            return self::get_related_posts_titles($m[1], (int)$m[3], $status);
        }, $text);
        
        // Contadores
        $text = str_replace('[post-count]', wp_count_posts('post')->publish, $text);
        $text = str_replace('[comment-count]', get_comments_number(), $text);
        
        // SEO e palavras-chave
        $text = preg_replace_callback('/\[focus-keyword-(\d+)\]/', function($matches) {
            return self::get_focus_keyword_for_category($matches[1]);
        }, $text);
        
        $text = preg_replace_callback('/\[seo-title-(\d+)\]/', function($matches) {
            return self::get_seo_title_for_category($matches[1]);
        }, $text);
        
        $text = preg_replace_callback('/\[meta-description-(\d+)\]/', function($matches) {
            return self::get_meta_description_for_category($matches[1]);
        }, $text);
        
        // Estatísticas
        $text = str_replace('[views-today]', self::get_views_today(), $text);
        
        // Trending topics (status opcional)
        $text = preg_replace_callback('/\[trending-topics-(?:status-([a-zA-ZçÇãõáéíóúâêîôûàèìòù]+)-)?max-(\d+)\]/', function($m) {
            $status = isset($m[1]) ? self::normalize_status_token($m[1]) : 'publish';
            return self::get_trending_topics((int)$m[2], $status);
        }, $text);
        
        // Posts & Content - Post específico por ID
        $text = preg_replace_callback('/\[post-(\d+)\]/', function($matches) {
            return self::get_post_data($matches[1]);
        }, $text);
        
        $text = preg_replace_callback('/\[post-title-(\d+)\]/', function($matches) {
            $post = get_post($matches[1]);
            return $post ? $post->post_title : '';
        }, $text);
        
        $text = preg_replace_callback('/\[post-content-(\d+)\]/', function($matches) {
            $post = get_post($matches[1]);
            return $post ? $post->post_content : '';
        }, $text);
        
        $text = preg_replace_callback('/\[post-excerpt-(\d+)\]/', function($matches) {
            $post = get_post($matches[1]);
            return $post ? $post->post_excerpt : '';
        }, $text);
        
        // Posts recentes com dados completos
        $text = preg_replace_callback('/\[posts-recent-max-(\d+)\]/', function($matches) {
            return self::get_recent_posts_full_data((int)$matches[1]);
        }, $text);
        
        // Posts populares com dados completos
        $text = preg_replace_callback('/\[posts-popular-max-(\d+)\]/', function($matches) {
            return self::get_popular_posts_full_data((int)$matches[1]);
        }, $text);
        
        // Technical & Meta - Informações técnicas
        $text = str_replace('[wp-version]', get_bloginfo('version'), $text);
        $text = str_replace('[php-version]', phpversion(), $text);
        
        $current_user = wp_get_current_user();
        $text = str_replace('[current-user]', $current_user->display_name, $text);
        $text = str_replace('[current-user-email]', $current_user->user_email, $text);
        
        // Meta fields customizados
        $text = preg_replace_callback('/\[meta-([a-zA-Z0-9_-]+)\]/', function($matches) {
            return get_option($matches[1], '');
        }, $text);
        
        // WordPress options
        $text = preg_replace_callback('/\[option-([a-zA-Z0-9_-]+)\]/', function($matches) {
            return get_option($matches[1], '');
        }, $text);
        
        // Log final do processamento de variáveis
        if (function_exists('ci9aip_log')) {
            $final_length = strlen($text);
            $length_change = $final_length - strlen($original_text);
            
            ci9aip_log('✅ Variables processing completed', [
                'original_length' => strlen($original_text),
                'final_length' => $final_length,
                'length_change' => $length_change,
                'replacements_count' => count($replacements_made),
                'replacements_made' => $replacements_made,
                'final_prompt_complete' => $text
            ]);
        }
        
        return $text;
    }
    
    /**
     * Obtém dados completos de um post por ID
     */
    private static function get_post_data($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return '';
        }
        
        $author = get_userdata($post->post_author);
        $author_name = $author ? $author->display_name : '';
        
        return sprintf(
            "Título: %s\nConteúdo: %s\nResumo: %s\nData: %s\nAutor: %s",
            $post->post_title,
            wp_trim_words($post->post_content, 100),
            $post->post_excerpt ?: wp_trim_words($post->post_content, 30),
            get_the_date('', $post),
            $author_name
        );
    }
    
    /**
     * Obtém posts recentes com dados completos
     */
    private static function get_recent_posts_full_data($max = 5) {
        $posts = get_posts([
            'numberposts' => $max,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        
        $result = [];
        foreach ($posts as $post) {
            $author = get_userdata($post->post_author);
            $author_name = $author ? $author->display_name : '';
            
            // Get post tags
            $post_tags = get_the_tags($post->ID);
            $tags_list = $post_tags ? implode(', ', array_map(function($tag) { return $tag->name; }, $post_tags)) : 'Nenhuma tag';
            
            // Get post URL
            $post_url = ci9aip_get_permalink($post->ID);
            
            $result[] = sprintf(
                 "Título: %s\nURL: %s\nConteúdo: %s\nResumo: %s\nData: %s\nAutor: %s\nTags: %s",
                 $post->post_title,
                 $post_url,
                 wp_trim_words($post->post_content, 100),
                 $post->post_excerpt ?: wp_trim_words($post->post_content, 30),
                 get_the_date('', $post),
                 $author_name,
                 $tags_list
             );
        }
        
        return implode("\n\n---\n\n", $result);
    }
    
    /**
     * Obtém posts populares com dados completos
     */
    private static function get_popular_posts_full_data($max = 5) {
        $posts = get_posts([
            'numberposts' => $max,
            'post_status' => 'publish',
            'meta_key' => 'comment_count',
            'orderby' => 'comment_count',
            'order' => 'DESC'
        ]);
        
        $result = [];
        foreach ($posts as $post) {
            $author = get_userdata($post->post_author);
            $author_name = $author ? $author->display_name : '';
            
            // Get post tags
            $post_tags = get_the_tags($post->ID);
            $tags_list = $post_tags ? implode(', ', array_map(function($tag) { return $tag->name; }, $post_tags)) : 'Nenhuma tag';
            
            // Get post URL
            $post_url = ci9aip_get_permalink($post->ID);
            
            $result[] = sprintf(
                "Título: %s\nURL: %s\nConteúdo: %s\nResumo: %s\nData: %s\nAutor: %s\nComentários: %d\nTags: %s",
                $post->post_title,
                $post_url,
                wp_trim_words($post->post_content, 100),
                $post->post_excerpt ?: wp_trim_words($post->post_content, 30),
                get_the_date('', $post),
                $author_name,
                get_comments_number($post->ID),
                $tags_list
            );
        }
        
        return implode("\n\n---\n\n", $result);
    }
    
    /**
     * Lista todas as categorias
     */
    private static function get_categories_list() {
        $categories = get_categories(['hide_empty' => false]);
        $names = array_map(function($cat) {
            return $cat->name;
        }, $categories);
        return self::to_text_list($names);
    }
    
    /**
     * Retorna lista de títulos dos posts de uma categoria
     */
    private static function get_category_posts_titles($category_id, $max_posts = 10, $status = 'publish') {
        $posts = get_posts([
            'category' => $category_id,
            'numberposts' => $max_posts,
            'post_status' => $status,
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        
        if (empty($posts)) {
            return 'Nenhum post encontrado nesta categoria.';
        }
        
        $lines = array_map([self::class, 'post_title_excerpt_line'], $posts);
        return self::to_text_list($lines);
    }
    
    /**
     * Retorna posts recentes
     */
    private static function get_recent_posts_titles($max_posts = 5, $status = 'publish') {
        $posts = get_posts([
            'numberposts' => $max_posts,
            'post_status' => $status,
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        
        if (empty($posts)) return 'Nenhum post recente.';
        
        $lines = array_map([self::class, 'post_title_excerpt_line'], $posts);
        return self::to_text_list($lines);
    }
    
    /**
     * Retorna posts populares (por comentários)
     */
    private static function get_popular_posts_titles($max_posts = 5, $status = 'publish') {
        $posts = get_posts([
            'numberposts' => $max_posts,
            'post_status' => $status,
            'orderby' => 'comment_count',
            'order' => 'DESC'
        ]);
        
        if (empty($posts)) return 'Nenhum post popular.';
        
        $lines = array_map([self::class, 'post_title_excerpt_line'], $posts);
        return self::to_text_list($lines);
    }
    
    /**
     * Retorna posts populares por categoria
     */
    private static function get_popular_posts_by_category($category_id, $max_posts = 5, $status = 'publish') {
        $posts = get_posts([
            'category' => $category_id,
            'numberposts' => $max_posts,
            'post_status' => $status,
            'orderby' => 'comment_count',
            'order' => 'DESC'
        ]);
        
        if (empty($posts)) {
            $cat = get_term($category_id, 'category');
            $cat_name = $cat && !ci9aip_is_wp_error($cat) ? $cat->name : 'categoria ' . $category_id;
            return 'Nenhum post popular encontrado na ' . $cat_name . '.';
        }
        
        $lines = array_map([self::class, 'post_title_excerpt_line'], $posts);
        return self::to_text_list($lines);
    }
    
    /**
     * Retorna posts populares por tag
     */
    private static function get_popular_posts_by_tag($tag_id, $max_posts = 5, $status = 'publish') {
        $posts = get_posts([
            'tag_id' => $tag_id,
            'numberposts' => $max_posts,
            'post_status' => $status,
            'orderby' => 'comment_count',
            'order' => 'DESC'
        ]);
        
        if (empty($posts)) {
            $tag = get_term($tag_id, 'post_tag');
            $tag_name = $tag && !ci9aip_is_wp_error($tag) ? $tag->name : 'tag ' . $tag_id;
            return 'Nenhum post popular encontrado na ' . $tag_name . '.';
        }
        
        $lines = array_map([self::class, 'post_title_excerpt_line'], $posts);
        return self::to_text_list($lines);
    }
    
    /**
     * Retorna posts relacionados
     */
    private static function get_related_posts_titles($category_id, $max_posts = 3, $status = 'publish') {
        $posts = get_posts([
            'category' => $category_id,
            'numberposts' => $max_posts,
            'post_status' => $status,
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        
        if (empty($posts)) return 'Nenhum post relacionado.';
        
        $lines = array_map([self::class, 'post_title_excerpt_line'], $posts);
        return self::to_text_list($lines);
    }

    /**
     * Monta linha "Título — Resumo" para um post
     */
    private static function post_title_excerpt_line($post) {
        if (!$post) { return ''; }
        $title = is_object($post) ? (string) $post->post_title : (string) $post;
        $excerpt = '';
        if (is_object($post) && isset($post->ID)) {
            $ex = get_the_excerpt($post->ID);
            if (!is_string($ex) || $ex === '') {
                $ex = wp_trim_words(wp_strip_all_tags($post->post_content ?? ''), 25, '...');
            }
            $excerpt = $ex;
        }
        $title = wp_strip_all_tags($title);
        $excerpt = wp_strip_all_tags((string)$excerpt);
        if ($excerpt === '') {
            return $title;
        }
        return $title . ' — ' . $excerpt;
    }
    
    /**
     * Retorna a estação atual
     */
    private static function get_current_season() {
        $month = (int)current_time('n');
        if ($month >= 3 && $month <= 5) return 'Primavera';
        if ($month >= 6 && $month <= 8) return 'Verão';
        if ($month >= 9 && $month <= 11) return 'Outono';
        return 'Inverno';
    }
    
    /**
     * Retorna palavra-chave para categoria
     */
    private static function get_focus_keyword_for_category($category_id) {
        $cat = get_term($category_id, 'category');
        if (!$cat || ci9aip_is_wp_error($cat)) return '';
        
        // Lógica simples: usa o nome da categoria como palavra-chave
        return $cat->name;
    }
    
    /**
     * Retorna título SEO para categoria
     */
    private static function get_seo_title_for_category($category_id) {
        $cat = get_term($category_id, 'category');
        if (!$cat || is_wp_error($cat)) return '';
        
        return $cat->name . ' - ' . get_bloginfo('name');
    }
    
    /**
     * Retorna meta descrição para categoria
     */
    private static function get_meta_description_for_category($category_id) {
        $cat = get_term($category_id, 'category');
        if (!$cat || is_wp_error($cat)) return '';
        
        return 'Confira os melhores posts sobre ' . $cat->name . ' no ' . get_bloginfo('name');
    }
    
    /**
     * Retorna visualizações de hoje (placeholder)
     */
    private static function get_views_today() {
        // Placeholder - pode ser integrado com Google Analytics ou plugins de estatísticas
        return 'N/A';
    }
    
    /**
     * Retorna tópicos em tendência
     */
    private static function get_trending_topics($max_topics = 5, $status = 'publish') {
        $posts = get_posts([
            'numberposts' => 20,
            'post_status' => $status,
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        
        if (empty($posts)) return 'Nenhum tópico em tendência.';
        
        // Extrai palavras-chave dos títulos recentes
        $words = [];
        foreach ($posts as $post) {
            $title_words = explode(' ', strtolower($post->post_title));
            foreach ($title_words as $word) {
                $word = preg_replace('/[^a-záàâãéèêíìîóòôõúùûç]/', '', $word);
                if (strlen($word) > 3) {
                    $words[] = $word;
                }
            }
        }
        
        $word_count = array_count_values($words);
        arsort($word_count);
        
        $trending = array_slice(array_keys($word_count), 0, $max_topics);
        return self::to_text_list($trending);
    }

    /**
     * Normaliza um token de status para WP (publish|draft|pending|private|any) aceitando pt-BR
     */
    private static function normalize_status_token($token) {
        $t = strtolower(trim((string)$token));
        $map = [
            'publish' => 'publish', 'publicado' => 'publish', 'publicados' => 'publish',
            'draft' => 'draft', 'rascunho' => 'draft', 'rascunhos' => 'draft',
            'pending' => 'pending', 'pendente' => 'pending', 'pendentes' => 'pending',
            'private' => 'private', 'privado' => 'private', 'privados' => 'private',
            'any' => 'any', 'todos' => 'any'
        ];
        return $map[$t] ?? 'publish';
    }
    
    /**
     * Converte um array de strings em uma lista de texto (uma por linha, com bullet)
     */
    private static function to_text_list(array $items) {
        $sanitized = array_values(array_filter(array_map(function($s){
            $s = is_string($s) ? $s : (string)$s;
            return trim(wp_strip_all_tags($s));
        }, $items), function($s){ return $s !== ''; }));
        if (empty($sanitized)) {
            return '';
        }
        $lines = array_map(function($s){ return '- ' . $s; }, $sanitized);
        return implode("\n", $lines);
    }
    
    /**
     * Renderiza a interface de ajuda das variáveis
     */
    public static function render_variables_help() {
        $variables = self::get_available_variables();
        
        ?>
        <style>
        
        .variables-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: start;
        }
        
        .variables-column {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        .variable-group {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 16px;
            border-left: 4px solid #2271b1;
        }
        
        .group-title {
            margin: 0 0 12px 0;
            font-size: 14px;
            font-weight: 600;
            color: #1d2327;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .variable-item {
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .variable-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .variable-tag {
            background: #2271b1;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            font-family: Consolas, Monaco, monospace;
            display: inline-block;
            margin-bottom: 4px;
        }
        
        .variable-description {
            margin: 0;
            font-size: 12px;
            color: #50575e;
            line-height: 1.4;
        }
        
        @media (max-width: 768px) {
            .variables-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
        }
        </style>
        
        <p style="margin-bottom: 16px; font-size: 13px; color: #646970;">
            <?php _e('Use these variables to give rich context to AI about your site and content:', 'ai-power'); ?>
        </p>
        
        <div class="variables-grid">
                <!-- Left Column -->
                <div class="variables-column">
                    <!-- Sources & Feeds -->
                    <div class="variable-group">
                        <h5 class="group-title">
                            <span class="dashicons dashicons-rss" style="font-size: 14px; color: #2271b1;"></span>
                            <?php _e('Sources & Feeds', 'ai-power'); ?>
                        </h5>
                        <?php 
                        $sources_vars = ['sources'];
                        foreach ($sources_vars as $var_key) {
                            if (isset($variables[$var_key])) {
                                $var = $variables[$var_key];
                                echo '<div class="variable-item">';
                                echo '<code class="variable-tag">' . esc_html($var['tag']) . '</code>';
                                echo '<p class="variable-description">' . esc_html($var['description']) . '</p>';
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                    
                    <!-- Categories & Content -->
                    <div class="variable-group">
                        <h5 class="group-title">
                            <span class="dashicons dashicons-category" style="font-size: 14px; color: #2271b1;"></span>
                            <?php _e('Categories & Content', 'ai-power'); ?>
                        </h5>
                        <?php 
                        $categories_vars = ['categories', 'category-id', 'category-description', 'category-count', 'category-posts'];
                        foreach ($categories_vars as $var_key) {
                            if (isset($variables[$var_key])) {
                                $var = $variables[$var_key];
                                echo '<div class="variable-item">';
                                echo '<code class="variable-tag">' . esc_html($var['tag']) . '</code>';
                                echo '<p class="variable-description">' . esc_html($var['description']) . '</p>';
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                    
                    <!-- Date & Time -->
                    <div class="variable-group">
                        <h5 class="group-title">
                            <span class="dashicons dashicons-clock" style="font-size: 14px; color: #2271b1;"></span>
                            <?php _e('Date & Time', 'ai-power'); ?>
                        </h5>
                        <?php 
                        $datetime_vars = ['date-now', 'date-now-formatted', 'time-now', 'time-now-formatted', 'day-name', 'month-name', 'season'];
                        foreach ($datetime_vars as $var_key) {
                            if (isset($variables[$var_key])) {
                                $var = $variables[$var_key];
                                echo '<div class="variable-item">';
                                echo '<code class="variable-tag">' . esc_html($var['tag']) . '</code>';
                                echo '<p class="variable-description">' . esc_html($var['description']) . '</p>';
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Right Column -->
                <div class="variables-column">
                    <!-- Users & Site -->
                    <div class="variable-group">
                        <h5 class="group-title">
                            <span class="dashicons dashicons-admin-users" style="font-size: 14px; color: #2271b1;"></span>
                            <?php _e('Users & Site', 'ai-power'); ?>
                        </h5>
                        <?php 
                        $users_vars = ['author-$id', 'author-email-$id', 'author-bio-$id', 'site-name', 'site-description', 'site-url', 'admin-email'];
                        foreach ($users_vars as $var_key) {
                            if (isset($variables[$var_key])) {
                                $var = $variables[$var_key];
                                echo '<div class="variable-item">';
                                echo '<code class="variable-tag">' . esc_html($var['tag']) . '</code>';
                                echo '<p class="variable-description">' . esc_html($var['description']) . '</p>';
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                    
                    <!-- Posts & Content -->
                    <div class="variable-group">
                        <h5 class="group-title">
                            <span class="dashicons dashicons-admin-post" style="font-size: 14px; color: #2271b1;"></span>
                            <?php _e('Posts & Content', 'ai-power'); ?>
                        </h5>
                        <?php 
                        $posts_vars = ['post-$id', 'post-title-$id', 'post-content-$id', 'post-excerpt-$id', 'posts-recent-max-$max', 'posts-popular-max-$max'];
                        foreach ($posts_vars as $var_key) {
                            if (isset($variables[$var_key])) {
                                $var = $variables[$var_key];
                                echo '<div class="variable-item">';
                                echo '<code class="variable-tag">' . esc_html($var['tag']) . '</code>';
                                echo '<p class="variable-description">' . esc_html($var['description']) . '</p>';
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                    
                    <!-- Technical & Meta -->
                    <div class="variable-group">
                        <h5 class="group-title">
                            <span class="dashicons dashicons-admin-tools" style="font-size: 14px; color: #2271b1;"></span>
                            <?php _e('Technical & Meta', 'ai-power'); ?>
                        </h5>
                        <?php 
                        $technical_vars = ['wp-version', 'php-version', 'current-user', 'current-user-email', 'meta-$key', 'option-$key'];
                        foreach ($technical_vars as $var_key) {
                            if (isset($variables[$var_key])) {
                                $var = $variables[$var_key];
                                echo '<div class="variable-item">';
                                echo '<code class="variable-tag">' . esc_html($var['tag']) . '</code>';
                                echo '<p class="variable-description">' . esc_html($var['description']) . '</p>';
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                </div>
        </div>
        <?php
    }

    /**
     * Limpa HTML e formata texto para exibição legível
     */
    private static function clean_html_content($content) {
        if (empty($content)) {
            return '';
        }
        
        // Converte algumas tags em quebras de linha antes de remover
        $content = str_replace(['</p>', '</div>', '</h1>', '</h2>', '</h3>', '</h4>', '</h5>', '</h6>', '<br>', '<br/>', '<br />'], "\n", $content);
        
        // Remove todas as tags HTML
        $text = wp_strip_all_tags($content);
        
        // Decodifica entidades HTML
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Limpa quebras de linha excessivas mas preserva parágrafos
        $text = preg_replace('/\n\s*\n\s*\n/', "\n\n", $text); // Max 2 quebras consecutivas
        $text = preg_replace('/[ \t]+/', ' ', $text); // Remove espaços extras
        $text = trim($text);
        
        return $text;
    }

    /**
     * Formata dados dos sources de forma inteligente e bem estruturada
     */
    private static function format_sources_data($sources_data, $context = []) {
        if (empty($sources_data) || !is_array($sources_data)) {
            return __('No source data available.', 'ai-power');
        }

        $ai_mode = isset($context['ai_mode']) ? $context['ai_mode'] : 'aggregate';
        $formatted_text = __("## Sources Data\n\n", 'ai-power');
        
        foreach ($sources_data as $source_index => $source_items) {
            if (empty($source_items) || !is_array($source_items)) {
                continue;
            }

            $source_number = $source_index + 1;
            $formatted_text .= "### " . sprintf(__('Source %d (%d items)', 'ai-power'), $source_number, count($source_items)) . "\n\n";

            foreach ($source_items as $item_index => $item) {
                if (!is_array($item)) {
                    continue;
                }
                
                // Skip statistics items
                if (!empty($item['is_stats'])) {
                    continue;
                }

                $item_number = $item_index + 1;
                $formatted_text .= "**" . sprintf(__('Item %d.%d:', 'ai-power'), $source_number, $item_number) . "**\n";

                // Title (sempre primeiro se existir) - com limpeza de HTML
                if (!empty($item['title'])) {
                    $title = self::clean_html_content($item['title']);
                    $formatted_text .= "- **" . __('Title:', 'ai-power') . "** " . $title . "\n";
                }

                // URL (importante para referência) - verifica múltiplos campos possíveis
                $url = '';
                if (!empty($item['url'])) {
                    $url = trim($item['url']);
                } elseif (!empty($item['link'])) {
                    $url = trim($item['link']);
                } elseif (!empty($item['permalink'])) {
                    $url = trim($item['permalink']);
                } elseif (!empty($item['guid'])) {
                    $url = trim($item['guid']);
                }
                
                if ($url) {
                    $formatted_text .= "- **" . __('URL:', 'ai-power') . "** " . $url . "\n";
                }

                // Content/Description (conteúdo principal) - com limpeza de HTML
                if (!empty($item['content'])) {
                    $content = self::clean_html_content($item['content']);
                    if (strlen($content) > 500) {
                        $content = substr($content, 0, 500) . '...';
                    }
                    $formatted_text .= "- **" . __('Content:', 'ai-power') . "** " . $content . "\n";
                } elseif (!empty($item['description'])) {
                    $description = self::clean_html_content($item['description']);
                    if (strlen($description) > 500) {
                        $description = substr($description, 0, 500) . '...';
                    }
                    $formatted_text .= "- **" . __('Description:', 'ai-power') . "** " . $description . "\n";
                }

                // Author/Source info
                if (!empty($item['author'])) {
                    $formatted_text .= "- **" . __('Author:', 'ai-power') . "** " . trim($item['author']) . "\n";
                }

                // Date information
                if (!empty($item['date'])) {
                    $formatted_text .= "- **" . __('Date:', 'ai-power') . "** " . trim($item['date']) . "\n";
                } elseif (!empty($item['pubDate'])) {
                    $formatted_text .= "- **" . __('Published:', 'ai-power') . "** " . trim($item['pubDate']) . "\n";
                }

                // Category/Tags
                if (!empty($item['category'])) {
                    $categories = is_array($item['category']) ? implode(', ', $item['category']) : $item['category'];
                    $formatted_text .= "- **" . __('Category:', 'ai-power') . "** " . trim($categories) . "\n";
                }

                if (!empty($item['tags'])) {
                    $tags = is_array($item['tags']) ? implode(', ', $item['tags']) : $item['tags'];
                    $formatted_text .= "- **" . __('Tags:', 'ai-power') . "** " . trim($tags) . "\n";
                }

                // Image information
                if (!empty($item['image_url'])) {
                    $formatted_text .= "- **" . __('Image:', 'ai-power') . "** " . trim($item['image_url']) . "\n";
                } elseif (!empty($item['thumbnail'])) {
                    $formatted_text .= "- **" . __('Thumbnail:', 'ai-power') . "** " . trim($item['thumbnail']) . "\n";
                }

                // Additional fields (excerpt, summary, etc.) - com limpeza de HTML
                if (!empty($item['excerpt'])) {
                    $excerpt = self::clean_html_content($item['excerpt']);
                    $formatted_text .= "- **" . __('Excerpt:', 'ai-power') . "** " . $excerpt . "\n";
                }

                if (!empty($item['summary'])) {
                    $summary = self::clean_html_content($item['summary']);
                    $formatted_text .= "- **" . __('Summary:', 'ai-power') . "** " . $summary . "\n";
                }

                // Comments/engagement info
                if (isset($item['comments_count']) && $item['comments_count'] !== '') {
                    $formatted_text .= "- **" . __('Comments:', 'ai-power') . "** " . $item['comments_count'] . "\n";
                }

                if (isset($item['views']) && $item['views'] !== '') {
                    $formatted_text .= "- **" . __('Views:', 'ai-power') . "** " . $item['views'] . "\n";
                }

                // Source-specific fields
                if (!empty($item['source'])) {
                    $formatted_text .= "- **" . __('Source:', 'ai-power') . "** " . trim($item['source']) . "\n";
                }

                if (!empty($item['provider'])) {
                    $formatted_text .= "- **" . __('Provider:', 'ai-power') . "** " . trim($item['provider']) . "\n";
                }

                $formatted_text .= "\n"; // Separador entre itens
            }

            $formatted_text .= "---\n\n"; // Separador entre sources
        }

        // Remove the last separator
        $formatted_text = rtrim($formatted_text, "\n-");

        return $formatted_text;
    }
}
