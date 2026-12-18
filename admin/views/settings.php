<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$healthspark_settings    = get_option( 'healthspark_settings', array() );
$healthspark_mods        = isset( $healthspark_settings['modules_enabled'] ) && is_array( $healthspark_settings['modules_enabled'] ) ? $healthspark_settings['modules_enabled'] : array();
$healthspark_all_modules = array( 'accessibility', 'performance', 'security', 'seo', 'compliance' );
$healthspark_weekly_scan = isset( $healthspark_settings['weekly_scan'] ) ? (bool) $healthspark_settings['weekly_scan'] : (bool) wp_next_scheduled( 'healthspark_scheduled_scan' );
$healthspark_next_scan   = wp_next_scheduled( 'healthspark_scheduled_scan' );
$healthspark_is_pro      = HealthSpark_Helpers::is_pro();
?>

<div class="healthspark-wrap">
	<div class="healthspark-header">
		<div class="healthspark-header__left">
			<div class="healthspark-logo">
				<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
				<h1><?php esc_html_e( 'Settings', 'healthspark' ); ?></h1>
			</div>
		</div>
		<div class="healthspark-header__right">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=healthspark' ) ); ?>" class="healthspark-btn">
				&larr; <?php esc_html_e( 'Back to Dashboard', 'healthspark' ); ?>
			</a>
		</div>
	</div>

	<form method="post" class="healthspark-settings-form">
		<?php wp_nonce_field( 'healthspark_settings_nonce' ); ?>

		<div class="healthspark-settings-grid">
			<div class="healthspark-settings-col">
				<div class="healthspark-settings-section">
					<h2><?php esc_html_e( 'Scan Modules', 'healthspark' ); ?></h2>
					<p class="healthspark-settings-desc"><?php esc_html_e( 'Enable or disable individual scan modules.', 'healthspark' ); ?></p>

					<div class="healthspark-settings-modules">
						<?php foreach ( $healthspark_all_modules as $healthspark_mod ) :
							$healthspark_enabled = isset( $healthspark_mods[ $healthspark_mod ] ) ? (bool) $healthspark_mods[ $healthspark_mod ] : true;
							$healthspark_color   = HealthSpark_Helpers::get_module_color( $healthspark_mod );
						?>
						<label class="healthspark-settings-toggle">
							<input type="checkbox" name="module_<?php echo esc_attr( $healthspark_mod ); ?>" value="1" <?php checked( $healthspark_enabled ); ?>>
							<span class="healthspark-settings-toggle__slider"></span>
							<span class="healthspark-settings-toggle__icon" style="color: <?php echo esc_attr( $healthspark_color ); ?>">
								<?php echo wp_kses( HealthSpark_Helpers::get_module_icon( $healthspark_mod ), HealthSpark_Helpers::svg_kses_allowed() ); ?>
							</span>
							<span class="healthspark-settings-toggle__label"><?php echo esc_html( HealthSpark_Helpers::get_module_label( $healthspark_mod ) ); ?></span>
						</label>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="healthspark-settings-actions">
					<button type="submit" name="healthspark_save_settings" class="healthspark-btn healthspark-btn--primary">
						<?php esc_html_e( 'Save Settings', 'healthspark' ); ?>
					</button>
				</div>
			</div>

			<div class="healthspark-settings-col">
				<div class="healthspark-settings-section">
					<h2><?php esc_html_e( 'Scheduled Background Scans', 'healthspark' ); ?></h2>
					<p class="healthspark-settings-desc"><?php esc_html_e( 'Run automatic weekly site health checkups in the background via WP-Cron with zero frontend overhead.', 'healthspark' ); ?></p>

					<label class="healthspark-settings-toggle">
						<input type="checkbox" name="weekly_scan" value="1" <?php checked( $healthspark_weekly_scan ); ?>>
						<span class="healthspark-settings-toggle__slider"></span>
						<span class="healthspark-settings-toggle__label"><?php esc_html_e( 'Enable weekly automatic background scan', 'healthspark' ); ?></span>
					</label>

					<?php if ( $healthspark_next_scan ) : ?>
						<p class="healthspark-settings-desc" style="margin: 12px 0 0;">
							<?php
							printf(
								/* translators: %s: formatted date and time of next scheduled scan. */
								esc_html__( 'Next scheduled scan: %s', 'healthspark' ),
								esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $healthspark_next_scan ) )
							);
							?>
						</p>
					<?php endif; ?>
				</div>

				<?php if ( $healthspark_is_pro ) : ?>
					<div class="healthspark-settings-section">
						<h2><?php esc_html_e( 'Email Reports', 'healthspark' ); ?></h2>
						<p class="healthspark-settings-desc"><?php esc_html_e( 'Receive scan reports by email after each scheduled scan.', 'healthspark' ); ?></p>

						<label class="healthspark-settings-toggle">
							<input type="checkbox" name="email_reports" value="1" <?php checked( ! empty( $healthspark_settings['email_reports'] ) ); ?>>
							<span class="healthspark-settings-toggle__slider"></span>
							<span class="healthspark-settings-toggle__label"><?php esc_html_e( 'Enable email reports', 'healthspark' ); ?></span>
						</label>

						<div class="healthspark-settings-field">
							<label for="healthspark-report-email"><?php esc_html_e( 'Report email address', 'healthspark' ); ?></label>
							<input type="email" id="healthspark-report-email" name="report_email" value="<?php echo esc_attr( $healthspark_settings['report_email'] ?? get_option( 'admin_email' ) ); ?>">
						</div>

						<?php
						/**
						 * Extension hook for HealthSpark Pro settings fields.
						 *
						 * @since 1.1.0
						 * @param array $healthspark_settings Current settings.
						 */
						do_action( 'healthspark_settings_after_modules', $healthspark_settings );
						?>
					</div>
				<?php else : ?>
					<div class="healthspark-settings-section">
						<h2><?php esc_html_e( 'Email Reports', 'healthspark' ); ?> <span class="healthspark-pro-badge"><?php esc_html_e( 'Pro', 'healthspark' ); ?></span></h2>
						<p class="healthspark-settings-desc"><?php esc_html_e( 'Receive scan reports and score-drop alerts by email after each scheduled scan.', 'healthspark' ); ?></p>

						<label class="healthspark-settings-toggle" style="opacity: 0.5; pointer-events: none;">
							<input type="checkbox" name="email_reports" value="1" disabled>
							<span class="healthspark-settings-toggle__slider"></span>
							<span class="healthspark-settings-toggle__label"><?php esc_html_e( 'Enable email reports', 'healthspark' ); ?></span>
						</label>

						<div class="healthspark-settings-field" style="opacity: 0.5;">
							<label><?php esc_html_e( 'Report email address', 'healthspark' ); ?></label>
							<input type="email" name="report_email" value="<?php echo esc_attr( $healthspark_settings['report_email'] ?? get_option( 'admin_email' ) ); ?>" disabled>
						</div>

						<a href="<?php echo esc_url( HEALTHSPARK_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer" class="healthspark-btn healthspark-btn--pro" style="margin-top: 12px;">
							&#9889; <?php esc_html_e( 'Unlock with HealthSpark Pro', 'healthspark' ); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</form>
</div>
