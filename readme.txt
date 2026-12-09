=== MWDownloads ===
Contributors: amaldom
Donate link: https://masterweb.com.co/
Tags: downloads, certificates, diplomas, ajax search, files
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Upload and manage certificates, diplomas, and documents so visitors can quickly search and download them via a modern AJAX interface.

== Description ==

**MWDownloads** lets you publish certificates, diplomas, and downloadable documents in WordPress and offer a fast, clean search experience to your visitors.

Create a **Download** entry (for example, using the recipient's ID number and full name as the title), attach any file from the WordPress Media Library, and visitors can search and download their file from any page using the `[search_mwdownload]` shortcode, the **MWDownloads Search** Gutenberg block, or the built-in `/download/` archive page.

= Features =

* **Modern, Theme-Safe UI:** Clean search card, skeleton loading states, file-type color badges (PDF, DOCX, XLSX, ZIP, images), and responsive result cards with zero Bootstrap bloat.
* **Live Debounced AJAX Search:** Instant search with request cancellation, category filtering, and "Load more" pagination.
* **Gutenberg Block & Shortcode:** Insert the **MWDownloads Search** block or use `[search_mwdownload]` with optional attributes (`title`, `subtitle`, `placeholder`, `per_page`, `show_categories`, `show_initial`, `category`).
* **Privacy-Minded Defaults:** Excludes download posts from REST API listing and global WordPress search by default, and keeps personal certificates hidden until searched unless `show_initial="yes"` is enabled.
* **Download Counter & Admin Columns:** Displays attached file status and download counts right in the WordPress admin list table.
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

= 2.0.1 =
Fixes `/download/` archive and single view rendering on WordPress Block Themes (FSE), adds Gutenberg block editor styles/translations, and improves search UX.

= 2.0.0 =
Major update with full WordPress 7.2 compatibility, modern UI, security fixes, Gutenberg block support, and all frontend/admin assets included. Existing 1.0.0 downloads remain compatible.
