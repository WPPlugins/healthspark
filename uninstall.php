<?php
/**
 * HealthSpark Uninstall.
 *
 * Fired when the plugin is uninstalled.
 *
 * @package HealthSpark
 * @since   1.0.0
 */

// Exit if not called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove options.
delete_option( 'healthspark_settings' );
delete_option( 'healthspark_installed_at' );
delete_option( 'healthspark_review_dismissed' );
delete_option( 'healthspark_review_remind_at' );
