<?php
/**
 * Subscriptions For WooCommerce charges and ends subscriptions in two separate
 * scheduled tasks, both every half hour. The one that charges does not look at
 * the end date, so a subscription for N months can be charged once more when it
 * runs first after the end. With the setting on, ended subscriptions are closed
 * by the plugin's own task right before it charges. Setting otv_sub_expire_first.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wps_sfw_create_renewal_order_schedule',
	static function () {
		if ( get_option( 'otv_sub_expire_first' ) ) {
			do_action( 'wps_sfw_expired_renewal_subscription' );
		}
	},
	1
);
