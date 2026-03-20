<?php
defined('ABSPATH') or die('No script kiddies please!');

require_once ci9aip_SOURCES_DIR . 'source-interface.php';
require_once ci9aip_SOURCES_DIR . 'providers/common.php';
require_once ABSPATH . WPINC . '/feed.php';

class ci9aip_Google_News_Source implements ci9aip_SourceProviderInterface {
    public function fetch_items($source_post) {
        if (function_exists('ci9aip_log')) { ci9aip_log('Provider Google-News: início', ['source_id' => $source_post->ID]); }
        $query = (string) get_post_meta($source_post->ID, 'ci9aip_source_query', true);
        $max_items_per_url = (int) get_post_meta($source_post->ID, 'ci9aip_source_max_items', true) ?: 10;
        $lang = (string) get_post_meta($source_post->ID, 'ci9aip_source_lang', true) ?: 'pt';
        $region = (string) get_post_meta($source_post->ID, 'ci9aip_source_region', true) ?: 'BR';

        if (empty($query)) {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($query));
        $keywords = array_values(array_filter(array_map('trim', is_array($lines) ? $lines : []), function($k){ return $k !== ''; }));

        if (empty($keywords)) {
            return [];
        }

        $all_items = [];
        $errors = [];
        $success_sources = 0;

        foreach ($keywords as $q) {
            try {
                if (function_exists('ci9aip_log')) { ci9aip_log('Provider Google-News: buscando feed', ['q' => $q, 'lang' => $lang, 'region' => $region]); }
                $feed_url = 'https://news.google.com/rss/search?q=' . rawurlencode($q) . '&hl=' . $lang . '&gl=' . $region . '&ceid=' . $lang . ':' . $region;
                $feed = fetch_feed($feed_url);
                if (is_wp_error($feed)) {
                    $error_msg = $feed->get_error_message();
                    throw new Exception('Error fetching feed: ' . $error_msg);
                }

                $rss_items = $feed->get_items();
                if (empty($rss_items)) {
                    throw new Exception('Feed não contém itens para query: ' . $q);
                }

                $bucket = [];
                foreach ($rss_items as $item) {
                    try {
                        $parsed = $this->parse_rss_item($item, $feed_url);
                        if ($parsed) { $bucket[] = $parsed; }
                    } catch (Exception $e) {
                        
                    }
                }

                if ($max_items_per_url > 0 && count($bucket) > $max_items_per_url) {
                    $bucket = array_slice($bucket, 0, $max_items_per_url);
                }

                $all_items = array_merge($all_items, $bucket);
                $success_sources++;
            } catch (Exception $e) {
                if (function_exists('ci9aip_log')) { ci9aip_log('Provider Google-News: erro de feed', ['q' => $q, 'error' => $e->getMessage()]); }
                $errors[] = 'Query "' . $q . '": ' . $e->getMessage();
            }
        }

        $all_items = ci9aip_Provider_Common::remove_duplicate_items($all_items);
        $valid_items_count = count($all_items);

        $stats = ci9aip_Provider_Common::build_stats_item($success_sources, count($keywords), $valid_items_count, 'Google-News');
        if (function_exists('ci9aip_log')) { ci9aip_log('Provider Google-News: fim', ['valid' => count($all_items), 'errors' => count($errors)]); }
        if (!empty($errors)) {
            $errItem = ci9aip_Provider_Common::build_error_item($errors, 'Google-News');
            return array_merge($all_items, [$stats], $errItem ? [$errItem] : []);
        }
        return array_merge($all_items, [$stats]);
    }

    private function parse_rss_item($item, $feed_url) {
        try {
            $id = $item->get_id(true);
            if (empty($id)) {
                $link = $item->get_permalink();
                if (empty($link) && method_exists($item, 'get_link')) {
                    $link = $item->get_link();
                }
                $id = $link ? md5($link) : md5($item->get_title() . microtime(true));
            }

            $title = html_entity_decode($item->get_title() ?: 'Sem título', ENT_QUOTES | ENT_HTML5);
            $content = $item->get_content();
            $excerpt = $item->get_description();
            if (empty($content) && !empty($excerpt)) { $content = $excerpt; }
            if (empty($content)) { $content = 'Conteúdo não disponível'; }
            $link = $item->get_permalink();
            if (empty($link) && method_exists($item, 'get_link')) { $link = $item->get_link(); }

            $image_url = '';
            $enclosure = $item->get_enclosure();
            if ($enclosure && $enclosure->get_link()) { $image_url = $enclosure->get_link(); }

            return [
                'id' => $id,
                'title' => wp_strip_all_tags($title),
                'content' => $content,
                'excerpt' => wp_strip_all_tags($excerpt),
                'image_url' => $image_url,
                'source_link' => $link,
                'feed_url' => $feed_url,
            ];
        } catch (Exception $e) {
            return null;
        }
    }
}


