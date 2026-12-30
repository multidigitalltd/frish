<?php
/**
 * Bring in the extras that the old site kept inside a script. Runs once, by itself.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Write the extras of each product. Products that already have some are left as they are.
 */
function frish_import_addons(): void {
	if ( get_option( 'frish_addons_imported' ) ) {
		return;
	}
	update_option( 'frish_addons_imported', 1 );
	foreach ( (array) wp_json_file_decode( __DIR__ . '/addons.json', array( 'associative' => true ) ) as $id => $row ) {
		// The names are checked too, in case the numbers mean something else on another site.
		$extras = array_values( array_filter( $row['extras'], static fn( $extra ) => str_starts_with( get_the_title( $extra ), 'תוספת' ) ) );
		if ( ! $extras || 'product' !== get_post_type( $id ) || metadata_exists( 'post', $id, FRISH_ADDONS ) ) {
			continue;
		}
		update_post_meta( $id, FRISH_ADDONS, $extras );
		update_post_meta( $id, FRISH_ADDONS_ONE, $row['one'] ? 'yes' : 'no' );
	}
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own action.
}
add_action( 'admin_init', 'frish_import_addons' );
