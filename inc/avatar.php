<?php
/**
 * Generic avatar: the theme's own picture for people who have none.
 *
 * Settings → Discussion → Default Avatar gets a "Generic (theme)" choice. With
 * it, when the saved default is not one WordPress knows (a value left by an
 * uninstalled avatar plugin makes Gravatar answer with a broken image), or
 * with the theme's cookie consent on, Gravatar is never asked: a person
 * without a local picture gets assets/images/avatar.svg, without any outside
 * request. Core is left alone; only the address of the picture changes.
 * Local pictures (uploaded by a plugin) are left as they are.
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
	static function ( $args ) {
		$url = (string) ( $args['url'] ?? '' );
		// No URL: a plugin found no picture (Molongui, for a guest author).
		if ( '' !== $url && ! preg_match( '~^https?://([a-z0-9-]+\.)*gravatar\.com/avatar/~i', $url ) ) {
			return $args;
		}
		// Settings → Discussion previews each choice with force_default: leave those.
		if ( is_admin() && ! wp_doing_ajax() && ! empty( $args['force_default'] )
			&& ! otv_avatar_is_generic( $args['default'] ?? '' ) ) {
			return $args;
		}
		if ( ! otv_consent_on()
			&& ! otv_avatar_is_generic( get_option( 'avatar_default', 'mystery' ) )
			&& ! otv_avatar_is_generic( $args['default'] ?? '' ) ) {
			return $args;
		}
		$args['url']          = OTV_URI . '/assets/images/avatar.svg';
		$args['found_avatar'] = false;
		return $args;
	},
	PHP_INT_MAX - 1
);
