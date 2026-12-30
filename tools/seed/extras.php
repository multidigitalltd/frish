<?php
/**
 * Local test data: a product with extras and a review.
 *
 * Usage: wp eval-file tools/seed/extras.php
 */

$frish_make = static function ( string $slug, string $name, float $price, string $visibility ): int {
	$old     = get_page_by_path( $slug, OBJECT, 'product' );
	$product = $old ? wc_get_product( $old->ID ) : new WC_Product_Simple();
	$product->set_props(
		array(
			'name'               => $name,
			'slug'               => $slug,
			'regular_price'      => $price,
			'catalog_visibility' => $visibility,
			'status'             => 'publish',
			'reviews_allowed'    => true,
		)
	);
	return $product->save();
};

$frish_bed    = $frish_make( 'test-bed', 'מיטה לבדיקת תוספות', 900, 'visible' );
$frish_extras = array( $frish_make( 'test-extra-1', 'תוספת: מזרן בייסיק למיטה', 199, 'hidden' ), $frish_make( 'test-extra-2', 'תוספת: מזרן נושם למיטה', 290, 'hidden' ) );
update_post_meta( $frish_bed, '_frish_addons', $frish_extras );
update_post_meta( $frish_bed, '_frish_addons_one', 'yes' );
if ( ! get_comments( array( 'post_id' => $frish_bed, 'count' => true ) ) ) {
	foreach ( array( 5, 4 ) as $frish_stars ) {
		$frish_id = wp_insert_comment(
			array(
				'comment_post_ID'  => $frish_bed,
				'comment_author'   => 'לקוחה לדוגמה',
				'comment_content'  => 'מוצר איכותי, הגיע מהר וארוז היטב.',
				'comment_type'     => 'review',
				'comment_approved' => 1,
			)
		);
		update_comment_meta( $frish_id, 'rating', $frish_stars );
	}
	WC_Comments::clear_transients( $frish_bed );
}
echo esc_url( get_permalink( $frish_bed ) ), "\n";
