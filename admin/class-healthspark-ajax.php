<?php
/**
 * HealthSpark AJAX Handler
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HealthSpark_Ajax {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_healthspark_run_scan', array( $this, 'run_scan' ) );
		add_action( 'wp_ajax_healthspark_run_fix', array( $this, 'run_fix' ) );
		add_action( 'wp_ajax_healthspark_save_settings', array( $this, 'save_settings' ) );
	}

	/**
	 * AJAX: Run all enabled health scans.
	 */
	public function run_scan() {
		check_ajax_referer( 'healthspark_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized', 'healthspark' ), 403 );
		}

		$sv      = healthspark();
		$results = $sv->run_all_scans();

		$settings = get_option( 'healthspark_settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$settings['scan_results'] = $results;
		$settings['last_scan']    = current_time( 'mysql' );
		$settings['last_scan_ts'] = time();
		update_option( 'healthspark_settings', $settings );

		do_action( 'healthspark_user_won' );

		wp_send_json_success(
			array(
				'results'         => $results,
				'overall_score'   => HealthSpark_Helpers::calculate_overall_score( $results ),
				'last_scan'       => $settings['last_scan'],
				'total_issues'    => HealthSpark_Helpers::get_total_issues( $results ),
				'critical_issues' => HealthSpark_Helpers::get_critical_issues( $results ),
			)
		);
	}

	/**
	 * AJAX: Run one-click auto-fix for a specific issue ID.
	 */
	public function run_fix() {
		check_ajax_referer( 'healthspark_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized', 'healthspark' ), 403 );
		}

		$issue_id = isset( $_POST['issue_id'] ) ? sanitize_key( wp_unslash( $_POST['issue_id'] ) ) : '';
		if ( '' === $issue_id ) {
			wp_send_json_error( __( 'No issue specified.', 'healthspark' ) );
		}

		$fixer = new HealthSpark_Fixer();
		if ( ! $fixer->is_fixable( $issue_id ) ) {
			wp_send_json_error( __( 'This issue cannot be auto-fixed.', 'healthspark' ) );
		}

		$result = $fixer->run_fix( $issue_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		if ( ! empty( $result['success'] ) ) {
			wp_send_json_success( $result );
		}

		wp_send_json_error( $result['message'] ?? __( 'Fix failed.', 'healthspark' ) );
	}

	/**
	 * AJAX: Save enabled modules against strict allowlist.
	 */
	public function save_settings() {
		check_ajax_referer( 'healthspark_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized', 'healthspark' ), 403 );
		}

		$allowed  = array( 'accessibility', 'performance', 'security', 'seo', 'compliance' );
		$settings = get_option( 'healthspark_settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( isset( $_POST['modules'] ) && is_array( $_POST['modules'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized strictly via allowlist below.
			$raw_modules = wp_unslash( $_POST['modules'] );
			$clean       = array();
			foreach ( $allowed as $mod ) {
				$clean[ $mod ] = ! empty( $raw_modules[ $mod ] ) && 'false' !== $raw_modules[ $mod ] && '0' !== $raw_modules[ $mod ];
			}
			$settings['modules_enabled'] = $clean;
		}

		update_option( 'healthspark_settings', $settings );
		wp_send_json_success();
	}
}
