=== Arcos Static Sites ===
Contributors: arcosmultimediagroup
Tags: static site, bricks, bricksforge, seo, geo, polylang, wpml
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.9.34
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate clean, rate-limit-free static HTML/CSS/JS/media ZIP exports or push directly to a same-server live directory, with incremental delta builds, Bricks + Bricksforge Pro Forms bridging, SEOPress SEO/GEO optimization, and client-side blog filtering.

== Security ==

Arcos Static Sites is designed with WordPress security best practices:

* **Admin Authorization & CSRF Protection:** Every `wp_ajax_arcos_ss_*` action requires both a valid WordPress CSRF nonce (`check_ajax_referer()`) and administrator capability (`current_user_can( 'manage_options' )`).
* **Input Sanitization & Output Escaping:** All user inputs are sanitized (`sanitize_key`, `sanitize_text_field`, `sanitize_file_name`, `esc_url_raw`, `absint`) and all rendered admin values are escaped (`esc_html`, `esc_attr`, `esc_url`, `wp_json_encode`).
* **Protected Storage & Authenticated Downloads:** Generated `.zip` archives (`uploads/arcos-static-sites/`) and export logs (`uploads/arcos-static-sites/logs/`) are protected with `index.php` and `.htaccess` (`Deny from all`), and are only downloadable by authenticated administrators via `admin-ajax.php` (`arcos_ss_download_zip` / `arcos_ss_download_log`) with `basename()` / `sanitize_file_name()` path validation.
* **Path Traversal & Overwrite Guard:** Direct server folder pushes resolve `realpath()` and explicitly block overwriting the active WordPress `ABSPATH` directory.
* **Private CMS Mode:** Uses a 32-character random export token (`arcos_static_sites_export_token`) verified with timing-safe `hash_equals()`.
* **REST Form Bridge (`/wp-json/arcos-static/v1/submit`):** Only accepts submissions for valid Bricks / Bricksforge form IDs found in post meta (preventing arbitrary email relay), sanitizes all submitted fields, enforces required fields, and supports restricting **Allowed CORS Origins** to your static domain.
* **Credential Handling:** Saved FTP passwords and optional GitHub tokens are never echoed back into HTML `value=""` attributes, and GitHub tokens can optionally be defined in `wp-config.php` (`ARCOS_STATIC_SITES_GITHUB_TOKEN`). FTPS (SSL/TLS) is supported and recommended for remote deployments.

== Changelog ==

= 1.9.34 =
* Fixed client-side blog pagination/filtering (`renderCard()`) repeating the first card's category links on page 2+ (`generate_blog_index()` now includes `cat_links` with category names and rewritten archive URLs, and `renderCard()` rebuilds category links without overwriting their `href` to the post URL).

= 1.9.33 =
* Fixed Bricksforge Pro Forms submission storage (`trait-forms-bridge.php`) saving `fields` as a bare JSON array instead of the `{"fields": [...], "post_id": ..., "form_id": "..."}` JSON object expected by Bricksforge's Submissions admin UI.
* Added a one-time automatic `admin_init` migration (`maybe_migrate_db()`) on plugin update to repair any existing bare-array rows in `bricksforge_submissions`.

= 1.9.32 =
* Fixed `findDateEl()` in `#arcos-static-blog-bridge` matching the excerpt element instead of the date element when a calendar icon was nested deeper in the card body (now runs `isDateText()` across all candidates first and restricts calendar-icon fallback to direct siblings).

= 1.9.31 =
* Fixed client-side blog pagination/filtering (`renderCard()`) not updating article dates on page 2+ when the date is rendered in a Bricks `.brxe-text-basic` / `.brxe-text` element (with `{post_date}` or next to a calendar icon) or when `.brxe-post-meta` has multiple `.item` spans.

