<?php
/**
 * Homepage: choosing what to show and printing it.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print every section that is switched on, in the order set in the control panel.
 */
function frish_render_home(): void {
	$sections = array_filter( frish_home_sections(), static fn( $section ) => $section['enabled'] );
	_prime_post_caches( frish_section_ids( $sections, 'image' ), false );
	$first = true;
	foreach ( $sections as $section ) {
		ob_start();
		get_template_part( 'template-parts/home/' . $section['type'], null, array( 'first' => $first ) + $section );
		$html = (string) ob_get_clean();
		// A section with nothing to show, such as a banner whose time has passed, does not count.
		$first = $first && '' === trim( $html );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the templates.
	}
}

/**
 * IDs of all the images, or all the products, that the sections use.
 *
 * @param array<int|string, mixed> $data Sections or part of one.
 * @param string                   $kind image or product.
 * @return int[]
 */
function frish_section_ids( array $data, string $kind ): array {
	$ids = array();
	foreach ( $data as $key => $value ) {
		if ( 'products' === $key ) {
			$ids = array_merge( $ids, 'product' === $kind ? $value : array() );
		} elseif ( is_array( $value ) ) {
			$ids = array_merge( $ids, frish_section_ids( $value, $kind ) );
		} elseif ( 'image' === $kind && $value && in_array( $key, array( 'image', 'image_mobile' ), true ) ) {
			$ids[] = $value;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Time of a date field, or null when it is empty.
 *
 * @param string $value Date and time in the site's time zone.
 */
function frish_time( string $value ): ?int {
	$date = '' === $value ? false : date_create_immutable( $value, wp_timezone() );
	return $date ? $date->getTimestamp() : null;
}

/**
 * Items that are inside their dates.
 *
 * @param array<int, array<string, mixed>> $items Banners or offers.
 * @return array<int, array<string, mixed>>
 */
function frish_current_items( array $items ): array {
	$now = time();
	return array_values( array_filter( $items, static fn( $item ) => ( frish_time( $item['from'] ) ?? 0 ) <= $now && ( frish_time( $item['to'] ) ?? PHP_INT_MAX ) > $now ) );
}

/**
 * Clear the cached homepage at every moment a banner or an offer starts or ends.
 */
function frish_schedule_home_changes(): void {
	wp_unschedule_hook( 'frish_home_change' );
	foreach ( frish_home_sections() as $section ) {
		foreach ( in_array( $section['type'], array( 'hero', 'offers' ), true ) ? $section['items'] : array() as $item ) {
			foreach ( array( frish_time( $item['from'] ), frish_time( $item['to'] ) ) as $time ) {
				if ( $time && $time > time() ) {
					wp_schedule_single_event( $time + 5, 'frish_home_change', array( $time ) );
				}
			}
		}
	}
}
add_action( 'update_option_' . FRISH_HOME, 'frish_schedule_home_changes' );
add_action( 'add_option_' . FRISH_HOME, 'frish_schedule_home_changes' );

/**
 * Clear the homepage from LiteSpeed Cache.
 */
function frish_purge_home(): void {
	do_action( 'litespeed_purge_url', home_url( '/' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own action.
}
add_action( 'frish_home_change', 'frish_purge_home' );

/**
 * Products of a section: those that were chosen, or the newest of a category.
 *
 * @param array<string, mixed> $section Section values.
 * @param bool                 $on_sale Whether to show only products with a reduced price.
 * @return WC_Product[]
 */
function frish_section_products( array $section, bool $on_sale = false ): array {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$args = array(
		'status'       => 'publish',
		'visibility'   => 'catalog',
		'stock_status' => array( 'instock', 'onbackorder' ),
		'limit'        => $section['count'],
		'orderby'      => 'date',
		'order'        => 'DESC',
		'frish_priced' => true,
	);
	$sale = $on_sale ? wc_get_product_ids_on_sale() : array();
	if ( 'products' === $section['source'] ) {
		$args['include'] = $on_sale ? array_values( array_intersect( $section['products'], $sale ) ) : $section['products'];
		$args['orderby'] = 'post__in';
		$args['order']   = 'ASC';
	} else {
		$term = $section['category'] ? get_term( $section['category'], 'product_cat' ) : null;
		if ( $term instanceof WP_Term ) {
			$args['category'] = array( $term->slug );
		} elseif ( ! $on_sale ) {
			return array();
		}
		if ( $on_sale ) {
			$args['include'] = $sale;
		}
		$args['frish_with_image'] = true;
	}
	if ( isset( $args['include'] ) && ! $args['include'] ) {
		return array();
	}
	$products = wc_get_products( $args );
	_prime_post_caches( array_filter( array_map( static fn( $product ) => (int) $product->get_image_id(), $products ) ), false );
	return $products;
}

/**
 * Let a product query ask for products that have a price, or an image.
 *
 * @param array<string, mixed> $query Arguments of the WP_Query.
 * @param array<string, mixed> $args  Arguments of the product query.
 * @return array<string, mixed>
 */
function frish_product_query_args( $query, $args ) {
	if ( ! empty( $args['frish_priced'] ) ) {
		$query['frish_priced'] = true;
	}
	if ( ! empty( $args['frish_with_image'] ) ) {
		$query['meta_query'][] = array(
			'key'     => '_thumbnail_id',
			'value'   => 0,
			'compare' => '>',
			'type'    => 'NUMERIC',
		);
	}
	return $query;
}
add_filter( 'woocommerce_product_data_store_cpt_get_products_query', 'frish_product_query_args', 10, 2 );

/**
 * Brands that have a logo and products, those with the most products first.
 *
 * @param int $count How many.
 * @return array<int, array{name: string, url: string, logo: int}>
 */
function frish_brands( int $count ): array {
	$terms  = taxonomy_exists( 'product_brand' ) ? get_terms(
		array(
			'taxonomy' => 'product_brand',
			'orderby'  => 'count',
			'order'    => 'DESC',
			'meta_key' => 'thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A few dozen brands.
		)
	) : array();
	$brands = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$logo = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $logo && count( $brands ) < $count && frish_term_has_products( $term ) ) {
			$brands[] = array(
				'name' => $term->name,
				'url'  => (string) get_term_link( $term ),
				'logo' => $logo,
			);
		}
	}
	_prime_post_caches( array_column( $brands, 'logo' ), false );
	return $brands;
}

/**
 * Print a section heading in handwriting, with a small heart.
 *
 * @param string $title  Heading.
 * @param string $accent Words of it in the accent color.
 * @param string $tag    h1 or h2.
 */
function frish_section_heading( string $title, string $accent = '', string $tag = 'h2' ): void {
	if ( '' === $title ) {
		return;
	}
	$html = esc_html( $title );
	if ( '' !== $accent ) {
		$html = str_replace( esc_html( $accent ), '<span class="accent">' . esc_html( $accent ) . '</span>', $html );
	}
	echo '<' . tag_escape( $tag ) . ' class="section-title"><span>' . $html . '</span><span class="anim anim--turn">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	frish_icon( 'love', 27 );
	echo '</span></' . tag_escape( $tag ) . '>';
}

/**
 * Print a rounded button with an arrow in a circle beside it.
 *
 * @param string $url    Stored link.
 * @param string $text   Button text.
 * @param string $color  sand, blue or rose.
 * @param string $detail What the button is about, for screen readers.
 */
function frish_pill( string $url, string $text, string $color = 'sand', string $detail = '' ): void {
	if ( '' === $url || '' === $text ) {
		return;
	}
	printf( '<a class="pill pill--%s anim anim--slide" href="%s"><span class="pill__text">%s', esc_attr( $color ), esc_url( frish_url( $url ) ), esc_html( $text ) );
	if ( '' !== $detail ) {
		echo '<span class="screen-reader-text">: ' . esc_html( $detail ) . '</span>';
	}
	echo '</span><span class="pill__arrow">';
	frish_icon( 'next', 24 );
	echo '</span></a>';
}

/**
 * Print an image of a section.
 *
 * @param int    $id         Attachment ID.
 * @param string $class_name CSS class.
 * @param string $sizes      The sizes attribute.
 * @param string $alt        Alternative text. Empty when the text beside it already says it.
 */
function frish_image( int $id, string $class_name, string $sizes, string $alt = '' ): void {
	echo wp_get_attachment_image(
		$id,
		'large',
		false,
		array(
			'class'    => $class_name,
			'alt'      => $alt,
			'sizes'    => $sizes,
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);
}

/**
 * Print a row of dots, which the script fills, for a carousel that moves by itself, and the
 * button that stops it.
 */
function frish_carousel_dots(): void {
	printf( '<div class="dots"><button type="button" class="dots__play" data-play aria-label="%s" hidden>', esc_attr__( 'עצירת ההחלפה', 'frish-theme' ) );
	frish_icon( 'pause', 16 );
	frish_icon( 'play', 16 );
	echo '</button><div class="dots__list" data-dots></div></div>';
}

/**
 * Print the previous and next buttons of a carousel. They stay hidden until the script finds
 * that there is something to scroll.
 */
function frish_carousel_buttons(): void {
	$buttons = array(
		'prev' => array( __( 'הקודם', 'frish-theme' ), 'next' ),
		'next' => array( __( 'הבא', 'frish-theme' ), 'next' ),
	);
	echo '<div class="carousel__buttons">';
	foreach ( $buttons as $name => list( $label, $icon ) ) {
		printf( '<button type="button" class="carousel__button carousel__button--%1$s" data-%1$s aria-label="%2$s" hidden>', esc_attr( $name ), esc_attr( $label ) );
		frish_icon( $icon, 22 );
		echo '</button>';
	}
	echo '</div>';
}
