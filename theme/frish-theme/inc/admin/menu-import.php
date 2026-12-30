<?php
/**
 * Import of the site's menus from the former Elementor header, on Appearance > Menus.
 * A location that already has a menu is not touched.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu locations that have no menu yet.
 *
 * @return string[]
 */
function frish_missing_menus(): array {
	$locations = get_nav_menu_locations();
	return array_values( array_filter( array_keys( get_registered_nav_menus() ), static fn( $key ) => empty( $locations[ $key ] ) || ! wp_get_nav_menu_object( $locations[ $key ] ) ) );
}

/**
 * Menu item fields for one definition, or null when its target does not exist on this site.
 *
 * @param array<string, mixed> $item Definition from menus.json.
 * @return array<string, mixed>|null
 */
function frish_import_target( array $item ): ?array {
	if ( 'title' === $item['type'] ) {
		return array(
			'menu-item-type' => 'custom',
			'menu-item-url'  => '#',
		);
	}
	if ( 'page' === $item['type'] ) {
		$page = get_page_by_path( $item['path'] );
		return $page && 'publish' === $page->post_status ? array(
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $page->ID,
		) : null;
	}
	$term = taxonomy_exists( $item['type'] ) ? get_term_by( 'slug', $item['slug'], $item['type'] ) : false;
	return $term ? array(
		'menu-item-type'      => 'taxonomy',
		'menu-item-object'    => $item['type'],
		'menu-item-object-id' => $term->term_id,
	) : null;
}

/**
 * Add items to a menu, with everything below them.
 *
 * @param int                              $menu_id   Menu.
 * @param array<int, array<string, mixed>> $items     Definitions.
 * @param int                              $parent_id Parent menu item.
 * @return string[] Names that were left out because their target is missing.
 */
function frish_import_items( int $menu_id, array $items, int $parent_id = 0 ): array {
	$missing = array();
	foreach ( $items as $item ) {
		$target = frish_import_target( $item );
		if ( ! $target ) {
			$missing[] = $item['title'];
			continue;
		}
		$id = wp_update_nav_menu_item(
			$menu_id,
			0,
			$target + array(
				'menu-item-title'     => wp_slash( $item['title'] ),
				'menu-item-parent-id' => $parent_id,
				'menu-item-status'    => 'publish',
			)
		);
		if ( is_wp_error( $id ) ) {
			$missing[] = $item['title'];
			continue;
		}
		foreach ( array(
			'image' => FRISH_MENU_IMAGE,
			'icon'  => FRISH_MENU_ICON,
		) as $key => $meta ) {
			$image = empty( $item[ $key ] ) ? 0 : attachment_url_to_postid( wp_get_upload_dir()['baseurl'] . '/' . $item[ $key ] );
			if ( $image ) {
				update_post_meta( $id, $meta, $image );
			}
		}
		$missing = array_merge( $missing, frish_import_items( $menu_id, $item['children'], $id ) );
	}
	return $missing;
}

/**
 * Create the menus of the locations that have none.
 *
 * @return string[] Names of items that were left out.
 */
function frish_import_menus(): array {
	$menus     = (array) wp_json_file_decode( FRISH_DIR . '/inc/data/menus.json', array( 'associative' => true ) );
	$locations = get_nav_menu_locations();
	$missing   = array();
	foreach ( frish_missing_menus() as $location ) {
		if ( empty( $menus[ $location ] ) ) {
			continue;
		}
		$name    = $menus[ $location ]['name'];
		$menu_id = wp_create_nav_menu( wp_get_nav_menu_object( $name ) ? $name . ' ' . wp_date( 'j.n.Y H:i:s' ) : $name );
		if ( is_wp_error( $menu_id ) ) {
			$missing[] = $name;
			continue;
		}
		$missing                = array_merge( $missing, frish_import_items( $menu_id, $menus[ $location ]['items'] ) );
		$locations[ $location ] = $menu_id;
	}
	set_theme_mod( 'nav_menu_locations', $locations );
	return $missing;
}

/**
 * Handle the import button.
 */
function frish_import_menus_action(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'frish-theme' ), 403 );
	}
	check_admin_referer( 'frish_import_menus' );
	set_transient( 'frish_import_' . get_current_user_id(), frish_import_menus(), MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'nav-menus.php' ) );
	exit;
}
add_action( 'admin_post_frish_import_menus', 'frish_import_menus_action' );

/**
 * Offer the import on the menu screen, and report its result.
 */
function frish_import_menus_notice(): void {
	if ( 'nav-menus' !== get_current_screen()->id || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$key     = 'frish_import_' . get_current_user_id();
	$missing = get_transient( $key );
	if ( is_array( $missing ) ) {
		delete_transient( $key );
		echo '<div class="notice notice-success"><p>' . esc_html__( 'התפריטים יובאו.', 'frish-theme' );
		if ( $missing ) {
			/* translators: %s: list of menu item names. */
			echo ' ' . esc_html( sprintf( __( 'פריטים שלא נמצא להם עמוד או קטגוריה: %s', 'frish-theme' ), implode( ', ', $missing ) ) );
		}
		echo '</p></div>';
	}
	if ( frish_missing_menus() ) :
		?>
		<div class="notice notice-info">
			<p><?php esc_html_e( 'לחלק מאזורי התפריט באתר אין עדיין תפריט. אפשר לייבא את התפריטים של פריש. תפריט קיים לא משתנה.', 'frish-theme' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="frish_import_menus">
				<?php wp_nonce_field( 'frish_import_menus' ); ?>
				<p><button class="button button-primary"><?php esc_html_e( 'ייבוא התפריטים', 'frish-theme' ); ?></button></p>
			</form>
		</div>
		<?php
	endif;
}
add_action( 'admin_notices', 'frish_import_menus_notice' );
