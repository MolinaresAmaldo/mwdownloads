<?php
/**
 * Plugin Name:       MWDownloads
 * Plugin URI:        https://wordpress.org/plugins/mwdownloads/
 * Description:       Upload and manage downloadable files and certificates with private vault storage, email OTP verification, AJAX search, and bulk upload.
 * Version:           2.2.0
 * Requires at least: 6.4
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            Amaldo Molinares
 * Author URI:        https://masterweb.com.co
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mwdownloads
 * Domain Path:       /languages
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MWDOWNLOADS_VERSION', '2.2.0' );
define( 'MWDOWNLOADS_FILE', __FILE__ );
define( 'MWDOWNLOADS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MWDOWNLOADS_URL', plugin_dir_url( __FILE__ ) );

require_once MWDOWNLOADS_DIR . 'includes/class-mwdownloads-settings.php';
require_once MWDOWNLOADS_DIR . 'includes/class-mwdownloads-security.php';
require_once MWDOWNLOADS_DIR . 'includes/class-mwdownloads-cpt.php';
require_once MWDOWNLOADS_DIR . 'includes/class-mwdownloads-metabox.php';
require_once MWDOWNLOADS_DIR . 'includes/class-mwdownloads-bulk.php';
require_once MWDOWNLOADS_DIR . 'includes/class-mwdownloads-assets.php';
require_once MWDOWNLOADS_DIR . 'includes/class-mwdownloads-search.php';

/**
 * Bootstrap the plugin components.
 */
function mwdownloads_bootstrap() {
	load_plugin_textdomain( 'mwdownloads', false, dirname( plugin_basename( MWDOWNLOADS_FILE ) ) . '/languages' );

	( new MWDownloads_Settings() )->register();
	( new MWDownloads_Security() )->register();
	( new MWDownloads_CPT() )->register();
	( new MWDownloads_Metabox() )->register();
	( new MWDownloads_Bulk() )->register();
	( new MWDownloads_Assets() )->register();
	( new MWDownloads_Search() )->register();
}
add_action( 'plugins_loaded', 'mwdownloads_bootstrap' );

/**
 * Flush rewrite rules lazily when the archive slug setting changes.
 */
function mwdownloads_maybe_flush_rewrites() {
	if ( get_transient( 'mwdownloads_flush_rewrites' ) ) {
		delete_transient( 'mwdownloads_flush_rewrites' );
		flush_rewrite_rules();
	}
}
add_action( 'init', 'mwdownloads_maybe_flush_rewrites', 20 );

/**
 * Flush rewrite rules and ensure protected vault directory on activation.
 */
function mwdownloads_activate() {
	MWDownloads_Security::ensure_vault_dir();
	$cpt = new MWDownloads_CPT();
	$cpt->register_post_type();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'mwdownloads_activate' );

/**
 * Flush rewrite rules on plugin deactivation.
 */
function mwdownloads_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'mwdownloads_deactivate' );

/**
 * Add quick links on the Plugins screen.
 *
 * @param array $links Existing plugin action links.
 * @return array
 */
function mwdownloads_plugin_action_links( $links ) {
	$manage_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'edit.php?post_type=download' ) ),
		esc_html__( 'All Downloads', 'mwdownloads' )
	);
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'edit.php?post_type=download&page=mwdownloads-settings' ) ),
		esc_html__( 'Settings', 'mwdownloads' )
	);
	array_unshift( $links, $manage_link, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'mwdownloads_plugin_action_links' );
