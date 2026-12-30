<?php
/**
 * Plugin Name: Frish: עמודי התוכן
 * Description: כלי חד-פעמי שמעביר את עמודי התוכן מ-Elementor לתוכן רגיל, מכין טיוטה להצהרת נגישות ומסיר מהאתר תוכן לדוגמה. אפשר לבטל, ואפשר למחוק אותו בסיום.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Multi Digital
 * Text Domain: frish-content
 *
 * @package FrishContent
 */

defined( 'ABSPATH' ) || exit;

const FRISH_CONTENT_BACKUP = 'frish_content_backup';

/**
 * Text of the about page, as it is on the site today.
 */
function frish_content_about(): string {
	$text  = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">מי אנחנו?</h2>\n<!-- /wp:heading -->\n";
	$parts = array(
		'<strong>מורשת של איכות במוצרי תינוקות, למעלה מ-40 שנה.</strong>',
		'\'פריש\' הוא מותג ותיק ומוביל בענף מוצרי התינוקות, המשרת נאמנה את קהל לקוחותיו במשך למעלה מ-40 שנה. אנו מביאים עמנו מורשת של ניסיון מצטבר, מקצועיות ואמינות, ההופכים את "פריש" לכתובת המרכזית להכנות לקראת הלידה וההורות.',
		'אנו מספקים מענה מלא ומקיף, המלווה את המשפחה החל מהשלבים הראשונים ועד צרכי הפעוט המתפתח.',
	);
	$list  = array(
		'איכות ויוקרה' => 'אנו מקפידים על ייבוא ושיווק של המותגים הנחשבים והמובילים ביותר בעולם. כל מוצר נבחר בקפידה על מנת להבטיח עמידה בתקנים המחמירים ביותר, בטיחות מקסימלית ורמת גימור עילית.',
		'מגוון רחב'    => 'אנו מציעים את כל קשת המוצרים הדרושה לתינוק, לרבות עגלות יוקרה, חדרי תינוק וריהוט, מושבי בטיחות, ציוד טקסטיל, אביזרי רחצה, ביגוד ומשחקי התפתחות.',
		'שירות מקצועי' => 'הניסיון המצטבר של עשרות שנים מאפשר לצוות שלנו להעניק ליווי מקצועי, מדויק ואמין לכל לקוח. אנו מחויבים לרמת שירות גבוהה, המבטיחה בחירה מושכלת המתאימה בדיוק לצרכי המשפחה.',
	);
	$text .= frish_content_paragraphs( $parts );
	$text .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">הערכים המנחים של 'פריש'</h2>\n<!-- /wp:heading -->\n<!-- wp:list -->\n<ul class=\"wp-block-list\">";
	foreach ( $list as $name => $words ) {
		$text .= "<!-- wp:list-item -->\n<li><strong>{$name}:</strong> {$words}</li>\n<!-- /wp:list-item -->\n";
	}
	return $text . "</ul>\n<!-- /wp:list -->\n" . frish_content_paragraphs( array( 'באמצעות אתר המכירות שלנו, חוויית הקנייה המקצועית והמוניטין של פריש עומדים לרשותכם. אנו מזמינים אתכם לבחור בביטחון, בידיעה שאתם בוחרים במצוינות.' ) );
}

/**
 * Paragraph blocks.
 *
 * @param string[] $parts Text of each paragraph.
 */
function frish_content_paragraphs( array $parts ): string {
	return implode( '', array_map( static fn( $part ) => "<!-- wp:paragraph -->\n<p>{$part}</p>\n<!-- /wp:paragraph -->\n", $parts ) );
}

/**
 * Draft of the accessibility statement. What only the store knows is left in square brackets.
 */
