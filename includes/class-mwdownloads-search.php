<?php
/**
 * Shortcode, Gutenberg block, and AJAX search/tracking endpoints.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides the search UI, Gutenberg block, and AJAX endpoints.
 */
class MWDownloads_Search {

	/**
	 * Hook into WordPress.
	 */
	public function register() {
		add_shortcode( 'search_mwdownload', array( $this, 'render_shortcode' ) );
		add_shortcode( 'mwdownloads', array( $this, 'render_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );

		// Modern AJAX endpoints.
		add_action( 'wp_ajax_mwdownloads_search', array( $this, 'ajax_search' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_search', array( $this, 'ajax_search' ) );

		// Legacy action aliases for backwards compatibility.
		add_action( 'wp_ajax_search_mwdownload', array( $this, 'ajax_search' ) );
		add_action( 'wp_ajax_nopriv_search_mwdownload', array( $this, 'ajax_search' ) );

		// Download counter tracking.
		add_action( 'wp_ajax_mwdownloads_track_download', array( $this, 'ajax_track_download' ) );
		add_action( 'wp_ajax_nopriv_mwdownloads_track_download', array( $this, 'ajax_track_download' ) );
	}

	/**
	 * Register the zero-build Gutenberg block.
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
	}

	/**
	 * Render callback for the Gutenberg block.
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
	 * Render callback for the [search_mwdownload] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'           => __( 'Search Downloads', 'mwdownloads' ),
				'subtitle'        => __( 'Enter a name, ID number, or keyword to find your document.', 'mwdownloads' ),
				'placeholder'     => __( 'Search by name, ID or title...', 'mwdownloads' ),
				'button_text'     => __( 'Search', 'mwdownloads' ),
				'per_page'        => 10,
				'show_categories' => 'yes',
				'show_initial'    => 'no',
				'category'        => '',
			),
			$atts,
			'search_mwdownload'
		);

		return $this->render_search( $atts );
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

		$query_args = array(
			'post_type'      => 'download',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( '' !== $raw_query ) {
			$query_args['s'] = $raw_query;
		}

		if ( $category > 0 ) {
			$query_args['cat'] = $category;
		}

		$download_query = new WP_Query( $query_args );
		$items          = array();

		while ( $download_query->have_posts() ) {
			$download_query->the_post();
			$post_id = get_the_ID();
			$file    = MWDownloads_Metabox::get_file_data( $post_id );

			if ( empty( $file ) || empty( $file['url'] ) ) {
				continue;
			}

			$terms      = get_the_terms( $post_id, 'category' );
			$categories = array();
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				foreach ( $terms as $term ) {
					$categories[] = $term->name;
				}
			}

			$items[] = array(
				'id'         => $post_id,
				'title'      => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
				'file_title' => $file['title'],
				'filename'   => $file['filename'],
				'extension'  => $file['extension'],
				'size'       => $file['size'],
				'url'        => esc_url_raw( $file['url'] ),
				'categories' => $categories,
				'date'       => get_the_date( '', $post_id ),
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
