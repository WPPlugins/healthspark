=== HealthSpark – Site Health Dashboard, Site Audit & Health Check ===
Contributors: aacers
Donate link: https://pluginjoy.com/plugins/healthspark/
Tags: site-health, health-check, site-audit, diagnostics, seo-audit
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Run a one-click site checkup and health audit in one dashboard: security, SEO, WCAG accessibility, performance, and EU GDPR diagnostics + fixes.

== Description ==

**HealthSpark** is an all-in-one **Site Health Dashboard, Site Audit, and Health Check** plugin for WordPress. Instead of juggling five separate diagnostic tools, run a single local wp-admin site checkup across **Security**, **Performance**, **SEO Health**, **WCAG Accessibility Readiness**, and **EU Privacy & GDPR Readiness Diagnostics** — and resolve common issues immediately with **10 safe one-click auto-fixes**, with zero frontend overhead.

= Five Diagnostic Audit Modules in One Dashboard (38 Local Checks) =

* **Security Diagnostics (10 checks)** — WordPress core update status, SSL/HTTPS active check, public `WP_DEBUG_DISPLAY` exposure, built-in file editor (`DISALLOW_FILE_EDIT`), default `admin` username detection, default `wp_` database table prefix, XML-RPC exposure, outdated plugins count, `wp-config.php` file permissions, and active security plugin detection.
* **Performance Audit (8 checks)** — oversized images over 500 KB, page caching plugin or `WP_CACHE` detection, Gzip compression availability, active plugin count, excessive post revisions, Heartbeat API status, PHP version check (8.0+ recommended), and persistent object cache (Redis/Memcached) detection.
* **SEO Health Audit (7 checks)** — search engine visibility (`blog_public`), active SEO plugin detection (Clarity SEO, Yoast SEO, Rank Math, AIOSEO, SEOPress, The SEO Framework, Slim SEO, and more), XML sitemap availability, SEO-friendly permalink structure, missing meta descriptions or excerpts, published posts missing titles, and thin content detection.
* **WCAG Accessibility Readiness (7 checks)** — missing Media Library image alt text, theme accessibility-ready tag or active accessibility plugin detection (including SiteFix), skip navigation links, heading hierarchy skips (such as H2 to H4), theme form input labels, HTML language attribute, and viewport zoom restrictions (`maximum-scale=1`).
* **EU Privacy & GDPR Readiness Diagnostics (6 checks)** — published Privacy Policy page and length check, cookie consent plugin detection (Complianz, CookieYes, Real Cookie Banner, Cookie Notice, Cookiebot, iubenda, and more), WordPress personal data export and erasure tools availability, comment cookie consent checkbox, Privacy Settings assignment, and old spam/trash comment retention.

*Note: HealthSpark provides technical site diagnostics and readiness checks to help site owners identify common configuration gaps. Automated checks do not constitute legal advice or guarantee full legal compliance with GDPR, WCAG, or other regulations.*

= 10 Safe One-Click Auto-Fixes Included Free =

Apply targeted fixes directly from the HealthSpark dashboard without editing code by hand:

* **Disable XML-RPC safely** via a clean, instantly reversible WordPress filter (`xmlrpc_enabled`) — zero `mu-plugins` clutter
* **Auto-generate image alt text** from clean filenames and titles for Media Library images missing alt attributes
* **Clean up old post revisions** while safely keeping the latest 5 revisions per post
* **Disable public `WP_DEBUG_DISPLAY`** in `wp-config.php` so PHP errors stay hidden from visitors
* **Disable the built-in theme & plugin file editor** (`DISALLOW_FILE_EDIT`) in `wp-config.php`
* **Enable search engine visibility** (`blog_public`) if indexing was accidentally left disabled
* **Switch to SEO-friendly Post Name permalinks** (`/%postname%/`)
* **Enable the comment cookie consent checkbox** on WordPress comment forms
* **Clean up old spam & trashed comments** (older than 30 days) plus orphaned comment metadata
* **Create a draft Privacy Policy page** prefilled with WordPress's built-in privacy template

= Lightweight, Local & Zero Frontend Overhead =

* Runs exclusively inside `wp-admin` and optional weekly WP-Cron background checkups
* Adds **zero frontend JavaScript** and **zero frontend CSS** to your live pages
* Executes 100% locally on your own server — **zero external tracking, zero telemetry, and zero phoning home**
* Per-module enable/disable toggles and weekly background scan toggle on the Settings screen

