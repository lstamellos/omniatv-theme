<?php
/**
 * Author and date line.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_post_id = otv_context_post_id( $block );
$otv_parts   = array();
$otv_picture = ! empty( $attributes['showAuthor'] ) && ! empty( $attributes['showAvatar'] );
if ( $otv_picture ) {
	otv_inner_blocks_used( true ); // The picture's rules are with the article page's.
	$otv_byline = otv_byline_html( $otv_post_id, max( 16, (int) ( $attributes['avatarSize'] ?? 36 ) ) );
	if ( empty( $attributes['linkAuthor'] ) ) {
		$otv_byline = (string) preg_replace( '~</?a\b[^>]*>~', '', $otv_byline );
	}
	// Picture and name alone: the article page's byline.
	if ( empty( $attributes['showDate'] ) ) {
		printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-byline' ) ), $otv_byline ); // phpcs:ignore WordPress.Security.EscapeOutput
		return;
	}
	$otv_parts[] = '<span class="otv-byline">' . $otv_byline . '</span>';
} elseif ( ! empty( $attributes['showAuthor'] ) ) {
	$otv_parts[] = '<span class="otv-meta__author">' . otv_author_links( $otv_post_id, ! empty( $attributes['linkAuthor'] ) ) . '</span>';
}
if ( ! empty( $attributes['showDate'] ) ) {
	$otv_parts[] = sprintf(
		'<time class="otv-meta__date" datetime="%s">%s</time>',
		esc_attr( get_the_date( 'c', $otv_post_id ) ),
		esc_html( get_the_date( $attributes['dateFormat'] ?: get_option( 'date_format' ), $otv_post_id ) )
	);
}
if ( ! $otv_parts ) {
	return;
}
printf(
	'<div %s>%s</div>',
	get_block_wrapper_attributes( array( 'class' => 'otv-meta' ) ),
	implode( '<span class="otv-meta__sep" aria-hidden="true">-</span>', $otv_parts ) // phpcs:ignore WordPress.Security.EscapeOutput
);
