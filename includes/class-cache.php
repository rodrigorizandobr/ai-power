<?php
/**
 * Cache Class for AI Power
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Cache
 * 
 * Handles all caching functionality for the plugin
 */
class AI_Power_Cache {
    
    /**
     * Cache group name
     */
    const CACHE_GROUP = 'ai_power';
    
    /**
     * Default cache duration
     */
    const DEFAULT_DURATION = 3600; // 1 hour
    
    /**
     * Cache keys prefix
     */
    const CACHE_PREFIX = 'aip_';
    
    /**
     * Initialize the cache class
     */
    public function __construct() {
        add_action('init', array($this, 'init_cache'));
        add_action('wp_ajax_ai_power_clear_cache', array($this, 'ajax_clear_cache'));
        add_action('wp_ajax_ai_power_cache_stats', array($this, 'ajax_cache_stats'));
    }
    
    /**
     * Initialize cache
     */
    public function init_cache() {
        // Check if caching is enabled
        if (!AI_Power_Config::get('cache_enabled', true)) {
            return;
        }
        
        // Add cache cleanup hook
        add_action('wp_scheduled_delete', array($this, 'cleanup_expired_cache'));
        
        // Add cache invalidation hooks
        add_action('save_post', array($this, 'invalidate_post_cache'));
        add_action('deleted_post', array($this, 'invalidate_post_cache'));
        add_action('updated_option', array($this, 'invalidate_option_cache'));
        add_action('deleted_option', array($this, 'invalidate_option_cache'));
    }
    
    /**
     * Get cached value
     * 
     * @param string $key Cache key
     * @param mixed $default Default value if cache miss
     * @return mixed Cached value or default
     */
    public function get($key, $default = null) {
        if (!AI_Power_Config::get('cache_enabled', true)) {
            return $default;
        }
        
        $cache_key = $this->get_cache_key($key);
        $cached_value = wp_cache_get($cache_key, self::CACHE_GROUP);
        
        if (false === $cached_value) {
            return $default;
        }
        
        // Check if cache is expired
        if (isset($cached_value['expires']) && $cached_value['expires'] < time()) {
            $this->delete($key);
            return $default;
        }
        
        return $cached_value['data'];
    }
    
    /**
     * Set cached value
     * 
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int $duration Cache duration in seconds
     * @return bool True if set successfully, false otherwise
     */
    public function set($key, $value, $duration = null) {
        if (!AI_Power_Config::get('cache_enabled', true)) {
            return false;
        }
        
        if ($duration === null) {
            $duration = AI_Power_Config::get('cache_duration', self::DEFAULT_DURATION);
        }
        
        $cache_key = $this->get_cache_key($key);
        $cache_data = array(
            'data' => $value,
            'expires' => time() + $duration,
            'created' => time(),
        );
        
        $result = wp_cache_set($cache_key, $cache_data, self::CACHE_GROUP, $duration);
        
        // Log cache operation
        if (isset($this->components['logger'])) {
            $this->components['logger']->debug('Cache set', array(
                'key' => $key,
                'duration' => $duration,
                'success' => $result,
            ));
        }
        
        return $result;
    }
    
    /**
     * Delete cached value
     * 
     * @param string $key Cache key
     * @return bool True if deleted successfully, false otherwise
     */
    public function delete($key) {
        $cache_key = $this->get_cache_key($key);
        $result = wp_cache_delete($cache_key, self::CACHE_GROUP);
        
        // Log cache operation
        if (isset($this->components['logger'])) {
            $this->components['logger']->debug('Cache deleted', array(
                'key' => $key,
                'success' => $result,
            ));
        }
        
        return $result;
    }
    
    /**
     * Check if key exists in cache
     * 
     * @param string $key Cache key
     * @return bool True if exists, false otherwise
     */
    public function exists($key) {
        if (!AI_Power_Config::get('cache_enabled', true)) {
            return false;
        }
        
        $cache_key = $this->get_cache_key($key);
        $cached_value = wp_cache_get($cache_key, self::CACHE_GROUP);
        
        if (false === $cached_value) {
            return false;
        }
        
        // Check if cache is expired
        if (isset($cached_value['expires']) && $cached_value['expires'] < time()) {
            $this->delete($key);
            return false;
        }
        
        return true;
    }
    
