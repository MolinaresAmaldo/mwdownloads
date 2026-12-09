<?php
/**
 * Archive template for the 'download' custom post type.
 * Supports both Classic Themes and WordPress Block Themes (FSE).
 *
 * @package MWDownloads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mwd_verify_param = isset( $_GET['mwd_verify'] ) ? sanitize_text_field( wp_unslash( $_GET['mwd_verify'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$mwd_show_initial = MWDownloads_Settings::get( 'show_initial' ) ? 'yes' : 'no';

if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) :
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
	<main class="mwd-archive-shell">
		<?php if ( '' !== $mwd_verify_param ) : ?>
			<?php echo do_shortcode( '[mwdownloads_verify]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>
		<?php echo do_shortcode( '[search_mwdownload show_initial="' . esc_attr( $mwd_show_initial ) . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</main>
	<?php echo $mwd_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
	<?php
else :
	get_header();
	?>
	<main id="primary" class="site-main mwd-archive-shell">
		<?php if ( '' !== $mwd_verify_param ) : ?>
			<?php echo do_shortcode( '[mwdownloads_verify]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>
		<?php echo do_shortcode( '[search_mwdownload show_initial="' . esc_attr( $mwd_show_initial ) . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</main>
	<?php
	get_footer();
endif;
