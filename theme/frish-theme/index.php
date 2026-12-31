<?php
/**
 * Lists of posts: the blog, archives and search.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container content">
	<h1><?php echo esc_html( is_search() ? __( 'תוצאות חיפוש', 'frish-theme' ) : wp_strip_all_tags( is_home() ? single_post_title( '', false ) ?? get_bloginfo( 'name' ) : get_the_archive_title() ) ); ?></h1>
	<?php if ( have_posts() ) : ?>
		<ul class="posts">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<li class="post">
					<div class="post__media">
						<?php
						the_post_thumbnail(
							'medium_large',
							array(
								'class' => 'post__image',
								'alt'   => '',
								'sizes' => '(max-width: 767px) calc(100vw - 40px), 400px',
							)
						);
						?>
						<time class="post__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><b><?php echo esc_html( get_the_date( 'j' ) ); ?></b><?php echo esc_html( get_the_date( 'M Y' ) ); ?></time>
					</div>
					<?php the_category( ' ' ); ?>
					<h2 class="post__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
					<span class="post__more" aria-hidden="true"><?php esc_html_e( 'להמשך הקריאה', 'frish-theme' ); ?></span>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'לא נמצאו תוצאות.', 'frish-theme' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
