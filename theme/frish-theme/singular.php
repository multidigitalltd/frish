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
	<article class="container content">
		<h1><?php the_title(); ?></h1>
		<?php
		$frish_form = function_exists( 'frish_store_shortcode' ) ? frish_store_shortcode() : '';
		if ( '' !== $frish_form ) {
			echo do_shortcode( $frish_form );
		} else {
			the_content();
		}
		?>
	</article>
	<?php
endwhile;
get_footer();
