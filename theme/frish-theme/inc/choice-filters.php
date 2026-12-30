<?php
/**
 * Color and size filters.
 *
 * Products keep the colors and sizes as they were typed: "0/3", "0-3" and "0–3 חודשים", or more
 * than 350 names of colors. The filters need a few clear groups, so each product is also filed
 * under them in two hidden taxonomies. That happens by itself whenever a product or its stock
 * changes, and nothing in the product itself is touched.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

const FRISH_COLOR = 'frish_color';
const FRISH_SIZE  = 'frish_size';
// Raise when the groups below change, so all the products are filed again.
const FRISH_CHOICES_VERSION = '1';

/**
 * Register the hidden taxonomies.
 */
function frish_choice_taxonomies(): void {
	foreach ( array( FRISH_COLOR, FRISH_SIZE ) as $taxonomy ) {
		register_taxonomy(
			$taxonomy,
			'product',
			array(
				'public'       => false,
				'rewrite'      => false,
				'query_var'    => false,
				'hierarchical' => false,
			)
		);
	}
}
add_action( 'init', 'frish_choice_taxonomies' );

/**
 * Color groups: the color shown beside the name, and the words that belong to it.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function frish_color_groups(): array {
	return array(
		'שחור'   => array( '#111', 'שחור|שחורה|black' ),
		'לבן'    => array( '#fff', 'לבן|לבנה|אופוויט|white' ),
		'שמנת'   => array( '#f6eedd', 'שמנת|קרם(?!\s+גוף)|חלב שקדים' ),
		'בז\''   => array( '#e3d3b5', 'בז|ב\'ז|חול|טופי|אבן|beige' ),
		'חום'    => array( '#7a4b2a', 'חום|חומה|שוקולד|מוקה|קמל|קאמל|אגוז|חמרה|brown' ),
		'אפור'   => array( '#9ca3af', 'אפור|אפורה|גרפיט|grey|gray' ),
		'תכלת'   => array( '#a9d3ee', 'תכלת' ),
		'כחול'   => array( '#2f5fae', 'כחול|כחולה|כחולים|blue' ),
		'טורקיז' => array( '#40c1c1', 'טורקיז' ),
		'ירוק'   => array( '#4f8a5b', 'ירוק|ירוקה|ירקרק|מנטה|חקי|green' ),
		'ורוד'   => array( '#f3b6c4', 'ורוד|ורודה|עתיק|פוקסיה|קורל|pink' ),
		'אדום'   => array( '#c62828', 'אדום|אדומה|דובדבן|red' ),
		'בורדו'  => array( '#7b1e3a', 'בורדו' ),
		'סגול'   => array( '#8e6bb0', 'סגול|סגלגל' ),
		'צהוב'   => array( '#f6cf4f', 'צהוב|חרדל' ),
		'כתום'   => array( '#ef8a3a', 'כתום|אפרסק' ),
		'זהב'    => array( '#c9a227', 'זהב|ברונזה' ),
		'כסף'    => array( '#c0c0c0', 'כסף' ),
		'טבעי'   => array( '#d9b98c', 'טבעי|ווש|אלון|עץ בהיר' ),
	);
}

/**
 * Groups of a color as it was typed. The color of a frame, a handle, a trim or a logo counts only
 * when no other is named.
 *
 * @param string $text Color name.
 * @return string[]
 */
function frish_color_groups_of( string $text ): array {
	$text  = str_replace( array( '׳', '’', '‘', '`' ), "'", html_entity_decode( $text, ENT_QUOTES ) );
	$main  = preg_replace( '/(?<!\p{L})(לוגו|רקמה|סיומת|ידית|שלד|כרום|עם כתרים)\s+\p{L}+(\s+(כהה|בהיר))?|רוזגולד/u', ' ', $text );
	$found = array();
	foreach ( array( $main, $text ) as $source ) {
		foreach ( frish_color_groups() as $name => $group ) {
			if ( preg_match( '/(?<!\p{L})ו?(' . $group[1] . ')(?!\p{L})/iu', $source ) ) {
				$found[] = $name;
			}
		}
		if ( $found ) {
			break;
		}
	}
	return $found;
}

/**
 * Group of a size as it was typed, or empty when it is not a size of clothing.
 *
 * @param string $text Size name.
 */
