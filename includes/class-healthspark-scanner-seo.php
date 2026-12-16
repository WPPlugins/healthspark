<?php
/**
 * SEO Scanner.
 *
 * @package HealthSpark
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class HealthSpark_Scanner_SEO.
 *
 * @since 1.0.0
 */
class HealthSpark_Scanner_SEO {

	/**
	 * Known SEO plugin basenames (exact match).
	 *
	 * @var array
	 */
	private $seo_plugins = array(
		'wordpress-seo/wp-seo.php',
		'wordpress-seo-premium/wp-seo-premium.php',
		'seo-by-rank-math/rank-math.php',
		'all-in-one-seo-pack/all_in_one_seo_pack.php',
		'all-in-one-seo-pack-pro/all_in_one_seo_pack.php',
		'autodescription/autodescription.php',
		'the-seo-framework/the-seo-framework.php',
		'slim-seo/slim-seo.php',
		'squirrly-seo/squirrly.php',
		'smartcrawl-wpmu-dev/wpmu-dev-seo.php',
		'wp-seopress/seopress.php',
		'seopress/seopress.php',
		'clarity-seo/clarity-seo.php',
	);

	/**
	 * Fuzzy slug keywords that indicate an SEO plugin.
	 *
	 * @var array
	 */
	private $seo_slug_keywords = array(
		'seo',
		'rank-math',
		'yoast',
		'autodescription',
		'smartcrawl',
		'flavor',
		'flavour',
		'jetveo',
		'clarity',
		'flavor-seo',
		'flavorseo',
		'jetveo-seo',
		'jetveo-clarity',
		'flavor-jetveo',
	);

	/**
	 * Known SEO meta keys stored in postmeta.
	 *
	 * @var array
	 */
	private $seo_meta_keys = array(
		'_yoast_wpseo_title',
		'_yoast_wpseo_metadesc',
		'_clarity_seo_meta_title',
		'_clarity_seo_meta_description',
		'rank_math_title',
		'rank_math_description',
		'_aioseo_title',
		'_aioseo_description',
		'_seopress_titles_title',
		'_seopress_titles_desc',
		'_flavor_seo_title',
		'_flavor_seo_description',
		'_flavor_seo_meta_title',
		'_flavor_seo_meta_description',
		'_jetveo_seo_title',
		'_jetveo_seo_description',
		'_jetveo_clarity_title',
		'_jetveo_clarity_description',
		'_flavor_jetveo_title',
		'_flavor_jetveo_description',
	);

