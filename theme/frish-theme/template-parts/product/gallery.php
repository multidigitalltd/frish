<?php
/**
 * Product gallery.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_product = $args['product'];
$frish_images  = array_values( array_unique( array_filter( array_merge( array( (int) $frish_product->get_image_id() ), $frish_product->get_gallery_image_ids() ), 'wp_attachment_is_image' ) ) );
_prime_post_caches( $frish_images, false );
$frish_total = count( $frish_images );
?>
<div class="gallery<?php echo $frish_total > 1 ? ' gallery--many' : ''; ?>" data-gallery>
	<?php frish_product_badge( $frish_product ); ?>
	<?php if ( ! $frish_total ) : ?>
		<?php echo wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce markup. ?>
	<?php endif; ?>
	<ul class="gallery__track" data-track>
		<?php foreach ( $frish_images as $frish_index => $frish_image ) : ?>
			<li>
				<a href="<?php echo esc_url( wp_get_attachment_image_url( $frish_image, 'full' ) ); ?>" data-zoom>
					<?php
					$frish_alt = trim( (string) get_post_meta( $frish_image, '_wp_attachment_image_alt', true ) );
					echo wp_get_attachment_image(
						$frish_image,
						'woocommerce_single',
						false,
						array(
							'class'         => 'gallery__image',
							'alt'           => $frish_index && '' !== $frish_alt ? $frish_alt : $frish_product->get_name() . ( $frish_index ? ' ' . ( $frish_index + 1 ) : '' ),
							'sizes'         => '(max-width: 900px) calc(100vw - 40px), 490px',
							'loading'       => $frish_index ? 'lazy' : 'eager',
							'fetchpriority' => $frish_index ? 'low' : 'high',
						)
					);
					?>
					<span class="gallery__zoom"><?php frish_icon( 'expand', 18 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'הגדלת התמונה', 'frish-theme' ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $frish_total > 1 ) : ?>
		<ul class="gallery__thumbs">
			<?php foreach ( $frish_images as $frish_index => $frish_image ) : ?>
				<li>
					<?php /* translators: 1: image number, 2: number of images. */ ?>
					<button type="button" data-thumb="<?php echo absint( $frish_index ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'תמונה %1$d מתוך %2$d', 'frish-theme' ), $frish_index + 1, $frish_total ) ); ?>"<?php echo $frish_index ? '' : ' aria-current="true"'; ?>>
						<?php
						echo wp_get_attachment_image(
							$frish_image,
							'woocommerce_gallery_thumbnail',
							false,
							array(
								'alt'           => '',
								'sizes'         => '68px',
								'loading'       => 'lazy',
								'fetchpriority' => 'low',
							)
						);
						?>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<dialog class="zoom" data-zoom-dialog aria-label="<?php esc_attr_e( 'תמונה מוגדלת', 'frish-theme' ); ?>">
		<img src="data:," alt="" data-zoom-image>
		<button type="button" class="zoom__close" data-zoom-close aria-label="<?php esc_attr_e( 'סגירה', 'frish-theme' ); ?>"><?php frish_icon( 'close', 24 ); ?></button>
		<?php if ( $frish_total > 1 ) : ?>
			<?php frish_carousel_buttons(); ?>
		<?php endif; ?>
	</dialog>
</div>
