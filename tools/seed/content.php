<?php
/**
 * Puts the content pages in the state of the live site, for tools/test-content.mjs: pages marked
 * as built with Elementor, and a published sample post in English. Local sites only.
 *
 * Usage: wp eval-file tools/seed/content.php
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

if ( ! str_contains( home_url(), 'localhost' ) ) {
	WP_CLI::error( 'Local sites only.' );
}
delete_option( 'frish_content_backup' );
update_option( 'page_for_posts', 0 );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', get_page_by_path( 'home-frish' )->ID );
$statement = get_page_by_path( 'accessibility-statement' );
if ( $statement ) {
	wp_delete_post( $statement->ID, true );
}
foreach ( array( 'about-us', 'contact-us' ) as $slug ) {
	$page = get_page_by_path( $slug );
	wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => '<p>Elementor ' . $slug . '</p>',
		)
	);
	update_post_meta( $page->ID, '_elementor_edit_mode', 'builder' );
}
$posts = array(
	'baby-growsuit'  => array( 'How to choose a baby growsuit?', 'Sample post.' ),
	'sleeping-guide' => array( 'איך בוחרים שק שינה', 'שק שינה מתאים נבחר לפי העונה ולפי גיל התינוק.' ),
);
foreach ( $posts as $slug => list( $title, $text ) ) {
	$post = get_page_by_path( $slug, OBJECT, 'post' );
	wp_insert_post(
		array(
			'ID'           => $post ? $post->ID : 0,
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => $text,
			'post_status'  => 'publish',
		)
	);
}
WP_CLI::success( 'The pages are ready for tools/test-content.mjs.' );
