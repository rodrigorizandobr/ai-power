<?php
defined('ABSPATH') or die('No script kiddies please!');

require_once ci9aip_SOURCES_DIR . 'source-interface.php';
require_once ci9aip_SOURCES_DIR . 'providers/common.php';

class ci9aip_Page_Scraper_Source implements ci9aip_SourceProviderInterface {
    public function fetch_items($source_post) {
        if (function_exists('ci9aip_log')) { ci9aip_log('Provider Page-Scraper: início', ['source_id' => $source_post->ID]); }
        $urls = (string) get_post_meta($source_post->ID, 'ci9aip_source_url', true);
        $selector = (string) get_post_meta($source_post->ID, 'ci9aip_source_selector', true);
        $max_items_per_url = (int) get_post_meta($source_post->ID, 'ci9aip_source_max_items', true) ?: 10;

        if (empty($urls) || empty($selector)) {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($urls));
        $url_list = array_values(array_filter(array_map('trim', is_array($lines) ? $lines : []), function($k){ return $k !== ''; }));

        if (empty($url_list)) {
            return [];
        }

        $all_items = [];
        $errors = [];
        $success_sources = 0;

        foreach ($url_list as $url) {
            try {
                if (function_exists('ci9aip_log')) { ci9aip_log('Provider Page-Scraper: scraping', ['url' => $url, 'selector' => $selector]); }
                $items = $this->scrape_page($url, $selector, $max_items_per_url);
                if (!empty($items)) {
                    $all_items = array_merge($all_items, $items);
                    $success_sources++;
                }
            } catch (Exception $e) {
                if (function_exists('ci9aip_log')) { ci9aip_log('Provider Page-Scraper: erro scraping', ['url' => $url, 'error' => $e->getMessage()]); }
                $errors[] = 'URL ' . $url . ': ' . $e->getMessage();
            }
        }

        $all_items = ci9aip_Provider_Common::remove_duplicate_items($all_items);

        $stats = ci9aip_Provider_Common::build_stats_item($success_sources, count($url_list), count($all_items), 'Page-Scraper');
        if (function_exists('ci9aip_log')) { ci9aip_log('Provider Page-Scraper: fim', ['valid' => count($all_items), 'errors' => count($errors)]); }
        if (!empty($errors)) {
            $errItem = ci9aip_Provider_Common::build_error_item($errors, 'Page-Scraper');
            return array_merge($all_items, [$stats], $errItem ? [$errItem] : []);
        }
        return array_merge($all_items, [$stats]);
    }

    private function scrape_page($url, $selector, $max_items_per_url) {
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

            $elements = $xpath->query($selector);
            if ($elements->length === 0) {
                throw new Exception('Nenhum elemento encontrado com o seletor: ' . $selector);
            }

            $items = [];
            $count = 0;

            foreach ($elements as $element) {
                if ($count >= $max_items_per_url) {
                    break;
                }

                try {
                    $item = $this->parse_element($element, $url);
                    if ($item) {
                        $items[] = $item;
                        $count++;
                    }
                } catch (Exception $e) {
                    
                }
            }

            return $items;
        } catch (Exception $e) {
            throw new Exception('Error doing scraping: ' . $e->getMessage());
        }
    }

    private function parse_element($element, $url) {
        try {
            $title = $element->textContent ?: 'Sem título';
            $title = trim($title);
            if (empty($title)) {
                return null;
            }

            $id = md5($url . $title . microtime(true));
            $content = $title;
            $excerpt = substr($title, 0, 200);
            $link = $url;

            $image_url = '';
            $img = $element->getElementsByTagName('img')->item(0);
            if ($img && $img->hasAttribute('src')) {
                $image_url = $img->getAttribute('src');
                if (strpos($image_url, 'http') !== 0) {
                    $parsed_url = parse_url($url);
                    $base_url = $parsed_url['scheme'] . '://' . $parsed_url['host'];
                    $image_url = $base_url . (strpos($image_url, '/') === 0 ? '' : '/') . $image_url;
                }
            }

            return [
                'id' => $id,
                'title' => wp_strip_all_tags($title),
                'content' => $content,
                'excerpt' => wp_strip_all_tags($excerpt),
                'image_url' => $image_url,
                'source_link' => $link,
                'feed_url' => $url,
            ];
        } catch (Exception $e) {
            return null;
        }
    }
}
