<?php
/**
 * HealthSpark Review Reminder (WordPress.org Guideline #11 compliant)
 *
 * Shown strictly on HealthSpark's own dashboard after 7+ days and at least one scan,
 * permanently dismissible with nonce + manage_options verification.
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HealthSpark_Review {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'maybe_show_review_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_review_script' ) );
		add_action( 'wp_ajax_healthspark_dismiss_review', array( $this, 'dismiss_review' ) );
		add_action( 'wp_ajax_healthspark_remind_later', array( $this, 'remind_later' ) );
	}

	/**
	 * Shared gate check for review notice rendering and script enqueue.
	 *
	 * @return bool
	 */
	private function should_display_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'toplevel_page_healthspark' !== $screen->id ) {
			return false;
		}
		if ( get_option( 'healthspark_review_dismissed' ) || get_user_meta( get_current_user_id(), 'healthspark_review_dismissed', true ) ) {
			return false;
		}
		$remind_at = (int) get_option( 'healthspark_review_remind_at', 0 );
		if ( $remind_at > 0 && time() < $remind_at ) {
			return false;
		}
		$installed_at = (int) get_option( 'healthspark_installed_at', 0 );
		if ( ! $installed_at || ( time() - $installed_at ) < ( 7 * DAY_IN_SECONDS ) ) {
			return false;
		}
		$settings = get_option( 'healthspark_settings', array() );
		return ! empty( $settings['scan_results'] );
	}

	/**
	 * Enqueue review dismissal script strictly when the notice renders.
	 */
	public function maybe_enqueue_review_script() {
		if ( ! $this->should_display_notice() ) {
			return;
		}
		wp_enqueue_script( 'healthspark-review', HEALTHSPARK_PLUGIN_URL . 'admin/js/healthspark-review.js', array( 'jquery' ), HEALTHSPARK_VERSION, true );
	}

	/**
	 * Conditionally render review notice.
	 */
	public function maybe_show_review_notice() {
		if ( ! $this->should_display_notice() ) {
			return;
		}
		$this->render_review_notice();
	}

	/**
	 * Render review notice markup.
	 */
	private function render_review_notice() {
		$score    = 0;
		$settings = get_option( 'healthspark_settings', array() );
		if ( ! empty( $settings['scan_results'] ) ) {
			$score = HealthSpark_Helpers::calculate_overall_score( $settings['scan_results'] );
		}
		$nonce = wp_create_nonce( 'healthspark_review_nonce' );
		?>
		<div class="notice notice-info is-dismissible healthspark-review-notice" style="border-left-color: #6366f1; padding: 16px 20px;">
			<div style="display: flex; align-items: flex-start; gap: 16px;">
				<div style="font-size: 28px; line-height: 1;" aria-hidden="true">&#9889;</div>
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
						<?php esc_html_e( 'If HealthSpark is useful for you, a quick review on WordPress.org helps other site owners discover the plugin too.', 'healthspark' ); ?>
					</p>
					<div style="display: flex; gap: 8px; flex-wrap: wrap;">
						<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/healthspark/reviews/#new-post' ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary" style="background: #6366f1; border-color: #6366f1;">
							<?php esc_html_e( 'Leave a Review', 'healthspark' ); ?>
						</a>
						<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/healthspark/' ); ?>" target="_blank" rel="noopener noreferrer" class="button">
							<?php esc_html_e( 'Need Help? Support Forum', 'healthspark' ); ?>
						</a>
						<button type="button" class="button healthspark-remind-later" data-nonce="<?php echo esc_attr( $nonce ); ?>">
							<?php esc_html_e( 'Maybe Later', 'healthspark' ); ?>
						</button>
						<button type="button" class="button healthspark-dismiss-review" data-nonce="<?php echo esc_attr( $nonce ); ?>" style="color: #64748b;">
							<?php esc_html_e( "Don't Show Again", 'healthspark' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX: Dismiss review permanently (requires nonce + manage_options).
	 */
	public function dismiss_review() {
		check_ajax_referer( 'healthspark_review_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized', 'healthspark' ), 403 );
		}
		update_option( 'healthspark_review_dismissed', true, false );
		update_user_meta( get_current_user_id(), 'healthspark_review_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * AJAX: Remind later in 14 days (requires nonce + manage_options).
	 */
	public function remind_later() {
		check_ajax_referer( 'healthspark_review_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized', 'healthspark' ), 403 );
		}
		update_option( 'healthspark_review_remind_at', time() + ( 14 * DAY_IN_SECONDS ), false );
		wp_send_json_success();
	}
}
