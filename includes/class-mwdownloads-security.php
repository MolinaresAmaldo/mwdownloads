<?php
/**
 * Private Vault storage, HMAC-signed temporary URLs, secure PHP file proxy, and Email OTP verification.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles private file storage, signed streaming, and recipient email OTP verification.
 */
class MWDownloads_Security {

	/**
	 * Hook into WordPress AJAX endpoints.
	 */
	public function register() {
		add_action( 'wp_ajax_mwdownloads_serve_file', array( $this, 'ajax_serve_file' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_serve_file', array( $this, 'ajax_serve_file' ) );

		add_action( 'wp_ajax_mwdownloads_request_otp', array( $this, 'ajax_request_otp' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_request_otp', array( $this, 'ajax_request_otp' ) );

		add_action( 'wp_ajax_mwdownloads_verify_otp', array( $this, 'ajax_verify_otp' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_verify_otp', array( $this, 'ajax_verify_otp' ) );
	}

	/**
	 * Return the absolute path to the private vault directory.
	 *
	 * @return string
	 */
	public static function get_vault_dir() {
		$upload_dir = wp_upload_dir();
		return trailingslashit( $upload_dir['basedir'] ) . 'mwdownloads-private/';
	}

	/**
	 * Check whether the private vault directory and .htaccess protection exist.
	 *
	 * @return bool
	 */
	public static function is_vault_protected() {
		$dir = self::get_vault_dir();
		return file_exists( $dir . '.htaccess' ) && file_exists( $dir . 'index.php' );
	}

	/**
	 * Ensure the private vault directory exists with Apache, Nginx/index, and IIS protection files.
	 *
	 * @return bool
	 */
	public static function ensure_vault_dir() {
		$dir = self::get_vault_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		$htaccess = $dir . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			$rules  = "Options -Indexes\n";
			$rules .= "<IfModule mod_authz_core.c>\n";
			$rules .= "\tRequire all denied\n";
			$rules .= "</IfModule>\n";
			$rules .= "<IfModule !mod_authz_core.c>\n";
			$rules .= "\tOrder deny,allow\n";
			$rules .= "\tDeny from all\n";
			$rules .= "</IfModule>\n";
			file_put_contents( $htaccess, $rules ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		$index_file = $dir . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			file_put_contents( $index_file, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		$web_config = $dir . 'web.config';
		if ( ! file_exists( $web_config ) ) {
			$iis = "<configuration>\n\t<system.webServer>\n\t\t<authorization>\n\t\t\t<deny users=\"*\" />\n\t\t</authorization>\n\t</system.webServer>\n</configuration>\n";
			file_put_contents( $web_config, $iis ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		return true;
	}

	/**
	 * Copy an attachment file into the private vault and optionally delete the public Media Library copy.
	 *
	 * @param int  $post_id            Download post ID.
	 * @param int  $attachment_id      Media Library attachment ID.
	 * @param bool $delete_public_copy Whether to remove the public attachment after copying.
	 * @return bool
	 */
	public static function move_attachment_to_vault( $post_id, $attachment_id, $delete_public_copy = true ) {
		$post_id       = absint( $post_id );
		$attachment_id = absint( $attachment_id );

		if ( $post_id <= 0 || $attachment_id <= 0 ) {
			return false;
		}

		$src_path = get_attached_file( $attachment_id );
		if ( ! $src_path || ! file_exists( $src_path ) || ! is_readable( $src_path ) ) {
			return false;
		}

		if ( ! self::ensure_vault_dir() ) {
			return false;
		}

		$att_data = MWDownloads_Metabox::get_file_data_from_attachment( $attachment_id );
		$filename = ! empty( $att_data['filename'] ) ? $att_data['filename'] : wp_basename( $src_path );
		$token    = strtolower( wp_generate_password( 16, false, false ) );
		$dest_name = sprintf( '%d-%s-%s', $post_id, $token, sanitize_file_name( $filename ) );
		$dest_path = self::get_vault_dir() . $dest_name;

		if ( ! copy( $src_path, $dest_path ) ) {
			return false;
		}

		// Clean any previous vault file for this post before saving the new reference.
		self::delete_vault_file( $post_id );

		$meta = array(
			'title'     => ! empty( $att_data['title'] ) ? $att_data['title'] : $filename,
			'filename'  => $filename,
			'extension' => ! empty( $att_data['extension'] ) ? $att_data['extension'] : strtoupper( (string) pathinfo( $filename, PATHINFO_EXTENSION ) ),
			'size'      => ! empty( $att_data['size'] ) ? $att_data['size'] : '',
			'mime'      => ! empty( $att_data['mime'] ) ? $att_data['mime'] : 'application/octet-stream',
		);

		update_post_meta( $post_id, '_mwdownloads_vault_file', $dest_name );
		update_post_meta( $post_id, '_mwdownloads_vault_meta', $meta );

		if ( $delete_public_copy ) {
			wp_delete_attachment( $attachment_id, true );
			delete_post_meta( $post_id, '_mwdownloads_attachment_id' );
		}

		return true;
	}

	/**
	 * Resolve and validate the vault file path for a post (prevents path traversal).
	 *
	 * @param int $post_id Download post ID.
	 * @return string Empty string if not found or invalid.
	 */
	public static function get_vault_file_path( $post_id ) {
		$basename = (string) get_post_meta( absint( $post_id ), '_mwdownloads_vault_file', true );
		if ( '' === $basename ) {
			return '';
		}

		$vault_real = realpath( self::get_vault_dir() );
		if ( false === $vault_real ) {
			return '';
		}

		$target_real = realpath( $vault_real . DIRECTORY_SEPARATOR . wp_basename( $basename ) );
		if ( false === $target_real || 0 !== strpos( $target_real, $vault_real . DIRECTORY_SEPARATOR ) ) {
			return '';
		}

		return is_file( $target_real ) && is_readable( $target_real ) ? $target_real : '';
	}

	/**
	 * Delete the vault file and metadata associated with a download post.
	 *
	 * @param int $post_id Download post ID.
	 */
	public static function delete_vault_file( $post_id ) {
		$post_id = absint( $post_id );
		$path    = self::get_vault_file_path( $post_id );

		if ( '' !== $path && file_exists( $path ) ) {
			wp_delete_file( $path );
		}

		delete_post_meta( $post_id, '_mwdownloads_vault_file' );
		delete_post_meta( $post_id, '_mwdownloads_vault_meta' );
	}

	/**
	 * Build a signed, expiring download/preview proxy URL bound to the current user.
	 *
	 * @param int    $post_id     Download post ID.
	 * @param string $disposition 'attachment' or 'inline'.
	 * @param int    $ttl         Lifetime in seconds (default 900).
	 * @return string
	 */
	public static function build_download_url( $post_id, $disposition = 'attachment', $ttl = 900 ) {
		$post_id     = absint( $post_id );
		$disposition = in_array( $disposition, array( 'attachment', 'inline' ), true ) ? $disposition : 'attachment';
		$expires     = time() + max( 60, absint( $ttl ) );
		$uid         = get_current_user_id();
		$sig         = hash_hmac( 'sha256', $post_id . '|' . $disposition . '|' . $expires . '|' . $uid, wp_salt( 'auth' ) );

		return add_query_arg(
			array(
				'action'      => 'mwdownloads_serve_file',
				'post_id'     => $post_id,
				'disposition' => $disposition,
				'expires'     => $expires,
				'sig'         => $sig,
			),
			admin_url( 'admin-ajax.php' )
		);
	}

	/**
	 * Verify an HMAC-signed download token.
	 *
	 * @param int    $post_id     Download post ID.
	 * @param string $disposition 'attachment' or 'inline'.
	 * @param int    $expires     Unix expiration timestamp.
	 * @param string $sig         Hex signature.
	 * @return bool
	 */
	public static function verify_download_token( $post_id, $disposition, $expires, $sig ) {
		if ( $post_id <= 0 || $expires < time() || '' === $sig ) {
			return false;
		}
		if ( ! in_array( $disposition, array( 'attachment', 'inline' ), true ) ) {
			return false;
		}

		$uid      = get_current_user_id();
		$expected = hash_hmac( 'sha256', $post_id . '|' . $disposition . '|' . $expires . '|' . $uid, wp_salt( 'auth' ) );

		return hash_equals( $expected, (string) $sig );
	}

	/**
	 * Stream a vault or Media Library file securely after verifying signed token, ownership, and expiration.
	 */
	public function ajax_serve_file() {
		$post_id     = isset( $_GET['post_id'] ) ? absint( wp_unslash( $_GET['post_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$disposition = isset( $_GET['disposition'] ) ? sanitize_key( wp_unslash( $_GET['disposition'] ) ) : 'attachment'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$expires     = isset( $_GET['expires'] ) ? absint( wp_unslash( $_GET['expires'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$sig         = isset( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! self::verify_download_token( $post_id, $disposition, $expires, $sig ) ) {
			wp_die( esc_html__( 'This download link has expired or is invalid.', 'mwdownloads' ), 403 );
		}

		if ( 'download' !== get_post_type( $post_id ) ) {
			wp_die( esc_html__( 'Download not found.', 'mwdownloads' ), 404 );
		}

		$is_editor = current_user_can( 'edit_post', $post_id );
		if ( 'publish' !== get_post_status( $post_id ) && ! $is_editor ) {
			wp_die( esc_html__( 'Download not available.', 'mwdownloads' ), 403 );
		}

		if ( MWDownloads_Metabox::is_expired( $post_id ) && MWDownloads_Settings::get( 'hide_expired' ) && ! $is_editor ) {
			wp_die( esc_html__( 'This download has expired.', 'mwdownloads' ), 403 );
		}

		$owner_id = MWDownloads_Metabox::get_owner_user_id( $post_id );
		if ( $owner_id > 0 && get_current_user_id() !== $owner_id && ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this private file.', 'mwdownloads' ), 403 );
		}

		$path = self::get_vault_file_path( $post_id );
		$file = MWDownloads_Metabox::get_file_data( $post_id );

		if ( '' === $path ) {
			$attachment_id = absint( get_post_meta( $post_id, '_mwdownloads_attachment_id', true ) );
			if ( $attachment_id > 0 ) {
				$att_path = get_attached_file( $attachment_id );
				if ( $att_path && is_file( $att_path ) && is_readable( $att_path ) ) {
					$path = $att_path;
				}
			}
		}

		if ( '' === $path || ! is_file( $path ) || ! is_readable( $path ) ) {
			wp_die( esc_html__( 'File not found on server.', 'mwdownloads' ), 404 );
		}

		if ( 'attachment' === $disposition ) {
			$count = (int) get_post_meta( $post_id, '_mwdownloads_count', true );
			update_post_meta( $post_id, '_mwdownloads_count', $count + 1 );
		}

		$filename = ! empty( $file['filename'] ) ? sanitize_file_name( $file['filename'] ) : wp_basename( $path );
		$mime     = ! empty( $file['mime'] ) ? $file['mime'] : 'application/octet-stream';
		$size     = filesize( $path );

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		nocache_headers();
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate' );
		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: ' . $disposition . '; filename="' . str_replace( '"', '', $filename ) . '"' );
		if ( false !== $size ) {
			header( 'Content-Length: ' . (string) $size );
		}

		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/**
	 * Mask an email address for display (e.g. "maria.gomez@example.com" -> "m***@example.com").
	 *
	 * @param string $email Email address.
	 * @return string
	 */
	public static function mask_email( $email ) {
		$email = sanitize_email( $email );
		if ( '' === $email || false === strpos( $email, '@' ) ) {
			return '';
		}

		list( $local, $domain ) = explode( '@', $email, 2 );
		$prefix = substr( $local, 0, 1 );
		return $prefix . '***@' . $domain;
	}

	/**
	 * Generate and send a 6-digit OTP code to the certificate's recipient email.
	 */
	public function ajax_request_otp() {
		check_ajax_referer( 'mwdownloads_search_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		if ( $post_id <= 0 || 'download' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Download not found.', 'mwdownloads' ) ), 404 );
		}

		if ( MWDownloads_Metabox::is_expired( $post_id ) && MWDownloads_Settings::get( 'hide_expired' ) ) {
			wp_send_json_error( array( 'message' => __( 'This download has expired.', 'mwdownloads' ) ), 403 );
		}

		$email = MWDownloads_Metabox::get_recipient_email( $post_id );
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'No valid recipient email is configured for this download.', 'mwdownloads' ) ), 400 );
		}

		// Rate limiting per client IP + post ID.
		$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rl_key   = 'mwd_otp_rl_' . md5( $ip . '|' . $post_id );
		$rl_state = get_transient( $rl_key );
		if ( is_array( $rl_state ) ) {
			if ( isset( $rl_state['last'] ) && ( time() - (int) $rl_state['last'] ) < 60 ) {
				wp_send_json_error( array( 'message' => __( 'Please wait a minute before requesting another code.', 'mwdownloads' ) ), 429 );
			}
			if ( isset( $rl_state['count'] ) && (int) $rl_state['count'] >= 5 ) {
				wp_send_json_error( array( 'message' => __( 'Too many code requests. Please try again later.', 'mwdownloads' ) ), 429 );
			}
		}

		$ttl_minutes = max( 5, min( 60, absint( MWDownloads_Settings::get( 'otp_ttl_minutes' ) ) ) );
		$ttl_seconds = $ttl_minutes * MINUTE_IN_SECONDS;

		$code      = sprintf( '%06d', random_int( 0, 999999 ) );
		$challenge = wp_generate_password( 24, false, false );
		$otp_key   = 'mwd_otp_' . md5( $post_id . '|' . $challenge );

		set_transient(
			$otp_key,
			array(
				'hash'     => wp_hash_password( $code ),
				'attempts' => 0,
				'expires'  => time() + $ttl_seconds,
			),
			$ttl_seconds
		);

		$prev_count = is_array( $rl_state ) && isset( $rl_state['count'] ) ? (int) $rl_state['count'] : 0;
		set_transient(
			$rl_key,
			array(
				'last'  => time(),
				'count' => $prev_count + 1,
			),
			15 * MINUTE_IN_SECONDS
		);

		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$title     = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
		$subject   = sprintf(
			/* translators: 1: verification OTP code, 2: site name */
			__( '[%2$s] Your download verification code: %1$s', 'mwdownloads' ),
			$code,
			$site_name
		);
		$message = sprintf(
			/* translators: 1: download title, 2: 6-digit OTP code, 3: minutes valid */
			__( "Hello,\n\nUse the following 6-digit verification code to download \"%1\$s\":\n\n%2\$s\n\nThis code expires in %3\$d minutes. If you did not request this download, you can ignore this email.", 'mwdownloads' ),
			$title,
			$code,
			$ttl_minutes
		);

		/**
		 * Fires after an OTP code is generated and before/during email delivery.
		 *
		 * @param int    $post_id   Download post ID.
		 * @param string $email     Recipient email.
		 * @param string $code      Plain 6-digit OTP code.
		 * @param string $challenge Opaque challenge token.
		 */
		do_action( 'mwdownloads_otp_generated', $post_id, $email, $code, $challenge );

		wp_mail( $email, $subject, $message );

		wp_send_json_success(
			array(
				'challenge'    => $challenge,
				'masked_email' => self::mask_email( $email ),
				'expires_in'   => $ttl_seconds,
			)
		);
	}

	/**
	 * Verify a submitted 6-digit OTP code and return signed temporary download & preview URLs.
	 */
	public function ajax_verify_otp() {
		check_ajax_referer( 'mwdownloads_search_nonce', 'nonce' );

		$post_id   = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$challenge = isset( $_POST['challenge'] ) ? sanitize_text_field( wp_unslash( $_POST['challenge'] ) ) : '';
		$otp_code  = isset( $_POST['otp_code'] ) ? preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $_POST['otp_code'] ) ) ) : '';

		if ( $post_id <= 0 || '' === $challenge || '' === $otp_code ) {
			wp_send_json_error( array( 'message' => __( 'Please enter the 6-digit verification code.', 'mwdownloads' ) ), 400 );
		}

		$otp_key = 'mwd_otp_' . md5( $post_id . '|' . $challenge );
		$data    = get_transient( $otp_key );

		if ( ! is_array( $data ) || empty( $data['hash'] ) || ( isset( $data['expires'] ) && (int) $data['expires'] < time() ) ) {
			delete_transient( $otp_key );
			wp_send_json_error( array( 'message' => __( 'The verification code has expired. Please request a new one.', 'mwdownloads' ) ), 403 );
		}

		$attempts = isset( $data['attempts'] ) ? (int) $data['attempts'] : 0;
		if ( $attempts >= 5 ) {
			delete_transient( $otp_key );
			wp_send_json_error( array( 'message' => __( 'Too many incorrect attempts. Please request a new code.', 'mwdownloads' ) ), 429 );
		}

		if ( ! wp_check_password( $otp_code, $data['hash'] ) ) {
			$data['attempts'] = $attempts + 1;
			$remaining        = max( 60, (int) $data['expires'] - time() );
			set_transient( $otp_key, $data, $remaining );
			wp_send_json_error( array( 'message' => __( 'Invalid verification code. Please check your email and try again.', 'mwdownloads' ) ), 403 );
		}

		// Single-use OTP verified: invalidate immediately.
		delete_transient( $otp_key );

		$file = MWDownloads_Metabox::get_file_data( $post_id );
		if ( empty( $file ) ) {
			wp_send_json_error( array( 'message' => __( 'No file attached.', 'mwdownloads' ) ), 404 );
		}

		$ext_lower   = strtolower( (string) $file['extension'] );
		$previewable = (bool) MWDownloads_Settings::get( 'enable_preview' ) && in_array( $ext_lower, array( 'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif' ), true );

		wp_send_json_success(
			array(
				'url'         => self::build_download_url( $post_id, 'attachment', 900 ),
				'preview_url' => $previewable ? self::build_download_url( $post_id, 'inline', 900 ) : '',
				'filename'    => $file['filename'],
				'extension'   => $file['extension'],
			)
		);
	}
}
