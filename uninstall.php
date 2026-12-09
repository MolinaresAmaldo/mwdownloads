<?php
/**
 * Uninstall handler for MWDownloads.
 *
 * Keeps existing 'download' posts and attachments intact to prevent accidental data loss.
 *
 * @package MWDownloads
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mwdownloads_version' );
delete_transient( 'mwdownloads_cache' );
