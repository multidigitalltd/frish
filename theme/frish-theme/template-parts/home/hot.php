<?php
/**
 * Homepage section: products with a reduced price, one at a time.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_products = frish_section_products( $args, true );
if ( ! $frish_products ) {
	return;
}
?>
<section class="hot container" data-carousel="loop">
	<?php frish_section_heading( $args['title'], $args['accent'] ); ?>
	<ul class="hot__track" data-track>
		<?php
		foreach ( $frish_products as $frish_product ) :
			$frish_text = wp_strip_all_tags( $frish_product->get_short_description() ? $frish_product->get_short_description() : $frish_product->get_description() );
			?>
			<li class="hot__slide">
				<?php if ( '' !== trim( $frish_text ) ) : ?>
					<div class="hot__text">
						<img src="<?php echo esc_url( FRISH_URI . '/assets/img/cloud-white.svg' ); ?>" alt="" width="80" height="50" loading="lazy">
						<p><?php echo esc_html( wp_trim_words( $frish_text, 24 ) ); ?></p>
					</div>
				<?php endif; ?>
				<div class="hot__price">
					<strong><?php esc_html_e( 'עכשיו במבצע!', 'frish-theme' ); ?></strong>
					<span class="price"><?php echo wp_kses_post( $frish_product->get_price_html() ); ?></span>
				</div>
				<a class="hot__product" href="<?php echo esc_url( $frish_product->get_permalink() ); ?>">
					<h3><?php echo esc_html( $frish_product->get_name() ); ?></h3>
					<?php frish_image( (int) $frish_product->get_image_id(), 'hot__image', '(max-width: 767px) 80vw, 460px' ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php frish_carousel_buttons(); ?>
</section>
