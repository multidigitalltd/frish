<?php
/**
 * Plugin Name: Frish: סידור קטגוריות
 * Description: כלי חד-פעמי שמסדר את עץ הקטגוריות ומשייך את המוצרים, עם תצוגה מקדימה, גיבוי וביטול. אפשר למחוק אותו בסיום.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Author: Multi Digital
 * Text Domain: frish-categories
 *
 * @package FrishCategories
 */

defined( 'ABSPATH' ) || exit;

const FRISH_CATS_BACKUP = 'frish_categories_backup';
const FRISH_CATS_BATCH  = 250;

// The theme has the same file, so the redirects stay after this tool is deleted. While the tool is
// being activated, the theme is already loaded.
if ( ! function_exists( 'frish_redirect_category' ) ) {
	require __DIR__ . '/redirects.php';
}

/**
 * The target tree, the merges and the categories of every product.
 *
 * @return array{tree: array<int, array{slug: string, name: string, parent: string}>, merge: array<string, string>, products: array<int, array{0: string, 1: string[]}>}
 */
function frish_cats_plan(): array {
	static $plan = null;
	$plan      ??= (array) wp_json_file_decode( __DIR__ . '/categories.json', array( 'associative' => true ) );
	return $plan;
}

/**
 * Every product category of the site, by slug as people read it.
 *
 * @return array<string, WP_Term>
 */
function frish_cats_terms(): array {
	$terms = array();
	foreach ( get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	) as $term ) {
		$terms[ urldecode( $term->slug ) ] = $term;
	}
	return $terms;
}

/**
 * Category slugs of every product, those without a category included.
 *
 * @return array<int, array{key: string, name: string, cats: string[]}>
 */
function frish_cats_products(): array {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- One read of all the products, by an admin tool.
	$rows = $wpdb->get_results(
		"SELECT p.ID, p.post_name, p.post_title, t.slug FROM {$wpdb->posts} p
		LEFT JOIN ( SELECT r.object_id, s.slug FROM {$wpdb->term_relationships} r
			INNER JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy = 'product_cat'
			INNER JOIN {$wpdb->terms} s ON s.term_id = x.term_id ) t ON t.object_id = p.ID
		WHERE p.post_type = 'product' AND p.post_status NOT IN ( 'trash', 'auto-draft' ) ORDER BY p.ID"
	);
	// phpcs:enable
	$products = array();
	foreach ( $rows as $row ) {
		$products[ (int) $row->ID ] ??= array(
			'key'  => urldecode( $row->post_name ),
			'name' => $row->post_title,
			'cats' => array(),
		);
		if ( null !== $row->slug ) {
			$products[ (int) $row->ID ]['cats'][] = urldecode( $row->slug );
		}
	}
	return $products;
}

/**
 * What changes for each product. A product that is not in the plan, because it was added later,
 * keeps its categories, and those that are merged are replaced by the one that takes their place.
 *
 * @return array{change: array<int, array{name: string, from: string[], to: string[]}>, unknown: array<int, string>, none: array<int, string>}
 */
function frish_cats_changes(): array {
	$plan   = frish_cats_plan();
	$result = array(
		'change'  => array(),
		'unknown' => array(),
		'none'    => array(),
	);
	foreach ( frish_cats_products() as $id => $product ) {
		$from  = $product['cats'];
		$entry = $plan['products'][ $id ] ?? null;
		if ( $entry && $entry[0] === $product['key'] ) {
			$to = $entry[1];
		} else {
			$to = array_values( array_unique( array_filter( array_map( static fn( $slug ) => $plan['merge'][ $slug ] ?? $slug, $from ) ) ) );
			if ( $to ) {
				$result['unknown'][ $id ] = $product['name'];
			} else {
				$result['none'][ $id ] = $product['name'];
				continue;
			}
		}
		sort( $from );
		$sorted = $to;
		sort( $sorted );
		if ( $from !== $sorted ) {
			$result['change'][ $id ] = array(
				'name' => $product['name'],
				'from' => $from,
				'to'   => $to,
			);
		}
	}
	return $result;
}

/**
 * Keep the present state, once. A second run does not replace it.
 */
function frish_cats_backup(): void {
	if ( get_option( FRISH_CATS_BACKUP ) ) {
		return;
	}
	$terms = array();
	foreach ( frish_cats_terms() as $slug => $term ) {
		$terms[ $slug ] = array( $term->term_id, $term->name, $term->parent );
	}
	add_option(
		FRISH_CATS_BACKUP,
		array(
			'terms'    => $terms,
			'products' => array_map( static fn( $product ) => $product['cats'], frish_cats_products() ),
		),
		'',
		false
	);
}

/**
 * Create, rename and move categories to match the target tree. Nothing is deleted.
 */
