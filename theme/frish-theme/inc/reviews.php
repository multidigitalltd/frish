<?php
/**
 * Reviews of a product: stars under the name, the list, and the form.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// Pictures of reviewers come from another site, and slow the page down.
remove_action( 'woocommerce_review_before', 'woocommerce_review_display_gravatar', 10 );
add_filter( 'woocommerce_reviews_title', '__return_empty_string' );

/**
 * Average rating under the product's name, once there are reviews.
 */
function frish_product_rating(): void {
	global $product;
	$count = $product->get_review_count();
	if ( ! $count || ! wc_review_ratings_enabled() ) {
		return;
	}
	/* translators: %d: number of reviews. */
	$text = 1 === $count ? __( 'חוות דעת אחת', 'frish-theme' ) : sprintf( __( '%d חוות דעת', 'frish-theme' ), $count );
	echo '<a class="summary__rating" href="#reviews">' . wp_kses_post( wc_get_rating_html( $product->get_average_rating(), $count ) ) . '<span>' . esc_html( $text ) . '</span></a>';
}
add_action( 'woocommerce_single_product_summary', 'frish_product_rating', 6 );

/**
 * The review form: stars to press instead of a list, and short words.
 *
 * @param array<string, mixed> $form Arguments of the comment form.
 * @return array<string, mixed>
 */
function frish_review_form( $form ) {
	$star = '&nbsp;<span class="required" aria-hidden="true">*</span>';
	$rate = '';
	if ( wc_review_ratings_enabled() ) {
		$words = array(
			1 => __( 'כוכב אחד', 'frish-theme' ),
			2 => __( 'שני כוכבים', 'frish-theme' ),
			3 => __( 'שלושה כוכבים', 'frish-theme' ),
			4 => __( 'ארבעה כוכבים', 'frish-theme' ),
			5 => __( 'חמישה כוכבים', 'frish-theme' ),
		);
		$must  = wc_review_ratings_required();
		$rate  = '<fieldset class="rate"><legend>' . esc_html__( 'הדירוג שלך', 'frish-theme' ) . ( $must ? $star : '' ) . '</legend><div class="rate__stars">';
		foreach ( $words as $value => $word ) {
			ob_start();
			frish_icon( 'star', 34 );
			$rate .= '<label><input type="radio" name="rating" value="' . $value . '"' . ( $must ? ' required' : '' ) . '>' . ob_get_clean() . '<span class="screen-reader-text">' . esc_html( $word ) . '</span></label>';
		}
		$rate .= '</div></fieldset>';
	}
	$form['comment_field']        = $rate . '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'חוות הדעת שלך', 'frish-theme' ) . $star . '</label><textarea id="comment" name="comment" rows="4" required></textarea></p>';
	$form['title_reply']          = __( 'כתיבת חוות דעת', 'frish-theme' );
	$form['comment_notes_before'] = '<p class="comment-notes">' . esc_html__( 'האימייל לא יוצג באתר. שדות שמסומנים בכוכבית הם חובה.', 'frish-theme' ) . '</p>';
	$form['label_submit']         = __( 'שליחת חוות הדעת', 'frish-theme' );
	return $form;
}
add_filter( 'woocommerce_product_review_comment_form_args', 'frish_review_form' );
