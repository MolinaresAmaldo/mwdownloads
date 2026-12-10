<?php
/**
 * Bulk Upload & Batch Import admin page and AJAX handlers.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides multi-file drag-and-drop upload and batch creation of 'download' posts.
 */
class MWDownloads_Bulk {

	/**
	 * Hook into WordPress.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'register_submenu' ) );
		add_action( 'wp_ajax_mwdownloads_bulk_upload_file', array( $this, 'ajax_upload_file' ) );
		add_action( 'wp_ajax_mwdownloads_bulk_create_item', array( $this, 'ajax_create_item' ) );
	}

	/**
	 * Register the Bulk Upload submenu under Downloads.
	 */
	public function register_submenu() {
		add_submenu_page(
			'edit.php?post_type=download',
			__( 'Bulk Upload Downloads', 'mwdownloads' ),
			__( 'Bulk Upload', 'mwdownloads' ),
			'upload_files',
			'mwdownloads-bulk-upload',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render the Bulk Upload admin page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		$vault_default = (bool) MWDownloads_Settings::get( 'private_vault' );
		?>
		<div class="wrap mwd-bulk-wrap" id="mwd-bulk-app">
			<div class="mwd-page-head">
				<div>
					<h1><?php esc_html_e( 'Bulk Upload Certificates & Files', 'mwdownloads' ); ?></h1>
					<p class="description">
						<?php esc_html_e( 'Upload multiple files at once or pick from the Media Library, edit titles/IDs/emails, and publish all downloads with automatic verification codes.', 'mwdownloads' ); ?>
					</p>
				</div>
				<div>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=download' ) ); ?>" class="button button-secondary">
						&larr; <?php esc_html_e( 'All Downloads', 'mwdownloads' ); ?>
					</a>
				</div>
			</div>

			<div class="mwd-panel">
				<div class="mwd-bulk-dropzone" id="mwd-bulk-dropzone">
					<div class="mwd-admin-empty-icon" aria-hidden="true">
						<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
							<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
							<polyline points="17 8 12 3 7 8"></polyline>
							<line x1="12" y1="3" x2="12" y2="15"></line>
						</svg>
					</div>
					<p class="mwd-admin-empty-title"><?php esc_html_e( 'Drop multiple files here to upload', 'mwdownloads' ); ?></p>
					<p class="mwd-admin-empty-desc">
						<?php esc_html_e( 'Tip: Name files like "10456789 - Maria Gomez.pdf" to automatically populate the Document ID and Title.', 'mwdownloads' ); ?>
					</p>
					<div class="mwd-bulk-drop-actions">
						<label class="button button-primary" for="mwd-bulk-file-input">
							<?php esc_html_e( 'Choose files from computer', 'mwdownloads' ); ?>
						</label>
						<input type="file" id="mwd-bulk-file-input" multiple hidden />
						<button type="button" class="button button-secondary" id="mwd-bulk-media-btn">
							<?php esc_html_e( 'Select from Media Library', 'mwdownloads' ); ?>
						</button>
					</div>
				</div>

				<div class="mwd-bulk-options">
					<div class="mwd-admin-field">
						<label for="mwd-bulk-category"><?php esc_html_e( 'Assign Category (Optional)', 'mwdownloads' ); ?></label>
						<?php
						wp_dropdown_categories(
							array(
								'taxonomy'          => 'category',
								'hide_empty'        => false,
								'show_option_none'  => __( 'None', 'mwdownloads' ),
								'option_none_value' => '0',
								'name'              => 'mwd_bulk_category',
								'id'                => 'mwd-bulk-category',
							)
						);
						?>
					</div>

					<div class="mwd-admin-field">
						<label for="mwd-bulk-expires"><?php esc_html_e( 'Shared Expiration Date', 'mwdownloads' ); ?></label>
						<input type="date" id="mwd-bulk-expires" />
					</div>

					<div class="mwd-admin-field">
						<label for="mwd-bulk-passcode"><?php esc_html_e( 'Shared Access PIN (Optional)', 'mwdownloads' ); ?></label>
						<input type="password" id="mwd-bulk-passcode" autocomplete="new-password" placeholder="<?php echo esc_attr__( 'Optional PIN for all items', 'mwdownloads' ); ?>" />
					</div>

					<div class="mwd-admin-field mwd-bulk-check-field">
						<label>
							<input type="checkbox" id="mwd-bulk-extract-id" checked />
							<?php esc_html_e( 'Auto-extract leading ID number from filename', 'mwdownloads' ); ?>
						</label>
						<label>
							<input type="checkbox" id="mwd-bulk-require-otp" />
							<?php esc_html_e( 'Require Email OTP for items with an email', 'mwdownloads' ); ?>
						</label>
						<label>
							<input type="checkbox" id="mwd-bulk-private-vault" <?php checked( $vault_default ); ?> />
							<?php esc_html_e( 'Store uploaded files in Private Vault', 'mwdownloads' ); ?>
						</label>
					</div>
				</div>

				<div class="mwd-bulk-progress-wrap" id="mwd-bulk-progress-wrap" hidden>
					<div class="mwd-bulk-progress-track">
						<div class="mwd-bulk-progress-bar" id="mwd-bulk-progress-bar"></div>
					</div>
					<span id="mwd-bulk-progress-label"></span>
				</div>

				<div class="mwd-bulk-table-wrap" id="mwd-bulk-table-wrap" hidden>
					<table class="widefat striped mwd-bulk-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'File', 'mwdownloads' ); ?></th>
								<th><?php esc_html_e( 'Post Title', 'mwdownloads' ); ?></th>
								<th><?php esc_html_e( 'Document ID', 'mwdownloads' ); ?></th>
								<th><?php esc_html_e( 'Recipient Email', 'mwdownloads' ); ?></th>
								<th><?php esc_html_e( 'Status', 'mwdownloads' ); ?></th>
								<th><?php esc_html_e( 'Action', 'mwdownloads' ); ?></th>
							</tr>
						</thead>
						<tbody id="mwd-bulk-tbody"></tbody>
					</table>

					<div class="mwd-bulk-submit-bar">
						<button type="button" class="button button-primary button-hero" id="mwd-bulk-publish-btn">
							<?php esc_html_e( 'Publish All Downloads', 'mwdownloads' ); ?>
						</button>
						<button type="button" class="button button-link-delete" id="mwd-bulk-clear-btn">
							<?php esc_html_e( 'Clear queue', 'mwdownloads' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Upload a single queued file to the WordPress Media Library.
	 */
	public function ajax_upload_file() {
		check_ajax_referer( 'mwdownloads_bulk_nonce', 'nonce' );

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'mwdownloads' ) ), 403 );
		}

