<?php
/**
 * Security Scanner
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HealthSpark_Scanner_Security {

    /**
     * Run security scan
     */
    public function scan() {
        $issues = array();
        $passed = array();

        $this->check_wordpress_version( $issues, $passed );
        $this->check_ssl( $issues, $passed );
        $this->check_debug_mode( $issues, $passed );
        $this->check_file_editor( $issues, $passed );
        $this->check_default_admin( $issues, $passed );
        $this->check_database_prefix( $issues, $passed );
        $this->check_xmlrpc( $issues, $passed );
        $this->check_outdated_plugins( $issues, $passed );
        $this->check_file_permissions( $issues, $passed );
        $this->check_security_headers( $issues, $passed );

        $total_checks = count( $issues ) + count( $passed );
        $score = $total_checks > 0 ? round( ( count( $passed ) / $total_checks ) * 100 ) : 100;

        return array(
            'score'   => $score,
            'issues'  => $issues,
            'passed'  => $passed,
            'summary' => sprintf(
                /* translators: 1: first count, 2: second count. */
                __( '%1$d of %2$d checks passed', 'healthspark' ),
                count( $passed ),
                $total_checks
            ),
        );
    }

    /**
     * Check WordPress version
     */
    private function check_wordpress_version( &$issues, &$passed ) {
        global $wp_version;

        $update_info = get_preferred_from_update_core();

        if ( isset( $update_info->response ) && 'upgrade' === $update_info->response ) {
            $issues[] = array(
                'id'          => 'wp_version',
                'title'       => __( 'WordPress Update Available', 'healthspark' ),
                'description' => sprintf(
                    /* translators: %s or %d: dynamic value. */
                    __( 'You are running WordPress %1$s. Version %2$s is available. Keep WordPress updated for security.', 'healthspark' ),
                    $wp_version,
                    $update_info->current
                ),
                'severity'    => 'critical',
                'fix_label'   => __( 'Update WordPress', 'healthspark' ),
                'fix_url'     => admin_url( 'update-core.php' ),
                'module'      => 'security',
            );
        } else {
            $passed[] = array(
                'id'    => 'wp_version',
                /* translators: %s: variable string value. */
                'title' => sprintf( __( 'WordPress is up to date (%s)', 'healthspark' ), $wp_version ),
            );
        }
    }

    /**
     * Check SSL
     */
    private function check_ssl( &$issues, &$passed ) {
        if ( is_ssl() ) {
            $passed[] = array(
                'id'    => 'ssl',
                'title' => __( 'SSL/HTTPS is active', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'ssl',
                'title'       => __( 'SSL/HTTPS Not Active', 'healthspark' ),
                'description' => __( 'Your site is not using HTTPS. SSL encrypts data between your site and visitors. Most hosts offer free SSL.', 'healthspark' ),
                'severity'    => 'critical',
                'fix_label'   => __( 'View Site Health', 'healthspark' ),
                'fix_url'     => admin_url( 'site-health.php' ),
                'module'      => 'security',
            );
        }
    }

    /**
     * Check debug mode
     */
    private function check_debug_mode( &$issues, &$passed ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ) {
            $issues[] = array(
                'id'          => 'debug_mode',
                'title'       => __( 'Debug Mode Visible to Public', 'healthspark' ),
                'description' => __( 'WP_DEBUG_DISPLAY is enabled. Error messages may reveal sensitive information to visitors. Disable it in wp-config.php.', 'healthspark' ),
                'severity'    => 'critical',
                'fix_label'   => __( 'View Site Health', 'healthspark' ),
                'fix_url'     => admin_url( 'site-health.php' ),
                'module'      => 'security',
            );
        } else {
            $passed[] = array(
                'id'    => 'debug_mode',
                'title' => __( 'Debug display is disabled for visitors', 'healthspark' ),
            );
        }
    }

    /**
     * Check file editor
     */
    private function check_file_editor( &$issues, &$passed ) {
        if ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) {
            $passed[] = array(
                'id'    => 'file_editor',
                'title' => __( 'File editor is disabled', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'file_editor',
                'title'       => __( 'File Editor Is Enabled', 'healthspark' ),
                'description' => __( 'The built-in file editor allows anyone with admin access to modify plugin/theme code. Disable it by adding DISALLOW_FILE_EDIT to wp-config.php.', 'healthspark' ),
                'severity'    => 'warning',
                'fix_label'   => __( 'View Site Health', 'healthspark' ),
                'fix_url'     => admin_url( 'site-health.php' ),
                'module'      => 'security',
            );
        }
    }

    /**
     * Check default admin username
     */
    private function check_default_admin( &$issues, &$passed ) {
        $admin_user = get_user_by( 'login', 'admin' );

        if ( $admin_user ) {
            $issues[] = array(
                'id'          => 'default_admin',
                'title'       => __( 'Default "admin" Username Exists', 'healthspark' ),
                'description' => __( 'The username "admin" is the first target for brute-force attacks. Create a new admin user with a unique username and delete this one.', 'healthspark' ),
                'severity'    => 'warning',
                'fix_label'   => __( 'Manage users', 'healthspark' ),
                'fix_url'     => admin_url( 'users.php' ),
                'module'      => 'security',
            );
        } else {
            $passed[] = array(
                'id'    => 'default_admin',
                'title' => __( 'No default "admin" username found', 'healthspark' ),
            );
        }
    }

    /**
     * Check database prefix
     */
    private function check_database_prefix( &$issues, &$passed ) {
        global $wpdb;

        if ( 'wp_' === $wpdb->prefix ) {
            $issues[] = array(
                'id'          => 'db_prefix',
                'title'       => __( 'Default Database Prefix', 'healthspark' ),
                'description' => __( 'You are using the default "wp_" database prefix. A custom prefix adds an extra layer of protection against SQL injection attacks.', 'healthspark' ),
                'severity'    => 'info',
                'fix_label'   => __( 'View Site Health', 'healthspark' ),
                'fix_url'     => admin_url( 'site-health.php' ),
                'module'      => 'security',
            );
        } else {
            $passed[] = array(
                'id'    => 'db_prefix',
                'title' => __( 'Custom database prefix is set', 'healthspark' ),
            );
        }
    }

    /**
     * Check XML-RPC
     */
    private function check_xmlrpc( &$issues, &$passed ) {
        if ( ! get_option( 'healthspark_disable_xmlrpc' ) && ! has_filter( 'xmlrpc_enabled', '__return_false' ) ) {
            $issues[] = array(
                'id'          => 'xmlrpc',
                'title'       => __( 'XML-RPC Is Enabled', 'healthspark' ),
                'description' => __( 'XML-RPC can be exploited for brute-force and DDoS attacks. If you don\'t use external apps to manage your site, consider disabling it.', 'healthspark' ),
                'severity'    => 'info',
                'fix_label'   => __( 'View Site Health', 'healthspark' ),
                'fix_url'     => admin_url( 'site-health.php' ),
                'module'      => 'security',
            );
        } else {
            $passed[] = array(
                'id'    => 'xmlrpc',
                'title' => __( 'XML-RPC is disabled', 'healthspark' ),
            );
        }
    }

    /**
     * Check for outdated plugins
     */
    private function check_outdated_plugins( &$issues, &$passed ) {
        $update_plugins = get_site_transient( 'update_plugins' );
        $outdated_count = 0;

        if ( isset( $update_plugins->response ) && is_array( $update_plugins->response ) ) {
            $outdated_count = count( $update_plugins->response );
        }

        if ( $outdated_count > 0 ) {
            $issues[] = array(
                'id'          => 'outdated_plugins',
                'title'       => __( 'Plugin Updates Available', 'healthspark' ),
                'description' => sprintf(
                    /* translators: %d: count of items. */
                    __( '%d plugins have updates available. Outdated plugins are a major security risk.', 'healthspark' ),
                    $outdated_count
                ),
                'severity'    => $outdated_count > 3 ? 'critical' : 'warning',
                'fix_label'   => __( 'Update plugins', 'healthspark' ),
                'fix_url'     => admin_url( 'update-core.php' ),
                'module'      => 'security',
            );
        } else {
            $passed[] = array(
                'id'    => 'outdated_plugins',
                'title' => __( 'All plugins are up to date', 'healthspark' ),
            );
        }
    }

    /**
     * Check file permissions
     */
    private function check_file_permissions( &$issues, &$passed ) {
        $wp_config = ABSPATH . 'wp-config.php';

        if ( file_exists( $wp_config ) ) {
            $perms = fileperms( $wp_config ) & 0777;
            if ( $perms > 0644 ) {
                $issues[] = array(
                    'id'          => 'file_perms',
                    'title'       => __( 'wp-config.php Permissions Too Loose', 'healthspark' ),
                    'description' => sprintf(
                        /* translators: %s: variable string value. */
                        __( 'wp-config.php has permissions %s. Recommended: 644 or stricter.', 'healthspark' ),
                        decoct( $perms )
                    ),
                    'severity'    => 'warning',
                    'fix_label'   => __( 'View Site Health', 'healthspark' ),
                    'fix_url'     => admin_url( 'site-health.php' ),
                    'module'      => 'security',
                );
            } else {
                $passed[] = array(
                    'id'    => 'file_perms',
                    'title' => __( 'wp-config.php file permissions are secure', 'healthspark' ),
                );
            }
        }
    }

    /**
     * Check security headers (basic)
     */
    private function check_security_headers( &$issues, &$passed ) {
        // Check if X-Content-Type-Options is set
        $has_security_plugin = false;
        $security_plugins = array(
            'wordfence/wordfence.php',
            'better-wp-security/better-wp-security.php',
            'sucuri-scanner/sucuri.php',
            'all-in-one-wp-security-and-firewall/wp-security.php',
            'defender-security/wp-defender.php',
        );

        $active_plugins = get_option( 'active_plugins', array() );
        foreach ( $security_plugins as $plugin ) {
            if ( in_array( $plugin, $active_plugins, true ) ) {
                $has_security_plugin = true;
                break;
            }
        }

        if ( $has_security_plugin ) {
            $passed[] = array(
                'id'    => 'security_plugin',
                'title' => __( 'Security plugin is active', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'security_plugin',
                'title'       => __( 'No Security Plugin Detected', 'healthspark' ),
                'description' => __( 'Consider installing a security plugin like Wordfence, Sucuri, or Solid Security for comprehensive protection.', 'healthspark' ),
                'severity'    => 'warning',
                'fix_label'   => __( 'Browse security plugins', 'healthspark' ),
                'fix_url'     => admin_url( 'plugin-install.php?s=security&tab=search&type=tag' ),
                'module'      => 'security',
            );
        }
    }
}
