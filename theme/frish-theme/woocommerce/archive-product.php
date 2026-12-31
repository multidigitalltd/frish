<?php
/**
 * Product listings: shop, categories, brands and product search.
 *
 * @package Frish
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

$frish_term   = is_product_taxonomy() && ! is_search() ? get_queried_object() : null;
$frish_groups = frish_filter_groups();
$frish_facets = frish_facets();
$frish_total  = (int) $GLOBALS['wp_query']->found_posts;
$frish_fields = frish_listing_fields();
$frish_clear  = add_query_arg( array_map( 'rawurlencode', $frish_fields ), frish_listing_url() );
$frish_logo   = is_tax( 'product_brand' ) ? (int) get_term_meta( get_queried_object_id(), 'thumbnail_id', true ) : 0;
$frish_intro  = $frish_term && ! is_paged() ? $frish_term->description : '';
/* translators: %s: search phrase. */
$frish_title = is_search() ? sprintf( __( 'תוצאות חיפוש: %s', 'frish-theme' ), get_search_query( false ) ) : woocommerce_page_title( false );

$frish_circles = is_paged() ? array() : frish_category_circles();
$frish_low     = max( $frish_facets['min'], absint( frish_query_value( 'min_price' ) ) );
$frish_high    = absint( frish_query_value( 'max_price' ) );
$frish_high    = $frish_high ? min( $frish_facets['max'], $frish_high ) : $frish_facets['max'];
$frish_stock   = array_filter(
	array(
		'sale'  => $frish_facets['sale'] ? __( 'במבצע', 'frish-theme' ) : '',
		'stock' => __( 'במלאי', 'frish-theme' ),
	)
);
$frish_views   = array(
	'list' => __( 'רשימה', 'frish-theme' ),
	'2'    => __( '2 בשורה', 'frish-theme' ),
	'3'    => __( '3 בשורה', 'frish-theme' ),
	'4'    => __( '4 בשורה', 'frish-theme' ),
);

