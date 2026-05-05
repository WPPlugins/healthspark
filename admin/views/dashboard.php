<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$healthspark_overall_score   = HealthSpark_Helpers::calculate_overall_score( $results );
$healthspark_score_class     = HealthSpark_Helpers::get_score_class( $healthspark_overall_score );
$healthspark_score_label     = HealthSpark_Helpers::get_score_label( $healthspark_overall_score );
$healthspark_total_issues    = HealthSpark_Helpers::get_total_issues( $results );
$healthspark_critical_issues = HealthSpark_Helpers::get_critical_issues( $results );
$healthspark_has_results     = ! empty( $results );
$healthspark_modules         = array( 'accessibility', 'performance', 'security', 'seo', 'compliance' );
?>

<div class="healthspark-wrap">

    <!-- Header -->
    <div class="healthspark-header">
        <div class="healthspark-header__left">
            <div class="healthspark-logo">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                <h1><?php esc_html_e( 'HealthSpark', 'healthspark' ); ?></h1>
            </div>
            <span class="healthspark-version">v<?php echo esc_html( HEALTHSPARK_VERSION ); ?></span>
        </div>
        <div class="healthspark-header__right">
            <?php if ( $healthspark_has_results ) : ?>
                <span class="healthspark-last-scan">
                    <?php
                    printf(
                        /* translators: %s: human-readable time since last scan. */
                        esc_html__( 'Last scan: %s', 'healthspark' ),
                        esc_html( HealthSpark_Helpers::format_scan_time( $last_scan ) )
                    );
                    ?>
                </span>
            <?php endif; ?>
            <button id="healthspark-scan-btn" class="healthspark-btn healthspark-btn--primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/></svg>
                <span><?php echo $healthspark_has_results ? esc_html__( 'Re-Scan Site', 'healthspark' ) : esc_html__( 'Run First Scan', 'healthspark' ); ?></span>
            </button>
            <a href="https://pluginjoy.com" target="_blank" class="healthspark-btn healthspark-btn--pro">
                ⚡ <?php esc_html_e( 'Upgrade to Pro', 'healthspark' ); ?>
            </a>
        </div>
    </div>

    <!-- Scanning Overlay -->
    <div id="healthspark-scanning" class="healthspark-scanning" style="display:none;">
        <div class="healthspark-scanning__inner">
            <div class="healthspark-scanning__pulse"></div>
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            <h2><?php esc_html_e( 'Scanning your site...', 'healthspark' ); ?></h2>
            <p><?php esc_html_e( 'Checking accessibility, performance, security, SEO, and compliance.', 'healthspark' ); ?></p>
            <div class="healthspark-scanning__bar"><div class="healthspark-scanning__bar-fill"></div></div>
        </div>
    </div>

    <?php if ( ! $healthspark_has_results ) : ?>
    <!-- Welcome State -->
    <div class="healthspark-welcome" id="healthspark-welcome">
        <div class="healthspark-welcome__inner">
            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            <h2><?php esc_html_e( 'Welcome to HealthSpark', 'healthspark' ); ?></h2>
            <p><?php esc_html_e( 'Your site\'s vital signs — all in one dashboard. Run your first scan to check accessibility, performance, security, SEO health, and EU compliance.', 'healthspark' ); ?></p>
            <div class="healthspark-welcome__modules">
                <?php foreach ( $healthspark_modules as $healthspark_mod ) : ?>
                <div class="healthspark-welcome__module">
                    <span class="healthspark-welcome__module-icon" style="color: <?php echo esc_attr( HealthSpark_Helpers::get_module_color( $healthspark_mod ) ); ?>">
                        <?php echo wp_kses( HealthSpark_Helpers::get_module_icon( $healthspark_mod ), HealthSpark_Helpers::svg_kses_allowed() ); ?>
                    </span>
                    <span><?php echo esc_html( HealthSpark_Helpers::get_module_label( $healthspark_mod ) ); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <button id="healthspark-welcome-scan-btn" class="healthspark-btn healthspark-btn--primary healthspark-btn--large">
                <?php esc_html_e( 'Run Your First Scan', 'healthspark' ); ?> →
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Results Dashboard -->
    <div id="healthspark-results" class="healthspark-results" <?php echo ! $healthspark_has_results ? 'style="display:none;"' : ''; ?>>

        <!-- Score Overview -->
        <div class="healthspark-overview">
            <div class="healthspark-score-ring <?php echo esc_attr( $healthspark_score_class ); ?>">
                <svg viewBox="0 0 120 120">
                    <circle class="healthspark-score-ring__bg" cx="60" cy="60" r="54" />
                    <circle class="healthspark-score-ring__fill" cx="60" cy="60" r="54"
                        stroke-dasharray="339.292"
                        stroke-dashoffset="<?php echo esc_attr( 339.292 * ( 1 - $healthspark_overall_score / 100 ) ); ?>"
                    />
                </svg>
                <div class="healthspark-score-ring__value">
                    <span class="healthspark-score-ring__number" id="healthspark-overall-score"><?php echo (int) $healthspark_overall_score; ?></span>
                    <span class="healthspark-score-ring__label" id="healthspark-overall-label"><?php echo esc_html( $healthspark_score_label ); ?></span>
                </div>
            </div>

            <div class="healthspark-stats">
                <div class="healthspark-stat">
                    <span class="healthspark-stat__number" id="healthspark-total-issues"><?php echo (int) $healthspark_total_issues; ?></span>
                    <span class="healthspark-stat__label"><?php esc_html_e( 'Total Issues', 'healthspark' ); ?></span>
                </div>
                <div class="healthspark-stat healthspark-stat--critical">
                    <span class="healthspark-stat__number" id="healthspark-critical-issues"><?php echo (int) $healthspark_critical_issues; ?></span>
                    <span class="healthspark-stat__label"><?php esc_html_e( 'Critical', 'healthspark' ); ?></span>
                </div>
                <div class="healthspark-stat">
                    <span class="healthspark-stat__number"><?php echo esc_html( count( $healthspark_modules ) ); ?></span>
                    <span class="healthspark-stat__label"><?php esc_html_e( 'Modules Active', 'healthspark' ); ?></span>
                </div>
            </div>
        </div>

        <!-- Module Cards -->
        <div class="healthspark-modules" id="healthspark-modules">
            <?php foreach ( $healthspark_modules as $healthspark_mod ) :
                $healthspark_mod_data = isset( $results[ $healthspark_mod ] ) ? $results[ $healthspark_mod ] : array();
                $healthspark_mod_score = isset( $healthspark_mod_data['score'] ) ? (int) $healthspark_mod_data['score'] : 0;
                $healthspark_mod_class = HealthSpark_Helpers::get_score_class( $healthspark_mod_score );
                $healthspark_mod_issues = isset( $healthspark_mod_data['issues'] ) ? $healthspark_mod_data['issues'] : array();
                $healthspark_mod_passed = isset( $healthspark_mod_data['passed'] ) ? $healthspark_mod_data['passed'] : array();
                $healthspark_mod_color = HealthSpark_Helpers::get_module_color( $healthspark_mod );
            ?>
            <div class="healthspark-module-card" data-module="<?php echo esc_attr( $healthspark_mod ); ?>">
                <div class="healthspark-module-card__header">
                    <div class="healthspark-module-card__title">
                        <span class="healthspark-module-card__icon" style="color: <?php echo esc_attr( $healthspark_mod_color ); ?>">
                            <?php echo wp_kses( HealthSpark_Helpers::get_module_icon( $healthspark_mod ), HealthSpark_Helpers::svg_kses_allowed() ); ?>
                        </span>
                        <h3><?php echo esc_html( HealthSpark_Helpers::get_module_label( $healthspark_mod ) ); ?></h3>
                    </div>
                    <div class="healthspark-module-card__score <?php echo esc_attr( $healthspark_mod_class ); ?>">
                        <?php echo (int) $healthspark_mod_score; ?>
                    </div>
                </div>

                <?php if ( ! empty( $healthspark_mod_data['summary'] ) ) : ?>
                <p class="healthspark-module-card__summary"><?php echo esc_html( $healthspark_mod_data['summary'] ); ?></p>
                <?php endif; ?>

                <!-- Progress bar -->
                <div class="healthspark-module-card__progress">
                    <div class="healthspark-module-card__progress-fill <?php echo esc_attr( $healthspark_mod_class ); ?>"
                         style="width: <?php echo (int) $healthspark_mod_score; ?>%; background-color: <?php echo esc_attr( $healthspark_mod_color ); ?>"></div>
                </div>

                <!-- Issues -->
                <?php if ( ! empty( $healthspark_mod_issues ) ) : ?>
                <div class="healthspark-module-card__issues">
                    <?php foreach ( $healthspark_mod_issues as $healthspark_issue ) : ?>
                    <?php
                    $healthspark_fix_info = HealthSpark_Fixer::get_fix_info( $healthspark_issue['id'] ?? '' );
                    $healthspark_is_fixable = $healthspark_fix_info && 'auto' === ( $healthspark_fix_info['type'] ?? '' );
                    ?>
                    <div class="healthspark-issue healthspark-issue--<?php echo esc_attr( $healthspark_issue['severity'] ?? 'info' ); ?>" data-issue-id="<?php echo esc_attr( $healthspark_issue['id'] ?? '' ); ?>">
                        <div class="healthspark-issue__header">
                            <span class="healthspark-issue__severity"><?php echo esc_html( ucfirst( $healthspark_issue['severity'] ?? 'info' ) ); ?></span>
                            <span class="healthspark-issue__title"><?php echo esc_html( $healthspark_issue['title'] ); ?></span>
                        </div>
                        <?php if ( ! empty( $healthspark_issue['description'] ) ) : ?>
                            <p class="healthspark-issue__desc"><?php echo esc_html( $healthspark_issue['description'] ); ?></p>
                        <?php endif; ?>
                        <div class="healthspark-issue__actions">
                            <?php if ( $healthspark_is_fixable ) : ?>
                                <button type="button" class="healthspark-fix-btn" data-issue="<?php echo esc_attr( $healthspark_issue['id'] ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'healthspark_nonce' ) ); ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                    <?php echo esc_html( $healthspark_fix_info['label'] ); ?>
                                </button>
                            <?php endif; ?>
                            <?php if ( ! empty( $healthspark_issue['fix_url'] ) ) : ?>
                                <a href="<?php echo esc_url( $healthspark_issue['fix_url'] ); ?>" class="healthspark-issue__fix">
                                    <?php echo esc_html( $healthspark_issue['fix_label'] ?? __( 'View details', 'healthspark' ) ); ?> →
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="healthspark-issue__fix-result" style="display:none;"></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Passed checks -->
                <?php if ( ! empty( $healthspark_mod_passed ) ) : ?>
                <div class="healthspark-module-card__passed">
                    <button class="healthspark-toggle-passed" type="button">
                        <?php
                        /* translators: %d: number of passed checks. */
                        printf( esc_html__( '%d checks passed', 'healthspark' ), count( $healthspark_mod_passed ) );
                        ?>
                        <span class="healthspark-toggle-arrow">▾</span>
                    </button>
                    <div class="healthspark-passed-list" style="display:none;">
                        <?php foreach ( $healthspark_mod_passed as $healthspark_pass ) : ?>
                        <div class="healthspark-passed-item">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <?php echo esc_html( $healthspark_pass['title'] ); ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pro Upsell Banner -->
        <div class="healthspark-pro-banner">
            <div class="healthspark-pro-banner__content">
                <h3>⚡ <?php esc_html_e( 'Unlock Full Power with HealthSpark Pro', 'healthspark' ); ?></h3>
                <ul>
                    <li><?php esc_html_e( 'Unlimited page scans (free: 5 pages)', 'healthspark' ); ?></li>
                    <li><?php esc_html_e( 'Auto-fix accessibility issues', 'healthspark' ); ?></li>
                    <li><?php esc_html_e( 'Cookie consent & GDPR compliance tools', 'healthspark' ); ?></li>
                    <li><?php esc_html_e( 'PDF compliance reports', 'healthspark' ); ?></li>
                    <li><?php esc_html_e( 'Scheduled scans with email alerts', 'healthspark' ); ?></li>
                    <li><?php esc_html_e( 'White-label for agencies', 'healthspark' ); ?></li>
                </ul>
                <a href="https://pluginjoy.com" target="_blank" class="healthspark-btn healthspark-btn--pro healthspark-btn--large">
                    <?php esc_html_e( 'Get HealthSpark Pro', 'healthspark' ); ?> →
                </a>
            </div>
        </div>
    </div>
</div>
