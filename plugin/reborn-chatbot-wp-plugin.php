<?php
/**
 * Plugin Name: Reborn Chatbot Widget
 * Plugin URI: https://ilovechatbot.com
 * Description: Easily integrate Reborn Clinics AI chatbot widget into your WordPress website
 * Version: 1.0.0
 * Author: Reborn Clinics
 * License: GPL v2 or later
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class RebornChatbotPlugin {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'settings_init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        // Plugin initialization
    }
    
    public function activate() {
        // Set default options
        add_option('reborn_chatbot_enabled', '1');
        add_option('reborn_chatbot_api_url', 'https://yourdomain.com');
        add_option('reborn_chatbot_position', 'bottom-right');
        add_option('reborn_chatbot_pages', 'all');
    }
    
    public function deactivate() {
        // Cleanup if needed
    }
    
    public function enqueue_scripts() {
        // Check if chatbot is enabled
        if (!get_option('reborn_chatbot_enabled', '1')) {
            return;
        }
        
        // Check page restrictions
        $pages_setting = get_option('reborn_chatbot_pages', 'all');
        if ($pages_setting === 'homepage' && !is_front_page()) {
            return;
        }
        
        $api_url = get_option('reborn_chatbot_api_url', 'https://yourdomain.com');
        $script_url = rtrim($api_url, '/') . '/bot.js';
        
        // Enqueue the chatbot script
        wp_enqueue_script(
            'reborn-chatbot-widget',
            $script_url,
            array(),
            '1.0.0',
            true
        );
        
        // Add custom positioning if needed
        $position = get_option('reborn_chatbot_position', 'bottom-right');
        if ($position !== 'bottom-right') {
            $this->add_position_css($position);
        }
    }
    
    private function add_position_css($position) {
        $css = '';
        switch ($position) {
            case 'bottom-left':
                $css = '#reborn-chatbot-widget { right: auto !important; left: 20px !important; }';
                break;
            case 'top-right':
                $css = '#reborn-chatbot-widget { bottom: auto !important; top: 20px !important; }
                        .reborn-chatbot-window { bottom: auto !important; top: 90px !important; }';
                break;
            case 'top-left':
                $css = '#reborn-chatbot-widget { bottom: auto !important; top: 20px !important; right: auto !important; left: 20px !important; }
                        .reborn-chatbot-window { bottom: auto !important; top: 90px !important; right: auto !important; left: 20px !important; }';
                break;
        }
        
        if ($css) {
            wp_add_inline_style('reborn-chatbot-widget', $css);
        }
    }
    
    public function add_admin_menu() {
        add_options_page(
            'Reborn Chatbot Settings',
            'Reborn Chatbot',
            'manage_options',
            'reborn-chatbot',
            array($this, 'admin_page')
        );
    }
    
    public function settings_init() {
        register_setting('reborn_chatbot_settings', 'reborn_chatbot_enabled');
        register_setting('reborn_chatbot_settings', 'reborn_chatbot_api_url');
        register_setting('reborn_chatbot_settings', 'reborn_chatbot_position');
        register_setting('reborn_chatbot_settings', 'reborn_chatbot_pages');
        
        add_settings_section(
            'reborn_chatbot_section',
            'Chatbot Configuration',
            array($this, 'settings_section_callback'),
            'reborn_chatbot_settings'
        );
        
        add_settings_field(
            'reborn_chatbot_enabled',
            'Enable Chatbot',
            array($this, 'enabled_field_callback'),
            'reborn_chatbot_settings',
            'reborn_chatbot_section'
        );
        
        add_settings_field(
            'reborn_chatbot_api_url',
            'API URL',
            array($this, 'api_url_field_callback'),
            'reborn_chatbot_settings',
            'reborn_chatbot_section'
        );
        
        add_settings_field(
            'reborn_chatbot_position',
            'Widget Position',
            array($this, 'position_field_callback'),
            'reborn_chatbot_settings',
            'reborn_chatbot_section'
        );
        
        add_settings_field(
            'reborn_chatbot_pages',
            'Show On Pages',
            array($this, 'pages_field_callback'),
            'reborn_chatbot_settings',
            'reborn_chatbot_section'
        );
    }
    
    public function settings_section_callback() {
        echo '<p>Configure your Reborn Clinics chatbot widget settings below.</p>';
    }
    
    public function enabled_field_callback() {
        $enabled = get_option('reborn_chatbot_enabled', '1');
        echo '<input type="checkbox" name="reborn_chatbot_enabled" value="1" ' . checked($enabled, '1', false) . ' />';
        echo '<label for="reborn_chatbot_enabled">Enable the chatbot widget on your website</label>';
    }
    
    public function api_url_field_callback() {
        $api_url = get_option('reborn_chatbot_api_url', 'https://yourdomain.com');
        echo '<input type="url" name="reborn_chatbot_api_url" value="' . esc_attr($api_url) . '" class="regular-text" required />';
        echo '<p class="description">Enter the full URL where your chatbot is hosted (e.g., https://yourdomain.com)</p>';
    }
    
    public function position_field_callback() {
        $position = get_option('reborn_chatbot_position', 'bottom-right');
        $positions = array(
            'bottom-right' => 'Bottom Right',
            'bottom-left' => 'Bottom Left',
            'top-right' => 'Top Right',
            'top-left' => 'Top Left'
        );
        
        echo '<select name="reborn_chatbot_position">';
        foreach ($positions as $value => $label) {
            echo '<option value="' . esc_attr($value) . '" ' . selected($position, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
    }
    
    public function pages_field_callback() {
        $pages = get_option('reborn_chatbot_pages', 'all');
        $options = array(
            'all' => 'All Pages',
            'homepage' => 'Homepage Only',
            'posts' => 'Posts Only',
            'pages' => 'Pages Only'
        );
        
        echo '<select name="reborn_chatbot_pages">';
        foreach ($options as $value => $label) {
            echo '<option value="' . esc_attr($value) . '" ' . selected($pages, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
    }
    
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>Reborn Chatbot Settings</h1>
            
            <div class="notice notice-info">
                <p><strong>🚀 Quick Setup:</strong> Enter your chatbot API URL below and the widget will automatically appear on your website!</p>
            </div>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('reborn_chatbot_settings');
                do_settings_sections('reborn_chatbot_settings');
                submit_button();
                ?>
            </form>
            
            <div class="card" style="margin-top: 20px;">
                <h2>📋 Manual Integration</h2>
                <p>Alternatively, you can manually add this code to your theme:</p>
                <code style="background: #f1f1f1; padding: 10px; display: block; margin: 10px 0;">
                    &lt;script src="<?php echo esc_url(get_option('reborn_chatbot_api_url', 'https://yourdomain.com')); ?>/bot.js"&gt;&lt;/script&gt;
                </code>
            </div>
            
            <div class="card" style="margin-top: 20px;">
                <h2>🎯 Features</h2>
                <ul>
                    <li>✅ AI-powered chat responses</li>
                    <li>✅ Lead capture with mobile verification</li>
                    <li>✅ Cloudflare Turnstile security</li>
                    <li>✅ Mobile responsive design</li>
                    <li>✅ Appointment booking integration</li>
                    <li>✅ Analytics and conversation tracking</li>
                </ul>
            </div>
            
            <div class="card" style="margin-top: 20px;">
                <h2>🔧 Troubleshooting</h2>
                <p><strong>Widget not appearing?</strong></p>
                <ul>
                    <li>Check that the API URL is correct and accessible</li>
                    <li>Ensure your website can load external scripts</li>
                    <li>Check browser console for any JavaScript errors</li>
                    <li>Try disabling other plugins temporarily</li>
                </ul>
            </div>
        </div>
        
        <style>
        .card {
            background: white;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            padding: 20px;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
        }
        .card h2 {
            margin-top: 0;
        }
        </style>
        <?php
    }
}

// Initialize the plugin
new RebornChatbotPlugin();
