<?php
/**
 * The control panel: homepage sections and general settings on one screen.
 *
 * The script draws the form from the field definitions and posts it back as JSON, which is
 * cleaned against the same definitions.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// Shop managers run the panel too, without being site admins.
const FRISH_PANEL_CAP = 'edit_others_pages';

/**
 * Add the panel to the admin menu.
 */
function frish_panel_menu(): void {
	add_menu_page( __( 'פריש: לוח ניהול', 'frish-theme' ), __( 'פריש', 'frish-theme' ), FRISH_PANEL_CAP, 'frish', 'frish_panel_page', 'dashicons-store', 3 );
}
add_action( 'admin_menu', 'frish_panel_menu' );

/**
 * Save the panel.
 */
function frish_save_panel(): void {
	if ( ! current_user_can( FRISH_PANEL_CAP ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'frish-theme' ), 403 );
	}
	check_admin_referer( 'frish_save_panel' );
	// Every value is cleaned by its field type below.
	$data   = isset( $_POST['data'] ) ? json_decode( wp_unslash( $_POST['data'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$status = 'error';
	if ( is_array( $data ) && is_array( $data['options'] ?? null ) && is_array( $data['home'] ?? null ) ) {
		update_option( FRISH_OPTIONS, frish_clean_fields( $data['options'], frish_option_fields() ) );
		update_option( FRISH_HOME, frish_clean_sections( $data['home'] ), false );
		// The header and the footer are on every page.
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own action.
		$status = 'saved';
	}
	wp_safe_redirect( admin_url( 'admin.php?page=frish&status=' . $status ) );
	exit;
}
add_action( 'admin_post_frish_save_panel', 'frish_save_panel' );

/**
 * Product categories as options, children indented under their parents.
 *
 * @return array<int, array{id: int, name: string}>
 */
function frish_panel_categories(): array {
	$terms     = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	$by_parent = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$by_parent[ $term->parent ][] = $term;
	}
	$walk = static function ( int $parent_id, int $depth ) use ( &$walk, $by_parent ): array {
		$options = array();
		foreach ( $by_parent[ $parent_id ] ?? array() as $term ) {
			$options[] = array(
				'id'   => $term->term_id,
				'name' => str_repeat( '— ', $depth ) . html_entity_decode( $term->name, ENT_QUOTES ),
			);
			$options   = array_merge( $options, $walk( $term->term_id, $depth + 1 ) );
		}
		return $options;
	};
	return $walk( 0, 0 );
}

/**
 * Load the panel's script and style.
 *
 * @param string $hook Admin page.
 */
function frish_panel_assets( string $hook ): void {
	$css = frish_asset( 'css', 'admin-panel' );
	$js  = frish_asset( 'js', 'admin-panel' );
	if ( 'toplevel_page_frish' !== $hook || ! $css || ! $js ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'frish-admin-panel', $css['url'], array(), $css['ver'] );
	wp_enqueue_script( 'frish-admin-panel', $js['url'], array( 'media-editor', 'jquery-ui-sortable', 'wp-api-fetch', 'wp-i18n' ), $js['ver'], true );

	$fields = frish_option_fields();
	$home   = frish_home_sections();
	$media  = array(
		'images'   => array(),
		'products' => array(),
	);
	foreach ( frish_section_ids( $home, 'image' ) as $id ) {
		$media['images'][ $id ] = (string) wp_get_attachment_image_url( $id, 'medium' );
	}
	foreach ( frish_section_ids( $home, 'product' ) as $id ) {
		$media['products'][ $id ] = html_entity_decode( get_the_title( $id ), ENT_QUOTES );
	}
	$data = array(
		'fields'     => $fields,
		'options'    => array_combine( array_keys( $fields ), array_map( 'frish_option', array_keys( $fields ) ) ),
		'types'      => frish_section_types(),
		'home'       => $home,
		'categories' => frish_panel_categories(),
		'origin'     => home_url(),
		'media'      => array_map( static fn( $items ) => (object) $items, $media ),
	);
	wp_add_inline_script( 'frish-admin-panel', 'window.frishPanel = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'frish_panel_assets' );

/**
 * Print the panel.
 */
function frish_panel_page(): void {
	$status   = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	$messages = array(
		'saved' => __( 'השינויים נשמרו ומופיעים באתר.', 'frish-theme' ),
		'error' => __( 'השמירה נכשלה. כדאי לרענן את העמוד ולנסות שוב.', 'frish-theme' ),
	);
	?>
	<div class="wrap frp">
		<h1><?php esc_html_e( 'פריש: לוח ניהול', 'frish-theme' ); ?></h1>
		<?php if ( isset( $messages[ $status ] ) ) : ?>
			<div class="notice notice-<?php echo 'error' === $status ? 'error' : 'success'; ?>"><p><?php echo esc_html( $messages[ $status ] ); ?></p></div>
		<?php endif; ?>
		<form id="frish-panel" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="frish_save_panel">
			<input type="hidden" name="data">
			<?php wp_nonce_field( 'frish_save_panel' ); ?>
			<div data-app><noscript><?php esc_html_e( 'כדי להשתמש בלוח הניהול צריך להפעיל JavaScript בדפדפן.', 'frish-theme' ); ?></noscript></div>
			<div class="frp-bar">
				<button class="button button-primary button-hero"><?php esc_html_e( 'שמירת השינויים', 'frish-theme' ); ?></button>
				<a class="button button-hero" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'צפייה באתר (חלון חדש)', 'frish-theme' ); ?></a>
				<span class="frp-bar__state" role="status" data-state></span>
			</div>
		</form>
	</div>
	<?php
}
