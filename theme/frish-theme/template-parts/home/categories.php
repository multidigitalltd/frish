<?php
/**
 * Homepage section: category cards.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_cards = array();
foreach ( $args['items'] as $frish_item ) {
	$frish_term = $frish_item['category'] ? get_term( $frish_item['category'], 'product_cat' ) : null;
	if ( $frish_term instanceof WP_Term && (int) get_term_meta( $frish_term->term_id, 'product_count_product_cat', true ) ) {
		$frish_cards[] = array( $frish_term, $frish_item['image'] ? $frish_item['image'] : (int) get_term_meta( $frish_term->term_id, 'thumbnail_id', true ) );
	}
}
if ( ! $frish_cards ) {
	return;
}
?>
<section class="cats container" data-carousel aria-label="<?php esc_attr_e( 'קטגוריות', 'frish-theme' ); ?>">
	<ul class="cats__track" data-track>
		<?php foreach ( $frish_cards as list( $frish_term, $frish_image ) ) : ?>
			<li>
				<a class="cat-card" href="<?php echo esc_url( get_term_link( $frish_term ) ); ?>">
					<?php $frish_image && frish_image( $frish_image, 'cat-card__image', '(max-width: 767px) 45vw, 240px' ); ?>
					<span class="cat-card__title"><?php echo esc_html( $frish_term->name ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php frish_carousel_buttons(); ?>
	<img class="cats__bunny" src="<?php echo esc_url( FRISH_URI . '/assets/img/bunny.svg' ); ?>" alt="" width="73" height="128" loading="lazy">
</section>
