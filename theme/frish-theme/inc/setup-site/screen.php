<?php
/**
 * Site setup, once: one button tidies the categories, moves the pages out of Elementor and brings
 * in the menus, and another puts it all back. The whole folder can be deleted afterwards.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// The same tools were first sent as plugins. One that is still active would clash.
if ( function_exists( 'frish_cats_plan' ) || function_exists( 'frish_content_samples' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'ההכנה של האתר נמצאת עכשיו בתוך התבנית. צריך לכבות ולמחוק את התוספים "Frish: סידור קטגוריות" ו-"Frish: עמודי התוכן".', 'frish-theme' ) . '</p></div>';
		}
	);
	return;
}

require __DIR__ . '/categories.php';
require __DIR__ . '/content.php';
require __DIR__ . '/addons.php';
require __DIR__ . '/design.php';

// Option: empty before the setup, then what it found and what was there before the menus.
const FRISH_SETUP = 'frish_setup';

/**
 * Bring in the menus. A new theme inherits the old theme's menus in places with a similar name, so
 * those are taken off first. They are not deleted.
 *
 * @return array{before: array<string, int>, missing: string[]}
 */
function frish_setup_menus(): array {
	$before = get_nav_menu_locations();
	$ours   = array_column( (array) wp_json_file_decode( FRISH_DIR . '/inc/data/menus.json', array( 'associative' => true ) ), 'name' );
	$keep   = array_filter(
		$before,
		static function ( $id ) use ( $ours ): bool {
			$menu = wp_get_nav_menu_object( $id );
			return $menu && array_filter( $ours, static fn( $name ) => str_starts_with( $menu->name, $name ) );
		}
	);
	set_theme_mod( 'nav_menu_locations', $keep );
	return array(
		'before'  => $before,
		'missing' => frish_import_menus(),
	);
}

/**
 * Address of one step.
 *
 * @param string $step Step name.
 */
function frish_setup_url( string $step ): string {
	return wp_nonce_url( admin_url( 'admin-post.php?action=frish_setup&step=' . $step ), 'frish_setup_' . $step );
}

/**
 * Run a step. Products are filed in batches, each in a request of its own that leads to the next.
 */
function frish_setup_run(): void {
	$step = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : '';
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'frish-theme' ), 403 );
	}
	check_admin_referer( 'frish_setup_' . $step );
	wc_set_time_limit( 0 );
	$state = get_option( FRISH_SETUP );
	$next  = admin_url( 'admin.php?page=frish-setup' );
	if ( 'start' === $step && ! $state ) {
		frish_cats_backup();
		frish_cats_build_tree();
		if ( ! get_option( FRISH_CONTENT_BACKUP ) ) {
			frish_content_convert();
		}
		$next = frish_setup_url( 'products' );
	} elseif ( 'products' === $step && ! $state ) {
		$changes = frish_cats_changes()['change'];
		frish_cats_assign( array_map( static fn( $change ) => $change['to'], array_slice( $changes, 0, FRISH_CATS_BATCH, true ) ) );
		if ( count( $changes ) > FRISH_CATS_BATCH ) {
			$next = frish_setup_url( 'products' );
		} else {
			update_option( FRISH_CATEGORY_REDIRECTS, frish_cats_plan()['merge'] );
			frish_cats_finish();
			update_option( FRISH_SETUP, frish_setup_menus(), false );
		}
	} elseif ( 'undo' === $step && 'finished' !== $state ) {
		frish_cats_undo();
		frish_content_undo();
		if ( is_array( $state ) ) {
			set_theme_mod( 'nav_menu_locations', $state['before'] );
		}
		delete_option( FRISH_SETUP );
	} elseif ( 'finish' === $step && $state ) {
		foreach ( frish_cats_leftovers() as $term ) {
			// A category that got a product in the meantime is left alone.
			if ( ! get_objects_in_term( $term->term_id, 'product_cat' ) ) {
				wp_delete_term( $term->term_id, 'product_cat' );
			}
		}
		delete_option( FRISH_CATS_BACKUP );
		delete_option( FRISH_CONTENT_BACKUP );
		update_option( FRISH_SETUP, 'finished', false );
		frish_cats_finish();
	}
	wp_safe_redirect( html_entity_decode( $next ) );
	exit;
}
add_action( 'admin_post_frish_setup', 'frish_setup_run' );

