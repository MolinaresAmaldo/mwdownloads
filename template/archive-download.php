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
		<?php echo do_shortcode( '[search_mwdownload]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
		<?php echo do_shortcode( '[search_mwdownload]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</main>
	<?php
	get_footer();
endif;
