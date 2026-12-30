<?php
/**
 * Theme bootstrap.
 *
 * Everything the site needs ships in this theme, with no companion plugin. Logic lives in
 * inc/ and markup in the templates and template-parts/, so the two stay separate.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

define( 'FRISH_VERSION', '0.6.0' );
define( 'FRISH_DIR', get_template_directory() );
define( 'FRISH_URI', get_template_directory_uri() );

require FRISH_DIR . '/inc/setup.php';
require FRISH_DIR . '/inc/options.php';
require FRISH_DIR . '/inc/home-sections.php';
require FRISH_DIR . '/inc/home.php';
require FRISH_DIR . '/inc/assets.php';
require FRISH_DIR . '/inc/icons.php';
require FRISH_DIR . '/inc/template-tags.php';
require FRISH_DIR . '/inc/menus.php';
require FRISH_DIR . '/inc/contact.php';
require FRISH_DIR . '/inc/accessibility.php';
require FRISH_DIR . '/inc/integrations.php';

if ( class_exists( 'WooCommerce' ) ) {
	require FRISH_DIR . '/inc/woocommerce.php';
	require FRISH_DIR . '/inc/search.php';
	require FRISH_DIR . '/inc/catalog.php';
	require FRISH_DIR . '/inc/product.php';
	require FRISH_DIR . '/inc/choices.php';
	require FRISH_DIR . '/inc/choice-filters.php';
	require FRISH_DIR . '/inc/cart.php';
	require FRISH_DIR . '/inc/checkout.php';
	if ( ! function_exists( 'frish_redirect_category' ) ) {
		require FRISH_DIR . '/inc/redirects.php';
	}
}

if ( is_admin() ) {
	require FRISH_DIR . '/inc/admin/menu-fields.php';
	require FRISH_DIR . '/inc/admin/menu-import.php';
	require FRISH_DIR . '/inc/admin/panel.php';
}
