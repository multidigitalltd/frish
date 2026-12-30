<?php
/**
 * Small output helpers used by the templates.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the site logo.
 */
function frish_logo(): void {
	printf(
		'<a class="logo" href="%s" rel="home"><img src="%s" alt="%s" width="115" height="86"></a>',
		esc_url( home_url( '/' ) ),
		esc_url( FRISH_URI . '/assets/img/logo.webp' ),
		esc_attr( get_bloginfo( 'name' ) )
	);
}

/**
 * Print a round link with an icon on a cloud.
 *
 * @param string $url   Link target.
 * @param string $icon  Icon name.
 * @param string $label Text for screen readers.
 * @param string $extra Name of the count to show: cart, or nothing.
 */
function frish_cloud_link( string $url, string $icon, string $label, string $extra = '' ): void {
	?>
	<a class="cloud" href="<?php echo esc_url( $url, array( 'http', 'https', 'tel' ) ); ?>"<?php echo 'cart' === $extra ? ' data-open-cart' : ''; ?>>
		<?php frish_icon( $icon, 22 ); ?>
		<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
		<?php if ( 'wish' === $extra ) : ?>
			<span class="cloud__count" data-wish-count hidden></span>
		<?php elseif ( 'cart' === $extra ) : ?>
			<span class="cloud__count" data-cart-count="<?php echo esc_url( rest_url( 'wc/store/v1/cart' ) ); ?>" hidden></span>
		<?php endif; ?>
	</a>
	<?php
}

/**
 * Print the store's contact details for the footer.
 */
function frish_contact_details(): void {
	$address = frish_option( 'address' );
	$rows    = array(
		array( 'phone', frish_phone_href( 'mobile' ), frish_option( 'mobile' ), __( 'טלפון:', 'frish-theme' ) ),
		array( 'mail', 'mailto:' . frish_option( 'email' ), frish_option( 'email' ), __( 'אימייל:', 'frish-theme' ) ),
		array( 'pin', 'https://waze.com/ul?navigate=yes&q=' . rawurlencode( $address ), $address, __( 'ניווט ב-Waze, נפתח בחלון חדש:', 'frish-theme' ) ),
	);
	echo '<address class="reach__list">';
	foreach ( $rows as list( $icon, $url, $text, $label ) ) {
		if ( '' === $text ) {
			continue;
		}
		printf( '<a class="reach__link" href="%s"%s><span class="reach__icon">', esc_url( $url, array( 'https', 'tel', 'mailto' ) ), 'pin' === $icon ? ' target="_blank" rel="noopener"' : '' );
		frish_icon( $icon, 'phone' === $icon ? 21 : 16 );
		printf( '</span><span class="screen-reader-text">%s </span><bdi>%s</bdi></a>', esc_html( $label ), esc_html( $text ) );
	}
	echo '</address>';
}

/**
 * Print links to the main departments, for pages that lead nowhere else.
 */
function frish_department_links(): void {
	$terms = taxonomy_exists( 'product_cat' ) ? get_terms(
		array(
			'taxonomy' => 'product_cat',
			'parent'   => 0,
			'exclude'  => array( (int) get_option( 'default_product_cat' ) ),
		)
	) : array();
	$terms = array_filter( is_array( $terms ) ? $terms : array(), 'frish_term_has_products' );
	if ( ! $terms ) {
		return;
	}
	echo '<nav aria-label="' . esc_attr__( 'מחלקות', 'frish-theme' ) . '"><ul class="departments">';
	foreach ( $terms as $term ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $term ) ), esc_html( $term->name ) );
	}
	echo '</ul></nav>';
}
