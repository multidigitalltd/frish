<?php
/**
 * Homepage section: offers that count down to their end.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_items = array_filter( frish_current_items( $args['items'] ), static fn( $item ) => '' !== $item['title'] );
if ( ! $frish_items ) {
	return;
}
$frish_units   = array(
	'days'    => __( 'ימים', 'frish-theme' ),
	'hours'   => __( 'שעות', 'frish-theme' ),
	'minutes' => __( 'דקות', 'frish-theme' ),
	'seconds' => __( 'שניות', 'frish-theme' ),
);
$frish_buttons = array(
	'rose'  => 'sand',
	'blush' => 'rose',
	'blue'  => 'sand',
	'sand'  => 'blue',
);
?>
<section class="container" aria-label="<?php esc_attr_e( 'מבצעים לזמן מוגבל', 'frish-theme' ); ?>">
	<ul class="offers">
		<?php
		foreach ( array_values( $frish_items ) as $frish_index => $frish_item ) :
			$frish_end = frish_time( $frish_item['to'] );
			?>
			<li class="offer offer--<?php echo esc_attr( $frish_item['color'] ); ?> anim anim--flip-<?php echo $frish_index % 2 ? 'end' : 'start'; ?>">
				<div class="offer__text">
					<h2><?php echo esc_html( $frish_item['title'] ); ?></h2>
					<p class="offer__about"><?php echo esc_html( $frish_item['text'] ); ?></p>
					<?php if ( $frish_end ) : ?>
						<p class="offer__until">
							<?php esc_html_e( 'המבצע יסתיים', 'frish-theme' ); ?>
							<time datetime="<?php echo esc_attr( wp_date( 'c', $frish_end ) ); ?>"><?php echo esc_html( wp_date( 'j.n.Y H:i', $frish_end ) ); ?></time>
						</p>
						<div class="offer__clock" data-until="<?php echo absint( $frish_end ); ?>" aria-hidden="true" hidden>
							<?php foreach ( $frish_units as $frish_unit => $frish_name ) : ?>
								<span><b data-unit="<?php echo esc_attr( $frish_unit ); ?>">00</b><?php echo esc_html( $frish_name ); ?></span>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
				<?php
				$frish_item['image'] && frish_image( $frish_item['image'], 'offer__image', '(max-width: 767px) 60vw, 260px' );
				frish_pill( $frish_item['url'], $frish_item['button'], $frish_buttons[ $frish_item['color'] ], $frish_item['title'] . ' ' . $frish_item['text'] );
				?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
