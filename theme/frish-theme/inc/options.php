<?php
/**
 * Site settings: their fields, defaults and cleaning. The control panel draws its form from the
 * same field definitions. Defaults come from the site as it was before this theme.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

const FRISH_OPTIONS = 'frish_options';

// Who may change the settings and the homepage. Shop managers do too, without being site admins.
const FRISH_PANEL_CAP = 'edit_others_pages';

/**
 * Fields of the general settings.
 *
 * @return array<string, array<string, mixed>>
 */
function frish_option_fields(): array {
	return array(
		'topbar_text'            => array(
			'type'    => 'text',
			'label'   => __( 'פס ההודעה בראש האתר', 'frish-theme' ),
			'help'    => __( 'שדה ריק מסתיר את הפס.', 'frish-theme' ),
			'default' => __( 'הזמנתם מעל 349 ש"ח? קבלו משלוח חינם (לא כולל ריהוט) | איסוף עצמי מסניף בני ברק', 'frish-theme' ),
		),
		'home_title'             => array(
			'type'    => 'text',
			'label'   => __( 'כותרת עמוד הבית לגוגל ולקוראי מסך', 'frish-theme' ),
			'help'    => __( 'לא מוצגת על המסך.', 'frish-theme' ),
			'default' => __( 'פריש: עגלות, ריהוט, ביגוד וצעצועים לתינוק', 'frish-theme' ),
		),
		'phone'                  => array(
			'type'    => 'text',
			'label'   => __( 'טלפון בהידר', 'frish-theme' ),
			'default' => '03-6181370',
		),
		'mobile'                 => array(
			'type'    => 'text',
			'label'   => __( 'טלפון בפוטר', 'frish-theme' ),
			'default' => '054-3072104',
		),
		'email'                  => array(
			'type'    => 'email',
			'label'   => __( 'אימייל בפוטר', 'frish-theme' ),
			'default' => 'cs29092@gmail.com',
		),
		'address'                => array(
			'type'    => 'text',
			'label'   => __( 'כתובת החנות', 'frish-theme' ),
			'default' => __( 'רבי עקיבא 65 בני ברק', 'frish-theme' ),
		),
		'hours'                  => array(
			'type'    => 'textarea',
			'label'   => __( 'שעות פתיחה בעמוד יצירת קשר', 'frish-theme' ),
			'default' => __( "ראשון – חמישי 9:30-15:30\nשישי שבת – סגור", 'frish-theme' ),
		),
		'contact_recipient'      => array(
			'type'    => 'email',
			'label'   => __( 'לאן נשלחות פניות מטופס יצירת הקשר', 'frish-theme' ),
			'help'    => __( 'שדה ריק: לאימייל של מנהל האתר.', 'frish-theme' ),
			'default' => '',
		),
		'free_shipping_excluded' => array(
			'type'    => 'category',
			'label'   => __( 'קטגוריה שלא נכללת במשלוח חינם', 'frish-theme' ),
			'help'    => __( 'סל שיש בו מוצר מהקטגוריה לא מקבל משלוח חינם לפי סכום. הסכום עצמו נקבע בהגדרות המשלוחים של WooCommerce.', 'frish-theme' ),
			'default' => function_exists( 'frish_furniture_category' ) ? frish_furniture_category() : 0,
		),
	);
}

/**
 * One setting as saved, or its default.
 *
 * @param string $key Setting name.
 */
function frish_option( string $key ): string {
	$saved = (array) get_option( FRISH_OPTIONS, array() );
	return (string) ( $saved[ $key ] ?? frish_option_fields()[ $key ]['default'] ?? '' );
}

/**
 * Save the general settings, the homepage or both, and clear the page cache.
 *
 * @param array<string, mixed>|null             $options Clean settings, or null to leave them.
 * @param array<int, array<string, mixed>>|null $home    Clean homepage sections, or null to leave them.
 */
function frish_save_site( ?array $options, ?array $home ): void {
	if ( null !== $options ) {
		update_option( FRISH_OPTIONS, $options );
	}
	if ( null !== $home ) {
		update_option( FRISH_HOME, $home, false );
	}
	// The header and the footer are on every page.
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own action.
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

/**
 * Clean submitted values against their field definitions. Unknown keys are dropped.
 *
 * @param array<string, mixed>                $data   Submitted values, unslashed.
 * @param array<string, array<string, mixed>> $fields Field definitions.
 * @return array<string, mixed>
 */
function frish_clean_fields( array $data, array $fields ): array {
	$clean = array();
	foreach ( $fields as $key => $field ) {
		$clean[ $key ] = frish_clean_value( $data[ $key ] ?? $field['default'] ?? '', $field );
	}
	return $clean;
}

/**
 * Clean one value by its field type.
 *
 * @param mixed                $value Submitted value.
 * @param array<string, mixed> $field Field definition.
 * @return mixed
 */
function frish_clean_value( $value, array $field ) {
	if ( 'list' === $field['type'] ) {
		$rows = array_slice( array_filter( (array) $value, 'is_array' ), 0, 40 );
		return array_values( array_map( static fn( $row ) => frish_clean_fields( $row, $field['fields'] ), $rows ) );
	}
	if ( 'products' === $field['type'] ) {
		return array_slice( array_values( array_unique( array_filter( array_map( 'absint', array_filter( (array) $value, 'is_scalar' ) ) ) ) ), 0, 40 );
	}
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	switch ( $field['type'] ) {
		case 'image':
		case 'category':
			return absint( $value );
		case 'number':
			return min( $field['max'], max( $field['min'], absint( $value ) ) );
		case 'select':
			return isset( $field['options'][ $value ] ) ? $value : array_key_first( $field['options'] );
		case 'email':
			return sanitize_email( $value );
		case 'url':
			return frish_clean_url( $value );
		case 'datetime':
			return preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $value ) && false !== date_create( $value ) ? $value : '';
		case 'textarea':
			return sanitize_textarea_field( $value );
		default:
			return sanitize_text_field( $value );
	}
}

/**
 * Clean a link. Links to this site are stored without the domain, so they stay right when the
 * site moves from staging to live.
 *
 * @param string $url Submitted link.
 */
function frish_clean_url( string $url ): string {
	// Text that is not a link, such as a search that was never picked from the list.
	if ( ! preg_match( '~^(/|#|https?://|tel:|mailto:)~i', $url ) ) {
		return '';
	}
	$url  = esc_url_raw( $url, array( 'http', 'https', 'tel', 'mailto' ) );
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host || wp_parse_url( home_url(), PHP_URL_HOST ) !== strtolower( $host ) ) {
		return $url;
	}
	return (string) preg_replace( '~^https?://[^/?#]+~i', '', $url ) ?: '/'; // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- The home page itself.
}

/**
 * Full address of a stored link.
 *
 * @param string $url Stored link.
 */
function frish_url( string $url ): string {
	return str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ? home_url( $url ) : $url;
}