function frish_cats_build_tree(): void {
	$terms = frish_cats_terms();
	foreach ( frish_cats_plan()['tree'] as $node ) {
		$parent = '' === $node['parent'] ? 0 : $terms[ $node['parent'] ]->term_id;
		$term   = $terms[ $node['slug'] ] ?? null;
		$args   = array(
			'name'   => wp_slash( $node['name'] ),
			'slug'   => $node['slug'],
			'parent' => $parent,
		);
		if ( ! $term ) {
			$done = wp_insert_term( $args['name'], 'product_cat', $args );
		} elseif ( $parent !== $term->parent || html_entity_decode( $term->name ) !== $node['name'] ) {
			$done = wp_update_term( $term->term_id, 'product_cat', $args );
		} else {
			continue;
		}
		if ( is_wp_error( $done ) ) {
			wp_die( esc_html( $node['name'] . ': ' . $done->get_error_message() ) );
		}
		$terms[ $node['slug'] ] = get_term( $done['term_id'], 'product_cat' );
	}
}

/**
 * Set the categories of products, by slug.
 *
 * @param array<int, string[]> $products Slugs by product ID.
 */
function frish_cats_assign( array $products ): void {
	$terms = frish_cats_terms();
	wp_defer_term_counting( true );
	foreach ( $products as $id => $slugs ) {
		$ids = array();
		foreach ( $slugs as $slug ) {
			if ( isset( $terms[ $slug ] ) ) {
				$ids[] = $terms[ $slug ]->term_id;
			}
		}
		wp_set_object_terms( $id, $ids, 'product_cat' );
	}
	wp_defer_term_counting( false );
}

/**
 * Count the products of every category again, and clear what was cached.
 */
function frish_cats_finish(): void {
	$parents = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'fields'     => 'id=>parent',
		)
	);
	wp_update_term_count_now( array_map( static fn( $term ) => $term->term_taxonomy_id, frish_cats_terms() ), 'product_cat' );
	_wc_term_recount( $parents, get_taxonomy( 'product_cat' ), true, false );
	delete_option( 'product_cat_children' );
	wc_delete_product_transients();
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own action.
}

/**
 * Old categories that are merged and still exist.
 *
 * @return array<string, WP_Term>
 */
function frish_cats_leftovers(): array {
	return array_intersect_key( frish_cats_terms(), frish_cats_plan()['merge'] );
}

/**
 * Put everything back as it was before the first run.
 */
function frish_cats_undo(): void {
	$backup = get_option( FRISH_CATS_BACKUP );
	if ( ! $backup ) {
		return;
	}
	foreach ( $backup['terms'] as $slug => list( $id, $name, $parent ) ) {
		$term = get_term( $id, 'product_cat' );
		if ( $term instanceof WP_Term && ( $term->name !== $name || $term->parent !== $parent ) ) {
			wp_update_term(
				$id,
				'product_cat',
				array(
					'name'   => wp_slash( $name ),
					'slug'   => $slug,
					'parent' => $parent,
				)
			);
		}
	}
	frish_cats_assign( $backup['products'] );
	foreach ( frish_cats_plan()['tree'] as $node ) {
		$term = isset( $backup['terms'][ $node['slug'] ] ) ? false : get_term_by( 'slug', $node['slug'], 'product_cat' );
		if ( $term ) {
			wp_delete_term( $term->term_id, 'product_cat' );
		}
	}
	delete_option( FRISH_CATEGORY_REDIRECTS );
	delete_option( FRISH_CATS_BACKUP );
	frish_cats_finish();
}

/**
 * Address of one step of the tool.
 *
 * @param string $step Step name.
 */
function frish_cats_url( string $step ): string {
	return wp_nonce_url( admin_url( 'admin-post.php?action=frish_cats&step=' . $step ), 'frish_cats_' . $step );
}

/**
 * Run a step. Products are changed in batches, each in a request of its own.
 */
function frish_cats_run(): void {
	$step = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : '';
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'frish-categories' ), 403 );
	}
	check_admin_referer( 'frish_cats_' . $step );
	wc_set_time_limit( 0 );
	$next = '';
	if ( 'start' === $step ) {
		frish_cats_backup();
		frish_cats_build_tree();
		$next = frish_cats_url( 'products' );
	} elseif ( 'products' === $step ) {
		$changes = frish_cats_changes()['change'];
		frish_cats_assign( array_map( static fn( $change ) => $change['to'], array_slice( $changes, 0, FRISH_CATS_BATCH, true ) ) );
		if ( count( $changes ) > FRISH_CATS_BATCH ) {
			$next = frish_cats_url( 'products' );
		} else {
			update_option( FRISH_CATEGORY_REDIRECTS, frish_cats_plan()['merge'] );
			frish_cats_finish();
		}
	} elseif ( 'undo' === $step ) {
		frish_cats_undo();
	} elseif ( 'delete' === $step ) {
		foreach ( frish_cats_leftovers() as $term ) {
			// A category that got a product in the meantime is left alone.
			if ( ! get_objects_in_term( $term->term_id, 'product_cat' ) ) {
				wp_delete_term( $term->term_id, 'product_cat' );
			}
		}
		delete_option( FRISH_CATS_BACKUP );
		frish_cats_finish();
	}
	wp_safe_redirect( html_entity_decode( $next ? $next : admin_url( 'tools.php?page=frish-categories&done=' . $step ) ) );
	exit;
}
add_action( 'admin_post_frish_cats', 'frish_cats_run' );

