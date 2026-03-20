<?php
defined('ABSPATH') or die('No script kiddies please!');

require_once ABSPATH . WPINC . '/feed.php';

function ci9aip_fetch_rss_items($url) {
    $feed = fetch_feed($url);
    if (is_wp_error($feed)) return [];
    
    // Busca todos os itens disponíveis
    $rss_items = $feed->get_items();

    $items = [];
    foreach ($rss_items as $item) {
        $id = $item->get_id(true) ?: md5($item->get_permalink());
        $title = html_entity_decode($item->get_title(), ENT_QUOTES | ENT_HTML5);
        $content = $item->get_content();
        $excerpt = $item->get_description();
        if (empty($content) && !empty($excerpt)) {
            $content = $excerpt; // fallback: usar descrição como conteúdo
        }
        $link = $item->get_permalink();
        if (empty($link) && method_exists($item, 'get_link')) {
            $link = $item->get_link();
        }
        $enclosure = $item->get_enclosure();
        $image_url = '';
        if ($enclosure && $enclosure->get_link()) {
            $image_url = $enclosure->get_link();
        }
        $items[] = [
            'id' => $id,
            'title' => wp_strip_all_tags($title),
            'content' => $content,
            'excerpt' => wp_strip_all_tags($excerpt),
            'image_url' => $image_url,
            'source_link' => $link,
        ];
    }
    return $items;
}


