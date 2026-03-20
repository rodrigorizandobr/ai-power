<?php
defined('ABSPATH') or die('No script kiddies please!');

require_once ci9aip_SOURCES_DIR . 'source-interface.php';
require_once ci9aip_SOURCES_DIR . 'providers/common.php';
require_once ABSPATH . WPINC . '/feed.php';

class ci9aip_Dailymotion_Source implements ci9aip_SourceProviderInterface {
    public function fetch_items($source_post) {
        if (function_exists('ci9aip_log')) { ci9aip_log('Provider Dailymotion: início', ['source_id' => $source_post->ID]); }
        $url = (string) get_post_meta($source_post->ID, 'ci9aip_source_url', true);
        $max_items_per_url = (int) get_post_meta($source_post->ID, 'ci9aip_source_max_items', true) ?: 10;

        if (empty($url)) {
            return [];
        }

        try {
            $rss_url = $this->discover_rss_url($url);
            if (empty($rss_url)) {
                throw new Exception('Não foi possível descobrir RSS para: ' . $url);
            }

            if (function_exists('ci9aip_log')) { ci9aip_log('Provider Dailymotion: feed detectado', ['rss' => $rss_url]); }
            $feed = fetch_feed($rss_url);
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
                    $parsed = $this->parse_rss_item($item, $rss_url);
                    if ($parsed) { $items[] = $parsed; }
                } catch (Exception $e) {
                    
                }
            }

            if ($max_items_per_url > 0 && count($items) > $max_items_per_url) {
                $items = array_slice($items, 0, $max_items_per_url);
            }

            $items = ci9aip_Provider_Common::remove_duplicate_items($items);
            $items[] = ci9aip_Provider_Common::build_stats_item(1, 1, count($items), 'Dailymotion');
            if (function_exists('ci9aip_log')) { ci9aip_log('Provider Dailymotion: fim', ['valid' => count($items)]); }
            return $items;
        } catch (Exception $e) {
            if (function_exists('ci9aip_log')) { ci9aip_log('Provider Dailymotion: erro', ['url' => $url, 'error' => $e->getMessage()]); }
            $err = ci9aip_Provider_Common::build_error_item(['Dailymotion: ' . $e->getMessage()], 'Dailymotion');
            return $err ? [$err] : [];
        }
    }

    private function discover_rss_url($url) {
        try {
            $response = wp_remote_get($url, ['timeout' => 30]);
            if (is_wp_error($response)) {
                throw new Exception('Failed to access URL: ' . $response->get_error_message());
            }

            $html = wp_remote_retrieve_body($response);
            if (empty($html)) {
                throw new Exception('HTML vazio retornado');
            }

            $dom = new DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);

            $rss_url = '';
            $alternate_links = $xpath->query('//link[@rel="alternate" and @type="application/rss+xml"]');
            if ($alternate_links->length > 0) {
                $href = $alternate_links->item(0)->getAttribute('href');
                if (!empty($href)) {
                    $rss_url = $href;
                }
            }

            if (empty($rss_url)) {
                throw new Exception('Nenhum link RSS encontrado');
            }

            return $rss_url;
        } catch (Exception $e) {
            return null;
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


