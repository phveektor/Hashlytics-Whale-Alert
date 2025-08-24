<?php
/*
Plugin Name: Hashlytics Whale Alert
Plugin URI: https://hashlytics.io/
Description: Displays recent large crypto transactions in a horizontal scrolling ticker widget for WordPress.
Version: 1.0.0
Author: phveektor
Author URI: https://x.com/phveektordrayne, https://github.com/phveektor
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: hashlytics-whale-alert
Domain Path: /languages
Tags: crypto, blockchain, whale, ticker, widget, finance
Requires at least: 5.0
Tested up to: 6.5
Requires PHP: 7.2
*/

/**
 * Hashlytics Whale Alert
 *
 * @package           Hashlytics Whale Alert
 * @author            phveektor
 * @copyright         2025 phveektor
 * @license           GPL-2.0-or-later
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/gpl-2.0.html>.
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'HASHLYTICS_WHALE_PLUGIN_VERSION', '1.0.0' );
define( 'HASHLYTICS_WHALE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'HASHLYTICS_WHALE_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// ...plugin code will go here...
// Autoload includes
/**
 * Autoload required include files for plugin classes.
 */
function hashlytics_whale_alert_autoload_includes() {
    $includes = [
        'includes/class-whale-data.php',
        'includes/class-whale-widget.php',
    ];
    foreach ( $includes as $file ) {
        $path = HASHLYTICS_WHALE_PLUGIN_PATH . $file;
        if ( file_exists( $path ) ) {
            require_once $path;
        }
    }
}

hashlytics_whale_alert_autoload_includes();

// Admin menu and settings page
/**
 * Register admin menu for plugin settings.
 */
add_action('admin_menu', function() {
    add_menu_page(
        __('Hashlytics Whale Alert', 'hashlytics-whale-alert'),
        __('Whale Alert', 'hashlytics-whale-alert'),
        'manage_options',
        'hashlytics-whale-alert-settings',
        'hashlytics_whale_alert_settings_page',
        'dashicons-chart-bar',
        81
    );
});

/**
 * Register plugin settings and fields.
 */