	/**
	 * Run SEO scan.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public function scan() {
		$issues = array();
		$passed = array();

		$this->check_search_visibility( $issues, $passed );
		$this->check_seo_plugin( $issues, $passed );
		$this->check_sitemap( $issues, $passed );
		$this->check_permalink_structure( $issues, $passed );
		$this->check_missing_meta_descriptions( $issues, $passed );
		$this->check_missing_titles( $issues, $passed );
		$this->check_thin_content( $issues, $passed );

		$total = count( $issues ) + count( $passed );
		$score = $total > 0 ? round( ( count( $passed ) / $total ) * 100 ) : 100;

		return array(
			'score'   => $score,
			'issues'  => $issues,
			'passed'  => $passed,
			'summary' => sprintf(
				/* translators: 1: passed count, 2: total count. */
				esc_html__( '%1$d of %2$d checks passed', 'healthspark' ),
				count( $passed ),
				$total
			),
		);
	}

	/**
	 * Check if search engines are blocked.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_search_visibility( &$issues, &$passed ) {
		if ( '0' === get_option( 'blog_public' ) ) {
			$issues[] = array(
				'id'          => 'search_visibility',
				'title'       => esc_html__( 'Search Engines Are Blocked!', 'healthspark' ),
				'description' => esc_html__( 'Your site is set to discourage search engines from indexing. It will not appear in search results.', 'healthspark' ),
				'severity'    => 'critical',
				'fix_label'   => esc_html__( 'Fix in Settings', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'options-reading.php' ) ),
				'module'      => 'seo',
			);
		} else {
			$passed[] = array(
				'id'    => 'search_visibility',
				'title' => esc_html__( 'Search engines can index your site', 'healthspark' ),
			);
		}
	}

	/**
	 * Check if any SEO plugin is active using three-layer detection:
	 * 1. Exact basename match
	 * 2. Fuzzy slug keyword match
	 * 3. SEO meta key detection in database
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_seo_plugin( &$issues, &$passed ) {
		$active_plugins = get_option( 'active_plugins', array() );
		$has_seo        = false;

		// Layer 1: Exact basename match.
		foreach ( $this->seo_plugins as $plugin ) {
			if ( in_array( $plugin, $active_plugins, true ) ) {
				$has_seo = true;
				break;
			}
		}

		// Layer 2: Fuzzy slug match — catches Clarity SEO, Flavor SEO, etc.
		if ( ! $has_seo ) {
			foreach ( $active_plugins as $plugin_file ) {
				$slug = strtolower( dirname( $plugin_file ) );
				foreach ( $this->seo_slug_keywords as $keyword ) {
					if ( false !== strpos( $slug, $keyword ) ) {
						$has_seo = true;
						break 2;
					}
				}
			}
		}

		// Layer 3: Check for SEO meta keys in the database.
		if ( ! $has_seo ) {
			$sample_posts = HealthSpark_Helpers::get_scannable_posts( 3 );

			foreach ( $sample_posts as $post_id ) {
				foreach ( $this->seo_meta_keys as $meta_key ) {
					if ( '' !== (string) get_post_meta( $post_id, $meta_key, true ) ) {
						$has_seo = true;
						break 2;
					}
				}
			}
		}

		if ( $has_seo ) {
			$passed[] = array(
				'id'    => 'seo_plugin',
				'title' => esc_html__( 'SEO plugin is active', 'healthspark' ),
			);
		} else {
			$issues[] = array(
				'id'          => 'seo_plugin',
				'title'       => esc_html__( 'No SEO Plugin Detected', 'healthspark' ),
				'description' => esc_html__( 'An SEO plugin helps optimize meta tags, sitemaps, and structured data. Install one to improve your rankings.', 'healthspark' ),
				'severity'    => 'warning',
				'fix_label'   => esc_html__( 'Browse SEO plugins', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'plugin-install.php?s=seo&tab=search&type=tag' ) ),
				'module'      => 'seo',
			);
		}
	}

	/**
	 * Check for XML sitemap.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_sitemap( &$issues, &$passed ) {
		if ( function_exists( 'wp_sitemaps_get_server' ) ) {
			$passed[] = array(
				'id'    => 'sitemap',
				'title' => esc_html__( 'XML sitemap is available', 'healthspark' ),
			);
		} else {
			$issues[] = array(
				'id'          => 'sitemap',
				'title'       => esc_html__( 'No XML Sitemap Found', 'healthspark' ),
				'description' => esc_html__( 'A sitemap helps search engines discover and index your content.', 'healthspark' ),
				'severity'    => 'warning',
				'fix_label'   => esc_html__( 'Browse SEO plugins', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'plugin-install.php?s=xml+sitemap&tab=search&type=tag' ) ),
				'module'      => 'seo',
			);
		}
	}

	/**
	 * Check permalink structure.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_permalink_structure( &$issues, &$passed ) {
		if ( empty( get_option( 'permalink_structure' ) ) ) {
			$issues[] = array(
				'id'          => 'permalinks',
				'title'       => esc_html__( 'Using Plain Permalinks', 'healthspark' ),
				'description' => esc_html__( 'Use a descriptive structure like "Post name" for better SEO.', 'healthspark' ),
				'severity'    => 'critical',
				'fix_label'   => esc_html__( 'Fix in Settings', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'options-permalink.php' ) ),
				'module'      => 'seo',
			);
		} else {
			$passed[] = array(
				'id'    => 'permalinks',
				'title' => esc_html__( 'SEO-friendly permalink structure is active', 'healthspark' ),
			);
		}
	}

	/**
	 * Check for missing meta descriptions.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_missing_meta_descriptions( &$issues, &$passed ) {
		$posts   = HealthSpark_Helpers::get_scannable_posts( 5 );
		$missing = 0;

		$desc_keys = array(
			'_clarity_seo_meta_description',
			'_yoast_wpseo_metadesc',
			'rank_math_description',
			'_aioseo_description',
			'_seopress_titles_desc',
			'_flavor_seo_description',
			'_flavor_seo_meta_description',
			'_jetveo_seo_description',
			'_jetveo_clarity_description',
			'_flavor_jetveo_description',
		);

		foreach ( $posts as $post_id ) {
			$has_desc = false;

			foreach ( $desc_keys as $key ) {
				if ( ! empty( get_post_meta( $post_id, $key, true ) ) ) {
					$has_desc = true;
					break;
				}
			}

			if ( ! $has_desc && empty( get_post_field( 'post_excerpt', $post_id ) ) ) {
				++$missing;
			}
		}

		if ( $missing > 0 ) {
			$issues[] = array(
				'id'          => 'meta_descriptions',
				'title'       => esc_html__( 'Posts Missing Meta Descriptions', 'healthspark' ),
				'description' => sprintf(
					/* translators: %d: number of posts missing descriptions. */
					esc_html__( '%d of your recent posts have no meta description or excerpt.', 'healthspark' ),
					$missing
				),
				'severity'    => 'warning',
				'fix_label'   => esc_html__( 'Edit posts', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'edit.php' ) ),
				'module'      => 'seo',
			);
		} else {
			$passed[] = array(
				'id'    => 'meta_descriptions',
				'title' => esc_html__( 'Recent posts have meta descriptions', 'healthspark' ),
			);
		}
	}

	/**
	 * Check for posts without titles.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_missing_titles( &$issues, &$passed ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts}
			WHERE post_status = 'publish'
			AND post_type IN ('post', 'page')
			AND (post_title = '' OR post_title IS NULL)"
		);

		if ( $count > 0 ) {
			$issues[] = array(
				'id'          => 'missing_titles',
				'title'       => esc_html__( 'Published Posts Without Titles', 'healthspark' ),
				'description' => sprintf(
					/* translators: %d: number of posts without titles. */
					esc_html__( '%d published posts/pages have no title.', 'healthspark' ),
					$count
				),
				'severity'    => 'warning',
				'fix_label'   => esc_html__( 'Edit posts', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'edit.php' ) ),
				'module'      => 'seo',
			);
		} else {
			$passed[] = array(
				'id'    => 'missing_titles',
				'title' => esc_html__( 'All published content has titles', 'healthspark' ),
			);
		}
	}

	/**
	 * Check for thin content.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_thin_content( &$issues, &$passed ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts}
			WHERE post_status = 'publish'
			AND post_type IN ('post', 'page')
			AND LENGTH(post_content) < 200"
		);

		if ( $count > 3 ) {
			$issues[] = array(
				'id'          => 'thin_content',
				'title'       => esc_html__( 'Thin Content Detected', 'healthspark' ),
				'description' => sprintf(
					/* translators: %d: number of thin content posts. */
					esc_html__( '%d published posts/pages have very little content.', 'healthspark' ),
					$count
				),
				'severity'    => 'info',
				'fix_label'   => esc_html__( 'Edit posts', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'edit.php' ) ),
				'module'      => 'seo',
			);
		} else {
			$passed[] = array(
				'id'    => 'thin_content',
				'title' => esc_html__( 'Content length is generally adequate', 'healthspark' ),
			);
		}
	}
}
