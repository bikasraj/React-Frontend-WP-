<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RFWP_Settings {
    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    public static function get( $key, $default = '' ) {
        return get_option( 'rfwp_' . $key, $default );
    }

    public static function set( $key, $value ) {
        return update_option( 'rfwp_' . $key, $value );
    }

    public static function all() {
        return array(
            'enabled'          => self::get( 'enabled', '1' ),
            'preloader'        => self::get( 'preloader', 'spinner' ),
            'preloader_color'  => self::get( 'preloader_color', '#6c63ff' ),
            'preloader_bg'     => self::get( 'preloader_bg', '#ffffff' ),
            'transition_speed' => self::get( 'transition_speed', '300' ),
            'exclude_urls'     => self::get( 'exclude_urls', '' ),
            'cache_pages'      => self::get( 'cache_pages', '1' ),
            'scroll_top'       => self::get( 'scroll_top', '1' ),
            'progress_bar'     => self::get( 'progress_bar', '1' ),
            'progress_color'   => self::get( 'progress_color', '#6c63ff' ),
        );
    }

    /** Parse excluded URLs into an array */
    public static function get_excluded_urls() {
        $raw = self::get( 'exclude_urls', '' );
        if ( empty( $raw ) ) return array();
        $lines = explode( "\n", $raw );
        $urls  = array();
        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( $line ) $urls[] = $line;
        }
        return $urls;
    }
}
