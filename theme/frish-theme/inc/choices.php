<?php
/**
 * Size and color buttons instead of the variation drop-downs.
 *
 * The drop-down stays in the form and holds the value; the buttons only set it. Without
 * JavaScript the drop-down itself is shown.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * The color a name is known by, or empty. "ורוד עתיק" is shown by its first word.
 *
 * @param string $name Name of an attribute value.
 */
function frish_color( string $name ): string {
	$known = array(
		'שחור'      => '#111',
		'לבן'       => '#fff',
		'שמנת'      => '#f6eedd',
		'קרם'       => '#f5f0e1',
		'בז'        => '#e3d3b5',
		'אפור'      => '#9ca3af',
		'אפור בהיר' => '#d1d5db',
		'אפור כהה'  => '#4b5563',
		'גרפיט'     => '#41424c',
		'חום'       => '#7a4b2a',
		'מוקה'      => '#8b6b55',
		'קמל'       => '#c19a6b',
		'אבן'       => '#cfc6b8',
		'כחול'      => '#2f5fae',
		'כחול כהה'  => '#1e3a6e',
		'תכלת'      => '#a9d3ee',
		'טורקיז'    => '#40c1c1',
		'ירוק'      => '#4f8a5b',
		'ירוק מנטה' => '#b5dfc9',
		'ורוד'      => '#f3b6c4',
		'ורוד עתיק' => '#d4a5a5',
		'ורוד כהה'  => '#d9708f',
		'אדום'      => '#c62828',
		'בורדו'     => '#7b1e3a',
		'סגול'      => '#8e6bb0',
		'צהוב'      => '#f6cf4f',
		'כתום'      => '#ef8a3a',
		'אפרסק'     => '#f8c4a4',
	);
	$name  = trim( str_replace( array( "'", '׳', '’' ), '', html_entity_decode( $name, ENT_QUOTES ) ) );
	return $known[ $name ] ?? $known[ preg_split( '/[\s\-–־+]+/u', $name )[0] ] ?? '';
}

/**
 * Sort ages and sizes by their first number. Newborn sizes come first, and words keep their order.
 *
 * @param array<int, array{0: string, 1: string}> $options Value and label.
 * @return array<int, array{0: string, 1: string}>
 */
function frish_sort_sizes( array $options ): array {
	$rank = static function ( string $label ): float {
		if ( preg_match( '/^(NB|ניו ?בורן)/iu', $label ) ) {
			return -1;
		}
		// 0-1 comes before 0-3, so the second number counts too.
		return preg_match( '/^(\d+)(?:\D+(\d+))?/', $label, $match ) ? (float) $match[1] + (float) ( $match[2] ?? 0 ) / 1000 : PHP_INT_MAX;
	};
	usort( $options, static fn( $a, $b ) => $rank( $a[1] ) <=> $rank( $b[1] ) );
	return $options;
}

/**
 * Add the buttons after a variation drop-down.
 *
 * @param string $html Drop-down markup.
 * @param array  $args Drop-down arguments.
 */
function frish_variation_buttons( $html, $args ) {
	$product   = $args['product'] ?? null;
	$attribute = (string) ( $args['attribute'] ?? '' );
	if ( ! $product || empty( $args['options'] ) ) {
		return $html;
	}
	$options = array();
	if ( taxonomy_exists( $attribute ) ) {
		foreach ( wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) ) as $term ) {
			if ( in_array( $term->slug, $args['options'], true ) ) {
				$options[] = array( $term->slug, $term->name );
			}
		}
	} else {
		$options = array_map( static fn( $option ) => array( $option, $option ), $args['options'] );
	}
	$label    = wc_attribute_label( $attribute, $product );
	$is_color = str_contains( $label, 'צבע' ) || 'color' === strtolower( $label );
	$options  = $is_color ? $options : frish_sort_sizes( $options );
	$name     = 'choice-' . $product->get_id() . '-' . md5( $attribute );
	$buttons  = '';
	foreach ( $options as $index => list( $value, $text ) ) {
		$color    = $is_color ? frish_color( $text ) : '';
		$buttons .= sprintf(
			'<input type="radio" id="%1$s" name="%2$s" value="%3$s" form="no-form"%4$s><label for="%1$s" class="choice">%5$s%6$s</label>',
			esc_attr( $name . '-' . $index ),
			esc_attr( $name ),
			esc_attr( $value ),
			checked( $value, $args['selected'] ?? '', false ),
			'' === $color ? '' : '<i class="choice__color" style="--swatch:' . esc_attr( $color ) . '"></i>',
			esc_html( $text )
		);
	}
	return $html . '<div class="choices" role="radiogroup" aria-label="' . esc_attr( $label ) . '" data-choices>' . $buttons . '</div>';
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'frish_variation_buttons', 50, 2 );
