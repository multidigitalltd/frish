<?php
/**
 * Cart, checkout and account pages: WooCommerce's own forms, which payment plugins rely on,
 * with fewer fields.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * The form of a WooCommerce page. It is printed whatever the page holds, so the old Elementor
 * content of these pages is not needed.
 *
 * @return string Shortcode, or nothing on other pages.
 */
function frish_store_shortcode(): string {
	if ( is_cart() ) {
		return '[woocommerce_cart]';
	}
	if ( is_checkout() ) {
		return '[woocommerce_checkout]';
	}
	return is_account_page() ? '[woocommerce_my_account]' : '';
}

/**
 * Whether the customer chose to collect the order from the store.
 */
function frish_is_pickup(): bool {
	$chosen = isset( $_POST['shipping_method'] ) ? wc_clean( wp_unslash( $_POST['shipping_method'] ) ) : ( WC()->session ? WC()->session->get( 'chosen_shipping_methods' ) : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared only; WooCommerce checks the order's nonce.
	$chosen = array_filter( (array) $chosen, 'is_string' );
	return $chosen && ! array_filter( $chosen, static fn( $rate ) => ! preg_match( '/^(local_pickup|pickup_location)\b/', $rate ) );
}

/**
 * Fewer address fields, with Hebrew labels. WooCommerce's script also draws them from here.
 *
 * @param array $fields Address fields.
 * @return array
 */
function frish_address_fields( $fields ) {
	unset( $fields['company'], $fields['postcode'], $fields['state'] );
	$changes = array(
		'city'      => array(
			'label'    => __( 'עיר', 'frish-theme' ),
			'priority' => 50,
		),
		'address_1' => array(
			'label'       => __( 'רחוב ומספר בית', 'frish-theme' ),
			'placeholder' => '',
			'priority'    => 60,
		),
		'address_2' => array(
			'label'       => __( 'דירה, קומה וכניסה', 'frish-theme' ),
			'label_class' => array(),
			'placeholder' => '',
			'priority'    => 70,
		),
		'phone'     => array(
			'required' => true,
			'priority' => 25,
		),
	);
	// A shop that sells to one country has nothing to ask.
	if ( isset( $fields['country'] ) && 1 === count( WC()->countries->get_allowed_countries() ) ) {
		$fields['country']['class'][] = 'is-single';
	}
	foreach ( $changes as $key => $change ) {
		if ( isset( $fields[ $key ] ) ) {
			$fields[ $key ] = array_merge( $fields[ $key ], $change );
		}
	}
	return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'frish_address_fields' );

/**
 * Name, phone and email first.
 *
 * @param array $fields Billing fields.
 * @return array
 */
function frish_billing_fields( $fields ) {
	if ( isset( $fields['billing_phone'], $fields['billing_email'] ) ) {
		$fields['billing_phone'] = array_merge(
			$fields['billing_phone'],
			array(
				'required' => true,
				'priority' => 25,
				'class'    => array( 'form-row-wide' ),
			)
		);
		$fields['billing_email'] = array_merge(
			$fields['billing_email'],
			array(
				'priority' => 26,
				'class'    => array( 'form-row-wide' ),
			)
		);
	}
	return $fields;
}
add_filter( 'woocommerce_billing_fields', 'frish_billing_fields', 20 );

/**
 * An order that is collected from the store needs no address.
 *
 * @param array $fields Checkout fields by group.
 * @return array
 */
function frish_pickup_fields( $fields ) {
	if ( wp_doing_ajax() && frish_is_pickup() ) {
		foreach ( array( 'billing_city', 'billing_address_1' ) as $key ) {
			if ( isset( $fields['billing'][ $key ] ) ) {
				$fields['billing'][ $key ]['required'] = false;
			}
		}
	}
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'frish_pickup_fields', 20 );

/**
 * The shop sells no files, so the account has no downloads page.
 *
 * @param array<string, string> $items Account pages.
 * @return array<string, string>
 */
function frish_account_menu( $items ) {
	unset( $items['downloads'] );
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'frish_account_menu' );

/**
 * In the order summary of the checkout, show the picture of each product.
 *
 * @param string $name Product name.
 * @param array  $item Cart item.
 */
function frish_checkout_name( $name, $item ): string {
	return is_checkout() ? $item['data']->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '' ) ) . '<span class="summary-name">' . $name . '</span>' : (string) $name;
}
add_filter( 'woocommerce_cart_item_name', 'frish_checkout_name', 10, 2 );

/**
 * In the order summary, let the quantity be changed and the product taken out. The buttons use
 * the address of the side cart.
 *
 * @param string $html Quantity as WooCommerce prints it.
 * @param array  $item Cart item.
 * @param string $key  Cart item key.
 */
