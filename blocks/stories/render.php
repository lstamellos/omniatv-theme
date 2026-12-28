<?php
/**
 * A section of articles (inc/stories.php).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

if ( 'omniatv/stories' === otv_previewed_block() ) {
	otv_stories_replay( $attributes );
}
$otv_html = otv_stories_render( $attributes );
if ( '' !== $otv_html ) {
	printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-stories otv-stories--' . sanitize_html_class( $attributes['layout'] ) ) ), $otv_html ); // phpcs:ignore WordPress.Security.EscapeOutput
}