add_action('admin_init', function() {
    register_setting('hashlytics_whale_alert_settings', 'hashlytics_whale_api_key', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => ''
    ]);
    register_setting('hashlytics_whale_alert_settings', 'hashlytics_whale_tx_limit', [
        'type' => 'integer',
        'sanitize_callback' => 'absint',
        'default' => 10
    ]);
    register_setting('hashlytics_whale_alert_settings', 'hashlytics_whale_min_value', [
        'type' => 'integer',
        'sanitize_callback' => 'absint',
        'default' => 500000
    ]);
    register_setting('hashlytics_whale_alert_settings', 'hashlytics_whale_refresh_interval', [
        'type' => 'integer',
        'sanitize_callback' => 'absint',
        'default' => 3600
    ]);
    add_settings_section(
        'hashlytics_whale_alert_api_section',
        __('API Configuration', 'hashlytics-whale-alert'),
        function() {
            echo '<p>' . esc_html__('Enter your Whale Alert API key below.', 'hashlytics-whale-alert') . '</p>';
        },
        'hashlytics-whale-alert-settings'
    );
    add_settings_field(
        'hashlytics_whale_api_key',
        __('Whale Alert API Key', 'hashlytics-whale-alert'),
        function() {
            $value = esc_attr(get_option('hashlytics_whale_api_key', ''));
            echo '<input type="text" name="hashlytics_whale_api_key" value="' . $value . '" class="regular-text" placeholder="Paste your Whale Alert API key here" />';
            echo '<p class="description">' . esc_html__('Your personal API key from Whale Alert. Required to fetch transaction data. Keep this key private.', 'hashlytics-whale-alert') . '</p>';
        },
        'hashlytics-whale-alert-settings',
        'hashlytics_whale_alert_api_section'
    );
    add_settings_section(
        'hashlytics_whale_alert_display_section',
        __('Ticker Display Options', 'hashlytics-whale-alert'),
        function() {
            echo '<p>' . esc_html__('Configure how the whale transaction ticker appears on your site.', 'hashlytics-whale-alert') . '</p>';
        },
        'hashlytics-whale-alert-settings'
    );
    add_settings_field(
        'hashlytics_whale_tx_limit',
        __('Transaction Limit', 'hashlytics-whale-alert'),
        function() {
            $value = esc_attr(get_option('hashlytics_whale_tx_limit', 10));
            echo '<input type="number" name="hashlytics_whale_tx_limit" value="' . $value . '" min="5" max="30" step="1" class="small-text" />';
            echo '<p class="description">' . esc_html__('Maximum number of transactions to display in the ticker (5-30).', 'hashlytics-whale-alert') . '</p>';
        },
        'hashlytics-whale-alert-settings',
        'hashlytics_whale_alert_display_section'
    );
    add_settings_field(
        'hashlytics_whale_min_value',
        __('Minimum Transaction Value (USD)', 'hashlytics-whale-alert'),
        function() {
            $value = esc_attr(get_option('hashlytics_whale_min_value', 500000));
            echo '<input type="number" name="hashlytics_whale_min_value" value="' . $value . '" min="100000" step="10000" class="small-text" />';
            echo '<p class="description">' . esc_html__('Only show transactions above this USD value. Default: $500,000.', 'hashlytics-whale-alert') . '</p>';
        },
        'hashlytics-whale-alert-settings',
        'hashlytics_whale_alert_display_section'
    );
    add_settings_field(
        'hashlytics_whale_refresh_interval',
        __('Ticker Refresh Interval (seconds)', 'hashlytics-whale-alert'),
        function() {
            $value = esc_attr(get_option('hashlytics_whale_refresh_interval', 3600));
            echo '<input type="number" name="hashlytics_whale_refresh_interval" value="' . $value . '" min="300" step="60" class="small-text" />';
            echo '<p class="description">' . esc_html__('How often the ticker auto-refreshes (in seconds). Default: 3600 (1 hour).', 'hashlytics-whale-alert') . '</p>';
        },
        'hashlytics-whale-alert-settings',
        'hashlytics_whale_alert_display_section'
    );
});

/**
 * Render the plugin settings page in the admin dashboard.
 */
function hashlytics_whale_alert_settings_page() {
    echo '<div class="wrap">';
    echo '<h1>' . esc_html(__('Hashlytics Whale Alert Settings', 'hashlytics-whale-alert')) . '</h1>';
    echo '<div style="margin-bottom:20px;padding:16px;background:#f8f8f8;border-radius:8px;max-width:700px;">';
    echo '<h2>' . esc_html(__('How to Get Your Whale Alert API Key', 'hashlytics-whale-alert')) . '</h2>';
    echo '<ol style="margin-left:20px;">';
    echo '<li>Go to <a href="https://whale-alert.io/" target="_blank">Whale Alert API</a> and sign up for an account.</li>';
    echo '<li>After registration, log in and navigate to the API dashboard.</li>';
    echo '<li>Generate an API key from your Whale Alert account dashboard.</li>';
    echo '<li>Copy your API key and paste it below.</li>';
    echo '</ol>';
    echo '<p><strong>Note:</strong> The plugin will use this API key to fetch recent large crypto transactions. Make sure your API plan allows sufficient requests for your site traffic.</p>';
    echo '<p>For more details, visit the <a href="https://docs.whale-alert.io/" target="_blank">Whale Alert API Documentation</a>.</p>';
    echo '</div>';
    echo '<div style="margin-bottom:20px;padding:16px;background:#eaf6fb;border-radius:8px;max-width:700px;">';
    echo '<h2>' . esc_html(__('Ticker Display Options', 'hashlytics-whale-alert')) . '</h2>';
    echo '<ul style="margin-left:20px;">';
    echo '<li><strong>' . esc_html(__('Transaction Limit:', 'hashlytics-whale-alert')) . '</strong> ' . esc_html(__('Set how many transactions are shown in the ticker (5-30).', 'hashlytics-whale-alert')) . '</li>';
    echo '<li><strong>' . esc_html(__('Minimum Transaction Value:', 'hashlytics-whale-alert')) . '</strong> ' . esc_html(__('Only show transactions above this USD value.', 'hashlytics-whale-alert')) . '</li>';
    echo '<li><strong>' . esc_html(__('Ticker Refresh Interval:', 'hashlytics-whale-alert')) . '</strong> ' . esc_html(__('How often the ticker auto-refreshes (in seconds).', 'hashlytics-whale-alert')) . '</li>';
    echo '</ul>';
    echo '<p>' . esc_html(__('These options allow you to fine-tune the widget display for your audience.', 'hashlytics-whale-alert')) . '</p>';
    echo '</div>';
    echo '<form method="post" action="options.php">';
    settings_fields('hashlytics_whale_alert_settings');
    do_settings_sections('hashlytics-whale-alert-settings');
    submit_button();
    echo '</form>';
    echo '</div>';
}
// Add custom sixhourly cron schedule
/**
 * Add custom sixhourly cron schedule.
 * @param array $schedules
 * @return array
 */
