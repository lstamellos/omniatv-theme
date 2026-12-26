<?php
/**
 * In the cart and checkout: the amount, the frequency and the duration of the
 * support product (inc/subscription-frequency.php) are fields of its own line,
 * so it is changed there instead of being added a second time. In the cart,
 * "Update cart" applies them together with the rest of the cart.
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
		if ( ! is_checkout() ) {
			return;
		}
		$path = 'assets/js/subscription-cart.js';
		wp_enqueue_script( 'omniatv-subscription-cart', OTV_URI . '/' . $path, array(), otv_asset_version( $path ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

function otv_line_is_editable( $item ): bool {
	$id = otv_sub_product_id();
	return $id && $id === (int) ( $item['product_id'] ?? 0 );
}

function otv_line_durations(): bool {
	return function_exists( 'wps_wsp_check_allow_expiry_by_customer' ) && wps_wsp_check_allow_expiry_by_customer();
}

/**
 * The fields of one line. In the cart they belong to the cart's own form; in
 * the checkout to the form named $form, which sits outside the checkout form.
 */
function otv_line_fields( string $key, array $item, string $form = '' ): string {
	$name  = 'otv_line[' . $key . ']';
	$owner = $form ? ' form="' . esc_attr( $form ) . '"' : '';
	$min   = get_post_meta( otv_sub_product_id(), '_alg_wc_product_open_pricing_min_price', true );
	$once  = 'once' === ( $item['otv_frequency'] ?? '' );
	$radio = static function ( string $value, bool $checked ) use ( $name, $owner ): string {
		return '<label><input type="radio" name="' . esc_attr( $name ) . '[frequency]" value="' . esc_attr( $value ) . '"' . $owner . checked( $checked, true, false ) . '>'
			. '<span>' . esc_html( otv_sub_frequency_label( $value ) ) . '</span></label>';
	};

	/* The "qty" class makes Enter update the cart instead of applying a coupon. */
	$html = '<div class="otv-line">'
		. '<label class="otv-line__field"><span class="screen-reader-text">' . esc_html__( 'Amount', 'omniatv-theme' ) . '</span>'
		. '<input type="number" class="qty" name="' . esc_attr( $name ) . '[amount]"' . $owner . ' required step="any" min="' . esc_attr( $min ? $min : 1 ) . '" value="' . esc_attr( $item['alg_open_price'] ?? '' ) . '"> ' . esc_html( get_woocommerce_currency_symbol() ) . '</label>'
		. '<fieldset class="otv-seg"><legend class="screen-reader-text">' . esc_html__( 'Frequency', 'omniatv-theme' ) . '</legend>'
		. $radio( 'once', $once ) . $radio( 'month', ! $once )
		. '</fieldset>';
	if ( otv_line_durations() ) {
		$html .= '<label class="otv-line__field otv-line__expiry">' . esc_html__( 'Duration', 'omniatv-theme' )
			. ' <input type="number" class="qty" name="' . esc_attr( $name ) . '[months]"' . $owner . ' min="1" step="1" placeholder="' . esc_attr__( 'no end', 'omniatv-theme' ) . '" value="' . esc_attr( $item['product_meta']['meta_data']['wps_wsp_expiry_number'] ?? '' ) . '"> '
			. esc_html__( 'months', 'omniatv-theme' ) . '</label>';
	}
	if ( $form ) {
		$html .= '<button type="submit" class="button wp-element-button" form="' . esc_attr( $form ) . '">' . esc_html__( 'Update', 'omniatv-theme' ) . '</button>';
	}
	return $html . '</div>';
}

