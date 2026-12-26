<?php
/**
 * Liveblog plugin (Automattic) integration, used by the omniatv/liveblog block.
 *
 * The plugin keeps the entries, the editor and the live updates. The theme adds
 * its look, a page size per block, a key point summary that takes only the first
 * paragraph of an entry, and Archive / Reopen buttons for editors.
 * Nothing here runs without the plugin.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * The liveblog state of a post: "enable" (live), "archive" (ended) or "" (not a liveblog).
 */
function otv_liveblog_state( int $post_id ): string {
	if ( $post_id <= 0 || ! class_exists( 'WPCOM_Liveblog' ) ) {
		return '';
	}
	$state = get_post_meta( $post_id, WPCOM_Liveblog::KEY, true );
	$state = ( 1 === $state || '1' === $state ) ? 'enable' : (string) $state;
	return in_array( $state, array( 'enable', 'archive' ), true ) ? $state : '';
}

/**
 * Whether the current user may archive or reopen the liveblog of a post.
 */
function otv_liveblog_can_manage( int $post_id ): bool {
	if ( ! is_user_logged_in() || ! class_exists( 'WPCOM_Liveblog' ) ) {
		return false;
	}
	if ( method_exists( 'WPCOM_Liveblog', 'current_user_can_edit_liveblog_for_post' ) ) {
		return (bool) WPCOM_Liveblog::current_user_can_edit_liveblog_for_post( $post_id );
	}
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Page size of the entries. The block passes its own value on the plugin's
 * requests (otv_lb_per_page), since the server cannot know which block asked.
 */
add_filter(
	'liveblog_number_of_entries',
	static function ( $number ) {
		if ( ! isset( $_GET['otv_lb_per_page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Public read.
			return $number;
		}
		$value = absint( $_GET['otv_lb_per_page'] ); // phpcs:ignore WordPress.Security.NonceVerification
		return $value < 1 ? $number : min( $value, 100 );
	},
	20
);

/**
 * "First paragraph" key point format. The plugin's own "first line" format only
 * splits on line breaks, so entries written as HTML paragraphs show whole.
 */
add_filter(
	'liveblog_key_formats',
	static function ( $formats ) {
		$formats                    = is_array( $formats ) ? $formats : array();
		$formats['first-paragraph'] = 'otv_liveblog_first_paragraph';
		return $formats;
	}
);

function otv_liveblog_first_paragraph( $content ): string {
	$content = trim( (string) $content );
	/* The /key command marker is not part of the text. */
	$text = preg_replace( '~<span\b[^>]*class=(["\'])[^"\']*\bliveblog-command\b[^"\']*\1[^>]*>.*?</span>~is', '', $content ) ?? $content;
	$text = preg_replace( '~<br\s*/?\s*>|</(?:p|div|h[1-6]|li)\s*>|\r\n|\r|\n~i', "\n", $text ) ?? $text;
	foreach ( preg_split( '/\n+/', $text ) as $part ) {
		$part = trim( wp_strip_all_tags( $part ) );
		if ( '' !== $part ) {
			return $part;
		}
	}
	return trim( wp_strip_all_tags( $content ) );
}

/**
 * A colour from a block setting: a palette name (red, accent…) or a plain CSS colour.
 */
function otv_liveblog_color( string $value ): string {
	$value = strtolower( trim( $value ) );
	if ( preg_match( '/^[a-z][a-z0-9-]*$/', $value ) && ! in_array( $value, array( 'transparent', 'currentcolor' ), true ) ) {
		return 'var(--wp--preset--color--' . $value . ')';
	}
	if ( preg_match( '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$|^(?:rgba?|hsla?)\([0-9.,%\s\/]+\)$|^transparent$|^currentcolor$/', $value ) ) {
		return $value;
	}
	return '';
}

/**
 * A short text for CSS content: one line, at most 64 characters, as a quoted string.
 */
function otv_liveblog_css_text( string $value ): string {
	$value = preg_replace( '/[\x00-\x1F\x7F]/u', '', wp_strip_all_tags( trim( $value ) ) ) ?? '';
	return (string) wp_json_encode( mb_substr( $value, 0, 64 ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}

/**
 * The block's script has to run right before the plugin's app starts: it moves
 * the plugin's container into the block and sets the page size. The plugin
 * registers its script after the template is built, so attach to it once it is there.
 */
/**
 * A value of this request only, which marks the block's own element: article
 * text written earlier cannot pass for it.
 */
function otv_liveblog_key(): string {
	static $key = '';
	if ( '' === $key ) {
		$key = wp_generate_password( 16, false );
	}
	return $key;
}

function otv_liveblog_attach_script(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	if ( ! wp_script_is( 'liveblog', 'registered' ) ) {
		if ( ! did_action( 'wp_print_footer_scripts' ) ) {
			add_action( 'wp_enqueue_scripts', 'otv_liveblog_attach_script', 100 );
			add_action( 'wp_print_footer_scripts', 'otv_liveblog_attach_script', 1 );
		}
		return;
	}
	$done = true;
	$file = OTV_DIR . '/blocks/liveblog/view.js';
	if ( is_readable( $file ) ) {
		wp_add_inline_script( 'liveblog', 'window.otvLbKey=' . wp_json_encode( otv_liveblog_key() ) . ';', 'before' );
		wp_add_inline_script( 'liveblog', (string) file_get_contents( $file ), 'before' );
	}
}

/**
 * Polling for new entries can send back entries the reader already has, as new
 * ones, and the app then shows them twice. The block's script passes what is
 * already shown (otv_lb_seen) and the latest entry when the page was built
 * (otv_lb_base_id, otv_lb_base_ts): such "new" entries are left out. Changes
 * and removals of entries are never touched.
 */
add_filter(
	'rest_post_dispatch',
	static function ( $response, $server, $request ) {
		if ( is_wp_error( $response ) || ! preg_match( '#^/liveblog/v1/\d+/entries/\d+/\d+/?$#', (string) $request->get_route() ) ) {
			return $response;
		}
		$seen = array();
		foreach ( array_slice( explode( ',', (string) $request->get_param( 'otv_lb_seen' ) ), 0, 100 ) as $id ) {
			if ( ctype_digit( trim( $id ) ) && (int) $id > 0 ) {
				$seen[ (int) $id ] = true;
			}
		}
		$base_id = absint( $request->get_param( 'otv_lb_base_id' ) );
		$base_ts = absint( $request->get_param( 'otv_lb_base_ts' ) );
		if ( ! $seen && ! $base_id && ! $base_ts ) {
			return $response;
		}
		$response = rest_ensure_response( $response );
		$data     = $response->get_data();
		if ( ! is_array( $data ) || empty( $data['entries'] ) || ! is_array( $data['entries'] ) ) {
			return $response;
		}
		$data['entries'] = array_values(
			array_filter(
				$data['entries'],
				static function ( $entry ) use ( $seen, $base_id, $base_ts ) {
					$entry = (array) $entry;
					if ( 'new' !== ( $entry['type'] ?? null ) ) {
						return true;
					}
					$id = (int) ( $entry['id'] ?? 0 );
					$ts = (int) ( $entry['timestamp'] ?? 0 );
					if ( $id > 0 && isset( $seen[ $id ] ) ) {
						return false;
					}
					if ( $base_ts > 0 && $ts > 0 && $ts < $base_ts ) {
						return false;
					}
					/* Same second as the latest known entry: a later entry has a higher id. */
					return ! ( $base_ts > 0 && $base_id > 0 && $ts === $base_ts && $id > 0 && $id <= $base_id );
				}
			)
		);
		$response->set_data( $data );
		return $response;
	},
	10,
	3
);