/**
 * Add the screen under Tools.
 */
function frish_cats_menu(): void {
	add_management_page( __( 'סידור קטגוריות', 'frish-categories' ), __( 'סידור קטגוריות', 'frish-categories' ), 'manage_woocommerce', 'frish-categories', 'frish_cats_page' );
}
add_action( 'admin_menu', 'frish_cats_menu' );

/**
 * Print a button that runs a step after a question.
 *
 * @param string $step     Step name.
 * @param string $label    Button text.
 * @param string $question Question before it runs.
 * @param string $kind     CSS class of the button.
 */
function frish_cats_button( string $step, string $label, string $question, string $kind = '' ): void {
	printf( '<a class="button %s" href="%s" onclick="return confirm( this.dataset.ask )" data-ask="%s">%s</a> ', esc_attr( $kind ), esc_url( frish_cats_url( $step ) ), esc_attr( $question ), esc_html( $label ) );
}

/**
 * Print a list of products inside a fold.
 *
 * @param string             $title Heading.
 * @param array<int, string> $items Text by product ID.
 */
function frish_cats_list( string $title, array $items ): void {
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
 * Print the screen: what will change, and the steps.
 */
function frish_cats_page(): void {
	$plan      = frish_cats_plan();
	$terms     = frish_cats_terms();
	$changes   = frish_cats_changes();
	$backup    = (bool) get_option( FRISH_CATS_BACKUP );
	$leftovers = frish_cats_leftovers();
	$new       = array_filter( $plan['tree'], static fn( $node ) => ! isset( $terms[ $node['slug'] ] ) );
	$names     = array_column( $plan['tree'], 'name', 'slug' );
	$name_of   = static fn( $slug ) => $names[ $slug ] ?? ( isset( $terms[ $slug ] ) ? $terms[ $slug ]->name : $slug );
	$rows      = array_map( static fn( $change ) => $change['name'] . ': ' . implode( ', ', array_map( $name_of, $change['from'] ) ) . ' ← ' . implode( ', ', array_map( $name_of, $change['to'] ) ), $changes['change'] );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'סידור קטגוריות', 'frish-categories' ); ?></h1>
		<?php if ( isset( $_GET['done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'הפעולה הסתיימה.', 'frish-categories' ); ?></p></div>
		<?php endif; ?>
		<p>
			<?php
			/* translators: 1: number of products, 2: number of new categories, 3: number of old categories. */
			echo esc_html( sprintf( __( 'מוצרים שישתנו: %1$d. קטגוריות חדשות: %2$d. קטגוריות ישנות שמתאחדות: %3$d.', 'frish-categories' ), count( $rows ), count( $new ), count( $leftovers ) ) );
			?>
		</p>
		<?php
		frish_cats_list( __( 'שינויים במוצרים', 'frish-categories' ), $rows );
		frish_cats_list( __( 'מוצרים שלא היו ברשימה, למשל חדשים. נשארים בקטגוריה שלהם או במאוחדת', 'frish-categories' ), $changes['unknown'] );
		frish_cats_list( __( 'מוצרים בלי קטגוריה. לא משתנים', 'frish-categories' ), $changes['none'] );
		?>
		<h2><?php esc_html_e( 'שלבים', 'frish-categories' ); ?></h2>
		<p><?php esc_html_e( 'לפני הכול: גיבוי מלא של האתר. "סידור" לא מוחק קטגוריות, ואפשר לבטל אותו. אחרי מחיקת הקטגוריות הישנות אי אפשר לבטל.', 'frish-categories' ); ?></p>
		<p>
			<?php
			if ( $rows || $new ) {
				frish_cats_button( 'start', __( '1. סידור הקטגוריות והמוצרים', 'frish-categories' ), __( 'לסדר עכשיו את הקטגוריות והמוצרים?', 'frish-categories' ), 'button-primary' );
			}
			if ( $backup ) {
				frish_cats_button( 'undo', __( 'ביטול והחזרת המצב הקודם', 'frish-categories' ), __( 'להחזיר את כל הקטגוריות והשיוכים למצב שלפני הסידור?', 'frish-categories' ) );
			}
			if ( $backup && ! $rows && ! $new && $leftovers ) {
				frish_cats_button( 'delete', __( '2. מחיקת הקטגוריות הישנות הריקות', 'frish-categories' ), __( 'למחוק את הקטגוריות הישנות? אחרי זה אי אפשר לבטל.', 'frish-categories' ), 'button-link-delete' );
			}
			?>
		</p>
	</div>
	<?php
}
