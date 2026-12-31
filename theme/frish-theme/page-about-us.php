<?php
/**
 * The about page: its text on a card, beside the page's featured image.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
?>
<div class="container content about-page<?php echo has_post_thumbnail() ? '' : ' about-page--plain'; ?>">
	<div class="about-page__card">
		<?php
		echo '<div class="anim">';
		frish_section_heading( __( 'מי אנחנו?', 'frish-theme' ), __( 'מי אנחנו?', 'frish-theme' ), 'h1' );
		echo '</div>';
		the_content();
		?>
	</div>
	<?php
	the_post_thumbnail(
		'large',
		array(
			'class' => 'about-page__image',
			'alt'   => '',
			'sizes' => '(max-width: 900px) calc(100vw - 40px), 460px',
		)
	);
	?>
</div>
<?php
get_footer();