= HealthSpark Pro =

[HealthSpark Pro](https://pluginjoy.com/plugins/healthspark/) extends the free site health checker for growing sites and agencies:

* **Unlimited page scanning** (HealthSpark Free scans 5 recent published posts/pages per content check)
* **AI-powered fix action plans** — prioritized remediation guidance using shared PluginJoy AI credits
* **Scheduled scans with score-drop email alerts**
* **PDF readiness & executive reports** (including CRA & European Accessibility Act readiness diagnostics)
* **White-label reporting** for client sites and agencies
* **Shared PluginJoy AI credit pool** — works across [Clarity SEO](https://wordpress.org/plugins/clarity-seo/), [SiteFix](https://wordpress.org/plugins/a11y-enhancer/), [MediaSpark](https://wordpress.org/plugins/mediaspark/), [SafeSnap](https://wordpress.org/plugins/safesnap/), and [Global Time Ghost](https://wordpress.org/plugins/global-time-ghost/)
* **Priority support & 30-day money-back guarantee**

[View HealthSpark Pro features and pricing →](https://pluginjoy.com/plugins/healthspark/)

== Installation ==

1. Go to **Plugins → Add New** in your WordPress admin dashboard and search for **HealthSpark**.
2. Click **Install Now**, then **Activate**.
3. Open **HealthSpark** in the left admin sidebar and click **Run Your First Scan** to view your overall health score and diagnostic cards.
4. Optional: Open **HealthSpark → Settings** to toggle individual diagnostic modules or weekly background scans.

== Frequently Asked Questions ==

= What does the HealthSpark site checkup and health audit scan? =

HealthSpark runs 38 local diagnostic checks grouped into five core modules: **Security** (WordPress updates, HTTPS, `WP_DEBUG_DISPLAY`, `DISALLOW_FILE_EDIT`, default `admin` login, table prefix, XML-RPC, outdated plugins, `wp-config.php` permissions, security plugin), **Performance** (oversized images over 500 KB, page caching, Gzip, active plugins, post revisions, Heartbeat, PHP version, object cache), **SEO Health** (indexing visibility, SEO plugin, XML sitemap, permalinks, meta descriptions, titles, thin content), **WCAG Accessibility Readiness** (alt text, theme readiness, skip links, heading hierarchy, form labels, language attribute, viewport zoom), and **EU Privacy & GDPR Readiness Diagnostics** (Privacy Policy page, cookie consent plugin, data export tools, comment consent, privacy settings, old spam/trash data). HealthSpark Free scans up to 5 recent posts/pages for content checks; [HealthSpark Pro](https://pluginjoy.com/plugins/healthspark/) unlocks unlimited page scans.

= What one-click fixes are included in the free version? =

All 10 safe one-click auto-fixes are included completely free: disabling XML-RPC via a reversible filter, auto-generating missing image alt text from filenames, cleaning old post revisions (keeping the latest 5 per post), disabling public `WP_DEBUG_DISPLAY`, disabling the built-in file editor (`DISALLOW_FILE_EDIT`), enabling search engine visibility, switching to Post Name permalinks, enabling the comment cookie consent checkbox, deleting 30+ day old spam/trash comments with orphaned meta, and creating a draft Privacy Policy page from WordPress's built-in template.

= How does HealthSpark disable XML-RPC safely? =

When you click **Disable XML-RPC**, HealthSpark saves a lightweight option (`healthspark_disable_xmlrpc`) and hooks WordPress's native `xmlrpc_enabled` filter to return `false`. Unlike plugins that drop unmanaged `.htaccess` rules or `mu-plugins` files, HealthSpark's XML-RPC fix is completely clean and instantly reversible if you ever deactivate or uninstall the plugin.

= Does HealthSpark slow down my website? =

No. HealthSpark adds zero frontend scripts, zero frontend stylesheets, and zero database queries to visitor page loads. Diagnostics only run when you click **Re-Scan Site** inside `wp-admin` or during the optional weekly WP-Cron background scan.

= Does HealthSpark work alongside Yoast, Clarity SEO, Wordfence, or Complianz? =

Yes. HealthSpark is a diagnostic site health checker designed to complement your existing plugins without conflicts. It automatically detects Clarity SEO, Yoast SEO, Rank Math, AIOSEO, SEOPress, The SEO Framework, SiteFix, Wordfence, Solid Security, Sucuri, Complianz, CookieYes, Real Cookie Banner, WP Rocket, LiteSpeed Cache, and many other plugins.

= Does HealthSpark send my site diagnostics to external servers? =

No. HealthSpark Free runs 100% locally inside your WordPress installation. Scan results are stored only in your own WordPress database, with zero external API calls, zero telemetry, and zero third-party tracking. Need help? Visit the [HealthSpark Support Forum](https://wordpress.org/support/plugin/healthspark/).

== Screenshots ==

1. HealthSpark Site Health Dashboard showing the overall health score ring, issue counters, and five diagnostic cards (Accessibility, Performance, Security, SEO Health, and Privacy & GDPR).
2. Expandable site audit findings with severity badges, one-click auto-fix buttons (including Disable debug display, reversible XML-RPC protection, Auto-generate alt text, and spam cleanup), and expandable passed checks.
3. HealthSpark Settings screen with individual diagnostic module toggles and weekly background scan configuration.

== Changelog ==

= 1.1.2 =
* **Improved:** Aligned plugin title (`HealthSpark – Site Health Dashboard, Site Audit & Health Check`), metadata, and EU Privacy & GDPR readiness / WCAG accessibility readiness copy across code and `readme.txt` for full WordPress.org compliance.
* **Improved:** Added a WordPress.org Support Forum link alongside the honest review link (removed pre-selected star rating query parameter), plus zero-nag plugin row meta links (`Support`, `Rate this plugin`) and a subtle HealthSpark-only admin footer link.
* **New:** Added a weekly automatic background scan toggle and next scheduled run display on the Settings screen.
* **Improved:** Removed raw `.po` source files from `trunk/languages/` (retaining fast `.l10n.php`, `.mo`, and `.pot` catalogs) to significantly shrink plugin package size.

= 1.1.1 =
* **New:** Complete native translations for 23 languages (24 incl. English: NL, DE, FR, ES, IT, PT-BR, JA, PL, KO, ZH-CN, ZH-TW, TR, SV, DA, NB, FI, CS, ID, VI, RU, RO, UK, AR) with fast WordPress 6.5+ `.l10n.php` files and updated `.pot` catalog.
* **Improved:** Full WordPress 7.2 i18n compatibility (`Domain Path: /languages` and `init` textdomain loading).

= 1.1.0 =
* **New:** Added clean extension hooks (`healthspark_after_dashboard`, `healthspark_settings_after_modules`, `healthspark_scan_page_limit`, `healthspark_scan_results`, `healthspark_after_scheduled_scan`) for seamless HealthSpark Pro integration.
* **Security:** Moved `ABSPATH` guard above all `require_once` calls in `healthspark.php` and added `ABSPATH` guards to all `index.php` directory index files.
* **Security:** Replaced unmanaged `mu-plugins` file creation in XML-RPC fix with a clean, instantly reversible WordPress filter option (`healthspark_disable_xmlrpc`).
* **Security:** Added missing `current_user_can( 'manage_options' )` checks to review notice AJAX handlers and strict module-key allowlist sanitization in AJAX settings save.
* **Security:** Hardened `healthspark-admin.js` to render fix messages via DOM `.text()` (eliminating `.html()` DOM XSS surface) and improved `wp-config.php` safe-path and change verification.
* **Improved:** Automatically hides all Free upgrade links, buttons, and banners when `HEALTHSPARK_PRO_VERSION` is active.
* **Improved:** Replaced deprecated `current_time( 'timestamp' )` calls with modern PHP/WordPress timestamps.
* **Improved:** Added Clarity SEO and SiteFix detection + updated sister plugin URLs to canonical `pluginjoy.com/plugins/...` paths.
* **Improved:** Removed post-editor review injection for full WordPress.org Guideline #11 compliance and expanded `uninstall.php` cleanup.
* **Improved:** Verified full WordPress 7.2 and PHP 8.4 compatibility.

= 1.0.6 =
* Readme metadata cleanup — fix contributors order; optimized search tags.

= 1.0.5 =
* Added review helper module.

= 1.0.0 =
* Initial release with five scan modules and one-click fixes.

== Upgrade Notice ==

= 1.1.2 =
Adds weekly background scan toggle on Settings, reduces package size, adds direct Support Forum links, and updates site audit readiness wording.

= 1.1.0 =
Recommended update: security hardening, reversible filter-based XML-RPC fix, Pro extension hooks, and full WordPress 7.2 / PHP 8.4 compatibility.
