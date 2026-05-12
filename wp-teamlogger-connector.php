<?php
/**
 * Plugin Name: WP TeamLogger Connector
 * Plugin URI:  https://github.com/vaibhavkumar-WPDEV/wp-teamlogger-connector
 * Description: Connect your WordPress site to TeamLogger. Manage projects, tasks, and view time reports directly from your WordPress dashboard.
 * Version:     1.0.0
 * Author:      Vaibhav Kumar
 * Author URI:  https://www.upwork.com/freelancers/vaibhavkumar
 * License:     GPL v2 or later
 * Text Domain: wp-teamlogger-connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WPTLC_VERSION',    '1.0.0' );
define( 'WPTLC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPTLC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPTLC_PLUGIN_FILE', __FILE__ );

require_once WPTLC_PLUGIN_DIR . 'includes/class-teamlogger-api.php';
require_once WPTLC_PLUGIN_DIR . 'includes/class-admin-menu.php';
require_once WPTLC_PLUGIN_DIR . 'includes/class-ajax-handler.php';

// Boot the plugin
add_action( 'plugins_loaded', function () {
    new WPTLC_Admin_Menu();
    new WPTLC_Ajax_Handler();
} );

// Activation hook
register_activation_hook( __FILE__, function () {
    if ( ! get_option( 'wptlc_settings' ) ) {
        update_option( 'wptlc_settings', array(
            'api_key'    => '',
            'company_id' => '',
            'base_url'   => 'https://api2.teamlogger.com/api',
        ) );
    }
} );

// Deactivation hook
register_deactivation_hook( __FILE__, function () {
    wp_clear_scheduled_hook( 'wptlc_sync_cron' );
} );
