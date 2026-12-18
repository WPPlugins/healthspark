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

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . HEALTHSPARK_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
		add_filter( 'admin_footer_text', array( $this, 'admin_footer_text' ) );
	}

	/**
	 * Register HealthSpark admin menu & submenus.
	 */
	public function add_menu() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>';
		add_menu_page( __( 'HealthSpark', 'healthspark' ), __( 'HealthSpark', 'healthspark' ), 'manage_options', 'healthspark', array( $this, 'render_dashboard' ), 'data:image/svg+xml;base64,' . base64_encode( $svg ), 80 );
		add_submenu_page( 'healthspark', __( 'Dashboard', 'healthspark' ), __( 'Dashboard', 'healthspark' ), 'manage_options', 'healthspark', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'healthspark', __( 'Settings', 'healthspark' ), __( 'Settings', 'healthspark' ), 'manage_options', 'healthspark-settings', array( $this, 'render_settings' ) );
	}

	/**
	 * Enqueue admin CSS & JS exclusively on HealthSpark pages.
	 *
	 * @param string $hook Current admin screen hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'healthspark' ) ) {
			return;
		}
		wp_enqueue_style( 'healthspark-admin', HEALTHSPARK_PLUGIN_URL . 'admin/css/healthspark-admin.css', array(), HEALTHSPARK_VERSION );
		wp_enqueue_script( 'healthspark-admin', HEALTHSPARK_PLUGIN_URL . 'admin/js/healthspark-admin.js', array( 'jquery' ), HEALTHSPARK_VERSION, true );
		wp_localize_script(
			'healthspark-admin',
			'healthsparkData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'healthspark_nonce' ),
				'proUrl'  => HEALTHSPARK_PRO_URL,
				'i18n'    => array(
					'scanning'     => __( 'Scanning your site...', 'healthspark' ),
					'scanComplete' => __( 'Scan complete!', 'healthspark' ),
					'error'        => __( 'An error occurred. Please try again.', 'healthspark' ),
					'fixing'       => __( 'Fixing...', 'healthspark' ),
					'fixed'        => __( 'Fixed', 'healthspark' ),
				),
			)
		);
	}

	/**
	 * Plugin action links.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$custom = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=healthspark' ) ) . '">' . esc_html__( 'Dashboard', 'healthspark' ) . '</a>',
		);

		if ( ! HealthSpark_Helpers::is_pro() ) {
			$custom[] = '<a href="' . esc_url( HEALTHSPARK_PRO_URL ) . '" target="_blank" rel="noopener noreferrer" style="color:#6366f1;font-weight:600;">' . esc_html__( 'Get Pro', 'healthspark' ) . '</a>';
		}

		return array_merge( $custom, $links );
	}

	/**
	 * Zero-nag plugin row meta links (Support + Rate this plugin).
	 *
	 * @param array  $links Existing meta links.
	 * @param string $file  Current plugin basename.
	 * @return array
	 */
	public function plugin_row_meta( $links, $file ) {
		if ( HEALTHSPARK_PLUGIN_BASENAME !== $file ) {
			return $links;
		}

		$links[] = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/healthspark/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support', 'healthspark' ) . '</a>';
		$links[] = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/healthspark/reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Rate this plugin', 'healthspark' ) . '</a>';

		return $links;
	}

	/**
	 * Subtle admin footer text strictly on HealthSpark's own admin screens.
	 *
	 * @param string $text Existing footer text.
	 * @return string
	 */
	public function admin_footer_text( $text ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'healthspark' ) ) {
			return $text;
		}

		$review_link  = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/healthspark/reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Leave a review on WordPress.org', 'healthspark' ) . '</a>';
		$support_link = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/healthspark/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support Forum', 'healthspark' ) . '</a>';

		return sprintf(
			/* translators: 1: WordPress.org reviews link HTML, 2: WordPress.org support forum link HTML. */
			esc_html__( 'Using HealthSpark? %1$s or ask a question in the %2$s.', 'healthspark' ),
			$review_link,
			$support_link
		);
	}

	/**
	 * Render Dashboard view.
	 */
	public function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'healthspark' ), 403 );
		}
		$settings  = get_option( 'healthspark_settings', array() );
		$results   = isset( $settings['scan_results'] ) && is_array( $settings['scan_results'] ) ? $settings['scan_results'] : array();
		$last_scan = isset( $settings['last_scan'] ) ? (string) $settings['last_scan'] : '';
		include HEALTHSPARK_PLUGIN_DIR . 'admin/views/dashboard.php';
	}

	/**
	 * Render & process Settings view.
	 */
	public function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'healthspark' ), 403 );
		}

		if ( isset( $_POST['healthspark_save_settings'] ) && check_admin_referer( 'healthspark_settings_nonce' ) ) {
			$settings = get_option( 'healthspark_settings', array() );
			if ( ! is_array( $settings ) ) {
				$settings = array();
			}
			$modules = array( 'accessibility', 'performance', 'security', 'seo', 'compliance' );
			foreach ( $modules as $mod ) {
				$settings['modules_enabled'][ $mod ] = isset( $_POST[ 'module_' . $mod ] );
			}
			$weekly_scan             = isset( $_POST['weekly_scan'] );
			$settings['weekly_scan'] = $weekly_scan;
			if ( $weekly_scan ) {
				if ( ! wp_next_scheduled( 'healthspark_scheduled_scan' ) ) {
					wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', 'healthspark_scheduled_scan' );
				}
			} else {
				wp_clear_scheduled_hook( 'healthspark_scheduled_scan' );
			}
			if ( HealthSpark_Helpers::is_pro() ) {
				$settings['email_reports'] = isset( $_POST['email_reports'] );
				$settings['report_email']  = sanitize_email( wp_unslash( $_POST['report_email'] ?? get_option( 'admin_email' ) ) );
			}
			update_option( 'healthspark_settings', $settings );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'healthspark' ) . '</p></div>';
		}

		include HEALTHSPARK_PLUGIN_DIR . 'admin/views/settings.php';
	}
}
