<?php
/**
 * HealthSpark Helpers
 *
 * @package HealthSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HealthSpark_Helpers {

    /**
     * Calculate overall score from module results
     */
    public static function calculate_overall_score( $results ) {
        if ( empty( $results ) ) {
            return 0;
        }

        $total = 0;
        $count = 0;

        foreach ( $results as $module => $data ) {
            if ( isset( $data['score'] ) ) {
                $total += (int) $data['score'];
                $count++;
            }
        }

        return $count > 0 ? round( $total / $count ) : 0;
    }

    /**
     * Get score color class
     */
    public static function get_score_class( $score ) {
        if ( $score >= 80 ) {
            return 'healthspark-score--good';
        } elseif ( $score >= 50 ) {
            return 'healthspark-score--warning';
        }
        return 'healthspark-score--critical';
    }

    /**
     * Get score label
     */
    public static function get_score_label( $score ) {
        if ( $score >= 80 ) {
            return __( 'Good', 'healthspark' );
        } elseif ( $score >= 50 ) {
            return __( 'Fair', 'healthspark' );
        }
        return __( 'Poor', 'healthspark' );
    }

    /**
     * Get score icon
     */
    public static function get_score_icon( $score ) {
        if ( $score >= 80 ) {
            return 'dashicons-yes-alt';
        } elseif ( $score >= 50 ) {
            return 'dashicons-warning';
        }
        return 'dashicons-dismiss';
    }

    /**
     * Get total issues count
     */
    public static function get_total_issues( $results ) {
        $total = 0;
        foreach ( $results as $module => $data ) {
            if ( isset( $data['issues'] ) && is_array( $data['issues'] ) ) {
                $total += count( $data['issues'] );
            }
        }
        return $total;
    }

    /**
     * Get critical issues count
     */
    public static function get_critical_issues( $results ) {
        $total = 0;
        foreach ( $results as $module => $data ) {
            if ( isset( $data['issues'] ) && is_array( $data['issues'] ) ) {
                foreach ( $data['issues'] as $issue ) {
                    if ( isset( $issue['severity'] ) && 'critical' === $issue['severity'] ) {
                        $total++;
                    }
                }
            }
        }
        return $total;
    }

    /**
     * Format timestamp safely without deprecated current_time('timestamp').
     */
    public static function format_scan_time( $timestamp ) {
        if ( empty( $timestamp ) ) {
            return __( 'Never', 'healthspark' );
        }
        $settings = get_option( 'healthspark_settings', array() );
        $scan_ts  = ! empty( $settings['last_scan_ts'] ) ? (int) $settings['last_scan_ts'] : (int) mysql2date( 'U', (string) $timestamp );
        if ( $scan_ts <= 0 ) {
            return __( 'Recently', 'healthspark' );
        }
        return sprintf(
            /* translators: %s: human-readable time difference */
            __( '%s ago', 'healthspark' ),
            human_time_diff( $scan_ts, time() )
        );
    }

    /**
     * Get published posts IDs (filterable so HealthSpark Pro can scan unlimited pages).
     */
    public static function get_scannable_posts( $limit = 5 ) {
        $limit = (int) apply_filters( 'healthspark_scan_page_limit', $limit );
        return get_posts( array(
            'post_type'      => array( 'post', 'page' ),
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'fields'         => 'ids',
        ) );
    }

    /**
     * Check if HealthSpark Pro is active.
     */
    public static function is_pro() {
        return defined( 'HEALTHSPARK_PRO_VERSION' )
            || defined( 'HSP_VERSION' )
            || defined( 'HS_PRO_VERSION' );
    }

    /**
     * Get module icon SVG
     */
    public static function get_module_icon( $module ) {
        $icons = array(
            'accessibility' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="4" r="1"/><path d="M7 8h10"/><path d="M12 8v8"/><path d="M9 20l3-4 3 4"/></svg>',
            'performance'   => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>',
            'security'      => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
            'seo'           => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/><path d="M11 8v6"/><path d="M8 11h6"/></svg>',
            'compliance'    => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>',
        );
        return isset( $icons[ $module ] ) ? $icons[ $module ] : '';
    }

    /**
     * Return SVG icon escaped via wp_kses with allowed SVG attributes.
     * Use this in place of echo for module icons (escape late).
     */
    public static function svg_kses_allowed() {
        return array(
            'svg'      => array( 'xmlns' => true, 'width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ),
            'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true ),
            'path'     => array( 'd' => true ),
            'polyline' => array( 'points' => true ),
            'rect'     => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ),
            'line'     => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
        );
    }

    public static function kses_svg_icon( $module ) {
        return wp_kses( self::get_module_icon( $module ), self::svg_kses_allowed() );
    }

    /**
     * Get module color
     */
    public static function get_module_color( $module ) {
        $colors = array(
            'accessibility' => '#6366f1',
            'performance'   => '#f59e0b',
            'security'      => '#10b981',
            'seo'           => '#3b82f6',
            'compliance'    => '#8b5cf6',
        );
        return isset( $colors[ $module ] ) ? $colors[ $module ] : '#64748b';
    }

    /**
     * Get module label
     */
    public static function get_module_label( $module ) {
        $labels = array(
            'accessibility' => __( 'Accessibility', 'healthspark' ),
            'performance'   => __( 'Performance', 'healthspark' ),
            'security'      => __( 'Security', 'healthspark' ),
            'seo'           => __( 'SEO Health', 'healthspark' ),
            'compliance'    => __( 'Privacy & GDPR', 'healthspark' ),
        );
        return isset( $labels[ $module ] ) ? $labels[ $module ] : ucfirst( $module );
    }
}
