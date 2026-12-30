<?php
/**
 * Runs the management agents' abilities the way the agent plugin does, on a local site, and puts
 * the first state back at the end. Needs WordPress 6.9.
 *
 * Usage: wp eval-file tools/test-agent.php
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

if ( ! str_contains( home_url(), 'localhost' ) ) {
	WP_CLI::error( 'Local sites only.' );
}

$failed = 0;
$check  = static function ( string $name, bool $ok, $more = null ) use ( &$failed ): void {
	$failed += $ok ? 0 : 1;
	WP_CLI::log( ( $ok ? 'ok   ' : 'FAIL ' ) . $name . ( $ok ? '' : '  ' . wp_json_encode( $more, JSON_UNESCAPED_UNICODE ) ) );
};
$run    = static function ( string $name, ?array $input = null ) {
	$result = wp_get_ability( 'frish/' . $name )->execute( $input );
	return is_wp_error( $result ) ? $result->get_error_message() : $result;
};
$names  = array( FRISH_OPTIONS, FRISH_HOME, 'frish_agent_undo_store_details', 'frish_agent_undo_home_banners', 'frish_agent_undo_home_products', 'frish_agent_undo_home_content' );
$first  = array_combine( $names, array_map( 'get_option', $names ) );
$purges = 0;
add_action(
	'litespeed_purge_all',
	static function () use ( &$purges ): void {
		++$purges;
	}
);

$user = static fn( string $role ) => wp_insert_user(
	array(
		'user_login' => 'agent-test-' . $role,
		'user_pass'  => wp_generate_password(),
		'role'       => $role,
	)
);
$ids  = array( $user( 'editor' ), $user( 'author' ) );
$row  = array(
	'type'     => 'products',
	'enabled'  => true,
	'title'    => 'שורה',
	'source'   => 'category',
	'category' => 0,
);
update_option( FRISH_OPTIONS, array( 'email' => 'not an email' ) );
update_option( FRISH_HOME, frish_clean_sections( array( array( 'type' => 'hero' ), $row, array( 'type' => 'about', 'title' => 'אודות', 'enabled' => true ), $row, array( 'type' => 'offers' ) ) ), false );

wp_set_current_user( $ids[1] );
$check( 'an author may not', is_string( $run( 'get-store-details' ) ) );
wp_set_current_user( $ids[0] );

$found = array_values( array_filter( array_keys( wp_get_abilities() ), static fn( $name ) => str_starts_with( $name, 'frish/' ) ) );
$check( 'sixteen abilities', 16 === count( $found ), $found );
foreach ( $found as $name ) {
	$size = strlen( (string) wp_json_encode( wp_get_ability( $name )->get_input_schema() ) );
	$check( "schema of {$name} is small enough ({$size})", $size < 20000 );
}

$details = $run( 'get-store-details' );
$check( 'store details', array_keys( frish_option_fields() ) === array_keys( $details ), $details );
$change = array( 'phone' => '03-7654321' );
$check( 'check does not save', true === $run( 'check-store-details', $change )['ok'] && '03-7654321' !== frish_option( 'phone' ) );
$check( 'save', array( 'saved' => true ) === $run( 'save-store-details', $change ) && '03-7654321' === frish_option( 'phone' ) );
$check( 'other fields stay as saved', 'not an email' === frish_option( 'email' ) );
$check( 'the page cache is cleared', 1 === $purges, $purges );
$check( 'undo', array( 'restored' => true ) === $run( 'undo-store-details', $change ) && $details['phone'] === frish_option( 'phone' ) );
$check( 'a missing category is refused', is_string( $run( 'save-store-details', array( 'free_shipping_excluded' => 99999999 ) ) ) );
$check( 'a wrong email is refused', is_string( $run( 'save-store-details', array( 'email' => 'nope' ) ) ) );

$before = get_option( FRISH_HOME );
$home   = $run( 'get-home-products' );
$check( 'home fields', isset( $home['products_title'], $home['products_2_title'] ) && ! isset( $home['about_text'] ), $home );
$change = array( 'products_2_title' => 'חדש על המדף' );
$hide   = array( 'about_enabled' => false );
$check( 'save the second row', array( 'saved' => true ) === $run( 'save-home-products', $change ) );
$check( 'hide a section', array( 'saved' => true ) === $run( 'save-home-content', $hide ) );
$wanted                = $before;
$wanted[3]['title']    = 'חדש על המדף';
$wanted[2]['enabled']  = false;
$check( 'only that changed', get_option( FRISH_HOME ) === $wanted, get_option( FRISH_HOME ) );
$check( 'undo the first after the second', array( 'restored' => true ) === $run( 'undo-home-products', $change ) && array( 'restored' => true ) === $run( 'undo-home-content', $hide ) && get_option( FRISH_HOME ) === $before );

$both = array(
	'products_title'   => 'ראשונה',
	'products_2_title' => 'שנייה',
);
$run( 'save-home-products', $both );
$turned = get_option( FRISH_HOME );
list( $turned[1], $turned[3] ) = array( $turned[3], $turned[1] );
update_option( FRISH_HOME, $turned, false );
$check( 'undo of two sections after they were moved', array( 'restored' => true ) === $run( 'undo-home-products', $both ) && array( 'שורה', 'שורה' ) === array( get_option( FRISH_HOME )[1]['title'], get_option( FRISH_HOME )[3]['title'] ) );
update_option( FRISH_HOME, $before, false );

$hidden = array( 'products_enabled' => false );
$run( 'save-home-products', $hidden );
$moved               = get_option( FRISH_HOME );
$moved[3]['enabled'] = false;
list( $moved[1], $moved[3] ) = array( $moved[3], $moved[1] );
update_option( FRISH_HOME, frish_clean_sections( $moved ), false );
$run( 'undo-home-products', $hidden );
$now = get_option( FRISH_HOME );
$check( 'undo follows a section that was moved', false === $now[1]['enabled'] && true === $now[3]['enabled'] && 1 === $now[3]['id'], $now );
$run( 'save-home-products', $hidden );
unset( $moved[3] );
update_option( FRISH_HOME, frish_clean_sections( $moved ), false );
$check( 'and refuses one that was deleted', is_string( $run( 'undo-home-products', $hidden ) ) && ! get_option( FRISH_HOME )[1]['enabled'] );
update_option( FRISH_HOME, $before, false );

$banner = array(
	'image'        => 0,
	'image_mobile' => 0,
	'alt'          => 'מבצע חורף',
	'url'          => '/shop/',
	'from'         => '2030-01-01T10:00',
	'to'           => '2030-01-31T20:00',
);
$check( 'add a banner', array( 'saved' => true ) === $run( 'save-home-banners', array( 'hero_items' => array( $banner ) ) ) && array( $banner ) === get_option( FRISH_HOME )[0]['items'], get_option( FRISH_HOME )[0] );
$check( 'its start and end are scheduled', false !== wp_next_scheduled( 'frish_home_change', array( frish_time( $banner['from'] ) ) ) );
foreach ( array(
	'an end before the start' => array( 'to' => '2029-12-31T20:00' ),
	'a missing image'         => array( 'image' => 99999999 ),
	'a wrong link'            => array( 'url' => 'javascript:alert(1)' ),
) as $name => $bad ) {
	$check( "{$name} is refused", is_string( $run( 'save-home-banners', array( 'hero_items' => array( array_merge( $banner, $bad ) ) ) ) ) );
}
$check( 'undo a banner', array( 'restored' => true ) === $run( 'undo-home-banners', array( 'hero_items' => array( $banner ) ) ) && get_option( FRISH_HOME ) === $before );

$parts = array_merge( ...array_values( FRISH_AGENT_HOME ) );
sort( $parts );
$types = array_keys( frish_section_types() );
sort( $types );
$check( 'every section type is open', $types === $parts, array_diff( $types, $parts ) );
update_option( FRISH_HOME, frish_default_sections(), false );
foreach ( array_keys( FRISH_AGENT_HOME ) as $part ) {
	$count = count( $run( 'get-' . $part ) );
	$check( "an agent reads all of {$part} ({$count})", $count < FRISH_AGENT_MAX_FIELDS );
}

foreach ( $first as $name => $value ) {
	if ( false === $value ) {
		delete_option( $name );
	} else {
		update_option( $name, $value, FRISH_OPTIONS === $name );
	}
}
array_map( 'wp_delete_user', $ids );
if ( $failed ) {
	WP_CLI::error( "{$failed} failed." );
}
WP_CLI::success( 'All passed.' );
