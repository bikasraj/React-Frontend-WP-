<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RFWP_Admin {
    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu',          array( $this, 'add_menu' ) );
        add_action( 'admin_init',          array( $this, 'handle_save' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_ajax_rfwp_clear_cache', array( $this, 'clear_cache' ) );
    }

    public function add_menu() {
        add_menu_page(
            __( 'React Frontend WP', 'react-frontend-wp' ),
            __( 'React Frontend', 'react-frontend-wp' ),
            'manage_options',
            'react-frontend-wp',
            array( $this, 'render_page' ),
            'dashicons-controls-play',
            80
        );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( $hook !== 'toplevel_page_react-frontend-wp' ) return;
        wp_enqueue_style(
            'rfwp-admin',
            RFWP_PLUGIN_URL . 'admin/admin.css',
            array(),
            RFWP_VERSION
        );
        wp_enqueue_script(
            'rfwp-admin-js',
            RFWP_PLUGIN_URL . 'admin/admin.js',
            array( 'jquery' ),
            RFWP_VERSION,
            true
        );
        wp_localize_script( 'rfwp-admin-js', 'RFWP_ADMIN', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'rfwp_admin_nonce' ),
        ) );
    }

    public function handle_save() {
        if ( ! isset( $_POST['rfwp_save'] ) ) return;
        if ( ! current_user_can( 'manage_options' ) ) return;
        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rfwp_nonce'] ?? '' ) ), 'rfwp_settings' ) ) return;

        $fields = array(
            'enabled', 'preloader', 'preloader_color', 'preloader_bg',
            'transition_speed', 'exclude_urls', 'cache_pages',
            'scroll_top', 'progress_bar', 'progress_color',
        );

        foreach ( $fields as $field ) {
            $value = isset( $_POST[ 'rfwp_' . $field ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ 'rfwp_' . $field ] ) ) : '';
            // Checkboxes
            if ( in_array( $field, array( 'enabled', 'cache_pages', 'scroll_top', 'progress_bar' ), true ) ) {
                $value = isset( $_POST[ 'rfwp_' . $field ] ) ? '1' : '0';
            }
            RFWP_Settings::set( $field, $value );
        }

        // Clear cache after saving
        $this->do_clear_cache();

        wp_safe_redirect( admin_url( 'admin.php?page=react-frontend-wp&saved=1' ) );
        exit;
    }

    public function clear_cache() {
        check_ajax_referer( 'rfwp_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied' );
        }
        $count = $this->do_clear_cache();
        wp_send_json_success( array( 'cleared' => $count ) );
    }

    private function do_clear_cache() {
        global $wpdb;
        $count = $wpdb->query(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_rfwp_page_%' OR option_name LIKE '_transient_timeout_rfwp_page_%'"
        );
        return $count;
    }

    public function render_page() {
        $settings = RFWP_Settings::all();
        $saved    = isset( $_GET['saved'] );
        include RFWP_PLUGIN_DIR . 'admin/settings-page.php';
    }
}
