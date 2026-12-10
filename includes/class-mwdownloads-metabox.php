<?php
/**
 * File attachment metabox, certificate fields, vault storage, OTP, owner, passcode lock, and expiration.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the file attachment & security/verification metabox for 'download' posts.
 */
class MWDownloads_Metabox {

	/**
	 * Hook into WordPress.
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );
		add_action( 'save_post_download', array( $this, 'save_metabox' ) );
		add_action( 'before_delete_post', array( $this, 'cleanup_on_delete' ) );
	}

	/**
	 * Register the attachment metabox on the 'download' post type.
	 */
	public function add_metabox() {
		add_meta_box(
			'mwdownloads_file_metabox',
			__( 'Attached File & Certificate Security', 'mwdownloads' ),
			array( $this, 'render_metabox' ),
			'download',
			'normal',
			'high'
		);
	}

	/**
	 * Delete any private vault file when a download post is permanently deleted.
	 *
	 * @param int $post_id Post ID being deleted.
	 */
	public function cleanup_on_delete( $post_id ) {
		if ( 'download' === get_post_type( $post_id ) ) {
			MWDownloads_Security::delete_vault_file( (int) $post_id );
		}
	}

	/**
	 * Generate a unique verification code in format MWD-YYYY-XXXXXX.
	 *
	 * @return string
	 */
	public static function generate_verify_code() {
		$token = strtoupper( wp_generate_password( 6, false, false ) );
		return sprintf( 'MWD-%s-%s', gmdate( 'Y' ), $token );
	}

	/**
	 * Get the document / ID number associated with a download post.
	 *
	 * @param int $post_id Download post ID.
	 * @return string
	 */
	public static function get_doc_id( $post_id ) {
		return (string) get_post_meta( absint( $post_id ), '_mwdownloads_doc_id', true );
	}

	/**
	 * Get the verification code associated with a download post.
	 *
	 * @param int $post_id Download post ID.
	 * @return string
	 */
	public static function get_verify_code( $post_id ) {
		return (string) get_post_meta( absint( $post_id ), '_mwdownloads_verify_code', true );
	}

	/**
	 * Build the direct verification URL for a download post.
	 *
	 * @param int $post_id Download post ID.
	 * @return string
	 */
	public static function get_verify_url( $post_id ) {
		$code = self::get_verify_code( $post_id );
		if ( '' === $code ) {
			return '';
		}
		$base = get_post_type_archive_link( 'download' );
		if ( ! $base ) {
			$base = home_url( '/' );
		}
		return add_query_arg( 'mwd_verify', rawurlencode( $code ), $base );
	}

	/**
	 * Get the optional recipient email associated with a download post.
	 *
	 * @param int $post_id Download post ID.
	 * @return string
	 */
	public static function get_recipient_email( $post_id ) {
		return (string) get_post_meta( absint( $post_id ), '_mwdownloads_recipient_email', true );
	}

	/**
	 * Determine whether email OTP verification is required before downloading.
	 *
	 * @param int $post_id Download post ID.
	 * @return bool
	 */
	public static function requires_otp( $post_id ) {
		$post_id = absint( $post_id );
		return '1' === (string) get_post_meta( $post_id, '_mwdownloads_require_otp', true )
			&& is_email( self::get_recipient_email( $post_id ) );
	}

	/**
	 * Get the WordPress user ID that owns this download (0 if unrestricted).
	 *
	 * @param int $post_id Download post ID.
	 * @return int
	 */
	public static function get_owner_user_id( $post_id ) {
		return absint( get_post_meta( absint( $post_id ), '_mwdownloads_owner_user_id', true ) );
	}

	/**
	 * Get the optional expiration date (YYYY-MM-DD).
	 *
	 * @param int $post_id Download post ID.
	 * @return string
	 */
	public static function get_expires_at( $post_id ) {
		return (string) get_post_meta( absint( $post_id ), '_mwdownloads_expires_at', true );
	}

	/**
	 * Determine whether a download post is expired.
	 *
	 * @param int $post_id Download post ID.
	 * @return bool
	 */
	public static function is_expired( $post_id ) {
		$expires = self::get_expires_at( $post_id );
		if ( '' === $expires ) {
			return false;
		}
		return $expires < current_time( 'Y-m-d' );
	}