= 1.9.30 =
* Added **Export SEOPress Redirections** (`seopress_404` CPT) support: exports enabled `301`/`302`/`307`/`410`/`451` redirects into `.htaccess` (`RedirectMatch`) and `_redirects` (for Cloudflare Pages / Netlify), and tracks redirect changes in `compute_global_hash()`.

= 1.9.29 =
* Fixed `llms.txt` not rewriting WordPress subdirectory URLs (e.g. `/qtydmows/`) to the static root/production domain.
* Added live `/robots.txt` loopback fallback in `generate_seo_files()` so virtual SEOPress PRO `robots.txt` rules are always captured even if SEOPress stores its toggle under a different option key.

= 1.9.28 =
* Enhanced `generate_seo_files()` so `sitemap.xml` respects SEOPress XML Sitemap post-type exclusions (`seopress_xml_sitemap_post_types_list`) and global post-type `noindex` settings (`seopress_titles_single_titles`), and `robots.txt` checks SEOPress PRO, physical `ABSPATH/robots.txt`, and WordPress's `robots_txt` filter before falling back to the default.

= 1.9.27 =
* Updated `fetch_latest_github_release()` to check `github.com/.../releases/latest` redirect **first** whenever no GitHub token is configured (and handle HTTP `429` alongside `403`), eliminating `api.github.com` 60/hr shared-IP rate-limit errors completely.

= 1.9.26 =
* Added a **Save Settings** button and automatic saving on change (`arcos_ss_save_settings`) to the **SEO, Forms & Security** tab so changes persist immediately without needing to run an export.
* Persisted selected **Post Types to Export** (`post_types`) in plugin settings.

= 1.9.25 =
* Fixed `generate_seo_files()` (`sitemap.xml`) to query each selected post type individually with `'lang' => ''` (for Polylang) and iterate active WPML languages so all translated pages and untranslated CPTs appear in `sitemap.xml`.

= 1.9.24 =
* Added **SEOPress PRO `robots.txt`** integration (`seopress_pro_option_name['seopress_robots_file']`) in `generate_seo_files()`, automatically rewriting CMS URLs and `sitemaps.xml` / `sitemap_index.xml` references to the exported static `sitemap.xml`.

= 1.9.23 =
* Fixed client-side blog pagination/filtering (`renderCard()`) not updating article dates (`.brxe-post-meta .item`, `time`) and `.brxe-text-basic` excerpts on page 2+.
* Added a rate-limit-free fallback (`github.com/.../releases/latest` redirect) when `api.github.com` returns HTTP `403` rate-limit errors on shared hosting IPs.

= 1.9.22 =
* Added automatic cleanup of deleted, trashed, or unpublished pages/posts (and changed slugs) from the destination folder (`push`/`both`) and remote FTP/FTPS server (`ftp`/`zip_ftp`) by tracking `page_paths` in the export manifest.

= 1.9.21 =
* Added an **About** tab to the admin dashboard explaining the plugin's free/open-source mission alongside links to GitHub and Buy Me a Coffee.

= 1.9.20 =
* Widened the admin dashboard container (`1200px`) and refined tab spacing so all 6 tabs fit cleanly on a single row.

= 1.9.19 =
* Moved **MCP / Novamira Pro Abilities** into its own dedicated **MCP / Novamira** dashboard tab with an ON/OFF status badge.

= 1.9.18 =
* Added opt-in **WordPress Abilities API / Novamira Pro MCP** integration (`includes/trait-abilities.php`) registering 6 admin-gated abilities (`get-status`, `list-archives`, `list-logs`, `run-export`, `restore-archive`, `toggle-private-cms`) with a toggle and reference table under **System & Updates**.

= 1.9.17 =
* Secured `uploads/arcos-static-sites/` with `.htaccess` (`Deny from all`) + `index.php` and routed ZIP downloads through an admin-authenticated `arcos_ss_download_zip` endpoint (matching Export Logs).
* Added a comprehensive `== Security ==` section to `readme.txt`.

