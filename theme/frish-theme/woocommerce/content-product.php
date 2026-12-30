<?php
/**
 * A product in the lists of WooCommerce's own shortcodes and blocks: the theme's card.
 *
 * @package Frish
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;
if ( $product instanceof WC_Product && $product->is_visible() ) {
	echo '<li>';
	get_template_part( 'template-parts/product-card', null, array( 'product' => $product ) );
	echo '</li>';
}