function frish_content_statement(): string {
	$option   = static fn( $key ) => function_exists( 'frish_option' ) ? esc_html( frish_option( $key ) ) : '[להשלים]';
	$sections = array(
		'המחויבות שלנו'      => array( 'אנחנו רוצים שכל אחד ואחת יוכלו לקנות באתר בנוחות. האתר נבנה לפי תקנות שוויון זכויות לאנשים עם מוגבלות (התאמות נגישות לשירות) והתקן הישראלי 5568, המבוסס על הנחיות WCAG ברמה AA.' ),
		'מה הותאם באתר'      => array( 'אפשר להשתמש בכל האתר במקלדת בלבד. לתמונות ולשדות יש תיאור לקוראי מסך, הצבעים נבחרו כך שהטקסט יהיה קריא, והעמודים מתאימים לטלפון ולהגדלת טקסט.', 'בכפתור הנגישות שבתחתית המסך אפשר להגדיל את הטקסט, להפעיל ניגודיות גבוהה או גווני אפור, להדגיש קישורים וכותרות, לבחור גופן קריא, לעצור אנימציות ועוד. הבחירות נשמרות בדפדפן שלך בלבד.' ),
		'נגישות החנות'       => array( '[להשלים: חניית נכים, כניסה ללא מדרגות, מעברים, שירותים נגישים]' ),
		'מה עדיין לא נגיש'   => array( '[להשלים, או למחוק את הסעיף. לדוגמה: תמונות של ספקים שכוללות טקסט]' ),
		'פנייה בנושא נגישות' => array( 'נתקלת בקושי? נשמח לעזור ולתקן. רכז/ת הנגישות: [שם מלא]. טלפון: ' . $option( 'phone' ) . '. אימייל: ' . $option( 'email' ) . '. כתובת: ' . $option( 'address' ) . '.', 'הצהרה זו עודכנה בתאריך [תאריך].' ),
	);
	$text     = '';
	foreach ( $sections as $title => $parts ) {
		$text .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$title}</h2>\n<!-- /wp:heading -->\n" . frish_content_paragraphs( $parts );
	}
	return $text;
}

/**
 * Published sample content: WordPress's own sample page, and posts without a single Hebrew letter.
 *
 * @return WP_Post[]
 */
function frish_content_samples(): array {
	$posts = get_posts(
		array(
			'post_type'   => array( 'post', 'page' ),
			'post_status' => 'publish',
			'numberposts' => -1,
		)
	);
	return array_values(
		array_filter(
			$posts,
			static fn( $post ) => in_array( $post->post_name, array( 'sample-page', 'hello-world' ), true )
				|| ( 'post' === $post->post_type && ! preg_match( '/\p{Hebrew}/u', $post->post_title . $post->post_content ) )
		)
	);
}

/**
 * Move the pages to plain content. What was there is kept first, for undo.
 */
function frish_content_convert(): void {
	$pages  = array_filter(
		array(
			'about-us'   => get_page_by_path( 'about-us' ),
			'contact-us' => get_page_by_path( 'contact-us' ),
		)
	);
	$drafts = frish_content_samples();
	$backup = array(
		'posts'   => array(),
		'blog'    => (int) get_option( 'page_for_posts' ),
		'created' => 0,
	);
	foreach ( array_merge( array_values( $pages ), $drafts ) as $post ) {
		$backup['posts'][ $post->ID ] = array(
			'content' => $post->post_content,
			'status'  => $post->post_status,
			'mode'    => (string) get_post_meta( $post->ID, '_elementor_edit_mode', true ),
		);
	}
	add_option( FRISH_CONTENT_BACKUP, $backup, '', false );

	foreach ( $pages as $slug => $page ) {
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => 'about-us' === $slug ? wp_slash( frish_content_about() ) : '',
			)
		);
		// Elementor's own data stays, so undo brings its design back.
		delete_post_meta( $page->ID, '_elementor_edit_mode' );
	}
	foreach ( $drafts as $post ) {
		wp_update_post(
			array(
				'ID'          => $post->ID,
				'post_status' => 'draft',
			)
		);
	}
	$blog = get_page_by_path( 'blog' );
	if ( $blog && ! $backup['blog'] ) {
		update_option( 'page_for_posts', $blog->ID );
	}
	if ( ! get_page_by_path( 'accessibility-statement' ) ) {
		$backup['created'] = (int) wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_name'    => 'accessibility-statement',
				'post_title'   => 'הצהרת נגישות',
				'post_content' => wp_slash( frish_content_statement() ),
			)
		);
		update_option( FRISH_CONTENT_BACKUP, $backup );
	}
}

