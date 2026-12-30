<?php
/**
 * The menus, all built from WordPress menus (Appearance > Menus).
 *
 * In the main menu, the second level is a column with a title and the third level is its links.
 * A top-level item has two images: the picture on the card of its panel (desktop) and a small
 * one on its button (mobile). One set of markup serves both.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

const FRISH_MENU_IMAGE = '_frish_image';
const FRISH_MENU_ICON  = '_frish_icon';

/**
 * Whether a menu item leads to a category or a brand that has no products, itself or below it.
 *
 * @param object $item Menu item.
 */
function frish_menu_item_is_empty( object $item ): bool {
	if ( 'taxonomy' !== $item->type || ! in_array( $item->object, array( 'product_cat', 'product_brand' ), true ) ) {
		return false;
	}
	$term = get_term( (int) $item->object_id, $item->object );
	if ( ! $term instanceof WP_Term ) {
		return true;
	}
	if ( function_exists( 'frish_term_has_products' ) && ! frish_term_has_products( $term ) ) {
		return true;
	}
	// WooCommerce keeps the number of visible products, with those of the subcategories.
	$count = get_term_meta( $term->term_id, 'product_count_' . $item->object, true );
	return 0 === (int) ( '' === $count ? $term->count : $count );
}

/**
 * Whether a menu item is a title without a link: a custom link whose address is only "#".
 *
 * @param object $item Menu item.
 */
function frish_menu_item_is_title( object $item ): bool {
	return in_array( trim( (string) $item->url ), array( '', '#' ), true );
}

/**
 * Items of a menu location, each with its own children in ->children. Empty categories, and
 * titles that are left without links, are not included. They return by themselves.
 *
 * @param string $location Menu location.
 * @return array<int, object>
 */
function frish_menu_tree( string $location ): array {
	$locations = get_nav_menu_locations();
	$items     = empty( $locations[ $location ] ) ? array() : wp_get_nav_menu_items( $locations[ $location ] );
	$by_parent = array();
	$images    = array();
	foreach ( $items ? $items : array() as $item ) {
		$by_parent[ (int) $item->menu_item_parent ][] = $item;

		$images[] = absint( get_post_meta( $item->ID, FRISH_MENU_IMAGE, true ) );
		$images[] = absint( get_post_meta( $item->ID, FRISH_MENU_ICON, true ) );
	}
	// Load all the images in one query instead of two per image.
	_prime_post_caches( array_filter( $images ), false );
	$build = static function ( int $parent_id ) use ( &$build, $by_parent ): array {
		$branch = array();
		foreach ( $by_parent[ $parent_id ] ?? array() as $item ) {
			$item->children = $build( (int) $item->ID );
			if ( ! $item->children && ( frish_menu_item_is_title( $item ) || frish_menu_item_is_empty( $item ) ) ) {
				continue;
			}
			$branch[] = $item;
		}
		return $branch;
	};
	return $build( 0 );
}

/**
 * Print a menu. The markup is kept ready for all the pages, so the link of the current page is
 * marked afterwards.
 *
 * @param string   $location Menu location.
 * @param callable $printer  Function that prints it.
 */
