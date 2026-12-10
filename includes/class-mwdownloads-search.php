<?php
/**
 * Shortcodes, Gutenberg blocks, and AJAX search/unlock/verify/tracking endpoints.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides the search UI, certificate verification UI, Gutenberg blocks, and AJAX endpoints.
 */
class MWDownloads_Search {

	/**
	 * Hook into WordPress.
	 */
	public function register() {
		add_shortcode( 'search_mwdownload', array( $this, 'render_shortcode' ) );
		add_shortcode( 'mwdownloads', array( $this, 'render_shortcode' ) );
		add_shortcode( 'mwdownloads_verify', array( $this, 'render_verify_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );

		// Modern AJAX endpoints.
		add_action( 'wp_ajax_mwdownloads_search', array( $this, 'ajax_search' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_search', array( $this, 'ajax_search' ) );

		// Legacy action aliases for backwards compatibility.
		add_action( 'wp_ajax_search_mwdownload', array( $this, 'ajax_search' ) );
		add_action( 'wp_ajax_nopriv_search_mwdownload', array( $this, 'ajax_search' ) );

		// Unlock passcode-protected downloads.
		add_action( 'wp_ajax_mwdownloads_unlock_download', array( $this, 'ajax_unlock_download' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_unlock_download', array( $this, 'ajax_unlock_download' ) );

		// Certificate verification endpoint.
		add_action( 'wp_ajax_mwdownloads_verify_code', array( $this, 'ajax_verify_code' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_verify_code', array( $this, 'ajax_verify_code' ) );

		// Download counter tracking.
		add_action( 'wp_ajax_mwdownloads_track_download', array( $this, 'ajax_track_download' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_track_download', array( $this, 'ajax_track_download' ) );
	}

	/**
	 * Register the zero-build Gutenberg blocks.
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'mwdownloads-block',
			MWDOWNLOADS_URL . 'assets/js/mwdownloads-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			MWDOWNLOADS_VERSION,
			true
		);

		wp_localize_script(
			'mwdownloads-block',
			'mwdBlock',
			array(
				'title'               => __( 'MWDownloads Search', 'mwdownloads' ),
				'description'         => __( 'Display a modern AJAX search box for certificates and downloadable files.', 'mwdownloads' ),
				'settingsTitle'       => __( 'Search Settings', 'mwdownloads' ),
				'headingLabel'        => __( 'Heading', 'mwdownloads' ),
				'headingPlaceholder'  => __( 'Search Downloads', 'mwdownloads' ),
				'subtitleLabel'       => __( 'Subtitle', 'mwdownloads' ),
				'subtitlePlaceholder' => __( 'Enter a name, ID number, or keyword...', 'mwdownloads' ),
				'placeholderLabel'    => __( 'Input Placeholder', 'mwdownloads' ),
				'placeholderExample'  => __( 'Search by name, ID or title...', 'mwdownloads' ),
				'buttonLabel'         => __( 'Button Label', 'mwdownloads' ),
				'buttonPlaceholder'   => __( 'Search', 'mwdownloads' ),
				'perPageLabel'        => __( 'Results per page', 'mwdownloads' ),
				'showCategoriesLabel' => __( 'Show category filter', 'mwdownloads' ),
				'showInitialLabel'    => __( 'Show files before searching', 'mwdownloads' ),
				'showInitialHelp'     => __( 'Keep off to protect personal certificates until a visitor searches.', 'mwdownloads' ),
				'categoryLabel'       => __( 'Limit to Category (slug or ID)', 'mwdownloads' ),
				'fallbackText'        => __( 'MWDownloads Search Block', 'mwdownloads' ),
				'verifyTitle'         => __( 'MWDownloads Verify Certificate', 'mwdownloads' ),
				'verifyDescription'   => __( 'Allow visitors to verify the authenticity of a certificate by its unique code.', 'mwdownloads' ),
				'verifyHeadingDef'    => __( 'Verify Certificate', 'mwdownloads' ),
				'verifySubtitleDef'   => __( 'Enter the verification code printed on the certificate.', 'mwdownloads' ),
				'verifyPlaceholder'   => __( 'e.g. MWD-2026-A1B2C3', 'mwdownloads' ),
				'verifyButtonDef'     => __( 'Verify', 'mwdownloads' ),
				'verifyFallbackText'  => __( 'MWDownloads Verification Block', 'mwdownloads' ),
			)
		);

		register_block_type(
			'mwdownloads/search',
			array(
				'api_version'     => 3,
				'editor_script'   => 'mwdownloads-block',
				'editor_style'    => 'mwdownloads-frontend',
				'style'           => 'mwdownloads-frontend',
				'render_callback' => array( $this, 'render_block' ),
				'attributes'      => array(
					'title'          => array(
						'type'    => 'string',
						'default' => '',
					),
					'subtitle'       => array(
						'type'    => 'string',
						'default' => '',
					),
					'placeholder'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'buttonText'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'perPage'        => array(
						'type'    => 'number',
						'default' => 10,
					),
					'showCategories' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'showInitial'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'category'       => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);

		register_block_type(
			'mwdownloads/verify',
			array(
				'api_version'     => 3,
				'editor_script'   => 'mwdownloads-block',
				'editor_style'    => 'mwdownloads-frontend',
				'style'           => 'mwdownloads-frontend',
				'render_callback' => array( $this, 'render_verify_block' ),
				'attributes'      => array(
					'title'       => array(
						'type'    => 'string',
						'default' => '',
					),
					'subtitle'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'placeholder' => array(
						'type'    => 'string',
						'default' => '',
					),
					'buttonText'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Render callback for the Gutenberg search block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		$atts = array(
			'title'           => isset( $attributes['title'] ) && '' !== $attributes['title'] ? $attributes['title'] : __( 'Search Downloads', 'mwdownloads' ),
			'subtitle'        => isset( $attributes['subtitle'] ) && '' !== $attributes['subtitle'] ? $attributes['subtitle'] : __( 'Enter a name, ID number, or keyword to find your document.', 'mwdownloads' ),
			'placeholder'     => isset( $attributes['placeholder'] ) && '' !== $attributes['placeholder'] ? $attributes['placeholder'] : __( 'Search by name, ID or title...', 'mwdownloads' ),
			'button_text'     => isset( $attributes['buttonText'] ) && '' !== $attributes['buttonText'] ? $attributes['buttonText'] : __( 'Search', 'mwdownloads' ),
			'per_page'        => isset( $attributes['perPage'] ) ? (int) $attributes['perPage'] : 10,
			'show_categories' => isset( $attributes['showCategories'] ) && ! $attributes['showCategories'] ? 'no' : 'yes',
			'show_initial'    => ! empty( $attributes['showInitial'] ) ? 'yes' : 'no',
			'category'        => isset( $attributes['category'] ) ? $attributes['category'] : '',
		);

		return $this->render_search( $atts );
	}

	/**
	 * Render callback for the Gutenberg verify block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_verify_block( $attributes ) {
		$atts = array(
			'title'       => isset( $attributes['title'] ) && '' !== $attributes['title'] ? $attributes['title'] : __( 'Verify Certificate', 'mwdownloads' ),
			'subtitle'    => isset( $attributes['subtitle'] ) && '' !== $attributes['subtitle'] ? $attributes['subtitle'] : __( 'Enter the verification code printed on the certificate.', 'mwdownloads' ),
			'placeholder' => isset( $attributes['placeholder'] ) && '' !== $attributes['placeholder'] ? $attributes['placeholder'] : __( 'e.g. MWD-2026-A1B2C3', 'mwdownloads' ),
			'button_text' => isset( $attributes['buttonText'] ) && '' !== $attributes['buttonText'] ? $attributes['buttonText'] : __( 'Verify', 'mwdownloads' ),
		);

		return $this->render_verify( $atts );
	}

	/**
	 * Render callback for the [search_mwdownload] and [mwdownloads] shortcodes.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$default_initial = MWDownloads_Settings::get( 'show_initial' ) ? 'yes' : 'no';

		$atts = shortcode_atts(
			array(
				'title'           => __( 'Search Downloads', 'mwdownloads' ),
				'subtitle'        => __( 'Enter a name, ID number, or keyword to find your document.', 'mwdownloads' ),
				'placeholder'     => __( 'Search by name, ID or title...', 'mwdownloads' ),
				'button_text'     => __( 'Search', 'mwdownloads' ),
				'per_page'        => 10,
				'show_categories' => 'yes',
				'show_initial'    => $default_initial,
				'category'        => '',
			),
			$atts,
			'search_mwdownload'
		);

		return $this->render_search( $atts );
	}

	/**
	 * Render callback for the [mwdownloads_verify] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_verify_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'       => __( 'Verify Certificate', 'mwdownloads' ),
				'subtitle'    => __( 'Enter the verification code printed on the certificate.', 'mwdownloads' ),
				'placeholder' => __( 'e.g. MWD-2026-A1B2C3', 'mwdownloads' ),
				'button_text' => __( 'Verify', 'mwdownloads' ),
			),
			$atts,
			'mwdownloads_verify'
		);

		return $this->render_verify( $atts );
	}

	/**
	 * Render the accessible search widget HTML and enqueue assets on demand.
	 *
	 * @param array $atts Normalized widget options.
	 * @return string
	 */
	public function render_search( $atts ) {
		wp_enqueue_style( 'mwdownloads-frontend' );
		wp_enqueue_script( 'mwdownloads-search' );

		$per_page        = max( 1, min( 50, absint( $atts['per_page'] ) ) );
		$show_categories = 'yes' === strtolower( (string) $atts['show_categories'] );
		$show_initial    = 'yes' === strtolower( (string) $atts['show_initial'] );
		$fixed_category  = sanitize_text_field( (string) $atts['category'] );
		$fixed_cat_id    = $this->resolve_category_id( $fixed_category );

		$categories = array();
		if ( $show_categories && 0 === $fixed_cat_id ) {
			$download_ids = $this->get_published_download_ids();
			if ( ! empty( $download_ids ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => 'category',
						'hide_empty' => true,
						'object_ids' => $download_ids,
					)
				);
				if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
					$categories = $terms;
				}
			}
		}

		$instance_id = wp_unique_id( 'mwd-widget-' );
		$initial_q   = get_search_query();

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $instance_id ); ?>"
			class="mwd-search-widget"
			data-per-page="<?php echo esc_attr( (string) $per_page ); ?>"
			data-show-initial="<?php echo $show_initial ? '1' : '0'; ?>"
			data-fixed-category="<?php echo esc_attr( (string) $fixed_cat_id ); ?>"
		>
			<?php if ( '' !== $atts['title'] || '' !== $atts['subtitle'] ) : ?>
				<header class="mwd-header">
					<?php if ( '' !== $atts['title'] ) : ?>
						<h2 class="mwd-title"><?php echo esc_html( $atts['title'] ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== $atts['subtitle'] ) : ?>
						<p class="mwd-subtitle"><?php echo esc_html( $atts['subtitle'] ); ?></p>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<form role="search" method="get" class="mwd-form" action="<?php echo esc_url( get_post_type_archive_link( 'download' ) ? get_post_type_archive_link( 'download' ) : home_url( '/' ) ); ?>">
				<div class="mwd-input-group">
					<span class="mwd-search-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="11" cy="11" r="8"></circle>
							<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
						</svg>
					</span>
					<label class="mwd-sr-only" for="<?php echo esc_attr( $instance_id . '-input' ); ?>">
						<?php echo esc_html( $atts['placeholder'] ); ?>
					</label>
					<input
						id="<?php echo esc_attr( $instance_id . '-input' ); ?>"
						type="search"
						class="mwd-input"
						name="s"
						value="<?php echo esc_attr( $initial_q ); ?>"
						placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>"
						autocomplete="off"
					/>
					<button
						type="button"
						class="mwd-clear-btn"
						aria-label="<?php echo esc_attr__( 'Clear search', 'mwdownloads' ); ?>"
						<?php echo '' !== $initial_q ? '' : 'hidden'; ?>
					>
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<line x1="18" y1="6" x2="6" y2="18"></line>
							<line x1="6" y1="6" x2="18" y2="18"></line>
						</svg>
					</button>
				</div>

				<?php if ( ! empty( $categories ) ) : ?>
					<div class="mwd-select-wrap">
						<label class="mwd-sr-only" for="<?php echo esc_attr( $instance_id . '-cat' ); ?>">
							<?php esc_html_e( 'Filter by category', 'mwdownloads' ); ?>
						</label>
						<select id="<?php echo esc_attr( $instance_id . '-cat' ); ?>" class="mwd-select" name="mwd_category">
							<option value="0"><?php esc_html_e( 'All categories', 'mwdownloads' ); ?></option>
							<?php foreach ( $categories as $term ) : ?>
								<option value="<?php echo esc_attr( (string) $term->term_id ); ?>">
									<?php echo esc_html( $term->name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endif; ?>

				<button type="submit" class="mwd-submit-btn">
					<span class="mwd-btn-label"><?php echo esc_html( $atts['button_text'] ); ?></span>
					<span class="mwd-spinner" aria-hidden="true"></span>
				</button>
			</form>

			<div class="mwd-status" role="status" aria-live="polite"></div>

			<div class="mwd-results"></div>

			<div class="mwd-pagination" hidden>
				<button type="button" class="mwd-load-more-btn">
					<?php esc_html_e( 'Load more results', 'mwdownloads' ); ?>
				</button>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render the certificate verification widget HTML.
	 *
	 * @param array $atts Normalized widget options.
	 * @return string
	 */
	public function render_verify( $atts ) {
		wp_enqueue_style( 'mwdownloads-frontend' );
		wp_enqueue_script( 'mwdownloads-search' );

		$instance_id   = wp_unique_id( 'mwd-verify-' );
		$prefill_code  = isset( $_GET['mwd_verify'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['mwd_verify'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $instance_id ); ?>"
			class="mwd-verify-widget"
			data-auto-verify="<?php echo '' !== $prefill_code ? '1' : '0'; ?>"
		>
			<?php if ( '' !== $atts['title'] || '' !== $atts['subtitle'] ) : ?>
				<header class="mwd-header">
					<?php if ( '' !== $atts['title'] ) : ?>
						<h2 class="mwd-title"><?php echo esc_html( $atts['title'] ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== $atts['subtitle'] ) : ?>
						<p class="mwd-subtitle"><?php echo esc_html( $atts['subtitle'] ); ?></p>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<form class="mwd-form mwd-verify-form" method="get" action="">
				<div class="mwd-input-group">
					<span class="mwd-search-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
							<polyline points="9 12 11 14 15 10"></polyline>
						</svg>
					</span>
					<label class="mwd-sr-only" for="<?php echo esc_attr( $instance_id . '-code' ); ?>">
						<?php echo esc_html( $atts['placeholder'] ); ?>
					</label>
					<input
						id="<?php echo esc_attr( $instance_id . '-code' ); ?>"
						type="text"
						class="mwd-input mwd-verify-input"
						name="mwd_verify"
						value="<?php echo esc_attr( $prefill_code ); ?>"
						placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>"
						autocomplete="off"
					/>
				</div>

				<button type="submit" class="mwd-submit-btn">
					<span class="mwd-btn-label"><?php echo esc_html( $atts['button_text'] ); ?></span>
					<span class="mwd-spinner" aria-hidden="true"></span>
				</button>
			</form>

			<div class="mwd-verify-output" aria-live="polite"></div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Handle AJAX search requests and return structured JSON.
	 */
	public function ajax_search() {
		check_ajax_referer( 'mwdownloads_search_nonce', 'nonce' );

		$raw_query = '';
		if ( isset( $_GET['q'] ) ) {
			$raw_query = sanitize_text_field( wp_unslash( $_GET['q'] ) );
		} elseif ( isset( $_GET['info'] ) ) {
			$raw_query = sanitize_text_field( wp_unslash( $_GET['info'] ) );
		}

		$category     = isset( $_GET['category'] ) ? absint( wp_unslash( $_GET['category'] ) ) : 0;
		$paged        = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		$per_page     = isset( $_GET['per_page'] ) ? max( 1, min( 50, absint( wp_unslash( $_GET['per_page'] ) ) ) ) : 10;
		$show_initial = isset( $_GET['show_initial'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['show_initial'] ) );

		if ( '' === $raw_query && ! $show_initial && 0 === $category ) {
			wp_send_json_success(
				array(
					'items' => array(),
					'total' => 0,
					'pages' => 0,
					'page'  => 1,
				)
			);
		}

		$search_mode  = (string) MWDownloads_Settings::get( 'search_mode' );
		$hide_expired = (bool) MWDownloads_Settings::get( 'hide_expired' );
		$allow_prev   = (bool) MWDownloads_Settings::get( 'enable_preview' );

		$query_args = array(
			'post_type'      => 'download',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( $category > 0 ) {
			$query_args['cat'] = $category;
		}

		$meta_clauses = array();
		if ( $hide_expired ) {
			$meta_clauses[] = array(
				'relation' => 'OR',
				array(
					'key'     => '_mwdownloads_expires_at',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_mwdownloads_expires_at',
					'value'   => '',
					'compare' => '=',
				),
				array(
					'key'     => '_mwdownloads_expires_at',
					'value'   => current_time( 'Y-m-d' ),
					'compare' => '>=',
					'type'    => 'DATE',
				),
			);
		}

		if ( '' !== $raw_query ) {
			if ( 'exact' === $search_mode ) {
				$meta_clauses[] = array(
					'relation' => 'OR',
					array(
						'key'     => '_mwdownloads_doc_id',
						'value'   => $raw_query,
						'compare' => '=',
					),
					array(
						'key'     => '_mwdownloads_verify_code',
						'value'   => strtoupper( $raw_query ),
						'compare' => '=',
					),
				);
			} else {
				// Partial match across title OR document ID OR verification code.
				$title_ids = get_posts(
					array(
						'post_type'      => 'download',
						'post_status'    => 'publish',
						'posts_per_page' => 250,
						'fields'         => 'ids',
						's'              => $raw_query,
						'no_found_rows'  => true,
					)
				);

				$meta_ids = get_posts(
					array(
						'post_type'      => 'download',
						'post_status'    => 'publish',
						'posts_per_page' => 250,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						'meta_query'     => array(
							'relation' => 'OR',
							array(
								'key'     => '_mwdownloads_doc_id',
								'value'   => $raw_query,
								'compare' => 'LIKE',
							),
							array(
								'key'     => '_mwdownloads_verify_code',
								'value'   => strtoupper( $raw_query ),
								'compare' => 'LIKE',
							),
						),
					)
				);

				$matched_ids = array_values( array_unique( array_merge( is_array( $title_ids ) ? $title_ids : array(), is_array( $meta_ids ) ? $meta_ids : array() ) ) );
				if ( empty( $matched_ids ) ) {
					wp_send_json_success(
						array(
							'items' => array(),
							'total' => 0,
							'pages' => 0,
							'page'  => $paged,
						)
					);
				}
				$query_args['post__in'] = $matched_ids;
			}
		}

		if ( ! empty( $meta_clauses ) ) {
			if ( count( $meta_clauses ) > 1 ) {
				$meta_clauses['relation'] = 'AND';
			}
			$query_args['meta_query'] = $meta_clauses;
		}

		if ( is_user_logged_in() && ! current_user_can( 'edit_others_posts' ) ) {
			$owner_clause = array(
				'relation' => 'OR',
				array(
					'key'     => '_mwdownloads_owner_user_id',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_mwdownloads_owner_user_id',
					'value'   => array( '', '0', (string) get_current_user_id() ),
					'compare' => 'IN',
				),
			);
			if ( ! empty( $query_args['meta_query'] ) ) {
				$query_args['meta_query'] = array(
					'relation' => 'AND',
					$query_args['meta_query'],
					$owner_clause,
				);
			} else {
				$query_args['meta_query'] = $owner_clause;
			}
		}

		$download_query = new WP_Query( $query_args );
		$items          = array();
		$proxy_enabled  = (bool) MWDownloads_Settings::get( 'proxy_downloads' );

		while ( $download_query->have_posts() ) {
			$download_query->the_post();
			$post_id  = get_the_ID();
			$file     = MWDownloads_Metabox::get_file_data( $post_id );
			$has_file = ! empty( $file ) && ( ! empty( $file['url'] ) || ! empty( $file['in_vault'] ) );

			if ( ! $has_file ) {
				continue;
			}

			$owner_id = MWDownloads_Metabox::get_owner_user_id( $post_id );
			if ( $owner_id > 0 && is_user_logged_in() && get_current_user_id() !== $owner_id && ! current_user_can( 'edit_others_posts' ) ) {
				continue;
			}

			$terms      = get_the_terms( $post_id, 'category' );
			$categories = array();
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				foreach ( $terms as $term ) {
					$categories[] = $term->name;
				}
			}

			$is_expired   = MWDownloads_Metabox::is_expired( $post_id );
			$needs_login  = $owner_id > 0 && ! is_user_logged_in();
			$requires_otp = ! $needs_login && MWDownloads_Metabox::requires_otp( $post_id );
			$is_pin       = ! $needs_login && ! $requires_otp && MWDownloads_Metabox::is_locked( $post_id );

			$protection = 'none';
			if ( $needs_login ) {
				$protection = 'login';
			} elseif ( $requires_otp ) {
				$protection = 'otp';
			} elseif ( $is_pin ) {
				$protection = 'pin';
			}

			$is_locked   = 'none' !== $protection;
			$use_proxy   = ! empty( $file['in_vault'] ) || $proxy_enabled;
			$ext_lower   = strtolower( (string) $file['extension'] );
			$previewable = ! $is_locked && ! $is_expired && $allow_prev && in_array( $ext_lower, array( 'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif' ), true );

			$download_url = '';
			$preview_url  = '';
			if ( ! $is_locked ) {
				$download_url = $use_proxy ? MWDownloads_Security::build_download_url( $post_id, 'attachment', 900 ) : esc_url_raw( $file['url'] );
				if ( $previewable ) {
					$preview_url = $use_proxy ? MWDownloads_Security::build_download_url( $post_id, 'inline', 900 ) : esc_url_raw( $file['url'] );
				}
			}

			$items[] = array(
				'id'           => $post_id,
				'title'        => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
				'file_title'   => $file['title'],
				'filename'     => $file['filename'],
				'extension'    => $file['extension'],
				'size'         => $file['size'],
				'url'          => $download_url,
				'preview_url'  => $preview_url,
				'proxied'      => $use_proxy,
				'locked'       => $is_locked,
				'protection'   => $protection,
				'masked_email' => 'otp' === $protection ? MWDownloads_Security::mask_email( MWDownloads_Metabox::get_recipient_email( $post_id ) ) : '',
				'login_url'    => 'login' === $protection ? wp_login_url( wp_get_referer() ? wp_get_referer() : (string) get_post_type_archive_link( 'download' ) ) : '',
				'expired'      => $is_expired,
				'previewable'  => $previewable,
				'doc_id'       => MWDownloads_Metabox::get_doc_id( $post_id ),
				'verify_code'  => MWDownloads_Metabox::get_verify_code( $post_id ),
				'categories'   => $categories,
				'date'         => get_the_date( '', $post_id ),
			);
		}

		wp_reset_postdata();

		wp_send_json_success(
			array(
				'items' => $items,
				'total' => (int) $download_query->found_posts,
				'pages' => (int) $download_query->max_num_pages,
				'page'  => $paged,
			)
		);
	}

	/**
	 * Unlock a passcode-protected download item after verifying PIN/password.
	 */
	public function ajax_unlock_download() {
		check_ajax_referer( 'mwdownloads_search_nonce', 'nonce' );

		$post_id  = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$passcode = isset( $_POST['passcode'] ) ? trim( (string) wp_unslash( $_POST['passcode'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( $post_id <= 0 || 'download' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Download not found.', 'mwdownloads' ) ), 404 );
		}

		if ( MWDownloads_Metabox::is_expired( $post_id ) && MWDownloads_Settings::get( 'hide_expired' ) ) {
			wp_send_json_error( array( 'message' => __( 'This download has expired.', 'mwdownloads' ) ), 403 );
		}

		if ( MWDownloads_Metabox::requires_otp( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Email verification is required for this file.', 'mwdownloads' ) ), 403 );
		}

		$owner_id = MWDownloads_Metabox::get_owner_user_id( $post_id );
		if ( $owner_id > 0 && get_current_user_id() !== $owner_id && ! current_user_can( 'edit_others_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Please log in with the authorized account.', 'mwdownloads' ) ), 403 );
		}

		if ( MWDownloads_Metabox::is_locked( $post_id ) && ! MWDownloads_Metabox::verify_passcode( $post_id, $passcode ) ) {
			wp_send_json_error( array( 'message' => __( 'Incorrect PIN or password.', 'mwdownloads' ) ), 403 );
		}

		$file     = MWDownloads_Metabox::get_file_data( $post_id );
		$has_file = ! empty( $file ) && ( ! empty( $file['url'] ) || ! empty( $file['in_vault'] ) );
		if ( ! $has_file ) {
			wp_send_json_error( array( 'message' => __( 'No file attached.', 'mwdownloads' ) ), 404 );
		}

		$use_proxy = ! empty( $file['in_vault'] ) || (bool) MWDownloads_Settings::get( 'proxy_downloads' );
		$dl_url    = $use_proxy ? MWDownloads_Security::build_download_url( $post_id, 'attachment', 900 ) : esc_url_raw( $file['url'] );

		wp_send_json_success(
			array(
				'url'       => $dl_url,
				'proxied'   => $use_proxy,
				'filename'  => $file['filename'],
				'extension' => $file['extension'],
			)
		);
	}

	/**
	 * Verify certificate authenticity by its unique verification code.
	 */
	public function ajax_verify_code() {
		check_ajax_referer( 'mwdownloads_search_nonce', 'nonce' );

		$code = isset( $_GET['code'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['code'] ) ) ) : '';
		if ( '' === $code ) {
			wp_send_json_success( array( 'status' => 'not_found' ) );
		}

		$matches = get_posts(
			array(
				'post_type'      => 'download',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => '_mwdownloads_verify_code',
						'value'   => $code,
						'compare' => '=',
					),
				),
			)
		);

		if ( empty( $matches ) ) {
			wp_send_json_success( array( 'status' => 'not_found' ) );
		}

		$post_id      = (int) $matches[0]->ID;
		$is_expired   = MWDownloads_Metabox::is_expired( $post_id );
		$owner_id     = MWDownloads_Metabox::get_owner_user_id( $post_id );
		$needs_login  = $owner_id > 0 && get_current_user_id() !== $owner_id && ! current_user_can( 'edit_others_posts' );
		$requires_otp = ! $needs_login && MWDownloads_Metabox::requires_otp( $post_id );
		$is_pin       = ! $needs_login && ! $requires_otp && MWDownloads_Metabox::is_locked( $post_id );
		$is_locked    = $needs_login || $requires_otp || $is_pin;
		$file         = MWDownloads_Metabox::get_file_data( $post_id );
		$has_file     = ! empty( $file ) && ( ! empty( $file['url'] ) || ! empty( $file['in_vault'] ) );

		$protection = 'none';
		if ( $needs_login ) {
			$protection = 'login';
		} elseif ( $requires_otp ) {
			$protection = 'otp';
		} elseif ( $is_pin ) {
			$protection = 'pin';
		}

		$use_proxy    = ! empty( $file['in_vault'] ) || (bool) MWDownloads_Settings::get( 'proxy_downloads' );
		$download_url = '';
		if ( ! $is_locked && ! $is_expired && $has_file ) {
			$download_url = $use_proxy ? MWDownloads_Security::build_download_url( $post_id, 'attachment', 900 ) : esc_url_raw( $file['url'] );
		}

		$terms      = get_the_terms( $post_id, 'category' );
		$categories = array();
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[] = $term->name;
			}
		}

		wp_send_json_success(
			array(
				'status'       => $is_expired ? 'expired' : 'valid',
				'id'           => $post_id,
				'title'        => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
				'doc_id'       => MWDownloads_Metabox::get_doc_id( $post_id ),
				'verify_code'  => MWDownloads_Metabox::get_verify_code( $post_id ),
				'date'         => get_the_date( '', $post_id ),
				'expires_at'   => MWDownloads_Metabox::get_expires_at( $post_id ),
				'categories'   => $categories,
				'locked'       => $is_locked,
				'protection'   => $protection,
				'masked_email' => 'otp' === $protection ? MWDownloads_Security::mask_email( MWDownloads_Metabox::get_recipient_email( $post_id ) ) : '',
				'login_url'    => 'login' === $protection ? wp_login_url( wp_get_referer() ? wp_get_referer() : (string) get_post_type_archive_link( 'download' ) ) : '',
				'proxied'      => $use_proxy,
				'url'          => $download_url,
			)
		);
	}

	/**
	 * Track download clicks cleanly.
	 */
	public function ajax_track_download() {
		check_ajax_referer( 'mwdownloads_track_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		if ( $post_id <= 0 || 'download' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			wp_send_json_error( array( 'message' => 'invalid_post' ), 400 );
		}

		$count = (int) get_post_meta( $post_id, '_mwdownloads_count', true );
		update_post_meta( $post_id, '_mwdownloads_count', $count + 1 );

		wp_send_json_success( array( 'count' => $count + 1 ) );
	}

	/**
	 * Resolve a category ID from either a numeric ID or category slug.
	 *
	 * @param string $category Category slug or numeric ID.
	 * @return int
	 */
	private function resolve_category_id( $category ) {
		if ( '' === $category ) {
			return 0;
		}

		if ( is_numeric( $category ) ) {
			return absint( $category );
		}

		$term = get_term_by( 'slug', $category, 'category' );
		return $term && ! is_wp_error( $term ) ? (int) $term->term_id : 0;
	}

	/**
	 * Return IDs of published 'download' posts to filter non-empty categories.
	 *
	 * @return array
	 */
	private function get_published_download_ids() {
		$ids = get_posts(
			array(
				'post_type'      => 'download',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		return is_array( $ids ) ? $ids : array();
	}
}