= 1.9.16 =
* Split `.htaccess` generation into **Generate `.htaccess` 404 Rule** (`ErrorDocument 404 /404.html`, enabled by default) and **Generate Optimized `.htaccess` (Caching & Gzip)** so users can enable 404 routing without adding caching/Gzip rules.

= 1.9.15 =
* Added automatic Bricks/WordPress **404 page** export (`404.html`) during Full Exports and global template updates, plus `ErrorDocument 404 /404.html` in the generated `.htaccess`.

= 1.9.14 =
* Fixed WordPress continuing to show an available update after upgrading by reading the installed plugin version from disk (`get_file_data()`), filtering `site_transient_update_plugins`, and clearing `update_plugins` / plugin cache in `on_upgrader_complete()`.

= 1.9.13 =
* Added **Taxonomy Archives** toggles under **SEO, Forms & Security** so you can independently enable/disable **Categories & Custom Taxonomy Archives** (enabled by default) and **Post Tag Archives** (`/tag/...`, disabled by default).

= 1.9.12 =
* Fixed Polylang `pre_get_posts` filtering out untranslated Custom Post Types (such as `area-we-serve`, `practice-area`, `faq`) by querying each post type individually with `'lang' => ''` when WPML is not active, and logged queried `Post Types` in Export Logs.

= 1.9.11 =
* Fixed Polylang and non-WPML sites missing CPT/translated posts when `suppress_filters => false` was applied unconditionally; now sets `suppress_filters => ! $wpml_active` so Polylang exports all languages and untranslated CPTs.

= 1.9.10 =
* Included `publicly_queryable => true` Custom Post Types alongside `public => true` post types in **Post Types to Export** and **Selected Pages Only** (so CPTs with `public => false` and `publicly_queryable => true` are exported automatically).

= 1.9.9 =
* Added **WPML** multilingual support: iterates active WPML languages (`wpml_active_languages` / `wpml_switch_language`) when queuing posts, pages, CPTs, homepages, and taxonomy archives, and populates `lang` in `blog-index.json` via `wpml_post_language_details` for client-side blog filtering.

= 1.9.8 =
* Replaced site-specific example placeholders in the admin dashboard (`https://domain.com` and `GT-XXXXXXX`) with generic placeholders.

= 1.9.7 =
* Refactored `arcos-static-sites.php` into modular files under `includes/` (`trait-admin.php`, `trait-exporter.php`, `trait-forms-bridge.php`, `trait-ftp.php`, `trait-logs.php`, `trait-updater.php`) and updated the GitHub Actions release workflow to package `includes/`.

= 1.9.6 =
* Added automatic export of public WordPress taxonomy term archives (`category`, `post_tag`, and public custom taxonomies with non-empty terms) so archive links no longer 404 on static exports.

= 1.9.5 =
* Redesigned the **Tools → Arcos Static Sites** admin dashboard with a modern header bar and 5 organized tabs (**Export & Delivery**, **SEO, Forms & Security**, **Releases & Archives**, **Export Logs**, and **System & Updates**) while preserving all existing settings and workflows.

= 1.9.4 =
* Added **Push via FTP / FTPS** and **Both (ZIP + FTP / FTPS)** delivery destinations with host, port, username, password, remote directory path, SSL/TLS (`ftp_ssl_connect`), Passive Mode (`PASV`), and a **Test FTP Connection** button.
* Added **PHP FTP Extension** check to the **Server & PHP Readiness Checklist**.

