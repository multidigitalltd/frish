<?php
/**
 * Content of the side cart.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hooks, used by plugins that change prices in the cart.
$frish_cart = WC()->cart;
if ( $frish_cart->is_empty() ) :
	?>
	<div class="drawer__empty">
		<p><?php esc_html_e( 'הסל ריק.', 'frish-theme' ); ?></p>
		<button class="btn" type="button" data-drawer-close><?php esc_html_e( 'חזרה לחנות', 'frish-theme' ); ?></button>
	</div>
	<?php
	return;
endif;
frish_free_shipping_bar();
?>
<ul class="drawer__items" role="list" data-token="<?php echo esc_attr( wp_create_nonce( 'woocommerce-cart' ) ); ?>">
	<?php
	foreach ( $frish_cart->get_cart() as $frish_key => $frish_item ) :
		$frish_product = apply_filters( 'woocommerce_cart_item_product', $frish_item['data'], $frish_item, $frish_key );
		if ( ! $frish_product || ! $frish_product->exists() || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $frish_item, $frish_key ) ) {
			continue;
		}
		$frish_name = $frish_product->get_name();
		$frish_max  = $frish_product->get_max_purchase_quantity();
		?>
		<li class="drawer__item" data-key="<?php echo esc_attr( $frish_key ); ?>">
			<?php echo $frish_product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup. ?>
			<div class="drawer__info">
				<a class="drawer__name" href="<?php echo esc_url( $frish_product->get_permalink( $frish_item ) ); ?>"><?php echo esc_html( $frish_name ); ?></a>
				<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $frish_item ) ); ?>
				<div class="drawer__row">
					<?php if ( ! $frish_product->is_sold_individually() ) : ?>
						<?php /* translators: %s: product name. */ ?>
						<span class="stepper" role="group" aria-label="<?php echo esc_attr( sprintf( __( 'כמות של %s', 'frish-theme' ), $frish_name ) ); ?>">
							<button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'הפחתת הכמות', 'frish-theme' ); ?>">−</button>
							<span data-count><?php echo esc_html( $frish_item['quantity'] ); ?></span>
							<button type="button" data-step="1" aria-label="<?php esc_attr_e( 'הגדלת הכמות', 'frish-theme' ); ?>"<?php disabled( $frish_max > 0 && $frish_item['quantity'] >= $frish_max ); ?>>+</button>
						</span>
					<?php endif; ?>
					<span class="drawer__price"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', $frish_cart->get_product_subtotal( $frish_product, $frish_item['quantity'] ), $frish_item, $frish_key ) ); ?></span>
				</div>
			</div>
			<?php /* translators: %s: product name. */ ?>
			<button class="drawer__remove" type="button" data-remove aria-label="<?php echo esc_attr( sprintf( __( 'הסרת %s מהסל', 'frish-theme' ), $frish_name ) ); ?>"><?php frish_icon( 'close', 16 ); ?></button>
		</li>
	<?php endforeach; ?>
</ul>
<div class="drawer__foot">
	<dl class="drawer__totals">
		<?php foreach ( $frish_cart->get_coupons() as $frish_code => $frish_coupon ) : ?>
			<div>
				<dt><?php esc_html_e( 'קופון:', 'frish-theme' ); ?> <?php echo esc_html( $frish_code ); ?></dt>
				<dd>−<?php echo wp_kses_post( wc_price( $frish_cart->get_coupon_discount_amount( $frish_code, ! $frish_cart->display_prices_including_tax() ) ) ); ?></dd>
			</div>
		<?php endforeach; ?>
		<div class="drawer__sum">
			<dt><?php esc_html_e( 'סך הכול, לפני משלוח', 'frish-theme' ); ?></dt>
			<dd><?php echo wp_kses_post( wc_price( $frish_cart->get_cart_contents_total() + ( $frish_cart->display_prices_including_tax() ? $frish_cart->get_cart_contents_tax() : 0 ) ) ); ?></dd>
		</div>
	</dl>
	<a class="btn drawer__checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'מעבר לתשלום', 'frish-theme' ); ?></a>
	<div class="drawer__links">
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'לעמוד הסל', 'frish-theme' ); ?></a>
		<button type="button" data-drawer-close><?php esc_html_e( 'המשך קנייה', 'frish-theme' ); ?></button>
	</div>
</div>
