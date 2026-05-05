<?php
/**
 * Performance Scanner
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HealthSpark_Scanner_Performance {

    /**
     * Run performance scan
     */
    public function scan() {
        $issues = array();
        $passed = array();

        $this->check_large_images( $issues, $passed );
        $this->check_caching( $issues, $passed );
        $this->check_gzip_compression( $issues, $passed );
        $this->check_active_plugins_count( $issues, $passed );
        $this->check_post_revisions( $issues, $passed );
        $this->check_heartbeat_api( $issues, $passed );
        $this->check_php_version( $issues, $passed );
        $this->check_object_cache( $issues, $passed );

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
     * Check for oversized images
     */
    private function check_large_images( &$issues, &$passed ) {
        $upload_dir  = wp_upload_dir();
        $attachments = get_posts( array(
            'post_type'      => 'attachment',
            'post_mime_type' => 'image',
            'posts_per_page' => 50,
            'post_status'    => 'inherit',
            'fields'         => 'ids',
        ) );

        $large_files = array();

        foreach ( $attachments as $id ) {
            $file = get_attached_file( $id );
            if ( $file && file_exists( $file ) ) {
                $size = filesize( $file );
                if ( $size > 500000 ) {
                    $large_files[] = array(
                        'name' => basename( $file ),
                        'size' => size_format( $size, 1 ),
                        'id'   => $id,
                    );
                }
            }
            if ( count( $large_files ) >= 5 ) {
                break; // Show max 5 in free version.
            }
        }

        $large_count = count( $large_files );

        if ( $large_count > 0 ) {
            $file_list = array();
            foreach ( $large_files as $lf ) {
                $file_list[] = $lf['name'] . ' (' . $lf['size'] . ')';
            }
            $description = sprintf(
                /* translators: 1: number of large images, 2: comma-separated file list. */
                __( '%1$d images are larger than 500KB: %2$s. Compress or resize them to improve page load times.', 'healthspark' ),
                $large_count,
                implode( ', ', $file_list )
            );

            $issues[] = array(
                'id'          => 'large_images',
                'title'       => __( 'Oversized Images Detected', 'healthspark' ),
                'description' => $description,
                'severity'    => $large_count > 10 ? 'critical' : 'warning',
                'fix_label'   => __( 'View Media Library', 'healthspark' ),
                'fix_url'     => admin_url( 'upload.php?mode=list' ),
                'module'      => 'performance',
            );
        } else {
            $passed[] = array(
                'id'    => 'large_images',
                'title' => __( 'Images are properly optimized', 'healthspark' ),
            );
        }
    }

    /**
     * Check if page caching is active
     */
    private function check_caching( &$issues, &$passed ) {
        $caching_plugins = array(
            'wp-super-cache/wp-cache.php',
            'w3-total-cache/w3-total-cache.php',
            'wp-fastest-cache/wpFastestCache.php',
            'litespeed-cache/litespeed-cache.php',
            'wp-optimize/wp-optimize.php',
            'breeze/breeze.php',
            'cache-enabler/cache-enabler.php',
            'sg-cachepress/sg-cachepress.php',
            'nitropack/main.php',
            'powered-cache/powered-cache.php',
            'hummingbird-performance/wp-hummingbird.php',
            'wp-rocket/wp-rocket.php',
        );

        $has_caching = false;
        $active_plugins = get_option( 'active_plugins', array() );

        foreach ( $caching_plugins as $plugin ) {
            if ( in_array( $plugin, $active_plugins, true ) ) {
                $has_caching = true;
                break;
            }
        }

        // Also check for server-level caching
        if ( ! $has_caching && defined( 'WP_CACHE' ) && WP_CACHE ) {
            $has_caching = true;
        }

        if ( $has_caching ) {
            $passed[] = array(
                'id'    => 'page_caching',
                'title' => __( 'Page caching is active', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'page_caching',
                'title'       => __( 'No Page Caching Detected', 'healthspark' ),
                'description' => __( 'Page caching dramatically improves load times. Install a caching plugin for better performance.', 'healthspark' ),
                'severity'    => 'critical',
                'fix_label'   => __( 'Install a caching plugin', 'healthspark' ),
                'fix_url'     => admin_url( 'plugin-install.php?s=caching&tab=search&type=tag' ),
                'module'      => 'performance',
            );
        }
    }

    /**
     * Check for Gzip compression
     */
    private function check_gzip_compression( &$issues, &$passed ) {
        if ( function_exists( 'ob_gzhandler' ) || ini_get( 'zlib.output_compression' ) ) {
            $passed[] = array(
                'id'    => 'gzip',
                'title' => __( 'Gzip compression is available', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'gzip',
                'title'       => __( 'Gzip Compression Not Available', 'healthspark' ),
                'description' => __( 'Enable Gzip compression on your server to reduce file sizes and improve load times.', 'healthspark' ),
                'severity'    => 'warning',
                'fix_label'   => __( 'Install a performance plugin', 'healthspark' ),
                'fix_url'     => admin_url( 'plugin-install.php?s=gzip+compression&tab=search&type=tag' ),
                'module'      => 'performance',
            );
        }
    }

    /**
     * Check active plugins count
     */
    private function check_active_plugins_count( &$issues, &$passed ) {
        $active_count = count( get_option( 'active_plugins', array() ) );

        if ( $active_count > 25 ) {
            $issues[] = array(
                'id'          => 'plugin_count',
                'title'       => __( 'Too Many Active Plugins', 'healthspark' ),
                'description' => sprintf(
                    /* translators: %d: count of items. */
                    __( 'You have %d active plugins. Consider deactivating unused plugins to improve performance.', 'healthspark' ),
                    $active_count
                ),
                'severity'    => 'warning',
                'fix_label'   => __( 'Manage plugins', 'healthspark' ),
                'fix_url'     => admin_url( 'plugins.php' ),
                'module'      => 'performance',
            );
        } else {
            $passed[] = array(
                'id'    => 'plugin_count',
                /* translators: %d: count of items. */
                'title' => sprintf( __( 'Active plugin count is reasonable (%d)', 'healthspark' ), $active_count ),
            );
        }
    }

    /**
     * Check post revisions
     */
    private function check_post_revisions( &$issues, &$passed ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $revision_count = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'"
        );

        if ( (int) $revision_count > 500 ) {
            $issues[] = array(
                'id'          => 'post_revisions',
                'title'       => __( 'Excessive Post Revisions', 'healthspark' ),
                'description' => sprintf(
                    /* translators: %s: variable string value. */
                    __( '%s post revisions are stored in your database. Consider limiting or cleaning revisions to keep your database lean.', 'healthspark' ),
                    number_format( $revision_count )
                ),
                'severity'    => 'info',
                'fix_label'   => __( 'View posts', 'healthspark' ),
                'fix_url'     => admin_url( 'edit.php' ),
                'module'      => 'performance',
            );
        } else {
            $passed[] = array(
                'id'    => 'post_revisions',
                'title' => __( 'Post revision count is under control', 'healthspark' ),
            );
        }
    }

    /**
     * Check Heartbeat API
     */
    private function check_heartbeat_api( &$issues, &$passed ) {
        // Heartbeat is active by default, just inform
        $passed[] = array(
            'id'    => 'heartbeat',
            'title' => __( 'Heartbeat API is running (default behavior)', 'healthspark' ),
        );
    }

    /**
     * Check PHP version
     */
    private function check_php_version( &$issues, &$passed ) {
        $php_version = phpversion();

        if ( version_compare( $php_version, '8.0', '>=' ) ) {
            $passed[] = array(
                'id'    => 'php_version',
                /* translators: %s: variable string value. */
                'title' => sprintf( __( 'PHP version is up to date (%s)', 'healthspark' ), $php_version ),
            );
        } elseif ( version_compare( $php_version, '7.4', '>=' ) ) {
            $issues[] = array(
                'id'          => 'php_version',
                'title'       => __( 'PHP Version Could Be Newer', 'healthspark' ),
                'description' => sprintf(
                    /* translators: %s: variable string value. */
                    __( 'You are running PHP %s. Upgrading to PHP 8.0+ can improve performance by up to 30%%.', 'healthspark' ),
                    $php_version
                ),
                'severity'    => 'info',
                'fix_label'   => __( 'About PHP updates', 'healthspark' ),
                'fix_url'     => admin_url( 'site-health.php' ),
                'module'      => 'performance',
            );
        } else {
            $issues[] = array(
                'id'          => 'php_version',
                'title'       => __( 'PHP Version Is Outdated', 'healthspark' ),
                'description' => sprintf(
                    /* translators: %s: variable string value. */
                    __( 'You are running PHP %s which is no longer supported. Upgrade to PHP 8.0+ for security and performance.', 'healthspark' ),
                    $php_version
                ),
                'severity'    => 'critical',
                'fix_label'   => __( 'View Site Health', 'healthspark' ),
                'fix_url'     => admin_url( 'site-health.php' ),
                'module'      => 'performance',
            );
        }
    }

    /**
     * Check for persistent object cache
     */
    private function check_object_cache( &$issues, &$passed ) {
        if ( wp_using_ext_object_cache() ) {
            $passed[] = array(
                'id'    => 'object_cache',
                'title' => __( 'Persistent object cache is active', 'healthspark' ),
            );
        } else {
            $issues[] = array(
                'id'          => 'object_cache',
                'title'       => __( 'No Persistent Object Cache', 'healthspark' ),
                'description' => __( 'A persistent object cache (Redis/Memcached) can significantly reduce database queries and improve performance.', 'healthspark' ),
                'severity'    => 'info',
                'fix_label'   => __( 'Browse caching plugins', 'healthspark' ),
                'fix_url'     => admin_url( 'plugin-install.php?s=object+cache&tab=search&type=tag' ),
                'module'      => 'performance',
            );
        }
    }
}
