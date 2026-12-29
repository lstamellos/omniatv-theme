<?php
/**
 * Sidebar: the widgets of one widget area. Nothing when the area is empty.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_id      = (string) ( $attributes['sidebar'] ?? '' );
$otv_preview = defined( 'REST_REQUEST' ) && REST_REQUEST;

// An article area the site does not use: nothing, not even in the editor.
if ( str_starts_with( $otv_id, 'otv-article-' ) && ! is_registered_sidebar( $otv_id ) ) {
	echo $otv_preview ? '<span></span>' : '';
	return;
}

if ( '' === $otv_id || ! is_registered_sidebar( $otv_id ) || ! is_active_sidebar( $otv_id ) ) {
	if ( $otv_preview ) {
		$otv_name = $GLOBALS['wp_registered_sidebars'][ $otv_id ]['name'] ?? '';
		$otv_msg  = '' === $otv_name
			? __( 'Sidebar: choose one in the block settings.', 'omniatv-theme' )
			/* translators: %s: sidebar name */
			: sprintf( __( 'Sidebar "%s" has no widgets yet. Add them under Appearance → Widgets.', 'omniatv-theme' ), $otv_name );
		printf( '<div %s><p>%s</p></div>', get_block_wrapper_attributes( array( 'class' => 'otv-sidebar otv-sidebar--placeholder' ) ), esc_html( $otv_msg ) );
	}
	return;
}

ob_start();
dynamic_sidebar( $otv_id );
$otv_html = trim( (string) ob_get_clean() );
if ( '' === $otv_html ) {
	return;
}
printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-sidebar otv-sidebar--' . sanitize_html_class( $otv_id ) ) ), $otv_html ); // phpcs:ignore WordPress.Security.EscapeOutput
