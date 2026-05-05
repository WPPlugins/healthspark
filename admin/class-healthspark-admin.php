<?php
/**
 * HealthSpark Admin
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HealthSpark_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_filter( 'plugin_action_links_' . HEALTHSPARK_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );
    }

    public function add_menu() {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>';
        add_menu_page( 'HealthSpark', 'HealthSpark', 'manage_options', 'healthspark', array( $this, 'render_dashboard' ), 'data:image/svg+xml;base64,' . base64_encode( $svg ), 80 );
        add_submenu_page( 'healthspark', __( 'Dashboard', 'healthspark' ), __( 'Dashboard', 'healthspark' ), 'manage_options', 'healthspark', array( $this, 'render_dashboard' ) );
        add_submenu_page( 'healthspark', __( 'Settings', 'healthspark' ), __( 'Settings', 'healthspark' ), 'manage_options', 'healthspark-settings', array( $this, 'render_settings' ) );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'healthspark' ) === false ) {
            return;
        }
        wp_enqueue_style( 'healthspark-admin', HEALTHSPARK_PLUGIN_URL . 'admin/css/healthspark-admin.css', array(), HEALTHSPARK_VERSION );
        wp_enqueue_script( 'healthspark-admin', HEALTHSPARK_PLUGIN_URL . 'admin/js/healthspark-admin.js', array( 'jquery' ), HEALTHSPARK_VERSION, true );
        wp_localize_script( 'healthspark-admin', 'healthsparkData', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'healthspark_nonce' ),
            'proUrl'  => 'https://pluginjoy.com',
            'i18n'    => array(
                'scanning'     => __( 'Scanning your site...', 'healthspark' ),
                'scanComplete' => __( 'Scan complete!', 'healthspark' ),
                'error'        => __( 'An error occurred. Please try again.', 'healthspark' ),
            ),
        ) );
    }

    public function plugin_action_links( $links ) {
        $custom = array(
            '<a href="' . admin_url( 'admin.php?page=healthspark' ) . '">' . __( 'Dashboard', 'healthspark' ) . '</a>',
            '<a href="https://pluginjoy.com" target="_blank" style="color:#6366f1;font-weight:600;">' . __( 'Get Pro', 'healthspark' ) . '</a>',
        );
        return array_merge( $custom, $links );
    }

    public function render_dashboard() {
        $settings  = get_option( 'healthspark_settings', array() );
        $results   = isset( $settings['scan_results'] ) ? $settings['scan_results'] : array();
        $last_scan = isset( $settings['last_scan'] ) ? $settings['last_scan'] : '';
        include HEALTHSPARK_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    public function render_settings() {
        if ( isset( $_POST['healthspark_save_settings'] ) && check_admin_referer( 'healthspark_settings_nonce' ) ) {
            $settings = get_option( 'healthspark_settings', array() );
            $modules = array( 'accessibility', 'performance', 'security', 'seo', 'compliance' );
            foreach ( $modules as $mod ) {
                $settings['modules_enabled'][ $mod ] = isset( $_POST[ 'module_' . $mod ] ) ? true : false;
            }
            $settings['email_reports'] = isset( $_POST['email_reports'] ) ? true : false;
            $settings['report_email']  = sanitize_email( wp_unslash( $_POST['report_email'] ?? get_option( 'admin_email' ) ) );
            update_option( 'healthspark_settings', $settings );
            echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved.', 'healthspark' ) . '</p></div>';
        }
        include HEALTHSPARK_PLUGIN_DIR . 'admin/views/settings.php';
    }
}
