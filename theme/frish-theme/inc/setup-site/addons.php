<?php
/**
 * Bring in what the old site kept inside a script: the extras of the products, and the logos of two
 * brands. Runs once, by itself.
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

/**
 * Give two brands the logos that only the script knew. A copy of the site that lacks the files
 * takes them from the site itself.
 */
function frish_import_logos(): void {
	if ( get_option( 'frish_logos_imported' ) || ! taxonomy_exists( 'product_brand' ) || ! current_user_can( 'upload_files' ) ) {
		return;
	}
	update_option( 'frish_logos_imported', 1 );
	foreach ( array(
		'יוקידו' => 307,
		'פלפוט'  => 308,
	) as $name => $number ) {
		$brand = get_term_by( 'name', $name, 'product_brand' );
		if ( ! $brand instanceof WP_Term || get_term_meta( $brand->term_id, 'thumbnail_id', true ) ) {
			continue;
		}
		$file  = 'uploads/2026/12/brand-logo-' . $number . '.png';
		$image = attachment_url_to_postid( content_url( $file ) );
		if ( ! $image ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$image = media_sideload_image( 'https://frish-baby.co.il/wp-content/' . $file, 0, $name, 'id' );
		}
		if ( $image && ! is_wp_error( $image ) ) {
			update_term_meta( $brand->term_id, 'thumbnail_id', $image );
		}
	}
	frish_clear_cached();
}
add_action( 'admin_init', 'frish_import_logos' );
