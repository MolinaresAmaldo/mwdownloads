<?php
/**
 * Single template for the 'download' custom post type.
 * Supports both Classic Themes and WordPress Block Themes (FSE).
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mwd_is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();

if ( $mwd_is_block_theme ) :
	$mwd_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
	$mwd_footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
	?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php echo $mwd_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php else : ?>
	<?php get_header(); ?>
<?php endif; ?>

<main id="primary" class="site-main mwd-archive-shell">
	<?php
	while ( have_posts() ) :
		the_post();
		$mwd_post_id      = get_the_ID();
		$mwd_file         = MWDownloads_Metabox::get_file_data( $mwd_post_id );
		$mwd_has_file     = ! empty( $mwd_file ) && ( ! empty( $mwd_file['url'] ) || ! empty( $mwd_file['in_vault'] ) );
		$mwd_archive_url  = get_post_type_archive_link( 'download' );
		$mwd_terms        = get_the_terms( $mwd_post_id, 'category' );
		$mwd_ext          = ! empty( $mwd_file['extension'] ) ? strtoupper( (string) $mwd_file['extension'] ) : 'FILE';
		$mwd_ext_slug     = strtolower( preg_replace( '/[^a-zA-Z0-9]/', '', $mwd_ext ) );
		$mwd_doc_id       = MWDownloads_Metabox::get_doc_id( $mwd_post_id );
		$mwd_verify_code  = MWDownloads_Metabox::get_verify_code( $mwd_post_id );
		$mwd_owner_id     = MWDownloads_Metabox::get_owner_user_id( $mwd_post_id );
		$mwd_requires_otp = MWDownloads_Metabox::requires_otp( $mwd_post_id );
		$mwd_is_locked    = MWDownloads_Metabox::is_locked( $mwd_post_id );
		$mwd_is_expired   = MWDownloads_Metabox::is_expired( $mwd_post_id );

		$mwd_owner_denied  = $mwd_owner_id > 0 && is_user_logged_in() && get_current_user_id() !== $mwd_owner_id && ! current_user_can( 'edit_others_posts' );
		$mwd_needs_login   = $mwd_owner_id > 0 && ! is_user_logged_in();
		$mwd_use_proxy     = ! empty( $mwd_file['in_vault'] ) || (bool) MWDownloads_Settings::get( 'proxy_downloads' );
		$mwd_download_url  = $mwd_use_proxy ? MWDownloads_Security::build_download_url( $mwd_post_id, 'attachment', 900 ) : ( ! empty( $mwd_file['url'] ) ? $mwd_file['url'] : '' );
		$mwd_preview_url   = $mwd_use_proxy ? MWDownloads_Security::build_download_url( $mwd_post_id, 'inline', 900 ) : ( ! empty( $mwd_file['url'] ) ? $mwd_file['url'] : '' );
		$mwd_can_preview   = ! $mwd_owner_denied && ! $mwd_needs_login && ! $mwd_requires_otp && ! $mwd_is_locked && ! $mwd_is_expired && (bool) MWDownloads_Settings::get( 'enable_preview' ) && in_array( $mwd_ext_slug, array( 'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif' ), true );
		?>
		<article id="post-<?php echo esc_attr( (string) $mwd_post_id ); ?>" class="mwd-single-wrap">
			<?php if ( $mwd_archive_url ) : ?>
				<a class="mwd-back-link" href="<?php echo esc_url( $mwd_archive_url ); ?>">
					&larr; <?php esc_html_e( 'Back to all downloads', 'mwdownloads' ); ?>
				</a>
			<?php endif; ?>

			<header class="mwd-single-header">
				<h1 class="mwd-single-title"><?php the_title(); ?></h1>
				<div class="mwd-single-meta">
					<span><?php echo esc_html( get_the_date( '', $mwd_post_id ) ); ?></span>
					<?php if ( '' !== $mwd_doc_id ) : ?>
						<span class="mwd-meta-pill"><?php echo esc_html__( 'ID', 'mwdownloads' ) . ': ' . esc_html( $mwd_doc_id ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $mwd_verify_code ) : ?>
						<span class="mwd-meta-pill"><?php echo esc_html__( 'Code', 'mwdownloads' ) . ': ' . esc_html( $mwd_verify_code ); ?></span>
					<?php endif; ?>
					<?php if ( $mwd_is_expired ) : ?>
						<span class="mwd-meta-pill mwd-meta-expired"><?php esc_html_e( 'Expired', 'mwdownloads' ); ?></span>
					<?php endif; ?>
					<?php if ( ! is_wp_error( $mwd_terms ) && ! empty( $mwd_terms ) ) : ?>
						<?php foreach ( $mwd_terms as $mwd_term ) : ?>
							<span class="mwd-meta-pill mwd-meta-cat"><?php echo esc_html( $mwd_term->name ); ?></span>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			</header>

			<?php if ( $mwd_owner_denied ) : ?>
				<div class="mwd-empty">
					<p class="mwd-empty-title"><?php esc_html_e( 'This file is private and belongs to another account.', 'mwdownloads' ); ?></p>
				</div>
			<?php elseif ( $mwd_is_expired && MWDownloads_Settings::get( 'hide_expired' ) ) : ?>
				<div class="mwd-empty">
					<p class="mwd-empty-title"><?php esc_html_e( 'This download has expired and is no longer available.', 'mwdownloads' ); ?></p>
				</div>
			<?php elseif ( $mwd_has_file ) : ?>
				<div class="mwd-card">
					<div class="mwd-card-left">
						<div class="mwd-file-badge<?php echo $mwd_ext_slug ? ' mwd-ext-' . esc_attr( $mwd_ext_slug ) : ''; ?>">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
								<polyline points="14 2 14 8 20 8"></polyline>
							</svg>
							<span class="mwd-file-badge-ext"><?php echo esc_html( substr( $mwd_ext, 0, 5 ) ); ?></span>
						</div>

						<div class="mwd-card-body">
							<h2 class="mwd-card-title"><?php echo esc_html( ! empty( $mwd_file['title'] ) ? $mwd_file['title'] : $mwd_file['filename'] ); ?></h2>
							<div class="mwd-card-meta">
								<?php if ( ! empty( $mwd_file['filename'] ) ) : ?>
									<span class="mwd-meta-filename" title="<?php echo esc_attr( $mwd_file['filename'] ); ?>">
										<?php echo esc_html( $mwd_file['filename'] ); ?>
									</span>
								<?php endif; ?>
								<?php if ( ! empty( $mwd_file['size'] ) ) : ?>
									<span class="mwd-meta-pill"><?php echo esc_html( $mwd_file['size'] ); ?></span>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="mwd-card-actions">
						<?php if ( $mwd_needs_login ) : ?>
							<a href="<?php echo esc_url( wp_login_url( get_permalink( $mwd_post_id ) ) ); ?>" class="mwd-download-btn mwd-lock-btn">
								<span><?php esc_html_e( 'Log in to Download', 'mwdownloads' ); ?></span>
							</a>
						<?php elseif ( $mwd_requires_otp ) : ?>
							<button
								type="button"
								class="mwd-download-btn mwd-otp-btn"
								data-mwd-otp-id="<?php echo esc_attr( (string) $mwd_post_id ); ?>"
								data-mwd-otp-email="<?php echo esc_attr( MWDownloads_Security::mask_email( MWDownloads_Metabox::get_recipient_email( $mwd_post_id ) ) ); ?>"
								data-mwd-otp-title="<?php echo esc_attr( get_the_title( $mwd_post_id ) ); ?>"
							>
								<span><?php esc_html_e( 'Verify Email & Download', 'mwdownloads' ); ?></span>
							</button>
						<?php elseif ( $mwd_is_locked ) : ?>
							<button
								type="button"
								class="mwd-download-btn mwd-lock-btn"
								data-mwd-unlock-id="<?php echo esc_attr( (string) $mwd_post_id ); ?>"
								data-mwd-unlock-title="<?php echo esc_attr( get_the_title( $mwd_post_id ) ); ?>"
							>
								<span><?php esc_html_e( 'Unlock & Download', 'mwdownloads' ); ?></span>
							</button>
						<?php else : ?>
							<?php if ( $mwd_can_preview && '' !== $mwd_preview_url ) : ?>
								<button
									type="button"
									class="mwd-preview-btn"
									data-mwd-preview-url="<?php echo esc_url( $mwd_preview_url ); ?>"
									data-mwd-preview-ext="<?php echo esc_attr( $mwd_ext ); ?>"
									data-mwd-preview-title="<?php echo esc_attr( get_the_title( $mwd_post_id ) ); ?>"
								>
									<?php esc_html_e( 'Preview', 'mwdownloads' ); ?>
								</button>
							<?php endif; ?>
							<a
								href="<?php echo esc_url( $mwd_download_url ); ?>"
								class="mwd-download-btn"
								download
								rel="noopener noreferrer"
								<?php if ( ! $mwd_use_proxy ) : ?>
									data-mwd-track-id="<?php echo esc_attr( (string) $mwd_post_id ); ?>"
								<?php endif; ?>
							>
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
									<polyline points="7 10 12 15 17 10"></polyline>
									<line x1="12" y1="15" x2="12" y2="3"></line>
								</svg>
								<span><?php esc_html_e( 'Download', 'mwdownloads' ); ?></span>
							</a>
						<?php endif; ?>
					</div>
				</div>
			<?php else : ?>
				<div class="mwd-empty">
					<p class="mwd-empty-title"><?php esc_html_e( 'No file is currently attached to this download.', 'mwdownloads' ); ?></p>
				</div>
			<?php endif; ?>
		</article>
	<?php endwhile; ?>
</main>

<?php if ( $mwd_is_block_theme ) : ?>
	<?php echo $mwd_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
<?php else : ?>
	<?php get_footer(); ?>
<?php endif; ?>
