<?php
/**
 * One product in a row or a grid.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_card   = $args['product'];
$frish_simple = $frish_card->is_type( 'simple' ) && $frish_card->is_purchasable() && $frish_card->is_in_stock();
$frish_price  = $frish_card->get_price_html();
if ( $frish_simple ) {
	$frish_action = __( 'הוספה לסל', 'frish-theme' );
} else {
	$frish_action = $frish_card->is_type( 'variable' ) && '' !== $frish_price ? __( 'בחירת אפשרויות', 'frish-theme' ) : __( 'לפרטים', 'frish-theme' );
}
?>
<article class="card">
	<a class="card__link" href="<?php echo esc_url( $frish_card->get_permalink() ); ?>">
		<?php
		echo $frish_card->get_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup.
			'woocommerce_thumbnail',
			array(
				'class'   => 'card__image',
				'alt'     => '',
				'sizes'   => '(max-width: 767px) 45vw, 300px',
				'loading' => 'lazy',
			)
		);
		?>
		<h3 class="card__title"><?php echo esc_html( $frish_card->get_name() ); ?></h3>
	</a>
	<div class="card__foot">
		<?php if ( '' !== $frish_price ) : ?>
			<span class="price"><?php echo wp_kses_post( $frish_price ); ?></span>
		<?php endif; ?>
		<a class="card__action" href="<?php echo esc_url( $frish_simple ? $frish_card->add_to_cart_url() : $frish_card->get_permalink() ); ?>"<?php echo $frish_simple ? ' rel="nofollow" data-add="' . absint( $frish_card->get_id() ) . '"' : ''; ?>><?php echo esc_html( $frish_action ); ?><span class="screen-reader-text">: <?php echo esc_html( $frish_card->get_name() ); ?></span></a>
	</div>
</article>
