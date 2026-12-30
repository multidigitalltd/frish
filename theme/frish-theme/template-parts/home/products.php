<?php
/**
 * Homepage section: a row of products.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_products = frish_section_products( $args );
if ( ! $frish_products ) {
	return;
}
$frish_link = $args['category'] ? get_term_link( $args['category'], 'product_cat' ) : '';
?>
<section class="row container" data-carousel>
	<?php frish_section_heading( $args['title'], $args['accent'] ); ?>
	<ul class="row__track" data-track>
		<?php foreach ( $frish_products as $frish_product ) : ?>
			<li><?php get_template_part( 'template-parts/product-card', null, array( 'product' => $frish_product ) ); ?></li>
		<?php endforeach; ?>
	</ul>
	<?php
	frish_carousel_buttons();
	frish_pill( is_string( $frish_link ) ? $frish_link : '', $args['button'] );
	?>
</section>
