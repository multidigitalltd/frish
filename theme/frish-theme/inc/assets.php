<?php
/**
 * Front-end assets: one small global bundle, and a bundle per page type that needs more.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL and version of a built asset, or null when the bundle does not exist.
 *
 * @param string $type css or js.
 * @param string $name Bundle name.
 * @return array{url: string, ver: string}|null
 */
function frish_asset( string $type, string $name ): ?array {
	$file = "/assets/dist/{$type}/{$name}.{$type}";
	$path = FRISH_DIR . $file;
	if ( ! is_readable( $path ) ) {
		return null;
	}
	return array(
		'url' => FRISH_URI . $file,
		'ver' => FRISH_VERSION . '.' . filemtime( $path ),
	);
}

/**
 * Brand font files. They are licensed to the client and already sit in the site's uploads,
 * so they are not kept in this repository.
 *
 * @return array<int, array{family: string, weight: int, url: string}>
 */
function frish_fonts(): array {
	$base  = content_url( 'uploads/2025/11/' );
	$fonts = array(
		array(
			'family' => 'Ploni',
			'weight' => 400,
			'url'    => $base . 'ploni-regular-aaa.woff2',
		),
		array(
			'family' => 'Ploni',
			'weight' => 600,
			'url'    => $base . 'ploni-demibold-aaa.woff2',
		),
		array(
			'family' => 'Gveret Levin',
			'weight' => 400,
			'url'    => $base . 'GveretLevinAlefAlefAlef-Regular-2.woff2',
		),
	);
	/**
	 * Filter the brand font files.
	 *
	 * @param array $fonts Font definitions.
	 */
	return (array) apply_filters( 'frish_fonts', $fonts );
}

/**
 * The @font-face rules, small enough to inline. The "Fallback" families are system fonts
 * stretched to the brand fonts' measures, so the text does not move when the brand fonts arrive.
 */
function frish_font_face_css(): string {
	$regular = 'local("Arial"),local("Roboto"),local("Liberation Sans")';
	$css     = '@font-face{font-family:"Ploni Fallback";src:' . $regular . ';font-weight:400 500;size-adjust:93.2%;ascent-override:93.6%;descent-override:34.1%;line-gap-override:30%}'
		. '@font-face{font-family:"Ploni Fallback";src:local("Arial Bold"),local("Roboto Bold"),local("Liberation Sans Bold");font-weight:600 700;size-adjust:88.5%;ascent-override:98.6%;descent-override:35.9%;line-gap-override:31.6%}'
		. '@font-face{font-family:"Gveret Fallback";src:' . $regular . ';size-adjust:86.2%;ascent-override:121.8%;descent-override:46.4%;line-gap-override:52.2%}';
	foreach ( frish_fonts() as $font ) {
		$css .= sprintf(
			'@font-face{font-family:"%s";src:url("%s") format("woff2");font-weight:%d;font-display:swap}',
			esc_attr( $font['family'] ),
			esc_url_raw( $font['url'] ),
			absint( $font['weight'] )
		);
	}
	return $css;
}

/**
 * Enqueue the global bundle.
 */
function frish_enqueue(): void {
	$css = frish_asset( 'css', 'base' );
	$js  = frish_asset( 'js', 'base' );
	if ( $css ) {
		wp_enqueue_style( 'frish-base', $css['url'], array(), $css['ver'] );
		wp_add_inline_style( 'frish-base', frish_font_face_css() );
	}
	$args = array(
		'strategy'  => 'defer',
		'in_footer' => true,
	);
	if ( $js ) {
		wp_enqueue_script( 'frish-base', $js['url'], array(), $js['ver'], $args );
	}
	if ( is_front_page() ) {
		$css = frish_asset( 'css', 'home' );
		$js  = frish_asset( 'js', 'home' );
		if ( $css ) {
			wp_enqueue_style( 'frish-home', $css['url'], array( 'frish-base' ), $css['ver'] );
		}
		if ( $js ) {
			wp_enqueue_script( 'frish-home', $js['url'], array(), $js['ver'], $args );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'frish_enqueue' );

/**
 * Mark the page as scripted before it paints, so the mobile menu starts closed. Without
 * JavaScript the menu stays open and usable.
 */
function frish_js_class(): void {
	wp_print_inline_script_tag( 'document.documentElement.classList.add("js")' );
}
add_action( 'wp_head', 'frish_js_class', 0 );

/**
 * The homepage adds to the cart with the theme's own script, so WooCommerce's jQuery scripts
 * are not needed there. The order attribution script stays.
 */
function frish_trim_home_scripts(): void {
	if ( is_front_page() ) {
		wp_dequeue_script( 'wc-add-to-cart' );
		wp_dequeue_script( 'woocommerce' );
	}
}
add_action( 'wp_enqueue_scripts', 'frish_trim_home_scripts', 20 );
