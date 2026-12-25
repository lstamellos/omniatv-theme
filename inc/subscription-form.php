<?php
/**
 * Single product page of a subscription or "name your price" product: how often
 * as two buttons, the amount as the main field, and the plugin's optional
 * duration folded away under the button. Off until set in Appearance → Theme
 * settings. Works on the fields printed by Subscriptions For WooCommerce, Product
 * Open Pricing and a frequency choice marked `.otv-frequency`; a form with none
 * of them is left as it is.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		register_setting(
			'otv_settings',
			'otv_subscription_form',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static fn( $on ) => $on ? '1' : '',
				'default'           => false,
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! get_option( 'otv_subscription_form' ) || ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$path = 'assets/css/subscription-form.css';
		wp_enqueue_style( 'omniatv-subscription-form', OTV_URI . '/' . $path, array( 'omniatv-theme' ), otv_asset_version( $path ) );
		$path = 'assets/js/subscription-form.js';
		wp_enqueue_script( 'omniatv-subscription-form', OTV_URI . '/' . $path, array(), otv_asset_version( $path ), array( 'strategy' => 'defer', 'in_footer' => true ) );

		// "Continues until you stop it" is only true when the product itself sets no end.
		$ends = (int) get_post_meta( (int) get_queried_object_id(), 'wps_sfw_subscription_expiry_number', true ) > 0;
		wp_add_inline_script(
			'omniatv-subscription-form',
			'window.otvSubscriptionForm=' . wp_json_encode(
				array(
					'toggle' => __( 'Set a duration (optional)', 'omniatv-theme' ),
					'note'   => $ends ? '' : __( 'Without a duration, the subscription continues until you stop it.', 'omniatv-theme' ),
				)
			) . ';',
			'before'
		);
	}
);
