<?php
/**
 * Fill a local site from the live site's public data: categories, brands, pages and a sample of
 * products (at least two in every category that has products).
 *
 * Usage: wp eval-file tools/seed/seed.php DATA_DIR
 * DATA_DIR holds product_cat*.json (wp/v2/product_cat), brands.json and products*.json (wc/store/v1),
 * pages.json (wp/v2/pages) and uploads/, the menu images and fonts by their path in uploads.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Local sites only.' );
}
$frish_dir  = rtrim( $args[0], '/' );
$frish_load = static function ( string $pattern ) use ( $frish_dir ): array {
	return array_merge( array(), ...array_map( static fn( $file ) => (array) wp_json_file_decode( $file, array( 'associative' => true ) ), glob( "{$frish_dir}/{$pattern}" ) ) );
};
$frish_ids  = array();

$frish_cats = $frish_load( 'product_cat*.json' );
while ( $frish_cats ) {
	$frish_before = count( $frish_cats );
	foreach ( $frish_cats as $frish_key => $frish_cat ) {
		if ( $frish_cat['parent'] && ! isset( $frish_ids['product_cat'][ $frish_cat['parent'] ] ) ) {
			continue;
		}
		$frish_term = get_term_by( 'slug', $frish_cat['slug'], 'product_cat', ARRAY_A );
		$frish_term = $frish_term ? $frish_term : wp_insert_term(
			html_entity_decode( $frish_cat['name'] ),
			'product_cat',
			array(
				'slug'   => $frish_cat['slug'],
				'parent' => $frish_ids['product_cat'][ $frish_cat['parent'] ] ?? 0,
			)
		);
		if ( is_wp_error( $frish_term ) ) {
			WP_CLI::error( $frish_cat['name'] . ': ' . $frish_term->get_error_message() );
		}
		$frish_ids['product_cat'][ $frish_cat['id'] ] = (int) $frish_term['term_id'];
		unset( $frish_cats[ $frish_key ] );
	}
	if ( count( $frish_cats ) === $frish_before ) {
		WP_CLI::error( 'Categories without a parent.' );
	}
}
foreach ( $frish_load( 'brands.json' ) as $frish_brand ) {
	$frish_term = get_term_by( 'slug', $frish_brand['slug'], 'product_brand', ARRAY_A );
	$frish_term = $frish_term ? $frish_term : wp_insert_term( $frish_brand['name'], 'product_brand', array( 'slug' => $frish_brand['slug'] ) );

	$frish_ids['product_brand'][ $frish_brand['id'] ] = (int) $frish_term['term_id'];
}

$frish_seen = array();
$frish_made = 0;
wp_defer_term_counting( true );
foreach ( $frish_load( 'products*.json' ) as $frish_item ) {
	$frish_groups = array_merge(
		array_map( static fn( $term ) => 'c' . $term['id'], $frish_item['categories'] ),
		array_map( static fn( $term ) => 'b' . $term['id'], $frish_item['brands'] )
	);
	if ( ! array_filter( $frish_groups, static fn( $group ) => ( $frish_seen[ $group ] ?? 0 ) < 2 ) || get_page_by_path( $frish_item['slug'], OBJECT, 'product' ) ) {
		continue;
	}
	foreach ( $frish_groups as $frish_group ) {
		$frish_seen[ $frish_group ] = ( $frish_seen[ $frish_group ] ?? 0 ) + 1;
	}
	$frish_product = new WC_Product_Simple();
	$frish_product->set_name( html_entity_decode( $frish_item['name'] ) );
	$frish_product->set_slug( $frish_item['slug'] );
	$frish_product->set_regular_price( '' === $frish_item['prices']['regular_price'] ? '' : (string) ( $frish_item['prices']['regular_price'] / 100 ) );
	$frish_product->set_description( $frish_item['description'] );
	$frish_product->set_category_ids( array_map( static fn( $term ) => $frish_ids['product_cat'][ $term['id'] ], $frish_item['categories'] ) );
	if ( $frish_item['sku'] && ! wc_get_product_id_by_sku( $frish_item['sku'] ) ) {
		$frish_product->set_sku( $frish_item['sku'] );
	}
	wp_set_object_terms( $frish_product->save(), array_map( static fn( $term ) => $frish_ids['product_brand'][ $term['id'] ], $frish_item['brands'] ), 'product_brand' );
	++$frish_made;
}
wp_defer_term_counting( false );
foreach ( array( 'product_cat', 'product_brand' ) as $frish_taxonomy ) {
	_wc_term_recount( get_terms( array( 'taxonomy' => $frish_taxonomy, 'hide_empty' => false, 'fields' => 'id=>parent' ) ), get_taxonomy( $frish_taxonomy ), true, false ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
}

foreach ( $frish_load( 'pages.json' ) as $frish_page ) {
	if ( ! get_page_by_path( $frish_page['slug'] ) ) {
		wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => $frish_page['title']['rendered'],
				'post_name'   => $frish_page['slug'],
			)
		);
	}
}

require_once ABSPATH . 'wp-admin/includes/image.php';
$frish_uploads = wp_get_upload_dir();
foreach ( glob( "{$frish_dir}/uploads/2025/11/*" ) as $frish_file ) {
	$frish_path = '2025/11/' . basename( $frish_file );
	$frish_to   = $frish_uploads['basedir'] . '/' . $frish_path;
	wp_mkdir_p( dirname( $frish_to ) );
	copy( $frish_file, $frish_to );
	if ( str_ends_with( $frish_file, '.png' ) && ! attachment_url_to_postid( $frish_uploads['baseurl'] . '/' . $frish_path ) ) {
		$frish_id = wp_insert_attachment( array( 'post_title' => basename( $frish_file, '.png' ), 'post_mime_type' => 'image/png' ), $frish_to ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		wp_update_attachment_metadata( $frish_id, wp_generate_attachment_metadata( $frish_id, $frish_to ) );
	}
}
WP_CLI::success( count( $frish_ids['product_cat'] ) . ' categories, ' . count( $frish_ids['product_brand'] ) . " brands, {$frish_made} products." );
