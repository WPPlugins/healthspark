<?php
/**
 * Plugin Name:       HealthSpark – Site Health Dashboard, Site Audit & Health Check
 * Plugin URI:        https://wordpress.org/plugins/healthspark/
 * Description:       Run a one-click site checkup and health audit in one dashboard: security, SEO, WCAG accessibility, performance, and EU GDPR diagnostics + fixes.
 * Version:           1.1.2
 * Author:            PluginJoy
 * Author URI:        https://pluginjoy.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       healthspark
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Tested up to: 7.2
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HEALTHSPARK_VERSION', '1.1.2' );
define( 'HEALTHSPARK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HEALTHSPARK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'HEALTHSPARK_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'HEALTHSPARK_PLUGIN_FILE', __FILE__ );
define( 'HEALTHSPARK_PRO_URL', 'https://pluginjoy.com/plugins/healthspark/' );

require_once HEALTHSPARK_PLUGIN_DIR . 'includes/v3-review-boost.php';

/**
 * Main HealthSpark Class.
 *
 * @since 1.0.0
 */
final class HealthSpark {

	/**
	 * Single instance.
	 *
	 * @var HealthSpark|null
	 */
	private static $instance = null;

	/**
	 * Get single instance.
	 *
	 * @return HealthSpark
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Load required files.
	 */
	private function load_dependencies() {
		require_once HEALTHSPARK_PLUGIN_DIR . 'includes/class-healthspark-helpers.php';
		require_once HEALTHSPARK_PLUGIN_DIR . 'includes/class-healthspark-scanner-accessibility.php';
		require_once HEALTHSPARK_PLUGIN_DIR . 'includes/class-healthspark-scanner-performance.php';
		require_once HEALTHSPARK_PLUGIN_DIR . 'includes/class-healthspark-scanner-security.php';
		require_once HEALTHSPARK_PLUGIN_DIR . 'includes/class-healthspark-scanner-seo.php';
		require_once HEALTHSPARK_PLUGIN_DIR . 'includes/class-healthspark-scanner-compliance.php';
		require_once HEALTHSPARK_PLUGIN_DIR . 'includes/class-healthspark-fixer.php';
		require_once HEALTHSPARK_PLUGIN_DIR . 'includes/class-healthspark-review.php';

		if ( is_admin() ) {
			require_once HEALTHSPARK_PLUGIN_DIR . 'admin/class-healthspark-admin.php';
			require_once HEALTHSPARK_PLUGIN_DIR . 'admin/class-healthspark-ajax.php';
		}
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		register_activation_hook( HEALTHSPARK_PLUGIN_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( HEALTHSPARK_PLUGIN_FILE, array( $this, 'deactivate' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Plugin activation.
	 */
	public function activate() {
		$defaults = array(
			'installed_at'    => time(),
			'scan_results'    => array(),
			'last_scan'       => '',
			'modules_enabled' => array(
				'accessibility' => true,
				'performance'   => true,
				'security'      => true,
				'seo'           => true,
				'compliance'    => true,
			),
		);

		if ( ! get_option( 'healthspark_settings' ) ) {
			update_option( 'healthspark_settings', $defaults );
		}

		if ( ! get_option( 'healthspark_installed_at' ) ) {
			update_option( 'healthspark_installed_at', time(), false );
		}

		if ( ! wp_next_scheduled( 'healthspark_scheduled_scan' ) ) {
			wp_schedule_event( time(), 'weekly', 'healthspark_scheduled_scan' );
		}
	}

	/**
	 * Plugin deactivation.
	 */
	public function deactivate() {
		wp_clear_scheduled_hook( 'healthspark_scheduled_scan' );
	}

	/**
	 * Initialize runtime & admin components.
	 */
	public function init() {
		// Reversible filter-based XML-RPC protection when enabled via one-click fix.
		if ( get_option( 'healthspark_disable_xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
		}

		if ( is_admin() ) {
			new HealthSpark_Admin();
			new HealthSpark_Ajax();
			new HealthSpark_Review();
		}
		add_action( 'healthspark_scheduled_scan', array( $this, 'run_scheduled_scan' ) );
	}

	/**
	 * Load bundled translations from /languages (WP.org language packs take precedence when available).
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'healthspark', false, dirname( plugin_basename( HEALTHSPARK_PLUGIN_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- fallback until WP.org language packs are generated.
	}

	/**
	 * Run scheduled scan.
	 */
	public function run_scheduled_scan() {
		$results  = $this->run_all_scans();
		$settings = get_option( 'healthspark_settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$settings['scan_results'] = $results;
		$settings['last_scan']    = current_time( 'mysql' );
		$settings['last_scan_ts'] = time();

		update_option( 'healthspark_settings', $settings );

		/**
		 * Fires after a scheduled HealthSpark scan finishes.
		 *
		 * @since 1.1.0
		 * @param array $results Scan results keyed by module.
		 */
		do_action( 'healthspark_after_scheduled_scan', $results );
	}

	/**
	 * Run all enabled scans.
	 *
	 * @return array Scan results keyed by module.
	 */
	public function run_all_scans() {
		$settings = get_option( 'healthspark_settings', array() );
		$modules  = isset( $settings['modules_enabled'] ) && is_array( $settings['modules_enabled'] ) ? $settings['modules_enabled'] : array();
		$results  = array();

		$scanners = array(
			'accessibility' => 'HealthSpark_Scanner_Accessibility',
			'performance'   => 'HealthSpark_Scanner_Performance',
			'security'      => 'HealthSpark_Scanner_Security',
			'seo'           => 'HealthSpark_Scanner_SEO',
			'compliance'    => 'HealthSpark_Scanner_Compliance',
		);

		foreach ( $scanners as $key => $class ) {
			if ( ! empty( $modules[ $key ] ) && class_exists( $class ) ) {
				$scanner         = new $class();
				$results[ $key ] = $scanner->scan();
			}
		}

		return apply_filters( 'healthspark_scan_results', $results );
	}
}

/**
 * Returns the main instance of HealthSpark.
 *
 * @return HealthSpark
 */
function healthspark() {
	return HealthSpark::get_instance();
}

// Initialize.
healthspark();
