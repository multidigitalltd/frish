<?php
/**
 * Smaller image files. New images get their sizes as WebP. Those that are already in the library
 * are converted in the background. The files that were there before stay in place, so nothing
 * that links to them breaks.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// Raise to go over the library again.
const FRISH_IMAGES_VERSION = '1';

/**
 * Create the sizes of new images as WebP.
 *
 * @param array<string, string> $formats Output format by source format.
 * @return array<string, string>
 */
function frish_image_formats( $formats ) {
	return array_merge(
		(array) $formats,
		array(
			'image/jpeg' => 'image/webp',
			'image/png'  => 'image/webp',
		)
	);
}

/**
 * Make a WebP copy beside an image file.
 *
 * @param string $path Image file.
 * @return string Name of the copy, or empty when it could not be made or is not smaller.
 */
function frish_webp_copy( string $path ): string {
	// The original ending is kept in the name: "a.jpg" and "a.png" must not share a copy.
	$copy = preg_replace( '/\.(jpe?g|png)$/i', '-$1.webp', $path );
	if ( $copy === $path || ! is_file( $path ) ) {
		return '';
	}
	if ( ! is_file( $copy ) ) {
		$editor = wp_get_image_editor( $path );
		if ( is_wp_error( $editor ) ) {
			return '';
		}
		$editor->set_quality( 82 );
		if ( is_wp_error( $editor->save( $copy, 'image/webp' ) ) ) {
			return '';
		}
	}
	if ( filesize( $copy ) >= filesize( $path ) ) {
		wp_delete_file( $copy );
		return '';
	}
	return wp_basename( $copy );
}

/**
 * Point the sizes of one image to WebP copies.
 *
 * @param int $id Attachment ID.
 */
function frish_convert_image( int $id ): void {
	$meta = wp_get_attachment_metadata( $id, true );
	$file = get_attached_file( $id, true );
	if ( ! $file || empty( $meta['width'] ) || ! preg_match( '/\.(jpe?g|png)$/i', $file ) ) {
		return;
	}
	$old     = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
	$old     = is_array( $old ) ? $old : array();
	$folder  = dirname( $file );
	$changed = false;
	$sizes   = (array) ( $meta['sizes'] ?? array() );
	// The image itself is used when no smaller size fits, so it gets a copy of its own as well.
	if ( empty( $sizes['frish_full'] ) && $meta['width'] <= 2000 ) {
		$sizes['frish_full'] = array(
			'file'      => wp_basename( $file ),
			'width'     => $meta['width'],
			'height'    => $meta['height'],
			'mime-type' => 'image/jpeg',
		);
	}
	foreach ( $sizes as $name => $size ) {
		if ( ! in_array( $size['mime-type'] ?? '', array( 'image/jpeg', 'image/png' ), true ) ) {
			continue;
		}
		$copy = frish_webp_copy( $folder . '/' . $size['file'] );
		if ( '' === $copy ) {
			continue;
		}
		// WordPress deletes the files in this list together with the image.
		if ( 'frish_full' !== $name ) {
			$old[ 'frish-' . $name ] = $size;
		}
		$meta['sizes'][ $name ] = array(
			'file'      => $copy,
			'width'     => $size['width'],
			'height'    => $size['height'],
			'mime-type' => 'image/webp',
			'filesize'  => filesize( $folder . '/' . $copy ),
		);

		$changed = true;
	}
	if ( $changed ) {
		update_post_meta( $id, '_wp_attachment_backup_sizes', $old );
		wp_update_attachment_metadata( $id, $meta );
	}
}

/**
 * Offer browsers the smaller copy of the full image as well.
 *
 * @param array  $sources    Files by width.
 * @param int[]  $size_array Width and height.
 * @param string $image_src  Address of the image.
 * @param array  $meta       Image data.
 * @return array
 */
function frish_srcset( $sources, $size_array, $image_src, $meta ) {
	$copy  = $meta['sizes']['frish_full']['file'] ?? '';
	$width = $meta['width'] ?? 0;
	if ( '' !== $copy && isset( $sources[ $width ]['url'] ) ) {
		$sources[ $width ]['url'] = dirname( $sources[ $width ]['url'] ) . '/' . $copy;
	}
	return $sources;
}
add_filter( 'wp_calculate_image_srcset', 'frish_srcset', 10, 4 );

/**
 * Start converting the library, once.
 */
function frish_images_start(): void {
	if ( FRISH_IMAGES_VERSION === get_option( 'frish_images_version' ) || ! function_exists( 'as_enqueue_async_action' ) ) {
		return;
	}
	update_option( 'frish_images_version', FRISH_IMAGES_VERSION );
	as_enqueue_async_action( 'frish_images_batch', array( 0 ), 'frish', true );
}

/**
 * Convert images for a few seconds, and ask for another round.
 *
 * @param int $after Last attachment that was done.
 */
function frish_images_batch( $after ): void {
	global $wpdb;
	wc_set_time_limit( 180 );
	$until = microtime( true ) + 15;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A background job that walks over the library once.
	$ids = array_map( 'absint', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ( 'image/jpeg', 'image/png' ) AND ID > %d ORDER BY ID LIMIT 50", $after ) ) );
	if ( ! $ids ) {
		frish_clear_cached();
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own action.
		return;
	}
	foreach ( $ids as $id ) {
		// Saved first: an image that crashes the server is skipped by the next round, not tried forever.
		update_option( 'frish_images_at', $id, false );
		frish_convert_image( $id );
		if ( microtime( true ) > $until ) {
			break;
		}
	}
	as_enqueue_async_action( 'frish_images_batch', array( $id ), 'frish' );
}

/**
 * Go on after a round that crashed.
 *
 * @param int $action_id Scheduled action.
 */
function frish_images_resume( $action_id ): void {
	if ( 'frish_images_batch' === ActionScheduler::store()->fetch_action( $action_id )->get_hook() ) {
		as_enqueue_async_action( 'frish_images_batch', array( absint( get_option( 'frish_images_at' ) ) ), 'frish', true );
	}
}

if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
	add_filter( 'image_editor_output_format', 'frish_image_formats' );
	add_action( 'admin_init', 'frish_images_start' );
	add_action( 'frish_images_batch', 'frish_images_batch' );
	add_action( 'action_scheduler_unexpected_shutdown', 'frish_images_resume' );
	add_action( 'action_scheduler_failed_action', 'frish_images_resume' );
}
