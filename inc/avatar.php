<?php
/**
 * Generic avatar: the theme's own picture for people who have none.
 *
 * Settings → Discussion → Default Avatar gets a "Generic (theme)" choice. With
 * it, and when the saved default is not one WordPress knows (a value left by
 * an uninstalled avatar plugin makes Gravatar answer with a broken image):
 * - nobody to ask Gravatar about (a guest author without email, ID 0), or a
 *   person a plugin found no picture for, shows assets/images/avatar.svg,
 *   without any outside request;
 * - a person with an email keeps their Gravatar, and Gravatar falls back to
 *   assets/images/avatar.png. Filter `otv_avatar_use_gravatar` to false to
 *   never ask Gravatar and show the generic picture instead.
 * Local pictures (uploaded by a plugin) are left as they are.
 *
 * With the theme's cookie consent on, Gravatar is never asked: the request
 * would hand the reader's address to another company before any choice. A
 * person without a local picture then gets the generic one.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

const OTV_AVATAR_DEFAULT = 'omniatv-theme';

add_filter(
	'avatar_defaults',
	static function ( $defaults ) {
		$defaults[ OTV_AVATAR_DEFAULT ] = __( 'Generic (theme)', 'omniatv-theme' );
		return $defaults;
	}
);

/**
 * Whether a default avatar value means the theme's generic picture: the
 * theme's own choice, or a value neither WordPress nor Gravatar knows.
 *
 * @param mixed $value The `default` argument of an avatar.
 */
function otv_avatar_is_generic( $value ): bool {
	if ( OTV_AVATAR_DEFAULT === $value ) {
		return true;
	}
	if ( ! is_string( $value ) || '' === $value || preg_match( '~^https?://~i', $value ) ) {
		return false;
	}
	$known = array( 'mystery', 'mm', 'blank', 'gravatar_default', 'identicon', 'wavatar', 'monsterid', 'retro', 'robohash', '404' );
	return ! in_array( $value, $known, true );
}

add_filter(
	'get_avatar_data',
	static function ( $args, $id_or_email ) {
		$url = (string) ( $args['url'] ?? '' );
		// No URL: a plugin found no picture (Molongui, for a guest author).
		if ( '' !== $url && ! preg_match( '~^https?://([a-z0-9-]+\.)*gravatar\.com/avatar/([0-9a-f]*)~i', $url, $match ) ) {
			return $args;
		}
		// wp-admin screens keep WordPress's own previews; AJAX is a reader's request.
		if ( otv_consent_on() && ( ! is_admin() || wp_doing_ajax() ) ) {
			$args['url']          = OTV_URI . '/assets/images/avatar.svg';
			$args['found_avatar'] = false;
			return $args;
		}
		if ( ! otv_avatar_is_generic( $args['default'] ?? get_option( 'avatar_default', 'mystery' ) ) ) {
			return $args;
		}
		$known_person = '' !== $url && '' !== $match[2] && empty( $args['force_default'] );
		if ( $known_person && apply_filters( 'otv_avatar_use_gravatar', true, $id_or_email ) ) {
			$args['url'] = add_query_arg( 'd', rawurlencode( OTV_URI . '/assets/images/avatar.png' ), $url );
			return $args;
		}
		$args['url']          = OTV_URI . '/assets/images/avatar.svg';
		$args['found_avatar'] = false;
		return $args;
	},
	PHP_INT_MAX - 1,
	2
);
