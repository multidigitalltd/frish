<?php
/**
 * One product in a row or a grid.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_card    = $args['product'];
$frish_tag     = $args['heading'] ?? 'h3';
$frish_eager   = $args['eager'] ?? false;
$frish_simple  = $frish_card->is_type( 'simple' ) && $frish_card->is_purchasable() && $frish_card->is_in_stock();
$frish_second  = $frish_card->get_gallery_image_ids();
$frish_second  = $frish_second ? wp_get_attachment_image_url( $frish_second[0], 'woocommerce_thumbnail' ) : '';
$frish_excerpt = empty( $args['excerpt'] ) ? '' : wp_trim_words( wp_strip_all_tags( $frish_card->get_short_description() ), 30 );
if ( $frish_simple ) {
	$frish_action = __( 'הוספה לסל', 'frish-theme' );
} elseif ( ! $frish_card->is_in_stock() ) {
	$frish_action = __( 'אזל מהמלאי', 'frish-theme' );
} else {
	$frish_action = $frish_card->is_type( 'variable' ) && frish_has_price( $frish_card ) ? __( 'בחירת אפשרויות', 'frish-theme' ) : __( 'לפרטים', 'frish-theme' );
}
?>
<article class="card"<?php echo $frish_second ? ' data-second="' . esc_url( $frish_second ) . '"' : ''; ?>>
	<div class="card__media">
		<a class="card__picture" href="<?php echo esc_url( $frish_card->get_permalink() ); ?>" tabindex="-1" aria-hidden="true">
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
		</a>
		<?php
		frish_product_badge( $frish_card );
		frish_wish_button( $frish_card, 'card__wish' );
		?>
		<button type="button" class="card__quick" data-quick="<?php echo esc_url( $frish_card->get_permalink() ); ?>" hidden>
			<?php
			frish_icon( 'eye', 18 );
			esc_html_e( 'הצצה למוצר', 'frish-theme' );
			?>
			<span class="screen-reader-text">: <?php echo esc_html( $frish_card->get_name() ); ?></span>
		</button>
	</div>
	<a class="card__link" href="<?php echo esc_url( $frish_card->get_permalink() ); ?>">
		<span class="card__brand"><?php frish_card_brand( $frish_card ); ?></span>
		<<?php echo tag_escape( $frish_tag ); ?> class="card__title"><?php echo esc_html( $frish_card->get_name() ); ?></<?php echo tag_escape( $frish_tag ); ?>>
	</a>
	<?php if ( '' !== $frish_excerpt ) : ?>
		<p class="card__excerpt"><?php echo esc_html( $frish_excerpt ); ?></p>
	<?php endif; ?>
	<div class="card__foot">
		<span class="price"><?php echo wp_kses_post( $frish_card->get_price_html() ); ?></span>
		<a class="card__action<?php echo $frish_card->is_in_stock() ? '' : ' card__action--out'; ?>" href="<?php echo esc_url( $frish_simple ? $frish_card->add_to_cart_url() : $frish_card->get_permalink() ); ?>"<?php echo $frish_simple ? ' rel="nofollow" data-add="' . absint( $frish_card->get_id() ) . '"' : ''; ?>><?php $frish_card->is_in_stock() && frish_icon( 'basket', 20 ); ?><?php echo esc_html( $frish_action ); ?><span class="screen-reader-text">: <?php echo esc_html( $frish_card->get_name() ); ?></span></a>
	</div>
</article>
