<?php
/**
 * Opens the control panel to the management agents (WordPress 6.9 and later): the store details,
 * and the homepage in three parts. Every change is made of single fields.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

// The homepage is split by section type, because an agent reads at most 50 fields at once.
const FRISH_AGENT_HOME = array(
	'home-banners'  => array( 'hero', 'offers' ),
	'home-products' => array( 'products', 'hot' ),
	'home-content'  => array( 'categories', 'brands', 'about', 'club', 'reviews', 'benefits' ),
);

const FRISH_AGENT_MAX_FIELDS = 50;

/**
 * All the general settings, exactly as saved, or default.
 *
 * @return array<string, string>
 */
function frish_options(): array {
	$names = array_keys( frish_option_fields() );
	return array_combine( $names, array_map( 'frish_option', $names ) );
}

/**
 * Where each homepage field of an agent is kept: "about_title" is the title of the about section
 * with the number 1, and "products_2_title" of the row of products with the number 2. The number
 * stays with a section that was moved, so a change or an undo never reaches another one. The label
 * counts the sections as they are ordered now, for people.
 *
 * @param string $part Key of FRISH_AGENT_HOME.
 * @return array<string, array{section: int, key: string, field: array<string, mixed>}>
 */
function frish_agent_home_map( string $part ): array {
	$types = frish_section_types();
	$seen  = array();
	$map   = array();
	foreach ( frish_home_sections() as $index => $section ) {
		$type          = $section['type'];
		$seen[ $type ] = ( $seen[ $type ] ?? 0 ) + 1;
		if ( ! in_array( $type, FRISH_AGENT_HOME[ $part ], true ) ) {
			continue;
		}
		$prefix = $type . ( 1 === $section['id'] ? '' : '_' . $section['id'] ) . '_';
		$title  = $types[ $type ]['label'] . ( $seen[ $type ] > 1 ? ' ' . $seen[ $type ] : '' );
		$shown  = array(
			'type'  => 'checkbox',
			'label' => __( 'האזור מוצג באתר', 'frish-theme' ),
		);
		foreach ( array( 'enabled' => $shown ) + $types[ $type ]['fields'] as $key => $field ) {
			$field['label'] = $title . ': ' . $field['label'];

			$map[ $prefix . $key ] = array(
				'section' => $index,
				'key'     => $key,
				'field'   => $field,
			);
		}
	}
	return array_slice( $map, 0, FRISH_AGENT_MAX_FIELDS, true );
}

/**
 * The homepage sections with an agent's values in them.
 *
 * @param array<string, mixed> $values  Values by the names of frish_agent_home_map().
 * @param string               $part See frish_agent_home_map().
 * @return array<int, array<string, mixed>>
 */
function frish_agent_home_sections( array $values, string $part ): array {
	$sections = frish_home_sections();
	foreach ( frish_agent_home_map( $part ) as $name => $place ) {
		$sections[ $place['section'] ][ $place['key'] ] = $values[ $name ] ?? '';
	}
	return frish_clean_sections( $sections );
}

/**
 * The values of an agent's homepage fields in some sections.
 *
 * @param array<int, array<string, mixed>> $sections Sections.
 * @param string                           $part See frish_agent_home_map().
 * @return array<string, mixed>
 */
function frish_agent_home_values( array $sections, string $part ): array {
	return array_map( static fn( $place ) => $sections[ $place['section'] ][ $place['key'] ], frish_agent_home_map( $part ) );
}

/**
 * Images, categories and products that values point to, by field type.
 *
 * @param array<string, mixed>                $values Clean values.
 * @param array<string, array<string, mixed>> $fields Their fields.
 * @return array<string, int[]>
 */
function frish_agent_ids( array $values, array $fields ): array {
	$ids = array(
		'image'    => array(),
		'category' => array(),
		'products' => array(),
	);
	foreach ( $fields as $key => $field ) {
		if ( isset( $ids[ $field['type'] ] ) ) {
			$ids[ $field['type'] ] = array_merge( $ids[ $field['type'] ], array_filter( (array) $values[ $key ] ) );
		} elseif ( 'list' === $field['type'] ) {
			foreach ( $values[ $key ] as $row ) {
				$ids = array_merge_recursive( $ids, frish_agent_ids( $row, $field['fields'] ) );
			}
		}
	}
	return $ids;
}

