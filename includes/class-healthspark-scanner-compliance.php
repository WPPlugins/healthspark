<?php
/**
 * Compliance Scanner
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HealthSpark_Scanner_Compliance {

    /**
     * Run compliance scan
     */
    public function scan() {
        $issues = array();
        $passed = array();

        $this->check_privacy_policy( $issues, $passed );
        $this->check_cookie_consent( $issues, $passed );
        $this->check_data_export( $issues, $passed );
        $this->check_comment_consent( $issues, $passed );
        $this->check_privacy_settings( $issues, $passed );
        $this->check_data_retention( $issues, $passed );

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
     * Check privacy policy page
     */
    private function check_privacy_policy( &$issues, &$passed ) {
        $privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy' );

        if ( $privacy_page_id && 'publish' === get_post_status( $privacy_page_id ) ) {
            $content = get_post_field( 'post_content', $privacy_page_id );
            if ( strlen( $content ) > 500 ) {
                $passed[] = array(
                    'id'    => 'privacy_policy',
                    'title' => __( 'Privacy policy page is published', 'healthspark' ),
                );
            } else {
                $issues[] = array(
                    'id'          => 'privacy_policy_short',
                    'title'       => __( 'Privacy Policy May Be Incomplete', 'healthspark' ),
                    'description' => __( 'Your privacy policy page exists but seems very short. A comprehensive privacy policy is required under GDPR and other privacy laws.', 'healthspark' ),
                    'severity'    => 'warning',
                    'fix_label'   => __( 'Edit privacy policy', 'healthspark' ),
                    'fix_url'     => get_edit_post_link( $privacy_page_id, 'raw' ),
                    'module'      => 'compliance',
                );
            }
        } else {
            $issues[] = array(
                'id'          => 'privacy_policy',
                'title'       => __( 'No Privacy Policy Page', 'healthspark' ),
                'description' => __( 'No published privacy policy page was found. This is required under GDPR, CCPA, and other privacy regulations.', 'healthspark' ),
                'severity'    => 'critical',
                'fix_label'   => __( 'Create privacy policy', 'healthspark' ),
                'fix_url'     => admin_url( 'options-privacy.php' ),
                'module'      => 'compliance',
            );
        }
    }

    /**
     * Check cookie consent mechanism
     */
    private function check_cookie_consent( &$issues, &$passed ) {
        $cookie_plugins = array(
            'cookie-notice/cookie-notice.php',
            'cookie-law-info/cookie-law-info.php',
            'complianz-gdpr/complianz-gpdr.php',
            'complianz-gdpr/complianz-gdpr.php',
            'complianz-gdpr-premium/complianz-gpdr.php',
            'complianz-gdpr-premium/complianz-gdpr.php',
            'cookieyes-audit/cookieyes-audit.php',
            'real-cookie-banner/index.php',
            'gdpr-cookie-compliance/moove-gdpr.php',
            'cookiebot/cookiebot.php',
            'iubenda-cookie-law-solution/iubenda_cookie_solution.php',
            'cookie-script/cookie-script.php',
            'eu-cookie-law/eu-cookie-law.php',
            'gdpr-cookie-consent/gdpr-cookie-consent.php',
            'webtoffee-gdpr-cookie-consent/webtoffee-gdpr-cookie-consent.php',
            'flavor-gdpr/flavor-gdpr.php',
            'flavor-cookie-consent/flavor-cookie-consent.php',
            'flavor-privacy/flavor-privacy.php',
            'flavor-compliance/flavor-compliance.php',
            'jetveo-gdpr/jetveo-gdpr.php',
            'jetveo-cookie/jetveo-cookie.php',
            'jetveo-compliance/jetveo-compliance.php',
        );

        $active_plugins = get_option( 'active_plugins', array() );
        $has_consent = false;

        foreach ( $cookie_plugins as $plugin ) {
            if ( in_array( $plugin, $active_plugins, true ) ) {
                $has_consent = true;
                break;
            }
        }

        // Fuzzy match: any plugin with cookie, gdpr, consent, or complianz in slug.
        if ( ! $has_consent ) {
            foreach ( $active_plugins as $plugin_file ) {
                $slug = strtolower( dirname( $plugin_file ) );
                if (
                    false !== strpos( $slug, 'cookie' ) ||
                    false !== strpos( $slug, 'gdpr' ) ||
                    false !== strpos( $slug, 'consent' ) ||
                    false !== strpos( $slug, 'complianz' ) ||
                    false !== strpos( $slug, 'privacy' )
                ) {
                    $has_consent = true;
                    break;
                }
            }
        }

        if ( $has_consent ) {
            $passed[] = array(
                'id'    => 'cookie_consent',
                'title' => __( 'Cookie consent plugin is active', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'cookie_consent',
                'title'       => __( 'No Cookie Consent Mechanism', 'healthspark' ),
                'description' => __( 'No cookie consent plugin was detected. EU ePrivacy Directive and GDPR require explicit cookie consent for non-essential cookies.', 'healthspark' ),
                'severity'    => 'critical',
                'fix_label'   => __( 'Browse consent plugins', 'healthspark' ),
                'fix_url'     => admin_url( 'plugin-install.php?s=cookie+consent+gdpr&tab=search&type=tag' ),
                'module'      => 'compliance',
            );
        }
    }

    /**
     * Check WordPress data export tools
     */
    private function check_data_export( &$issues, &$passed ) {
        // WordPress 4.9.6+ has built-in data export/erasure
        global $wp_version;

        if ( version_compare( $wp_version, '4.9.6', '>=' ) ) {
            $passed[] = array(
                'id'    => 'data_export',
                'title' => __( 'WordPress data export tools are available', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'data_export',
                'title'       => __( 'Data Export Tools Not Available', 'healthspark' ),
                'description' => __( 'Update WordPress to access built-in personal data export and erasure tools required for GDPR compliance.', 'healthspark' ),
                'severity'    => 'critical',
                'fix_label'   => __( 'Update WordPress', 'healthspark' ),
                'fix_url'     => admin_url( 'update-core.php' ),
                'module'      => 'compliance',
            );
        }
    }

    /**
     * Check comment cookie consent checkbox
     */
    private function check_comment_consent( &$issues, &$passed ) {
        if ( get_option( 'show_comments_cookies_opt_in' ) ) {
            $passed[] = array(
                'id'    => 'comment_consent',
                'title' => __( 'Comment cookie consent checkbox is enabled', 'healthspark' ),
            );
        } else {
            if ( get_default_comment_status() === 'open' || get_option( 'default_comment_status' ) === 'open' ) {
                $issues[] = array(
                    'id'          => 'comment_consent',
                    'title'       => __( 'Comment Cookie Consent Missing', 'healthspark' ),
                    'description' => __( 'Enable the comment cookies consent checkbox in Settings → Discussion to comply with GDPR when storing commenter data.', 'healthspark' ),
                    'severity'    => 'warning',
                    'fix_label'   => __( 'Fix in Discussion Settings', 'healthspark' ),
                    'fix_url'     => admin_url( 'options-discussion.php' ),
                    'module'      => 'compliance',
                );
            } else {
                $passed[] = array(
                    'id'    => 'comment_consent',
                    'title' => __( 'Comments are closed (no consent checkbox needed)', 'healthspark' ),
                );
            }
        }
    }

    /**
     * Check privacy settings page
     */
    private function check_privacy_settings( &$issues, &$passed ) {
        $privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy' );

        if ( $privacy_page_id > 0 ) {
            $passed[] = array(
                'id'    => 'privacy_settings',
                'title' => __( 'Privacy policy page is configured in Settings', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'privacy_settings',
                'title'       => __( 'Privacy Policy Not Set in Settings', 'healthspark' ),
                'description' => __( 'Assign a privacy policy page in Settings → Privacy. WordPress uses this for login and registration forms.', 'healthspark' ),
                'severity'    => 'warning',
                'fix_label'   => __( 'Set privacy page', 'healthspark' ),
                'fix_url'     => admin_url( 'options-privacy.php' ),
                'module'      => 'compliance',
            );
        }
    }

    /**
     * Check for data retention awareness
     */
    private function check_data_retention( &$issues, &$passed ) {
        global $wpdb;

        // Check for old spam/trash comments
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $old_trash = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->comments}
            WHERE comment_approved IN ('spam', 'trash')
            AND comment_date < DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );

        if ( (int) $old_trash > 50 ) {
            $issues[] = array(
                'id'          => 'data_retention',
                'title'       => __( 'Old Spam/Trash Data Detected', 'healthspark' ),
                'description' => sprintf(
                    /* translators: %d: count of items. */
                    __( '%d old spam/trash comments are still in your database. GDPR requires minimizing stored personal data. Consider cleaning them up.', 'healthspark' ),
                    (int) $old_trash
                ),
                'severity'    => 'info',
                'fix_label'   => __( 'Clean up comments', 'healthspark' ),
                'fix_url'     => admin_url( 'edit-comments.php?comment_status=spam' ),
                'module'      => 'compliance',
            );
        } else {
            $passed[] = array(
                'id'    => 'data_retention',
                'title' => __( 'No excessive old spam/trash data found', 'healthspark' ),
            );
        }
    }
}
