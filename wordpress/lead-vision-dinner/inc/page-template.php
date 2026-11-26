<?php
/**
 * Makes /dinner and /dinner/table 100% LEAD Africa.
 *
 * Pages holding [lead_vision_dinner] or [lead_vision_dinner_table] use the
 * plugin's own template (templates/africa-page.php) instead of the theme's,
 * so the English-track site header and footer never appear around them.
 * wp_head() and wp_footer() still run, so analytics and the admin bar work.
 *
 * To go back to the theme's header and footer:
 *   add_filter( 'lead_vd_africa_page', '__return_false' );
 *
 * @package LEAD\VisionDinner
 */

namespace LEAD\VisionDinner\PageTemplate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SHORTCODES = array( 'lead_vision_dinner', 'lead_vision_dinner_table' );

/**
 * True when the content holds the shortcode, even nested inside page-builder rows.
 *
 * has_shortcode() only looks inside shortcodes that are already registered, and
 * WPBakery (Salient) registers its [vc_row] and [vc_column] late, so a dinner
 * shortcode inside them isn't found that way. The pattern needs a space, "]" or
 * "/" after the name, so [lead_vision_dinner] doesn't match [lead_vision_dinner_table].
 *
 * @param string $content Post content.
 * @param string $tag     Shortcode name.
 * @return bool
 */
function contains_shortcode( $content, $tag ) {
	$content = (string) $content;
	if ( has_shortcode( $content, $tag ) ) {
		return true;
	}
	return 1 === preg_match( '/\[' . preg_quote( $tag, '/' ) . '[\s\]\/]/', $content );
}

/**
 * True when the current request is a dinner page.
 *
 * @return bool
 */
function is_dinner_page() {
	if ( ! is_singular() ) {
		return false;
	}
	$post = get_post();
	if ( ! $post ) {
		return false;
	}
	foreach ( SHORTCODES as $tag ) {
		if ( contains_shortcode( $post->post_content, $tag ) ) {
			return true;
		}
	}
	return false;
}

add_filter(
	'template_include',
	function ( $template ) {
		if ( is_dinner_page() && apply_filters( 'lead_vd_africa_page', true ) ) {
			return LEAD_VD_DIR . 'templates/africa-page.php';
		}
		return $template;
	},
	99
);

/**
 * The private guest page holds personal details behind a token: keep it out of search.
 */
add_filter(
	'wp_robots',
	function ( $robots ) {
		$post = is_singular() ? get_post() : null;
		if ( $post && contains_shortcode( $post->post_content, 'lead_vision_dinner_table' ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

/**
 * LEAD Africa footer, shared by both pages.
 *
 * @return string
 */
function footer() {
	$img   = LEAD_VD_URL . 'assets/img/';
	$links = apply_filters(
		'lead_vd_footer_links',
		array(
			'LEAD Africa'   => 'https://www.leadcma.org/africa/',
			'Give'          => 'https://www.leadcma.org/give/',
			'leadcma.org'   => 'https://www.leadcma.org/',
		)
	);

	ob_start();
	?>
	<footer class="lvd lvd-footer">
		<div class="lvd-footer__inner">
			<a class="lvd-footer__brand" href="https://www.leadcma.org/africa/"><img src="<?php echo esc_url( $img . 'lead-africa-white-red.png' ); ?>" alt="LEAD Africa" width="160"></a>
			<nav class="lvd-footer__links" aria-label="LEAD Africa">
				<?php foreach ( $links as $label => $url ) : ?>
					<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="lvd-footer__contact">
				<a href="tel:+18775323262">1-877-LEADCMA (532-3262)</a>
				<span>The LEAD Program · PO Box 140, Centerburg, OH 43011</span>
			</div>
			<div class="lvd-footer__fine">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> The LEAD Program. All rights reserved.</div>
		</div>
	</footer>
	<?php
	return (string) ob_get_clean();
}
