<?php
/**
 * The contact form: in the footer of every page, and with a message on the contact page.
 *
 * Pages are fully cached, so the script fetches a fresh token before sending. Without
 * JavaScript the form posts to admin-post.php. Messages are emailed and not stored.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

const FRISH_CONTACT_ACTION = 'frish_contact';

/**
 * Text fields of the form: label, input type and autocomplete name.
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function frish_contact_fields(): array {
	return array(
		'name'  => array( __( 'שם', 'frish-theme' ), 'text', 'name' ),
		'email' => array( __( 'אימייל', 'frish-theme' ), 'email', 'email' ),
		'phone' => array( __( 'טלפון', 'frish-theme' ), 'tel', 'tel' ),
	);
}

/**
 * Status messages.
 *
 * @return array<string, string>
 */
function frish_contact_messages(): array {
	return array(
		'sent'    => __( 'תודה, ההודעה נשלחה.', 'frish-theme' ),
		'invalid' => __( 'יש למלא את כל שדות החובה בפרטים תקינים, ולאשר את התקנון ומדיניות הפרטיות.', 'frish-theme' ),
		'limited' => __( 'נשלחו יותר מדי הודעות. אפשר לנסות שוב בעוד כמה דקות.', 'frish-theme' ),
		'expired' => __( 'העמוד היה פתוח זמן רב. אפשר לשלוח שוב.', 'frish-theme' ),
		'error'   => __( 'ההודעה לא נשלחה. אפשר לנסות שוב או להתקשר אלינו.', 'frish-theme' ),
		'sending' => __( 'שולח…', 'frish-theme' ),
	);
}

/**
 * Register the token and submit routes. Both are public: the form is for anonymous visitors.
 */
function frish_contact_routes(): void {
	register_rest_route(
		'frish/v1',
		'/contact',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => static fn() => frish_contact_response( array( 'token' => wp_create_nonce( FRISH_CONTACT_ACTION ) ) ),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => static fn( WP_REST_Request $request ) => (bool) wp_verify_nonce( (string) $request['token'], FRISH_CONTACT_ACTION ),
				'callback'            => static fn( WP_REST_Request $request ) => frish_contact_response( array( 'status' => frish_contact_process( $request->get_params() ) ) ),
			),
		)
	);
}
add_action( 'rest_api_init', 'frish_contact_routes' );

/**
 * REST response that no cache may keep.
 *
 * @param array<string, string> $data Response data.
 */
function frish_contact_response( array $data ): WP_REST_Response {
	return new WP_REST_Response( $data, 200, array( 'Cache-Control' => 'no-store, private' ) );
}

/**
 * Submission without JavaScript.
 */
function frish_contact_post(): void {
	$token  = isset( $_POST['token'] ) ? sanitize_key( $_POST['token'] ) : '';
	$status = 'expired';
	if ( wp_verify_nonce( $token, FRISH_CONTACT_ACTION ) ) {
		$status = frish_contact_process( wp_unslash( $_POST ) );
	}
	$back = wp_get_referer();
	wp_safe_redirect( add_query_arg( 'contact', $status, $back ? $back : home_url( '/' ) ) . '#contact' );
	exit;
}
add_action( 'admin_post_' . FRISH_CONTACT_ACTION, 'frish_contact_post' );
add_action( 'admin_post_nopriv_' . FRISH_CONTACT_ACTION, 'frish_contact_post' );

/**
 * One text field of the submission; anything that is not text counts as empty.
 *
 * @param array<string, mixed> $data Submitted fields.
 * @param string               $key  Field name.
 */
function frish_contact_field( array $data, string $key ): string {
	return is_scalar( $data[ $key ] ?? '' ) ? trim( (string) ( $data[ $key ] ?? '' ) ) : '';
}

/**
 * Validate and send one message.
 *
 * @param array<string, mixed> $data Submitted fields, unslashed.
 * @return string Key of frish_contact_messages().
 */
function frish_contact_process( array $data ): string {
	// Honeypot: only bots fill this field. Report success so they do not retry.
	if ( '' !== frish_contact_field( $data, 'company' ) ) {
		return 'sent';
	}
	$name  = mb_substr( sanitize_text_field( frish_contact_field( $data, 'name' ) ), 0, 100 );
	$email = sanitize_email( frish_contact_field( $data, 'email' ) );
	$phone = mb_substr( preg_replace( '/[^0-9+\-\s()]/', '', frish_contact_field( $data, 'phone' ) ), 0, 30 );
	$words = mb_substr( sanitize_textarea_field( frish_contact_field( $data, 'message' ) ), 0, 3000 );
	// Without a message there has to be a phone number to call back.
	$phone_ok = strlen( preg_replace( '/\D/', '', $phone ) ) >= 9 || ( '' === $phone && '' !== $words );
	if ( '' === $name || ! is_email( $email ) || ! $phone_ok || '' === frish_contact_field( $data, 'consent' ) ) {
		return 'invalid';
	}
	if ( ! frish_contact_within_limit() ) {
		return 'limited';
	}

	$about = absint( frish_contact_field( $data, 'product' ) );
	$about = $about && 'product' === get_post_type( $about ) && 'publish' === get_post_status( $about ) ? $about : 0;
	$to    = sanitize_email( frish_option( 'contact_recipient' ) );
	$body  = sprintf(
		/* translators: 1: name, 2: email, 3: phone. */
		__( "שם: %1\$s\nאימייל: %2\$s\nטלפון: %3\$s", 'frish-theme' ),
		$name,
		$email,
		$phone
	);
	if ( $about ) {
		$body .= "\n" . __( 'מוצר:', 'frish-theme' ) . ' ' . html_entity_decode( get_the_title( $about ), ENT_QUOTES ) . "\n" . get_permalink( $about );
	}
	if ( '' !== $words ) {
		$body .= "\n\n" . $words;
	}
	$sent = wp_mail( $to ? $to : get_option( 'admin_email' ), __( 'פנייה חדשה מהאתר', 'frish-theme' ), $body, array( 'Reply-To: ' . $email ) );
	return $sent ? 'sent' : 'error';
}

