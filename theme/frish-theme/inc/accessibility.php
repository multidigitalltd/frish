<?php
/**
 * Display choices for people who need them: larger text, contrast, a readable font and more.
 *
 * This is a convenience. The pages themselves are built to WCAG 2.2 AA and do not depend on it.
 * The panel's script and styles are loaded when it is opened, or when choices were kept.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

/**
 * Switches of the panel.
 *
 * @return array<string, string>
 */
function frish_a11y_switches(): array {
	return array(
		'contrast' => __( 'ניגודיות גבוהה', 'frish-theme' ),
		'gray'     => __( 'גווני אפור', 'frish-theme' ),
		'links'    => __( 'הדגשת קישורים', 'frish-theme' ),
		'heads'    => __( 'הדגשת כותרות', 'frish-theme' ),
		'font'     => __( 'גופן קריא', 'frish-theme' ),
		'space'    => __( 'ריווח טקסט', 'frish-theme' ),
		'still'    => __( 'עצירת אנימציות', 'frish-theme' ),
		'cursor'   => __( 'סמן גדול', 'frish-theme' ),
		'guide'    => __( 'סרגל קריאה', 'frish-theme' ),
		'noimages' => __( 'הסתרת תמונות', 'frish-theme' ),
	);
}

/**
 * Address of the accessibility statement, or empty while it is not published.
 */
function frish_statement_url(): string {
	$page = get_page_by_path( 'accessibility-statement' );
	return $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '';
}

/**
 * Print the button and the panel.
 */
function frish_a11y_panel(): void {
	$css       = frish_asset( 'css', 'a11y' );
	$js        = frish_asset( 'js', 'a11y' );
	$statement = frish_statement_url();
	if ( ! $css || ! $js ) {
		return;
	}
	?>
	<button class="a11y-open" type="button" aria-haspopup="dialog" data-a11y-open data-css="<?php echo esc_url( add_query_arg( 'ver', $css['ver'], $css['url'] ) ); ?>" data-js="<?php echo esc_url( add_query_arg( 'ver', $js['ver'], $js['url'] ) ); ?>">
		<?php frish_icon( 'person', 30 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'אפשרויות נגישות', 'frish-theme' ); ?></span>
	</button>
	<dialog class="a11y" aria-labelledby="a11y-title" data-a11y-panel>
		<div class="a11y__head">
			<h2 class="a11y__title" id="a11y-title"><?php esc_html_e( 'אפשרויות נגישות', 'frish-theme' ); ?></h2>
			<button class="a11y__close" type="button" data-a11y-close aria-label="<?php esc_attr_e( 'סגירה', 'frish-theme' ); ?>"><?php frish_icon( 'close', 20 ); ?></button>
		</div>
		<div class="a11y__text" role="group" aria-label="<?php esc_attr_e( 'גודל הטקסט', 'frish-theme' ); ?>">
			<button type="button" data-a11y-text="-1" aria-label="<?php esc_attr_e( 'הקטנת הטקסט', 'frish-theme' ); ?>">-</button>
			<span role="status"><?php esc_html_e( 'גודל הטקסט', 'frish-theme' ); ?> <b data-a11y-size>100%</b></span>
			<button type="button" data-a11y-text="1" aria-label="<?php esc_attr_e( 'הגדלת הטקסט', 'frish-theme' ); ?>">+</button>
		</div>
		<div class="a11y__switches">
			<?php foreach ( frish_a11y_switches() as $key => $label ) : ?>
				<button type="button" aria-pressed="false" data-a11y-switch="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="a11y__foot">
			<button class="a11y__reset" type="button" data-a11y-reset><?php esc_html_e( 'איפוס', 'frish-theme' ); ?></button>
			<?php if ( $statement ) : ?>
				<a href="<?php echo esc_url( $statement ); ?>"><?php esc_html_e( 'הצהרת נגישות', 'frish-theme' ); ?></a>
			<?php endif; ?>
		</div>
	</dialog>
	<?php
}
add_action( 'wp_footer', 'frish_a11y_panel', 4 );
