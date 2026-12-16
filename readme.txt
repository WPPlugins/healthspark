=== HealthSpark – Site Health Dashboard ===
Contributors: aacers
Donate link: https://pluginjoy.com/plugins/healthspark/
Tags: site health, security, performance, accessibility, seo audit
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your site's vital signs in one WordPress dashboard. Monitor accessibility, performance, security, SEO, and EU compliance with one-click fixes.

== Description ==

**HealthSpark** brings together the five vital areas of WordPress site health into a single, fast dashboard. Instead of switching between five different tools, run one scan and apply safe one-click fixes immediately.

= Five Vital Scans in One Dashboard =

* **Accessibility (WCAG)** — missing image alt text, heading hierarchy skips, skip links, theme accessibility readiness, form labels, language attribute, and viewport zoom checks.
* **Performance** — oversized images, page caching detection, Gzip compression, active plugin count, excessive post revisions, PHP version, and persistent object cache detection.
* **Security** — WordPress core updates, SSL/HTTPS, public debug display, built-in file editor, default `admin` username, database prefix, XML-RPC exposure, outdated plugins, and `wp-config.php` permissions.
* **SEO Health** — search engine visibility, active SEO plugin detection (including Clarity SEO, Yoast, Rank Math, AIOSEO, SEOPress, TSF), XML sitemap, permalink structure, meta descriptions, missing titles, and thin content.
* **EU / GDPR Compliance** — privacy policy completeness, cookie consent plugin detection, WordPress personal data export tools, comment cookie consent, and old spam/trash data retention.

= Safe One-Click Auto-Fixes =

* Auto-generate alt text from filenames for images missing alt attributes
* Enable search engine visibility (`blog_public`)
* Disable public `WP_DEBUG_DISPLAY`
* Enable comment cookie consent checkbox
* Clean up old spam and trashed comments + orphaned meta
* Clean up old post revisions (keeps the latest 5 per post)
* Switch to SEO-friendly Post Name permalinks
* Disable XML-RPC via a clean, reversible WordPress filter (zero mu-plugin file clutter)
* Disable the built-in WordPress file editor (`DISALLOW_FILE_EDIT`)
* Create a draft Privacy Policy page using WordPress's built-in template

= Zero Frontend Overhead =

HealthSpark runs exclusively inside wp-admin and scheduled background jobs. Zero frontend scripts, zero frontend CSS, and zero external tracking or phoning home.

= HealthSpark Pro =

[HealthSpark Pro](https://pluginjoy.com/plugins/healthspark/) extends the dashboard for growing sites and agencies:

* **Unlimited page scanning** (free scans 5 recent posts/pages per check)
* **AI-powered health action plans** — prioritized fix guidance using shared PluginJoy AI credits
* **Scheduled scans with score-drop email alerts**
* **PDF compliance & executive reports** (including CRA & European Accessibility Act readiness checks)
* **White-label reporting for client sites**
* **Shared PluginJoy AI credit pool** — works across [Clarity SEO](https://wordpress.org/plugins/clarity-seo/), [SiteFix](https://wordpress.org/plugins/a11y-enhancer/), [MediaSpark](https://wordpress.org/plugins/mediaspark/), [SafeSnap](https://wordpress.org/plugins/safesnap/), and [Global Time Ghost](https://wordpress.org/plugins/global-time-ghost/)
* **Priority support & 30-day money-back guarantee**

[View HealthSpark Pro features and pricing →](https://pluginjoy.com/plugins/healthspark/)

== Installation ==

1. Go to **Plugins → Add New** and search for **HealthSpark**.
2. Click **Install Now**, then **Activate**.
3. Open **HealthSpark** in the admin sidebar and click **Run Your First Scan**.

== Frequently Asked Questions ==

= Does HealthSpark slow down my site? =

No. HealthSpark adds zero frontend scripts or stylesheets and only executes scans when triggered from the dashboard or during weekly WP-Cron runs.

= Does HealthSpark work alongside my existing SEO or security plugin? =

Yes. HealthSpark detects Clarity SEO, Yoast SEO, Rank Math, AIOSEO, SEOPress, Wordfence, Solid Security, Complianz, and many more plugins automatically.

= Does it send any site data externally? =

No. All scans run locally inside your WordPress installation and results stay in your own database.

= What is the difference between Free and Pro? =

HealthSpark Free includes all five scan modules and 10 one-click fixes. [HealthSpark Pro](https://pluginjoy.com/plugins/healthspark/) adds unlimited page scans, scheduled email reports and score-drop alerts, PDF compliance reports, CRA/EAA readiness audits, white-label agency mode, and shared PluginJoy AI credits.

== Screenshots ==

1. HealthSpark dashboard with animated score ring and five vital health cards.
2. Expandable issue lists with one-click auto-fix buttons and passed checks.
3. Module toggle settings screen.

== Changelog ==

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

= 1.1.0 =
Recommended update: security hardening, reversible filter-based XML-RPC fix, Pro extension hooks, and full WordPress 7.2 / PHP 8.4 compatibility.
