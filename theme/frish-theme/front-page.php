<?php
/**
 * Homepage, built from the sections of the control panel.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

get_header();
$frish_title = frish_option( 'home_title' );
?>
<h1 class="screen-reader-text"><?php echo esc_html( '' !== $frish_title ? $frish_title : get_bloginfo( 'name' ) ); ?></h1>
<div class="front">
	<?php echo frish_cached( 'home', 'frish_render_home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the templates. ?>
</div>
<?php
get_footer();