	/**
	 * Determine whether a download post is protected by a passcode/PIN.
	 *
	 * @param int $post_id Download post ID.
	 * @return bool
	 */
	public static function is_locked( $post_id ) {
		return '' !== (string) get_post_meta( absint( $post_id ), '_mwdownloads_passcode_hash', true );
	}

	/**
	 * Verify a user-submitted passcode against the stored hash.
	 *
	 * @param int    $post_id Download post ID.
	 * @param string $plain   Submitted plain passcode.
	 * @return bool
	 */
	public static function verify_passcode( $post_id, $plain ) {
		$hash = (string) get_post_meta( absint( $post_id ), '_mwdownloads_passcode_hash', true );
		if ( '' === $hash || '' === $plain ) {
			return false;
		}
		return wp_check_password( (string) $plain, $hash );
	}

	/**
	 * Determine the effective protection gate for a download post.
	 *
	 * @param int $post_id Download post ID.
	 * @return string 'owner'|'otp'|'pin'|'none'
	 */
	public static function get_protection_type( $post_id ) {
		$post_id  = absint( $post_id );
		$owner_id = self::get_owner_user_id( $post_id );

		if ( $owner_id > 0 && get_current_user_id() !== $owner_id && ! current_user_can( 'edit_others_posts' ) ) {
			return 'owner';
		}
		if ( self::requires_otp( $post_id ) ) {
			return 'otp';
		}
		if ( self::is_locked( $post_id ) ) {
			return 'pin';
		}
		return 'none';
	}

