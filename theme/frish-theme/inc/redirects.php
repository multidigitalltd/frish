<?php
/**
 * Permanent redirects from product categories that were merged into others.
 *
 * The tool that merges the categories has a copy of this file. Only one of them is loaded.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// Option: slug of the new category by slug of the old one.
const FRISH_CATEGORY_REDIRECTS = 'frish_category_redirects';

/**
 * Send visitors of an old category to the one that took its place, and visitors of a category that
 * moved under another parent to its present address.
 */
function frish_redirect_category(): void {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	$base = trim( (string) ( wc_get_permalink_structure()['category_rewrite_slug'] ?? '' ), '/' );
	if ( '' === $base || ! preg_match( '~/' . preg_quote( $base, '~' ) . '/((?:[^/]+/)*?[^/]+)/?((?:page/\d+|feed)/?)?$~', $path, $match ) ) {
		return;
	}
	$map  = (array) get_option( FRISH_CATEGORY_REDIRECTS, array() );
	$slug = basename( urldecode( $match[1] ) );
	$term = get_term_by( 'slug', '' === ( $map[ $slug ] ?? '' ) ? $slug : $map[ $slug ], 'product_cat' );
	if ( isset( $map[ $slug ] ) ) {
		$url = '' !== $map[ $slug ] && $term ? get_term_link( $term ) : wc_get_page_permalink( 'shop' );
	} elseif ( $term && ! str_contains( urldecode( get_term_link( $term ) ), '/' . $base . '/' . urldecode( $match[1] ) ) ) {
		$url = trailingslashit( get_term_link( $term ) ) . ( $match[2] ?? '' );
	} else {
		return;
	}
	$args = array_map( 'rawurlencode', array_filter( wp_unslash( $_GET ), 'is_string' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Encoded, and only passed on.
	wp_safe_redirect( add_query_arg( $args, $url ), 301 );
	exit;
}
add_action( 'template_redirect', 'frish_redirect_category', 5 );
