<?php
/**
 * Homepage section: about the store.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

if ( '' === $args['text'] ) {
	return;
}
?>
<section class="about container<?php echo $args['image'] ? '' : ' about--plain'; ?>">
	<div class="about__text">
		<?php
		frish_section_heading( $args['title'], $args['accent'] );
		echo wp_kses_post( wpautop( esc_html( $args['text'] ) ) );
		frish_pill( $args['url'], $args['button'] );
		?>
	</div>
	<?php if ( $args['image'] ) : ?>
		<div class="about__frame anim anim--side"><?php frish_image( $args['image'], 'about__image', '(max-width: 767px) calc(100vw - 40px), 620px' ); ?></div>
	<?php endif; ?>
</section>