/**
 * Add the screen under the control panel.
 */
function frish_setup_menu(): void {
	// After the end the screen is shown once more, to say so.
	$open = isset( $_GET['page'] ) && 'frish-setup' === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	if ( $open || 'finished' !== get_option( FRISH_SETUP ) ) {
		add_submenu_page( 'frish', __( 'הכנת האתר', 'frish-theme' ), __( 'הכנת האתר', 'frish-theme' ), 'manage_options', 'frish-setup', 'frish_setup_page' );
	}
}
add_action( 'admin_menu', 'frish_setup_menu' );

/**
 * Lead to the screen from everywhere in the admin until the site is ready.
 */
function frish_setup_notice(): void {
	if ( get_option( FRISH_SETUP ) || ! current_user_can( 'manage_options' ) || str_ends_with( get_current_screen()->id, 'frish-setup' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p>%s <a class="button button-primary" href="%s">%s</a></p></div>',
		esc_html__( 'התבנית של פריש פעילה. נשאר להכין את האתר בלחיצה אחת.', 'frish-theme' ),
		esc_url( admin_url( 'admin.php?page=frish-setup' ) ),
		esc_html__( 'להכנת האתר', 'frish-theme' )
	);
}
add_action( 'admin_notices', 'frish_setup_notice' );

/**
 * Print a button that runs a step after a question, and then says that it is working.
 *
 * @param string $step     Step name.
 * @param string $label    Button text.
 * @param string $question Question before it runs.
 * @param string $kind     CSS class of the button.
 */
function frish_setup_button( string $step, string $label, string $question, string $kind = '' ): void {
	printf(
		'<a class="button button-hero %s" href="%s" onclick="if ( ! confirm( this.dataset.ask ) ) { return false; } this.textContent = this.dataset.wait; this.style.pointerEvents = \'none\';" data-ask="%s" data-wait="%s">%s</a> ',
		esc_attr( $kind ),
		esc_url( frish_setup_url( $step ) ),
		esc_attr( $question ),
		esc_attr__( 'עובד… לא לסגור את העמוד', 'frish-theme' ),
		esc_html( $label )
	);
}

/**
 * Print a list inside a fold.
 *
 * @param string             $title Heading.
 * @param array<int, string> $items Text by post ID.
 */
function frish_setup_list( string $title, array $items ): void {
	if ( ! $items ) {
		return;
	}
	echo '<details><summary><strong>' . esc_html( $title . ' (' . count( $items ) . ')' ) . '</strong></summary><ul class="ul-disc">';
	foreach ( $items as $id => $text ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( (string) get_edit_post_link( $id ) ), esc_html( $text ) );
	}
	echo '</ul></details>';
}

/**
 * Print the screen.
 */
