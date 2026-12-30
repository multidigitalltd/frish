<?php
/**
 * The contact page. Its details come from the site settings, so the page itself has no content.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_hours = frish_option( 'hours' );

get_header();
?>
<div class="container content">
	<h1><?php the_title(); ?></h1>
	<p><?php esc_html_e( 'אפשר לפנות אלינו בכל שאלה, ואם נהניתם מהקנייה נשמח לשמוע!', 'frish-theme' ); ?></p>
	<div class="contact-page">
		<?php frish_contact_form( true ); ?>
		<div class="contact-page__side">
			<h2><?php esc_html_e( 'פרטי החנות', 'frish-theme' ); ?></h2>
			<?php frish_contact_details(); ?>
			<?php if ( '' !== $frish_hours ) : ?>
				<h2><?php esc_html_e( 'שעות פתיחה', 'frish-theme' ); ?></h2>
				<p><?php echo nl2br( esc_html( $frish_hours ) ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php
get_footer();
