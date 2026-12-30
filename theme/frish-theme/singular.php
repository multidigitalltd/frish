<?php
/**
 * A page or a post.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article class="container content<?php echo is_single() ? ' content--text' : ''; ?>">
		<h1><?php the_title(); ?></h1>
		<?php
		if ( is_single() ) {
			printf( '<p class="content__date"><time datetime="%s">%s</time></p>', esc_attr( get_the_date( 'c' ) ), esc_html( get_the_date() ) );
			the_post_thumbnail( 'large', array( 'class' => 'content__image' ) );
		}
		$frish_form = function_exists( 'frish_store_shortcode' ) ? frish_store_shortcode() : '';
		if ( '' !== $frish_form ) {
			echo do_shortcode( $frish_form );
		} else {
			the_content();
			wp_link_pages();
		}
		?>
	</article>
	<?php
endwhile;
get_footer();