= 1.9.3 =
* Added built-in GitHub Releases self-updater (`luisameglio/arcos-static-sites`) with private-repo Personal Access Token support (`ARCOS_STATIC_SITES_GITHUB_TOKEN` or admin UI), `Check for Updates Now` button, and GitHub Actions release packaging workflow.
* Added a live **Server & PHP Readiness Checklist** (`PHP Version`, `memory_limit`, `max_execution_time`, `max_input_vars`, `ZipArchive`, writable storage, and `zlib.output_compression`) and improved AJAX error reporting to surface exact HTTP status and HTML error snippets instead of raw JSON parse failures.
* Added persistent **Export Logs** (`uploads/arcos-static-sites/logs/`) recording each export's parameters, page logs, errors, and timing, with a table to **View**, **Download**, **Delete**, or **Clear All Logs**.
* Added a **Cancel Export** button while an export is running to abort in-flight requests, clean up temporary build files, and mark the export log as cancelled.
* Fixed client-side blog bridge (`#arcos-static-blog-bridge`) selecting the wrong `.brx-query-trail` when multiple query loops exist on a page (now matches `targetQueryId` from `data-brx-filter` / highest `data-max-pages`), fixed `perPage` fallback when `data-query-vars` is `[]`, and updated active radio filter styling.
* Fixed `rewrite_urls()` missing bare home URLs without a trailing slash (such as Bricks Logo `<a class="brxe-logo" href="https://...">`).

= 1.9.2 =
* Increased `wp_remote_get()` timeout to 45 seconds with `@set_time_limit(120)` per batch, added automatic 1x retry on `cURL error 28` / `5xx` errors, and added a configurable **Pages per Batch** selector (`2`, `4`, `8`, defaulting to `4`) to prevent loopback timeouts on shared/managed hosts.

= 1.9.1 =
* Added custom **Release Label** field when exporting and an **Edit** label button next to each archive in **Generated Static Archives** for easier rollback identification.

= 1.9.0 =
* Added **Push / Restore to Folder** button to each saved `.zip` archive in **Generated Static Archives** for 1-click release rollback into the Target Live Server Directory (`0755`/`0644` permissions enforced).

= 1.8.11 =
* Fixed custom `emailContent` templates using plain-text newlines (`\n`) collapsing onto one line in HTML emails by applying `nl2br()` and wrapping them in the styled email card.

= 1.8.10 =
* Fixed `find_bricks_form_element()` to check Bricks templates embedded inside the current `postId` before falling back to global form ID search (resolving shared form IDs like `wvlmwo` across multiple templates).

= 1.8.9 =
* Fixed form submission `redirect` action (`{site_url}/thank-you/`) rewriting internal WordPress `home_url()` redirects to root-relative paths (`/thank-you/`) so redirects work cleanly on live static, MAMP Pro, and localhost exports.

= 1.8.8 =
* Added optional **Generate Optimized .htaccess (Caching & Gzip)** setting for Apache/LiteSpeed static sites (1-year cache for assets, `no-cache` for HTML/JSON/XML, and `mod_deflate` compression).
* Added a browser `beforeunload` confirmation guard while an export is running.

= 1.8.7 =
* Improved form email template styling (clean header card + table), added fallback field key matching (`id`, `el_id`, `name`), and omitted blank optional fields from email rows.

= 1.8.6 =
* Added ACF Pro Options Pages (`options_*` in `wp_options`) to `compute_global_hash()` so Incremental Export automatically detects changes to global ACF Options fields.

= 1.8.5 =
* Enforced `0755` permissions on pushed directories (`mkdir_0755`) and `0644` on pushed files instead of inheriting host `umask`/`wp_mkdir_p()` `0711`.

= 1.8.4 =
* Added automatic Google Tag Manager (`GTM-...`) `<head>` + `<body>` `<noscript>` injection alongside `G-` / `GT-` / `AW-` `gtag.js` in the Google Tag field.

= 1.8.3 =
* Included export settings (`base_url`, `canonical_domain`, `force_index`, `ga4_id`, `form_bridge`) in `compute_global_hash()` so changing GA4 ID or SEO/output settings triggers HTML refresh in Incremental mode.

= 1.8.2 =
* Fixed Incremental Export missing WordPress Navigation Menu (`nav_menu_item` / `nav_menu_locations`) and Bricks Global Settings/Classes changes by including them in `compute_global_hash()`.