    /**
     * Get or set cached value
     * 
     * @param string $key Cache key
     * @param callable $callback Callback to generate value if cache miss
     * @param int $duration Cache duration in seconds
     * @return mixed Cached or generated value
     */
    public function remember($key, $callback, $duration = null) {
        $cached_value = $this->get($key);
        
        if ($cached_value !== null) {
            return $cached_value;
        }
        
        if (is_callable($callback)) {
            $value = call_user_func($callback);
            $this->set($key, $value, $duration);
            return $value;
        }
        
        return null;
    }
    
    /**
     * Increment cached value
     * 
     * @param string $key Cache key
     * @param int $offset Increment offset
     * @param int $initial Initial value if key doesn't exist
     * @return int|false New value or false on failure
     */
    public function increment($key, $offset = 1, $initial = 0) {
        if (!AI_Power_Config::get('cache_enabled', true)) {
            return false;
        }
        
        $cache_key = $this->get_cache_key($key);
        $current_value = wp_cache_get($cache_key, self::CACHE_GROUP);
        
        if (false === $current_value) {
            $new_value = $initial + $offset;
            $this->set($key, $new_value);
            return $new_value;
        }
        
        if (is_numeric($current_value['data'])) {
            $new_value = $current_value['data'] + $offset;
            $this->set($key, $new_value);
            return $new_value;
        }
        
        return false;
    }
    
    /**
     * Decrement cached value
     * 
     * @param string $key Cache key
     * @param int $offset Decrement offset
     * @param int $initial Initial value if key doesn't exist
     * @return int|false New value or false on failure
     */
    public function decrement($key, $offset = 1, $initial = 0) {
        return $this->increment($key, -$offset, $initial);
    }
    
    /**
     * Get multiple cached values
     * 
     * @param array $keys Array of cache keys
     * @return array Array of cached values
     */
    public function get_multiple($keys) {
        $results = array();
        
        foreach ($keys as $key) {
            $results[$key] = $this->get($key);
        }
        
        return $results;
    }
    
    /**
     * Set multiple cached values
     * 
     * @param array $values Array of key-value pairs
     * @param int $duration Cache duration in seconds
     * @return bool True if all set successfully, false otherwise
     */
    public function set_multiple($values, $duration = null) {
        $results = array();
        
        foreach ($values as $key => $value) {
            $results[$key] = $this->set($key, $value, $duration);
        }
        
        return !in_array(false, $results, true);
    }
    
    /**
     * Delete multiple cached values
     * 
     * @param array $keys Array of cache keys
     * @return bool True if all deleted successfully, false otherwise
     */
    public function delete_multiple($keys) {
        $results = array();
        
        foreach ($keys as $key) {
            $results[$key] = $this->delete($key);
        }
        
        return !in_array(false, $results, true);
    }
    
