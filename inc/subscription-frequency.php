<?php
/**
 * One open price product that is paid either every month or once (Subscriptions
 * For WooCommerce with Product Open Pricing), and a short form for it:
 * [otv_support_form]. Off until the product is set in Appearance → Theme
 * settings. The functions are also what inc/subscription-cart.php and
 * inc/subscription-switch.php read the product from.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/*
 * The form of [otv_support_form] sits in cached pages, where a nonce of the
 * subscriptions plugin goes stale and the plugin then drops the addition to the
 * cart without a word. It gets a fresh one here, when the form arrives. Adding
 * to the cart has no nonce in WooCommerce either.
 */
add_action(
	'wp_loaded',
	static function () {
		if ( isset( $_POST['otv_support_form'], $_POST['add-to-cart'] ) && absint( $_POST['add-to-cart'] ) === otv_sub_product_id() ) { // phpcs:ignore WordPress.Security.NonceVerification
			$_POST['wps_wsp_before_atc_nonce']    = wp_create_nonce( 'wps_wsp_before_atc_nonce' );
			$_REQUEST['wps_wsp_before_atc_nonce'] = $_POST['wps_wsp_before_atc_nonce'];
		}
	},
	5
);

/** The product, or 0. */
function otv_sub_product_id(): int {
	return absint( get_option( 'otv_support_product', 0 ) );
}

add_action(
	'init',
	static function () {
		if ( ! otv_sub_product_id() ) {
			return;
		}

		/* The choice on the product page. A preset comes only from the link (?otv_frequency=month). */
		add_action(
			'woocommerce_before_add_to_cart_button',
			static function () {
				global $product;
				if ( ! $product || otv_sub_product_id() !== $product->get_id() ) {
					return;
				}
				$preset = otv_sub_frequency_request();
				?>
				<fieldset class="otv-frequency" style="border:0;padding:0;margin:0 0 1em">
					<label style="display:inline-block;margin-right:1.5em"><input type="radio" name="otv_frequency" value="month" required <?php checked( $preset, 'month' ); ?>> <?php esc_html_e( 'Every month', 'omniatv-theme' ); ?></label>
					<label style="display:inline-block"><input type="radio" name="otv_frequency" value="once" required <?php checked( $preset, 'once' ); ?>> <?php esc_html_e( 'Once', 'omniatv-theme' ); ?></label>
				</fieldset>
				<?php
			}
		);

		add_filter(
			'woocommerce_add_to_cart_validation',
			static function ( $ok, $product_id ) {
				if ( otv_sub_product_id() === (int) $product_id && ! otv_sub_frequency_request() ) {
					wc_add_notice( __( 'Choose whether the payment is every month or only once.', 'omniatv-theme' ), 'error' );
					return false;
				}
				/* A single payment has no duration, whatever the form sent. */
				if ( otv_sub_product_id() === (int) $product_id && 'once' === otv_sub_frequency_request() ) {
					unset( $_POST['wps_wsp_expiry_number'], $_REQUEST['wps_wsp_expiry_number'] ); // phpcs:ignore WordPress.Security.NonceVerification
				}
				return $ok;
			},
			20,
			2
		);

		add_filter(
			'woocommerce_add_cart_item_data',
			static function ( $data, $product_id ) {
				if ( otv_sub_product_id() === (int) $product_id && otv_sub_frequency_request() ) {
					$data['otv_frequency'] = otv_sub_frequency_request();
				}
				return $data;
			},
			10,
			2
		);

		add_filter( 'woocommerce_add_cart_item', 'otv_sub_mark_once', 5 );
		add_filter( 'woocommerce_get_cart_item_from_session', 'otv_sub_mark_once', 5 );

		add_filter(
			'wps_sfw_check_subscription_product_type',
			static function ( $is_subscription, $product ) {
				return $product instanceof WC_Product && $product->get_meta( '_otv_once' ) ? false : $is_subscription;
			},
			20,
			2
		);
		add_filter(
			'wps_skip_creating_subscription',
			static function ( $create, $cart_item ) {
				return otv_sub_is_once( $cart_item ) ? false : $create;
			},
			30,
			2
		);

		/* The frequency shows in the cart and on the order. */
		add_filter(
			'woocommerce_get_item_data',
			static function ( $data, $item ) {
				if ( isset( $item['otv_frequency'] ) ) {
					$data[] = array(
						'key'   => __( 'Frequency', 'omniatv-theme' ),
						'value' => otv_sub_frequency_label( $item['otv_frequency'] ),
					);
				}
				return $data;
			},
			10,
			2
		);
		add_action(
			'woocommerce_checkout_create_order_line_item',
			static function ( $line, $key, $values ) {
				if ( isset( $values['otv_frequency'] ) ) {
					$line->add_meta_data( __( 'Frequency', 'omniatv-theme' ), otv_sub_frequency_label( $values['otv_frequency'] ) );
				}
			},
			10,
			3
		);

		/* Apple / Google Pay on the product page would skip the choice. */
		add_filter(
			'wc_stripe_hide_payment_request_on_product_page',
			static function ( $hide, $post = null ) {
				return ( $post && otv_sub_product_id() === (int) $post->ID ) ? true : $hide;
			},
			10,
			2
		);

		/*
		 * Product lists add to the cart with AJAX, which skips any redirect the
		 * site keeps for the add to cart link of an older subscription product.
		 */
		add_filter(
			'woocommerce_loop_add_to_cart_link',
			static function ( $html, $product ) {
				return otv_sub_product_id() !== $product->get_id() && 'yes' === get_post_meta( $product->get_id(), '_wps_sfw_product', true )
					? str_replace( 'ajax_add_to_cart', '', $html )
					: $html;
			},
			50,
			2
		);

		add_shortcode( 'otv_support_form', 'otv_sub_support_form' );
	}
);

