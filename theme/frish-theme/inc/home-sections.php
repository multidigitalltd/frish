<?php
/**
 * Homepage sections: their fields, and what the page shows until it is edited.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

const FRISH_HOME = 'frish_home';

/**
 * Section types with their fields.
 *
 * @return array<string, array{label: string, help?: string, fields: array<string, array<string, mixed>>}>
 */
function frish_section_types(): array {
	$title    = array(
		'type'  => 'text',
		'label' => __( 'כותרת', 'frish-theme' ),
	);
	$accent   = array(
		'type'  => 'text',
		'label' => __( 'מילה מהכותרת בצבע ורוד', 'frish-theme' ),
	);
	$text     = array(
		'type'  => 'textarea',
		'label' => __( 'טקסט', 'frish-theme' ),
	);
	$image    = array(
		'type'  => 'image',
		'label' => __( 'תמונה', 'frish-theme' ),
	);
	$url      = array(
		'type'  => 'url',
		'label' => __( 'קישור', 'frish-theme' ),
	);
	$button   = array(
		'type'  => 'text',
		'label' => __( 'טקסט הכפתור', 'frish-theme' ),
	);
	$category = array(
		'type'  => 'category',
		'label' => __( 'קטגוריה', 'frish-theme' ),
	);
	$from     = array(
		'type'  => 'datetime',
		'label' => __( 'מופיע החל מ-', 'frish-theme' ),
		'help'  => __( 'שדה ריק: מיד.', 'frish-theme' ),
	);
	$to       = array(
		'type'  => 'datetime',
		'label' => __( 'מופיע עד', 'frish-theme' ),
		'help'  => __( 'אחרי השעה הזו זה נעלם לבד. שדה ריק: בלי הגבלה.', 'frish-theme' ),
	);
	$count    = array(
		'type'    => 'number',
		'label'   => __( 'מספר מוצרים', 'frish-theme' ),
		'min'     => 1,
		'max'     => 20,
		'default' => 10,
	);
	$chosen   = array(
		'type'  => 'products',
		'label' => __( 'מוצרים', 'frish-theme' ),
		'when'  => array( 'source' => array( 'products' ) ),
	);

	return array(
		'hero'       => array(
			'label'  => __( 'באנר ראשי', 'frish-theme' ),
			'fields' => array(
				'items' => array(
					'type'   => 'list',
					'label'  => __( 'באנרים', 'frish-theme' ),
					'add'    => __( 'הוספת באנר', 'frish-theme' ),
					'help'   => __( 'עם שני באנרים ומעלה הם מתחלפים לבד.', 'frish-theme' ),
					'fields' => array(
						'image'        => array_merge( $image, array( 'label' => __( 'תמונה למחשב, רצוי 1920 על 583', 'frish-theme' ) ) ),
						'image_mobile' => array_merge(
							$image,
							array(
								'label' => __( 'תמונה לנייד, רצוי 800 על 800', 'frish-theme' ),
								'help'  => __( 'בלעדיה מוצגת בנייד התמונה של המחשב, והטקסט שבה קטן.', 'frish-theme' ),
							)
						),
						'alt'          => array(
							'type'  => 'text',
							'label' => __( 'מה כתוב בבאנר (לגוגל ולקוראי מסך)', 'frish-theme' ),
						),
						'url'          => $url,
						'from'         => $from,
						'to'           => $to,
					),
				),
			),
		),
		'categories' => array(
			'label'  => __( 'קטגוריות', 'frish-theme' ),
			'fields' => array(
				'items' => array(
					'type'   => 'list',
					'label'  => __( 'קטגוריות', 'frish-theme' ),
					'add'    => __( 'הוספת קטגוריה', 'frish-theme' ),
					'help'   => __( 'קטגוריה בלי מוצרים לא מוצגת.', 'frish-theme' ),
					'fields' => array(
						'category' => $category,
						'image'    => array_merge( $image, array( 'help' => __( 'רצוי עם רקע שקוף. בלי תמונה מוצגת התמונה של הקטגוריה.', 'frish-theme' ) ) ),
					),
				),
			),
		),
		'brands'     => array(
			'label'  => __( 'מותגים', 'frish-theme' ),
			'help'   => __( 'מוצגים המותגים שיש להם לוגו ומוצרים. את הלוגו מעלים במוצרים > מותגים.', 'frish-theme' ),
			'fields' => array(
				'count' => array(
					'type'    => 'number',
					'label'   => __( 'כמה מותגים להציג', 'frish-theme' ),
					'min'     => 1,
					'max'     => 60,
					'default' => 40,
				),
			),
		),
		'products'   => array(
			'label'  => __( 'שורת מוצרים', 'frish-theme' ),
			'fields' => array(
				'title'    => $title,
				'accent'   => $accent,
				'source'   => array(
					'type'    => 'select',
					'label'   => __( 'אילו מוצרים להציג', 'frish-theme' ),
					'options' => array(
						'category' => __( 'החדשים בקטגוריה', 'frish-theme' ),
						'products' => __( 'מוצרים שבחרתי', 'frish-theme' ),
					),
				),
				'products' => $chosen,
				'category' => array_merge( $category, array( 'help' => __( 'הכפתור מוביל אליה.', 'frish-theme' ) ) ),
				'button'   => $button,
				'count'    => $count,
			),
		),
		'hot'        => array(
			'label'  => __( 'מבצעים חמים', 'frish-theme' ),
			'help'   => __( 'השם, התמונה והמחיר נלקחים מהמוצר. מוצר שהמחיר המוזל שלו הסתיים לא מוצג.', 'frish-theme' ),
			'fields' => array(
				'title'    => $title,
				'accent'   => $accent,
				'source'   => array(
					'type'    => 'select',
					'label'   => __( 'אילו מוצרים להציג', 'frish-theme' ),
					'options' => array(
						'category' => __( 'החדשים שבמחיר מוזל', 'frish-theme' ),
						'products' => __( 'מוצרים שבחרתי', 'frish-theme' ),
					),
				),
				'products' => $chosen,
				'category' => array_merge(
					$category,
					array(
						'label' => __( 'רק מקטגוריה', 'frish-theme' ),
						'help'  => __( 'בלי בחירה: מכל החנות.', 'frish-theme' ),
						'when'  => array( 'source' => array( 'category' ) ),
					)
				),
				'count'    => array_merge(
					$count,
					array(
						'max'     => 10,
						'default' => 5,
					)
				),
			),
		),
		'about'      => array(
			'label'  => __( 'אודות', 'frish-theme' ),
			'fields' => array(
				'title'  => $title,
				'accent' => $accent,
				'text'   => $text,
				'image'  => $image,
				'button' => $button,
				'url'    => $url,
			),
		),
		'club'       => array(
			'label'  => __( 'מועדון לקוחות', 'frish-theme' ),
			'help'   => __( 'בלי קישור הכפתור לא מוצג.', 'frish-theme' ),
			'fields' => array(
				'title'  => $title,
				'text'   => array_merge( $title, array( 'label' => __( 'שורה שנייה', 'frish-theme' ) ) ),
				'image'  => array_merge( $image, array( 'label' => __( 'תמונת רקע', 'frish-theme' ) ) ),
				'button' => $button,
				'url'    => $url,
			),
		),
		'offers'     => array(
			'label'  => __( 'מבצעים עם ספירה לאחור', 'frish-theme' ),
			'fields' => array(
				'items' => array(
					'type'   => 'list',
					'label'  => __( 'מבצעים', 'frish-theme' ),
					'add'    => __( 'הוספת מבצע', 'frish-theme' ),
					'fields' => array(
						'title'  => array_merge( $title, array( 'label' => __( 'כותרת (לדוגמה 15% הנחה)', 'frish-theme' ) ) ),
						'text'   => array_merge( $title, array( 'label' => __( 'על מה המבצע', 'frish-theme' ) ) ),
						'image'  => array_merge( $image, array( 'label' => __( 'תמונה עם רקע שקוף', 'frish-theme' ) ) ),
						'color'  => array(
							'type'    => 'select',
							'label'   => __( 'צבע', 'frish-theme' ),
							'options' => array(
								'rose'  => __( 'ורוד כהה', 'frish-theme' ),
								'blush' => __( 'ורוד בהיר', 'frish-theme' ),
								'blue'  => __( 'כחול', 'frish-theme' ),
								'sand'  => __( 'צהוב', 'frish-theme' ),
							),
						),
						'url'    => $url,
						'button' => array_merge( $button, array( 'default' => __( 'מעבר למבצע', 'frish-theme' ) ) ),
						'from'   => $from,
						'to'     => array_merge( $to, array( 'help' => __( 'עד השעה הזו רצה ספירה לאחור, ואז המבצע נעלם לבד. שדה ריק: בלי ספירה.', 'frish-theme' ) ) ),
					),
				),
			),
		),
		'reviews'    => array(
			'label'  => __( 'לקוחות ממליצים', 'frish-theme' ),
			'fields' => array(
				'title'  => $title,
				'accent' => $accent,
				'items'  => array(
					'type'   => 'list',
					'label'  => __( 'המלצות', 'frish-theme' ),
					'add'    => __( 'הוספת המלצה', 'frish-theme' ),
					'fields' => array(
						'title' => array_merge( $title, array( 'label' => __( 'שם', 'frish-theme' ) ) ),
						'text'  => $text,
						'stars' => array(
							'type'    => 'number',
							'label'   => __( 'כוכבים', 'frish-theme' ),
							'min'     => 1,
							'max'     => 5,
							'default' => 5,
						),
						'when'  => array_merge( $title, array( 'label' => __( 'מתי נכתב (לא חובה)', 'frish-theme' ) ) ),
						'image' => array_merge( $image, array( 'label' => __( 'תמונת פרופיל (לא חובה)', 'frish-theme' ) ) ),
						'url'   => array_merge( $url, array( 'label' => __( 'קישור להמלצה בגוגל (לא חובה)', 'frish-theme' ) ) ),
					),
				),
			),
		),
		'benefits'   => array(
			'label'  => __( 'יתרונות', 'frish-theme' ),
			'fields' => array(
				'items' => array(
					'type'   => 'list',
					'label'  => __( 'יתרונות', 'frish-theme' ),
					'add'    => __( 'הוספת יתרון', 'frish-theme' ),
					'fields' => array(
						'title' => $title,
						'icon'  => array(
							'type'    => 'select',
							'label'   => __( 'ציור', 'frish-theme' ),
							'options' => array(
								'service'  => __( 'שיחה', 'frish-theme' ),
								'variety'  => __( 'קוביות', 'frish-theme' ),
								'quality'  => __( 'מדליה', 'frish-theme' ),
								'warranty' => __( 'תעודות', 'frish-theme' ),
								'happy'    => __( 'דירוג', 'frish-theme' ),
							),
						),
					),
				),
			),
		),
	);
}

