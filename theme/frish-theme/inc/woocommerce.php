<?php
/**
 * WooCommerce inside the theme's page frame.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// header.php already opens the main landmark, and the site has no sidebar.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper' );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end' );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar' );
add_action(
	'woocommerce_before_main_content',
	static function (): void {
		echo '<div class="container content">';
	},
	5
);
add_action(
	'woocommerce_after_main_content',
	static function (): void {
		echo '</div>';
	},
	50
);

// The theme has its own styles for WooCommerce's pages.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/**
 * Drop WooCommerce's block styles where the page has no blocks of its own, and its brand styles:
 * the theme shows the brands itself.
 */
function frish_wc_block_styles(): void {
	wp_dequeue_style( 'brands-styles' );
	if ( '' !== frish_store_shortcode() || ! has_block( 'woocommerce/all-products' ) ) {
		wp_dequeue_style( 'wc-blocks-style' );
	}
}
add_action( 'wp_enqueue_scripts', 'frish_wc_block_styles', 100 );
