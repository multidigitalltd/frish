<?php
/**
 * One product in a row or a grid.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_card   = $args['product'];
$frish_tag    = $args['heading'] ?? 'h3';
$frish_eager  = $args['eager'] ?? false;
$frish_simple = $frish_card->is_type( 'simple' ) && $frish_card->is_purchasable() && $frish_card->is_in_stock();
$frish_price  = $frish_card->get_price_html();
if ( $frish_simple ) {
	$frish_action = __( 'הוספה לסל', 'frish-theme' );
} else {
	$frish_action = $frish_card->is_type( 'variable' ) && frish_has_price( $frish_card ) ? __( 'בחירת אפשרויות', 'frish-theme' ) : __( 'לפרטים', 'frish-theme' );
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
				'loading' => $frish_eager ? 'eager' : 'lazy',
			)
		);
		?>
		<span class="card__brand"><?php frish_card_brand( $frish_card ); ?></span>
		<<?php echo tag_escape( $frish_tag ); ?> class="card__title"><?php echo esc_html( $frish_card->get_name() ); ?></<?php echo tag_escape( $frish_tag ); ?>>
	</a>
	<?php frish_product_badge( $frish_card ); ?>
	<div class="card__tools">
		<?php frish_wish_button( $frish_card, 'card__tool' ); ?>
		<button type="button" class="card__tool" data-quick="<?php echo esc_url( $frish_card->get_permalink() ); ?>" hidden>
			<?php frish_icon( 'eye', 20 ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'תצוגה מהירה:', 'frish-theme' ); ?> <?php echo esc_html( $frish_card->get_name() ); ?></span>
		</button>
	</div>
	<div class="card__foot">
		<span class="price"><?php echo wp_kses_post( $frish_price ); ?></span>
		<a class="card__action" href="<?php echo esc_url( $frish_simple ? $frish_card->add_to_cart_url() : $frish_card->get_permalink() ); ?>"<?php echo $frish_simple ? ' rel="nofollow" data-add="' . absint( $frish_card->get_id() ) . '"' : ''; ?>><?php echo esc_html( $frish_action ); ?><span class="screen-reader-text">: <?php echo esc_html( $frish_card->get_name() ); ?></span></a>
	</div>
</article>
