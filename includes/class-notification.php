<?php
/**
 * Notification Class for AI Power
 * 
 * @package AI_Power
 * @since 1.0.1
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AI_Power_Notification
 * 
 * Handles all notification functionality for the plugin
 */
class AI_Power_Notification {
    
    /**
     * Notification types
     */
    const TYPE_EMAIL = 'email';
    const TYPE_ADMIN_NOTICE = 'admin_notice';
    const TYPE_DASHBOARD_WIDGET = 'dashboard_widget';
    const TYPE_WEBHOOK = 'webhook';
    
    /**
     * Notification events
     */
    const EVENT_GENERATION_START = 'generation_start';
    const EVENT_GENERATION_COMPLETE = 'generation_complete';
    const EVENT_GENERATION_ERROR = 'generation_error';
    const EVENT_SOURCE_UPDATE = 'source_update';
    const EVENT_SYSTEM_ERROR = 'system_error';
    const EVENT_QUOTA_EXCEEDED = 'quota_exceeded';
    
    /**
     * Initialize the notification class
     */
    public function __construct() {
        add_action('init', array($this, 'init_notifications'));
        add_action('wp_ajax_ai_power_test_notification', array($this, 'ajax_test_notification'));
        add_action('wp_ajax_ai_power_save_notification_settings', array($this, 'ajax_save_notification_settings'));
    }
    
    /**
     * Initialize notifications
     */
    public function init_notifications() {
        // Check if notifications are enabled
        if (!AI_Power_Config::get('email_notifications', false)) {
            return;
        }
        
        // Add notification hooks
        add_action('ai_power_generation_start', array($this, 'notify_generation_start'));
        add_action('ai_power_generation_complete', array($this, 'notify_generation_complete'));
        add_action('ai_power_generation_error', array($this, 'notify_generation_error'));
        add_action('ai_power_source_update', array($this, 'notify_source_update'));
        add_action('ai_power_system_error', array($this, 'notify_system_error'));
        add_action('ai_power_quota_exceeded', array($this, 'notify_quota_exceeded'));
    }
    
    /**
     * Send notification
     * 
     * @param string $event Event type
     * @param array $data Notification data
     * @param string $type Notification type
     * @return bool True if sent successfully, false otherwise
     */
    public function send_notification($event, $data = array(), $type = self::TYPE_EMAIL) {
        // Check if notifications are enabled for this event
        $enabled_events = AI_Power_Config::get('notification_events', array());
        if (!in_array($event, $enabled_events)) {
            return false;
        }
        
        // Check if this notification type is enabled
        if (!$this->is_notification_type_enabled($type)) {
            return false;
        }
        
        // Rate limiting for notifications
        if (!$this->check_notification_rate_limit($event)) {
            return false;
        }
        
        $result = false;
        
        switch ($type) {
            case self::TYPE_EMAIL:
                $result = $this->send_email_notification($event, $data);
                break;
                
            case self::TYPE_ADMIN_NOTICE:
                $result = $this->send_admin_notice($event, $data);
                break;
                
            case self::TYPE_DASHBOARD_WIDGET:
                $result = $this->send_dashboard_notification($event, $data);
                break;
                
            case self::TYPE_WEBHOOK:
                $result = $this->send_webhook_notification($event, $data);
                break;
        }
        
        // Log notification
        if (isset($this->components['logger'])) {
            $this->components['logger']->info('Notification sent', array(
                'event' => $event,
                'type' => $type,
                'success' => $result,
                'data' => $data,
            ));
        }
        
        return $result;
    }
    
    /**
     * Send email notification
     * 
     * @param string $event Event type
     * @param array $data Notification data
     * @return bool True if sent successfully, false otherwise
     */
    private function send_email_notification($event, $data) {
        $admin_email = AI_Power_Config::get('admin_email', get_option('admin_email'));
        
        if (empty($admin_email)) {
            return false;
        }
        
        $subject = $this->get_email_subject($event, $data);
        $message = $this->get_email_message($event, $data);
        $headers = $this->get_email_headers();
        
        $result = wp_mail($admin_email, $subject, $message, $headers);
        
        // Log email result
        if (isset($this->components['logger'])) {
            $this->components['logger']->debug('Email notification sent', array(
                'event' => $event,
                'to' => $admin_email,
                'subject' => $subject,
                'success' => $result,
            ));
        }
        
        return $result;
    }
    