function otv_sub_frequency_request(): string {
	$f = isset( $_REQUEST['otv_frequency'] ) ? sanitize_key( wp_unslash( $_REQUEST['otv_frequency'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return in_array( $f, array( 'month', 'once' ), true ) ? $f : '';
}

function otv_sub_frequency_label( string $frequency ): string {
	return 'once' === $frequency ? __( 'Once', 'omniatv-theme' ) : __( 'Every month', 'omniatv-theme' );
}

/** The product recurs only when "every month" was chosen. */
function otv_sub_is_once( $item ): bool {
	$id = (int) ( $item['product_id'] ?? ( isset( $item['data'] ) ? $item['data']->get_id() : 0 ) );
	return otv_sub_product_id() === $id && 'month' !== ( $item['otv_frequency'] ?? '' );
}

/** Marks a one-off cart item so the subscriptions plugin leaves it alone. */
function otv_sub_mark_once( $item ) {
	if ( isset( $item['data'] ) && otv_sub_is_once( $item ) ) {
		// Meta on this cart object only (copied with it, never saved): PHP 8.2 deprecates new properties.
		$item['data']->update_meta_data( '_otv_once', '1' );
	}
	return $item;
}

function otv_sub_style(): void {
	// A block theme renders the page before <head>. Queued that early, this file
	// would pull theme.css (its dependency) in ahead of WordPress's global styles,
	// which then override it. Wait for the normal turn instead.
	if ( ! did_action( 'wp_enqueue_scripts' ) ) {
		add_action( 'wp_enqueue_scripts', 'otv_sub_style', 20 );
		return;
	}
	$path = 'assets/css/subscription-box.css';
	wp_enqueue_style( 'omniatv-subscription-box', OTV_URI . '/' . $path, array( 'omniatv-theme' ), otv_asset_version( $path ) );
	// Small: WordPress may print it in the page instead of linking to it.
	wp_style_add_data( 'omniatv-subscription-box', 'path', OTV_DIR . '/' . $path );
}

/**
 * Amount, frequency and button. Sends the same fields to the cart as the
 * product page. [otv_support_form button="…"] changes the button's text,
 * duration="1" adds the optional number of months where the subscriptions
 * plugin lets the customer choose one; note="0" leaves out the line about renewal.
 */
function otv_sub_support_form( $atts = array() ): string {
	$id      = otv_sub_product_id();
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
	if ( ! $product || 'publish' !== $product->get_status() ) {
		return '';
	}
	otv_sub_style();
	$atts    = shortcode_atts( array( 'button' => '', 'duration' => '', 'note' => '1' ), $atts, 'otv_support_form' );
	/* translators: %s: site name. */
	$button  = '' !== $atts['button'] ? $atts['button'] : sprintf( __( 'Support %s', 'omniatv-theme' ), get_bloginfo( 'name' ) );
	$default = get_post_meta( $id, '_alg_wc_product_open_pricing_default_price', true );
	$min     = get_post_meta( $id, '_alg_wc_product_open_pricing_min_price', true );
	$field   = wp_unique_id( 'otv-sf-amount-' );
	$months  = '';
	if ( $atts['duration'] && function_exists( 'wps_wsp_check_allow_expiry_by_customer' ) && wps_wsp_check_allow_expiry_by_customer() ) {
		$months = '<details class="otv-sf__duration"><summary>' . esc_html__( 'Set a duration', 'omniatv-theme' ) . '</summary>'
			. '<label>' . esc_html__( 'Duration', 'omniatv-theme' )
			. ' <input type="number" name="wps_wsp_expiry_number" min="1" step="1" placeholder="' . esc_attr__( 'no end', 'omniatv-theme' ) . '"> '
			. esc_html__( 'months', 'omniatv-theme' ) . '</label>'
			. '<input type="hidden" name="wps_wsp_expiry_number_interval" value="month">'
			. '<input type="hidden" name="otv_support_form" value="1">'
			. '</details>';
	}

	return '<form class="otv-sf" method="post" action="' . esc_url( get_permalink( $id ) ) . '">'
		. '<input type="hidden" name="quantity" value="1">'
		. '<span><label class="screen-reader-text" for="' . esc_attr( $field ) . '">' . esc_html__( 'Amount', 'omniatv-theme' ) . '</label>'
		. '<input type="number" id="' . esc_attr( $field ) . '" name="alg_open_price" required step="1" min="' . esc_attr( $min ? $min : 1 ) . '" value="' . esc_attr( $default ? $default : 10 ) . '"> ' . esc_html( get_woocommerce_currency_symbol() ) . '</span>'
		. '<fieldset class="otv-seg"><legend class="screen-reader-text">' . esc_html__( 'Frequency', 'omniatv-theme' ) . '</legend>'
		. '<label><input type="radio" name="otv_frequency" value="once" required><span>' . esc_html__( 'Once', 'omniatv-theme' ) . '</span></label>'
		. '<label><input type="radio" name="otv_frequency" value="month" required checked><span>' . esc_html__( 'Every month', 'omniatv-theme' ) . '</span></label>'
		. '</fieldset>'
		. '<button type="submit" class="button wp-element-button" name="add-to-cart" value="' . (int) $id . '">' . esc_html( $button ) . '</button>'
		. $months
		. '</form>'
		. ( $atts['note'] ? '<p class="otv-sf-note">' . esc_html__( 'The monthly one renews automatically, and you can stop it whenever you like.', 'omniatv-theme' ) . '</p>' : '' );
}
