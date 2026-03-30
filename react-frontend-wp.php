<?php
/**
 * Plugin Name: React Frontend WP
 * Plugin URI:  https://example.com/react-frontend-wp
 * Description: Converts your existing WordPress website frontend into a React-powered SPA with smooth page transitions — zero design or functionality changes. Works with any theme, Elementor, WPBakery, Divi, and all page builders.
 * Version:     1.0.0
 * Author:      ReactWP
 * License:     GPL-2.0+
 * Text Domain: react-frontend-wp
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'RFWP_VERSION',     '1.0.0' );
define( 'RFWP_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'RFWP_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'RFWP_PLUGIN_FILE', __FILE__ );

require_once RFWP_PLUGIN_DIR . 'includes/class-settings.php';
require_once RFWP_PLUGIN_DIR . 'includes/class-frontend.php';
require_once RFWP_PLUGIN_DIR . 'includes/class-ajax.php';
require_once RFWP_PLUGIN_DIR . 'admin/class-admin.php';

function rfwp_init() {
    RFWP_Settings::get_instance();
    RFWP_Frontend::get_instance();
    RFWP_Ajax::get_instance();
    RFWP_Admin::get_instance();
}
add_action( 'plugins_loaded', 'rfwp_init' );

register_activation_hook( __FILE__, 'rfwp_activate' );
function rfwp_activate() {
    $defaults = array(
        'enabled'           => '1',
        'preloader'         => 'spinner',
        'preloader_color'   => '#6c63ff',
        'preloader_bg'      => '#ffffff',
        'transition_speed'  => '300',
        'exclude_urls'      => '',
        'cache_pages'       => '1',
        'scroll_top'        => '1',
        'progress_bar'      => '1',
        'progress_color'    => '#6c63ff',
    );
    foreach ( $defaults as $key => $val ) {
        if ( false === get_option( 'rfwp_' . $key ) ) {
            add_option( 'rfwp_' . $key, $val );
        }
    }
}

register_deactivation_hook( __FILE__, 'rfwp_deactivate' );
function rfwp_deactivate() {
    // nothing to clean on deactivate
}
