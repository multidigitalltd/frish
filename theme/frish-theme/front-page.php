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
	<?php frish_render_home(); ?>
</div>
<?php
get_footer();
