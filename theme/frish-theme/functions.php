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

define( 'FRISH_VERSION', '0.10.1' );
define( 'FRISH_DIR', get_template_directory() );
define( 'FRISH_URI', get_template_directory_uri() );

require FRISH_DIR . '/inc/setup.php';
require FRISH_DIR . '/inc/options.php';
require FRISH_DIR . '/inc/home-sections.php';
require FRISH_DIR . '/inc/cache.php';
require FRISH_DIR . '/inc/images.php';
require FRISH_DIR . '/inc/home.php';
require FRISH_DIR . '/inc/assets.php';
require FRISH_DIR . '/inc/icons.php';
require FRISH_DIR . '/inc/template-tags.php';
require FRISH_DIR . '/inc/menus.php';
require FRISH_DIR . '/inc/contact.php';
require FRISH_DIR . '/inc/accessibility.php';
require FRISH_DIR . '/inc/integrations.php';
require FRISH_DIR . '/inc/class-agent-screen.php';
require FRISH_DIR . '/inc/agent.php';

if ( class_exists( 'WooCommerce' ) ) {
	require FRISH_DIR . '/inc/woocommerce.php';
	require FRISH_DIR . '/inc/search.php';
	require FRISH_DIR . '/inc/catalog.php';
	require FRISH_DIR . '/inc/product.php';
	require FRISH_DIR . '/inc/addons.php';
	require FRISH_DIR . '/inc/reviews.php';
	require FRISH_DIR . '/inc/choices.php';
	require FRISH_DIR . '/inc/choice-filters.php';
	require FRISH_DIR . '/inc/cart.php';
	require FRISH_DIR . '/inc/checkout.php';
	// An early version of the site setup was a plugin with the same function.
	if ( ! function_exists( 'frish_redirect_category' ) ) {
		require FRISH_DIR . '/inc/redirects.php';
	}
}

// Once, on the first visit after an update. It goes with the folder of the site setup.
if ( class_exists( 'WooCommerce' ) && is_readable( FRISH_DIR . '/inc/setup-site/design.php' ) ) {
	require FRISH_DIR . '/inc/setup-site/design.php';
}

if ( is_admin() ) {
	require FRISH_DIR . '/inc/admin/menu-fields.php';
	require FRISH_DIR . '/inc/admin/menu-import.php';
	require FRISH_DIR . '/inc/admin/panel.php';
	// The setup of the site is needed once. Deleting its folder removes it.
	if ( class_exists( 'WooCommerce' ) && is_readable( FRISH_DIR . '/inc/setup-site/screen.php' ) ) {
		require FRISH_DIR . '/inc/setup-site/screen.php';
	}
}