		if ( empty( $_FILES['file'] ) || ! isset( $_FILES['file']['name'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No file received.', 'mwdownloads' ) ), 400 );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_upload( 'file', 0 );
		if ( is_wp_error( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ), 400 );
		}

		$file = MWDownloads_Metabox::get_file_data_from_attachment( $attachment_id );
		wp_send_json_success( $file );
	}

	/**
	 * Create a published 'download' post from an uploaded or existing attachment ID.
	 */
	public function ajax_create_item() {
		check_ajax_referer( 'mwdownloads_bulk_nonce', 'nonce' );

		if ( ! current_user_can( 'publish_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'mwdownloads' ) ), 403 );
		}

		$attachment_id   = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;
		$title           = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$doc_id          = isset( $_POST['doc_id'] ) ? sanitize_text_field( wp_unslash( $_POST['doc_id'] ) ) : '';
		$recipient_email = isset( $_POST['recipient_email'] ) ? sanitize_email( wp_unslash( $_POST['recipient_email'] ) ) : '';
		$require_otp     = isset( $_POST['require_otp'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['require_otp'] ) );
		$store_in_vault  = isset( $_POST['store_in_vault'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['store_in_vault'] ) );
		$category_id     = isset( $_POST['category'] ) ? absint( wp_unslash( $_POST['category'] ) ) : 0;
		$expires_at      = isset( $_POST['expires_at'] ) ? sanitize_text_field( wp_unslash( $_POST['expires_at'] ) ) : '';
		$passcode        = isset( $_POST['passcode'] ) ? trim( (string) wp_unslash( $_POST['passcode'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( $attachment_id <= 0 || 'attachment' !== get_post_type( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid attachment.', 'mwdownloads' ) ), 400 );
		}

		if ( '' === $title ) {
			$title = get_the_title( $attachment_id );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'download',
				'post_status' => 'publish',
				'post_title'  => $title,
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( array( 'message' => $post_id->get_error_message() ), 500 );
		}

		if ( $category_id > 0 ) {
			wp_set_post_categories( $post_id, array( $category_id ) );
		}

		if ( $store_in_vault ) {
			$moved = MWDownloads_Security::move_attachment_to_vault( $post_id, $attachment_id, true );
			if ( ! $moved ) {
				update_post_meta( $post_id, '_mwdownloads_attachment_id', $attachment_id );
			}
		} else {
			update_post_meta( $post_id, '_mwdownloads_attachment_id', $attachment_id );
		}

		if ( '' !== $doc_id ) {
			update_post_meta( $post_id, '_mwdownloads_doc_id', $doc_id );
		}

		if ( '' !== $recipient_email && is_email( $recipient_email ) ) {
			update_post_meta( $post_id, '_mwdownloads_recipient_email', $recipient_email );
			if ( $require_otp ) {
				update_post_meta( $post_id, '_mwdownloads_require_otp', '1' );
			}
		}

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $expires_at ) ) {
			update_post_meta( $post_id, '_mwdownloads_expires_at', $expires_at );
		}

		if ( '' !== $passcode ) {
			update_post_meta( $post_id, '_mwdownloads_passcode_hash', wp_hash_password( $passcode ) );
		}

		$verify_code = MWDownloads_Metabox::generate_verify_code();
		update_post_meta( $post_id, '_mwdownloads_verify_code', $verify_code );

		wp_send_json_success(
			array(
				'post_id'     => $post_id,
				'edit_url'    => get_edit_post_link( $post_id, 'raw' ),
				'verify_code' => $verify_code,
			)
		);
	}
}
