<?php
/**
 * HealthSpark Review Reminder
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HealthSpark_Review {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'admin_notices', array( $this, 'maybe_show_review_notice' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_review_script' ) );
        add_action( 'wp_ajax_healthspark_dismiss_review', array( $this, 'dismiss_review' ) );
        add_action( 'wp_ajax_healthspark_remind_later', array( $this, 'remind_later' ) );
    }

    /**
     * Show review notice after 7 days and at least 1 scan
     */

    /**
     * Conditionally enqueue review notice JS — only on screens where the notice can render
     * and only when the same gating conditions used by maybe_show_review_notice() pass.
     */
    public function maybe_enqueue_review_script() {
        $screen = get_current_screen();
        if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'toplevel_page_healthspark' ), true ) ) {
            return;
        }
        if ( get_option( 'healthspark_review_dismissed' ) ) {
            return;
        }
        $remind_at = get_option( 'healthspark_review_remind_at' );
        if ( $remind_at && current_time( 'timestamp' ) < (int) $remind_at ) {
            return;
        }
        $installed_at = get_option( 'healthspark_installed_at' );
        if ( ! $installed_at || ( current_time( 'timestamp' ) - (int) $installed_at ) < ( 7 * DAY_IN_SECONDS ) ) {
            return;
        }
        $settings = get_option( 'healthspark_settings', array() );
        if ( empty( $settings['scan_results'] ) ) {
            return;
        }
        wp_enqueue_script( 'healthspark-review', HEALTHSPARK_PLUGIN_URL . 'admin/js/healthspark-review.js', array( 'jquery' ), HEALTHSPARK_VERSION, true );
    }

    public function maybe_show_review_notice() {
        // Only show on HealthSpark pages or dashboard
        $screen = get_current_screen();
        if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'toplevel_page_healthspark' ), true ) ) {
            return;
        }

        // Check if dismissed
        if ( get_option( 'healthspark_review_dismissed' ) ) {
            return;
        }

        // Check remind later
        $remind_at = get_option( 'healthspark_review_remind_at' );
        if ( $remind_at && current_time( 'timestamp' ) < (int) $remind_at ) {
            return;
        }

        // Check if installed at least 7 days ago
        $installed_at = get_option( 'healthspark_installed_at' );
        if ( ! $installed_at || ( current_time( 'timestamp' ) - (int) $installed_at ) < ( 7 * DAY_IN_SECONDS ) ) {
            return;
        }

        // Check if at least one scan was performed
        $settings = get_option( 'healthspark_settings', array() );
        if ( empty( $settings['scan_results'] ) ) {
            return;
        }

        $this->render_review_notice();
    }

    /**
     * Render review notice
     */
    private function render_review_notice() {
        $score = 0;
        $settings = get_option( 'healthspark_settings', array() );
        if ( ! empty( $settings['scan_results'] ) ) {
            $score = HealthSpark_Helpers::calculate_overall_score( $settings['scan_results'] );
        }

        ?>
        <div class="notice notice-info is-dismissible healthspark-review-notice" style="border-left-color: #6366f1; padding: 16px 20px;">
            <div style="display: flex; align-items: flex-start; gap: 16px;">
                <div style="font-size: 36px; line-height: 1;">⚡</div>
                <div style="flex: 1;">
                    <p style="font-size: 14px; font-weight: 600; margin: 0 0 6px;">
                        <?php
                        if ( $score >= 80 ) {
                            esc_html_e( 'Your site scored great! HealthSpark helped you get there.', 'healthspark' );
                        } elseif ( $score >= 50 ) {
                            esc_html_e( 'HealthSpark found important issues to fix. Is it helping you?', 'healthspark' );
                        } else {
                            esc_html_e( 'HealthSpark is working to protect your site!', 'healthspark' );
                        }
                        ?>
                    </p>
                    <p style="margin: 0 0 12px; color: #64748b; font-size: 13px;">
                        <?php esc_html_e( 'If HealthSpark is useful for you, a quick review on WordPress.org would mean the world to us. It helps other site owners discover the plugin too!', 'healthspark' ); ?>
                    </p>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <a href="https://wordpress.org/support/plugin/healthspark/reviews/#new-post" target="_blank" class="button button-primary" style="background: #6366f1; border-color: #6366f1;">
                            ⭐ <?php esc_html_e( 'Leave a Review', 'healthspark' ); ?>
                        </a>
                        <button class="button healthspark-remind-later" data-nonce="<?php echo esc_attr( wp_create_nonce( 'healthspark_review_nonce' ) ); ?>">
                            <?php esc_html_e( 'Maybe Later', 'healthspark' ); ?>
                        </button>
                        <button class="button healthspark-dismiss-review" data-nonce="<?php echo esc_attr( wp_create_nonce( 'healthspark_review_nonce' ) ); ?>" style="color: #94a3b8;">
                            <?php esc_html_e( 'Don\'t Show Again', 'healthspark' ); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php // JS handled by wp_enqueue_script in class-healthspark-admin.php ?>
        <?php
    }

    /**
     * Dismiss review permanently
     */
    public function dismiss_review() {
        check_ajax_referer( 'healthspark_review_nonce', 'nonce' );
        update_option( 'healthspark_review_dismissed', true );
        wp_send_json_success();
    }

    /**
     * Remind later (14 days)
     */
    public function remind_later() {
        check_ajax_referer( 'healthspark_review_nonce', 'nonce' );
        update_option( 'healthspark_review_remind_at', current_time( 'timestamp' ) + ( 14 * DAY_IN_SECONDS ) );
        wp_send_json_success();
    }
}
