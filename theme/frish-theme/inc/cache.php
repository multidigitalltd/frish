<?php
/**
 * Parts of the page that are the same for everyone, the menus and the homepage, are kept ready
 * instead of being worked out on every visit. Any change to what they show clears them.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Markup of a part, from the store or fresh.
 *
 * @param string   $name    Part name.
 * @param callable $printer Function that prints it.
 */
function frish_cached( string $name, callable $printer ): string {
	$version = FRISH_VERSION . '.' . get_option( 'frish_html_version', '0' );
	$saved   = get_transient( 'frish_html_' . $name );
	if ( is_array( $saved ) && $version === $saved['version'] ) {
		return $saved['html'];
	}
	ob_start();
	$printer();
	$html = (string) ob_get_clean();
	set_transient(
		'frish_html_' . $name,
		array(
			'version' => $version,
			'html'    => $html,
		),
		12 * HOUR_IN_SECONDS
	);
	return $html;
}

/**
 * Clear the kept parts, once per request and after everything was saved.
 */
function frish_clear_cached(): void {
	if ( ! has_action( 'shutdown', 'frish_new_html_version' ) ) {
		add_action( 'shutdown', 'frish_new_html_version' );
	}
}

/**
 * Give the kept parts a new version, so the next visit prints them again.
 */
function frish_new_html_version(): void {
	update_option( 'frish_html_version', uniqid() );
}

foreach (
	array(
		'woocommerce_new_product',
		'woocommerce_update_product',
		'woocommerce_update_product_variation',
		'woocommerce_product_set_stock_status',
		'woocommerce_variation_set_stock_status',
		'trashed_post',
		'untrashed_post',
		'deleted_post',
		'edit_attachment',
		'created_term',
		'edited_term',
		'delete_term',
		'wp_update_nav_menu',
		'wp_update_nav_menu_item',
		'frish_home_change',
		'update_option_' . FRISH_HOME,
		'add_option_' . FRISH_HOME,
		'update_option_' . FRISH_OPTIONS,
		'add_option_' . FRISH_OPTIONS,
		'update_option_theme_mods_' . get_stylesheet(),
		'update_option_home',
	) as $frish_hook
) {
	add_action( $frish_hook, 'frish_clear_cached', 10, 0 );
}
unset( $frish_hook );