function frish_size_group( string $text ): string {
	$text = trim( str_replace( array( '–', '—', '־', '/' ), '-', html_entity_decode( $text, ENT_QUOTES ) ) );
	if ( preg_match( '/^(NB|ניו ?בורן)/iu', $text ) ) {
		return __( 'ניובורן (NB)', 'frish-theme' );
	}
	if ( preg_match( '/^(S|M|L|XL|XXL)$/i', $text ) ) {
		return strtoupper( $text );
	}
	if ( ! preg_match( '/^(\d+)\s*-\s*(\d+)\s*(\D*)$/u', $text, $match ) ) {
		return '';
	}
	list( , $from, $to, $unit ) = $match;
	// Clothes come in 0-3, 6-12 or 18-24 months. "2-3" and "3-4" alone are years.
	$years = preg_match( '/^(Y|שנ)/iu', $unit ) || ( (int) $from >= 2 && 1 === (int) $to - (int) $from );
	/* translators: %s: range of ages, such as 0-3. */
	return sprintf( $years ? __( '%s שנים', 'frish-theme' ) : __( '%s חודשים', 'frish-theme' ), (int) $from . '-' . (int) $to );
}

/**
 * Place of a size group: newborn, months, years, and then letters.
 *
 * @param string $name Name of the group.
 */
function frish_size_order( string $name ): float {
	if ( preg_match( '/^(\d+)-(\d+)/', $name, $match ) ) {
		$unit = str_contains( $name, __( 'שנים', 'frish-theme' ) ) ? 12 : 1;
		return $unit * ( (int) $match[1] + (int) $match[2] / 100 );
	}
	$letter = array_search( $name, array( 'S', 'M', 'L', 'XL', 'XXL' ), true );
	return false === $letter ? -1 : 1000 + $letter;
}

/**
 * Whether an attribute holds a color, a size, or neither.
 *
 * @param string $label Attribute label.
 * @return string Taxonomy, or empty.
 */
function frish_choice_kind( string $label ): string {
	if ( str_contains( $label, 'צבע' ) || 'color' === strtolower( $label ) ) {
		return FRISH_COLOR;
	}
	return preg_match( '/^(מידה|מידות|size)$/iu', trim( $label ) ) ? FRISH_SIZE : '';
}

/**
 * Colors and sizes that can be bought now, as they were typed.
 *
 * @param WC_Product $product Product.
 * @return array<string, string[]> Names by taxonomy.
 */
function frish_choices_in_stock( WC_Product $product ): array {
	$found = array(
		FRISH_COLOR => array(),
		FRISH_SIZE  => array(),
	);
	$ways  = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ), static fn( $way ) => $way && $way->is_in_stock() && 'publish' === $way->get_status() ) : array();
	foreach ( $product->get_attributes() as $key => $attribute ) {
		$kind = $attribute instanceof WC_Product_Attribute ? frish_choice_kind( wc_attribute_label( $attribute->get_name(), $product ) ) : '';
		if ( '' === $kind ) {
			continue;
		}
		$all = array();
		foreach ( $attribute->is_taxonomy() ? (array) $attribute->get_terms() : $attribute->get_options() as $option ) {
			$all[ $option instanceof WP_Term ? $option->slug : $option ] = $option instanceof WP_Term ? $option->name : $option;
		}
		if ( ! $product->is_type( 'variable' ) || ! $attribute->get_variation() ) {
			$found[ $kind ] = array_merge( $found[ $kind ], $product->is_in_stock() ? array_values( $all ) : array() );
			continue;
		}
		foreach ( $ways as $way ) {
			$value = $way->get_attributes()[ $key ] ?? '';
			// An empty value means that the variation fits every option.
			$found[ $kind ] = array_merge( $found[ $kind ], '' === $value ? array_values( $all ) : array( $all[ $value ] ?? $value ) );
		}
	}
	return $found;
}

/**
 * File one product under its color and size groups.
 *
 * @param int $product_id Product ID.
 * @return bool Whether something changed.
 */
function frish_file_choices( int $product_id ): bool {
	$product = wc_get_product( $product_id );
	if ( ! $product || $product->is_type( 'variation' ) ) {
		return false;
	}
	$typed   = frish_choices_in_stock( $product );
	$groups  = array(
		FRISH_COLOR => array_merge( array(), ...array_map( 'frish_color_groups_of', array_map( 'strval', $typed[ FRISH_COLOR ] ) ) ),
		FRISH_SIZE  => array_filter( array_map( 'frish_size_group', array_map( 'strval', $typed[ FRISH_SIZE ] ) ) ),
	);
	$changed = false;
	foreach ( $groups as $taxonomy => $names ) {
		$names = array_values( array_unique( $names ) );
		$now   = wp_get_object_terms( $product_id, $taxonomy, array( 'fields' => 'names' ) );
		if ( is_wp_error( $now ) || ( ! array_diff( $names, $now ) && ! array_diff( $now, $names ) ) ) {
			continue;
		}
		wp_set_object_terms( $product_id, $names, $taxonomy );
		$changed = true;
	}
	return $changed;
}

