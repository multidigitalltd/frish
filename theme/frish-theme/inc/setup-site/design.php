<?php
/**
 * Bring over parts of the old design that sites set up with an earlier version of the theme lack:
 * homepage sections that were switched off, customer reviews, and the pictures of the about and
 * contact pages. Runs once, by itself, without anyone entering the admin.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recommendations from the Google reviews plugin, newest first: those who gave four stars or five.
 *
 * @return array<int, array<string, mixed>>
 */
function frish_google_reviews(): array {
	global $wpdb;
	$table = $wpdb->prefix . 'grp_google_review';
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Read once, from a fixed table name.
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
		return array();
	}
	$rows = $wpdb->get_results( "SELECT * FROM {$table} WHERE rating >= 4 AND text <> '' ORDER BY time DESC LIMIT 12", ARRAY_A );
	// phpcs:enable
	// Without characters that the options table cannot hold, or nothing at all would be saved.
	$plain = static fn( $text ) => (string) $wpdb->strip_invalid_text_for_column( $wpdb->options, 'option_value', wp_strip_all_tags( $text ) );
	return array_map(
		static fn( $row ) => array(
			'title' => $plain( $row['author_name'] ?? '' ),
			'text'  => $plain( $row['text'] ),
			'stars' => (int) $row['rating'],
			'when'  => empty( $row['time'] ) ? '' : wp_date( 'F Y', (int) $row['time'] ),
			'url'   => $row['author_url'] ?? '',
		),
		array_values( array_filter( $rows, static fn( $row ) => empty( $row['hide'] ) ) )
	);
}

/**
 * Switch on the sections of the old homepage that a saved homepage holds switched off, and fill in
 * what they lack.
 */
function frish_import_sections(): void {
	$saved = get_option( FRISH_HOME );
	if ( ! is_array( $saved ) ) {
		return;
	}
	$defaults = array_column( frish_default_sections(), null, 'type' );
	foreach ( $saved as &$section ) {
		$type = $section['type'] ?? '';
		if ( in_array( $type, array( 'club', 'offers', 'reviews' ), true ) ) {
			$section['enabled'] = true;
		}
		if ( 'club' === $type && empty( $section['url'] ) ) {
			$section['url'] = $defaults['club']['url'];
		}
		if ( 'reviews' === $type && empty( $section['items'] ) ) {
			$section['items'] = $defaults['reviews']['items'];
		}
		if ( 'hero' === $type && 1 === count( $section['items'] ?? array() ) ) {
			$section['items'] = array_merge( $section['items'], array_slice( $defaults['hero']['items'], 1 ) );
		}
	}
	unset( $section );
	frish_save_site( null, frish_clean_sections( $saved ) );
}

/**
 * Give the about page its picture and signature, and the contact page its row of pictures. Pages
 * that are still Elementor's are left alone.
 */
function frish_import_page_images(): void {
	$image   = static fn( $file ) => frish_image_at( '2025/11/' . $file );
	$block   = static fn( $id ) => sprintf( "<!-- wp:image {\"id\":%1\$d,\"sizeSlug\":\"medium_large\"} -->\n<figure class=\"wp-block-image size-medium_large\"><img src=\"%2\$s\" alt=\"\" class=\"wp-image-%1\$d\"/></figure>\n<!-- /wp:image -->\n", $id, esc_url( (string) wp_get_attachment_image_url( $id, 'medium_large' ) ) );
	$about   = get_page_by_path( 'about-us' );
	$contact = get_page_by_path( 'contact-us' );
	$ready   = static fn( $page ) => $page && ! get_post_meta( $page->ID, '_elementor_edit_mode', true ) && ! str_contains( $page->post_content, 'wp:image' );
	if ( $ready( $about ) ) {
		$picture = $image( 'Group-470442.jpg' );
		if ( $picture && ! has_post_thumbnail( $about ) ) {
			set_post_thumbnail( $about, $picture );
		}
		$signature = $image( 'image-35.png' );
		$content   = str_replace( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">מי אנחנו?</h2>\n<!-- /wp:heading -->\n", '', $about->post_content );
		wp_update_post(
			array(
				'ID'           => $about->ID,
				'post_content' => wp_slash( $content . ( $signature ? $block( $signature ) : '' ) ),
			)
		);
	}
	$pictures = array_filter( array_map( $image, array( 'unsplash_TyanDMPxwHc-7.webp', 'unsplash_TyanDMPxwHc-2.png', 'unsplash_TyanDMPxwHc-3.webp', 'unsplash_TyanDMPxwHc-4.webp', 'unsplash_TyanDMPxwHc-5.webp' ) ) );
	if ( $ready( $contact ) && $pictures ) {
		wp_update_post(
			array(
				'ID'           => $contact->ID,
				'post_content' => wp_slash( $contact->post_content . implode( '', array_map( $block, $pictures ) ) ),
			)
		);
	}
}

/**
 * Run each part once, on the first visit to any page. Adding the option also keeps a second visit at
 * the same moment out. The pages wait until they were moved to plain content.
 */
function frish_import_design(): void {
	if ( ! get_option( 'frish_sections_ready' ) && add_option( 'frish_sections_ready', 1 ) ) {
		frish_import_sections();
	}
	if ( get_option( 'frish_page_images_imported' ) ) {
		return;
	}
	$about = get_page_by_path( 'about-us' );
	if ( $about && ! get_post_meta( $about->ID, '_elementor_edit_mode', true ) && add_option( 'frish_page_images_imported', 1 ) ) {
		frish_import_page_images();
	}
}
add_action( 'wp_loaded', 'frish_import_design' );
