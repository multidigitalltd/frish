<?php
/**
 * Product search in the header: a phrase, and a category to search in.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_shop     = class_exists( 'WooCommerce' );
$frish_selected = $frish_shop ? (string) get_query_var( 'product_cat' ) : '';
?>
<form class="searchbox" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>"
	<?php if ( $frish_shop ) : ?>
		data-live-search="<?php echo esc_url( rest_url( 'frish/v1/search' ) ); ?>"
		data-category="<?php esc_attr_e( 'קטגוריה:', 'frish-theme' ); ?>"
		data-all="<?php esc_attr_e( 'לכל התוצאות', 'frish-theme' ); ?>"
		data-none="<?php esc_attr_e( 'לא נמצאו מוצרים.', 'frish-theme' ); ?>"
		data-found="<?php esc_attr_e( 'תוצאות. מעבר ביניהן בחץ למטה.', 'frish-theme' ); ?>"
	<?php endif; ?>
>
	<label class="screen-reader-text" for="site-search"><?php esc_html_e( 'חיפוש מוצרים', 'frish-theme' ); ?></label>
	<input class="searchbox__input" id="site-search" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'חיפוש מוצרים', 'frish-theme' ); ?>" autocomplete="off" required>
	<?php if ( $frish_shop ) : ?>
		<label class="screen-reader-text" for="site-search-category"><?php esc_html_e( 'חיפוש בקטגוריה', 'frish-theme' ); ?></label>
		<select class="searchbox__category" id="site-search-category" name="product_cat">
			<option value=""><?php esc_html_e( 'בחירת קטגוריה', 'frish-theme' ); ?></option>
			<?php foreach ( frish_search_categories() as $frish_slug => $frish_name ) : ?>
				<option value="<?php echo esc_attr( $frish_slug ); ?>"<?php selected( $frish_selected, $frish_slug ); ?>><?php echo esc_html( $frish_name ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="hidden" name="post_type" value="product">
		<ul class="live" role="list" data-search-results hidden></ul>
		<span class="screen-reader-text" role="status" data-search-status></span>
	<?php endif; ?>
	<button class="searchbox__submit" type="submit" aria-label="<?php esc_attr_e( 'חיפוש', 'frish-theme' ); ?>"><?php frish_icon( 'search', 24 ); ?></button>
</form>
