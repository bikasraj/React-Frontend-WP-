<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RFWP_Frontend {
    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        if ( is_admin() ) return;
        if ( RFWP_Settings::get( 'enabled', '1' ) !== '1' ) return;

        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_head',            array( $this, 'inject_config' ), 1 );
        add_action( 'wp_body_open',       array( $this, 'inject_preloader' ) );
        // Fallback for themes without wp_body_open
        add_action( 'wp_footer',          array( $this, 'inject_preloader_fallback' ) );
    }

    public function enqueue_assets() {
        // Main SPA engine
        wp_enqueue_script(
            'rfwp-spa-engine',
            RFWP_PLUGIN_URL . 'assets/js/spa-engine.js',
            array(),
            RFWP_VERSION,
            true
        );

        // Styles for preloader & progress bar
        wp_enqueue_style(
            'rfwp-styles',
            RFWP_PLUGIN_URL . 'assets/css/rfwp-styles.css',
            array(),
            RFWP_VERSION
        );

        // Pass config to JS
        $settings = RFWP_Settings::all();
        wp_localize_script( 'rfwp-spa-engine', 'RFWP_CONFIG', array(
            'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
            'siteUrl'        => trailingslashit( get_site_url() ),
            'homeUrl'        => trailingslashit( home_url() ),
            'nonce'          => wp_create_nonce( 'rfwp_nonce' ),
            'settings'       => $settings,
            'excludedUrls'   => RFWP_Settings::get_excluded_urls(),
            'isLoggedIn'     => is_user_logged_in() ? '1' : '0',
            'adminBarHeight' => is_admin_bar_showing() ? '32' : '0',
            'version'        => RFWP_VERSION,
        ) );
    }

    public function inject_config() {
        $settings = RFWP_Settings::all();
        echo '<style id="rfwp-dynamic-css">';
        echo ':root{';
        echo '--rfwp-preloader-color:' . esc_attr( $settings['preloader_color'] ) . ';';
        echo '--rfwp-preloader-bg:' . esc_attr( $settings['preloader_bg'] ) . ';';
        echo '--rfwp-progress-color:' . esc_attr( $settings['progress_color'] ) . ';';
        echo '--rfwp-speed:' . esc_attr( $settings['transition_speed'] ) . 'ms;';
        echo '}';
        echo '</style>' . "\n";
    }

    private $preloader_injected = false;

    public function inject_preloader() {
        if ( $this->preloader_injected ) return;
        $this->preloader_injected = true;
        $preloader = RFWP_Settings::get( 'preloader', 'spinner' );
        $this->render_preloader( $preloader );
        $this->render_progress_bar();
    }

    public function inject_preloader_fallback() {
        if ( $this->preloader_injected ) return;
        $this->preloader_injected = true;
        $preloader = RFWP_Settings::get( 'preloader', 'spinner' );
        $this->render_preloader( $preloader );
        $this->render_progress_bar();
    }

    private function render_progress_bar() {
        if ( RFWP_Settings::get( 'progress_bar', '1' ) !== '1' ) return;
        echo '<div id="rfwp-progress-bar"><div id="rfwp-progress-inner"></div></div>' . "\n";
    }

    private function render_preloader( $type ) {
        echo '<div id="rfwp-preloader" class="rfwp-preloader rfwp-preloader--' . esc_attr( $type ) . '" aria-hidden="true">' . "\n";
        echo '<div class="rfwp-preloader__inner">' . "\n";

        switch ( $type ) {
            case 'spinner':
                echo '<div class="rfwp-spinner"></div>';
                break;

            case 'dots':
                echo '<div class="rfwp-dots"><span></span><span></span><span></span></div>';
                break;

            case 'bar':
                echo '<div class="rfwp-bar-loader"><div class="rfwp-bar-loader__fill"></div></div>';
                break;

            case 'pulse':
                echo '<div class="rfwp-pulse"></div>';
                break;

            case 'ring':
                echo '<div class="rfwp-ring"><div></div><div></div><div></div><div></div></div>';
                break;

            case 'ripple':
                echo '<div class="rfwp-ripple"><div></div><div></div></div>';
                break;

            case 'logo':
                $logo = get_custom_logo();
                if ( $logo ) {
                    echo '<div class="rfwp-logo-loader">' . $logo . '<div class="rfwp-logo-loader__bar"><div></div></div></div>';
                } else {
                    echo '<div class="rfwp-spinner"></div>';
                }
                break;

            case 'none':
            default:
                // no preloader HTML, just transparent overlay
                break;
        }

        echo '</div></div>' . "\n";
    }
}
