<?php
/**
 * Article source ("Source: name"), from the post's source name and URL.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_source = otv_get_source( otv_context_post_id( $block ) );
if ( '' === $otv_source['name'] ) {
	return;
}
$otv_label = '' !== trim( (string) ( $attributes['prefix'] ?? '' ) ) ? trim( (string) $attributes['prefix'] ) : __( 'Source:', 'omniatv-theme' );
$otv_name  = esc_html( $otv_source['name'] );
if ( '' !== $otv_source['url'] ) {
	$otv_name = '<a href="' . esc_url( $otv_source['url'] ) . '" target="_blank" rel="noopener noreferrer">' . $otv_name . '</a>';
}
printf(
	'<p %s><span class="otv-source__label">%s</span> %s</p>',
	get_block_wrapper_attributes( array( 'class' => 'otv-source' ) ),
	esc_html( $otv_label ),
	$otv_name // phpcs:ignore WordPress.Security.EscapeOutput
);