/**
 * Count this message: up to 5 per visitor in 10 minutes and 60 per hour for the whole site.
 */
function frish_contact_within_limit(): bool {
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$limits = array(
		'frish_cf_' . substr( wp_hash( $ip ), 0, 20 ) => array( 5, 10 * MINUTE_IN_SECONDS ),
		'frish_cf_all_' . gmdate( 'YmdH' )            => array( 60, HOUR_IN_SECONDS ),
	);
	foreach ( $limits as $key => $limit ) {
		if ( (int) get_transient( $key ) >= $limit[0] ) {
			return false;
		}
	}
	foreach ( $limits as $key => $limit ) {
		set_transient( $key, (int) get_transient( $key ) + 1, $limit[1] );
	}
	return true;
}

/**
 * Print the words the visitor agrees to. A page that is not published yet is named without a link.
 */
function frish_contact_consent(): void {
	$terms = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'terms' ) : 0;
	$pages = array(
		array( $terms > 0 && 'publish' === get_post_status( $terms ) ? get_permalink( $terms ) : '', __( 'התקנון', 'frish-theme' ) ),
		array( get_privacy_policy_url(), __( 'מדיניות הפרטיות', 'frish-theme' ) ),
	);
	esc_html_e( 'קראתי ואני מאשר/ת את', 'frish-theme' );
	foreach ( $pages as $index => list( $url, $name ) ) {
		echo $index ? ' ' . esc_html__( 'ואת', 'frish-theme' ) . ' ' : ' ';
		if ( $url ) {
			printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $name ) );
		} else {
			echo esc_html( $name );
		}
	}
}

/**
 * Print the form. A page has one form: on the contact page it takes the place of the footer's.
 *
 * @param bool $message Whether to ask for a message. The phone is then not required.
 */
function frish_contact_form( bool $message = false ): void {
	$messages = frish_contact_messages();
	$status   = isset( $_GET['contact'] ) ? sanitize_key( $_GET['contact'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	?>
	<form class="contact-form<?php echo $message ? ' contact-form--full' : ''; ?>" id="contact" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" aria-labelledby="contact-title"
		data-endpoint="<?php echo esc_url( rest_url( 'frish/v1/contact' ) ); ?>" data-messages="<?php echo esc_attr( wp_json_encode( $messages ) ); ?>">
		<h2 class="contact-form__title" id="contact-title"><?php esc_html_e( 'יצירת', 'frish-theme' ); ?> <span><?php esc_html_e( 'קשר', 'frish-theme' ); ?></span></h2>
		<input type="hidden" name="action" value="<?php echo esc_attr( FRISH_CONTACT_ACTION ); ?>">
		<input type="hidden" name="token" value="<?php echo esc_attr( wp_create_nonce( FRISH_CONTACT_ACTION ) ); ?>">
		<?php if ( is_singular( 'product' ) ) : ?>
			<input type="hidden" name="product" value="<?php echo absint( get_queried_object_id() ); ?>">
		<?php endif; ?>
		<div hidden><label><?php esc_html_e( 'נא להשאיר ריק', 'frish-theme' ); ?> <input type="text" name="company" tabindex="-1" autocomplete="off"></label></div>
		<div class="contact-form__fields">
			<?php
			foreach ( frish_contact_fields() as $key => $field ) :
				$optional = $message && 'phone' === $key;
				$field[0] = $optional ? __( 'טלפון (לא חובה)', 'frish-theme' ) : $field[0];
				?>
				<label class="screen-reader-text" for="<?php echo esc_attr( "contact-{$key}" ); ?>"><?php echo esc_html( $field[0] ); ?></label>
				<input class="contact-form__input" id="<?php echo esc_attr( "contact-{$key}" ); ?>" type="<?php echo esc_attr( $field[1] ); ?>" name="<?php echo esc_attr( $key ); ?>" autocomplete="<?php echo esc_attr( $field[2] ); ?>" placeholder="<?php echo esc_attr( $field[0] ); ?>" maxlength="100"<?php echo $optional ? '' : ' required'; ?>>
			<?php endforeach; ?>
			<?php if ( $message ) : ?>
				<label class="screen-reader-text" for="contact-message"><?php esc_html_e( 'הודעה', 'frish-theme' ); ?></label>
				<textarea class="contact-form__input" id="contact-message" name="message" rows="6" maxlength="3000" placeholder="<?php esc_attr_e( 'הודעה', 'frish-theme' ); ?>" required></textarea>
			<?php endif; ?>
			<?php if ( ! $message ) : ?>
				<button class="contact-form__submit" type="submit"><?php esc_html_e( 'שליחה', 'frish-theme' ); ?></button>
			<?php endif; ?>
		</div>
		<p class="contact-form__consent">
			<input type="checkbox" id="contact-consent" name="consent" value="1" required>
			<label for="contact-consent"><?php frish_contact_consent(); ?></label>
		</p>
		<?php if ( $message ) : ?>
			<button class="contact-form__submit" type="submit"><?php esc_html_e( 'שליחה', 'frish-theme' ); ?></button>
		<?php endif; ?>
		<p class="contact-form__status" role="status"><?php echo esc_html( $messages[ $status ] ?? '' ); ?></p>
	</form>
	<?php
}