/**
 * Why values may not be saved: they point to something that does not exist, or end before they
 * start. People choose from a list in the control panel, and an agent sends numbers. Only what
 * changed is checked, so an old mistake does not block other changes.
 *
 * @param array<string, mixed>                $after  Clean values to save.
 * @param array<string, mixed>                $before Values that are saved now.
 * @param array<string, array<string, mixed>> $fields Their fields.
 */
function frish_agent_problem( array $after, array $before, array $fields ): string {
	$exists = array(
		'image'    => 'wp_attachment_is_image',
		'category' => static fn( $id ) => (bool) term_exists( $id, 'product_cat' ),
		'products' => static fn( $id ) => 'product' === get_post_type( $id ) && 'trash' !== get_post_status( $id ),
	);
	/* translators: %d: ID. */
	$messages = array(
		'image'    => __( 'אין באתר תמונה עם המזהה %d.', 'frish-theme' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- Above.
		'category' => __( 'אין באתר קטגוריית מוצרים עם המזהה %d.', 'frish-theme' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- Above.
		'products' => __( 'אין באתר מוצר עם המזהה %d.', 'frish-theme' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- Above.
	);
	$old      = frish_agent_ids( $before, $fields );
	foreach ( frish_agent_ids( $after, $fields ) as $type => $ids ) {
		foreach ( array_diff( $ids, $old[ $type ] ) as $id ) {
			if ( ! $exists[ $type ]( $id ) ) {
				return sprintf( $messages[ $type ], $id );
			}
		}
	}
	foreach ( $fields as $key => $field ) {
		if ( ! isset( $field['fields']['from'], $field['fields']['to'] ) || $after[ $key ] === $before[ $key ] ) {
			continue;
		}
		foreach ( $after[ $key ] as $row ) {
			if ( '' !== $row['from'] && '' !== $row['to'] && $row['to'] <= $row['from'] ) {
				return __( 'מועד הסיום צריך להיות אחרי מועד ההתחלה.', 'frish-theme' );
			}
		}
	}
	return '';
}

/**
 * Open the screens.
 */
function frish_register_agent_screens(): void {
	Frish\Agent_Screen::register(
		array(
			'namespace'  => 'frish',
			'id'         => 'store-details',
			'label'      => __( 'פריש: פרטי החנות', 'frish-theme' ),
			'capability' => FRISH_PANEL_CAP,
			'fields'     => 'frish_option_fields',
			'read'       => 'frish_options',
			'clean'      => static fn( array $values ) => frish_clean_fields( $values, frish_option_fields() ),
			'save'       => static fn( array $values ) => frish_save_site( $values, null ),
			'check'      => static fn( array $values ) => frish_agent_problem( $values, frish_options(), frish_option_fields() ),
		)
	);

	$help  = __( 'תמונה, קטגוריה ומוצר הם מזהים מספריים. שעות הן לפי שעון האתר, בצורה 2027-01-31T20:00. קישור בתוך האתר נשלח בלי הדומיין, למשל /shop/. הוספה, מחיקה וסידור של אזורים שלמים נעשים בלוח הניהול.', 'frish-theme' );
	$homes = array(
		'home-banners'  => __( 'פריש: באנרים ומבצעים בעמוד הבית', 'frish-theme' ),
		'home-products' => __( 'פריש: שורות מוצרים בעמוד הבית', 'frish-theme' ),
		'home-content'  => __( 'פריש: שאר התוכן בעמוד הבית', 'frish-theme' ),
	);
	foreach ( $homes as $part => $label ) {
		$fields = static fn() => array_map( static fn( $place ) => $place['field'], frish_agent_home_map( $part ) );
		$read   = static fn() => frish_agent_home_values( frish_home_sections(), $part );
		Frish\Agent_Screen::register(
			array(
				'namespace'  => 'frish',
				'id'         => $part,
				'label'      => $label,
				'help'       => $help,
				'capability' => FRISH_PANEL_CAP,
				'fields'     => $fields,
				'read'       => $read,
				'clean'      => static fn( array $values ) => frish_agent_home_values( frish_agent_home_sections( $values, $part ), $part ),
				'save'       => static fn( array $values ) => frish_save_site( null, frish_agent_home_sections( $values, $part ) ),
				'check'      => static fn( array $values ) => frish_agent_problem( $values, $read(), $fields() ),
			)
		);
	}
}
add_action( 'init', 'frish_register_agent_screens' );
