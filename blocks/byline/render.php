<?php
/**
 * Byline with avatar.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_post_id = otv_context_post_id( $block );
$otv_size    = max( 16, (int) ( $attributes['avatarSize'] ?? 36 ) );

printf(
	'<div %s>%s</div>',
	get_block_wrapper_attributes( array( 'class' => 'otv-byline' ) ),
	otv_byline_html( $otv_post_id, $otv_size ) // phpcs:ignore WordPress.Security.EscapeOutput
);
