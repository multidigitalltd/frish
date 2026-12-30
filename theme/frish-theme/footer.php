<?php
/**
 * Site footer.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<footer class="site-footer">
	<div class="site-footer__top">
		<div class="container site-footer__inner">
			<?php frish_footer_menu(); ?>
			<section class="reach" aria-labelledby="reach-title">
				<h2 class="reach__title" id="reach-title"><?php esc_html_e( 'נשמח להיות בקשר', 'frish-theme' ); ?></h2>
				<?php frish_contact_details(); ?>
			</section>
		</div>
	</div>
	<div class="site-footer__form">
		<div class="container"><?php frish_contact_form(); ?></div>
	</div>
	<p class="credit"><a href="https://m-d.co.il/?utm_frish" target="_blank" rel="noopener" lang="en" dir="ltr">uxui &amp; dev by multi digital</a></p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
