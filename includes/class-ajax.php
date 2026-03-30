<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RFWP_Ajax {
    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_rfwp_fetch_page',        array( $this, 'fetch_page' ) );
        add_action( 'wp_ajax_nopriv_rfwp_fetch_page', array( $this, 'fetch_page' ) );
    }

    public function fetch_page() {
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'rfwp_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Invalid nonce' ), 403 );
        }

        $url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
        if ( empty( $url ) ) {
            wp_send_json_error( array( 'message' => 'No URL provided' ), 400 );
        }

        // Only allow same-origin requests
        $site_url = get_site_url();
        if ( strpos( $url, $site_url ) !== 0 ) {
            wp_send_json_error( array( 'message' => 'External URL not allowed' ), 403 );
        }

        // Check cache
        if ( RFWP_Settings::get( 'cache_pages', '1' ) === '1' ) {
            $cache_key = 'rfwp_page_' . md5( $url );
            $cached    = get_transient( $cache_key );
            if ( $cached !== false ) {
                wp_send_json_success( $cached );
            }
        }

        // Fetch the page via internal HTTP request
        $response = wp_remote_get( $url, array(
            'timeout'    => 30,
            'user-agent' => 'ReactFrontendWP/' . RFWP_VERSION . ' (internal)',
            'cookies'    => $_COOKIE,
            'headers'    => array(
                'X-RFWP-Internal' => '1',
                'X-Requested-With' => 'XMLHttpRequest',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => $response->get_error_message() ), 500 );
        }

        $body        = wp_remote_retrieve_body( $response );
        $status_code = wp_remote_retrieve_response_code( $response );

        if ( $status_code >= 400 ) {
            wp_send_json_error( array(
                'message'     => 'Page returned status ' . $status_code,
                'status_code' => $status_code,
                'html'        => $body,
            ), $status_code );
        }

        $result = $this->extract_page_data( $body, $url );

        // Cache for 5 minutes
        if ( RFWP_Settings::get( 'cache_pages', '1' ) === '1' ) {
            set_transient( $cache_key, $result, 5 * MINUTE_IN_SECONDS );
        }

        wp_send_json_success( $result );
    }

    /**
     * Extract relevant parts from full HTML document
     */
    private function extract_page_data( $html, $url ) {
        // Title
        $title = '';
        if ( preg_match( '/<title[^>]*>(.*?)<\/title>/is', $html, $m ) ) {
            $title = html_entity_decode( strip_tags( $m[1] ), ENT_QUOTES, 'UTF-8' );
        }

        // Meta description
        $meta_desc = '';
        if ( preg_match( '/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\'][^>]*>/i', $html, $m ) ) {
            $meta_desc = $m[1];
        }

        // Body classes
        $body_class = '';
        if ( preg_match( '/<body[^>]+class=["\']([^"\']*)["\'][^>]*>/i', $html, $m ) ) {
            $body_class = $m[1];
        }

        // Main content - try common content wrappers in order of specificity
        $content = '';
        $selectors = array(
            // ID-based
            'main#main',
            '#main',
            '#content',
            '#page',
            '#wrapper',
            // Tag-based
            'main',
            // Class-based
            '.site-content',
            '.main-content',
            '.page-content',
            '.content-area',
            '.site',
        );

        // Use full body as fallback — extract <body> inner HTML
        if ( preg_match( '/<body[^>]*>(.*)<\/body>/is', $html, $m ) ) {
            $body_html = $m[1];
        } else {
            $body_html = $html;
        }

        // Try to find the best content region
        // We send the full body and let JS handle it via DOM to preserve all scripts/styles
        $content = $body_html;

        // Extract <head> styles and inline scripts added by page builders
        $head_extras = '';
        if ( preg_match( '/<head[^>]*>(.*?)<\/head>/is', $html, $m ) ) {
            $head = $m[1];
            // Grab inline <style> tags (Elementor, etc. inject critical CSS here)
            preg_match_all( '/<style[^>]*>.*?<\/style>/is', $head, $styles );
            if ( ! empty( $styles[0] ) ) {
                $head_extras .= implode( "\n", $styles[0] );
            }
            // Grab <link rel="stylesheet"> not already on page
            preg_match_all( '/<link[^>]+rel=["\']stylesheet["\'][^>]*>/i', $head, $links );
            if ( ! empty( $links[0] ) ) {
                $head_extras .= implode( "\n", $links[0] );
            }
        }

        // Canonical / og:url for real URL
        $canonical = $url;
        if ( preg_match( '/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\'][^>]*>/i', $html, $m ) ) {
            $canonical = $m[1];
        }

        // OG Image
        $og_image = '';
        if ( preg_match( '/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']*)["\'][^>]*>/i', $html, $m ) ) {
            $og_image = $m[1];
        }

        return array(
            'title'       => $title,
            'meta_desc'   => $meta_desc,
            'body_class'  => $body_class,
            'content'     => $content,
            'head_extras' => $head_extras,
            'canonical'   => $canonical,
            'og_image'    => $og_image,
            'url'         => $url,
        );
    }
}
