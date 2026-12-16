<?php
/**
 * Subtle, permanently dismissible review helper for HealthSpark.
 *
 * WordPress.org Guideline #11 compliant:
 * - Records genuine activation time (never backdates new installs).
 * - Never injects banners into unrelated wp-admin screens or post editors.
 *
 * @package HealthSpark
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', function () {
	if ( ! get_option( 'healthspark_activation_time' ) ) {
		$existing = (int) get_option( 'healthspark_installed_at', 0 );
		update_option( 'healthspark_activation_time', $existing > 0 ? $existing : time(), false );
	}
}, 5 );

add_action( 'healthspark_user_won', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	update_user_meta( get_current_user_id(), 'healthspark_review_eligible', 1 );
} );

/**
 * Determine whether the subtle review notice may show on HealthSpark's page.
 *
 * @return bool
 */
function healthspark_v3_should_show() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return false;
	}
	$uid = get_current_user_id();
	if ( get_user_meta( $uid, 'healthspark_review_dismissed', true ) || get_option( 'healthspark_review_dismissed' ) ) {
		return false;
	}
	$activation = (int) get_option( 'healthspark_activation_time', (int) get_option( 'healthspark_installed_at', 0 ) );
	if ( ! $activation ) {
		return false;
	}
	return ( time() - $activation ) >= ( 7 * DAY_IN_SECONDS );
}