function frish_checkout_quantity( $html, $item, $key ): string {
	$name = $item['data']->get_name();
	$most = $item['data']->get_max_purchase_quantity();
	ob_start();
	echo '<span class="summary-tools" data-key="' . esc_attr( $key ) . '">';
	if ( ! $item['data']->is_sold_individually() ) {
		/* translators: %s: product name. */
		printf( '<span class="quantity"><button type="button" class="quantity__button" data-summary="%d" aria-label="%s">-</button><span>%s</span>', absint( $item['quantity'] ) - 1, esc_attr( sprintf( __( 'פחות יחידות: %s', 'frish-theme' ), $name ) ), esc_html( $item['quantity'] ) );
		/* translators: %s: product name. */
		printf( '<button type="button" class="quantity__button" data-summary="%d" aria-label="%s"%s>+</button></span>', absint( $item['quantity'] ) + 1, esc_attr( sprintf( __( 'יותר יחידות: %s', 'frish-theme' ), $name ) ), $most > 0 && $item['quantity'] >= $most ? ' disabled' : '' );
	}
	/* translators: %s: product name. */
	printf( '<button type="button" class="summary-tools__remove" data-summary="0" aria-label="%s">', esc_attr( sprintf( __( 'הסרה: %s', 'frish-theme' ), $name ) ) );
	frish_icon( 'close', 14 );
	echo '</button></span>';
	return (string) ob_get_clean();
}
add_filter( 'woocommerce_checkout_cart_item_quantity', 'frish_checkout_quantity', 10, 3 );

/**
 * What the buttons of the order summary need: where to send the change, and a token.
 */
function frish_checkout_summary_data(): void {
	printf( '<div data-summary-url="%s" data-token="%s" hidden></div>', esc_url( WC_AJAX::get_endpoint( 'frish_cart' ) ), esc_attr( wp_create_nonce( 'woocommerce-cart' ) ) );
}
add_action( 'woocommerce_checkout_before_order_review', 'frish_checkout_summary_data' );

// Prices of delivery are shown in the cart and in the checkout, so the calculator is not needed.
add_filter( 'pre_option_woocommerce_enable_shipping_calc', static fn() => 'no' );

/**
 * Name the missing field alone, as it is written beside it: not "Billing first name".
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $context     Context.
 */
function frish_field_names( $translation, $text, $context ): string {
	if ( 'checkout-validation' !== $context ) {
		return $translation;
	}
	/* translators: %s: field name. */
	return array(
		'Billing %s'  => '%s',
		/* translators: %s: field name. */
		'Shipping %s' => __( '%s בכתובת למשלוח', 'frish-theme' ),
	)[ $text ] ?? $translation;
}
add_filter( 'gettext_with_context_woocommerce', 'frish_field_names', 10, 3 );

/**
 * WooCommerce saves its privacy sentence in English when the store is set up. Until the store
 * writes its own, it is shown in Hebrew.
 *
 * @param string $text Sentence.
 * @param string $type checkout or registration.
 */
function frish_privacy_text( $text, $type ): string {
	if ( ! str_starts_with( (string) $text, 'Your personal data will be used' ) ) {
		return (string) $text;
	}
	return 'checkout' === $type
		? __( 'הפרטים ישמשו לטיפול בהזמנה ולמטרות נוספות שמפורטות ב[privacy_policy].', 'frish-theme' )
		: __( 'הפרטים ישמשו לניהול החשבון ולמטרות נוספות שמפורטות ב[privacy_policy].', 'frish-theme' );
}
add_filter( 'woocommerce_get_privacy_policy_text', 'frish_privacy_text', 10, 2 );

// The name that screen readers say has to hold the words on the screen, so these links have no other name.
add_filter(
	'woocommerce_checkout_coupon_message',
	static fn() => esc_html__( 'יש לך קופון?', 'frish-theme' ) . ' <a href="#" role="button" aria-controls="woocommerce-checkout-form-coupon" aria-expanded="false" class="showcoupon">' . esc_html__( 'להזנת הקוד', 'frish-theme' ) . '</a>'
);
add_filter( 'woocommerce_cart_totals_coupon_html', static fn( $html ) => preg_replace( '/ aria-label="[^"]*"/', '', $html ) );

// The headings of the form are third level, so they need one above them.
add_action(
	'woocommerce_checkout_before_customer_details',
	static function (): void {
		echo '<h2 class="screen-reader-text">' . esc_html__( 'טופס הזמנה', 'frish-theme' ) . '</h2>';
	}
);
