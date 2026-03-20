<?php
defined('ABSPATH') or die('No script kiddies please!');

require_once ci9aip_SOURCES_DIR . 'source-interface.php';

abstract class ci9aip_Stub_Source implements ci9aip_SourceProviderInterface {
    abstract protected function get_name();
    public function fetch_items($source_post) {
        $msg = $this->get_name() . ' requer configuração de API e implementação específica.';
        return [[
            'id' => md5($this->get_name()),
            'title' => $msg,
            'content' => $msg,
            'excerpt' => $msg,
            'image_url' => '',
            'source_link' => '',
        ]];
    }
}

class ci9aip_Amazon_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Amazon'; } }
class ci9aip_eBay_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'eBay'; } }
class ci9aip_AliExpress_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'AliExpress'; } }
class ci9aip_ClickBank_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'ClickBank'; } }
class ci9aip_Envato_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Envato'; } }
class ci9aip_CareerJet_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'CareerJet'; } }
class ci9aip_Facebook_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Facebook'; } }
class ci9aip_Twitter_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Twitter'; } }
class ci9aip_Instagram_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Instagram'; } }
class ci9aip_Pinterest_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Pinterest'; } }
class ci9aip_TikTok_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'TikTok'; } }
class ci9aip_Telegram_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Telegram'; } }
class ci9aip_Google_Maps_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Google Maps'; } }
class ci9aip_Google_Trends_Source extends ci9aip_Stub_Source { protected function get_name(){ return 'Google Trends'; } }