    /**
     * Send admin notice
     * 
     * @param string $event Event type
     * @param array $data Notification data
     * @return bool True if sent successfully, false otherwise
     */
    private function send_admin_notice($event, $data) {
        $notice_key = 'ai_power_' . $event;
        $message = $this->get_admin_notice_message($event, $data);
        $type = $this->get_admin_notice_type($event);
        
        // Store notice in options for display
        $notices = get_option('ai_power_admin_notices', array());
        $notices[] = array(
            'message' => $message,
            'type' => $type,
            'event' => $event,
            'data' => $data,
            'timestamp' => current_time('mysql'),
        );
        
        update_option('ai_power_admin_notices', $notices);
        
        return true;
    }
    
    /**
     * Send dashboard notification
     * 
     * @param string $event Event type
     * @param array $data Notification data
     * @return bool True if sent successfully, false otherwise
     */
    private function send_dashboard_notification($event, $data) {
        // Store notification in user meta for dashboard display
        $user_id = get_current_user_id();
        if (!$user_id) {
            return false;
        }
        
        $notifications = get_user_meta($user_id, 'ai_power_notifications', true);
        if (!is_array($notifications)) {
            $notifications = array();
        }
        
        $notifications[] = array(
            'event' => $event,
            'data' => $data,
            'timestamp' => current_time('mysql'),
            'read' => false,
        );
        
        // Keep only last 50 notifications
        if (count($notifications) > 50) {
            $notifications = array_slice($notifications, -50);
        }
        
        update_user_meta($user_id, 'ai_power_notifications', $notifications);
        
        return true;
    }
    
