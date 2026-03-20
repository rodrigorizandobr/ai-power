<?php
defined('ABSPATH') or die('No script kiddies please!');

require_once ci9aip_SOURCES_DIR . 'source-interface.php';
require_once ci9aip_SOURCES_DIR . 'providers/common.php';
require_once ABSPATH . WPINC . '/feed.php';

class ci9aip_NYTimes_Source implements ci9aip_SourceProviderInterface {
    private $feed_url = 'https://rss.nytimes.com/services/xml/rss/nyt/HomePage.xml';

    public function fetch_items($source_post) {
        if (function_exists('ci9aip_log')) { ci9aip_log('Provider NYTimes: início', ['source_id' => $source_post->ID]); }
        $max_items_per_url = (int) get_post_meta($source_post->ID, 'ci9aip_source_max_items', true) ?: 10;
        try {
            if (function_exists('ci9aip_log')) { ci9aip_log('Provider NYTimes: buscando feed', ['feed' => $this->feed_url]); }
            $feed = fetch_feed($this->feed_url);
            if (is_wp_error($feed)) {
                throw new Exception('Error fetching feed: ' . $feed->get_error_message());
            }

            $rss_items = $feed->get_items();
            if (empty($rss_items)) {
                throw new Exception('Feed não contém itens');
            }

            $items = [];
            foreach ($rss_items as $item) {
                try {
                    $parsed = $this->parse_rss_item($item, $this->feed_url);
                    if ($parsed) { $items[] = $parsed; }
                } catch (Exception $e) {
                    
                }
            }

            if ($max_items_per_url > 0 && count($items) > $max_items_per_url) {
                $items = array_slice($items, 0, $max_items_per_url);
            }

            $items = ci9aip_Provider_Common::remove_duplicate_items($items);
            $items[] = ci9aip_Provider_Common::build_stats_item(1, 1, count($items), 'NYTimes');
            if (function_exists('ci9aip_log')) { ci9aip_log('Provider NYTimes: fim', ['valid' => count($items)]); }
            return $items;
        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) { ci9aip_log('Provider NYTimes: erro', ['error' => $e->getMessage()]); }
            $err = ci9aip_Provider_Common::build_error_item(['NYTimes: ' . $e->getMessage()], 'NYTimes');
            return $err ? [$err] : [];
        }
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


