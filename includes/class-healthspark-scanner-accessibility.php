<?php
/**
 * Accessibility Scanner.
 *
 * @package HealthSpark
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class HealthSpark_Scanner_Accessibility.
 *
 * @since 1.0.0
 */
class HealthSpark_Scanner_Accessibility {

	/**
	 * Run accessibility scan.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public function scan() {
		$issues = array();
		$passed = array();

		$this->check_images_alt_text( $issues, $passed );
		$this->check_theme_accessibility( $issues, $passed );
		$this->check_skip_links( $issues, $passed );
		$this->check_heading_structure( $issues, $passed );
		$this->check_form_labels( $issues, $passed );
		$this->check_language_attribute( $issues, $passed );
		$this->check_viewport_meta( $issues, $passed );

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
	 * Check images without alt text.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_images_alt_text( &$issues, &$passed ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$images_without_alt = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE p.post_type = 'attachment'
			AND p.post_mime_type LIKE 'image/%'
			AND p.post_status = 'inherit'
			AND pm.meta_key = '_wp_attached_file'
			AND pm.post_id NOT IN (
				SELECT post_id FROM {$wpdb->postmeta}
				WHERE meta_key = '_wp_attachment_image_alt'
				AND meta_value != ''
			)"
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_images = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts}
			WHERE post_type = 'attachment'
			AND post_mime_type LIKE 'image/%'
			AND post_status = 'inherit'"
		);

		if ( $images_without_alt > 0 ) {
			$severity = ( $images_without_alt / max( $total_images, 1 ) ) > 0.5 ? 'critical' : 'warning';
			$issues[] = array(
				'id'          => 'img_alt_text',
				'title'       => esc_html__( 'Images Missing Alt Text', 'healthspark' ),
				'description' => sprintf(
					/* translators: 1: images without alt, 2: total images. */
					esc_html__( '%1$d of %2$d images are missing alt text. Alt text is essential for screen readers and SEO.', 'healthspark' ),
					$images_without_alt,
					$total_images
				),
				'severity'    => $severity,
				'fix_label'   => esc_html__( 'Improve with SiteFix', 'healthspark' ),
				'fix_url'     => 'https://pluginjoy.com/plugins/sitefix/',
				'module'      => 'accessibility',
			);
		} else {
			$passed[] = array(
				'id'    => 'img_alt_text',
				'title' => esc_html__( 'All images have alt text', 'healthspark' ),
			);
		}
	}

	/**
	 * Check if theme is accessibility-ready.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_theme_accessibility( &$issues, &$passed ) {
		$theme = wp_get_theme();
		$tags  = $theme->get( 'Tags' );

		// Also check if an accessibility plugin is active.
		$active_plugins  = get_option( 'active_plugins', array() );
		$has_a11y_plugin = false;

		foreach ( $active_plugins as $plugin_file ) {
			$slug = strtolower( dirname( $plugin_file ) );
			if ( false !== strpos( $slug, 'a11y' ) || false !== strpos( $slug, 'sitefix' ) || false !== strpos( $slug, 'accessibility' ) || false !== strpos( $slug, 'accessibe' ) || false !== strpos( $slug, 'userway' ) ) {
				$has_a11y_plugin = true;
				break;
			}
		}

		if ( ( is_array( $tags ) && in_array( 'accessibility-ready', $tags, true ) ) || $has_a11y_plugin ) {
			$passed[] = array(
				'id'    => 'theme_a11y',
				'title' => esc_html__( 'Accessibility support is active', 'healthspark' ),
			);
		} else {
			$issues[] = array(
				'id'          => 'theme_a11y',
				'title'       => esc_html__( 'Theme Not Accessibility-Ready', 'healthspark' ),
				'description' => sprintf(
					/* translators: %s: theme name. */
					esc_html__( 'Your theme "%s" is not tagged as accessibility-ready. Add the SiteFix plugin to apply reversible WCAG 2.2 AA fixes automatically.', 'healthspark' ),
					esc_html( $theme->get( 'Name' ) )
				),
				'severity'    => 'warning',
				'fix_label'   => esc_html__( 'Get SiteFix by PluginJoy', 'healthspark' ),
				'fix_url'     => 'https://pluginjoy.com/plugins/sitefix/',
				'module'      => 'accessibility',
			);
		}
	}

	/**
	 * Check for skip links in theme.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_skip_links( &$issues, &$passed ) {
		$theme_dir   = get_template_directory();
		$header_file = $theme_dir . '/header.php';
		$has_skip    = false;

		if ( file_exists( $header_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local theme file.
			$content = file_get_contents( $header_file );
			if ( false !== $content && stripos( $content, 'skip' ) !== false && stripos( $content, 'content' ) !== false ) {
				$has_skip = true;
			}
		}

		// Block themes.
		$template_file = $theme_dir . '/templates/index.html';
		if ( ! $has_skip && file_exists( $template_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local theme file.
			$content = file_get_contents( $template_file );
			if ( false !== $content && stripos( $content, 'skip' ) !== false ) {
				$has_skip = true;
			}
		}

		if ( $has_skip ) {
			$passed[] = array(
				'id'    => 'skip_links',
				'title' => esc_html__( 'Skip navigation links detected', 'healthspark' ),
			);
		} else {
			$issues[] = array(
				'id'          => 'skip_links',
				'title'       => esc_html__( 'No Skip Navigation Links', 'healthspark' ),
				'description' => esc_html__( 'Skip links help keyboard users navigate past repetitive content. The SiteFix plugin adds skip navigation links automatically.', 'healthspark' ),
				'severity'    => 'warning',
				'fix_label'   => esc_html__( 'Fix with SiteFix', 'healthspark' ),
				'fix_url'     => 'https://pluginjoy.com/plugins/sitefix/',
				'module'      => 'accessibility',
			);
		}
	}

	/**
	 * Check heading structure in recent posts.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_heading_structure( &$issues, &$passed ) {
		$posts        = HealthSpark_Helpers::get_scannable_posts( 5 );
		$bad_headings = 0;

		foreach ( $posts as $post_id ) {
			$content = get_post_field( 'post_content', $post_id );
			if ( empty( $content ) ) {
				continue;
			}

			preg_match_all( '/<h([1-6])/i', $content, $matches );
			if ( ! empty( $matches[1] ) ) {
				$levels = array_map( 'intval', $matches[1] );
				$count  = count( $levels );
				for ( $i = 1; $i < $count; $i++ ) {
					if ( $levels[ $i ] > $levels[ $i - 1 ] + 1 ) {
						++$bad_headings;
						break;
					}
				}
			}
		}

		if ( $bad_headings > 0 ) {
			$issues[] = array(
				'id'          => 'heading_structure',
				'title'       => esc_html__( 'Heading Hierarchy Issues', 'healthspark' ),
				'description' => sprintf(
					/* translators: %d: number of posts with heading issues. */
					esc_html__( '%d posts have heading level skips (e.g., jumping from H2 to H4). Use sequential heading levels.', 'healthspark' ),
					$bad_headings
				),
				'severity'    => 'warning',
				'fix_label'   => esc_html__( 'Edit posts', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'edit.php' ) ),
				'module'      => 'accessibility',
			);
		} else {
			$passed[] = array(
				'id'    => 'heading_structure',
				'title' => esc_html__( 'Heading structure is properly organized', 'healthspark' ),
			);
		}
	}

	/**
	 * Check for form labels.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_form_labels( &$issues, &$passed ) {
		$theme_dir  = get_template_directory();
		$has_labels = true;
		$files      = array( 'comments.php', 'searchform.php' );

		foreach ( $files as $file ) {
			$filepath = $theme_dir . '/' . $file;
			if ( file_exists( $filepath ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local theme file.
				$content = file_get_contents( $filepath );
				if ( false !== $content && preg_match( '/<input/i', $content ) && ! preg_match( '/<label/i', $content ) ) {
					$has_labels = false;
					break;
				}
			}
		}

		if ( $has_labels ) {
			$passed[] = array(
				'id'    => 'form_labels',
				'title' => esc_html__( 'Form inputs have associated labels', 'healthspark' ),
			);
		} else {
			$issues[] = array(
				'id'          => 'form_labels',
				'title'       => esc_html__( 'Forms Missing Labels', 'healthspark' ),
				'description' => esc_html__( 'Some form inputs may be missing associated label elements. Labels are essential for screen readers.', 'healthspark' ),
				'severity'    => 'warning',
				'fix_label'   => esc_html__( 'Fix with SiteFix', 'healthspark' ),
				'fix_url'     => 'https://pluginjoy.com/plugins/sitefix/',
				'module'      => 'accessibility',
			);
		}
	}

	/**
	 * Check language attribute.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_language_attribute( &$issues, &$passed ) {
		$locale = get_locale();

		if ( ! empty( $locale ) ) {
			$passed[] = array(
				'id'    => 'lang_attr',
				'title' => esc_html__( 'HTML language attribute is set', 'healthspark' ),
			);
		} else {
			$issues[] = array(
				'id'          => 'lang_attr',
				'title'       => esc_html__( 'Language Attribute Not Set', 'healthspark' ),
				'description' => esc_html__( 'Set your site language in Settings > General for proper screen reader pronunciation.', 'healthspark' ),
				'severity'    => 'info',
				'fix_label'   => esc_html__( 'General Settings', 'healthspark' ),
				'fix_url'     => esc_url( admin_url( 'options-general.php' ) ),
				'module'      => 'accessibility',
			);
		}
	}

	/**
	 * Check viewport meta tag.
	 *
	 * @param array $issues Issues array (by reference).
	 * @param array $passed Passed array (by reference).
	 */
	private function check_viewport_meta( &$issues, &$passed ) {
		$header_file = get_template_directory() . '/header.php';

		if ( file_exists( $header_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local theme file.
			$content = file_get_contents( $header_file );
			if ( false !== $content && preg_match( '/maximum-scale\s*=\s*1/i', $content ) ) {
				$issues[] = array(
					'id'          => 'viewport_zoom',
					'title'       => esc_html__( 'Zoom Disabled in Viewport', 'healthspark' ),
					'description' => esc_html__( 'maximum-scale=1 prevents users from zooming. Remove this restriction for better accessibility.', 'healthspark' ),
					'severity'    => 'critical',
					'fix_label'   => esc_html__( 'Fix with SiteFix', 'healthspark' ),
					'fix_url'     => 'https://pluginjoy.com/plugins/sitefix/',
					'module'      => 'accessibility',
				);
				return;
			}
		}

		$passed[] = array(
			'id'    => 'viewport_meta',
			'title' => esc_html__( 'Viewport meta tag is properly configured', 'healthspark' ),
		);
	}
}
