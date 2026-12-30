<?php
/**
 * Image fields on Appearance > Menus, and a note on items that are hidden from visitors.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * The image fields of a top-level item.
 *
 * @return array<string, array{meta: string, label: string}>
 */
function frish_menu_image_fields(): array {
	return array(
		'image' => array(
			'meta'  => FRISH_MENU_IMAGE,
			'label' => __( 'תמונה בתפריט הנפתח (מחשב)', 'frish-theme' ),
		),
		'icon'  => array(
			'meta'  => FRISH_MENU_ICON,
			'label' => __( 'תמונה קטנה בכפתור (נייד)', 'frish-theme' ),
		),
	);
}

/**
 * Print the fields of one menu item.
 *
 * @param int|string $item_id Menu item ID.
 * @param object     $item    Menu item.
 * @param int        $depth   Item depth.
 */
function frish_menu_item_fields( $item_id, $item, $depth ): void {
	$item_id = absint( $item_id );
	if ( frish_menu_item_is_empty( $item ) ) {
		echo '<p class="description description-wide"><strong>' . esc_html__( 'אין מוצרים בקטגוריה הזאת, ולכן היא לא מוצגת לגולשים. היא תופיע לבד כשיהיו בה מוצרים.', 'frish-theme' ) . '</strong></p>';
	}
	if ( 0 !== (int) $depth ) {
		return;
	}
	foreach ( frish_menu_image_fields() as $key => $field ) :
		$image = absint( get_post_meta( $item_id, $field['meta'], true ) );
		?>
		<div class="description description-wide frish-menu-image">
			<span><?php echo esc_html( $field['label'] ); ?></span><br>
			<span data-preview><?php echo $image ? wp_get_attachment_image( $image, array( 60, 60 ) ) : ''; ?></span>
			<input type="hidden" name="frish_menu_<?php echo esc_attr( $key ); ?>[<?php echo absint( $item_id ); ?>]" value="<?php echo $image ? absint( $image ) : ''; ?>">
			<button type="button" class="button" data-pick><?php esc_html_e( 'בחירת תמונה', 'frish-theme' ); ?></button>
			<button type="button" class="button-link" data-clear<?php echo $image ? '' : ' hidden'; ?>><?php esc_html_e( 'הסרה', 'frish-theme' ); ?></button>
		</div>
		<?php
	endforeach;
}
add_action( 'wp_nav_menu_item_custom_fields', 'frish_menu_item_fields', 10, 3 );

/**
 * Save the fields. They are absent when a menu is saved elsewhere, such as in the import.
 *
 * @param int $menu_id Menu ID.
 * @param int $item_id Menu item ID.
 */
function frish_save_menu_item_fields( $menu_id, $item_id ): void {
	if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['update-nav-menu-nonce'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['update-nav-menu-nonce'] ), 'update-nav_menu' ) ) {
		return;
	}
	foreach ( frish_menu_image_fields() as $key => $field ) {
		if ( ! isset( $_POST[ 'frish_menu_' . $key ][ $item_id ] ) ) {
			continue;
		}
		$image = absint( $_POST[ 'frish_menu_' . $key ][ $item_id ] );
		if ( $image ) {
			update_post_meta( $item_id, $field['meta'], $image );
		} else {
			delete_post_meta( $item_id, $field['meta'] );
		}
	}
}
add_action( 'wp_update_nav_menu_item', 'frish_save_menu_item_fields', 10, 2 );

/**
 * Load the media picker on the menu screen only.
 *
 * @param string $hook Admin page.
 */
function frish_menu_admin_assets( string $hook ): void {
	if ( 'nav-menus.php' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	$js = frish_asset( 'js', 'admin-menu' );
	if ( $js ) {
		wp_enqueue_script( 'frish-admin-menu', $js['url'], array( 'media-editor' ), $js['ver'], true );
	}
}
add_action( 'admin_enqueue_scripts', 'frish_menu_admin_assets' );
