<?php
/**
 * Unread counts next to the community services in the account menu.
 *
 * The theme only draws them. A site provides the numbers with the
 * `otv_account_badge_counts` filter ( array key => count, user id ), and gives
 * a service link the same `key` with `otv_account_service_links`. A provider
 * that could not reach its service sets its key to null.
 *
 * Counts never go into the page HTML: the browser asks for them after load.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * A user's counts, cached for two minutes (one when a provider failed).
 *
 * @param int $user_id User.
 * @return array<string,int> Only services with something unread.
 */
function otv_badge_counts( int $user_id ): array {
	if ( $user_id <= 0 ) {
		return array();
	}
	$key    = 'otv_badges_' . $user_id;
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$counts = array();
	$ttl    = 120;
	foreach ( (array) apply_filters( 'otv_account_badge_counts', array(), $user_id ) as $service => $count ) {
		if ( null === $count ) {
			$ttl = 60;
		} elseif ( (int) $count > 0 ) {
			$counts[ sanitize_key( $service ) ] = (int) $count;
		}
	}
	set_transient( $key, $counts, $ttl );
	return $counts;
}

/**
 * Load the badge script. Called by the account menu when it has a link with a key.
 */
function otv_badges_enqueue(): void {
	if ( ! has_filter( 'otv_account_badge_counts' ) || wp_script_is( 'otv-badges' ) ) {
		return;
	}
	wp_enqueue_script( 'otv-badges', OTV_URI . '/assets/js/badges.js', array(), otv_asset_version( 'assets/js/badges.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	$config = array(
		'url'   => rest_url( 'otv/v1/badges' ),
		'nonce' => wp_create_nonce( 'wp_rest' ),
		'user'  => get_current_user_id(),
		'label' => __( 'Unread notifications', 'omniatv-theme' ),
	);
	wp_add_inline_script( 'otv-badges', 'window.otvBadges=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'otv/v1',
			'/badges',
			array(
				'methods'             => 'GET',
				// Without a valid nonce REST treats the visitor as signed out.
				'permission_callback' => 'is_user_logged_in',
				'callback'            => static function () {
					$response = new WP_REST_Response( (object) otv_badge_counts( get_current_user_id() ) );
					$response->header( 'Cache-Control', 'private, no-store' );
					return $response;
				},
			)
		);
	}
);