    /**
     * Send webhook notification
     * 
     * @param string $event Event type
     * @param array $data Notification data
     * @return bool True if sent successfully, false otherwise
     */
    private function send_webhook_notification($event, $data) {
        $webhook_url = AI_Power_Config::get('webhook_url', '');
        
        if (empty($webhook_url)) {
            return false;
        }
        
        $payload = array(
            'event' => $event,
            'timestamp' => current_time('mysql'),
            'data' => $data,
            'plugin_version' => AI_POWER_VERSION,
            'site_url' => get_site_url(),
        );
        
        $response = wp_remote_post($webhook_url, array(
            'body' => json_encode($payload),
            'headers' => array(
                'Content-Type' => 'application/json',
                'User-Agent' => 'AI Power/' . AI_POWER_VERSION,
            ),
            'timeout' => 30,
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        return $status_code >= 200 && $status_code < 300;
    }
    
    /**
     * Get email subject
     * 
     * @param string $event Event type
     * @param array $data Notification data
     * @return string Email subject
     */
    private function get_email_subject($event, $data) {
        $site_name = get_bloginfo('name');
        
        switch ($event) {
            case self::EVENT_GENERATION_START:
                return sprintf('[%s] AI Post Generation Started', $site_name);
                
            case self::EVENT_GENERATION_COMPLETE:
                $post_title = $data['post_title'] ?? 'Unknown Post';
                return sprintf('[%s] AI Post Generated: %s', $site_name, $post_title);
                
            case self::EVENT_GENERATION_ERROR:
                return sprintf('[%s] AI Post Generation Error', $site_name);
                
            case self::EVENT_SOURCE_UPDATE:
                return sprintf('[%s] Content Source Updated', $site_name);
                
            case self::EVENT_SYSTEM_ERROR:
                return sprintf('[%s] System Error Detected', $site_name);
                
            case self::EVENT_QUOTA_EXCEEDED:
                return sprintf('[%s] API Quota Exceeded', $site_name);
                
            default:
                return sprintf('[%s] AI Power Notification', $site_name);
        }
    }
    
    /**
     * Get email message
     * 
     * @param string $event Event type
     * @param array $data Notification data
     * @return string Email message
     */
    private function get_email_message($event, $data) {
        $site_name = get_bloginfo('name');
        $site_url = get_site_url();
        $admin_url = admin_url();
        
        $message = "Hello,\n\n";
        $message .= "This is an automated notification from the AI Power plugin on {$site_name}.\n\n";
        
        switch ($event) {
            case self::EVENT_GENERATION_START:
                $message .= "AI post generation has started.\n";
                $message .= "Prompt: " . ($data['prompt'] ?? 'N/A') . "\n";
                $message .= "Source: " . ($data['source'] ?? 'N/A') . "\n";
                break;
                
            case self::EVENT_GENERATION_COMPLETE:
                $message .= "AI post generation completed successfully.\n";
                $message .= "Post Title: " . ($data['post_title'] ?? 'N/A') . "\n";
                $message .= "Post ID: " . ($data['post_id'] ?? 'N/A') . "\n";
                $message .= "View Post: " . ($data['post_url'] ?? 'N/A') . "\n";
                $message .= "Edit Post: " . admin_url('post.php?post=' . ($data['post_id'] ?? '') . '&action=edit') . "\n";
                break;
                
            case self::EVENT_GENERATION_ERROR:
                $message .= "AI post generation encountered an error.\n";
                $message .= "Error: " . ($data['error'] ?? 'Unknown error') . "\n";
                $message .= "Prompt: " . ($data['prompt'] ?? 'N/A') . "\n";
                break;
                
            case self::EVENT_SOURCE_UPDATE:
                $message .= "Content source has been updated.\n";
                $message .= "Source: " . ($data['source_name'] ?? 'N/A') . "\n";
                $message .= "Type: " . ($data['source_type'] ?? 'N/A') . "\n";
                $message .= "Items Found: " . ($data['items_count'] ?? 'N/A') . "\n";
                break;
                
            case self::EVENT_SYSTEM_ERROR:
                $message .= "A system error has been detected.\n";
                $message .= "Error: " . ($data['error'] ?? 'Unknown error') . "\n";
                $message .= "File: " . ($data['file'] ?? 'N/A') . "\n";
                $message .= "Line: " . ($data['line'] ?? 'N/A') . "\n";
                break;
                
            case self::EVENT_QUOTA_EXCEEDED:
                $message .= "API quota has been exceeded.\n";
                $message .= "Service: " . ($data['service'] ?? 'N/A') . "\n";
                $message .= "Limit: " . ($data['limit'] ?? 'N/A') . "\n";
                $message .= "Used: " . ($data['used'] ?? 'N/A') . "\n";
                break;
        }
        
        $message .= "\n";
        $message .= "You can manage the plugin settings at: {$admin_url}admin.php?page=ci9aip-settings\n";
        $message .= "View the plugin settings at: {$admin_url}admin.php?page=ci9aip-settings\n\n";
        $message .= "Best regards,\n";
        $message .= "AI Power Plugin\n";
        $message .= "{$site_name}\n";
        $message .= "{$site_url}\n";
        
        return $message;
    }
    
    /**
     * Get email headers
     * 
     * @return array Email headers
     */
    private function get_email_headers() {
        $site_name = get_bloginfo('name');
        $admin_email = get_option('admin_email');
        
        return array(
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . $site_name . ' <' . $admin_email . '>',
            'Reply-To: ' . $admin_email,
        );
    }
    
    /**
     * Get admin notice message
     * 
     * @param string $event Event type
     * @param array $data Notification data
     * @return string Admin notice message
     */
    private function get_admin_notice_message($event, $data) {
        switch ($event) {
            case self::EVENT_GENERATION_START:
                return sprintf(
                    __('AI Power: Generation started for prompt: %s', 'ai-power'),
                    esc_html($data['prompt'] ?? 'N/A')
                );
                
            case self::EVENT_GENERATION_COMPLETE:
                return sprintf(
                    __('AI Power: Post generated successfully: %s', 'ai-power'),
                    esc_html($data['post_title'] ?? 'N/A')
                );
                
            case self::EVENT_GENERATION_ERROR:
                return sprintf(
                    __('AI Power: Generation error: %s', 'ai-power'),
                    esc_html($data['error'] ?? 'Unknown error')
                );
                
            case self::EVENT_SOURCE_UPDATE:
                return sprintf(
                    __('AI Power: Source updated: %s items found', 'ai-power'),
                    esc_html($data['items_count'] ?? 'N/A')
                );
                
            case self::EVENT_SYSTEM_ERROR:
                return sprintf(
                    __('AI Power: System error detected: %s', 'ai-power'),
                    esc_html($data['error'] ?? 'Unknown error')
                );
                
            case self::EVENT_QUOTA_EXCEEDED:
                return sprintf(
                    __('AI Power: API quota exceeded for %s', 'ai-power'),
                    esc_html($data['service'] ?? 'N/A')
                );
                
            default:
                return __('AI Power: Notification received', 'ai-power');
        }
    }
    
    /**
     * Get admin notice type
     * 
     * @param string $event Event type
     * @return string Notice type (success, warning, error, info)
     */
    private function get_admin_notice_type($event) {
        switch ($event) {
            case self::EVENT_GENERATION_COMPLETE:
            case self::EVENT_SOURCE_UPDATE:
                return 'success';
                
            case self::EVENT_GENERATION_START:
                return 'info';
                
            case self::EVENT_GENERATION_ERROR:
            case self::EVENT_SYSTEM_ERROR:
            case self::EVENT_QUOTA_EXCEEDED:
                return 'error';
                
            default:
                return 'info';
        }
    }
    
    /**
     * Check if notification type is enabled
     * 
     * @param string $type Notification type
     * @return bool True if enabled, false otherwise
     */
    private function is_notification_type_enabled($type) {
        $enabled_types = AI_Power_Config::get('notification_types', array(self::TYPE_EMAIL));
        return in_array($type, $enabled_types);
    }
    
    /**
     * Check notification rate limit
     * 
     * @param string $event Event type
     * @return bool True if allowed, false if rate limited
     */
    private function check_notification_rate_limit($event) {
        // Rate limiting removido
        return true;
    }
    
    /**
     * Get user notifications
     * 
     * @param int $user_id User ID
     * @param int $limit Number of notifications to return
     * @return array User notifications
     */
    public function get_user_notifications($user_id = null, $limit = 10) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return array();
        }
        
        $notifications = get_user_meta($user_id, 'ai_power_notifications', true);
        
        if (!is_array($notifications)) {
            return array();
        }
        
        // Sort by timestamp (newest first)
        usort($notifications, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });
        
