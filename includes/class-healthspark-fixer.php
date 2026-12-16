<?php
/**
 * HealthSpark Auto Fixer
 *
 * Handles one-click fixes for detected issues.
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HealthSpark_Fixer {

    /**
     * Available fixes and their methods
     */
    private $fixable = array(
        'img_alt_text'      => 'fix_missing_alt_text',
        'search_visibility' => 'fix_search_visibility',
        'debug_mode'        => 'fix_debug_mode',
        'comment_consent'   => 'fix_comment_consent',
        'data_retention'    => 'fix_data_retention',
        'post_revisions'    => 'fix_post_revisions',
        'permalinks'        => 'fix_permalinks',
        'default_admin'     => 'fix_default_admin',
        'xmlrpc'            => 'fix_xmlrpc',
        'file_editor'       => 'fix_file_editor',
        'privacy_policy'    => 'fix_privacy_policy',
    );

    /**
     * Check if an issue is fixable
     */
    public function is_fixable( $issue_id ) {
        return isset( $this->fixable[ $issue_id ] );
    }

    /**
     * Get fix description for an issue
     */
    public static function get_fix_info( $issue_id ) {
        $fixes = array(
            'img_alt_text' => array(
                'label'       => __( 'Auto-generate alt text', 'healthspark' ),
                'description' => __( 'Generates alt text from image filenames for all images missing alt text.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'search_visibility' => array(
                'label'       => __( 'Enable search engine visibility', 'healthspark' ),
                'description' => __( 'Allows search engines to index your site.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'debug_mode' => array(
                'label'       => __( 'Disable debug display', 'healthspark' ),
                'description' => __( 'Hides PHP errors from visitors by adding WP_DEBUG_DISPLAY = false to wp-config.php.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'comment_consent' => array(
                'label'       => __( 'Enable comment cookie consent', 'healthspark' ),
                'description' => __( 'Shows cookie consent checkbox on comment forms.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'data_retention' => array(
                'label'       => __( 'Clean up spam & trash comments', 'healthspark' ),
                'description' => __( 'Permanently deletes old spam and trashed comments to reduce stored personal data.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'post_revisions' => array(
                'label'       => __( 'Clean up post revisions', 'healthspark' ),
                'description' => __( 'Removes old post revisions to optimize database size. Keeps the latest 5 per post.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'permalinks' => array(
                'label'       => __( 'Set SEO-friendly permalinks', 'healthspark' ),
                'description' => __( 'Changes permalink structure to "Post name" for better SEO.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'xmlrpc' => array(
                'label'       => __( 'Disable XML-RPC', 'healthspark' ),
                'description' => __( 'Disables XML-RPC safely via WordPress filter (reversible anytime by deactivating HealthSpark).', 'healthspark' ),
                'type'        => 'auto',
            ),
            'file_editor' => array(
                'label'       => __( 'Disable file editor', 'healthspark' ),
                'description' => __( 'Adds DISALLOW_FILE_EDIT constant to wp-config.php.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'privacy_policy' => array(
                'label'       => __( 'Create privacy policy page', 'healthspark' ),
                'description' => __( 'Creates a draft privacy policy page using the WordPress default template.', 'healthspark' ),
                'type'        => 'auto',
            ),
            'default_admin' => array(
                'label'       => __( 'Manage users', 'healthspark' ),
                'description' => __( 'The "admin" username cannot be auto-renamed. Please create a new admin and delete the old one.', 'healthspark' ),
                'type'        => 'manual',
                'url'         => admin_url( 'users.php' ),
            ),
        );

        return isset( $fixes[ $issue_id ] ) ? $fixes[ $issue_id ] : null;
    }

    /**
     * Run a fix
     */
    public function run_fix( $issue_id ) {
        if ( ! isset( $this->fixable[ $issue_id ] ) ) {
            return new WP_Error( 'not_fixable', __( 'This issue cannot be auto-fixed.', 'healthspark' ) );
        }

        $method = $this->fixable[ $issue_id ];

        if ( ! method_exists( $this, $method ) ) {
            return new WP_Error( 'no_method', __( 'Fix method not found.', 'healthspark' ) );
        }

        return $this->$method();
    }

    /**
     * Fix: Generate alt text from filenames for images missing alt text
     */
    private function fix_missing_alt_text() {
        global $wpdb;

        // Get images without alt text
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $images = $wpdb->get_results(
            "SELECT p.ID, p.post_title, pm.meta_value as file_path
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_wp_attached_file'
            WHERE p.post_type = 'attachment'
            AND p.post_mime_type LIKE 'image/%'
            AND p.post_status = 'inherit'
            AND p.ID NOT IN (
                SELECT post_id FROM {$wpdb->postmeta}
                WHERE meta_key = '_wp_attachment_image_alt'
                AND meta_value != ''
            )"
        );

        $fixed = 0;

        foreach ( $images as $image ) {
            // Generate alt text from filename
            $alt_text = '';

            // Try post title first
            if ( ! empty( $image->post_title ) && $image->post_title !== basename( $image->file_path ) ) {
                $alt_text = $image->post_title;
            } else {
                // Fall back to filename
                $filename = pathinfo( $image->file_path, PATHINFO_FILENAME );
                // Clean up filename: remove dimensions, hashes, dashes/underscores
                $alt_text = preg_replace( '/-\d+x\d+$/', '', $filename ); // Remove -300x200 etc
                $alt_text = preg_replace( '/[_-]/', ' ', $alt_text );     // Replace dashes/underscores with spaces
                $alt_text = preg_replace( '/\b[a-f0-9]{8,}\b/i', '', $alt_text ); // Remove hash strings
                $alt_text = ucfirst( trim( preg_replace( '/\s+/', ' ', $alt_text ) ) );
            }

            if ( ! empty( $alt_text ) ) {
                update_post_meta( $image->ID, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
                $fixed++;
            }
        }

        return array(
            'success' => true,
            'message' => sprintf(
                /* translators: %d: number of fixed images */
                __( 'Added alt text to %d images.', 'healthspark' ),
                $fixed
            ),
            'fixed_count' => $fixed,
        );
    }

    /**
     * Fix: Enable search engine visibility
     */
    private function fix_search_visibility() {
        update_option( 'blog_public', '1' );

        return array(
            'success' => true,
            'message' => __( 'Search engine visibility has been enabled. Search engines can now index your site.', 'healthspark' ),
        );
    }

    /**
     * Resolve wp-config.php path safely (supports WordPress's one-directory-up standard).
     *
     * @return string
     */
    private function locate_wp_config() {
        if ( file_exists( ABSPATH . 'wp-config.php' ) ) {
            return ABSPATH . 'wp-config.php';
        }
        $parent_config = dirname( ABSPATH ) . '/wp-config.php';
        if ( file_exists( $parent_config ) && ! file_exists( dirname( ABSPATH ) . '/wp-settings.php' ) ) {
            return $parent_config;
        }
        return ABSPATH . 'wp-config.php';
    }

    /**
     * Fix: Disable WP_DEBUG_DISPLAY in wp-config.php
     */
    private function fix_debug_mode() {
        $config_path = $this->locate_wp_config();

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
        if ( ! file_exists( $config_path ) || ! is_writable( $config_path ) ) {
            return array(
                'success' => false,
                'message' => __( 'wp-config.php is not writable. Please add this line manually: define( \'WP_DEBUG_DISPLAY\', false );', 'healthspark' ),
            );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading wp-config.
        $original = file_get_contents( $config_path );
        if ( false === $original ) {
            return array(
                'success' => false,
                'message' => __( 'Could not read wp-config.php.', 'healthspark' ),
            );
        }

        $config = $original;
        if ( strpos( $config, 'WP_DEBUG_DISPLAY' ) !== false ) {
            $config = (string) preg_replace(
                "/define\s*\(\s*['\"]WP_DEBUG_DISPLAY['\"]\s*,\s*true\s*\)/i",
                "define( 'WP_DEBUG_DISPLAY', false )",
                $config
            );
        } else {
            $config = (string) preg_replace(
                "/(define\s*\(\s*['\"]WP_DEBUG['\"]\s*,.*?\);)/i",
                "$1\ndefine( 'WP_DEBUG_DISPLAY', false );",
                $config
            );
        }

        if ( '' === $config || $config === $original ) {
            return array(
                'success' => false,
                'message' => __( 'Could not safely locate WP_DEBUG in wp-config.php. Please set define( \'WP_DEBUG_DISPLAY\', false ); manually.', 'healthspark' ),
            );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        if ( false === file_put_contents( $config_path, $config ) ) {
            return array(
                'success' => false,
                'message' => __( 'Failed to write wp-config.php. Please update it manually.', 'healthspark' ),
            );
        }

        return array(
            'success' => true,
            'message' => __( 'WP_DEBUG_DISPLAY has been set to false. Error messages are now hidden from visitors.', 'healthspark' ),
        );
    }

    /**
     * Fix: Enable comment cookie consent checkbox
     */
    private function fix_comment_consent() {
        update_option( 'show_comments_cookies_opt_in', 1 );

        return array(
            'success' => true,
            'message' => __( 'Comment cookie consent checkbox is now enabled on comment forms.', 'healthspark' ),
        );
    }

    /**
     * Fix: Clean up old spam and trash comments
     */
    private function fix_data_retention() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $deleted = $wpdb->query(
            "DELETE FROM {$wpdb->comments}
            WHERE comment_approved IN ('spam', 'trash')
            AND comment_date < DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );

        // Also clean orphaned comment meta
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query(
            "DELETE cm FROM {$wpdb->commentmeta} cm
            LEFT JOIN {$wpdb->comments} c ON cm.comment_id = c.comment_ID
            WHERE c.comment_ID IS NULL"
        );

        return array(
            'success' => true,
            'message' => sprintf(
                /* translators: %d: number of deleted comments. */
                __( 'Deleted %d old spam and trash comments and cleaned up orphaned data.', 'healthspark' ),
                (int) $deleted
            ),
            'fixed_count' => (int) $deleted,
        );
    }

    /**
     * Fix: Clean up post revisions (keep latest 5 per post)
     */
    private function fix_post_revisions() {
        global $wpdb;

        // Get all posts that have revisions
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $posts_with_revisions = $wpdb->get_col(
            "SELECT DISTINCT post_parent FROM {$wpdb->posts}
            WHERE post_type = 'revision' AND post_parent > 0"
        );

        $total_deleted = 0;

        foreach ( $posts_with_revisions as $parent_id ) {
            // Get revision IDs to keep (latest 5)
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $keep_ids = $wpdb->get_col( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts}
                WHERE post_type = 'revision' AND post_parent = %d
                ORDER BY post_date DESC LIMIT 5",
                $parent_id
            ) );

            if ( empty( $keep_ids ) ) {
                continue;
            }

            // Delete older revisions
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $all_revision_ids = $wpdb->get_col( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'revision' AND post_parent = %d ORDER BY post_date DESC",
                $parent_id
            ) );

            // Skip the first 5 (keep them), delete the rest.
            $to_delete = array_slice( $all_revision_ids, 5 );

            foreach ( $to_delete as $rev_id ) {
                wp_delete_post_revision( (int) $rev_id );
                $total_deleted++;
            }
        }

        return array(
            'success' => true,
            'message' => sprintf(
                /* translators: %d: number of deleted revisions. */
                __( 'Cleaned up %d old post revisions. Kept the latest 5 revisions per post.', 'healthspark' ),
                $total_deleted
            ),
            'fixed_count' => $total_deleted,
        );
    }

    /**
     * Fix: Set SEO-friendly permalinks
     */
    private function fix_permalinks() {
        global $wp_rewrite;

        update_option( 'permalink_structure', '/%postname%/' );
        $wp_rewrite->set_permalink_structure( '/%postname%/' );
        $wp_rewrite->flush_rules( true );

        return array(
            'success' => true,
            'message' => __( 'Permalink structure set to "Post name" (/%postname%/). This is the most SEO-friendly option.', 'healthspark' ),
        );
    }

    /**
     * Fix: Disable XML-RPC via reversible WordPress filter option (no unmanaged filesystem writes).
     */
    private function fix_xmlrpc() {
        update_option( 'healthspark_disable_xmlrpc', 1, false );
        add_filter( 'xmlrpc_enabled', '__return_false' );

        return array(
            'success' => true,
            'message' => __( 'XML-RPC has been disabled via WordPress filter. This protects against brute-force and amplification attacks.', 'healthspark' ),
        );
    }

    /**
     * Fix: Disable file editor in wp-config.php
     */
    private function fix_file_editor() {
        $config_path = $this->locate_wp_config();

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
        if ( ! file_exists( $config_path ) || ! is_writable( $config_path ) ) {
            return array(
                'success' => false,
                'message' => __( 'wp-config.php is not writable. Please add this line manually: define( \'DISALLOW_FILE_EDIT\', true );', 'healthspark' ),
            );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading wp-config.
        $config = file_get_contents( $config_path );

        if ( strpos( $config, 'DISALLOW_FILE_EDIT' ) !== false ) {
            return array(
                'success' => true,
                'message' => __( 'DISALLOW_FILE_EDIT is already defined in wp-config.php.', 'healthspark' ),
            );
        }

        // Add before "That's all, stop editing!" or before wp-settings.php require
        $markers = array(
            "/* That's all, stop editing!",
            "/** Absolute path to the WordPress directory",
            "require_once ABSPATH",
            "require_once(ABSPATH",
        );

        $inserted = false;
        foreach ( $markers as $marker ) {
            if ( strpos( $config, $marker ) !== false ) {
                $config = str_replace(
                    $marker,
                    "/** Disable file editing in admin (added by HealthSpark) */\ndefine( 'DISALLOW_FILE_EDIT', true );\n\n" . $marker,
                    $config
                );
                $inserted = true;
                break;
            }
        }

        if ( ! $inserted ) {
            return array(
                'success' => false,
                'message' => __( 'Could not find a safe insertion point in wp-config.php. Please add manually: define( \'DISALLOW_FILE_EDIT\', true );', 'healthspark' ),
            );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        file_put_contents( $config_path, $config );

        return array(
            'success' => true,
            'message' => __( 'File editor has been disabled. The built-in code editor in Appearance and Plugins is now blocked.', 'healthspark' ),
        );
    }

    /**
     * Fix: Create a privacy policy page
     */
    private function fix_privacy_policy() {
        // Check if already exists
        $existing = (int) get_option( 'wp_page_for_privacy_policy' );
        if ( $existing && 'publish' === get_post_status( $existing ) ) {
            return array(
                'success' => true,
                'message' => __( 'A privacy policy page already exists.', 'healthspark' ),
            );
        }

        // Use WordPress built-in privacy policy content if available
        if ( function_exists( 'wp_get_default_privacy_policy_content' ) ) {
            $content = wp_get_default_privacy_policy_content();
        } else {
            $content = '<p>' . __( 'This is your privacy policy page. Please review and customize it to reflect your actual data handling practices.', 'healthspark' ) . '</p>';
        }

        $page_id = wp_insert_post( array(
            'post_title'   => __( 'Privacy Policy', 'healthspark' ),
            'post_content' => $content,
            'post_status'  => 'draft',
            'post_type'    => 'page',
            'post_author'  => get_current_user_id(),
        ) );

        if ( is_wp_error( $page_id ) ) {
            return array(
                'success' => false,
                'message' => __( 'Could not create the privacy policy page.', 'healthspark' ),
            );
        }

        update_option( 'wp_page_for_privacy_policy', $page_id );

        return array(
            'success'    => true,
            'message'    => __( 'Privacy policy page created as a draft. Please review and publish it:', 'healthspark' ),
            'edit_url'   => esc_url_raw( (string) get_edit_post_link( $page_id, 'raw' ) ),
            'edit_label' => __( 'Edit page', 'healthspark' ),
        );
    }
}
