<?php
/**
 * Theme supports, menus and removal of unused WordPress front-end output.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register theme supports and menu locations.
 */
function frish_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 400,
			'single_image_width'    => 800,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'תפריט ראשי', 'frish-theme' ),
			'top'     => __( 'קישורים ליד החיפוש', 'frish-theme' ),
			'footer'  => __( 'תפריט תחתון', 'frish-theme' ),
		)
	);
}
add_action( 'after_setup_theme', 'frish_setup' );

/**
 * Remove head output the site does not use.
 */
function frish_clean_head(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'frish_clean_head' );
