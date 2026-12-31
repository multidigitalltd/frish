<?php
/**
 * Homepage section: what the store stands for.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_items = array_filter( $args['items'], static fn( $item ) => '' !== $item['title'] );
if ( ! $frish_items ) {
	return;
}
?>
<section class="container" aria-label="<?php esc_attr_e( 'למה פריש', 'frish-theme' ); ?>">
	<ul class="benefits">
		<?php foreach ( $frish_items as $frish_item ) : ?>
			<li class="anim">
				<img src="<?php echo esc_url( FRISH_URI . "/assets/img/benefit-{$frish_item['icon']}.svg" ); ?>" alt="" width="100" height="100" loading="lazy">
				<?php echo esc_html( $frish_item['title'] ); ?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
