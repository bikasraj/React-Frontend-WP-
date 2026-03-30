<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="rfwp-admin-wrap">
    <div class="rfwp-admin-header">
        <div class="rfwp-admin-header__logo">
            <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="18" cy="18" r="18" fill="#6c63ff"/>
                <circle cx="18" cy="18" r="6" fill="none" stroke="#fff" stroke-width="2.5"/>
                <ellipse cx="18" cy="18" rx="14" ry="6" fill="none" stroke="#fff" stroke-width="2.5" transform="rotate(0 18 18)"/>
                <ellipse cx="18" cy="18" rx="14" ry="6" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="2" transform="rotate(60 18 18)"/>
                <ellipse cx="18" cy="18" rx="14" ry="6" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="2" transform="rotate(120 18 18)"/>
            </svg>
            <div>
                <h1>React Frontend WP</h1>
                <p>SPA-powered navigation for any WordPress theme</p>
            </div>
        </div>
        <?php if ( $saved ) : ?>
        <div class="rfwp-notice rfwp-notice--success">
            <span class="dashicons dashicons-yes-alt"></span>
            <?php esc_html_e( 'Settings saved successfully!', 'react-frontend-wp' ); ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="rfwp-admin-layout">
        <!-- MAIN SETTINGS -->
        <div class="rfwp-admin-main">
            <form method="post" action="">
                <?php wp_nonce_field( 'rfwp_settings', 'rfwp_nonce' ); ?>

                <!-- General -->
                <div class="rfwp-card">
                    <div class="rfwp-card__header">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <h2><?php esc_html_e( 'General Settings', 'react-frontend-wp' ); ?></h2>
                    </div>
                    <div class="rfwp-card__body">

                        <div class="rfwp-field rfwp-field--toggle">
                            <label class="rfwp-toggle">
                                <input type="checkbox" name="rfwp_enabled" id="rfwp_enabled" value="1" <?php checked( $settings['enabled'], '1' ); ?>>
                                <span class="rfwp-toggle__slider"></span>
                            </label>
                            <div class="rfwp-field__label-group">
                                <label for="rfwp_enabled"><?php esc_html_e( 'Enable React Frontend', 'react-frontend-wp' ); ?></label>
                                <p><?php esc_html_e( 'Activates SPA-style navigation across your entire WordPress frontend.', 'react-frontend-wp' ); ?></p>
                            </div>
                        </div>

                        <div class="rfwp-field rfwp-field--toggle">
                            <label class="rfwp-toggle">
                                <input type="checkbox" name="rfwp_cache_pages" id="rfwp_cache_pages" value="1" <?php checked( $settings['cache_pages'], '1' ); ?>>
                                <span class="rfwp-toggle__slider"></span>
                            </label>
                            <div class="rfwp-field__label-group">
                                <label for="rfwp_cache_pages"><?php esc_html_e( 'Cache Fetched Pages', 'react-frontend-wp' ); ?></label>
                                <p><?php esc_html_e( 'Cache page content for 5 minutes to speed up repeat visits.', 'react-frontend-wp' ); ?></p>
                            </div>
                        </div>

                        <div class="rfwp-field rfwp-field--toggle">
                            <label class="rfwp-toggle">
                                <input type="checkbox" name="rfwp_scroll_top" id="rfwp_scroll_top" value="1" <?php checked( $settings['scroll_top'], '1' ); ?>>
                                <span class="rfwp-toggle__slider"></span>
                            </label>
                            <div class="rfwp-field__label-group">
                                <label for="rfwp_scroll_top"><?php esc_html_e( 'Scroll to Top on Navigation', 'react-frontend-wp' ); ?></label>
                                <p><?php esc_html_e( 'Smoothly scroll to page top when navigating to a new page.', 'react-frontend-wp' ); ?></p>
                            </div>
                        </div>

                        <div class="rfwp-field">
                            <label for="rfwp_transition_speed"><?php esc_html_e( 'Page Transition Speed (ms)', 'react-frontend-wp' ); ?></label>
                            <input type="number" name="rfwp_transition_speed" id="rfwp_transition_speed" 
                                   value="<?php echo esc_attr( $settings['transition_speed'] ); ?>" min="0" max="2000" step="50" class="rfwp-input rfwp-input--sm">
                            <p class="rfwp-desc"><?php esc_html_e( 'Duration of fade/transition animation. Set 0 to disable.', 'react-frontend-wp' ); ?></p>
                        </div>

                        <div class="rfwp-field">
                            <label for="rfwp_exclude_urls"><?php esc_html_e( 'Exclude URLs (one per line)', 'react-frontend-wp' ); ?></label>
                            <textarea name="rfwp_exclude_urls" id="rfwp_exclude_urls" rows="5" class="rfwp-textarea" 
                                      placeholder="/wp-login.php&#10;/checkout/&#10;/my-account/"><?php echo esc_textarea( $settings['exclude_urls'] ); ?></textarea>
                            <p class="rfwp-desc"><?php esc_html_e( 'These URLs will use normal browser navigation instead of SPA. Supports partial paths.', 'react-frontend-wp' ); ?></p>
                        </div>

                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="rfwp-card">
                    <div class="rfwp-card__header">
                        <span class="dashicons dashicons-minus"></span>
                        <h2><?php esc_html_e( 'Top Progress Bar', 'react-frontend-wp' ); ?></h2>
                    </div>
                    <div class="rfwp-card__body">
                        <div class="rfwp-field rfwp-field--toggle">
                            <label class="rfwp-toggle">
                                <input type="checkbox" name="rfwp_progress_bar" id="rfwp_progress_bar" value="1" <?php checked( $settings['progress_bar'], '1' ); ?>>
                                <span class="rfwp-toggle__slider"></span>
                            </label>
                            <div class="rfwp-field__label-group">
                                <label for="rfwp_progress_bar"><?php esc_html_e( 'Show Progress Bar', 'react-frontend-wp' ); ?></label>
                                <p><?php esc_html_e( 'NProgress-style loading bar at the top of the page.', 'react-frontend-wp' ); ?></p>
                            </div>
                        </div>
                        <div class="rfwp-field">
                            <label for="rfwp_progress_color"><?php esc_html_e( 'Progress Bar Color', 'react-frontend-wp' ); ?></label>
                            <div class="rfwp-color-row">
                                <input type="color" name="rfwp_progress_color" id="rfwp_progress_color" 
                                       value="<?php echo esc_attr( $settings['progress_color'] ); ?>" class="rfwp-color-picker">
                                <input type="text" class="rfwp-color-text rfwp-input rfwp-input--sm" 
                                       value="<?php echo esc_attr( $settings['progress_color'] ); ?>" data-sync="rfwp_progress_color">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preloader -->
                <div class="rfwp-card">
                    <div class="rfwp-card__header">
                        <span class="dashicons dashicons-update-alt"></span>
                        <h2><?php esc_html_e( 'Preloader', 'react-frontend-wp' ); ?></h2>
                    </div>
                    <div class="rfwp-card__body">

                        <div class="rfwp-field">
                            <label><?php esc_html_e( 'Preloader Style', 'react-frontend-wp' ); ?></label>
                            <div class="rfwp-preloader-grid">
                                <?php
                                $preloaders = array(
                                    'none'    => array( 'label' => 'None',    'icon' => '✕' ),
                                    'spinner' => array( 'label' => 'Spinner', 'icon' => '⟳' ),
                                    'dots'    => array( 'label' => 'Dots',    'icon' => '···' ),
                                    'bar'     => array( 'label' => 'Bar',     'icon' => '▬' ),
                                    'pulse'   => array( 'label' => 'Pulse',   'icon' => '◉' ),
                                    'ring'    => array( 'label' => 'Ring',    'icon' => '◎' ),
                                    'ripple'  => array( 'label' => 'Ripple',  'icon' => '⊙' ),
                                    'logo'    => array( 'label' => 'Logo',    'icon' => '🖼' ),
                                );
                                foreach ( $preloaders as $key => $data ) :
                                    $active = $settings['preloader'] === $key ? 'rfwp-preloader-option--active' : '';
                                ?>
                                <label class="rfwp-preloader-option <?php echo esc_attr( $active ); ?>">
                                    <input type="radio" name="rfwp_preloader" value="<?php echo esc_attr( $key ); ?>" 
                                           <?php checked( $settings['preloader'], $key ); ?>>
                                    <span class="rfwp-preloader-option__icon"><?php echo esc_html( $data['icon'] ); ?></span>
                                    <span class="rfwp-preloader-option__label"><?php echo esc_html( $data['label'] ); ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="rfwp-field">
                            <label><?php esc_html_e( 'Preloader Colors', 'react-frontend-wp' ); ?></label>
                            <div class="rfwp-two-cols">
                                <div>
                                    <label for="rfwp_preloader_color" class="rfwp-sublabel"><?php esc_html_e( 'Accent Color', 'react-frontend-wp' ); ?></label>
                                    <div class="rfwp-color-row">
                                        <input type="color" name="rfwp_preloader_color" id="rfwp_preloader_color" 
                                               value="<?php echo esc_attr( $settings['preloader_color'] ); ?>" class="rfwp-color-picker">
                                        <input type="text" class="rfwp-color-text rfwp-input rfwp-input--sm" 
                                               value="<?php echo esc_attr( $settings['preloader_color'] ); ?>" data-sync="rfwp_preloader_color">
                                    </div>
                                </div>
                                <div>
                                    <label for="rfwp_preloader_bg" class="rfwp-sublabel"><?php esc_html_e( 'Background Color', 'react-frontend-wp' ); ?></label>
                                    <div class="rfwp-color-row">
                                        <input type="color" name="rfwp_preloader_bg" id="rfwp_preloader_bg" 
                                               value="<?php echo esc_attr( $settings['preloader_bg'] ); ?>" class="rfwp-color-picker">
                                        <input type="text" class="rfwp-color-text rfwp-input rfwp-input--sm" 
                                               value="<?php echo esc_attr( $settings['preloader_bg'] ); ?>" data-sync="rfwp_preloader_bg">
                                    </div>
                                </div>
                            </div>
                            <!-- Live preview -->
                            <div class="rfwp-preloader-preview" id="rfwp-preview-box">
                                <div class="rfwp-preview-inner">
                                    <div class="rfwp-preview-label"><?php esc_html_e( 'Live Preview', 'react-frontend-wp' ); ?></div>
                                    <div class="rfwp-preview-animation" id="rfwp-preview-anim"></div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="rfwp-actions">
                    <input type="submit" name="rfwp_save" class="rfwp-btn rfwp-btn--primary" 
                           value="<?php esc_attr_e( 'Save Settings', 'react-frontend-wp' ); ?>">
                    <button type="button" id="rfwp-clear-cache" class="rfwp-btn rfwp-btn--secondary">
                        <span class="dashicons dashicons-trash"></span>
                        <?php esc_html_e( 'Clear Page Cache', 'react-frontend-wp' ); ?>
                    </button>
                </div>

            </form>
        </div>

        <!-- SIDEBAR -->
        <div class="rfwp-admin-sidebar">
            <div class="rfwp-card">
                <div class="rfwp-card__header">
                    <span class="dashicons dashicons-info-outline"></span>
                    <h2><?php esc_html_e( 'How It Works', 'react-frontend-wp' ); ?></h2>
                </div>
                <div class="rfwp-card__body rfwp-how-it-works">
                    <ol>
                        <li><?php esc_html_e( 'When a visitor clicks any internal link, the plugin intercepts it.', 'react-frontend-wp' ); ?></li>
                        <li><?php esc_html_e( 'A preloader overlay appears immediately for instant visual feedback.', 'react-frontend-wp' ); ?></li>
                        <li><?php esc_html_e( 'The new page HTML is fetched in the background via AJAX.', 'react-frontend-wp' ); ?></li>
                        <li><?php esc_html_e( 'Content, title, and meta are swapped — no full page reload.', 'react-frontend-wp' ); ?></li>
                        <li><?php esc_html_e( 'Browser history is updated so Back/Forward still work.', 'react-frontend-wp' ); ?></li>
                    </ol>
                    <p><strong><?php esc_html_e( 'Works with:', 'react-frontend-wp' ); ?></strong><br>
                    <?php esc_html_e( 'Any theme, Elementor, WPBakery, Divi, Beaver Builder, Gutenberg, and more.', 'react-frontend-wp' ); ?></p>
                </div>
            </div>

            <div class="rfwp-card rfwp-card--stats">
                <div class="rfwp-card__header">
                    <span class="dashicons dashicons-chart-area"></span>
                    <h2><?php esc_html_e( 'Cache Stats', 'react-frontend-wp' ); ?></h2>
                </div>
                <div class="rfwp-card__body">
                    <?php
                    global $wpdb;
                    $count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '_transient_rfwp_page_%'" );
                    ?>
                    <div class="rfwp-stat">
                        <span class="rfwp-stat__number"><?php echo esc_html( intval( $count ) ); ?></span>
                        <span class="rfwp-stat__label"><?php esc_html_e( 'Cached Pages', 'react-frontend-wp' ); ?></span>
                    </div>
                </div>
            </div>

            <div class="rfwp-card rfwp-card--tips">
                <div class="rfwp-card__header">
                    <span class="dashicons dashicons-lightbulb"></span>
                    <h2><?php esc_html_e( 'Tips', 'react-frontend-wp' ); ?></h2>
                </div>
                <div class="rfwp-card__body">
                    <ul class="rfwp-tips-list">
                        <li><?php esc_html_e( 'Add /checkout/ and /cart/ to excluded URLs if using WooCommerce.', 'react-frontend-wp' ); ?></li>
                        <li><?php esc_html_e( 'Use "Logo" preloader to show your site logo while pages load.', 'react-frontend-wp' ); ?></li>
                        <li><?php esc_html_e( 'Set transition speed to 0 for instant swaps with no animation.', 'react-frontend-wp' ); ?></li>
                        <li><?php esc_html_e( 'Clear cache after updating pages or publishing new posts.', 'react-frontend-wp' ); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
