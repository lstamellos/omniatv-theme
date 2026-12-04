<?php
/**
 * Byline with avatar.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_post_id = otv_context_post_id( $block );
$otv_size    = max( 16, (int) ( $attributes['avatarSize'] ?? 36 ) );
$otv_avatar  = get_avatar( (int) get_post_field( 'post_author', $otv_post_id ), $otv_size, '', '', array( 'class' => 'otv-byline__avatar' ) );
$otv_avatar  = (string) apply_filters( 'otv_byline_avatar', $otv_avatar, $otv_post_id, $otv_size );

printf(
	'<div %s>%s<span class="otv-byline__names">%s</span></div>',
	get_block_wrapper_attributes( array( 'class' => 'otv-byline' ) ),
	$otv_avatar, // phpcs:ignore WordPress.Security.EscapeOutput
	otv_author_links( $otv_post_id ) // phpcs:ignore WordPress.Security.EscapeOutput
);