add_action(
	'woocommerce_after_cart_item_name',
	static function ( $item, $key ) {
		if ( otv_line_is_editable( $item ) ) {
			echo otv_line_fields( (string) $key, $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
		}
	},
	10,
	2
);

add_filter(
	'woocommerce_checkout_cart_item_quantity',
	static function ( $html, $item, $key ) {
		return otv_line_is_editable( $item ) ? $html . otv_line_fields( (string) $key, $item, 'otv-lines' ) : $html;
	},
	10,
	3
);

/* The fields already say how often, so the text line would repeat them. */
add_filter(
	'woocommerce_get_item_data',
	static function ( $data, $item ) {
		if ( ! otv_line_is_editable( $item ) || ! ( is_cart() || is_checkout() ) ) {
			return $data;
		}
		return array_filter(
			$data,
			static function ( $row ) {
				return __( 'Frequency', 'omniatv-theme' ) !== ( $row['key'] ?? '' );
			}
		);
	},
	20,
	2
);

add_action(
	'woocommerce_before_checkout_form',
	static function () {
		if ( ! otv_sub_product_id() ) {
			return;
		}
		echo '<form id="otv-lines" method="post" action="' . esc_url( wc_get_checkout_url() ) . '">';
		wp_nonce_field( 'otv_lines', 'otv_lines_nonce', false );
		echo '</form>';
	},
	20
);

/*
 * The subscriptions plugin adds a "recurring total" block under the order's
 * totals, which reads like a second total. The lines of the support product
 * already say how often, so the block is left out unless the cart also holds
 * another subscription.
 */
add_action(
	'woocommerce_review_order_after_order_total',
	static function () {
		global $wp_filter;
		if ( ! otv_sub_product_id() || otv_cart_has_other_subscription() ) {
			return;
		}
		/* The plugin keeps no reference to its object, so it is looked up in the hook. */
		foreach ( $wp_filter['woocommerce_review_order_after_order_total']->callbacks[10] ?? array() as $callback ) {
			if ( is_array( $callback['function'] ) && 'wps_sfw_show_recurring_information' === $callback['function'][1] ) {
				remove_action( 'woocommerce_review_order_after_order_total', $callback['function'], 10 );
			}
		}
	},
	1
);

function otv_cart_has_other_subscription(): bool {
	foreach ( WC()->cart->get_cart() as $item ) {
		$id = (int) ( empty( $item['variation_id'] ) ? $item['product_id'] : $item['variation_id'] );
		if ( ! otv_line_is_editable( $item ) && 'yes' === get_post_meta( $id, '_wps_sfw_product', true ) ) {
			return true;
		}
	}
	return false;
}

/* The checkout shows only subtotals, so a monthly one says it there. */
add_filter(
	'woocommerce_cart_item_subtotal',
	static function ( $html, $item ) {
		return is_checkout() && otv_line_is_editable( $item ) && 'month' === ( $item['otv_frequency'] ?? '' )
			? '<span style="white-space:nowrap">' . $html . ' ' . esc_html__( '/ month', 'omniatv-theme' ) . '</span>'
			: $html;
	},
	20,
	2
);

/* "Update cart": WooCommerce has checked its nonce and set the quantities. */
add_filter(
	'woocommerce_update_cart_action_cart_updated',
	static function ( $updated ) {
		return otv_lines_apply() || $updated;
	}
);

/* The checkout's button. */
add_action(
	'wp_loaded',
	static function () {
		if ( ! isset( $_POST['otv_lines_nonce'] ) || ! otv_sub_product_id() || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['otv_lines_nonce'] ) ), 'otv_lines' ) ) {
			wc_add_notice( __( 'The subscription was not updated. Please try again.', 'omniatv-theme' ), 'error' );
		} elseif ( otv_lines_apply() ) {
			WC()->cart->calculate_totals();
			wc_add_notice( __( 'The subscription was updated.', 'omniatv-theme' ) );
		}
		WC()->cart->set_session();
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	},
	30
);

/** Applies the posted fields to their lines. True if any line changed. */
function otv_lines_apply(): bool {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- both callers check a nonce; each value is sanitized below.
	$posted = isset( $_POST['otv_line'] ) && is_array( $_POST['otv_line'] ) ? wp_unslash( $_POST['otv_line'] ) : array();
	$changed = false;
	foreach ( $posted as $key => $fields ) {
		$key  = sanitize_key( $key );
		$item = WC()->cart->get_cart_item( $key );
		if ( ! $item || ! otv_line_is_editable( $item ) || ! is_array( $fields ) ) {
			continue;
		}
		$amount    = wc_format_decimal( sanitize_text_field( $fields['amount'] ?? '' ) );
		$frequency = 'month' === ( $fields['frequency'] ?? '' ) ? 'month' : 'once';
		/* A single payment has no duration. */
		$months = 'month' === $frequency ? absint( $fields['months'] ?? 0 ) : 0;
		$old    = (int) ( $item['product_meta']['meta_data']['wps_wsp_expiry_number'] ?? 0 );
		$same   = (float) $amount === (float) ( $item['alg_open_price'] ?? 0 )
			&& ( $item['otv_frequency'] ?? '' ) === $frequency
			&& ( ! otv_line_durations() || $months === $old );
		if ( ! $same && otv_line_replace( $key, (int) $item['quantity'], $amount, $frequency, $months ) ) {
			$changed = true;
		}
	}
	return $changed;
}

/*
 * The line is replaced by a new one that passes the same checks as the product
 * page, reading the same fields. If they refuse it, the old line comes back.
 * Either way it keeps its place in the cart.
 */
function otv_line_replace( string $key, int $quantity, string $amount, string $frequency, int $months ): bool {
	$post    = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$fields  = array(
		'alg_open_price' => $amount,
		'otv_frequency'  => $frequency,
	);
	if ( $months ) {
		$fields['wps_wsp_expiry_number']          = (string) $months;
		$fields['wps_wsp_expiry_number_interval'] = 'month';
		$fields['wps_wsp_before_atc_nonce']       = wp_create_nonce( 'wps_wsp_before_atc_nonce' );
	}
	$_POST    = array_merge( $_POST, $fields ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$_REQUEST = array_merge( $_REQUEST, $fields ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$id    = otv_sub_product_id();
	$order = array_keys( WC()->cart->get_cart() );
	/* Removed first: the subscriptions plugin checks what the cart already holds. */
	WC()->cart->remove_cart_item( $key );
	$new = apply_filters( 'woocommerce_add_to_cart_validation', true, $id, $quantity ) ? WC()->cart->add_to_cart( $id, $quantity ) : false;
	if ( ! $new ) {
		WC()->cart->restore_cart_item( $key );
	}
	$_POST    = $post;
	$_REQUEST = $request;

	$cart  = WC()->cart->get_cart();
	$lines = array();
	foreach ( $order as $was ) {
		$now = $was === $key && $new ? $new : $was;
		if ( isset( $cart[ $now ] ) ) {
			$lines[ $now ] = $cart[ $now ];
		}
	}
	WC()->cart->set_cart_contents( $lines + $cart );
	return (bool) $new;
}
