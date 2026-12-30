<?php
/**
 * Homepage section: the customer club.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

if ( '' === $args['title'] ) {
	return;
}
?>
<section class="container">
	<div class="club">
		<?php $args['image'] && frish_image( $args['image'], 'club__image', '(max-width: 1320px) calc(100vw - 40px), 1280px' ); ?>
		<div class="club__text">
			<?php frish_section_heading( $args['title'], $args['title'] ); ?>
			<p><?php echo esc_html( $args['text'] ); ?></p>
			<?php frish_pill( $args['url'], $args['button'], 'blue', $args['title'] ); ?>
		</div>
	</div>
</section>
