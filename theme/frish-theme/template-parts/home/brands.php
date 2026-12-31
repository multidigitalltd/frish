<?php
/**
 * Homepage section: brand logos.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_brands = frish_brands( $args['count'] );
if ( ! $frish_brands ) {
	return;
}
?>
<section class="brands container anim" data-carousel aria-label="<?php esc_attr_e( 'מותגים', 'frish-theme' ); ?>">
	<ul class="brands__track" data-track>
		<?php foreach ( $frish_brands as $frish_brand ) : ?>
			<li>
				<a class="brands__link" href="<?php echo esc_url( $frish_brand['url'] ); ?>">
					<img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $frish_brand['logo'], 'medium' ) ); ?>" alt="<?php echo esc_attr( $frish_brand['name'] ); ?>" width="150" height="80" loading="lazy" decoding="async">
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php frish_carousel_buttons(); ?>
</section>