add_filter('cron_schedules', function($schedules) {
    $schedules['sixhourly'] = array(
        'interval' => 6 * HOUR_IN_SECONDS,
        'display'  => __('Every 6 Hours', 'hashlytics-whale-alert')
    );
    return $schedules;
});

// Hook for fetching whale data
/**
 * Hook for fetching whale data on cron event.
 */
add_action('whale_alert_fetch_data', function() {
    if (class_exists('Whale_Data')) {
        $data = new Whale_Data();
        $data->fetch_and_cache_transactions();
    }
});

// Schedule cron on activation
/**
 * Schedule cron on plugin activation.
 */
register_activation_hook(__FILE__, function() {
    if (!wp_next_scheduled('whale_alert_fetch_data')) {
        wp_schedule_event(time(), 'sixhourly', 'whale_alert_fetch_data');
    }
});

// Clear cron on deactivation
/**
 * Clear cron on plugin deactivation.
 */
register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('whale_alert_fetch_data');
});
/**
 * Main plugin class for Hashlytics Whale Alert.
 */
class HashlyticsWhaleAlert {
    /**
     * Constructor. Sets up hooks and activation/deactivation.
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        register_activation_hook(__FILE__, array('HashlyticsWhaleAlert', 'activate'));
        register_deactivation_hook(__FILE__, array('HashlyticsWhaleAlert', 'deactivate'));
    }

    /**
     * Custom initialization code if needed.
     */
    public function init() {
        // Custom initialization code if needed
    }

    /**
     * Enqueue plugin styles and scripts.
     */
    public function enqueue_assets() {
        wp_enqueue_style(
            'hashlytics-whale-alert-style',
            HASHLYTICS_WHALE_PLUGIN_URL . 'assets/css/whale-widget.css',
            array(),
            HASHLYTICS_WHALE_PLUGIN_VERSION
        );
        wp_enqueue_script(
            'hashlytics-whale-alert-script',
            HASHLYTICS_WHALE_PLUGIN_URL . 'assets/js/whale-ticker.js',
            array('jquery'),
            HASHLYTICS_WHALE_PLUGIN_VERSION,
            true
        );
    }

    /**
     * Activation hook: schedule hourly cron event.
     */
    public static function activate() {
        if (! wp_next_scheduled('hashlytics_whale_alert_cron')) {
            wp_schedule_event(time(), 'hourly', 'hashlytics_whale_alert_cron');
        }
    }

    /**
     * Deactivation hook: unschedule cron event.
     */
    public static function deactivate() {
        $timestamp = wp_next_scheduled('hashlytics_whale_alert_cron');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'hashlytics_whale_alert_cron');
        }
    }
}

// Initialize plugin

$hashlyticsWhaleAlert = new HashlyticsWhaleAlert();
