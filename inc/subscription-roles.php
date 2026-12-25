<?php
/**
 * Subscriptions For WooCommerce Pro stores "none" for the empty "Choose any
 * role" option of its two role settings and then gives it to the user as a
 * role, when a subscription starts, is cancelled or expires. Read it as empty.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'wps_wsp_subsciber_user_role', 'wps_wsp_inactive_subscriber_role' ) as $otv_option ) {
	add_filter(
		'option_' . $otv_option,
		static function ( $value ) {
			return 'none' === $value ? '' : $value;
		}
	);
}
unset( $otv_option );
