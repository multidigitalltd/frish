<?php
/**
 * Product page parts, and rules for products without a price.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a product has a price. A price of zero means nobody has set one yet.
 *
 * @param WC_Product $product Product.
 */
function frish_has_price( WC_Product $product ): bool {
	return (float) $product->get_price() > 0;
}

/**
 * A product without a price cannot be bought, only asked about.
 *
 * @param bool       $purchasable Whether it can be bought.
 * @param WC_Product $product     Product.
 */
function frish_purchasable( $purchasable, $product ): bool {
	return $purchasable && frish_has_price( $product );
}
add_filter( 'woocommerce_is_purchasable', 'frish_purchasable', 10, 2 );
add_filter( 'woocommerce_variation_is_purchasable', 'frish_purchasable', 10, 2 );

/**
 * Print words instead of a missing price or of "0.00".
 *
 * @param string     $html    Price markup.
 * @param WC_Product $product Product.
 */
function frish_price_html( $html, $product ): string {
	return frish_has_price( $product ) || $product->is_type( 'grouped' ) ? (string) $html : '<span class="price-ask">' . esc_html__( 'מחיר בפנייה לחנות', 'frish-theme' ) . '</span>';
}
add_filter( 'woocommerce_get_price_html', 'frish_price_html', 10, 2 );

/**
 * Arrange the product page. WooCommerce's hooks stay in place for the plugins that use them.
 */
function frish_arrange_product(): void {
	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );

	add_action( 'woocommerce_before_single_product', 'woocommerce_breadcrumb', 5 );
	add_action( 'woocommerce_before_single_product_summary', 'frish_product_gallery', 20 );
	add_action( 'woocommerce_single_product_summary', 'frish_product_brand', 3 );
	add_action( 'woocommerce_single_product_summary', 'frish_product_ask', 29 );
	add_action( 'woocommerce_single_product_summary', 'frish_product_wish', 35 );
	add_action( 'woocommerce_single_product_summary', 'frish_product_meta', 40 );
	add_action( 'woocommerce_after_single_product_summary', 'frish_product_details', 10 );
	add_action( 'woocommerce_after_single_product_summary', 'frish_related_products', 20 );
}
add_action( 'init', 'frish_arrange_product' );

/**
 * Take WooCommerce's own brand line off the product page: the brand is shown above the name.
 */
function frish_hide_brand_line(): void {
	if ( isset( $GLOBALS['WC_Brands'] ) ) {
		remove_action( 'woocommerce_product_meta_end', array( $GLOBALS['WC_Brands'], 'show_brand' ) );
	}
}
add_action( 'wp', 'frish_hide_brand_line' );

/*
 * The words of the buying form are set here, so they do not depend on how complete WooCommerce's
 * translation is.
 */
add_filter( 'woocommerce_product_single_add_to_cart_text', static fn( $text, $product ) => $product->is_type( 'external' ) ? $text : __( 'הוספה לסל', 'frish-theme' ), 10, 2 );
add_filter( 'woocommerce_reset_variations_link', static fn() => '<a class="reset_variations" href="#">' . esc_html__( 'ניקוי הבחירה', 'frish-theme' ) . '</a>' );
add_filter( 'woocommerce_breadcrumb_defaults', static fn( $args ) => array( 'home' => __( 'עמוד הבית', 'frish-theme' ) ) + $args );
add_filter( 'woocommerce_get_availability_text', static fn( $text, $product ) => $product->is_in_stock() ? $text : __( 'אזל מהמלאי', 'frish-theme' ), 10, 2 );

/**
 * Hebrew titles for WooCommerce's own sections.
 *
 * @param array $tabs Sections.
 * @return array
 */
