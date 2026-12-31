<?php
/**
 * The cart that opens at the side of the page, and the free shipping rule.
 *
 * Pages are cached for everyone, so the page holds only an empty frame. The content is drawn
 * here and fetched when it is needed.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * The furniture department, which the free shipping offer leaves out unless set otherwise.
 */
function frish_furniture_category(): int {
	$term = get_term_by( 'slug', 'ריהוט', 'product_cat' );
	return $term instanceof WP_Term ? $term->term_id : 0;
}

/**
 * Whether a list of cart items holds a product that the free shipping offer leaves out.
 *
 * @param array<string, array<string, mixed>> $items Cart items.
 */
function frish_has_excluded_items( array $items ): bool {
	$category = absint( frish_option( 'free_shipping_excluded' ) );
	if ( ! $category ) {
		return false;
	}
	$excluded = array_merge( array( $category ), get_term_children( $category, 'product_cat' ) );
	foreach ( $items as $item ) {
		if ( array_intersect( $excluded, wc_get_product_term_ids( (int) ( $item['product_id'] ?? 0 ), 'product_cat' ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Free shipping by order amount is not offered when the cart holds furniture. Coupons that give
 * free shipping keep working.
 *
 * @param bool                      $available Whether the method is offered.
 * @param array                     $package   Shipping package.
 * @param WC_Shipping_Free_Shipping $method    Method.
 */
function frish_limit_free_shipping( $available, $package, $method ): bool {
	if ( ! $available || ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) || ! frish_has_excluded_items( $package['contents'] ?? array() ) ) {
		return (bool) $available;
	}
	if ( 'either' === $method->requires ) {
		foreach ( WC()->cart->get_coupons() as $coupon ) {
			if ( $coupon->is_valid() && $coupon->get_free_shipping() ) {
				return true;
			}
		}
	}
	return false;
}
add_filter( 'woocommerce_shipping_free_shipping_is_available', 'frish_limit_free_shipping', 10, 3 );

/**
 * Once free delivery is offered it is the one chosen, unless the customer collects the order.
 *
 * @param string|false       $method Method chosen by WooCommerce.
 * @param WC_Shipping_Rate[] $rates  Methods offered.
 * @param string|false       $chosen Method the customer had until now.
 * @return string|false
 */
function frish_prefer_free_shipping( $method, $rates, $chosen ) {
	if ( $chosen && isset( $rates[ $chosen ] ) && 'flat_rate' !== $rates[ $chosen ]->get_method_id() ) {
		return $method;
	}
	foreach ( $rates as $id => $rate ) {
		if ( 'free_shipping' === $rate->get_method_id() ) {
			return $id;
		}
	}
	return $method;
}
add_filter( 'woocommerce_shipping_chosen_method', 'frish_prefer_free_shipping', 10, 3 );

// Shipping prices are kept for each visitor, so a new rule has to start them over.
add_action( 'update_option_' . FRISH_OPTIONS, static fn() => WC_Cache_Helper::get_transient_version( 'shipping', true ) );

/**
 * How far the cart is from free shipping. The amount is the one set in WooCommerce's free
 * shipping method for the customer's area, so the bar never promises something else.
 *
 * @return array{min: float, left: float, excluded: bool}|null Null when there is no such offer.
 */
function frish_free_shipping(): ?array {
	$cart     = WC()->cart;
	$packages = $cart->needs_shipping() ? $cart->get_shipping_packages() : array();
	if ( ! $packages ) {
		return null;
	}
	foreach ( wc_get_shipping_zone( reset( $packages ) )->get_shipping_methods( true ) as $method ) {
		if ( ! $method instanceof WC_Shipping_Free_Shipping || ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) || (float) $method->min_amount <= 0 ) {
			continue;
		}
		// The same sum that WooCommerce checks.
		$total = $cart->get_displayed_subtotal();
		if ( 'no' === $method->ignore_discounts ) {
			$total -= $cart->get_discount_total() + ( $cart->display_prices_including_tax() ? $cart->get_discount_tax() : 0 );
		}
		return array(
			'min'      => (float) $method->min_amount,
			'left'     => max( 0, round( (float) $method->min_amount - $total, wc_get_price_decimals() ) ),
			'excluded' => frish_has_excluded_items( $cart->get_cart() ),
		);
	}
	return null;
}

/**
 * Print the free shipping bar.
 */
function frish_free_shipping_bar(): void {
	$free = frish_free_shipping();
	if ( ! $free ) {
		return;
	}
	if ( $free['excluded'] ) {
		$term = get_term( absint( frish_option( 'free_shipping_excluded' ) ), 'product_cat' );
		/* translators: %s: category name. */
		echo '<p class="free">' . esc_html( sprintf( __( 'המשלוח החינם לא חל על הזמנה עם מוצרים מ"%s". מחיר המשלוח מוצג בקופה.', 'frish-theme' ), $term instanceof WP_Term ? html_entity_decode( $term->name, ENT_QUOTES ) : '' ) ) . '</p>';
		return;
	}
	$done = (int) floor( 100 * ( $free['min'] - $free['left'] ) / $free['min'] );
	echo '<div class="free"><p>';
	if ( $free['left'] > 0 ) {
		/* translators: %s: amount of money. */
		echo wp_kses_post( sprintf( __( 'עוד %s והמשלוח חינם', 'frish-theme' ), '<strong>' . wc_price( $free['left'] ) . '</strong>' ) );
	} else {
		esc_html_e( 'ההזמנה זכאית למשלוח חינם', 'frish-theme' );
	}
	echo '</p><div class="free__bar" aria-hidden="true"><span style="width:' . absint( $done ) . '%"></span></div></div>';
}
add_action( 'woocommerce_before_cart_totals', 'frish_free_shipping_bar', 5 );

/**
 * Print a button that floats above the page, and the empty frame it opens. The cart and the checkout show the cart itself.
 */
function frish_drawer_frame(): void {
	if ( is_cart() || is_checkout() ) {
		return;
	}
	?>
	<aside class="float" aria-label="<?php esc_attr_e( 'סל הקניות', 'frish-theme' ); ?>"><a class="float-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-open-cart>
		<?php frish_icon( 'basket', 26 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'סל הקניות, מספר המוצרים:', 'frish-theme' ); ?></span>
		<span class="float-cart__count" data-cart-count data-zero>0</span>
	</a></aside>
	<dialog class="drawer" aria-labelledby="drawer-title" data-drawer="<?php echo esc_url( WC_AJAX::get_endpoint( 'frish_cart' ) ); ?>" data-failed="<?php esc_attr_e( 'לא התקבלה תשובה. אפשר לנסות שוב, או לעבור לעמוד הסל.', 'frish-theme' ); ?>">
		<div class="drawer__head">
			<h2 class="drawer__title" id="drawer-title" tabindex="-1"><?php esc_html_e( 'סל הקניות', 'frish-theme' ); ?></h2>
			<button class="drawer__close" type="button" data-drawer-close aria-label="<?php esc_attr_e( 'סגירת הסל', 'frish-theme' ); ?>"><?php frish_icon( 'close', 22 ); ?></button>
		</div>
		<p class="drawer__message" role="status" data-drawer-message></p>
		<div class="drawer__content" data-drawer-content></div>
	</dialog>
	<?php
}
add_action( 'wp_footer', 'frish_drawer_frame' );

/**
 * Change the quantity of one item. Zero takes it out.
 */
function frish_drawer_change(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in frish_drawer_answer().
	$cart = WC()->cart;
	$key  = isset( $_POST['key'] ) ? sanitize_key( $_POST['key'] ) : '';
	$item = $cart->get_cart_item( $key );
	if ( ! $item ) {
		return;
	}
	$quantity = isset( $_POST['quantity'] ) ? wc_stock_amount( absint( $_POST['quantity'] ) ) : 0;
	// phpcs:enable
	$most = $item['data']->get_max_purchase_quantity();
	if ( $most > 0 && $quantity > $most ) {
		$quantity = $most;
		/* translators: %s: quantity. */
		wc_add_notice( sprintf( __( 'אפשר להזמין עד %s יחידות ממוצר זה.', 'frish-theme' ), $most ), 'error' );
	}
	if ( 0 === $quantity ) {
		$cart->remove_cart_item( $key );
	} elseif ( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $quantity ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
		$cart->set_quantity( $key, $quantity );
	}
}

/**
 * Answer the side cart: change the cart when asked, and send it drawn again.
 */
function frish_drawer_answer(): void {
	$change = isset( $_POST['key'] );
	$valid  = ! $change || check_ajax_referer( 'woocommerce-cart', 'token', false );
	if ( $change && $valid ) {
		frish_drawer_change();
	}
	WC()->cart->calculate_totals();
	$errors = wp_list_pluck( wc_get_notices( 'error' ), 'notice' );
	wc_clear_notices();
	if ( ! $valid ) {
		$errors[] = __( 'הסל עודכן מאז שנפתח. אפשר לנסות שוב.', 'frish-theme' );
	}
	ob_start();
	get_template_part( 'template-parts/drawer' );
	wp_send_json(
		array(
			'html'    => ob_get_clean(),
			'count'   => WC()->cart->get_cart_contents_count(),
			'message' => implode( ' ', array_map( static fn( $notice ) => trim( html_entity_decode( wp_strip_all_tags( $notice ), ENT_QUOTES ) ), $errors ) ),
		)
	);
}
add_action( 'wc_ajax_frish_cart', 'frish_drawer_answer' );
