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
 * Name of the bundle this page needs besides the global one.
 */
function frish_page_bundle(): string {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( ! function_exists( 'is_shop' ) ) {
		return 'content';
	}
	if ( is_product() ) {
		return 'product';
	}
	if ( '' !== frish_store_shortcode() ) {
		return 'store';
	}
	return is_shop() || is_product_taxonomy() || is_page( 'wishlist' ) ? 'shop' : 'content';
}

/**
 * Enqueue the global bundle, and the page's own.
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
	$page = frish_page_bundle();
	$css  = '' === $page ? null : frish_asset( 'css', $page );
	$js   = '' === $page ? null : frish_asset( 'js', $page );
	if ( $css ) {
		wp_enqueue_style( 'frish-page', $css['url'], array( 'frish-base' ), $css['ver'] );
	}
	if ( $js ) {
		wp_enqueue_script( 'frish-page', $js['url'], array(), $js['ver'], $args );
	}
}
add_action( 'wp_enqueue_scripts', 'frish_enqueue' );

/**
 * Before the page paints: mark it as scripted, so the mobile menu starts closed, and apply the
 * accessibility choices and the shop's view kept in this browser. Without JavaScript the menu stays open and usable.
 */
function frish_js_class(): void {
	$css = frish_asset( 'css', 'a11y' );
	wp_print_inline_script_tag(
		'(function(d){d.classList.add("js");try{var v=localStorage.getItem("frish_view");if(v)d.dataset.view=v;var c=localStorage.getItem("frish_a11y");if(!c)return;d.dataset.a11y=c;'
		. 'var l=document.createElement("link");l.rel="stylesheet";l.id="a11y-css";l.blocking="render";l.href=' . wp_json_encode( $css ? $css['url'] . '?ver=' . $css['ver'] : '' ) . ';document.head.append(l)}catch(e){}})(document.documentElement)'
	);
}
add_action( 'wp_head', 'frish_js_class', 0 );

/**
 * The pages of the shop use the theme's own scripts, so WooCommerce's jQuery scripts are not
 * needed there. The cart, the checkout and the account keep them. The order attribution script stays. Some are added while the page is printed, so
 * this runs again before the footer.
 */
function frish_trim_shop_scripts(): void {
	if ( ! in_array( frish_page_bundle(), array( 'content', 'store' ), true ) ) {
		foreach ( array( 'wc-add-to-cart', 'woocommerce', 'wc-single-product', 'wc-add-to-cart-variation' ) as $handle ) {
			wp_dequeue_script( $handle );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'frish_trim_shop_scripts', 20 );
add_action( 'wp_footer', 'frish_trim_shop_scripts', 5 );
