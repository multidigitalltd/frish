<?php
/**
 * Site settings and their defaults. Defaults come from the site as it was before this theme.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

const FRISH_OPTIONS = 'frish_options';

/**
 * Default value of every setting.
 *
 * @return array<string, string>
 */
function frish_option_defaults(): array {
	return array(
		'topbar_text'       => __( 'הזמנתם מעל 349 ש"ח? קבלו משלוח חינם (לא כולל ריהוט) | איסוף עצמי מסניף בני ברק', 'frish-theme' ),
		'phone'             => '03-6181370',
		'mobile'            => '054-3072104',
		'email'             => 'cs29092@gmail.com',
		'address'           => __( 'רבי עקיבא 65 בני ברק', 'frish-theme' ),
		// Where messages are sent. Empty means the site's admin email.
		'contact_recipient' => '',
	);
}

/**
 * One setting as saved, or its default.
 *
 * @param string $key Setting name.
 */
function frish_option( string $key ): string {
	$saved = (array) get_option( FRISH_OPTIONS, array() );
	return (string) ( $saved[ $key ] ?? frish_option_defaults()[ $key ] ?? '' );
}

/**
 * A phone setting as a tel: link target, in international form for Israeli numbers.
 *
 * @param string $key phone or mobile.
 */
function frish_phone_href( string $key ): string {
	$digits = preg_replace( '/[^0-9+]/', '', frish_option( $key ) );
	return '' === $digits ? '' : 'tel:' . preg_replace( '/^0/', '+972', $digits );
}