/**
 * Remember a product that changed. All of them are filed once, after the page was sent.
 *
 * @param int $product_id Product or variation ID.
 */
function frish_choices_changed( $product_id ): void {
	static $waiting = array();
	if ( ! $waiting ) {
		add_action(
			'shutdown',
			static function () use ( &$waiting ): void {
				if ( array_filter( array_map( 'frish_file_choices', array_keys( $waiting ) ) ) ) {
					WC_Cache_Helper::get_transient_version( 'product_query', true );
				}
				$waiting = array();
			}
		);
	}
	$parent = 'product_variation' === get_post_type( $product_id ) ? wp_get_post_parent_id( $product_id ) : $product_id;

	$waiting[ (int) $parent ] = true;
}
add_action( 'woocommerce_new_product', 'frish_choices_changed' );
add_action( 'woocommerce_update_product', 'frish_choices_changed' );
add_action( 'woocommerce_new_product_variation', 'frish_choices_changed' );
add_action( 'woocommerce_update_product_variation', 'frish_choices_changed' );
add_action( 'woocommerce_product_set_stock_status', 'frish_choices_changed' );
add_action( 'woocommerce_variation_set_stock_status', 'frish_choices_changed' );
add_action( 'woocommerce_before_delete_product_variation', 'frish_choices_changed' );

/**
 * File all the products once, in the background, when the theme is installed or the groups change.
 */
function frish_choices_start(): void {
	if ( FRISH_CHOICES_VERSION === get_option( 'frish_choices_version' ) || ! function_exists( 'as_enqueue_async_action' ) ) {
		return;
	}
	update_option( 'frish_choices_version', FRISH_CHOICES_VERSION );
	as_enqueue_async_action( 'frish_file_choices_batch', array( 0 ), 'frish', true );
}
add_action( 'admin_init', 'frish_choices_start' );

/**
 * File a batch of products and ask for the next one.
 *
 * @param int $after Last product ID that was filed.
 */
function frish_file_choices_batch( $after ): void {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A background job that walks over the products once.
	$ids = array_map( 'absint', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status NOT IN ( 'trash', 'auto-draft' ) AND ID > %d ORDER BY ID LIMIT 100", $after ) ) );
	array_map( 'frish_file_choices', $ids );
	if ( 100 === count( $ids ) ) {
		as_enqueue_async_action( 'frish_file_choices_batch', array( end( $ids ) ), 'frish' );
		return;
	}
	WC_Cache_Helper::get_transient_version( 'product_query', true );
}
add_action( 'frish_file_choices_batch', 'frish_file_choices_batch' );

/**
 * Choices of the color or the size filter: colors in the order above, sizes from the smallest.
 *
 * @param string          $name     Filter name in the address.
 * @param string          $taxonomy Taxonomy.
 * @param array<int, int> $counts   Products by term in this listing.
 * @return array<int, array{value: int, label: string, depth: int, checked: bool, color: string}>
 */
function frish_choice_filter( string $name, string $taxonomy, array $counts ): array {
	$chosen = frish_chosen_terms( $name );
	$ids    = array_unique( array_merge( array_keys( $counts ), $chosen ) );
	$terms  = $ids ? get_terms(
		array(
			'taxonomy' => $taxonomy,
			'include'  => $ids,
		)
	) : array();
	$terms  = is_array( $terms ) ? $terms : array();
	$groups = FRISH_COLOR === $taxonomy ? frish_color_groups() : array();
	$order  = $groups ? array_flip( array_keys( $groups ) ) : array();
	if ( ! $groups ) {
		foreach ( $terms as $term ) {
			$order[ $term->name ] = frish_size_order( $term->name );
		}
	}
	usort( $terms, static fn( $a, $b ) => ( $order[ $a->name ] ?? 99 ) <=> ( $order[ $b->name ] ?? 99 ) );
	return array_map(
		static fn( $term ) => array(
			'value'   => $term->term_id,
			'label'   => $term->name,
			'depth'   => 0,
			'checked' => in_array( $term->term_id, $chosen, true ),
			'color'   => $groups[ $term->name ][0] ?? '',
		),
		$terms
	);
}