function frish_setup_page(): void {
	$state = get_option( FRISH_SETUP );
	echo '<div class="wrap"><h1>' . esc_html__( 'הכנת האתר', 'frish-theme' ) . '</h1>';
	if ( 'finished' === $state ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'הכול מוכן, והקטגוריות הישנות נמחקו.', 'frish-theme' ) . '</p></div></div>';
		return;
	}
	if ( $state ) {
		$draft = get_page_by_path( 'accessibility-statement' );
		echo '<div class="notice notice-success inline"><p>' . esc_html__( 'האתר מוכן: הקטגוריות סודרו, העמודים הועברו והתפריטים יובאו.', 'frish-theme' ) . '</p></div>';
		if ( $state['missing'] ) {
			/* translators: %s: list of menu item names. */
			echo '<p>' . esc_html( sprintf( __( 'פריטי תפריט שלא נמצא להם עמוד או קטגוריה: %s', 'frish-theme' ), implode( ', ', $state['missing'] ) ) ) . '</p>';
		}
		if ( $draft && 'draft' === $draft->post_status ) {
			printf( '<p>%s <a href="%s">%s</a></p>', esc_html__( 'נשאר להשלים את המקומות שבסוגריים מרובעים ולפרסם:', 'frish-theme' ), esc_url( (string) get_edit_post_link( $draft->ID ) ), esc_html__( 'הצהרת נגישות', 'frish-theme' ) );
		}
		echo '<p><a class="button button-primary button-hero" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'צפייה באתר (חלון חדש)', 'frish-theme' ) . '</a> ';
		frish_setup_button( 'undo', __( 'ביטול והחזרת המצב הקודם', 'frish-theme' ), __( 'להחזיר את הקטגוריות, העמודים והתפריטים למצב הקודם? שינויים שנעשו בהם מאז ההכנה יאבדו.', 'frish-theme' ) );
		echo '</p><hr><p>' . esc_html__( 'רק אחרי שבדקתם שהכול תקין: מחיקת הקטגוריות הישנות הריקות. אחרי זה אי אפשר לבטל.', 'frish-theme' ) . '</p><p>';
		frish_setup_button( 'finish', __( 'סיום ומחיקת הקטגוריות הישנות', 'frish-theme' ), __( 'לסיים ולמחוק את הקטגוריות הישנות? אחרי זה אי אפשר לבטל.', 'frish-theme' ), 'button-link-delete' );
		echo '</p></div>';
		return;
	}

	$terms   = frish_cats_terms();
	$changes = frish_cats_changes();
	$names   = array_column( frish_cats_plan()['tree'], 'name', 'slug' );
	$name_of = static fn( $slug ) => $names[ $slug ] ?? ( isset( $terms[ $slug ] ) ? $terms[ $slug ]->name : $slug );
	$rows    = array_map( static fn( $change ) => $change['name'] . ': ' . implode( ', ', array_map( $name_of, $change['from'] ) ) . ' ← ' . implode( ', ', array_map( $name_of, $change['to'] ) ), $changes['change'] );
	?>
	<p><?php esc_html_e( 'לחיצה אחת עושה הכול, ואפשר לבטל הכול בלחיצה אחת. לפני כן צריך גיבוי של האתר.', 'frish-theme' ); ?></p>
	<ul class="ul-disc">
		<li><?php esc_html_e( 'סידור הקטגוריות ושיוך המוצרים, עם הפניה מהכתובות הישנות.', 'frish-theme' ); ?></li>
		<li><?php esc_html_e( 'העברת העמודים אודות, יצירת קשר ובלוג מ-Elementor, וטיוטה להצהרת נגישות.', 'frish-theme' ); ?></li>
		<li><?php esc_html_e( 'ייבוא התפריטים.', 'frish-theme' ); ?></li>
	</ul>
	<p><?php frish_setup_button( 'start', __( 'הכנת האתר', 'frish-theme' ), __( 'יש גיבוי? להתחיל?', 'frish-theme' ), 'button-primary' ); ?></p>
	<h2><?php esc_html_e( 'מה ישתנה', 'frish-theme' ); ?></h2>
	<?php
	frish_setup_list( __( 'מוצרים שעוברים קטגוריה', 'frish-theme' ), $rows );
	frish_setup_list( __( 'מוצרים חדשים, שנשארים בקטגוריה שלהם', 'frish-theme' ), $changes['unknown'] );
	frish_setup_list( __( 'מוצרים בלי קטגוריה, שלא משתנים', 'frish-theme' ), $changes['none'] );
	frish_setup_list( __( 'תוכן לדוגמה שעובר לטיוטה', 'frish-theme' ), array_column( frish_content_samples(), 'post_title', 'ID' ) );
	echo '</div>';
}
