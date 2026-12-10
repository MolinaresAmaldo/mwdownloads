<?php
/**
 * Settings API, Analytics Dashboard, CSV Export, and Dynamic Brand Styles.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages plugin settings, statistics, and CSV exports.
 */
class MWDownloads_Settings {

	const OPTION_KEY = 'mwdownloads_settings';

	/**
	 * Hook into WordPress.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'register_submenu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_mwdownloads_export_csv', array( $this, 'handle_export_csv' ) );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'primary_color'       => '#2563eb',
			'search_mode'         => 'partial',
			'show_initial'        => false,
			'enable_preview'      => true,
			'hide_expired'        => true,
			'archive_slug'        => 'download',
			'exclude_from_search' => true,
			'show_in_rest'        => false,
			'private_vault'       => false,
			'proxy_downloads'     => true,
			'otp_ttl_minutes'     => 15,
		);
	}

	/**
	 * Retrieve all settings or a single setting value.
	 *
	 * @param string|null $key Optional setting key.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		$saved    = get_option( self::OPTION_KEY, array() );
		$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );

		if ( null === $key ) {
			return $settings;
		}

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : null;
	}

	/**
	 * Register the Settings & Stats submenu under Downloads.
	 */
	public function register_submenu() {
		add_submenu_page(
			'edit.php?post_type=download',
			__( 'MWDownloads Settings & Stats', 'mwdownloads' ),
			__( 'Settings & Stats', 'mwdownloads' ),
			'manage_options',
			'mwdownloads-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register the WordPress Settings API option group.
	 */
	public function register_settings() {
		register_setting(
			'mwdownloads_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize settings on save and schedule rewrite flush if slug changed.
	 *
	 * @param array $input Raw form input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$previous = self::get();

		$color = isset( $input['primary_color'] ) ? sanitize_hex_color( wp_unslash( $input['primary_color'] ) ) : '';
		if ( ! $color ) {
			$color = $defaults['primary_color'];
		}

		$search_mode = isset( $input['search_mode'] ) ? sanitize_key( wp_unslash( $input['search_mode'] ) ) : 'partial';
		if ( ! in_array( $search_mode, array( 'partial', 'exact' ), true ) ) {
			$search_mode = 'partial';
		}

		$slug = isset( $input['archive_slug'] ) ? sanitize_title( wp_unslash( $input['archive_slug'] ) ) : 'download';
		if ( '' === $slug ) {
			$slug = 'download';
		}

		$otp_ttl = isset( $input['otp_ttl_minutes'] ) ? max( 5, min( 60, absint( wp_unslash( $input['otp_ttl_minutes'] ) ) ) ) : 15;

		$clean = array(
			'primary_color'       => $color,
			'search_mode'         => $search_mode,
			'show_initial'        => ! empty( $input['show_initial'] ),
			'enable_preview'      => ! empty( $input['enable_preview'] ),
			'hide_expired'        => ! empty( $input['hide_expired'] ),
			'archive_slug'        => $slug,
			'exclude_from_search' => ! empty( $input['exclude_from_search'] ),
			'show_in_rest'        => ! empty( $input['show_in_rest'] ),
			'private_vault'       => ! empty( $input['private_vault'] ),
			'proxy_downloads'     => ! empty( $input['proxy_downloads'] ),
			'otp_ttl_minutes'     => $otp_ttl,
		);

		if ( ! empty( $clean['private_vault'] ) ) {
			MWDownloads_Security::ensure_vault_dir();
		}

		if ( isset( $previous['archive_slug'] ) && $previous['archive_slug'] !== $clean['archive_slug'] ) {
			set_transient( 'mwdownloads_flush_rewrites', 1, 60 );
		}

		return $clean;
	}

	/**
	 * Build inline CSS custom properties when primary_color is customized.
	 *
	 * @return string
	 */
	public static function get_inline_brand_css() {
		$color = (string) self::get( 'primary_color' );
		if ( '' === $color || '#2563eb' === strtolower( $color ) ) {
			return '';
		}

		$hover = self::adjust_hex_brightness( $color, -18 );
		$soft  = self::hex_to_rgba( $color, 0.14 );

		return sprintf(
			'.mwd-search-widget,.mwd-verify-widget,.mwd-single-wrap,.mwd-modal{--mwd-primary:%1$s;--mwd-primary-hover:%2$s;--mwd-primary-soft:%3$s;}',
			esc_attr( $color ),
			esc_attr( $hover ),
			esc_attr( $soft )
		);
	}

	/**
	 * Gather dashboard analytics for all download posts.
	 *
	 * @return array
	 */
	private function get_stats() {
		$ids = get_posts(
			array(
				'post_type'      => 'download',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$total_posts    = count( $ids );
		$total_clicks   = 0;
		$with_file      = 0;
		$missing_or_exp = 0;
		$with_codes     = 0;
		$top_rows       = array();

		foreach ( $ids as $post_id ) {
			$count = (int) get_post_meta( $post_id, '_mwdownloads_count', true );
			$total_clicks += $count;

			$file    = MWDownloads_Metabox::get_file_data( $post_id );
			$expired = MWDownloads_Metabox::is_expired( $post_id );

			if ( ! empty( $file['url'] ) && ! $expired ) {
				++$with_file;
			} else {
				++$missing_or_exp;
			}

			if ( '' !== MWDownloads_Metabox::get_verify_code( $post_id ) ) {
				++$with_codes;
			}

			$top_rows[] = array(
				'id'       => $post_id,
				'title'    => get_the_title( $post_id ),
				'count'    => $count,
				'doc_id'   => MWDownloads_Metabox::get_doc_id( $post_id ),
				'edit_url' => get_edit_post_link( $post_id, 'raw' ),
			);
		}

		usort(
			$top_rows,
			function ( $a, $b ) {
				return $b['count'] <=> $a['count'];
			}
		);

		return array(
			'total_posts'    => $total_posts,
			'total_clicks'   => $total_clicks,
			'with_file'      => $with_file,
			'missing_or_exp' => $missing_or_exp,
			'with_codes'     => $with_codes,
			'top'            => array_slice( $top_rows, 0, 5 ),
		);
	}

	/**
	 * Render the Settings & Stats admin page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = self::get();
		$stats      = $this->get_stats();
		$export_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=mwdownloads_export_csv' ),
			'mwdownloads_export_csv'
		);
		$max_clicks = ! empty( $stats['top'] ) && $stats['top'][0]['count'] > 0 ? (int) $stats['top'][0]['count'] : 1;
		?>
		<div class="wrap mwd-settings-wrap">
			<div class="mwd-page-head">
				<div>
					<h1><?php esc_html_e( 'MWDownloads — Settings & Stats', 'mwdownloads' ); ?></h1>
					<p class="description">
						<?php esc_html_e( 'Track certificate downloads, export reports, and customize search behavior and brand colors.', 'mwdownloads' ); ?>
					</p>
				</div>
				<div>
					<a href="<?php echo esc_url( $export_url ); ?>" class="button button-secondary">
						<?php esc_html_e( 'Export CSV Report', 'mwdownloads' ); ?>
					</a>
				</div>
			</div>

			<?php settings_errors( 'mwdownloads_settings_group' ); ?>

			<div class="mwd-kpi-grid">
				<div class="mwd-kpi-card">
					<span class="mwd-kpi-label"><?php esc_html_e( 'Total Downloads', 'mwdownloads' ); ?></span>
					<strong class="mwd-kpi-value"><?php echo esc_html( number_format_i18n( $stats['total_posts'] ) ); ?></strong>
				</div>
				<div class="mwd-kpi-card">
					<span class="mwd-kpi-label"><?php esc_html_e( 'Total Download Clicks', 'mwdownloads' ); ?></span>
					<strong class="mwd-kpi-value"><?php echo esc_html( number_format_i18n( $stats['total_clicks'] ) ); ?></strong>
				</div>
				<div class="mwd-kpi-card">
					<span class="mwd-kpi-label"><?php esc_html_e( 'Active / Expired or Missing', 'mwdownloads' ); ?></span>
					<strong class="mwd-kpi-value">
						<?php echo esc_html( number_format_i18n( $stats['with_file'] ) ); ?>
						<span class="mwd-kpi-sub">/ <?php echo esc_html( number_format_i18n( $stats['missing_or_exp'] ) ); ?></span>
					</strong>
				</div>
				<div class="mwd-kpi-card">
					<span class="mwd-kpi-label"><?php esc_html_e( 'Verification Codes Active', 'mwdownloads' ); ?></span>
					<strong class="mwd-kpi-value"><?php echo esc_html( number_format_i18n( $stats['with_codes'] ) ); ?></strong>
				</div>
			</div>

			<div class="mwd-settings-grid">
				<div class="mwd-panel">
					<h2><?php esc_html_e( 'Configuration', 'mwdownloads' ); ?></h2>
					<form method="post" action="options.php">
						<?php settings_fields( 'mwdownloads_settings_group' ); ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">
									<label for="mwd-primary-color"><?php esc_html_e( 'Brand Accent Color', 'mwdownloads' ); ?></label>
								</th>
								<td>
									<input
										type="color"
										id="mwd-primary-color"
										name="<?php echo esc_attr( self::OPTION_KEY ); ?>[primary_color]"
										value="<?php echo esc_attr( $settings['primary_color'] ); ?>"
									/>
									<span class="description"><?php echo esc_html( $settings['primary_color'] ); ?></span>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="mwd-search-mode"><?php esc_html_e( 'Search Matching Mode', 'mwdownloads' ); ?></label>
								</th>
								<td>
									<select id="mwd-search-mode" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[search_mode]">
										<option value="partial" <?php selected( $settings['search_mode'], 'partial' ); ?>>
											<?php esc_html_e( 'Partial match (title, ID number, or code)', 'mwdownloads' ); ?>
										</option>
										<option value="exact" <?php selected( $settings['search_mode'], 'exact' ); ?>>
											<?php esc_html_e( 'Exact ID number or verification code only (high privacy)', 'mwdownloads' ); ?>
										</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Archive & Privacy Options', 'mwdownloads' ); ?></th>
								<td>
									<fieldset>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[show_initial]" value="1" <?php checked( ! empty( $settings['show_initial'] ) ); ?> />
											<?php esc_html_e( 'Show recent files on /download/ before searching', 'mwdownloads' ); ?>
										</label><br />
										<label>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enable_preview]" value="1" <?php checked( ! empty( $settings['enable_preview'] ) ); ?> />
											<?php esc_html_e( 'Enable PDF & image preview modal button', 'mwdownloads' ); ?>
										</label><br />
										<label>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[hide_expired]" value="1" <?php checked( ! empty( $settings['hide_expired'] ) ); ?> />
											<?php esc_html_e( 'Hide expired downloads from search results', 'mwdownloads' ); ?>
										</label><br />
										<label>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[exclude_from_search]" value="1" <?php checked( ! empty( $settings['exclude_from_search'] ) ); ?> />
											<?php esc_html_e( 'Exclude downloads from global WordPress site search', 'mwdownloads' ); ?>
										</label><br />
										<label>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[show_in_rest]" value="1" <?php checked( ! empty( $settings['show_in_rest'] ) ); ?> />
											<?php esc_html_e( 'Expose download posts in public REST API', 'mwdownloads' ); ?>
										</label>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Private Vault & Access Control', 'mwdownloads' ); ?></th>
								<td>
									<?php $vault_ready = MWDownloads_Security::is_vault_protected(); ?>
									<fieldset>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[private_vault]" value="1" <?php checked( ! empty( $settings['private_vault'] ) ); ?> />
											<?php esc_html_e( 'Store new uploads in Private Vault by default (blocks direct URL access)', 'mwdownloads' ); ?>
										</label>
										<span class="mwd-badge-vault">
											<?php echo $vault_ready ? esc_html__( 'Vault .htaccess active', 'mwdownloads' ) : esc_html__( 'Vault initializes on first upload', 'mwdownloads' ); ?>
										</span>
										<br />
										<label>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[proxy_downloads]" value="1" <?php checked( ! empty( $settings['proxy_downloads'] ) ); ?> />
											<?php esc_html_e( 'Serve downloads via signed, expiring temporary links (15 min)', 'mwdownloads' ); ?>
										</label><br />
										<label for="mwd-otp-ttl">
											<?php esc_html_e( 'Email OTP validity (minutes):', 'mwdownloads' ); ?>
											<input
												type="number"
												id="mwd-otp-ttl"
												min="5"
												max="60"
												style="width:72px;"
												name="<?php echo esc_attr( self::OPTION_KEY ); ?>[otp_ttl_minutes]"
												value="<?php echo esc_attr( (string) $settings['otp_ttl_minutes'] ); ?>"
											/>
										</label>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="mwd-archive-slug"><?php esc_html_e( 'Archive URL Slug', 'mwdownloads' ); ?></label>
								</th>
								<td>
									<input
										type="text"
										id="mwd-archive-slug"
										class="regular-text"
										name="<?php echo esc_attr( self::OPTION_KEY ); ?>[archive_slug]"
										value="<?php echo esc_attr( $settings['archive_slug'] ); ?>"
									/>
									<p class="description">
										<?php esc_html_e( 'Default: download. Saving a new slug automatically flushes permalinks.', 'mwdownloads' ); ?>
									</p>
								</td>
							</tr>
						</table>
						<?php submit_button(); ?>
					</form>
				</div>

				<div class="mwd-panel">
					<h2><?php esc_html_e( 'Top 5 Most Downloaded', 'mwdownloads' ); ?></h2>
					<?php if ( empty( $stats['top'] ) ) : ?>
						<p class="description"><?php esc_html_e( 'No download records found yet.', 'mwdownloads' ); ?></p>
					<?php else : ?>
						<ul class="mwd-top-list">
							<?php foreach ( $stats['top'] as $row ) : ?>
								<?php $pct = $row['count'] > 0 ? max( 4, (int) round( ( $row['count'] / $max_clicks ) * 100 ) ) : 0; ?>
								<li class="mwd-top-item">
									<div class="mwd-top-row">
										<a href="<?php echo esc_url( $row['edit_url'] ? $row['edit_url'] : '#' ); ?>" class="mwd-top-title">
											<?php echo esc_html( $row['title'] ); ?>
										</a>
										<span class="mwd-badge-count"><?php echo esc_html( number_format_i18n( $row['count'] ) ); ?></span>
									</div>
									<div class="mwd-top-bar">
										<span class="mwd-top-bar-fill" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></span>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<hr />
					<h3><?php esc_html_e( 'Available Shortcodes', 'mwdownloads' ); ?></h3>
					<p class="description">
						<code>[search_mwdownload]</code> &mdash; <?php esc_html_e( 'AJAX search box and file cards.', 'mwdownloads' ); ?><br />
						<code>[mwdownloads_verify]</code> &mdash; <?php esc_html_e( 'Certificate authenticity verification form.', 'mwdownloads' ); ?>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Stream a CSV report of all downloads and statistics.
	 */
	public function handle_export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'mwdownloads' ), 403 );
		}

		check_admin_referer( 'mwdownloads_export_csv' );

		$ids = get_posts(
			array(
				'post_type'      => 'download',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="mwdownloads-report-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		// UTF-8 BOM for Excel compatibility.
		fwrite( $output, "\xEF\xBB\xBF" );

		fputcsv(
			$output,
			array( 'ID', 'Title', 'Status', 'Document ID', 'Verification Code', 'File', 'Size', 'Categories', 'Downloads', 'Expires At', 'Locked', 'Recipient Email', 'OTP Required', 'Owner User ID', 'Private Vault', 'Published Date' )
		);

		foreach ( $ids as $post_id ) {
			$file       = MWDownloads_Metabox::get_file_data( $post_id );
			$terms      = get_the_terms( $post_id, 'category' );
			$categories = array();
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				foreach ( $terms as $term ) {
					$categories[] = $term->name;
				}
			}

			$row = array(
				$post_id,
				self::csv_safe( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) ),
				get_post_status( $post_id ),
				self::csv_safe( MWDownloads_Metabox::get_doc_id( $post_id ) ),
				self::csv_safe( MWDownloads_Metabox::get_verify_code( $post_id ) ),
				self::csv_safe( ! empty( $file['filename'] ) ? $file['filename'] : '' ),
				self::csv_safe( ! empty( $file['size'] ) ? $file['size'] : '' ),
				self::csv_safe( implode( '; ', $categories ) ),
				(int) get_post_meta( $post_id, '_mwdownloads_count', true ),
				self::csv_safe( MWDownloads_Metabox::get_expires_at( $post_id ) ),
				MWDownloads_Metabox::is_locked( $post_id ) ? 'yes' : 'no',
				self::csv_safe( MWDownloads_Metabox::get_recipient_email( $post_id ) ),
				MWDownloads_Metabox::requires_otp( $post_id ) ? 'yes' : 'no',
				MWDownloads_Metabox::get_owner_user_id( $post_id ),
				! empty( $file['in_vault'] ) ? 'yes' : 'no',
				get_the_date( 'Y-m-d', $post_id ),
			);

			fputcsv( $output, $row );
		}

		fclose( $output );
		exit;
	}

	/**
	 * Guard CSV cells against spreadsheet formula injection.
	 *
	 * @param string $value Raw cell text.
	 * @return string
	 */
	private static function csv_safe( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Darken or lighten a 6-digit hex color safely.
	 *
	 * @param string $hex   Hex color.
	 * @param int    $steps Adjustment (-255..255).
	 * @return string
	 */
	private static function adjust_hex_brightness( $hex, $steps ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return '#1d4ed8';
		}
		$r = max( 0, min( 255, hexdec( substr( $hex, 0, 2 ) ) + $steps ) );
		$g = max( 0, min( 255, hexdec( substr( $hex, 2, 2 ) ) + $steps ) );
		$b = max( 0, min( 255, hexdec( substr( $hex, 4, 2 ) ) + $steps ) );

		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}

	/**
	 * Convert hex color to rgba() string.
	 *
	 * @param string $hex   Hex color.
	 * @param float  $alpha Opacity (0..1).
	 * @return string
	 */
	private static function hex_to_rgba( $hex, $alpha ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return 'rgba(37, 99, 235, 0.14)';
		}
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		return sprintf( 'rgba(%d, %d, %d, %.2F)', $r, $g, $b, (float) $alpha );
	}
}