get_header( 'shop' );
do_action( 'woocommerce_before_main_content' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
if ( $frish_circles ) :
	_prime_post_caches( array_filter( array_column( $frish_circles, 'image' ) ), false );
	?>
	<nav class="circles" data-carousel aria-label="<?php esc_attr_e( 'קטגוריות', 'frish-theme' ); ?>">
		<ul class="circles__track" data-track>
			<?php foreach ( $frish_circles as $frish_circle ) : ?>
				<li>
					<a class="circle" href="<?php echo esc_url( $frish_circle['url'] ); ?>">
						<span class="circle__image">
							<?php
							echo wp_get_attachment_image(
								$frish_circle['image'],
								'woocommerce_thumbnail',
								false,
								array(
									'alt'     => '',
									'sizes'   => '150px',
									'loading' => 'eager',
								)
							);
							?>
						</span>
						<span class="circle__name"><?php echo esc_html( $frish_circle['name'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php frish_carousel_buttons(); ?>
	</nav>
<?php endif; ?>
<div class="listing" data-listing>
	<div class="filters">
		<button class="filters__toggle" type="button" aria-expanded="false" aria-controls="filters" data-filters-toggle>
			<?php
			frish_icon( 'filter', 20 );
			esc_html_e( 'סינון', 'frish-theme' );
			?>
		</button>
		<form id="filters" class="filters__form" action="<?php echo esc_url( frish_listing_url() ); ?>" data-filters>
			<?php foreach ( $frish_fields as $frish_name => $frish_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $frish_name ); ?>" value="<?php echo esc_attr( $frish_value ); ?>">
			<?php endforeach; ?>
			<?php if ( $frish_facets['max'] > $frish_facets['min'] ) : ?>
				<fieldset class="filters__group" data-price>
					<legend><?php esc_html_e( 'סינון לפי מחיר', 'frish-theme' ); ?></legend>
					<div class="range" style="--from:<?php echo esc_attr( round( 100 * ( $frish_low - $frish_facets['min'] ) / ( $frish_facets['max'] - $frish_facets['min'] ), 2 ) ); ?>%;--to:<?php echo esc_attr( round( 100 * ( $frish_high - $frish_facets['min'] ) / ( $frish_facets['max'] - $frish_facets['min'] ), 2 ) ); ?>%">
						<input type="range" name="min_price" min="<?php echo absint( $frish_facets['min'] ); ?>" max="<?php echo absint( $frish_facets['max'] ); ?>" value="<?php echo absint( $frish_low ); ?>" aria-label="<?php esc_attr_e( 'מחיר מ-', 'frish-theme' ); ?>">
						<input type="range" name="max_price" min="<?php echo absint( $frish_facets['min'] ); ?>" max="<?php echo absint( $frish_facets['max'] ); ?>" value="<?php echo absint( $frish_high ); ?>" aria-label="<?php esc_attr_e( 'מחיר עד', 'frish-theme' ); ?>">
					</div>
					<div class="range__foot">
						<p><?php esc_html_e( 'מחיר:', 'frish-theme' ); ?> <bdi data-low><?php echo esc_html( number_format_i18n( $frish_low ) ); ?></bdi> ₪ – <bdi data-high><?php echo esc_html( number_format_i18n( $frish_high ) ); ?></bdi> ₪</p>
						<button class="range__apply" type="submit"><?php esc_html_e( 'סינון', 'frish-theme' ); ?></button>
					</div>
				</fieldset>
			<?php endif; ?>
			<?php if ( $frish_stock ) : ?>
				<fieldset class="filters__group">
					<legend><?php esc_html_e( 'מצב המלאי', 'frish-theme' ); ?></legend>
					<div class="filters__choices">
						<?php foreach ( $frish_stock as $frish_key => $frish_label ) : ?>
							<label class="check"><input type="checkbox" name="<?php echo esc_attr( $frish_key ); ?>" value="1"<?php checked( '1', frish_query_value( $frish_key ) ); ?>> <?php echo esc_html( $frish_label ); ?></label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>
			<?php foreach ( $frish_groups as $frish_group ) : ?>
				<fieldset class="filters__group">
					<legend><?php echo esc_html( $frish_group['label'] ); ?></legend>
					<div class="filters__choices">
						<?php foreach ( $frish_group['choices'] as $frish_choice ) : ?>
							<label class="check"<?php echo $frish_choice['depth'] ? ' style="--depth:' . absint( $frish_choice['depth'] ) . '"' : ''; ?>>
								<input type="checkbox" name="<?php echo esc_attr( $frish_group['name'] ); ?>[]" value="<?php echo absint( $frish_choice['value'] ); ?>"<?php checked( $frish_choice['checked'] ); ?>>
								<?php if ( ! empty( $frish_choice['color'] ) ) : ?>
									<i class="check__color" style="--swatch:<?php echo esc_attr( $frish_choice['color'] ); ?>"></i>
								<?php endif; ?>
								<?php echo esc_html( $frish_choice['label'] ); ?>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>
			<button class="filters__submit" type="submit"><?php esc_html_e( 'הצגת התוצאות', 'frish-theme' ); ?></button>
		</form>
	</div>
	<div class="listing__main">
		<header class="listing__head">
			<?php if ( $frish_logo ) : ?>
				<img class="listing__logo" src="<?php echo esc_url( (string) wp_get_attachment_image_url( $frish_logo, 'medium' ) ); ?>" alt="" width="150" height="80">
			<?php endif; ?>
			<?php
			frish_section_heading( $frish_title, $frish_title, 'h1' );
			woocommerce_breadcrumb();
			?>
			<?php if ( '' !== trim( $frish_intro ) ) : ?>
				<div class="listing__intro"><?php echo wp_kses_post( wc_format_content( $frish_intro ) ); ?></div>
			<?php endif; ?>
		</header>
		<div class="listing__bar">
			<p role="status" data-status>
				<?php
				/* translators: %s: number of products. */
				echo esc_html( 1 === $frish_total ? __( 'מוצר אחד', 'frish-theme' ) : sprintf( __( '%s מוצרים', 'frish-theme' ), number_format_i18n( $frish_total ) ) );
				?>
			</p>
			<p data-clear>
				<?php if ( frish_is_filtered() ) : ?>
					<a href="<?php echo esc_url( $frish_clear ); ?>"><?php esc_html_e( 'ניקוי הסינון', 'frish-theme' ); ?></a>
				<?php endif; ?>
			</p>
			<fieldset class="perpage">
				<legend><?php esc_html_e( 'הצגה:', 'frish-theme' ); ?></legend>
				<?php foreach ( array( 9, 12, 18, 24 ) as $frish_number ) : ?>
					<label><input type="radio" form="filters" name="per_page" value="<?php echo absint( $frish_number ); ?>"<?php checked( frish_per_page(), $frish_number ); ?><?php echo FRISH_PER_PAGE[0] === $frish_number ? ' data-default' : ''; ?>><span><?php echo absint( $frish_number ); ?><span class="screen-reader-text"> <?php esc_html_e( 'מוצרים בעמוד', 'frish-theme' ); ?></span></span></label>
				<?php endforeach; ?>
			</fieldset>
			<div class="views" role="group" aria-label="<?php esc_attr_e( 'תצוגה', 'frish-theme' ); ?>" data-views>
				<?php foreach ( $frish_views as $frish_key => $frish_label ) : ?>
					<button type="button" class="views__button" data-view-set="<?php echo esc_attr( $frish_key ); ?>" aria-label="<?php echo esc_attr( $frish_label ); ?>" title="<?php echo esc_attr( $frish_label ); ?>" aria-pressed="false"><?php frish_icon( 'view-' . $frish_key, 22 ); ?></button>
				<?php endforeach; ?>
			</div>
			<label class="listing__order">
				<span class="screen-reader-text"><?php esc_html_e( 'מיון:', 'frish-theme' ); ?></span>
				<select name="orderby" form="filters">
					<?php foreach ( frish_orders() as $frish_key => $frish_label ) : ?>
						<option value="<?php echo esc_attr( $frish_key ); ?>"<?php selected( frish_query_value( 'orderby' ), $frish_key ); ?>><?php echo esc_html( $frish_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</div>
		<div data-results>
			<?php if ( have_posts() ) : ?>
				<ul class="grid" data-grid>
					<?php
					update_post_thumbnail_cache( $GLOBALS['wp_query'] );
					while ( have_posts() ) {
						the_post();
						do_action( 'woocommerce_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
						echo '<li>';
						get_template_part(
							'template-parts/product-card',
							null,
							array(
								'product' => wc_get_product( get_the_ID() ),
								'heading' => 'h2',
								'eager'   => $GLOBALS['wp_query']->current_post < 4,
								'excerpt' => true,
							)
						);
						echo '</li>';
					}
					?>
				</ul>
				<div class="listing__more" data-more>
					<?php
					$frish_next = next_posts( 0, false );
					if ( '' !== $frish_next && max( 1, (int) get_query_var( 'paged' ) ) < $GLOBALS['wp_query']->max_num_pages ) {
						echo '<a class="btn" href="' . esc_url( $frish_next ) . '" data-more-link>' . esc_html__( 'מוצרים נוספים', 'frish-theme' ) . '</a>';
					}
					the_posts_pagination(
						array(
							'prev_text'          => __( 'הקודם', 'frish-theme' ),
							'next_text'          => __( 'הבא', 'frish-theme' ),
							'screen_reader_text' => __( 'עמודי המוצרים', 'frish-theme' ),
						)
					);
					?>
				</div>
			<?php else : ?>
				<p class="listing__empty"><?php echo esc_html( frish_is_filtered() ? __( 'אין מוצרים שמתאימים לסינון. אפשר להסיר חלק מהבחירות.', 'frish-theme' ) : __( 'לא נמצאו מוצרים.', 'frish-theme' ) ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php
do_action( 'woocommerce_after_main_content' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
get_footer( 'shop' );
