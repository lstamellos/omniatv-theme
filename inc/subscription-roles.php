<?php
/**
 * Subscriptions For WooCommerce Pro stores "none" for the empty "Choose any
 * role" option of its two role settings and then gives it to the user as a
 * role, when a subscription starts, is cancelled or expires. Read it as empty.
 * Setting otv_sub_role_fix.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		register_setting(
			'otv_settings',
			'otv_sub_role_fix',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static fn( $on ) => $on ? '1' : '',
				'default'           => false,
			)
		);
	}
);

add_action(
	'init',
	static function () {
		$roles = array( 'wps_wsp_subsciber_user_role', 'wps_wsp_inactive_subscriber_role' );
		$on    = get_option( 'otv_sub_role_fix', null );
		// Sites that already use the plugin's role settings had this before the setting existed.
		if ( null === $on && ( false !== get_option( $roles[0] ) || false !== get_option( $roles[1] ) ) ) {
			add_option( 'otv_sub_role_fix', '1' );
			$on = '1';
		}
		if ( ! $on ) {
			return;
		}
		foreach ( $roles as $option ) {
			add_filter( 'option_' . $option, static fn( $value ) => 'none' === $value ? '' : $value );
		}
	}
);
