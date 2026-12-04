<?php
/**
 * Subtitle.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_text = otv_get_subtitle( otv_context_post_id( $block ) );
if ( '' === $otv_text ) {
	return;
}
$otv_tag = in_array( $attributes['tagName'] ?? 'p', array( 'p', 'h2', 'h3' ), true ) ? $attributes['tagName'] : 'p';
printf( '<%1$s %2$s>%3$s</%1$s>', $otv_tag, get_block_wrapper_attributes( array( 'class' => 'otv-subtitle' ) ), nl2br( esc_html( $otv_text ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
