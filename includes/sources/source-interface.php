<?php
defined('ABSPATH') or die('No script kiddies please!');

interface ci9aip_SourceProviderInterface {
    /**
     * Dado um post do CPT ai_source, retorna uma lista de itens normalizados
     * Cada item deve conter no mínimo: id (único), title, content, excerpt (opcional), image_url (opcional)
     * @param WP_Post $source_post
     * @return array<int,array>|WP_Error
     */
    public function fetch_items($source_post);
}