	/**
	 * Build normalized file metadata array from an attachment ID.
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return array
	 */
	public static function get_file_data_from_attachment( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 ) {
			return array();
		}

		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return array();
		}

		$file_path = get_attached_file( $attachment_id );
		$filename  = $file_path ? wp_basename( $file_path ) : wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$extension = strtoupper( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
		$size      = '';

		if ( $file_path && file_exists( $file_path ) ) {
			$bytes = filesize( $file_path );
			if ( false !== $bytes ) {
				$size = (string) size_format( $bytes, 1 );
			}
		}

		$title = get_the_title( $attachment_id );
		if ( '' === $title ) {
			$title = $filename;
		}

		return array(
			'attachment_id'     => $attachment_id,
			'title'             => html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ),
			'filename'          => $filename,
			'extension'         => $extension,
			'size'              => $size,
			'url'               => $url,
			'admin_preview_url' => $url,
			'mime'              => (string) get_post_mime_type( $attachment_id ),
			'in_vault'          => false,
			'is_legacy'         => false,
		);
	}

	/**
	 * Retrieve normalized file data for a download post (Private Vault -> Attachment ID -> Legacy v1.0.0).
	 *
	 * @param int $post_id Download post ID.
	 * @return array
	 */
	public static function get_file_data( $post_id ) {
		$post_id    = absint( $post_id );
		$vault_path = MWDownloads_Security::get_vault_file_path( $post_id );

		if ( '' !== $vault_path ) {
			$meta      = get_post_meta( $post_id, '_mwdownloads_vault_meta', true );
			$meta      = is_array( $meta ) ? $meta : array();
			$filename  = ! empty( $meta['filename'] ) ? $meta['filename'] : wp_basename( $vault_path );
			$extension = ! empty( $meta['extension'] ) ? $meta['extension'] : strtoupper( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
			$size      = ! empty( $meta['size'] ) ? $meta['size'] : (string) size_format( (int) filesize( $vault_path ), 1 );
			$preview   = MWDownloads_Security::build_download_url( $post_id, 'inline', 3600 );

			return array(
				'attachment_id'     => 0,
				'title'             => ! empty( $meta['title'] ) ? $meta['title'] : $filename,
				'filename'          => $filename,
				'extension'         => $extension,
				'size'              => $size,
				'url'               => '',
				'admin_preview_url' => $preview,
				'mime'              => ! empty( $meta['mime'] ) ? $meta['mime'] : 'application/octet-stream',
				'in_vault'          => true,
				'is_legacy'         => false,
			);
		}

		$attachment_id = absint( get_post_meta( $post_id, '_mwdownloads_attachment_id', true ) );
		if ( $attachment_id > 0 ) {
			$att_data = self::get_file_data_from_attachment( $attachment_id );
			if ( ! empty( $att_data ) ) {
				return $att_data;
			}
		}

		// Legacy v1.0.0 fallback: comma-separated string "title,filename,weight,url".
		$legacy_raw = get_post_meta( $post_id, 'mwdownloads_files', true );
		if ( is_string( $legacy_raw ) && '' !== trim( $legacy_raw ) ) {
			$parts     = explode( ',', $legacy_raw );
			$title     = isset( $parts[0] ) ? trim( $parts[0] ) : '';
			$filename  = isset( $parts[1] ) ? trim( $parts[1] ) : '';
			$size      = isset( $parts[2] ) ? trim( $parts[2] ) : '';
			$url       = isset( $parts[3] ) ? trim( $parts[3] ) : '';
			$extension = $filename ? strtoupper( (string) pathinfo( $filename, PATHINFO_EXTENSION ) ) : '';

			if ( '' !== $url ) {
				return array(
					'attachment_id'     => 0,
					'title'             => '' !== $title ? $title : $filename,
					'filename'          => $filename,
					'extension'         => $extension,
					'size'              => $size,
					'url'               => $url,
					'admin_preview_url' => $url,
					'mime'              => '',
					'in_vault'          => false,
					'is_legacy'         => true,
				);
			}
		}

		return array();
	}

	/**
	 * Render the metabox HTML.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function render_metabox( $post ) {
		wp_nonce_field( 'mwdownloads_save_file', 'mwdownloads_file_nonce' );

		$post_id       = (int) $post->ID;
		$file          = self::get_file_data( $post_id );
		$has_file      = ! empty( $file ) && ( ! empty( $file['url'] ) || ! empty( $file['in_vault'] ) );
		$in_vault      = ! empty( $file['in_vault'] );
		$attachment_id = $has_file ? (int) $file['attachment_id'] : 0;
		$count         = (int) get_post_meta( $post_id, '_mwdownloads_count', true );

		$ext      = $has_file && ! empty( $file['extension'] ) ? $file['extension'] : 'FILE';
		$title    = $has_file ? $file['title'] : '';
		$filename = $has_file ? $file['filename'] : '';
		$size     = $has_file ? $file['size'] : '';
		$preview  = $has_file && ! empty( $file['admin_preview_url'] ) ? $file['admin_preview_url'] : '';

		$doc_id          = self::get_doc_id( $post_id );
		$verify_code     = self::get_verify_code( $post_id );
		$verify_url      = self::get_verify_url( $post_id );
		$expires_at      = self::get_expires_at( $post_id );
		$is_locked       = self::is_locked( $post_id );
		$recipient_email = self::get_recipient_email( $post_id );
		$require_otp     = '1' === (string) get_post_meta( $post_id, '_mwdownloads_require_otp', true );
		$owner_user_id   = self::get_owner_user_id( $post_id );
		$vault_default   = $in_vault || (bool) MWDownloads_Settings::get( 'private_vault' );
		?>
		<div class="mwd-admin-metabox" id="mwd-admin-metabox">
			<input type="hidden" id="mwdownloads_attachment_id" name="mwdownloads_attachment_id" value="<?php echo esc_attr( (string) $attachment_id ); ?>" />
			<input type="hidden" id="mwdownloads_remove_legacy" name="mwdownloads_remove_legacy" value="0" />

			<div class="mwd-admin-card" id="mwd-admin-card" <?php echo $has_file ? '' : 'hidden'; ?>>
				<div class="mwd-admin-card-icon">
					<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
						<polyline points="14 2 14 8 20 8"></polyline>
						<line x1="16" y1="13" x2="8" y2="13"></line>
						<line x1="16" y1="17" x2="8" y2="17"></line>
					</svg>
					<span class="mwd-admin-ext" id="mwd-admin-ext"><?php echo esc_html( $ext ); ?></span>
				</div>

				<div class="mwd-admin-card-meta">
					<div class="mwd-admin-card-title" id="mwd-admin-title"><?php echo esc_html( $title ); ?></div>
					<div class="mwd-admin-card-sub">
						<span id="mwd-admin-filename"><?php echo esc_html( $filename ); ?></span>
						<span class="mwd-admin-size-pill" id="mwd-admin-size" <?php echo '' !== $size ? '' : 'hidden'; ?>><?php echo esc_html( $size ); ?></span>
						<?php if ( $in_vault ) : ?>
							<span class="mwd-badge-vault"><?php esc_html_e( 'Private Vault', 'mwdownloads' ); ?></span>
						<?php endif; ?>
					</div>
				</div>

				<div class="mwd-admin-card-actions">
					<button type="button" class="button button-secondary" id="mwd-change-file">
						<?php esc_html_e( 'Change file', 'mwdownloads' ); ?>
					</button>
					<a href="<?php echo esc_url( $preview ? $preview : '#' ); ?>" target="_blank" rel="noopener noreferrer" class="button button-link" id="mwd-preview-file">
						<?php esc_html_e( 'Preview', 'mwdownloads' ); ?>
					</a>
					<button type="button" class="button button-link-delete" id="mwd-remove-file">
						<?php esc_html_e( 'Remove', 'mwdownloads' ); ?>
					</button>
				</div>
			</div>

			<div class="mwd-admin-empty" id="mwd-admin-empty" <?php echo $has_file ? 'hidden' : ''; ?>>
				<div class="mwd-admin-empty-icon" aria-hidden="true">
					<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
						<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
						<polyline points="17 8 12 3 7 8"></polyline>
						<line x1="12" y1="3" x2="12" y2="15"></line>
					</svg>
				</div>
				<p class="mwd-admin-empty-title"><?php esc_html_e( 'No file attached yet', 'mwdownloads' ); ?></p>
				<p class="mwd-admin-empty-desc"><?php esc_html_e( 'Select a PDF, document, image, or archive from the Media Library.', 'mwdownloads' ); ?></p>
				<button type="button" class="button button-primary" id="mwd-select-file">
					<?php esc_html_e( 'Select file', 'mwdownloads' ); ?>
				</button>
			</div>

			<div class="mwd-vault-toggle-row">
				<label class="mwd-inline-check">
					<input type="checkbox" name="mwdownloads_store_in_vault" value="1" <?php checked( $vault_default ); ?> />
					<strong><?php esc_html_e( 'Protect in Private Vault', 'mwdownloads' ); ?></strong> &mdash;
					<?php esc_html_e( 'Move file out of public Media Library into blocked storage (accessible only via signed links).', 'mwdownloads' ); ?>
				</label>
			</div>

			<div class="mwd-admin-fields-grid">
				<div class="mwd-admin-field">
					<label for="mwdownloads_doc_id"><?php esc_html_e( 'ID / Document Number', 'mwdownloads' ); ?></label>
					<input
						type="text"
						id="mwdownloads_doc_id"
						name="mwdownloads_doc_id"
						value="<?php echo esc_attr( $doc_id ); ?>"
						placeholder="<?php echo esc_attr__( 'e.g. 10456789', 'mwdownloads' ); ?>"
						class="regular-text"
					/>
					<span class="description"><?php esc_html_e( 'Optional recipient ID or reference number for fast lookup.', 'mwdownloads' ); ?></span>
				</div>

				<div class="mwd-admin-field">
					<label for="mwdownloads_recipient_email"><?php esc_html_e( 'Recipient Email (for OTP)', 'mwdownloads' ); ?></label>
					<input
						type="email"
						id="mwdownloads_recipient_email"
						name="mwdownloads_recipient_email"
						value="<?php echo esc_attr( $recipient_email ); ?>"
						placeholder="<?php echo esc_attr__( 'recipient@example.com', 'mwdownloads' ); ?>"
						class="regular-text"
					/>
					<label class="mwd-inline-check">
						<input type="checkbox" name="mwdownloads_require_otp" value="1" <?php checked( $require_otp ); ?> />
						<?php esc_html_e( 'Require 6-digit Email OTP verification before download', 'mwdownloads' ); ?>
					</label>
				</div>

				<div class="mwd-admin-field">
					<label for="mwdownloads_owner_user_id"><?php esc_html_e( 'WordPress User Owner (Optional)', 'mwdownloads' ); ?></label>
					<?php
					wp_dropdown_users(
						array(
							'name'              => 'mwdownloads_owner_user_id',
							'id'                => 'mwdownloads_owner_user_id',
							'selected'          => $owner_user_id,
							'show_option_none'  => __( 'Anyone (no user restriction)', 'mwdownloads' ),
							'option_none_value' => '0',
						)
					);
					?>
					<span class="description"><?php esc_html_e( 'If set, only this logged-in user can view and download the file.', 'mwdownloads' ); ?></span>
				</div>

				<div class="mwd-admin-field">
					<label for="mwdownloads_passcode">
						<?php esc_html_e( 'Access PIN / Password (Optional)', 'mwdownloads' ); ?>
						<?php if ( $is_locked ) : ?>
							<span class="mwd-badge-locked"><?php esc_html_e( 'Protected', 'mwdownloads' ); ?></span>
						<?php endif; ?>
					</label>
					<input
						type="password"
						id="mwdownloads_passcode"
						name="mwdownloads_passcode"
						value=""
						autocomplete="new-password"
						placeholder="<?php echo esc_attr( $is_locked ? __( 'Leave blank to keep current PIN', 'mwdownloads' ) : __( 'Set a PIN to protect download', 'mwdownloads' ) ); ?>"
					/>
					<?php if ( $is_locked ) : ?>
						<label class="mwd-inline-check">
							<input type="checkbox" name="mwdownloads_clear_passcode" value="1" />
							<?php esc_html_e( 'Remove password protection', 'mwdownloads' ); ?>
						</label>
					<?php endif; ?>
				</div>

				<div class="mwd-admin-field">
					<label for="mwdownloads_expires_at"><?php esc_html_e( 'Expiration Date (Optional)', 'mwdownloads' ); ?></label>
					<input
						type="date"
						id="mwdownloads_expires_at"
						name="mwdownloads_expires_at"
						value="<?php echo esc_attr( $expires_at ); ?>"
					/>
					<span class="description"><?php esc_html_e( 'Leave blank for no expiration.', 'mwdownloads' ); ?></span>
				</div>

				<div class="mwd-admin-field">
					<label><?php esc_html_e( 'Verification Code', 'mwdownloads' ); ?></label>
					<?php if ( '' !== $verify_code ) : ?>
						<div class="mwd-verify-pill-row">
							<code><?php echo esc_html( $verify_code ); ?></code>
							<?php if ( $verify_url ) : ?>
								<button
									type="button"
									class="button button-small mwd-copy-btn"
									data-copy="<?php echo esc_attr( $verify_url ); ?>"
									data-copied="<?php echo esc_attr__( 'Copied!', 'mwdownloads' ); ?>"
								>
									<?php esc_html_e( 'Copy verify link', 'mwdownloads' ); ?>
								</button>
							<?php endif; ?>
						</div>
						<label class="mwd-inline-check">
							<input type="checkbox" name="mwdownloads_regenerate_code" value="1" />
							<?php esc_html_e( 'Regenerate verification code on save', 'mwdownloads' ); ?>
						</label>
					<?php else : ?>
						<span class="description"><?php esc_html_e( 'A unique code (MWD-YYYY-XXXXXX) will be generated automatically on save.', 'mwdownloads' ); ?></span>
					<?php endif; ?>
				</div>
			</div>

			<div class="mwd-admin-footer">
				<span class="mwd-admin-stat">
					<?php
					printf(
						/* translators: %s: formatted download count */
						esc_html__( 'Total downloads: %s', 'mwdownloads' ),
						'<strong>' . esc_html( number_format_i18n( $count ) ) . '</strong>'
					);
					?>
				</span>
				<span class="mwd-admin-shortcode-wrap">
					<?php esc_html_e( 'Shortcode:', 'mwdownloads' ); ?>
					<code>[search_mwdownload]</code>
					<button type="button" class="button button-small mwd-copy-btn" data-copy="[search_mwdownload]" data-copied="<?php echo esc_attr__( 'Copied!', 'mwdownloads' ); ?>">
						<?php esc_html_e( 'Copy', 'mwdownloads' ); ?>
					</button>
				</span>
			</div>
		</div>
		<?php
	}

	/**
	 * Save the attached file, vault state, and certificate security metadata.
	 *
	 * @param int $post_id Post ID being saved.
	 */
	public function save_metabox( $post_id ) {
		if ( ! isset( $_POST['mwdownloads_file_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['mwdownloads_file_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'mwdownloads_save_file' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$attachment_id = isset( $_POST['mwdownloads_attachment_id'] )
			? absint( wp_unslash( $_POST['mwdownloads_attachment_id'] ) )
			: 0;

		$remove_legacy = isset( $_POST['mwdownloads_remove_legacy'] )
			? sanitize_text_field( wp_unslash( $_POST['mwdownloads_remove_legacy'] ) )
			: '0';

		$store_in_vault = ! empty( $_POST['mwdownloads_store_in_vault'] );

		if ( $attachment_id > 0 && 'attachment' === get_post_type( $attachment_id ) ) {
			if ( $store_in_vault ) {
				$moved = MWDownloads_Security::move_attachment_to_vault( $post_id, $attachment_id, true );
				if ( ! $moved ) {
					update_post_meta( $post_id, '_mwdownloads_attachment_id', $attachment_id );
				}
			} else {
				MWDownloads_Security::delete_vault_file( $post_id );
				update_post_meta( $post_id, '_mwdownloads_attachment_id', $attachment_id );
			}
			delete_post_meta( $post_id, 'mwdownloads_files' );
		} elseif ( '1' === $remove_legacy ) {
			delete_post_meta( $post_id, '_mwdownloads_attachment_id' );
			delete_post_meta( $post_id, 'mwdownloads_files' );
			MWDownloads_Security::delete_vault_file( $post_id );
		}

		// Save Document / ID number.
		if ( isset( $_POST['mwdownloads_doc_id'] ) ) {
			$doc_id = sanitize_text_field( wp_unslash( $_POST['mwdownloads_doc_id'] ) );
			if ( '' !== $doc_id ) {
				update_post_meta( $post_id, '_mwdownloads_doc_id', $doc_id );
			} else {
				delete_post_meta( $post_id, '_mwdownloads_doc_id' );
			}
		}

		// Save Recipient Email & OTP flag.
		if ( isset( $_POST['mwdownloads_recipient_email'] ) ) {
			$email = sanitize_email( wp_unslash( $_POST['mwdownloads_recipient_email'] ) );
			if ( '' !== $email && is_email( $email ) ) {
				update_post_meta( $post_id, '_mwdownloads_recipient_email', $email );
			} else {
				delete_post_meta( $post_id, '_mwdownloads_recipient_email' );
			}
		}

		if ( ! empty( $_POST['mwdownloads_require_otp'] ) ) {
			update_post_meta( $post_id, '_mwdownloads_require_otp', '1' );
		} else {
			delete_post_meta( $post_id, '_mwdownloads_require_otp' );
		}

		// Save WordPress User Owner.
		if ( isset( $_POST['mwdownloads_owner_user_id'] ) ) {
			$owner_id = absint( wp_unslash( $_POST['mwdownloads_owner_user_id'] ) );
			if ( $owner_id > 0 && get_userdata( $owner_id ) ) {
				update_post_meta( $post_id, '_mwdownloads_owner_user_id', $owner_id );
			} else {
				delete_post_meta( $post_id, '_mwdownloads_owner_user_id' );
			}
		}

		// Save Expiration date (YYYY-MM-DD).
		if ( isset( $_POST['mwdownloads_expires_at'] ) ) {
			$expires = sanitize_text_field( wp_unslash( $_POST['mwdownloads_expires_at'] ) );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $expires ) ) {
				update_post_meta( $post_id, '_mwdownloads_expires_at', $expires );
			} else {
				delete_post_meta( $post_id, '_mwdownloads_expires_at' );
			}
		}

		// Save or clear Passcode / PIN hash.
		if ( ! empty( $_POST['mwdownloads_clear_passcode'] ) ) {
			delete_post_meta( $post_id, '_mwdownloads_passcode_hash' );
		} elseif ( isset( $_POST['mwdownloads_passcode'] ) ) {
			$passcode = trim( (string) wp_unslash( $_POST['mwdownloads_passcode'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( '' !== $passcode ) {
				update_post_meta( $post_id, '_mwdownloads_passcode_hash', wp_hash_password( $passcode ) );
			}
		}

		// Auto-generate or regenerate verification code.
		$existing_code = self::get_verify_code( $post_id );
		if ( '' === $existing_code || ! empty( $_POST['mwdownloads_regenerate_code'] ) ) {
			update_post_meta( $post_id, '_mwdownloads_verify_code', self::generate_verify_code() );
		}
	}
}
