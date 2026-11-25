<?php
/**
 * Full-page template for the Vision Dinner pages: LEAD Africa only, no theme header or footer.
 *
 * The content is rendered before wp_head() so the plugin's CSS and JS are
 * enqueued in time to print in <head> (no flash of unstyled page).
 *
 * @package LEAD\VisionDinner
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lead_vd_content = '';
while ( have_posts() ) {
	the_post();
	$lead_vd_content .= apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
}
rewind_posts();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#111111">
	<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%23ED1B23'/%3E%3Cpath d='M32 13 50 51H40.5L32 32.5 23.5 51H14Z' fill='%23fff'/%3E%3C/svg%3E">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'lvd-africa-page' ); ?>>
<?php wp_body_open(); ?>
<div class="lvd-africa-page__content">
	<?php echo $lead_vd_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?>
</div>
<?php echo \LEAD\VisionDinner\PageTemplate\footer(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
<?php wp_footer(); ?>
</body>
</html>
