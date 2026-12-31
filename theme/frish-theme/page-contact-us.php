<?php
/**
 * The contact page. Its details come from the site settings, so the page itself has no content.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

$frish_hours = frish_option( 'hours' );

get_header();
the_post();
?>
<div class="container content">
	<div class="contact-page">
		<div>
			<div class="anim"><?php frish_section_heading( get_the_title(), get_the_title(), 'h1' ); ?></div>
			<p class="contact-page__intro"><?php esc_html_e( 'אפשר לפנות אלינו בכל שאלה, ואם נהניתם מהקנייה נשמח לשמוע!', 'frish-theme' ); ?></p>
			<?php frish_contact_form( true ); ?>
		</div>
		<div class="contact-page__side">
			<?php if ( '' !== $frish_hours ) : ?>
				<h2><?php esc_html_e( 'שעות פתיחה', 'frish-theme' ); ?></h2>
				<p><?php echo nl2br( esc_html( $frish_hours ) ); ?></p>
			<?php endif; ?>
			<h2 class="screen-reader-text"><?php esc_html_e( 'פרטי החנות', 'frish-theme' ); ?></h2>
			<?php frish_contact_details(); ?>
		</div>
	</div>
	<?php if ( '' !== get_post()->post_content ) : ?>
		<div class="contact-page__gallery">
			<?php
			// The pictures come in one after the other.
			echo str_replace( 'class="wp-block-image', 'class="anim anim--side wp-block-image', apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The page's own content.
			?>
		</div>
	<?php endif; ?>
</div>
<?php
get_footer();