function frish_tab_titles( $tabs ) {
	$titles = array(
		'description'            => __( 'תיאור', 'frish-theme' ),
		'additional_information' => __( 'מידע נוסף', 'frish-theme' ),
		'reviews'                => __( 'חוות דעת', 'frish-theme' ),
	);
	foreach ( array_intersect_key( $titles, $tabs ) as $key => $title ) {
		$tabs[ $key ]['title'] = $title;
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'frish_tab_titles', 99 );

// Every combination is in the page, so choosing one never waits for the server.
add_filter( 'woocommerce_ajax_variation_threshold', static fn() => 200 );

/**
 * Gallery: a strip that scrolls by touch, small images to jump with, and a large view.
 */
function frish_product_gallery(): void {
	global $product;
	get_template_part( 'template-parts/product/gallery', null, array( 'product' => $product ) );
}

/**
 * Brand of the product, above its name.
 */
function frish_product_brand(): void {
	$brands = get_the_terms( get_the_ID(), 'product_brand' );
	if ( ! is_array( $brands ) ) {
		return;
	}
	$brand = $brands[0];
	$logo  = (int) get_term_meta( $brand->term_id, 'thumbnail_id', true );
	echo '<a class="summary__brand" href="' . esc_url( get_term_link( $brand ) ) . '">';
	if ( $logo ) {
		echo '<img src="' . esc_url( (string) wp_get_attachment_image_url( $logo, 'medium' ) ) . '" alt="' . esc_attr( $brand->name ) . '" width="110" height="56" loading="lazy" fetchpriority="low">';
	} else {
		echo esc_html( $brand->name );
	}
	echo '</a>';
}

/**
 * Print the brand of a product on its card: the logo, or the name when there is none.
 *
 * @param WC_Product $product Product.
 */
function frish_card_brand( WC_Product $product ): void {
	static $known = array();
	$brands       = get_the_terms( $product->get_id(), 'product_brand' );
	if ( ! is_array( $brands ) ) {
		return;
	}
	$brand = $brands[0];
	if ( ! isset( $known[ $brand->term_id ] ) ) {
		$logo  = (int) get_term_meta( $brand->term_id, 'thumbnail_id', true );
		$image = $logo ? wp_get_attachment_image_src( $logo, 'medium' ) : false;

		$known[ $brand->term_id ] = $image
			? sprintf( '<img src="%s" alt="%s" width="%d" height="%d" loading="lazy" decoding="async">', esc_url( $image[0] ), esc_attr( $brand->name ), absint( $image[1] ), absint( $image[2] ) )
			: esc_html( $brand->name );
	}
	echo $known[ $brand->term_id ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
}

/**
 * Instead of the cart button, ways to ask about a product that has no price.
 */
function frish_product_ask(): void {
	global $product;
	if ( frish_has_price( $product ) || $product->is_type( array( 'grouped', 'external' ) ) ) {
		return;
	}
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
	echo '<div class="ask"><p>' . esc_html__( 'המחיר של המוצר הזה נמסר בחנות. אפשר להתקשר, או להשאיר פרטים בטופס ונחזור אליך.', 'frish-theme' ) . '</p>';
	if ( '' !== frish_phone_href( 'phone' ) ) {
		printf( '<a class="buy-button" href="%s">%s <bdi>%s</bdi></a>', esc_url( frish_phone_href( 'phone' ), array( 'tel' ) ), esc_html__( 'חיוג לחנות:', 'frish-theme' ), esc_html( frish_option( 'phone' ) ) );
	}
	echo '<a class="buy-button buy-button--second" href="#contact">' . esc_html__( 'השארת פרטים', 'frish-theme' ) . '</a></div>';
}

/**
 * Print a mark on the product's image: sold out, or how much is taken off.
 *
 * @param WC_Product $product Product.
 */
function frish_product_badge( WC_Product $product ): void {
	if ( ! $product->is_in_stock() ) {
		echo '<span class="badge badge--out">' . esc_html__( 'אזל מהמלאי', 'frish-theme' ) . '</span>';
		return;
	}
	if ( ! $product->is_on_sale() ) {
		return;
	}
	$full = $product->is_type( 'simple' ) ? (float) $product->get_regular_price() : 0;
	$off  = $full > 0 ? (int) round( 100 - 100 * (float) $product->get_price() / $full ) : 0;
	/* translators: %d: percentage taken off the price. */
	echo '<span class="badge">' . esc_html( $off > 0 ? sprintf( __( '%d%% הנחה', 'frish-theme' ), $off ) : __( 'מבצע', 'frish-theme' ) ) . '</span>';
}

/**
 * Print a button that adds a product to the wishlist. The script shows it, as the list is kept
 * in the browser.
 *
 * @param WC_Product $product    Product.
 * @param string     $class_name CSS class.
 * @param string     $text       Text beside the heart. Empty for the heart alone.
 */
function frish_wish_button( WC_Product $product, string $class_name, string $text = '' ): void {
	printf( '<button type="button" class="%s" data-wish="%d" aria-pressed="false" hidden>', esc_attr( $class_name ), absint( $product->get_id() ) );
	frish_icon( 'heart', 22 );
	if ( '' !== $text ) {
		echo esc_html( $text );
	} else {
		echo '<span class="screen-reader-text">' . esc_html__( 'מועדפים:', 'frish-theme' ) . ' ' . esc_html( $product->get_name() ) . '</span>';
	}
	echo '</button>';
}

/**
 * Wishlist button of the product page.
 */
function frish_product_wish(): void {
	global $product;
	frish_wish_button( $product, 'summary__wish', __( 'שמירה במועדפים', 'frish-theme' ) );
}

/**
 * SKU and categories, and whatever plugins add beside them.
 */
function frish_product_meta(): void {
	global $product;
	echo '<div class="product_meta">';
	do_action( 'woocommerce_product_meta_start' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
	$sku = $product->get_sku();
	if ( wc_product_sku_enabled() && ( '' !== $sku || $product->is_type( 'variable' ) ) ) {
		echo '<p class="sku_wrapper"' . ( '' === $sku ? ' hidden' : '' ) . '>' . esc_html__( 'מק"ט:', 'frish-theme' ) . ' <span class="sku">' . esc_html( $sku ) . '</span></p>';
	}
	echo wp_kses_post( wc_get_product_category_list( $product->get_id(), ', ', '<p>' . esc_html__( 'קטגוריות:', 'frish-theme' ) . ' ', '</p>' ) );
	do_action( 'woocommerce_product_meta_end' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
	echo '</div>';
}

/**
 * Description, attributes and whatever plugins add to WooCommerce's tabs, as sections that open
 * and close without a script.
 */
function frish_product_details(): void {
	$tabs = (array) apply_filters( 'woocommerce_product_tabs', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
	if ( ! $tabs ) {
		return;
	}
	echo '<div class="details">';
	$first = true;
	foreach ( $tabs as $key => $tab ) {
		if ( empty( $tab['callback'] ) ) {
			continue;
		}
		echo '<details class="details__item details__item--' . esc_attr( $key ) . '"' . ( $first ? ' open' : '' ) . '><summary><h2>' . esc_html( wp_strip_all_tags( $tab['title'] ) ) . '</h2></summary><div class="details__body entry">';
		call_user_func( $tab['callback'], $key, $tab );
		echo '</div></details>';
		$first = false;
	}
	echo '</div>';
}
// The section's own heading is enough.
add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
add_filter( 'woocommerce_product_additional_information_heading', '__return_empty_string' );

/**
 * Published products that customers may see, in the order given.
 *
 * @param int[] $ids Product IDs.
 * @return WC_Product[]
 */
function frish_visible_products( array $ids ): array {
	$ids = array_filter( array_unique( array_map( 'absint', $ids ) ) );
	_prime_post_caches( $ids );
	$products = array_filter( array_map( 'wc_get_product', $ids ), static fn( $product ) => $product && ! $product->get_parent_id() && 'publish' === $product->get_status() && $product->is_visible() );
	_prime_post_caches( array_filter( array_map( static fn( $product ) => (int) $product->get_image_id(), $products ) ), false );
	return $products;
}

/**
 * Upsells chosen for the product, completed with related products.
 */
function frish_related_products(): void {
	global $product;
	$ids = $product->get_upsell_ids();
	if ( count( $ids ) < 10 ) {
		$ids = array_merge( $ids, wc_get_related_products( $product->get_id(), 10 - count( $ids ), $ids ) );
	}
	$products = frish_visible_products( $ids );
	if ( ! $products ) {
		return;
	}
	echo '<section class="row" data-carousel>';
	frish_section_heading( __( 'מוצרים קשורים', 'frish-theme' ), __( 'קשורים', 'frish-theme' ) );
	echo '<ul class="row__track" data-track>';
	foreach ( $products as $related ) {
		echo '<li>';
		get_template_part( 'template-parts/product-card', null, array( 'product' => $related ) );
		echo '</li>';
	}
	echo '</ul>';
	frish_carousel_buttons();
	echo '</section>';
}

/**
 * Cards of the wishlist.
 *
 * @param WP_REST_Request $request Request.
 */
function frish_cards_endpoint( WP_REST_Request $request ): WP_REST_Response {
	$products = frish_visible_products( array_slice( explode( ',', (string) $request['ids'] ), 0, 60 ) );
	ob_start();
	foreach ( $products as $product ) {
		echo '<li>';
		get_template_part(
			'template-parts/product-card',
			null,
			array(
				'product' => $product,
				'heading' => 'h2',
			)
		);
		echo '</li>';
	}
	return new WP_REST_Response(
		array(
			'ids'  => array_values( array_map( static fn( $product ) => $product->get_id(), $products ) ),
			'html' => ob_get_clean(),
		)
	);
}

/**
 * Register the cards route.
 */
function frish_cards_route(): void {
	register_rest_route(
		'frish/v1',
		'/cards',
		array(
			'methods'             => 'GET',
			'callback'            => 'frish_cards_endpoint',
			'permission_callback' => '__return_true',
			'args'                => array(
				'ids' => array(
					'type'     => 'string',
					'required' => true,
					'pattern'  => '^[0-9,]{1,700}$',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'frish_cards_route' );
