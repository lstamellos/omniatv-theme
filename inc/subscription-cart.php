<?php
/**
 * Below the cart and above the checkout: change the amount, the frequency and
 * the duration of the support product (inc/subscription-frequency.php) before
 * paying, instead of adding it a second time.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/* A must-use plugin of a site that did this before the theme did wins. */
if ( function_exists( 'otv_edit_panels' ) ) {
	return;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! otv_sub_product_id() || ! function_exists( 'is_cart' ) || ! ( is_cart() || is_checkout() ) ) {
			return;
		}
		otv_sub_style();
		$path = 'assets/js/subscription-cart.js';
		wp_enqueue_script( 'omniatv-subscription-cart', OTV_URI . '/' . $path, array(), otv_asset_version( $path ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

/*
 * The line is replaced by a new one that passes the same checks as the product
 * page. If they refuse it, the old line comes back.
 */
add_action(
	'wp_loaded',
	static function () {
		if ( empty( $_POST['otv_edit_key'] ) || ! otv_sub_product_id() || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$back = 'checkout' === ( $_POST['otv_edit_from'] ?? '' ) ? wc_get_checkout_url() : wc_get_cart_url();
		$key  = sanitize_key( wp_unslash( $_POST['otv_edit_key'] ) );
		$item = WC()->cart->get_cart_item( $key );
		$ok   = isset( $_POST['otv_edit_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['otv_edit_nonce'] ) ), 'otv_edit_' . $key );
		if ( ! $ok || ! $item || otv_sub_product_id() !== (int) $item['product_id'] ) {
			wc_add_notice( __( 'The subscription was not updated. Please try again.', 'omniatv-theme' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		/* A single payment has no duration. */
		if ( 'month' !== ( $_POST['otv_frequency'] ?? '' ) || empty( $_POST['wps_wsp_expiry_number'] ) ) {
			unset( $_POST['wps_wsp_expiry_number'], $_POST['wps_wsp_expiry_number_interval'], $_REQUEST['wps_wsp_expiry_number'], $_REQUEST['wps_wsp_expiry_number_interval'] );
		}
		$id  = otv_sub_product_id();
		$qty = (int) $item['quantity'];
		/* Removed first: the subscriptions plugin checks what the cart already holds. */
		WC()->cart->remove_cart_item( $key );
		$new = apply_filters( 'woocommerce_add_to_cart_validation', true, $id, $qty ) ? WC()->cart->add_to_cart( $id, $qty ) : false;
		if ( $new ) {
			wc_add_notice( __( 'The subscription was updated.', 'omniatv-theme' ) );
		} else {
			WC()->cart->restore_cart_item( $key );
		}
		WC()->cart->calculate_totals();
		WC()->cart->set_session();
		wp_safe_redirect( $back );
		exit;
	},
	30
);

/** One form per line of the product. */
function otv_cartedit_forms( string $from ): void {
	$id = otv_sub_product_id();
	if ( ! $id || ! WC()->cart ) {
		return;
	}
	$durations = function_exists( 'wps_wsp_check_allow_expiry_by_customer' ) && wps_wsp_check_allow_expiry_by_customer();
	$min       = get_post_meta( $id, '_alg_wc_product_open_pricing_min_price', true );
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( $id !== (int) $item['product_id'] ) {
			continue;
		}
		$once = 'once' === ( $item['otv_frequency'] ?? '' );
		$uid  = 'otv-edit-' . $key;
		?>
		<form class="otv-edit" method="post" action="<?php echo esc_url( 'checkout' === $from ? wc_get_checkout_url() : wc_get_cart_url() ); ?>">
			<p class="otv-edit__title"><?php esc_html_e( 'Your subscription', 'omniatv-theme' ); ?></p>
			<input type="hidden" name="otv_edit_key" value="<?php echo esc_attr( $key ); ?>">
			<input type="hidden" name="otv_edit_from" value="<?php echo esc_attr( $from ); ?>">
			<?php wp_nonce_field( 'otv_edit_' . $key, 'otv_edit_nonce', false ); ?>
			<div class="otv-edit__row">
				<span><label for="<?php echo esc_attr( $uid ); ?>-a"><?php esc_html_e( 'Amount', 'omniatv-theme' ); ?></label>
				<input type="number" id="<?php echo esc_attr( $uid ); ?>-a" name="alg_open_price" required step="any" min="<?php echo esc_attr( $min ? $min : 1 ); ?>" value="<?php echo esc_attr( $item['alg_open_price'] ?? '' ); ?>"> &euro;</span>
				<fieldset class="otv-seg">
					<legend class="screen-reader-text"><?php esc_html_e( 'Frequency', 'omniatv-theme' ); ?></legend>
					<label><input type="radio" name="otv_frequency" value="once" required <?php checked( $once ); ?>><span><?php esc_html_e( 'Once', 'omniatv-theme' ); ?></span></label>
					<label><input type="radio" name="otv_frequency" value="month" required <?php checked( ! $once ); ?>><span><?php esc_html_e( 'Every month', 'omniatv-theme' ); ?></span></label>
				</fieldset>
			</div>
			<?php if ( $durations ) : ?>
			<div class="otv-edit__row otv-edit__expiry">
				<input type="hidden" name="wps_wsp_before_atc_nonce" value="<?php echo esc_attr( wp_create_nonce( 'wps_wsp_before_atc_nonce' ) ); ?>">
				<input type="hidden" name="wps_wsp_expiry_number_interval" value="month">
				<span><label for="<?php echo esc_attr( $uid ); ?>-d"><?php esc_html_e( 'Duration', 'omniatv-theme' ); ?></label>
				<input type="number" id="<?php echo esc_attr( $uid ); ?>-d" name="wps_wsp_expiry_number" min="1" step="1" placeholder="<?php esc_attr_e( 'no end', 'omniatv-theme' ); ?>" value="<?php echo esc_attr( $item['product_meta']['meta_data']['wps_wsp_expiry_number'] ?? '' ); ?>"> <?php esc_html_e( 'months', 'omniatv-theme' ); ?></span>
			</div>
			<?php endif; ?>
			<div class="otv-edit__row"><button type="submit" class="button wp-element-button"><?php esc_html_e( 'Update', 'omniatv-theme' ); ?></button></div>
		</form>
		<?php
	}
}

add_action( 'woocommerce_before_cart_collaterals', static function () { otv_cartedit_forms( 'cart' ); } );
add_action( 'woocommerce_before_checkout_form', static function () { otv_cartedit_forms( 'checkout' ); }, 20 );
