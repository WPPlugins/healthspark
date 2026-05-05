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

    public function __construct() {
        add_action( 'wp_ajax_healthspark_run_scan', array( $this, 'run_scan' ) );
        add_action( 'wp_ajax_healthspark_run_fix', array( $this, 'run_fix' ) );
        add_action( 'wp_ajax_healthspark_save_settings', array( $this, 'save_settings' ) );
    }

    public function run_scan() {
        check_ajax_referer( 'healthspark_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', 'healthspark' ) );
        }

        $sv = healthspark();
        $results = $sv->run_all_scans();

        $settings = get_option( 'healthspark_settings', array() );
        $settings['scan_results'] = $results;
        $settings['last_scan']    = current_time( 'mysql' );
        update_option( 'healthspark_settings', $settings );

        wp_send_json_success( array(
            'results'         => $results,
            'overall_score'   => HealthSpark_Helpers::calculate_overall_score( $results ),
            'last_scan'       => current_time( 'mysql' ),
            'total_issues'    => HealthSpark_Helpers::get_total_issues( $results ),
            'critical_issues' => HealthSpark_Helpers::get_critical_issues( $results ),
        ) );
    }

    public function run_fix() {
        check_ajax_referer( 'healthspark_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', 'healthspark' ) );
        }

        $issue_id = isset( $_POST['issue_id'] ) ? sanitize_text_field( wp_unslash( $_POST['issue_id'] ) ) : '';
        if ( empty( $issue_id ) ) {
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
        } else {
            wp_send_json_error( $result['message'] ?? __( 'Fix failed.', 'healthspark' ) );
        }
    }

    public function save_settings() {
        check_ajax_referer( 'healthspark_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', 'healthspark' ) );
        }

        $settings = get_option( 'healthspark_settings', array() );
        if ( isset( $_POST['modules'] ) && is_array( $_POST['modules'] ) ) {
            $settings['modules_enabled'] = array_map( 'boolval', $_POST['modules'] );
        }
        update_option( 'healthspark_settings', $settings );
        wp_send_json_success();
    }
}
