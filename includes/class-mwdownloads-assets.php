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
	}

	/**
	 * Enqueue admin CSS/JS strictly on 'download' post type screens.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'download' !== $screen->post_type ) {
			return;
		}

		if ( in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			wp_enqueue_style(
				'mwdownloads-admin',
				MWDOWNLOADS_URL . 'assets/css/mwdownloads-admin.css',
				array(),
				MWDOWNLOADS_VERSION
			);
		}

		if ( in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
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
					'modalTitle'  => __( 'Select or Upload File', 'mwdownloads' ),
					'modalButton' => __( 'Use this file', 'mwdownloads' ),
					'copiedText'  => __( 'Copied!', 'mwdownloads' ),
					'copyText'    => __( 'Copy', 'mwdownloads' ),
				)
			);
		}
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
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'mwdownloads_search_nonce' ),
				'trackNonce'      => wp_create_nonce( 'mwdownloads_track_nonce' ),
				'strings'         => array(
					'searching'       => __( 'Searching...', 'mwdownloads' ),
					'noResults'       => __( 'No matching files found', 'mwdownloads' ),
					'noResultsHint'   => __( 'Try a different name, ID number, or keyword.', 'mwdownloads' ),
					'initialPrompt'   => __( 'Enter a name, ID number, or keyword above to find your document.', 'mwdownloads' ),
					'error'           => __( 'Something went wrong while searching. Please try again.', 'mwdownloads' ),
					'retry'           => __( 'Try again', 'mwdownloads' ),
					'download'        => __( 'Download', 'mwdownloads' ),
					'loadMore'        => __( 'Load more results', 'mwdownloads' ),
					'resultsSingular' => __( '%d result found', 'mwdownloads' ),
					'resultsPlural'   => __( '%d results found', 'mwdownloads' ),
					'clear'           => __( 'Clear search', 'mwdownloads' ),
				),
			)
		);

		if ( is_post_type_archive( 'download' ) || is_singular( 'download' ) ) {
			wp_enqueue_style( 'mwdownloads-frontend' );
			wp_enqueue_script( 'mwdownloads-search' );
		}
	}
}
