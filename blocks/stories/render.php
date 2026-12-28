<?php
/**
 * A section of articles (inc/stories.php).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

// Posts picked by hand: the same cards as the former "Selected posts" block.
if ( 'selected' === $attributes['layout'] ) {
	require OTV_DIR . '/blocks/selected-posts/render.php';
	return;
}

otv_stories_preview_earlier();
$otv_html = otv_stories_render( $attributes );
if ( '' !== $otv_html ) {
	printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-stories otv-stories--' . sanitize_html_class( $attributes['layout'] ) ) ), $otv_html ); // phpcs:ignore WordPress.Security.EscapeOutput
}