= 1.8.1 =
* Added Polylang language slug (`lang`) to `blog-index.json`.
* Updated client-side blog bridge (`#arcos-static-blog-bridge`) to automatically filter posts by `<html lang="...">` on multilingual static sites.

= 1.8.0 =
* Added full Bricksforge Pro Forms (`.brxe-brf-pro-forms`) support to the static form bridge and REST endpoint (`/wp-json/arcos-static/v1/submit`).
* Added nested `brf-pro-forms-field-*` field discovery, required validation, email sending, dynamic tag resolution, and saving to `bricksforge_submissions` when `create_submission` is enabled.
* Added `?arcos_export_token=` query-parameter fallback alongside `X-Arcos-Export-Token` for Private CMS Mode export bypass.

= 1.7.2 =
* Added a **Static Sites** shortcut (with Private CMS lock status indicator) to the WordPress Admin Bar for `manage_options` users.

= 1.7.1 =
* Saved **Target Base Path / URL** (`base_url`) and **Clean Assets** (`pagespeed_off`) in plugin settings so values persist between exports.

= 1.7.0 =
* Added **Private CMS Mode** to redirect logged-out frontend visitors to `wp-login.php` while automatically exempting REST form submissions and authenticated internal export requests.

= 1.6.1 =
* Added optional **Google Tag / GA4 ID** field (`G-...` / `GT-...`) to inject `gtag.js` cleanly into static exports when Site Kit is not used on the CMS.

= 1.6.0 =
* Added client-side **Static Blog Pagination, Search & Category Filtering** (`blog-index.json` + `#arcos-static-blog-bridge`) compatible with Bricks Query Loops, Query Filters, and Pagination.

= 1.5.0 =
* Added **SEOPress SEO & GEO Optimization**: smart global `noindex` stripping (preserving per-page SEOPress `noindex`), **Production Domain** rewriting for canonicals / Open Graph / JSON-LD, and automatic `sitemap.xml`, `robots.txt`, and `llms.txt` generation.

= 1.4.4 =
* Added automatic export of Custom Post Type archive pages (`has_archive => true` via `get_post_type_archive_link()`).

= 1.4.3 =
* Excluded `bricks_template` and `elementor_library` from **Post Types to Export** and **Selected Pages Only**, while still tracking template changes for incremental builds.

= 1.4.2 =
* Replaced the comma-separated IDs input in **Selected Pages Only** with a searchable multi-select checklist of published pages, posts, and CPTs.

= 1.4.1 =
* Added **Detected Server Folders** dropdown (`#arcos-dir-select`) with automatic scanning of writable parent/sibling directories around `ABSPATH`.

= 1.4.0 =
* Updated plugin author to **Arcos Multimedia Group**.
* Added **Push Directly to Server Folder** and **Both** delivery destinations with directory validation (`Verify Folder`) and `ABSPATH` overwrite protection.

= 1.3.0 =
* Added **Incremental Export (Changes Only)** and **Selected Pages Only** modes backed by a persistent manifest (`arcos_static_sites_manifest`) tracking `post_modified_gmt`, asset `filemtime`, and Bricks template/CSS global hashes.

= 1.2.0 =
* Added native Bricks **Save Submission** (`save-submission`) support via `\Bricks\Integrations\Form\Submission_Database::insert_data()`.

= 1.1.0 =
* Added `/wp-json/arcos-static/v1/submit` REST endpoint with configurable CORS headers, automatic Bricks form config lookup, ACF Pro & Bricks dynamic tag resolution (`bricks_render_dynamic_data()`), `wp_mail()` delivery, and frontend AJAX interception.

= 1.0.0 =
* Initial release by Arcos Multimedia Group: batched page rendering with `?PageSpeed=off`, direct disk asset copying from `ABSPATH`, CSS `url(...)` asset discovery, URL rewriting, and 1-click `ZipArchive` packaging under **Tools → Arcos Static Sites**.
