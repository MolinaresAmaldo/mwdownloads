<?php
/**
 * Script and style registration and scoped enqueuing.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and enqueues frontend and admin assets only where needed.
 */
class MWDownloads_Assets {

	/**
	 * Hook into WordPress.
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_shared_styles' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
	}

	/**
	 * Register shared frontend stylesheet early on 'init' so register_block_type() can attach it
	 * for both the block editor and frontend.
	 */
	public function register_shared_styles() {
		wp_register_style(
			'mwdownloads-frontend',
			MWDOWNLOADS_URL . 'assets/css/mwdownloads-frontend.css',
			array(),
			MWDOWNLOADS_VERSION
		);

		$brand_css = MWDownloads_Settings::get_inline_brand_css();
		if ( '' !== $brand_css ) {
			wp_add_inline_style( 'mwdownloads-frontend', $brand_css );
		}
	}

	/**
	 * Enqueue admin CSS/JS strictly on 'download' post type and plugin subpages.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		$screen      = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_mwd_hook = in_array(
			$hook,
			array(
				'download_page_mwdownloads-bulk-upload',
				'download_page_mwdownloads-settings',
			),
			true
		);

		if ( ! $is_mwd_hook && ( ! $screen || 'download' !== $screen->post_type ) ) {
			return;
		}

		wp_enqueue_style(
			'mwdownloads-admin',
			MWDOWNLOADS_URL . 'assets/css/mwdownloads-admin.css',
			array(),
			MWDOWNLOADS_VERSION
		);

		if ( in_array( $hook, array( 'post.php', 'post-new.php', 'download_page_mwdownloads-bulk-upload' ), true ) ) {
			wp_enqueue_media();
		}

		wp_enqueue_script(
			'mwdownloads-admin',
			MWDOWNLOADS_URL . 'assets/js/mwdownloads-admin.js',
			array(),
			MWDOWNLOADS_VERSION,
			true
		);

		wp_localize_script(
			'mwdownloads-admin',
			'mwdAdmin',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'bulkNonce'       => wp_create_nonce( 'mwdownloads_bulk_nonce' ),
				'modalTitle'      => __( 'Select or Upload File', 'mwdownloads' ),
				'modalMultiTitle' => __( 'Select Files from Media Library', 'mwdownloads' ),
				'modalButton'     => __( 'Use this file', 'mwdownloads' ),
				'modalMultiBtn'   => __( 'Add selected files', 'mwdownloads' ),
				'copiedText'      => __( 'Copied!', 'mwdownloads' ),
				'copyText'        => __( 'Copy', 'mwdownloads' ),
				'statusPending'   => __( 'Ready', 'mwdownloads' ),
				'statusUploading' => __( 'Uploading...', 'mwdownloads' ),
				'statusCreating'  => __( 'Publishing...', 'mwdownloads' ),
				'statusDone'      => __( 'Published', 'mwdownloads' ),
				'statusError'     => __( 'Error', 'mwdownloads' ),
				'removeLabel'     => __( 'Remove', 'mwdownloads' ),
				'progressLabel'   => __( 'Processed %1$d of %2$d', 'mwdownloads' ),
			)
		);
	}

	/**
	 * Register frontend JS and enqueue automatically on the Downloads archive and single pages.
	 */
	public function register_frontend_assets() {
		if ( ! wp_style_is( 'mwdownloads-frontend', 'registered' ) ) {
			$this->register_shared_styles();
		}

		wp_register_script(
			'mwdownloads-search',
			MWDOWNLOADS_URL . 'assets/js/mwdownloads-search.js',
			array(),
			MWDOWNLOADS_VERSION,
			true
		);

		wp_localize_script(
			'mwdownloads-search',
			'mwdSearch',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'mwdownloads_search_nonce' ),
				'trackNonce' => wp_create_nonce( 'mwdownloads_track_nonce' ),
				'strings'    => array(
					'searching'          => __( 'Searching...', 'mwdownloads' ),
					'noResults'          => __( 'No matching files found', 'mwdownloads' ),
					'noResultsHint'      => __( 'Try a different name, ID number, or keyword.', 'mwdownloads' ),
					'initialPrompt'      => __( 'Enter a name, ID number, or keyword above to find your document.', 'mwdownloads' ),
					'error'              => __( 'Something went wrong while searching. Please try again.', 'mwdownloads' ),
					'retry'              => __( 'Try again', 'mwdownloads' ),
					'download'           => __( 'Download', 'mwdownloads' ),
					'preview'            => __( 'Preview', 'mwdownloads' ),
					'close'              => __( 'Close', 'mwdownloads' ),
					'locked'             => __( 'Protected', 'mwdownloads' ),
					'unlock'             => __( 'Unlock & Download', 'mwdownloads' ),
					'unlockTitle'        => __( 'PIN / Password Required', 'mwdownloads' ),
					'unlockDesc'         => __( 'Enter the access PIN or password to download this file.', 'mwdownloads' ),
					'unlockPlaceholder'  => __( 'Enter PIN or password...', 'mwdownloads' ),
					'unlockButton'       => __( 'Unlock File', 'mwdownloads' ),
					'unlockWrong'        => __( 'Incorrect PIN or password. Please try again.', 'mwdownloads' ),
					'otpButton'          => __( 'Verify Email & Download', 'mwdownloads' ),
					'otpTitle'           => __( 'Email Verification Required', 'mwdownloads' ),
					'otpDesc'            => __( 'To protect your privacy, we will send a 6-digit verification code to the registered email:', 'mwdownloads' ),
					'otpSendBtn'         => __( 'Send Code by Email', 'mwdownloads' ),
					'otpSending'         => __( 'Sending code...', 'mwdownloads' ),
					'otpSentHint'        => __( 'Enter the 6-digit code sent to %s:', 'mwdownloads' ),
					'otpCodePlaceholder' => __( '000000', 'mwdownloads' ),
					'otpVerifyBtn'       => __( 'Verify & Download', 'mwdownloads' ),
					'otpResendBtn'       => __( 'Resend code', 'mwdownloads' ),
					'loginToDownload'    => __( 'Log in to Download', 'mwdownloads' ),
					'expired'            => __( 'Expired', 'mwdownloads' ),
					'verifyChecking'     => __( 'Verifying code...', 'mwdownloads' ),
					'verifyValid'        => __( 'Valid Certificate', 'mwdownloads' ),
					'verifyExpired'      => __( 'Expired Certificate', 'mwdownloads' ),
					'verifyNotFound'     => __( 'Verification code not found', 'mwdownloads' ),
					'verifyCodeLabel'    => __( 'Code', 'mwdownloads' ),
					'docIdLabel'         => __( 'ID', 'mwdownloads' ),
					'issueDateLabel'     => __( 'Issued', 'mwdownloads' ),
					'expiresLabel'       => __( 'Expires', 'mwdownloads' ),
					'loadMore'           => __( 'Load more results', 'mwdownloads' ),
					'resultsSingular'    => __( '%d result found', 'mwdownloads' ),
					'resultsPlural'      => __( '%d results found', 'mwdownloads' ),
					'clear'              => __( 'Clear search', 'mwdownloads' ),
				),
			)
		);

		if ( is_post_type_archive( 'download' ) || is_singular( 'download' ) ) {
			wp_enqueue_style( 'mwdownloads-frontend' );
			wp_enqueue_script( 'mwdownloads-search' );
		}
	}
}
