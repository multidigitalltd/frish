<?php
/**
 * Delivery methods, payment, a coupon and a customer for tools/test-store.mjs. Local sites only.
 *
 * Usage: wp eval-file tools/seed/store.php
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

if ( "local" !== wp_get_environment_type() && ! str_contains( home_url(), "localhost" ) ) {
	WP_CLI::error( "Local sites only." );
}

$zone = null;
foreach ( WC_Shipping_Zones::get_zones() as $known ) {
	$zone = 'ישראל' === $known['zone_name'] ? $known : $zone;
}
if ( ! $zone ) {
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'ישראל' );
	$zone->add_location( 'IL', 'country' );
	$zone->save();
	$methods = array(
		'flat_rate'     => array(
			'title'      => 'משלוח עד הבית',
			'cost'       => '35',
			'tax_status' => 'none',
		),
		'free_shipping' => array(
			'title'            => 'משלוח חינם',
			'requires'         => 'min_amount',
			'min_amount'       => '349',
			'ignore_discounts' => 'no',
		),
		'local_pickup'  => array(
			'title'      => 'איסוף עצמי מבני ברק',
			'cost'       => '0',
			'tax_status' => 'none',
		),
	);
	foreach ( $methods as $method => $settings ) {
		update_option( "woocommerce_{$method}_" . $zone->add_shipping_method( $method ) . '_settings', $settings );
	}
}
$options = array(
	'woocommerce_bacs_settings'                    => array(
		'enabled'     => 'yes',
		'title'       => 'העברה בנקאית',
		'description' => 'פרטי החשבון יישלחו במייל.',
	),
	'woocommerce_enable_guest_checkout'            => 'yes',
	'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
	'woocommerce_enable_checkout_login_reminder'   => 'yes',
	'woocommerce_enable_myaccount_registration'    => 'yes',
	'woocommerce_enable_coupons'                   => 'yes',
	'woocommerce_default_country'                  => 'IL',
	'woocommerce_allowed_countries'                => 'specific',
	'woocommerce_specific_allowed_countries'       => array( 'IL' ),
	'woocommerce_coming_soon'                      => 'no',
);
foreach ( $options as $name => $value ) {
	update_option( $name, $value );
}
if ( ! wc_get_coupon_id_by_code( 'test10' ) ) {
	$coupon = new WC_Coupon( 'test10' );
	$coupon->set_discount_type( 'percent' );
	$coupon->set_amount( 10 );
	$coupon->save();
}
if ( ! username_exists( 'kone' ) ) {
	wc_create_new_customer( 'kone@example.com', 'kone', 'Kone-1234!x' );
}
WC_Cache_Helper::get_transient_version( 'shipping', true );
WP_CLI::success( 'The store is ready for tools/test-store.mjs.' );