/**
 * Put everything back. The draft of the statement goes to the trash, unless it was published.
 */
function frish_content_undo(): void {
	$backup = get_option( FRISH_CONTENT_BACKUP );
	if ( ! $backup ) {
		return;
	}
	foreach ( $backup['posts'] as $id => $was ) {
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $was['content'] ),
				'post_status'  => $was['status'],
			)
		);
		if ( '' !== $was['mode'] ) {
			update_post_meta( $id, '_elementor_edit_mode', $was['mode'] );
		}
	}
	update_option( 'page_for_posts', $backup['blog'] );
	if ( $backup['created'] && 'draft' === get_post_status( $backup['created'] ) ) {
		wp_trash_post( $backup['created'] );
	}
	delete_option( FRISH_CONTENT_BACKUP );
}

/**
 * Run a step.
 */
function frish_content_run(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'אין הרשאה.', 'frish-content' ), 403 );
	}
	check_admin_referer( 'frish_content' );
	$step = isset( $_POST['step'] ) ? sanitize_key( $_POST['step'] ) : '';
	if ( 'convert' === $step && ! get_option( FRISH_CONTENT_BACKUP ) ) {
		frish_content_convert();
	} elseif ( 'undo' === $step ) {
		frish_content_undo();
	}
	wp_safe_redirect( admin_url( 'tools.php?page=frish-content&done=1' ) );
	exit;
}
add_action( 'admin_post_frish_content', 'frish_content_run' );

/**
 * Add the screen under Tools.
 */
function frish_content_menu(): void {
	add_management_page( __( 'עמודי התוכן', 'frish-content' ), __( 'עמודי התוכן', 'frish-content' ), 'manage_options', 'frish-content', 'frish_content_page' );
}
add_action( 'admin_menu', 'frish_content_menu' );

/**
 * Print the screen.
 */
function frish_content_page(): void {
	$done    = (bool) get_option( FRISH_CONTENT_BACKUP );
	$samples = frish_content_samples();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'עמודי התוכן', 'frish-content' ); ?></h1>
		<?php if ( isset( $_GET['done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'הפעולה הסתיימה.', 'frish-content' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $done ) : ?>
			<p><?php esc_html_e( 'העמודים הועברו. את הצהרת הנגישות יש להשלים בעמודים, במקומות שבסוגריים מרובעים, ורק אז לפרסם.', 'frish-content' ); ?></p>
		<?php else : ?>
			<ul class="ul-disc">
				<li><?php esc_html_e( 'אודות: אותו טקסט ואותה תמונה, כתוכן רגיל שאפשר לערוך.', 'frish-content' ); ?></li>
				<li><?php esc_html_e( 'יצירת קשר: הטופס והפרטים מגיעים מהתבנית ומלוח הניהול.', 'frish-content' ); ?></li>
				<li><?php esc_html_e( 'בלוג: העמוד מציג את הפוסטים.', 'frish-content' ); ?></li>
				<li><?php esc_html_e( 'הצהרת נגישות: נוצרת טיוטה להשלמה ולאישור.', 'frish-content' ); ?></li>
				<li>
					<?php
					/* translators: %d: number of posts. */
					echo esc_html( sprintf( __( 'תוכן לדוגמה שעובר לטיוטה: %d', 'frish-content' ), count( $samples ) ) );
					?>
					<ul class="ul-disc">
						<?php foreach ( $samples as $post ) : ?>
							<li><a href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>"><?php echo esc_html( $post->post_title ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</li>
			</ul>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'frish_content' ); ?>
			<input type="hidden" name="action" value="frish_content">
			<input type="hidden" name="step" value="<?php echo $done ? 'undo' : 'convert'; ?>">
			<button class="button <?php echo $done ? '' : 'button-primary'; ?>"><?php echo esc_html( $done ? __( 'ביטול והחזרת המצב הקודם', 'frish-content' ) : __( 'העברת העמודים', 'frish-content' ) ); ?></button>
		</form>
	</div>
	<?php
}