function frish_print_menu( string $location, callable $printer ): void {
	$html    = frish_cached( 'menu_' . $location, $printer );
	$queried = get_queried_object();
	$current = '';
	if ( $queried instanceof WP_Term ) {
		$current = 'taxonomy-' . $queried->term_id;
	} elseif ( $queried instanceof WP_Post ) {
		$current = 'post_type-' . $queried->ID;
	}
	$html = '' === $current ? $html : str_replace( ' data-is="' . $current . '"', ' aria-current="page"', $html );
	echo preg_replace( '/ data-is="[a-z_]+-\d+"/', '', $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is printed.
}

/**
 * Print the link of a menu item. A title without a link is printed as text.
 *
 * @param object $item       Menu item.
 * @param string $class_name CSS class.
 * @param string $text       Text instead of the item's name.
 */
function frish_menu_link( object $item, string $class_name, string $text = '' ): void {
	$text = '' === $text ? $item->title : $text;
	if ( frish_menu_item_is_title( $item ) ) {
		printf( '<span class="%s">%s</span>', esc_attr( $class_name ), esc_html( $text ) );
		return;
	}
	printf(
		'<a class="%s" href="%s"%s%s>%s</a>',
		esc_attr( $class_name ),
		esc_url( $item->url ),
		in_array( $item->type, array( 'taxonomy', 'post_type' ), true ) ? ' data-is="' . esc_attr( $item->type ) . '-' . absint( $item->object_id ) . '"' : '',
		'_blank' === $item->target ? ' target="_blank" rel="noopener"' : '',
		esc_html( $text )
	);
}

/**
 * Print the button that opens a submenu. On mobile it shows the item's name and stands in for
 * its link, which moves into the submenu.
 *
 * @param object $item       Menu item.
 * @param string $class_name CSS class.
 */
function frish_menu_toggle( object $item, string $class_name ): void {
	printf(
		'<button type="button" class="%s" aria-expanded="false" aria-controls="sub-%d" data-nav-toggle><span class="screen-reader-text">%s</span><span class="nav-label">%s</span>',
		esc_attr( $class_name ),
		absint( $item->ID ),
		esc_html__( 'תת תפריט:', 'frish-theme' ),
		esc_html( $item->title )
	);
	frish_icon( 'arrow', 18 );
	frish_menu_icon( $item );
	echo '</button>';
}

/**
 * Print the small image of a top-level item, seen on mobile.
 *
 * @param object $item Menu item.
 */
function frish_menu_icon( object $item ): void {
	$image = absint( get_post_meta( $item->ID, FRISH_MENU_ICON, true ) );
	if ( $image ) {
		echo wp_get_attachment_image(
			$image,
			'full',
			false,
			array(
				'class'   => 'nav-top__icon',
				'alt'     => '',
				'loading' => 'lazy',
			)
		);
	}
}

/**
 * Print the link to everything in an item, at the head of its submenu on mobile.
 *
 * @param object $item Menu item.
 * @param string $tag  Wrapping tag, li or p.
 */
function frish_menu_all( object $item, string $tag ): void {
	if ( frish_menu_item_is_title( $item ) ) {
		return;
	}
	$tag = 'li' === $tag ? 'li' : 'p';
	/* translators: %s: category name. */
	$text = sprintf( __( 'הכול ב%s', 'frish-theme' ), $item->title );
	echo '<' . $tag . ' class="nav-all">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of two constants.
	frish_menu_link( $item, 'nav-link', $text );
	echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of two constants.
}

/**
 * Print the panel of a top-level item: columns of links and the picture card.
 *
 * @param object $item Top-level item.
 */
function frish_menu_panel( object $item ): void {
	$image = absint( get_post_meta( $item->ID, FRISH_MENU_IMAGE, true ) );
	?>
	<div class="nav-panel" id="sub-<?php echo absint( $item->ID ); ?>">
		<div class="nav-panel__inner">
			<?php frish_menu_all( $item, 'p' ); ?>
			<ul class="nav-cols">
				<?php foreach ( $item->children as $column ) : ?>
					<li class="nav-col">
						<?php
						if ( $column->children ) :
							frish_menu_link( $column, 'nav-col__title' );
							frish_menu_toggle( $column, 'nav-col__toggle' );
							?>
							<ul class="nav-col__list" id="sub-<?php echo absint( $column->ID ); ?>">
								<?php
								frish_menu_all( $column, 'li' );
								foreach ( $column->children as $child ) {
									echo '<li>';
									frish_menu_link( $child, 'nav-link' );
									echo '</li>';
								}
								?>
							</ul>
							<?php
						else :
							frish_menu_link( $column, 'nav-col__title nav-col__title--only' );
						endif;
						?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $image ) : ?>
				<a class="nav-card" href="<?php echo esc_url( $item->url ); ?>" tabindex="-1" aria-hidden="true">
					<?php
					echo wp_get_attachment_image(
						$image,
						'medium',
						false,
						array(
							'class'   => 'nav-card__image',
							'alt'     => '',
							'sizes'   => '180px',
							'loading' => 'lazy',
						)
					);
					?>
					<span class="nav-card__title"><?php echo esc_html( $item->title ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Print the main menu.
 */
function frish_primary_menu(): void {
	$items = frish_menu_tree( 'primary' );
	if ( ! $items ) {
		return;
	}
	?>
	<nav class="site-nav" id="site-nav" aria-label="<?php esc_attr_e( 'תפריט ראשי', 'frish-theme' ); ?>">
		<button class="site-nav__close" type="button" data-nav-close><?php frish_icon( 'close', 24 ); ?><span class="screen-reader-text"><?php esc_html_e( 'סגירת התפריט', 'frish-theme' ); ?></span></button>
		<ul class="nav-top">
			<?php foreach ( $items as $item ) : ?>
				<li class="nav-top__item<?php echo $item->children ? ' has-panel' : ''; ?>">
					<?php
					frish_menu_link( $item, 'nav-top__link' );
					if ( $item->children ) {
						frish_menu_toggle( $item, 'nav-top__toggle' );
						frish_menu_panel( $item );
					} else {
						frish_menu_icon( $item );
					}
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<div class="nav-shade" data-nav-close></div>
	<?php
}

/**
 * Print the short links next to the search box.
 */
function frish_top_menu(): void {
	$items = frish_menu_tree( 'top' );
	if ( ! $items ) {
		return;
	}
	echo '<nav class="top-links" aria-label="' . esc_attr__( 'מידע', 'frish-theme' ) . '"><ul>';
	foreach ( $items as $item ) {
		echo '<li>';
		frish_menu_link( $item, 'top-links__link' );
		echo '</li>';
	}
	echo '</ul></nav>';
}

/**
 * Print the footer menu: each top-level item is a column heading.
 */
function frish_footer_menu(): void {
	$items = frish_menu_tree( 'footer' );
	if ( ! $items ) {
		return;
	}
	?>
	<nav class="footer-nav" aria-label="<?php esc_attr_e( 'תפריט תחתון', 'frish-theme' ); ?>">
		<?php foreach ( $items as $item ) : ?>
			<div class="footer-nav__group">
				<h2 class="footer-nav__title"><?php echo esc_html( $item->title ); ?></h2>
				<ul class="footer-nav__list">
					<?php foreach ( $item->children as $child ) : ?>
						<li><?php frish_menu_link( $child, 'footer-nav__link' ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</nav>
	<?php
}
