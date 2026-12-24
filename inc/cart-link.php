<?php
/**
 * "My cart" in the signed-in account menu, with the number of items while the
 * WooCommerce cart holds any. Off until set in Appearance → Theme settings.
 *
 * The number is part of the page (WooCommerce does not let pages of signed-in
 * users be cached). It follows the cart without a reload through WooCommerce's
 * add-to-cart fragments, and assets/js/cart-count.js for the cart page.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		register_setting(
			'otv_settings',
			'otv_account_cart',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static fn( $on ) => $on ? '1' : '',
				'default'           => false,
			)
		);
	}
);

function otv_cart_link_enabled(): bool {
	return (bool) get_option( 'otv_account_cart' ) && function_exists( 'WC' ) && function_exists( 'wc_get_cart_url' );
}

/** The number next to the link; kept in the page, hidden, while the cart is empty. */
function otv_cart_count_html(): string {
	$count = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
	return sprintf(
		'<span class="otv-cart-count"%s>%s<span class="screen-reader-text"> %s</span></span>',
		$count > 0 ? '' : ' hidden',
		esc_html( $count > 99 ? '99+' : (string) $count ),
		esc_html( _n( 'item in the cart', 'items in the cart', $count, 'omniatv-theme' ) )
	);
}

/**
 * Add the cart to the account menu's links. A menu item that already leads to
 * the cart page gets the number instead of a second link.
 *
 * @param string $links The menu's HTML (one list).
 */
function otv_cart_menu_link( string $links ): string {
	if ( ! otv_cart_link_enabled() ) {
		return $links;
	}
	otv_cart_enqueue();
	$url  = esc_url( wc_get_cart_url() );
	$icon = otv_icon( 'cart', 'otv-account__icon' );

	$done  = 0;
	$links = (string) preg_replace_callback(
		'~(<a\b[^>]*href="' . preg_quote( $url, '~' ) . '"[^>]*>)(.*?)(</a>)~s',
		static fn( $m ) => $m[1] . $icon . '<span>' . $m[2] . '</span>' . otv_cart_count_html() . $m[3],
		$links,
		1,
		$done
	);
	if ( $done ) {
		return $links;
	}

	$item = '<li><a href="' . $url . '">' . $icon . '<span>' . esc_html__( 'My cart', 'omniatv-theme' ) . '</span>' . otv_cart_count_html() . '</a></li>';
	$end  = strrpos( $links, '</ul>' );
	return false === $end
		? $links . '<ul class="otv-account__list">' . $item . '</ul>'
		: substr_replace( $links, $item, $end, 0 );
}

function otv_cart_enqueue(): void {
	if ( wp_script_is( 'otv-cart-count' ) ) {
		return;
	}
	wp_enqueue_script( 'otv-cart-count', OTV_URI . '/assets/js/cart-count.js', array(), otv_asset_version( 'assets/js/cart-count.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	$config = array(
		'url'  => rest_url( 'wc/store/v1/cart' ),
		'one'  => __( 'item in the cart', 'omniatv-theme' ),
		'many' => __( 'items in the cart', 'omniatv-theme' ),
	);
	wp_add_inline_script( 'otv-cart-count', 'window.otvCart=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}

/* AJAX add to cart (and the mini cart's remove) send these back to the page. */
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( $fragments ) {
		if ( otv_cart_link_enabled() ) {
			$fragments['.otv-account__links .otv-cart-count'] = otv_cart_count_html();
		}
		return $fragments;
	}
);
