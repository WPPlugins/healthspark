<?php
/**
 * HealthSpark Uninstall.
 *
 * Fired when the plugin is uninstalled.
 *
 * @package HealthSpark
 * @since   1.0.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'healthspark_settings' );
delete_option( 'healthspark_installed_at' );
delete_option( 'healthspark_activation_time' );
delete_option( 'healthspark_review_dismissed' );
delete_option( 'healthspark_review_remind_at' );
delete_option( 'healthspark_disable_xmlrpc' );

delete_metadata( 'user', 0, 'healthspark_review_dismissed', '', true );
delete_metadata( 'user', 0, 'healthspark_review_eligible', '', true );
delete_metadata( 'user', 0, 'healthspark_review_eager', '', true );

wp_clear_scheduled_hook( 'healthspark_scheduled_scan' );
