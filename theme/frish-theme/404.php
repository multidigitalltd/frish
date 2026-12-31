<?php
/**
 * Page not found.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container content lost">
	<div class="lost__number"></div>
	<h1><?php esc_html_e( 'העמוד לא נמצא', 'frish-theme' ); ?></h1>
	<p><?php esc_html_e( 'ייתכן שהכתובת השתנתה. אפשר לחפש מוצר בראש העמוד או לחזור לעמוד הבית.', 'frish-theme' ); ?></p>
	<?php frish_department_links(); ?>
	<p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'לעמוד הבית', 'frish-theme' ); ?></a></p>
</div>
<?php
get_footer();