        // Limit results
        if ($limit > 0) {
            $notifications = array_slice($notifications, 0, $limit);
        }
        
        return $notifications;
    }
    
    /**
     * Mark notification as read
     * 
     * @param int $notification_index Notification index
     * @param int $user_id User ID
     * @return bool True if marked as read, false otherwise
     */
    public function mark_notification_read($notification_index, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        $notifications = get_user_meta($user_id, 'ai_power_notifications', true);
        
        if (!is_array($notifications) || !isset($notifications[$notification_index])) {
            return false;
        }
        
        $notifications[$notification_index]['read'] = true;
        update_user_meta($user_id, 'ai_power_notifications', $notifications);
        
        return true;
    }
    
    /**
     * Mark all notifications as read
     * 
     * @param int $user_id User ID
     * @return bool True if marked as read, false otherwise
     */
    public function mark_all_notifications_read($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        $notifications = get_user_meta($user_id, 'ai_power_notifications', true);
        
        if (!is_array($notifications)) {
            return false;
        }
        
        foreach ($notifications as &$notification) {
            $notification['read'] = true;
        }
        
        update_user_meta($user_id, 'ai_power_notifications', $notifications);
        
        return true;
    }
    
    /**
     * Clear user notifications
     * 
     * @param int $user_id User ID
     * @return bool True if cleared, false otherwise
     */
    public function clear_user_notifications($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        return delete_user_meta($user_id, 'ai_power_notifications');
    }
    
    /**
     * Get notification statistics
     * 
     * @return array Notification statistics
     */
    public function get_notification_stats() {
        $stats = array();
        
        // Count total notifications sent
        $total_sent = get_option('ai_power_notifications_sent', 0);
        $stats['total_sent'] = $total_sent;
        
        // Count notifications by type
        $by_type = get_option('ai_power_notifications_by_type', array());
        $stats['by_type'] = $by_type;
        
        // Count notifications by event
        $by_event = get_option('ai_power_notifications_by_event', array());
        $stats['by_event'] = $by_event;
        
        // Count unread notifications for current user
        $user_id = get_current_user_id();
        if ($user_id) {
            $notifications = $this->get_user_notifications($user_id, -1);
            $unread_count = 0;
            foreach ($notifications as $notification) {
                if (!$notification['read']) {
                    $unread_count++;
                }
            }
            $stats['unread_count'] = $unread_count;
        }
        
        return $stats;
    }
    
    /**
     * Notification hooks
     */
    public function notify_generation_start($data) {
        $this->send_notification(self::EVENT_GENERATION_START, $data);
    }
    
    public function notify_generation_complete($data) {
        $this->send_notification(self::EVENT_GENERATION_COMPLETE, $data);
    }
    
    public function notify_generation_error($data) {
        $this->send_notification(self::EVENT_GENERATION_ERROR, $data);
    }
    
    public function notify_source_update($data) {
        $this->send_notification(self::EVENT_SOURCE_UPDATE, $data);
    }
    
    public function notify_system_error($data) {
        $this->send_notification(self::EVENT_SYSTEM_ERROR, $data);
    }
    
    public function notify_quota_exceeded($data) {
        $this->send_notification(self::EVENT_QUOTA_EXCEEDED, $data);
    }
    
    /**
     * AJAX handler for testing notification
     */
    public function ajax_test_notification() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $type = sanitize_text_field($_POST['type'] ?? self::TYPE_EMAIL);
        $event = sanitize_text_field($_POST['event'] ?? self::EVENT_GENERATION_COMPLETE);
        
        $test_data = array(
            'post_title' => 'Test Post',
            'post_id' => 0,
            'post_url' => get_site_url(),
            'prompt' => 'This is a test notification',
            'source' => 'Test Source',
        );
        
        $result = $this->send_notification($event, $test_data, $type);
        
        if ($result) {
            wp_send_json_success(__('Test notification sent successfully', 'ai-power'));
        } else {
            wp_send_json_error(__('Failed to send test notification', 'ai-power'));
        }
    }
    
    /**
     * AJAX handler for saving notification settings
     */
    public function ajax_save_notification_settings() {
        // Check nonce and capabilities
        if (!AI_Power_Security::verify_nonce($_POST['nonce']) || 
            !AI_Power_Security::user_can_admin()) {
            wp_send_json_error(__('Security check failed', 'ai-power'));
        }
        
        $settings = array(
            'email_notifications' => AI_Power_Security::sanitize_bool($_POST['email_notifications'] ?? false),
            'admin_email' => AI_Power_Security::sanitize_email($_POST['admin_email'] ?? ''),
            'notification_events' => AI_Power_Security::sanitize_text($_POST['notification_events'] ?? array()),
            'notification_types' => AI_Power_Security::sanitize_text($_POST['notification_types'] ?? array()),
            'max_notifications_per_hour' => AI_Power_Security::sanitize_int($_POST['max_notifications_per_hour'] ?? 10),
            'webhook_url' => AI_Power_Security::sanitize_url($_POST['webhook_url'] ?? ''),
        );
        
        $result = AI_Power_Config::set_multiple($settings);
        
        if ($result) {
            wp_send_json_success(__('Notification settings saved successfully', 'ai-power'));
        } else {
            wp_send_json_error(__('Failed to save notification settings', 'ai-power'));
        }
    }
}

// Removed self-instantiation - handled by AI_Power::init_components()
