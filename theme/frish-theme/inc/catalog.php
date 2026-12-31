<?php
/**
 * Product listings: filters, order and titles.
 *
 * Filters are plain form fields handled by WooCommerce's own product query, so every filtered
 * page has an address that can be shared and works without JavaScript.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// Numbers of products on a page that the visitor may choose from. The first is the default.
const FRISH_PER_PAGE = array( 12, 9, 18, 24 );

/**
 * Products on a page: the number in the address, when it is one of those offered.
 */
function frish_per_page(): int {
	$chosen = absint( frish_query_value( 'per_page' ) );
	return in_array( $chosen, FRISH_PER_PAGE, true ) ? $chosen : FRISH_PER_PAGE[0];
}
add_filter( 'loop_shop_per_page', 'frish_per_page', 20 );

/**
 * Join the checkboxes of a form that was sent without JavaScript into the short address the
 * queries read: cats[]=5&cats[]=7 becomes cats=5,7.
 */
function frish_join_filters(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public listing.
	if ( is_admin() || ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$joined = array();
	foreach ( array( 'cats', 'filter_product_brand', 'colors', 'sizes' ) as $key ) {
		if ( isset( $_GET[ $key ] ) && is_array( $_GET[ $key ] ) ) {
			$joined[ $key ] = implode( ',', array_filter( array_map( 'absint', $_GET[ $key ] ) ) );
		}
	}
	if ( ! $joined ) {
		return;
	}
	$keep = array_filter( array_merge( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ), $joined ), static fn( $value ) => is_string( $value ) && '' !== $value );
	$path = strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' );
	wp_safe_redirect( home_url( $path ) . '?' . http_build_query( $keep ) );
	exit;
	// phpcs:enable
}
add_action( 'wp_loaded', 'frish_join_filters' );

/**
 * A text value from the address, or empty.
 *
 * @param string $key Parameter name.
 */
function frish_query_value( string $key ): string {
	return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing.
}

/**
 * Term IDs chosen in a filter.
 *
 * @param string $key Name of the filter in the address.
 * @return int[]
 */
function frish_chosen_terms( string $key ): array {
	return array_values( array_unique( array_filter( array_map( 'absint', explode( ',', frish_query_value( $key ) ) ) ) ) );
}

/**
 * Apply the category, color, size and stock filters. WooCommerce itself applies brand and price.
 *
 * @param array $tax_query Taxonomy conditions of the product query.
 * @return array
 */
function frish_term_filters( $tax_query ) {
	$filters = array(
		'cats'   => 'product_cat',
		'colors' => FRISH_COLOR,
		'sizes'  => FRISH_SIZE,
	);
	foreach ( is_admin() ? array() : $filters as $key => $taxonomy ) {
		$chosen = frish_chosen_terms( $key );
		if ( $chosen ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'term_id',
				'terms'    => $chosen,
			);
		}
	}
	if ( ! is_admin() && '1' === frish_query_value( 'stock' ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => 'outofstock',
			'operator' => 'NOT IN',
		);
	}
	return $tax_query;
}
add_filter( 'woocommerce_product_query_tax_query', 'frish_term_filters' );

/**
 * Apply the sale filter. After the search, which also sets the list of products.
 *
 * @param WP_Query $query Main query.
 */
function frish_sale_filter( $query ): void {
	if ( is_admin() || ! $query->is_main_query() || '1' !== frish_query_value( 'sale' ) || ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
		return;
	}
	$ids   = wc_get_product_ids_on_sale();
	$found = array_filter( (array) $query->get( 'post__in' ) );
	$ids   = $found ? array_values( array_intersect( $found, $ids ) ) : $ids;
	$query->set( 'post__in', $ids ? $ids : array( 0 ) );
}
add_action( 'pre_get_posts', 'frish_sale_filter', 30 );

/**
 * Whether the visitor has filtered this page.
 */
