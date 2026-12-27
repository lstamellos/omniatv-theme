<?php
/**
 * Per-post custom CSS: the "otv_custom_css" post meta is printed in the head
 * of that post only (a campaign page can have its own design without loading
 * it on every page). Only users who may edit CSS can set it.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_meta(
			'post',
			'otv_custom_css',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => static fn( $css ) => wp_strip_all_tags( (string) $css ),
				'auth_callback'     => static fn() => current_user_can( 'edit_css' ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_singular() ) {
			return;
		}
		$css = trim( (string) get_post_meta( get_queried_object_id(), 'otv_custom_css', true ) );
		if ( '' !== $css ) {
			// After the theme's last stylesheet, so the post's rules win over both.
			$handle = wp_style_is( 'omniatv-theme-inner' ) ? 'omniatv-theme-inner' : 'omniatv-theme';
			wp_add_inline_style( $handle, wp_strip_all_tags( $css ) );
		}
	},
	30
);
