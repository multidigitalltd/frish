<?php
/**
 * Site header.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'דלג לתוכן', 'frish-theme' ); ?></a>
<?php if ( '' !== frish_option( 'topbar_text' ) ) : ?>
	<section class="topbar" aria-label="<?php esc_attr_e( 'הודעה', 'frish-theme' ); ?>"><?php echo esc_html( frish_option( 'topbar_text' ) ); ?></section>
<?php endif; ?>
<header class="site-header">
	<div class="container masthead">
		<?php
		frish_logo();
		get_template_part( 'template-parts/search-form' );
		frish_print_menu( 'top', 'frish_top_menu' );
		if ( '' !== frish_phone_href( 'phone' ) ) :
			?>
			<a class="masthead__phone" href="<?php echo esc_url( frish_phone_href( 'phone' ), array( 'tel' ) ); ?>"><span class="screen-reader-text"><?php esc_html_e( 'חיוג אלינו:', 'frish-theme' ); ?> </span><bdi><?php echo esc_html( frish_option( 'phone' ) ); ?></bdi></a>
		<?php endif; ?>
		<div class="masthead__icons">
			<?php
			if ( '' !== frish_phone_href( 'phone' ) ) {
				frish_cloud_link( frish_phone_href( 'phone' ), 'phone', __( 'חיוג אלינו:', 'frish-theme' ) . ' ' . frish_option( 'phone' ) );
			}
			frish_cloud_link( home_url( '/wishlist/' ), 'heart', __( 'מועדפים', 'frish-theme' ), 'wish' );
			if ( function_exists( 'wc_get_cart_url' ) ) {
				frish_cloud_link( wc_get_cart_url(), 'cart', __( 'סל הקניות', 'frish-theme' ), 'cart' );
			}
			?>
		</div>
		<button class="burger" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?php esc_attr_e( 'תפריט', 'frish-theme' ); ?>" data-burger><?php frish_icon( 'menu', 24 ); ?></button>
	</div>
	<?php frish_print_menu( 'primary', 'frish_primary_menu' ); ?>
</header>
<main id="main" class="site-main" tabindex="-1">
