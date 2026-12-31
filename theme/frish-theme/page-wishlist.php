<?php
/**
 * The wishlist page. The list is kept in the visitor's browser, so the page can be cached.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
?>
<div class="container content" data-wishlist="<?php echo esc_url( rest_url( 'frish/v1/cards' ) ); ?>">
	<?php frish_section_heading( __( 'רשימת משאלות', 'frish-theme' ), __( 'משאלות', 'frish-theme' ), 'h1' ); ?>
	<ul class="grid" data-wishlist-grid></ul>
	<div class="wishlist__none" data-wishlist-none hidden><?php frish_icon( 'heart', 120 ); ?><h2><?php esc_html_e( 'הרשימה עדיין ריקה', 'frish-theme' ); ?></h2></div>
	<p class="listing__empty" role="status" data-wishlist-status data-empty="<?php esc_attr_e( 'אין עדיין מוצרים במועדפים. לחיצה על הלב שליד מוצר שומרת אותו כאן.', 'frish-theme' ); ?>" data-error="<?php esc_attr_e( 'הרשימה לא נטענה. כדאי לרענן את העמוד.', 'frish-theme' ); ?>"><noscript><?php esc_html_e( 'כדי להשתמש במועדפים צריך להפעיל JavaScript בדפדפן.', 'frish-theme' ); ?></noscript></p>
	<p class="listing__more"><a class="btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'לכל המוצרים', 'frish-theme' ); ?></a></p>
</div>
<?php
get_footer();
