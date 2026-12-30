<?php
/**
 * Homepage section: customer recommendations.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_items = array_filter( $args['items'], static fn( $item ) => '' !== $item['title'] && '' !== $item['text'] );
if ( ! $frish_items ) {
	return;
}
?>
<section class="reviews container" data-carousel>
	<?php frish_section_heading( $args['title'], $args['accent'] ); ?>
	<ul class="reviews__track" data-track>
		<?php foreach ( $frish_items as $frish_item ) : ?>
			<li class="review">
				<div class="review__head">
					<?php $frish_item['image'] && frish_image( $frish_item['image'], 'review__image', '44px' ); ?>
					<h3><?php echo esc_html( $frish_item['title'] ); ?></h3>
				</div>
				<p><?php echo esc_html( $frish_item['text'] ); ?></p>
				<?php if ( '' !== $frish_item['url'] ) : ?>
					<a href="<?php echo esc_url( frish_url( $frish_item['url'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'להמלצה בגוגל', 'frish-theme' ); ?><span class="screen-reader-text"> <?php echo esc_html( $frish_item['title'] ); ?>, <?php esc_html_e( 'נפתח בחלון חדש', 'frish-theme' ); ?></span></a>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php frish_carousel_buttons(); ?>
</section>
