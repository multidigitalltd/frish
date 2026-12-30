<?php
/**
 * Site setup: tidies the tree of categories and files the products, with a backup.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

const FRISH_CATS_BACKUP = 'frish_categories_backup';
const FRISH_CATS_BATCH  = 250;

/**
 * The target tree, the merges and the categories of every product.
 *
 * @return array{tree: array<int, array{slug: string, name: string, parent: string}>, merge: array<string, string>, products: array<int, array{0: string, 1: string[]}>}
 */
function frish_cats_plan(): array {
	static $plan = null;
	$plan      ??= (array) wp_json_file_decode( __DIR__ . '/categories.json', array( 'associative' => true ) );
	return $plan;
}

/**
 * Every product category of the site, by slug as people read it.
 *
 * @return array<string, WP_Term>
 */
function frish_cats_terms(): array {
	$terms = array();
	foreach ( get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	) as $term ) {
		$terms[ urldecode( $term->slug ) ] = $term;
	}
	return $terms;
}

/**
 * Category slugs of every product, those without a category included.
 *
 * @return array<int, array{key: string, name: string, cats: string[]}>
 */
function frish_cats_products(): array {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- One read of all the products, by an admin tool.
	$rows = $wpdb->get_results(
		"SELECT p.ID, p.post_name, p.post_title, t.slug FROM {$wpdb->posts} p
		LEFT JOIN ( SELECT r.object_id, s.slug FROM {$wpdb->term_relationships} r
			INNER JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy = 'product_cat'
			INNER JOIN {$wpdb->terms} s ON s.term_id = x.term_id ) t ON t.object_id = p.ID
		WHERE p.post_type = 'product' AND p.post_status NOT IN ( 'trash', 'auto-draft' ) ORDER BY p.ID"
	);
	// phpcs:enable
	$products = array();
	foreach ( $rows as $row ) {
		$products[ (int) $row->ID ] ??= array(
			'key'  => urldecode( $row->post_name ),
			'name' => $row->post_title,
			'cats' => array(),
		);
		if ( null !== $row->slug ) {
			$products[ (int) $row->ID ]['cats'][] = urldecode( $row->slug );
		}
	}
	return $products;
}

/**
 * What changes for each product. A product that is not in the plan, because it was added later,
 * keeps its categories, and those that are merged are replaced by the one that takes their place.
 *
 * @return array{change: array<int, array{name: string, from: string[], to: string[]}>, unknown: array<int, string>, none: array<int, string>}
 */
function frish_cats_changes(): array {
	$plan   = frish_cats_plan();
	$result = array(
		'change'  => array(),
		'unknown' => array(),
		'none'    => array(),
	);
	foreach ( frish_cats_products() as $id => $product ) {
		$from  = $product['cats'];
		$entry = $plan['products'][ $id ] ?? null;
		if ( $entry && $entry[0] === $product['key'] ) {
			$to = $entry[1];
		} else {
			$to = array_values( array_unique( array_filter( array_map( static fn( $slug ) => $plan['merge'][ $slug ] ?? $slug, $from ) ) ) );
			if ( $to ) {
				$result['unknown'][ $id ] = $product['name'];
			} else {
				$result['none'][ $id ] = $product['name'];
				continue;
			}
		}
		sort( $from );
		$sorted = $to;
		sort( $sorted );
		if ( $from !== $sorted ) {
			$result['change'][ $id ] = array(
				'name' => $product['name'],
				'from' => $from,
				'to'   => $to,
			);
		}
	}
	return $result;
}

/**
 * Keep the present state, once. A second run does not replace it.
 */
function frish_cats_backup(): void {
	if ( get_option( FRISH_CATS_BACKUP ) ) {
		return;
	}
	$terms = array();
	foreach ( frish_cats_terms() as $slug => $term ) {
		$terms[ $slug ] = array( $term->term_id, $term->name, $term->parent );
	}
	add_option(
		FRISH_CATS_BACKUP,
		array(
			'terms'    => $terms,
			'products' => array_map( static fn( $product ) => $product['cats'], frish_cats_products() ),
		),
		'',
		false
	);
}

/**
 * Create, rename and move categories to match the target tree. Nothing is deleted.
 */
function frish_cats_build_tree(): void {
	$terms = frish_cats_terms();
	foreach ( frish_cats_plan()['tree'] as $node ) {
		$parent = '' === $node['parent'] ? 0 : $terms[ $node['parent'] ]->term_id;
		$term   = $terms[ $node['slug'] ] ?? null;
		$args   = array(
			'name'   => wp_slash( $node['name'] ),
			'slug'   => $node['slug'],
			'parent' => $parent,
		);
		if ( ! $term ) {
			$done = wp_insert_term( $args['name'], 'product_cat', $args );
		} elseif ( $parent !== $term->parent || html_entity_decode( $term->name ) !== $node['name'] ) {
			$done = wp_update_term( $term->term_id, 'product_cat', $args );
		} else {
			continue;
		}
		if ( is_wp_error( $done ) ) {
			wp_die( esc_html( $node['name'] . ': ' . $done->get_error_message() ) );
		}
		$terms[ $node['slug'] ] = get_term( $done['term_id'], 'product_cat' );
	}
}

/**
 * Set the categories of products, by slug.
 *
 * @param array<int, string[]> $products Slugs by product ID.
 */
function frish_cats_assign( array $products ): void {
	$terms = frish_cats_terms();
	wp_defer_term_counting( true );
	foreach ( $products as $id => $slugs ) {
		$ids = array();
		foreach ( $slugs as $slug ) {
			if ( isset( $terms[ $slug ] ) ) {
				$ids[] = $terms[ $slug ]->term_id;
			}
		}
		wp_set_object_terms( $id, $ids, 'product_cat' );
	}
	wp_defer_term_counting( false );
}

/**
 * Count the products of every category again, and clear what was cached.
 */
function frish_cats_finish(): void {
	$parents = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'fields'     => 'id=>parent',
		)
	);
	wp_update_term_count_now( array_map( static fn( $term ) => $term->term_taxonomy_id, frish_cats_terms() ), 'product_cat' );
	_wc_term_recount( $parents, get_taxonomy( 'product_cat' ), true, false );
	delete_option( 'product_cat_children' );
	wc_delete_product_transients();
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own action.
}

/**
 * Old categories that are merged and still exist.
 *
 * @return array<string, WP_Term>
 */
function frish_cats_leftovers(): array {
	return array_intersect_key( frish_cats_terms(), frish_cats_plan()['merge'] );
}

/**
 * Put everything back as it was before the first run.
 */
function frish_cats_undo(): void {
	$backup = get_option( FRISH_CATS_BACKUP );
	if ( ! $backup ) {
		return;
	}
	foreach ( $backup['terms'] as $slug => list( $id, $name, $parent ) ) {
		$term = get_term( $id, 'product_cat' );
		if ( $term instanceof WP_Term && ( $term->name !== $name || $term->parent !== $parent ) ) {
			wp_update_term(
				$id,
				'product_cat',
				array(
					'name'   => wp_slash( $name ),
					'slug'   => $slug,
					'parent' => $parent,
				)
			);
		}
	}
	frish_cats_assign( $backup['products'] );
	foreach ( frish_cats_plan()['tree'] as $node ) {
		$term = isset( $backup['terms'][ $node['slug'] ] ) ? false : get_term_by( 'slug', $node['slug'], 'product_cat' );
		if ( $term ) {
			wp_delete_term( $term->term_id, 'product_cat' );
		}
	}
	delete_option( FRISH_CATEGORY_REDIRECTS );
	delete_option( FRISH_CATS_BACKUP );
	frish_cats_finish();
}
