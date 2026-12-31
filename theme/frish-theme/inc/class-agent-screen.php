<?php
/**
 * Opens a settings screen of a theme or plugin to the management agents, through the WordPress
 * Abilities API (6.9).
 *
 * The screen keeps its own fields, cleaning and saving. From them this class registers four
 * abilities: get-x and check-x only read, save-x changes just the fields that were sent, and
 * undo-x puts back what was there before. A value that the screen would have altered is refused
 * with its reason, never saved as something else, and an undo gives up when somebody edited since.
 *
 * Copy this file into the theme or plugin and change the namespace below to its own, so that two
 * copies on one site never meet. On older WordPress versions it does nothing.
 *
 * @package Frish
 */

namespace Frish;

defined( 'ABSPATH' ) || exit;

/**
 * One settings screen, as abilities.
 */
final class Agent_Screen {

	const CATEGORY = 'site-content';

	/** How many changes back can be undone. */
	const UNDO_STEPS = 20;

	/** An agent reads up to 2,000 characters of a value, 50 rows and 50 fields; more than that could not be compared. */
	const MAX_TEXT = 2000;

	const MAX_ROWS = 50;

	/** Namespaces that the agent plugin keeps for itself, and never runs. */
	const RESERVED = array( 'core', 'multioto-agent', 'md-agent', 'multioto', 'multi-digital' );

	/** Words that the agent plugin blocks in the name of an ability. */
	const BLOCKED_WORDS = 'php sql eval exec execute shell cli command commands code snippet snippets filesystem database db cron install uninstall '
		. 'activate deactivate upgrade password passwords credential credentials secret secrets token tokens apikey key keys '
		. 'license licenses backup backups export import login auth authentication salt salts session sessions nonce impersonate '
		. 'role roles capability capabilities administrator superadmin sudo htaccess wpconfig debug setting settings option options '
		. 'config configuration user users plugin plugins theme themes file files permission permissions account accounts profile '
		. 'profiles site sites';

	/** A field named like one of these is never shown to an agent. */
	const SECRET_FIELD = '/(^|[_-])(password|passwd|pwd|secret|token|apikey|nonce|salt|credentials?|auth)([_-]|$)|(api|private|license|access|client|consumer|signing|webhook)[_-]?key/i';

	/** Field types, by the JSON type that they are sent in. */
	const TYPES = array(
		'text'     => 'string',
		'textarea' => 'string',
		'email'    => 'string',
		'url'      => 'string',
		'color'    => 'string',
		'date'     => 'string',
		'datetime' => 'string',
		'select'   => 'string',
		'integer'  => 'integer',
		'number'   => 'integer',
		'image'    => 'integer',
		'category' => 'integer',
		'decimal'  => 'number',
		'checkbox' => 'boolean',
		'boolean'  => 'boolean',
		'ids'      => 'ids',
		'products' => 'ids',
		'list'     => 'list',
	);

	/**
	 * The screen.
	 *
	 * @var array<string, mixed>
	 */
	private $screen;

	/**
	 * Keep the screen.
	 *
	 * @param array<string, mixed> $screen See register().
	 */
	private function __construct( array $screen ) {
		$this->screen = $screen;
	}

	/**
	 * Open a screen to the agents. Call it while the theme or plugin loads.
	 *
	 * @param array<string, mixed> $screen {
	 *     The screen.
	 *
	 *     @type string   $namespace  The theme's or plugin's name, such as "shopy".
	 *     @type string   $id         What the screen holds, such as "store-details".
	 *     @type string   $label      Its name for people.
	 *     @type string   $help       Optional. What an agent should know before changing it.
	 *     @type string   $capability Capability of whoever may save the screen.
	 *     @type callable $fields     The screen's fields: name => type, label, help, options, min, max, fields.
	 *     @type callable $read       The saved values now, with defaults. Never from a static cache.
	 *     @type callable $clean      All values, cleaned as the screen cleans them.
	 *     @type callable $save       Save clean values, with everything the screen does after saving.
	 *     @type callable $check      Optional. Why clean values may not be saved, or an empty string.
	 * }
	 */
	public static function register( array $screen ): void {
		$problem = self::problem( $screen );
		if ( '' !== $problem ) {
			_doing_it_wrong( __METHOD__, esc_html( $problem ), '1.0.0' );

			return;
		}
		$self = new self( $screen );
		add_action( 'wp_abilities_api_categories_init', array( $self, 'add_category' ) );
		add_action( 'wp_abilities_api_init', array( $self, 'add_abilities' ) );
	}

