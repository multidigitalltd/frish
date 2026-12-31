<?php
/**
 * Homepage section: main banners.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_items = array_values( array_filter( frish_current_items( $args['items'] ), static fn( $item ) => $item['image'] ) );
if ( ! $frish_items ) {
	return;
}
$frish_many = count( $frish_items ) > 1;
?>
<section class="hero container<?php echo array_filter( array_column( $frish_items, 'image_mobile' ) ) ? ' hero--tall' : ''; ?>"<?php echo $frish_many ? ' data-carousel="loop"' : ''; ?> aria-label="<?php esc_attr_e( 'מבצעים מובילים', 'frish-theme' ); ?>">
	<ul class="hero__track" data-track>
		<?php
		foreach ( $frish_items as $frish_index => $frish_item ) :
			$frish_soon  = $args['first'] && 0 === $frish_index;
			$frish_image = wp_get_attachment_image(
				$frish_item['image'],
				'full',
				false,
				array(
					'class'         => 'hero__image',
					'alt'           => $frish_item['alt'],
					'sizes'         => '(max-width: 1320px) calc(100vw - 40px), 1280px',
					'loading'       => $frish_soon ? 'eager' : 'lazy',
					'fetchpriority' => $frish_soon ? 'high' : 'auto',
				)
			);
			$frish_phone = $frish_item['image_mobile'] ? wp_get_attachment_image_src( $frish_item['image_mobile'], 'large' ) : false;
			if ( $frish_phone ) {
				$frish_image = sprintf( '<picture><source media="(max-width: 767px)" srcset="%s" width="%d" height="%d">%s</picture>', esc_url( $frish_phone[0] ), $frish_phone[1], $frish_phone[2], $frish_image );
			}
			?>
			<li class="hero__slide">
				<?php if ( '' !== $frish_item['url'] ) : ?>
					<a href="<?php echo esc_url( frish_url( $frish_item['url'] ) ); ?>"><?php echo $frish_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></a>
				<?php else : ?>
					<?php echo $frish_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php $frish_many && frish_carousel_dots(); ?>
</section>
