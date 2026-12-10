=== MWDownloads ===
Contributors: amaldom
Donate link: https://masterweb.com.co/
Tags: downloads, certificates, diplomas, ajax search, files
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Upload and manage certificates, diplomas, and documents so visitors can quickly search and download them via a modern AJAX interface.

== Description ==

**MWDownloads** lets you publish certificates, diplomas, and downloadable documents in WordPress and offer a fast, clean search experience to your visitors.

Create a **Download** entry (for example, using the recipient's ID number and full name as the title), attach any file from the WordPress Media Library, and visitors can search and download their file from any page using the `[search_mwdownload]` shortcode, the **MWDownloads Search** Gutenberg block, or the built-in `/download/` archive page.

= Features =

* **Modern, Theme-Safe UI:** Clean search card, skeleton loading states, file-type color badges (PDF, DOCX, XLSX, ZIP, images), and responsive result cards with zero Bootstrap bloat.
* **Live Debounced AJAX Search:** Instant search across titles, recipient ID numbers, and verification codes, with category filtering and "Load more" pagination.
* **Bulk Upload & Batch Import:** Drag-and-drop multiple files or pick multiple items from the Media Library, auto-extract leading ID numbers from filenames, and publish all entries with automatic verification codes.
* **Certificate Verification (`[mwdownloads_verify]`):** Every download gets a unique verification code (`MWD-YYYY-XXXXXX`) and public verification widget/block (`mwdownloads/verify`) with direct `?mwd_verify=` link support.
* **PDF & Image Preview Modal:** Built-in lightbox viewer so visitors can inspect certificates or images before downloading.
* **Private Vault & Signed Links:** Optionally store files inside a protected `mwdownloads-private` vault blocked by `.htaccess` and stream them exclusively through signed, 15-minute HMAC temporary links.
* **Email OTP Verification:** Require a single-use 6-digit verification code sent to the recipient's email before unlocking or downloading their certificate.
* **WordPress User Ownership:** Restrict any certificate or document to a specific logged-in WordPress user account.
* **Access PIN & Expiration Dates:** Optionally protect any download with a hashed PIN/password or schedule an automatic expiration date.
* **Settings, Analytics & CSV Export:** Track total downloads, top 5 files, customize your brand accent color, choose partial or exact-ID search mode, and export a formula-safe CSV report.
* **Gutenberg Blocks & Shortcodes:** Use **MWDownloads Search**, **MWDownloads Verify Certificate**, `[search_mwdownload]`, `[mwdownloads]`, or `[mwdownloads_verify]`.
* **Backwards Compatible:** Automatically reads files saved by MWDownloads 1.0.0.
* **Block Theme (FSE) & Classic Theme Support:** Works seamlessly with WordPress 7.2 block themes and classic themes.

== Installation ==

1. Upload the `mwdownloads` folder to `/wp-content/plugins/mwdownloads/`, or install the plugin directly from the WordPress plugin directory.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Go to **Downloads -> Add New** to publish your first downloadable file or certificate.
4. Add the **MWDownloads Search** block or the `[search_mwdownload]` shortcode to any page, or visit `/download/`.

== Frequently Asked Questions ==

= Where is the public downloads page? =

MWDownloads automatically registers an archive page at `https://yoursite.com/download/` (visit **Settings -> Permalinks** and click **Save Changes** if needed, though activation flushes rewrite rules automatically).

= Can I embed the search box inside any page? =

Yes. Add the **MWDownloads Search** block in the block editor or paste the shortcode `[search_mwdownload]` into any page or post.

= What shortcode attributes are available? =

You can customize the widget using:
`[search_mwdownload title="Find your Certificate" subtitle="Enter your ID or full name" per_page="10" show_categories="yes" show_initial="no" category=""]`

= Are files from version 1.0.0 still compatible? =

Yes. Version 2.0.0 automatically reads the legacy `mwdownloads_files` metadata created in 1.0.0 and upgrades it to a clean attachment reference whenever you re-save a post.

== Screenshots ==

1. Custom post type Downloads in the WordPress admin.
2. Optional categories for organizing downloads or certificates.
3. Adding a download title (e.g. ID number and recipient name).
4. Attaching a file with the WordPress Media Library selector.
5. Attached file preview inside the metabox.
6. Publishing the download item.
7. Downloads list table with attached file and download counter columns.
8. Live AJAX search in action on the frontend.
9. Public frontend search page.

== Changelog ==

= 2.2.0 =
* Added **Private Vault** storage (`wp-content/uploads/mwdownloads-private/` protected by `.htaccess`, `index.php`, and `web.config`) so files cannot be accessed via direct upload URLs.
* Added **HMAC-Signed Temporary Download Links** (`mwdownloads_serve_file`) with 15-minute expiration, `X-Content-Type-Options: nosniff`, and user binding.
* Added **Email OTP Verification** (`mwdownloads_request_otp` / `mwdownloads_verify_otp`) with masked email display, 60-second cooldown, rate limiting, and single-use 6-digit codes.
* Added **WordPress User Ownership** restriction per download (`_mwdownloads_owner_user_id`), hiding other users' private files from search and downloads.
* Updated Bulk Upload to support per-item recipient email, Email OTP toggle, and Private Vault storage.

= 2.1.1 =
* Added custom WordPress.org plugin directory icon (128x128 & 256x256) and header banners (772x250 & 1544x500).
* Added custom monochrome SVG menu icon in the WordPress admin sidebar.

= 2.1.0 =
* Added **Bulk Upload** page (`Downloads -> Bulk Upload`) with multi-file drag-and-drop, Media Library multi-select, automatic leading ID extraction from filenames, shared category/expiration/PIN options, and progress tracking.
* Added **Certificate Verification** (`[mwdownloads_verify]` shortcode, `mwdownloads/verify` Gutenberg block, auto-generated `MWD-YYYY-XXXXXX` codes, and `?mwd_verify=` link support).
* Added **PDF & Image Preview Modal** right in search results and single download pages.
* Added optional **Access PIN / Password Protection** (hashed with `wp_hash_password`, URLs withheld until unlocked) and **Expiration Dates**.
* Added **Settings & Stats** dashboard (`Downloads -> Settings & Stats`) with KPI cards, Top 5 most downloaded chart, brand accent color picker, partial vs. exact-ID search mode, configurable archive slug, and CSV report export.

= 2.0.1 =
* Fixed Block Theme (FSE) compatibility for `/download/` archive and single download pages using `template_include` (tested with Twenty Twenty-Five and WordPress 7.2).
* Added dedicated `single-download.php` template with clean download card and click tracking.
* Upgraded Gutenberg block `mwdownloads/search` to `api_version 3`, ensured Block Editor stylesheet loading, and added localized Spanish editor labels.
* Added `[mwdownloads]` shortcode alias alongside `[search_mwdownload]`.
* Added helpful focus/prompt feedback when submitting an empty search query.

= 2.0.0 =
* Major modernization for WordPress 7.2 and PHP 7.4–8.x.
* Completely redesigned frontend search UI and WordPress-native admin metabox UI without Bootstrap or jQuery dependencies.
* Added missing frontend/admin JS, CSS, and archive template files (supporting both Block Themes and Classic Themes).
* Added Gutenberg block `mwdownloads/search`, category filter dropdown, pagination ("Load more"), skeleton loaders, and download click counter.
* Hardened security: strict nonce checks, `current_user_can( 'edit_post' )` validation, `absint()` attachment ID storage, full output escaping (`esc_html`, `esc_attr`, `esc_url`), and DOM-safe rendering.
* Replaced `README.md` with compliant WordPress.org `readme.txt` and added Spanish (`es_ES`) translations.
* Preserved full backwards compatibility with v1.0.0 posts and `[search_mwdownload]` shortcode.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 2.2.0 =
Adds Private Vault storage (blocks direct URLs), signed expiring download links, 6-digit Email OTP verification, and per-user download ownership.

= 2.1.0 =
Adds Bulk Upload, Certificate Verification codes & widget, PDF/Image preview modal, optional PIN protection & expiration dates, and Settings & Analytics dashboard with CSV export.

= 2.0.1 =
Fixes `/download/` archive and single view rendering on WordPress Block Themes (FSE), adds Gutenberg block editor styles/translations, and improves search UX.

= 2.0.0 =
Major update with full WordPress 7.2 compatibility, modern UI, security fixes, Gutenberg block support, and all frontend/admin assets included. Existing 1.0.0 downloads remain compatible.
