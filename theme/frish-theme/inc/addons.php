<?php
/**
 * Extras offered on a product's page, such as a mattress for a bed. Each extra is a product of
 * its own, chosen in the "Linked products" tab, and goes into the cart beside the main one.
 *
 * @package Frish
 */

defined( 'ABSPATH' ) || exit;

const FRISH_ADDONS     = '_frish_addons';
const FRISH_ADDONS_ONE = '_frish_addons_one';

/**
 * Extras of a product that can be bought now.
 *
 * @param int $product_id Product ID.
 * @return WC_Product[]
 */
function frish_addons( int $product_id ): array {
	$ids = array_filter( array_map( 'absint', (array) get_post_meta( $product_id, FRISH_ADDONS, true ) ) );
	return array_filter( array_map( 'wc_get_product', $ids ), static fn( $extra ) => $extra && $extra->is_type( 'simple' ) && $extra->is_purchasable() && $extra->is_in_stock() );
}

/**
 * Name of an extra, without the word that marks it in the products list.
 *
 * @param WC_Product $extra Extra.
 */
function frish_addon_name( WC_Product $extra ): string {
	return (string) preg_replace( '/^תוספת:\s*/u', '', $extra->get_name() );
}

/**
 * Print the extras inside the buying form.
 */
function frish_print_addons(): void {
	global $product;
	$extras = $product instanceof WC_Product ? frish_addons( $product->get_id() ) : array();
	// Above the combinations, where there are any.
	if ( ! $extras || $product->is_type( 'variable' ) !== doing_action( 'woocommerce_before_variations_form' ) ) {
		return;
	}
	$one = count( $extras ) > 1 && 'yes' === get_post_meta( $product->get_id(), FRISH_ADDONS_ONE, true );
	echo '<fieldset class="addons"' . ( $one ? ' data-one' : '' ) . '><legend>' . esc_html__( 'להוסיף להזמנה?', 'frish-theme' ) . ( $one ? ' <small>' . esc_html__( 'אפשר לבחור אחת', 'frish-theme' ) . '</small>' : '' ) . '</legend>';
	foreach ( $extras as $extra ) {
		printf(
			'<label class="addons__item"><input type="checkbox" name="frish_addons[]" value="%1$d"><span>%2$s</span><b>+ %3$s</b></label>',
			absint( $extra->get_id() ),
			esc_html( frish_addon_name( $extra ) ),
			wp_kses_post( wc_price( wc_get_price_to_display( $extra ) ) )
		);
	}
	echo '</fieldset>';
}
add_action( 'woocommerce_before_variations_form', 'frish_print_addons' );
add_action( 'woocommerce_before_add_to_cart_button', 'frish_print_addons' );

/**
 * When the buying form is sent without a script, add the extras that were marked in it.
 *
 * @param string $key        Cart item key.
 * @param int    $product_id Product that was added.
 */
function frish_add_addons( $key, $product_id ): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce's own form for adding to the cart, which has no nonce.
	$chosen = isset( $_POST['frish_addons'] ) ? array_map( 'absint', (array) $_POST['frish_addons'] ) : array();
	if ( ! $chosen ) {
		return;
	}
	remove_action( 'woocommerce_add_to_cart', 'frish_add_addons' );
	$allowed = array_map( static fn( $extra ) => $extra->get_id(), frish_addons( (int) $product_id ) );
	$chosen  = array_intersect( $allowed, $chosen );
	foreach ( 'yes' === get_post_meta( $product_id, FRISH_ADDONS_ONE, true ) ? array_slice( $chosen, 0, 1 ) : $chosen as $id ) {
		WC()->cart->add_to_cart( $id );
	}
}
add_action( 'woocommerce_add_to_cart', 'frish_add_addons', 10, 2 );

/**
 * Fields in the "Linked products" tab.
 */
function frish_addons_fields(): void {
	global $post;
	$ids = array_filter( array_map( 'absint', (array) get_post_meta( $post->ID, FRISH_ADDONS, true ) ) );
	?>
	<div class="options_group">
		<p class="form-field">
			<label for="frish_addons"><?php esc_html_e( 'תוספות להזמנה', 'frish-theme' ); ?></label>
			<select class="wc-product-search" multiple="multiple" style="width: 50%;" id="frish_addons" name="frish_addons_ids[]" data-placeholder="<?php esc_attr_e( 'חיפוש מוצר…', 'frish-theme' ); ?>" data-action="woocommerce_json_search_products" data-exclude="<?php echo absint( $post->ID ); ?>">
				<?php foreach ( array_filter( array_map( 'wc_get_product', $ids ) ) as $extra ) : ?>
					<option value="<?php echo absint( $extra->get_id() ); ?>" selected><?php echo esc_html( wp_strip_all_tags( $extra->get_formatted_name() ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php echo wc_help_tip( __( 'מוצרים שמוצעים בעמוד המוצר תחת "להוסיף להזמנה?". השם והמחיר נלקחים מהמוצר עצמו.', 'frish-theme' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WooCommerce. ?>
		</p>
		<?php
		woocommerce_wp_checkbox(
			array(
				'id'          => FRISH_ADDONS_ONE,
				'label'       => __( 'תוספת אחת בלבד', 'frish-theme' ),
				'description' => __( 'אפשר לבחור רק אחת מהתוספות', 'frish-theme' ),
			)
		);
		?>
	</div>
	<?php
}
add_action( 'woocommerce_product_options_related', 'frish_addons_fields' );

/**
 * Save the fields. WooCommerce has checked the nonce and the permission.
 *
 * @param WC_Product $product Product being saved.
 */
function frish_save_addons( $product ): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$product->update_meta_data( FRISH_ADDONS, isset( $_POST['frish_addons_ids'] ) ? array_values( array_filter( array_map( 'absint', (array) $_POST['frish_addons_ids'] ) ) ) : array() );
	$product->update_meta_data( FRISH_ADDONS_ONE, isset( $_POST[ FRISH_ADDONS_ONE ] ) ? 'yes' : 'no' );
	// phpcs:enable
}
add_action( 'woocommerce_admin_process_product_object', 'frish_save_addons' );