/**
 * The image that a path in the uploads folder belongs to, also after it was converted to WebP.
 *
 * @param string $path Such as "2025/11/picture.jpg".
 */
function frish_image_at( string $path ): int {
	$url = wp_get_upload_dir()['baseurl'] . '/' . $path;
	$id  = attachment_url_to_postid( $url );
	return $id ? $id : attachment_url_to_postid( preg_replace( '/\.\w+$/', '.webp', $url ) );
}

/**
 * The homepage before it is edited: the content of the former Elementor page, without its filler
 * text.
 *
 * @return array<int, array<string, mixed>>
 */
function frish_default_sections(): array {
	$image    = 'frish_image_at';
	$category = static function ( $slug, $taxonomy = 'product_cat' ) {
		$term = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $slug, $taxonomy ) : false;
		return $term ? $term->term_id : 0;
	};
	$link     = static function ( $slug, $taxonomy = 'product_cat' ) use ( $category ) {
		$url = $category( $slug, $taxonomy ) ? get_term_link( $category( $slug, $taxonomy ), $taxonomy ) : '';
		return is_string( $url ) ? frish_clean_url( $url ) : '';
	};
	$menus    = (array) wp_json_file_decode( FRISH_DIR . '/inc/data/menus.json', array( 'associative' => true ) );
	$row      = static fn( $title, $accent, $slug, $button ) => array(
		'type'     => 'products',
		'title'    => $title,
		'accent'   => $accent,
		'category' => $category( $slug ),
		'button'   => $button,
	);
	$offer    = static fn( $title, $text, $path, $color, $slug ) => array(
		'title' => $title,
		'text'  => $text,
		'image' => $image( $path ),
		'color' => $color,
		'url'   => $link( $slug ),
	);
	$sections = array(
		array(
			'type'  => 'hero',
			'items' => array(
				array(
					'image' => $image( '2025/11/2-1-2.jpg' ),
					'alt'   => __( 'סלקל CLOUD G מתנה (בשווי 1,699 ש"ח) בקניית עגלת Cybex: Priam 4, Mios 3, Gazelle S2, Melio', 'frish-theme' ),
					'url'   => $link( 'סייבקס', 'product_brand' ),
				),
				array( 'image' => $image( '2025/11/shutterstock_2390884785-21.jpg' ) ),
				array( 'image' => $image( '2023/06/w-bcs-slide-2-opt.jpg' ) ),
			),
		),
		array(
			'type'  => 'categories',
			'items' => array_map(
				static fn( $item ) => array(
					'category' => $category( $item['slug'] ),
					'image'    => empty( $item['image'] ) ? 0 : $image( $item['image'] ),
				),
				$menus['primary']['items'] ?? array()
			),
		),
		array( 'type' => 'brands' ),
		$row( __( 'ביגוד וטקסטיל', 'frish-theme' ), __( 'ביגוד', 'frish-theme' ), 'baby-clothes', __( 'לביגוד וטקסטיל', 'frish-theme' ) ),
		$row( __( 'צעצועים ומשחקים', 'frish-theme' ), __( 'ומשחקים', 'frish-theme' ), 'צעצועים', __( 'לצעצועים ומשחקים', 'frish-theme' ) ),
		$row( __( 'מוצצים', 'frish-theme' ), __( 'מוצצים', 'frish-theme' ), 'מוצצים', __( 'למוצצים', 'frish-theme' ) ),
		array(
			'type'     => 'hot',
			'title'    => __( 'מבצעים חמים', 'frish-theme' ),
			'accent'   => __( 'חמים', 'frish-theme' ),
			'category' => $category( 'strollers' ),
		),
		array(
			'type'   => 'about',
			'title'  => __( 'אודות', 'frish-theme' ),
			'text'   => __( "'פריש' הוא מותג ותיק ומוביל בענף מוצרי התינוקות, המשרת נאמנה את קהל לקוחותיו במשך למעלה מ-40 שנה. אנו מביאים עמנו מורשת של ניסיון מצטבר, מקצועיות ואמינות, ההופכים את \"פריש\" לכתובת המרכזית להכנות לקראת הלידה וההורות.\n\nאנו מספקים מענה מלא ומקיף, המלווה את המשפחה החל מהשלבים הראשונים ועד צרכי הפעוט המתפתח.", 'frish-theme' ),
			'image'  => $image( '2025/11/shutterstock_2390884785-21.jpg' ),
			'button' => __( 'עוד עלינו', 'frish-theme' ),
			'url'    => get_page_by_path( 'about-us' ) ? '/about-us/' : '',
		),
		array(
			'type'   => 'club',
			'title'  => __( 'הצטרפו למועדון', 'frish-theme' ),
			'text'   => __( 'ותהנו מהטבות בלעדיות', 'frish-theme' ),
			'image'  => $image( '2025/11/shutterstock_2390884785-19-1.jpg' ),
			'button' => __( 'להצטרפות', 'frish-theme' ),
			'url'    => '/my-account/',
		),
		array(
			'type'  => 'offers',
			'items' => array(
				$offer( __( '15% הנחה', 'frish-theme' ), __( 'על כיסאות אוכל', 'frish-theme' ), '2025/11/image-removebg-preview-32-3-2.png', 'rose', 'כסאות-אוכל' ),
				$offer( __( '25% הנחה', 'frish-theme' ), __( 'במחלקת הטקסטיל', 'frish-theme' ), '2025/11/image-removebg-preview-32-2.png', 'blush', 'baby-clothes' ),
				$offer( __( '20% הנחה', 'frish-theme' ), __( 'במחלקת הביגוד', 'frish-theme' ), '2025/11/image-removebg-preview-32-4.png', 'blue', 'ביגוד-לתינוק' ),
				$offer( __( 'עגלות תינוק', 'frish-theme' ), __( 'ללא מע"מ', 'frish-theme' ), '2025/11/image-removebg-preview-32-1.png', 'sand', 'strollers' ),
			),
		),
		array(
			'type'   => 'reviews',
			'title'  => __( 'לקוחות ממליצים', 'frish-theme' ),
			'accent' => __( 'ממליצים', 'frish-theme' ),
			'items'  => function_exists( 'frish_google_reviews' ) ? frish_google_reviews() : array(),
		),
		array(
			'type'  => 'benefits',
			'items' => array(
				array(
					'title' => __( 'שירות', 'frish-theme' ),
					'icon'  => 'service',
				),
				array(
					'title' => __( 'מגוון', 'frish-theme' ),
					'icon'  => 'variety',
				),
				array(
					'title' => __( 'איכות', 'frish-theme' ),
					'icon'  => 'quality',
				),
				array(
					'title' => __( 'אחריות', 'frish-theme' ),
					'icon'  => 'warranty',
				),
				array(
					'title' => __( 'לקוחות מרוצים', 'frish-theme' ),
					'icon'  => 'happy',
				),
			),
		),
	);
	return frish_clean_sections( array_map( static fn( $section ) => $section + array( 'enabled' => true ), $sections ) );
}

