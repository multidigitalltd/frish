<?php
/**
 * Small adjustments to third-party plugins.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * While Elementor is still active, keep its theme builder and full-page templates from replacing
 * this theme's templates. The content of its pages, its editor and its popups are not touched.
 */
function frish_own_templates(): void {
	global $wp_filter;
	$owners = array( 'ElementorPro\\Modules\\ThemeBuilder\\' );
	if ( is_front_page() ) {
		$owners[] = 'Elementor\\Modules\\PageTemplates\\';
	}
	// Elementor shows its editor and previews through these templates.
	if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['elementor_library'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only.
		return;
	}
	foreach ( array( 'template_include', 'get_header', 'get_footer' ) as $hook ) {
		foreach ( $wp_filter[ $hook ]->callbacks ?? array() as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$owner = is_array( $callback['function'] ) && is_object( $callback['function'][0] ) ? get_class( $callback['function'][0] ) : '';
				foreach ( $owners as $prefix ) {
					if ( str_starts_with( $owner, $prefix ) ) {
						remove_filter( $hook, $callback['function'], $priority );
					}
				}
			}
		}
	}
}
add_action( 'template_redirect', 'frish_own_templates', 999 );
