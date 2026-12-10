<?php
/**
 * Custom Post Type, archive template, and admin list table columns.
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and manages the 'download' custom post type.
 */
class MWDownloads_CPT {

	/**
	 * Hook into WordPress.
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_filter( 'template_include', array( $this, 'template_include' ), 99 );
		add_filter( 'manage_download_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_download_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_filter( 'manage_edit-download_sortable_columns', array( $this, 'sortable_columns' ) );
		add_action( 'pre_get_posts', array( $this, 'sort_by_downloads' ) );
		add_action( 'admin_notices', array( $this, 'admin_shortcode_banner' ) );
	}

	/**
	 * Register the 'download' custom post type.
	 */
	public function register_post_type() {
		$labels = array(
			'name'                  => _x( 'Downloads', 'Post type general name', 'mwdownloads' ),
			'singular_name'         => _x( 'Download', 'Post type singular name', 'mwdownloads' ),
			'menu_name'             => __( 'Downloads', 'mwdownloads' ),
			'name_admin_bar'        => __( 'Download', 'mwdownloads' ),
			'all_items'             => __( 'All Downloads', 'mwdownloads' ),
			'add_new'               => __( 'Add New', 'mwdownloads' ),
			'add_new_item'          => __( 'Add New Download', 'mwdownloads' ),
			'edit_item'             => __( 'Edit Download', 'mwdownloads' ),
			'new_item'              => __( 'New Download', 'mwdownloads' ),
			'view_item'             => __( 'View Download', 'mwdownloads' ),
			'view_items'            => __( 'View Downloads', 'mwdownloads' ),
			'search_items'          => __( 'Search Downloads', 'mwdownloads' ),
			'not_found'             => __( 'No downloads found.', 'mwdownloads' ),
			'not_found_in_trash'    => __( 'No downloads found in Trash.', 'mwdownloads' ),
			'featured_image'        => __( 'Cover Image', 'mwdownloads' ),
			'set_featured_image'    => __( 'Set cover image', 'mwdownloads' ),
			'remove_featured_image' => __( 'Remove cover image', 'mwdownloads' ),
			'use_featured_image'    => __( 'Use as cover image', 'mwdownloads' ),
		);

		$default_slug    = (string) MWDownloads_Settings::get( 'archive_slug' );
		$slug            = sanitize_title( apply_filters( 'mwdownloads_rewrite_slug', '' !== $default_slug ? $default_slug : 'download' ) );
		$show_in_rest    = (bool) apply_filters( 'mwdownloads_show_in_rest', (bool) MWDownloads_Settings::get( 'show_in_rest' ) );
		$exclude_search  = (bool) apply_filters( 'mwdownloads_exclude_from_search', (bool) MWDownloads_Settings::get( 'exclude_from_search' ) );

		$menu_svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" fill-rule="evenodd" d="M5 2a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V6.828a2 2 0 0 0-.586-1.414l-2.828-2.828A2 2 0 0 0 12.172 2H5Zm5 4.25a.75.75 0 0 1 .75.75v3.69l1.22-1.22a.75.75 0 1 1 1.06 1.06l-2.5 2.5a.75.75 0 0 1-1.06 0l-2.5-2.5a.75.75 0 1 1 1.06-1.06l1.22 1.22V7a.75.75 0 0 1 .75-.75ZM6.5 14.25a.75.75 0 0 0 0 1.5h7a.75.75 0 0 0 0-1.5h-7Z" clip-rule="evenodd"/></svg>';

		$args = array(
			'label'               => __( 'Downloads', 'mwdownloads' ),
			'labels'              => $labels,
			'description'         => __( 'Downloadable files, certificates, and documents.', 'mwdownloads' ),
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			'show_in_rest'        => $show_in_rest,
			'has_archive'         => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => true,
			'delete_with_user'    => false,
			'exclude_from_search' => $exclude_search,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'hierarchical'        => false,
			'rewrite'             => array(
				'slug'       => $slug,
				'with_front' => false,
			),
			'query_var'           => true,
			'menu_icon'           => 'data:image/svg+xml;base64,' . base64_encode( $menu_svg ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			'supports'            => array( 'title' ),
			'taxonomies'          => array( 'category' ),
		);

		register_post_type( 'download', $args );
	}

	/**
	 * Load the plugin archive and single templates for the 'download' post type,
	 * ensuring compatibility with both Block Themes (FSE) and Classic Themes.
	 *
	 * @param string $template Resolved template path.
	 * @return string
	 */
	public function template_include( $template ) {
		if ( is_post_type_archive( 'download' ) ) {
			$theme_template = locate_template( array( 'archive-download.php' ) );
			if ( $theme_template ) {
				return $theme_template;
			}

			$plugin_template = MWDOWNLOADS_DIR . 'template/archive-download.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		}

		if ( is_singular( 'download' ) ) {
			$theme_template = locate_template( array( 'single-download.php' ) );
			if ( $theme_template ) {
				return $theme_template;
			}

			$plugin_template = MWDOWNLOADS_DIR . 'template/single-download.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		}

		return $template;
	}

	/**
	 * Customize columns on the Downloads admin list screen.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function columns( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;
			if ( 'title' === $key ) {
				$new_columns['mwdownloads_file']  = __( 'Attached File', 'mwdownloads' );
				$new_columns['mwdownloads_meta']  = __( 'ID / Code', 'mwdownloads' );
				$new_columns['mwdownloads_count'] = __( 'Downloads', 'mwdownloads' );
			}
		}

		return $new_columns;
	}

	/**
	 * Render custom column cells on the Downloads admin list screen.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function column_content( $column, $post_id ) {
		if ( 'mwdownloads_file' === $column ) {
			$file        = MWDownloads_Metabox::get_file_data( (int) $post_id );
			$is_locked   = MWDownloads_Metabox::is_locked( (int) $post_id );
			$requires_otp = MWDownloads_Metabox::requires_otp( (int) $post_id );
			$owner_id    = MWDownloads_Metabox::get_owner_user_id( (int) $post_id );
			$expired     = MWDownloads_Metabox::is_expired( (int) $post_id );
			$preview_url = ! empty( $file['admin_preview_url'] ) ? $file['admin_preview_url'] : ( ! empty( $file['url'] ) ? $file['url'] : '' );

			if ( empty( $file ) || '' === $preview_url ) {
				printf(
					'<span class="mwd-badge-missing">%s</span>',
					esc_html__( 'No file attached', 'mwdownloads' )
				);
				return;
			}

			$ext  = ! empty( $file['extension'] ) ? $file['extension'] : __( 'FILE', 'mwdownloads' );
			$name = ! empty( $file['filename'] ) ? $file['filename'] : $file['title'];

			echo '<div class="mwd-list-file">';
			printf( '<span class="mwd-badge-ext">%s</span> ', esc_html( $ext ) );
			printf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" class="mwd-badge-file">%s</a>',
				esc_url( $preview_url ),
				esc_html( $name )
			);
			if ( ! empty( $file['size'] ) ) {
				printf( ' <span class="mwd-list-size">(%s)</span>', esc_html( $file['size'] ) );
			}
			if ( ! empty( $file['in_vault'] ) ) {
				printf( ' <span class="mwd-badge-vault">%s</span>', esc_html__( 'Vault', 'mwdownloads' ) );
			}
			if ( $requires_otp ) {
				printf( ' <span class="mwd-badge-otp">%s</span>', esc_html__( 'OTP', 'mwdownloads' ) );
			}
			if ( $owner_id > 0 ) {
				printf( ' <span class="mwd-badge-owner">%s</span>', esc_html__( 'Owner', 'mwdownloads' ) );
			}
			if ( $is_locked ) {
				printf( ' <span class="mwd-badge-locked">%s</span>', esc_html__( 'Locked', 'mwdownloads' ) );
			}
			if ( $expired ) {
				printf( ' <span class="mwd-badge-missing">%s</span>', esc_html__( 'Expired', 'mwdownloads' ) );
			}
			echo '</div>';
			return;
		}

		if ( 'mwdownloads_meta' === $column ) {
			$doc_id = MWDownloads_Metabox::get_doc_id( (int) $post_id );
			$code   = MWDownloads_Metabox::get_verify_code( (int) $post_id );

			if ( '' === $doc_id && '' === $code ) {
				echo '<span class="mwd-list-size">&mdash;</span>';
				return;
			}

			echo '<div class="mwd-list-meta">';
			if ( '' !== $doc_id ) {
				printf( '<div><strong>%s:</strong> %s</div>', esc_html__( 'ID', 'mwdownloads' ), esc_html( $doc_id ) );
			}
			if ( '' !== $code ) {
				printf( '<div><code>%s</code></div>', esc_html( $code ) );
			}
			echo '</div>';
			return;
		}

		if ( 'mwdownloads_count' === $column ) {
			$count = (int) get_post_meta( (int) $post_id, '_mwdownloads_count', true );
			printf(
				'<span class="mwd-badge-count">%s</span>',
				esc_html( number_format_i18n( $count ) )
			);
		}
	}

	/**
	 * Register sortable columns for the Downloads list table.
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function sortable_columns( $columns ) {
		$columns['mwdownloads_count'] = 'mwdownloads_count';
		return $columns;
	}

	/**
	 * Handle sorting by download count in the admin list table.
	 *
	 * @param WP_Query $query Main admin query.
	 */
	public function sort_by_downloads( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( 'download' !== $query->get( 'post_type' ) ) {
			return;
		}

		if ( 'mwdownloads_count' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', '_mwdownloads_count' );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}

	/**
	 * Display a helpful banner with shortcode and archive link on the Downloads list screen.
	 */
	public function admin_shortcode_banner() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-download' !== $screen->id ) {
			return;
		}

		$archive_url = get_post_type_archive_link( 'download' );
		?>
		<div class="mwd-admin-banner notice notice-info">
			<div class="mwd-admin-banner-inner">
				<div>
					<strong><?php esc_html_e( 'MWDownloads Search Shortcode:', 'mwdownloads' ); ?></strong>
					<code id="mwd-banner-shortcode">[search_mwdownload]</code>
					<button type="button" class="button button-small mwd-copy-btn" data-copy="[search_mwdownload]" data-copied="<?php echo esc_attr__( 'Copied!', 'mwdownloads' ); ?>">
						<?php esc_html_e( 'Copy', 'mwdownloads' ); ?>
					</button>
				</div>
				<div class="mwd-banner-actions">
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=download&page=mwdownloads-bulk-upload' ) ); ?>" class="button button-primary button-small">
						<?php esc_html_e( 'Bulk Upload', 'mwdownloads' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=download&page=mwdownloads-settings' ) ); ?>" class="button button-secondary button-small">
						<?php esc_html_e( 'Settings & Stats', 'mwdownloads' ); ?>
					</a>
					<?php if ( $archive_url ) : ?>
						<a href="<?php echo esc_url( $archive_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary button-small">
							<?php esc_html_e( 'View Public Archive', 'mwdownloads' ); ?> &rarr;
						</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
