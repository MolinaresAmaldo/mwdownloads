<?php
/**
 * File attachment metabox and normalized file metadata helper.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the file attachment metabox for 'download' posts.
 */
class MWDownloads_Metabox {

	/**
	 * Hook into WordPress.
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );
		add_action( 'save_post_download', array( $this, 'save_metabox' ) );
	}

	/**
	 * Register the attachment metabox on the 'download' post type.
	 */
	public function add_metabox() {
		add_meta_box(
			'mwdownloads_file_metabox',
			__( 'Attached File', 'mwdownloads' ),
			array( $this, 'render_metabox' ),
			'download',
			'normal',
			'high'
		);
	}

	/**
	 * Retrieve normalized file data for a download post, supporting v2 attachment IDs
	 * as well as legacy v1.0.0 CSV post meta.
	 *
	 * @param int $post_id Download post ID.
	 * @return array
	 */
	public static function get_file_data( $post_id ) {
		$post_id       = absint( $post_id );
		$attachment_id = absint( get_post_meta( $post_id, '_mwdownloads_attachment_id', true ) );

		if ( $attachment_id > 0 ) {
			$url = wp_get_attachment_url( $attachment_id );
			if ( $url ) {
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
					'attachment_id' => $attachment_id,
					'title'         => html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ),
					'filename'      => $filename,
					'extension'     => $extension,
					'size'          => $size,
					'url'           => $url,
					'mime'          => (string) get_post_mime_type( $attachment_id ),
					'is_legacy'     => false,
				);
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
					'attachment_id' => 0,
					'title'         => '' !== $title ? $title : $filename,
					'filename'      => $filename,
					'extension'     => $extension,
					'size'          => $size,
					'url'           => $url,
					'mime'          => '',
					'is_legacy'     => true,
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

		$file          = self::get_file_data( (int) $post->ID );
		$has_file      = ! empty( $file ) && ! empty( $file['url'] );
		$attachment_id = $has_file ? (int) $file['attachment_id'] : 0;
		$count         = (int) get_post_meta( (int) $post->ID, '_mwdownloads_count', true );

		$ext      = $has_file && ! empty( $file['extension'] ) ? $file['extension'] : 'FILE';
		$title    = $has_file ? $file['title'] : '';
		$filename = $has_file ? $file['filename'] : '';
		$size     = $has_file ? $file['size'] : '';
		$url      = $has_file ? $file['url'] : '';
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
					</div>
				</div>

				<div class="mwd-admin-card-actions">
					<button type="button" class="button button-secondary" id="mwd-change-file">
						<?php esc_html_e( 'Change file', 'mwdownloads' ); ?>
					</button>
					<a href="<?php echo esc_url( $url ? $url : '#' ); ?>" target="_blank" rel="noopener noreferrer" class="button button-link" id="mwd-preview-file">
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
	 * Save the attached file metadata securely.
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

		if ( $attachment_id > 0 && 'attachment' === get_post_type( $attachment_id ) ) {
			update_post_meta( $post_id, '_mwdownloads_attachment_id', $attachment_id );
			delete_post_meta( $post_id, 'mwdownloads_files' );
			return;
		}

		delete_post_meta( $post_id, '_mwdownloads_attachment_id' );

		if ( '1' === $remove_legacy ) {
			delete_post_meta( $post_id, 'mwdownloads_files' );
		}
	}
}
