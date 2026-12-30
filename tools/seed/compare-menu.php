<?php
/**
 * Compare the new main menu with the links of the old Elementor header.
 *
 * Usage: wp eval-file tools/seed/compare-menu.php OLD_HEADER.html
 * Fails when a working category link of the old menu is not in the new one, or when the new menu
 * shows a category without products.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_html = (string) file_get_contents( $args[0] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
// Only the menu itself: the search box in the same header lists every category of the shop.
$frish_html = preg_replace( '~<li class="cat-item.*?</li>~s', '', substr( $frish_html, (int) strpos( $frish_html, 'e-n-menu-item' ) ) );
preg_match_all( '~href=["\'][^"\']*/product-category/([^"\'?#]+)~', $frish_html, $frish_found );
$frish_new  = array();
$frish_all  = array();
$frish_map  = (array) get_option( FRISH_CATEGORY_REDIRECTS, array() ); // Categories that were merged.
$frish_walk = static function ( array $items ) use ( &$frish_walk, &$frish_new ): void {
	foreach ( $items as $item ) {
		if ( 'product_cat' === $item->object ) {
			$frish_new[] = (int) $item->object_id;
		}
		$frish_walk( $item->children );
	}
};
$frish_walk( frish_menu_tree( 'primary' ) );
foreach ( wp_get_nav_menu_items( get_nav_menu_locations()['primary'] ) as $frish_item ) {
	$frish_all[] = (int) $frish_item->object_id;
}
$frish_bad = 0;
foreach ( array_unique( $frish_found[1] ) as $frish_path ) {
	$frish_slug = sanitize_title( basename( urldecode( $frish_path ) ) );
	$frish_term = get_term_by( 'slug', $frish_map[ urldecode( $frish_slug ) ] ?? $frish_slug, 'product_cat' );
	$frish_say  = 'in the menu';
	if ( ! $frish_term ) {
		$frish_say = 'dead link in the old menu';
	} elseif ( ! in_array( $frish_term->term_id, $frish_new, true ) ) {
		$frish_say = in_array( $frish_term->term_id, $frish_all, true ) ? 'in the menu, hidden while empty' : 'MISSING';
	}
	$frish_bad += 'MISSING' === $frish_say ? 1 : 0;
	WP_CLI::log( $frish_say . ': ' . urldecode( $frish_path ) );
}
foreach ( array_unique( $frish_new ) as $frish_id ) {
	if ( ! (int) get_term_meta( $frish_id, 'product_count_product_cat', true ) ) {
		++$frish_bad;
		WP_CLI::log( 'EMPTY: ' . get_term( $frish_id )->name );
	}
}
if ( $frish_bad ) {
	WP_CLI::error( "{$frish_bad} problems." );
}
WP_CLI::success( count( array_unique( $frish_new ) ) . ' categories in the new menu, no problems.' );