    /**
     * Clear all plugin cache
     * 
     * @return bool True if cleared successfully, false otherwise
     */
    public function clear() {
        // Clear WordPress object cache
        $result = wp_cache_flush_group(self::CACHE_GROUP);
        
        // Clear transients
        $this->clear_transients();
        
        // Log cache clear
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Cache cleared', array(
                'success' => $result,
            ));
        }
        
        return $result;
    }
    
    /**
     * Clear transients
     */
    private function clear_transients() {
        global $wpdb;
        
        $transient_keys = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_' . self::CACHE_PREFIX . '%'
            )
        );
        
        foreach ($transient_keys as $transient_key) {
            $key = str_replace('_transient_' . self::CACHE_PREFIX, '', $transient_key);
            delete_transient(self::CACHE_PREFIX . $key);
        }
        
        // Also clear timeout transients
        $timeout_keys = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_timeout_' . self::CACHE_PREFIX . '%'
            )
        );
        
        foreach ($timeout_keys as $timeout_key) {
            $key = str_replace('_transient_timeout_' . self::CACHE_PREFIX, '', $timeout_key);
            delete_transient(self::CACHE_PREFIX . $key);
        }
    }
    
    /**
     * Get cache statistics
     * 
     * @return array Cache statistics
     */
    public function get_stats() {
        global $wpdb;
        
        $stats = array();
        
        // Count transients
        $transient_count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_' . self::CACHE_PREFIX . '%'
            )
        );
        
        $stats['transient_count'] = intval($transient_count);
        
        // Count expired transients
        $expired_count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
                '_transient_timeout_' . self::CACHE_PREFIX . '%',
                time()
            )
        );
        
        $stats['expired_count'] = intval($expired_count);
        
        // Cache hit rate (estimated)
        $stats['estimated_hit_rate'] = $this->estimate_hit_rate();
        
        // Memory usage
        $stats['memory_usage'] = $this->get_memory_usage();
        
        return $stats;
    }
    
    /**
     * Estimate cache hit rate
     * 
     * @return float Estimated hit rate percentage
     */
    private function estimate_hit_rate() {
        // This is a simplified estimation
        // In a real implementation, you might want to track actual hits/misses
        
        $total_requests = get_transient(self::CACHE_PREFIX . 'total_requests') ?: 0;
        $cache_hits = get_transient(self::CACHE_PREFIX . 'cache_hits') ?: 0;
        
        if ($total_requests === 0) {
            return 0.0;
        }
        
        return round(($cache_hits / $total_requests) * 100, 2);
    }
    
    /**
     * Get memory usage
     * 
     * @return array Memory usage information
     */
    private function get_memory_usage() {
        $memory_info = array();
        
        if (function_exists('memory_get_usage')) {
            $memory_info['current'] = memory_get_usage(true);
            $memory_info['peak'] = memory_get_peak_usage(true);
        }
        
        if (function_exists('memory_get_usage')) {
            $memory_info['limit'] = ini_get('memory_limit');
        }
        
        return $memory_info;
    }
    
    /**
     * Cleanup expired cache
     */
    public function cleanup_expired_cache() {
        global $wpdb;
        
        // Delete expired transients
        $expired_transients = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
                '_transient_timeout_' . self::CACHE_PREFIX . '%',
                time()
            )
        );
        
        foreach ($expired_transients as $transient_key) {
            $key = str_replace('_transient_timeout_' . self::CACHE_PREFIX, '', $transient_key);
            delete_transient(self::CACHE_PREFIX . $key);
        }
        
        // Log cleanup
        if (isset($this->components['logger'])) {
            $this->components['logger']->debug('Expired cache cleaned up', array(
                'expired_count' => count($expired_transients),
            ));
        }
    }
    
    /**
     * Invalidate post-related cache
     * 
     * @param int $post_id Post ID
     */
    public function invalidate_post_cache($post_id) {
        $post_type = get_post_type($post_id);
        
        if ($post_type === 'post') {
            // Clear post-related cache
            $this->delete('posts_recent');
            $this->delete('posts_popular');
            $this->delete('posts_by_category');
            
            // Clear category cache
            $categories = get_the_category($post_id);
            foreach ($categories as $category) {
                $this->delete('category_' . $category->term_id);
            }
        }
    }
    
    /**
     * Invalidate option-related cache
     * 
     * @param string $option Option name
     */
    public function invalidate_option_cache($option) {
        if (strpos($option, 'ai_power_') === 0) {
            $this->clear();
        }
    }
    
    /**
     * Get cache key with prefix
     * 
     * @param string $key Original key
     * @return string Prefixed cache key
     */
    private function get_cache_key($key) {
        return self::CACHE_PREFIX . $key;
    }
    
    /**
     * AJAX handler for clearing cache
     */
    public function ajax_clear_cache() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $result = $this->clear();
        
        if ($result) {
            wp_send_json_success(__('Cache cleared successfully', 'ai-power'));
        } else {
            wp_send_json_error(__('Failed to clear cache', 'ai-power'));
        }
    }
    
    /**
     * AJAX handler for cache statistics
     */
    public function ajax_cache_stats() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $stats = $this->get_stats();
        wp_send_json_success($stats);
    }
    
    /**
     * Cache key patterns for invalidation
     */
    public function get_cache_patterns() {
        return array(
            'posts' => array(
                'posts_recent',
                'posts_popular',
                'posts_by_category',
                'posts_by_author',
            ),
            'sources' => array(
                'sources_active',
                'sources_stats',
                'source_content_*',
            ),
            'ai' => array(
                'openai_models',
                'generation_prompts',
                'ai_responses',
            ),
            'settings' => array(
                'plugin_settings',
                'user_preferences',
            ),
        );
    }
    
    /**
     * Invalidate cache by pattern
     * 
     * @param string $pattern Cache pattern
     * @return bool True if invalidated successfully, false otherwise
     */
    public function invalidate_by_pattern($pattern) {
        global $wpdb;
        
        $transient_keys = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_' . self::CACHE_PREFIX . $pattern
            )
        );
        
        foreach ($transient_keys as $transient_key) {
            $key = str_replace('_transient_' . self::CACHE_PREFIX, '', $transient_key);
            delete_transient(self::CACHE_PREFIX . $key);
        }
        
        return true;
    }
}

// Removed self-instantiation - handled by AI_Power::init_components()