	/**
	 * What is wrong with a screen's description, for its developer.
	 *
	 * @param array<string, mixed> $screen See register().
	 */
	public static function problem( array $screen ): string {
		foreach ( array( 'namespace', 'id' ) as $name ) {
			if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/D', (string) ( $screen[ $name ] ?? '' ) ) ) {
				return "\"{$name}\" must be lowercase words joined by hyphens.";
			}
		}
		if ( in_array( $screen['namespace'], self::RESERVED, true ) ) {
			return 'This namespace is not allowed. Use the name of the theme or plugin.';
		}
		$blocked = array_intersect( explode( '-', $screen['id'] ), explode( ' ', self::BLOCKED_WORDS ) );
		if ( $blocked ) {
			return 'Agents never run abilities with "' . implode( '", "', $blocked ) . '" in their name. Name the content instead, such as "store-details".';
		}
		if ( '' === (string) ( $screen['label'] ?? '' ) || '' === (string) ( $screen['capability'] ?? '' ) ) {
			return '"label" and "capability" are required.';
		}
		foreach ( array( 'fields', 'read', 'clean', 'save' ) as $name ) {
			if ( ! is_callable( $screen[ $name ] ?? null ) ) {
				return "\"{$name}\" must be callable.";
			}
		}
		return isset( $screen['check'] ) && ! is_callable( $screen['check'] ) ? '"check" must be callable.' : '';
	}

	/**
	 * Register the category that these abilities share.
	 */
	public function add_category(): void {
		if ( ! wp_has_ability_category( self::CATEGORY ) ) {
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => 'תוכן והגדרות האתר',
					'description' => 'מסכי הניהול של התבנית והתוספים שנבנו לאתר.',
				)
			);
		}
	}

	/**
	 * Register the four abilities.
	 */
	public function add_abilities(): void {
		$label  = $this->screen['label'];
		$help   = trim( (string) ( $this->screen['help'] ?? '' ) );
		$fields = $this->fields();
		if ( ! $fields ) {
			return;
		}
		if ( count( $fields ) > self::MAX_ROWS ) {
			_doing_it_wrong( __METHOD__, esc_html( "\"{$this->screen['id']}\" has more than " . self::MAX_ROWS . ' fields, and an agent would see only some of them. Split it.' ), '1.0.0' );
			return;
		}
		$input = array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => array_map( array( $this, 'schema' ), $fields ),
		);
		$list  = array(
			'get'   => array( $label . ': מה מוגדר עכשיו', 'מחזיר את כל השדות של המסך כפי שהם שמורים. קוראים לפני שינוי.', array(), true ),
			'check' => array( $label . ': בדיקת שינוי', 'בודק שינוי בלי לשמור, ומחזיר מה ישתנה או למה אי אפשר. אותם שדות כמו בשמירה.', $input, true ),
			'save'  => array( $label . ': שמירת שינוי', trim( 'משנה רק את השדות שנשלחו; כל השאר נשאר. רשימה נשלחת שלמה. ' . $help ), $input, false ),
			'undo'  => array( $label . ': החזרת שינוי', 'מחזיר שינוי שנשמר מכאן למה שהיה לפניו, רק אם איש לא שינה את אותם שדות מאז. שולחים את אותם שדות וערכים שנשמרו.', $input, false ),
		);
		foreach ( $list as $verb => list( $title, $description, $schema, $read ) ) {
			wp_register_ability(
				$this->screen['namespace'] . '/' . $verb . '-' . $this->screen['id'],
				array(
					'label'               => $title,
					'description'         => $description,
					'category'            => self::CATEGORY,
					'execute_callback'    => array( $this, $verb ),
					'permission_callback' => array( $this, 'allowed' ),
					'output_schema'       => array( 'type' => 'object' ),
					'meta'                => array(
						'annotations' => array(
							'readonly'    => $read,
							'destructive' => false,
							'idempotent'  => 'undo' !== $verb,
						),
					),
				) + ( $schema ? array( 'input_schema' => $schema ) : array() )
			);
		}
	}

	/**
	 * Whether the current user may save this screen.
	 */
	public function allowed(): bool {
		return current_user_can( $this->screen['capability'] );
	}

	/**
	 * What is saved now.
	 *
	 * @return array<string, mixed>
	 */
	public function get(): array {
		return $this->shown( ( $this->screen['read'] )() );
	}

	/**
	 * Check a change without saving it.
	 *
	 * @param array<string, mixed> $input Fields to change.
	 * @return array<string, mixed>
	 */
	public function check( array $input ): array {
		$clean = $this->clean( $input );
		if ( is_wp_error( $clean ) ) {
			return array(
				'ok'     => false,
				'reason' => $clean->get_error_message(),
			);
		}
		$now     = $this->get();
		$after   = $this->shown( $clean );
		$changes = array();
		foreach ( array_keys( $input ) as $key ) {
			if ( $now[ $key ] !== $after[ $key ] ) {
				$changes[ $key ] = array(
					'before' => $now[ $key ],
					'after'  => $after[ $key ],
				);
			}
		}
		return array(
			'ok'      => true,
			'changes' => $changes,
		);
	}

	/**
	 * Save a change.
	 *
	 * @param array<string, mixed> $input Fields to change.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function save( array $input ) {
		$clean = $this->clean( $input );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$before = array_intersect_key( ( $this->screen['read'] )(), $input ) + array_intersect_key( $this->get(), $input );
		( $this->screen['save'] )( $clean );
		$after = array_intersect_key( $this->get(), $input );

		$steps   = $this->steps();
		$steps[] = array(
			'before' => $before,
			'after'  => $after,
		);
		update_option( $this->undo_name(), array_slice( $steps, -self::UNDO_STEPS ), false );

		if ( array_intersect_key( $this->shown( $clean ), $input ) !== $after ) {
			return $this->refuse( 'האתר לא שמר את הערכים כמו שנשלחו. כדאי לבדוק במסך ההגדרות מה נשמר.' );
		}
		return array( 'saved' => true );
	}

	/**
	 * Put back what a change replaced, only while that change is still as it was saved. The change is
	 * known by the fields and values that it sent: a later change of other fields is left alone.
	 *
	 * @param array<string, mixed> $input The fields and values that were saved.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function undo( array $input ) {
		$saved = array_intersect_key( $this->shown( $input ), $input );
		$steps = $this->steps();
		// The screen's fields may be in another order than when they were saved.
		$found = array_keys( array_map( array( $this, 'sorted' ), array_column( $steps, 'after' ) ), $this->sorted( $saved ), true );
		if ( ! $input || ! $found ) {
			return $this->refuse( 'אין מה להחזיר: השינוי הזה לא נעשה מכאן, או שכבר הוחזר.' );
		}
		if ( array_intersect_key( $this->get(), $saved ) !== $saved ) {
			return $this->refuse( 'לא החזרתי: מישהו שינה את השדות האלה מאז.' );
		}
		$before = $steps[ end( $found ) ]['before'];
		$clean  = $this->merged( $before );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$wanted = array_intersect_key( $this->shown( $before ), $saved );
		// Other fields may have changed since, so the old values are checked with what is there now.
		$reason = $this->problem_with( $clean );
		if ( '' !== $reason || array_intersect_key( $this->shown( $clean ), $saved ) !== $wanted ) {
			return $this->refuse( trim( 'לא החזרתי: הערכים הקודמים כבר לא מתאימים למסך. ' . $reason ) );
		}
		( $this->screen['save'] )( $clean );
		if ( array_intersect_key( $this->get(), $saved ) !== $wanted ) {
			return $this->refuse( 'האתר לא החזיר את הערכים הקודמים במלואם. כדאי לבדוק במסך ההגדרות מה נשמר.' );
		}
		unset( $steps[ end( $found ) ] );
		update_option( $this->undo_name(), array_values( $steps ), false );
		return array( 'restored' => true );
	}

	/**
	 * Values by the name of their field.
	 *
	 * @param array<string, mixed> $values Values.
	 * @return array<string, mixed>
	 */
	private function sorted( array $values ): array {
		ksort( $values );
		return $values;
	}

	/**
	 * All values to save: the changed ones clean, every other one exactly as it is saved now. A change
	 * that makes the screen's cleaning alter another field is refused, because nobody approved that.
	 *
	 * @param array<string, mixed> $change Fields to change.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function merged( array $change ) {
		$now   = ( $this->screen['read'] )();
		$clean = ( $this->screen['clean'] )( array_merge( $now, $change ) );
		$same  = ( $this->screen['clean'] )( $now );
		foreach ( array_diff_key( $now, $change ) as $key => $value ) {
			if ( ( $clean[ $key ] ?? null ) !== ( $same[ $key ] ?? null ) ) {
				$field = $this->fields()[ $key ] ?? array();
				return $this->refuse( sprintf( 'השינוי הזה היה משנה גם את «%s». שולחים את שניהם יחד, או משנים במסך ההגדרות.', $field['label'] ?? 'שדה אחר' ) );
			}
			$clean[ $key ] = $value;
		}
		return $clean;
	}

	/**
	 * Why the screen would not save clean values, or an empty string.
	 *
	 * @param array<string, mixed> $clean All values, clean.
	 */
	private function problem_with( array $clean ): string {
		return isset( $this->screen['check'] ) ? (string) ( $this->screen['check'] )( $clean ) : '';
	}

	/**
	 * All the screen's values after a change, cleaned by the screen, or why it cannot be saved.
	 *
	 * @param array<string, mixed> $input Fields to change.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function clean( array $input ) {
		$fields = $this->fields();
		if ( ! $input || array_diff_key( $input, $fields ) ) {
			return $this->refuse( 'צריך לשלוח לפחות שדה אחד, ורק שדות של המסך הזה.' );
		}
		$clean = $this->merged( $input );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$shown = $this->shown( $clean );
		foreach ( $input as $key => $value ) {
			if ( $this->value( $value, $fields[ $key ] ) !== $shown[ $key ] ) {
				return $this->refuse( sprintf( 'הערך של «%s» לא מתאים לשדה: הוא היה נשמר כ-%s.', $fields[ $key ]['label'] ?? $key, wp_json_encode( $shown[ $key ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
			}
		}
		if ( array_intersect_key( $this->get(), $input ) === array_intersect_key( $shown, $input ) ) {
			return $this->refuse( 'אין מה לשנות: הערכים האלה כבר שמורים.' );
		}
		$reason = $this->problem_with( $clean );
		return '' === $reason ? $clean : $this->refuse( $reason );
	}

	/**
	 * The fields that an agent may see: of a known type, not secret, and not held back by "agent" => false.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function fields(): array {
		return $this->open( ( $this->screen['fields'] )() );
	}

	/**
	 * The open ones of some fields.
	 *
	 * @param array<string, array<string, mixed>> $fields Fields.
	 * @return array<string, array<string, mixed>>
	 */
	private function open( array $fields ): array {
		return array_filter(
			$fields,
			fn( $field, $key ) => isset( self::TYPES[ $field['type'] ?? '' ] ) && false !== ( $field['agent'] ?? true ) && ! preg_match( self::SECRET_FIELD, (string) $key )
				// A row is sent whole: with a field that cannot be shown, it would be lost.
				&& ( 'list' !== $field['type'] || ( ! empty( $field['fields'] ) && count( $this->open( $field['fields'] ) ) === count( $field['fields'] ) ) ),
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * JSON schema of a field.
	 *
	 * @param array<string, mixed> $field Field.
	 * @return array<string, mixed>
	 */
	private function schema( array $field ): array {
		$about = array_filter(
			array(
				'title'       => (string) ( $field['label'] ?? '' ),
				'description' => (string) ( $field['help'] ?? '' ),
			)
		);
		$rows  = min( self::MAX_ROWS, (int) ( $field['max_items'] ?? self::MAX_ROWS ) );
		switch ( self::TYPES[ $field['type'] ] ) {
			case 'boolean':
				return $about + array( 'type' => 'boolean' );
			case 'integer':
			case 'number':
				$limits = array_filter(
					array(
						'minimum' => $field['min'] ?? ( in_array( $field['type'], array( 'image', 'category' ), true ) ? 0 : null ),
						'maximum' => $field['max'] ?? null,
					),
					'is_numeric'
				);
				return $about + array( 'type' => self::TYPES[ $field['type'] ] ) + $limits;
			case 'ids':
				return $about + array(
					'type'     => 'array',
					'maxItems' => $rows,
					'items'    => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				);
			case 'list':
				$fields = $this->open( $field['fields'] ?? array() );
				return $about + array(
					'type'     => 'array',
					'maxItems' => $rows,
					'items'    => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						// A whole row, so that nothing in it is filled in or dropped silently.
						'required'             => array_keys( $fields ),
						'properties'           => array_map( array( $this, 'schema' ), $fields ),
					),
				);
		}
		if ( 'select' === $field['type'] ) {
			$options              = $field['options'] ?? array();
			$about['description'] = trim( ( $about['description'] ?? '' ) . ' ' . implode( ', ', array_map( static fn( $value, $name ) => "{$value}: {$name}", array_keys( $options ), $options ) ) );
			return $about + array(
				'type' => 'string',
				'enum' => array_map( 'strval', array_keys( $options ) ),
			);
		}
		return $about + array(
			'type'      => 'string',
			'maxLength' => min( self::MAX_TEXT, (int) ( $field['max_length'] ?? self::MAX_TEXT ) ),
		);
	}

	/**
	 * Values of the open fields, each in its own type, so that they can be compared.
	 *
	 * @param array<string, mixed>                     $values Values.
	 * @param array<string, array<string, mixed>>|null $fields Fields, or null for the screen's.
	 * @return array<string, mixed>
	 */
	private function shown( array $values, ?array $fields = null ): array {
		$shown = array();
		foreach ( $fields ?? $this->fields() as $key => $field ) {
			$shown[ $key ] = $this->value( $values[ $key ] ?? null, $field );
		}
		return $shown;
	}

	/**
	 * One value in its field's type.
	 *
	 * @param mixed                $value Value.
	 * @param array<string, mixed> $field Field.
	 * @return mixed
	 */
	private function value( $value, array $field ) {
		$type = self::TYPES[ $field['type'] ];
		if ( 'ids' === $type ) {
			return array_values( array_map( 'intval', (array) $value ) );
		}
		if ( 'list' === $type ) {
			$fields = $this->open( $field['fields'] ?? array() );
			return array_values( array_map( fn( $row ) => $this->shown( (array) $row, $fields ), (array) $value ) );
		}
		$value = is_scalar( $value ) ? $value : '';
		switch ( $type ) {
			case 'boolean':
				return in_array( $value, array( true, 1, '1', 'yes', 'on', 'true' ), true );
			case 'integer':
				return (int) $value;
			case 'number':
				return (float) $value;
		}
		return trim( str_replace( "\r\n", "\n", (string) $value ) );
	}

	/**
	 * Changes that can still be undone, the last one at the end.
	 *
	 * @return array<int, array{before: array<string, mixed>, after: array<string, mixed>}>
	 */
	private function steps(): array {
		return array_values( array_filter( (array) get_option( $this->undo_name(), array() ), 'is_array' ) );
	}

	/**
	 * Option that keeps them.
	 */
	private function undo_name(): string {
		return str_replace( '-', '_', $this->screen['namespace'] . '_agent_undo_' . $this->screen['id'] );
	}

	/**
	 * A refusal, with a reason for people.
	 *
	 * @param string $reason Reason.
	 */
	private function refuse( string $reason ): \WP_Error {
		return new \WP_Error( 'agent_refused', $reason );
	}
}
