<?php
defined('ABSPATH') or die('No script kiddies please!');

require_once ci9aip_SOURCES_DIR . 'source-interface.php';
require_once ci9aip_SOURCES_DIR . 'providers/common.php';
require_once ABSPATH . WPINC . '/feed.php';

class ci9aip_RSS_Source implements ci9aip_SourceProviderInterface {
    public function fetch_items($source_post) {
        if (function_exists('ci9aip_log')) { ci9aip_log('Provider RSS-Source: início', ['source_id' => $source_post->ID]); }
        $urls = (string) get_post_meta($source_post->ID, 'ci9aip_source_url', true);
        $max_items_per_url = (int) get_post_meta($source_post->ID, 'ci9aip_source_max_items', true) ?: 10;

        if (empty($urls)) {
            return [];
        }

        $urls = ci9aip_Provider_Common::parse_urls_from_text($urls);
        if (empty($urls)) {
            return [];
        }

        $all_items = [];
        $errors = [];
        $success_sources = 0;

        foreach ($urls as $url) {
            try {
                if (function_exists('ci9aip_log')) { ci9aip_log('Provider RSS-Source: buscando feed', ['url' => $url]); }
                $feed = fetch_feed($url);
                if (is_wp_error($feed)) {
                    throw new Exception('Error fetching feed: ' . $feed->get_error_message());
                }

                $rss_items = $feed->get_items();
                if (empty($rss_items)) {
                    throw new Exception('Feed não contém itens');
                }

                $bucket = [];
                foreach ($rss_items as $item) {
                    try {
                        $parsed = $this->parse_rss_item($item, $url);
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
                if (function_exists('ci9aip_log')) { ci9aip_log('Provider RSS-Source: erro no feed', ['url' => $url, 'error' => $e->getMessage()]); }
                $errors[] = 'URL ' . $url . ': ' . $e->getMessage();
            }
        }

        $all_items = ci9aip_Provider_Common::remove_duplicate_items($all_items);

        $stats = ci9aip_Provider_Common::build_stats_item($success_sources, count($urls), count($all_items), 'RSS');
        if (function_exists('ci9aip_log')) { ci9aip_log('Provider RSS-Source: fim', ['valid' => count($all_items), 'errors' => count($errors)]); }
        if (!empty($errors)) {
            $errItem = ci9aip_Provider_Common::build_error_item($errors, 'RSS');
            return array_merge($all_items, [$stats], $errItem ? [$errItem] : []);
        }
        return array_merge($all_items, [$stats]);
    }

    private function parse_rss_item($item, $feed_url) {
        try {
            $id = $item->get_id(true);
            if (empty($id)) {
                $link = $item->get_permalink() ?: (method_exists($item, 'get_link') ? $item->get_link() : '');
                $id = $link ? md5($link) : md5($item->get_title() . microtime(true));
            }
            $title = html_entity_decode($item->get_title() ?: 'Sem título', ENT_QUOTES | ENT_HTML5);
            $content = $item->get_content();
            $excerpt = $item->get_description();
            if (empty($content) && !empty($excerpt)) { $content = $excerpt; }
            if (empty($content)) { $content = 'Conteúdo não disponível'; }
            $link = $item->get_permalink() ?: (method_exists($item, 'get_link') ? $item->get_link() : '');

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