function frish_is_filtered(): bool {
	foreach ( array( 'cats', 'filter_product_brand', 'colors', 'sizes', 'min_price', 'max_price', 'sale', 'stock' ) as $key ) {
		if ( '' !== frish_query_value( $key ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Keep out of search engines the endless combinations of filters and orders, and products that
 * have no price.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function frish_filtered_robots( $robots ) {
	$product  = is_singular( 'product' ) ? wc_get_product( get_queried_object_id() ) : null;
	$filtered = ( is_shop() || is_product_taxonomy() ) && ( frish_is_filtered() || '' !== frish_query_value( 'orderby' ) . frish_query_value( 'per_page' ) );
	if ( $filtered || ( $product && ! frish_has_price( $product ) ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'frish_filtered_robots' );

/**
 * IDs of every product in this listing, before the visitor's filters.
 *
 * @return int[]
 */
function frish_listing_ids(): array {
	if ( is_search() ) {
		return frish_search_ids( get_search_query( false ), 500, (string) get_query_var( 'product_cat' ) );
	}
	$hide   = 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ? array( 'exclude-from-catalog', 'outofstock' ) : array( 'exclude-from-catalog' );
	$hidden = array_values( array_filter( array_intersect_key( wc_get_product_visibility_term_ids(), array_flip( $hide ) ) ) );
	$tax    = array();
	if ( $hidden ) {
		$tax[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => $hidden,
			'operator' => 'NOT IN',
		);
	}
	if ( is_product_taxonomy() ) {
		$tax[] = array(
			'taxonomy' => get_queried_object()->taxonomy,
			'field'    => 'term_id',
			'terms'    => get_queried_object_id(),
		);
	}
	return array_map(
		'absint',
		get_posts(
			array(
				'post_type'        => 'product',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'frish_priced'     => true,
				'suppress_filters' => false,
				'tax_query'        => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Cached by frish_facets().
			)
		)
	);
}

/**
 * What can be filtered on this page: the products of every category, brand, color and size, how
 * many are on sale, and the price range.
 *
 * @return array{terms: array<string, array<int, int>>, sale: int, min: int, max: int}
 */
function frish_facets(): array {
	global $wpdb;
	static $facets = null;
	if ( null !== $facets ) {
		return $facets;
	}
	$key = 'frish_facets_' . md5( FRISH_VERSION . ( is_product_taxonomy() ? get_queried_object_id() : '' ) . '|' . WC_Cache_Helper::get_transient_version( 'product' ) . WC_Cache_Helper::get_transient_version( 'product_query' ) );
	// Searches are endless, so only shop, category and brand pages are kept.
	$facets = is_search() ? false : get_transient( $key );
	if ( is_array( $facets ) ) {
		return $facets;
	}

	$ids    = frish_listing_ids();
	$facets = array(
		'terms' => array(),
		'sale'  => count( array_intersect( $ids, wc_get_product_ids_on_sale() ) ),
		'min'   => 0,
		'max'   => 0,
	);
	if ( $ids ) {
		$id_list = implode( ',', $ids );
		// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery -- IDs are integers; cached below.
		$rows  = $wpdb->get_results(
			"SELECT tt.taxonomy, tt.term_id, COUNT( DISTINCT r.object_id ) AS products
			FROM {$wpdb->term_relationships} r
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id
			WHERE r.object_id IN ({$id_list}) AND tt.taxonomy IN ('product_cat', 'product_brand', 'frish_color', 'frish_size')
			GROUP BY tt.taxonomy, tt.term_id"
		);
		$price = $wpdb->get_row( "SELECT MIN( min_price ) AS low, MAX( max_price ) AS high FROM {$wpdb->prefix}wc_product_meta_lookup WHERE product_id IN ({$id_list}) AND max_price > 0" );
		// phpcs:enable
		foreach ( $rows as $row ) {
			$facets['terms'][ $row->taxonomy ][ (int) $row->term_id ] = (int) $row->products;
		}
		$facets['min'] = (int) floor( (float) $price->low );
		$facets['max'] = (int) ceil( (float) $price->high );
	}
	if ( ! is_search() ) {
		set_transient( $key, $facets, DAY_IN_SECONDS );
	}
	return $facets;
}

/**
 * Category choices on this page: everything under the category, or under the whole shop.
 *
 * @param array<int, int> $counts Products by category in this listing.
 * @return array<int, array{value: int, label: string, depth: int, checked: bool}>
 */
function frish_category_choices( array $counts ): array {
	$chosen   = frish_chosen_terms( 'cats' );
	$terms    = get_terms( array( 'taxonomy' => 'product_cat' ) );
	$children = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$children[ $term->parent ][] = $term;
	}
	$list    = static function ( int $parent_id, int $depth ) use ( &$list, $children, $counts, $chosen ): array {
		$choices = array();
		foreach ( $children[ $parent_id ] ?? array() as $term ) {
			$below = $list( $term->term_id, $depth + 1 );
			if ( $below || isset( $counts[ $term->term_id ] ) ) {
				$choices[] = array(
					'value'   => $term->term_id,
					'label'   => $term->name,
					'depth'   => $depth,
					'checked' => in_array( $term->term_id, $chosen, true ),
				);
				$choices   = array_merge( $choices, $below );
			}
		}
		return $choices;
	};
	$choices = $list( is_product_category() ? get_queried_object_id() : 0, 0 );
	// The whole shop has more than a hundred categories, so only the departments are offered there.
	return count( $choices ) > 60 ? array_values( array_filter( $choices, static fn( $choice ) => 0 === $choice['depth'] || $choice['checked'] ) ) : $choices;
}

/**
 * Filter groups to print.
 *
 * @return array<int, array{name: string, label: string, choices: array}>
 */
function frish_filter_groups(): array {
	$counts = frish_facets()['terms'];
	$brands = array();
	if ( ! empty( $counts['product_brand'] ) && ! is_tax( 'product_brand' ) ) {
		$chosen = frish_chosen_terms( 'filter_product_brand' );
		$terms  = get_terms(
			array(
				'taxonomy' => 'product_brand',
				'include'  => array_keys( $counts['product_brand'] ),
			)
		);
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$brands[] = array(
				'value'   => $term->term_id,
				'label'   => $term->name,
				'depth'   => 0,
				'checked' => in_array( $term->term_id, $chosen, true ),
			);
		}
	}
	$groups = array(
		array(
			'name'    => 'cats',
			'label'   => __( 'קטגוריה', 'frish-theme' ),
			'choices' => frish_category_choices( $counts['product_cat'] ?? array() ),
		),
		array(
			'name'    => 'filter_product_brand',
			'label'   => __( 'מותג', 'frish-theme' ),
			'choices' => $brands,
		),
		array(
			'name'    => 'sizes',
			'label'   => __( 'מידה', 'frish-theme' ),
			'choices' => frish_choice_filter( 'sizes', FRISH_SIZE, $counts[ FRISH_SIZE ] ?? array() ),
		),
		array(
			'name'    => 'colors',
			'label'   => __( 'צבע', 'frish-theme' ),
			'choices' => frish_choice_filter( 'colors', FRISH_COLOR, $counts[ FRISH_COLOR ] ?? array() ),
		),
	);
	// A single choice that is not chosen filters nothing.
	return array_filter( $groups, static fn( $group ) => count( $group['choices'] ) > 1 || array_filter( array_column( $group['choices'], 'checked' ) ) );
}

/**
 * Categories to choose from above the list: those under this one, or the departments of the shop.
 *
 * @return array<int, array{name: string, url: string, image: int}>
 */
function frish_category_circles(): array {
	if ( is_tax( 'product_brand' ) ) {
		return array();
	}
	$parent  = is_product_category() ? get_queried_object_id() : 0;
	$key     = 'frish_circles_' . md5( FRISH_VERSION . $parent . WC_Cache_Helper::get_transient_version( 'product' ) );
	$circles = get_transient( $key );
	if ( is_array( $circles ) ) {
		return $circles;
	}
	$circles = array();
	$terms   = get_terms(
		array(
			'taxonomy' => 'product_cat',
			'parent'   => $parent,
			'exclude'  => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		if ( ! frish_term_has_products( $term ) ) {
			continue;
		}
		$image = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( ! $image ) {
			$newest = wc_get_products(
				array(
					'status'           => 'publish',
					'visibility'       => 'catalog',
					'category'         => array( $term->slug ),
					'limit'            => 1,
					'orderby'          => 'date',
					'frish_priced'     => true,
					'frish_with_image' => true,
				)
			);
			$image  = $newest ? (int) $newest[0]->get_image_id() : 0;
		}
		$circles[] = array(
			'name'  => $term->name,
			'url'   => (string) get_term_link( $term ),
			'image' => $image,
		);
	}
	set_transient( $key, $circles, DAY_IN_SECONDS );
	return $circles;
}

/**
 * Address of this listing without filters or page number.
 */
function frish_listing_url(): string {
	if ( is_search() ) {
		return home_url( '/' );
	}
	$link = is_product_taxonomy() ? get_term_link( get_queried_object() ) : wc_get_page_permalink( 'shop' );
	return is_wp_error( $link ) ? home_url( '/' ) : $link;
}

/**
 * Fields that keep a search while it is filtered.
 *
 * @return array<string, string>
 */
function frish_listing_fields(): array {
	return is_search() ? array_filter(
		array(
			's'           => get_search_query( false ),
			'post_type'   => 'product',
			'product_cat' => (string) get_query_var( 'product_cat' ),
		)
	) : array();
}

/**
 * Orders offered to the visitor.
 *
 * @return array<string, string>
 */
function frish_orders(): array {
	return array(
		''           => __( 'סדר מומלץ', 'frish-theme' ),
		'date'       => __( 'החדשים ביותר', 'frish-theme' ),
		'popularity' => __( 'הנמכרים ביותר', 'frish-theme' ),
		'price'      => __( 'מחיר: מהנמוך לגבוה', 'frish-theme' ),
		'price-desc' => __( 'מחיר: מהגבוה לנמוך', 'frish-theme' ),
	);
}

/**
 * Products without a price stay out of the shop until one is set. This applies to the visitor's
 * listing and to queries that ask for it, so stock and price tools still find every product.
 *
 * @param array    $clauses Parts of the query.
 * @param WP_Query $query   Query.
 * @return array
 */
function frish_only_priced( $clauses, $query ) {
	global $wpdb;
	$listing = ! is_admin() && $query->is_main_query() && ! $query->is_singular() && 'product_query' === $query->get( 'wc_query' );
	if ( $listing || $query->get( 'frish_priced' ) ) {
		$clauses['where'] .= " AND EXISTS ( SELECT 1 FROM {$wpdb->prefix}wc_product_meta_lookup priced WHERE priced.product_id = {$wpdb->posts}.ID AND priced.min_price > 0 )";
	}
	return $clauses;
}
add_filter( 'posts_clauses', 'frish_only_priced', 20, 2 );

/**
 * Keep products without a price out of related products, the wishlist and any other list.
 *
 * @param bool $visible    Whether customers may see the product in lists.
 * @param int  $product_id Product ID.
 */
function frish_visible_if_priced( $visible, $product_id ): bool {
	$product = $visible && ! is_admin() ? wc_get_product( $product_id ) : null;
	return $product ? frish_has_price( $product ) : (bool) $visible;
}
add_filter( 'woocommerce_product_is_visible', 'frish_visible_if_priced', 10, 2 );

/**
 * Whether a category, with its subcategories, or a brand has a product with a price.
 *
 * @param WP_Term $term Category or brand.
 */
function frish_term_has_products( WP_Term $term ): bool {
	global $wpdb;
	static $filled = null;
	if ( null === $filled ) {
		$key    = 'frish_filled_' . md5( FRISH_VERSION . WC_Cache_Helper::get_transient_version( 'product' ) );
		$filled = get_transient( $key );
		if ( ! is_array( $filled ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Cached below.
			$filled = $wpdb->get_col(
				"SELECT DISTINCT tt.term_id
				FROM {$wpdb->term_taxonomy} tt
				INNER JOIN {$wpdb->term_relationships} r ON r.term_taxonomy_id = tt.term_taxonomy_id
				INNER JOIN {$wpdb->posts} p ON p.ID = r.object_id AND p.post_type = 'product' AND p.post_status = 'publish'
				INNER JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = p.ID AND l.min_price > 0
				WHERE tt.taxonomy IN ('product_cat', 'product_brand')"
			);
			$filled = array_fill_keys( array_map( 'absint', $filled ), true );
			foreach ( array_keys( $filled ) as $id ) {
				$filled += array_fill_keys( get_ancestors( $id, 'product_cat', 'taxonomy' ), true );
			}
			set_transient( $key, $filled, DAY_IN_SECONDS );
		}
	}
	return isset( $filled[ $term->term_id ] );
}

/**
 * Leave products without a price out of WordPress's sitemap.
 *
 * @param array  $args      Query arguments.
 * @param string $post_type Post type.
 * @return array
 */
function frish_sitemap_priced( $args, $post_type ) {
	return 'product' === $post_type ? array( 'frish_priced' => true ) + $args : $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'frish_sitemap_priced', 10, 2 );