/**
 * Clean the list of homepage sections. Sections of an unknown type are dropped. Each section has a
 * number that stays with it when it is moved, and that no other section of its type has.
 *
 * @param array<int, mixed> $sections Submitted sections, unslashed.
 * @return array<int, array<string, mixed>>
 */
function frish_clean_sections( array $sections ): array {
	$types = frish_section_types();
	$clean = array();
	$used  = array();
	foreach ( array_slice( $sections, 0, 40 ) as $section ) {
		$type = is_array( $section ) && is_string( $section['type'] ?? null ) ? $section['type'] : '';
		if ( isset( $types[ $type ] ) ) {
			$id = is_scalar( $section['id'] ?? null ) ? absint( $section['id'] ) : 0;
			if ( ! $id || in_array( $id, $used[ $type ] ?? array(), true ) ) {
				$id = max( array( 0, ...( $used[ $type ] ?? array() ) ) ) + 1;
			}
			$used[ $type ][] = $id;

			$clean[] = array(
				'type'    => $type,
				'id'      => $id,
				'enabled' => ! empty( $section['enabled'] ),
			) + frish_clean_fields( $section, $types[ $type ]['fields'] );
		}
	}
	return $clean;
}

/**
 * The homepage sections, in order. A field that was added to the theme later gets its default.
 *
 * @return array<int, array<string, mixed>>
 */
function frish_home_sections(): array {
	$saved = get_option( FRISH_HOME );
	return is_array( $saved ) ? frish_clean_sections( $saved ) : frish_default_sections();
}

/**
 * Save the first homepage when the theme is switched on, so that visits do not work it out again.
 */
function frish_install_home(): void {
	if ( class_exists( 'WooCommerce' ) ) {
		add_option( FRISH_HOME, frish_default_sections(), '', false );
	}
}
add_action( 'after_switch_theme', 'frish_install_home' );
