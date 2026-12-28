<?php
/**
 * Author and date line.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_post_id = otv_context_post_id( $block );
$otv_parts   = array();

$otv_date = static function () use ( $attributes, $otv_post_id ): string {
	return sprintf(
		'<time class="otv-meta__date" datetime="%s">%s</time>',
		esc_attr( get_the_date( 'c', $otv_post_id ) ),
		esc_html( get_the_date( $attributes['dateFormat'] ?: get_option( 'date_format' ), $otv_post_id ) )
	);
};

// With the picture: the former "Byline with avatar" block, and the date after it if asked.
if ( ! empty( $attributes['showAvatar'] ) ) {
	otv_inner_blocks_used( true );
	printf(
		'<div %s>%s%s</div>',
		get_block_wrapper_attributes( array( 'class' => 'otv-byline wp-block-omniatv-byline' ) ), // phpcs:ignore WordPress.Security.EscapeOutput
		otv_byline_html( $otv_post_id, max( 16, (int) $attributes['avatarSize'] ) ), // phpcs:ignore WordPress.Security.EscapeOutput
		empty( $attributes['showDate'] ) ? '' : $otv_date() // phpcs:ignore WordPress.Security.EscapeOutput
	);
	return;
}
if ( ! empty( $attributes['showAuthor'] ) ) {
	$otv_parts[] = '<span class="otv-meta__author">' . otv_author_links( $otv_post_id, ! empty( $attributes['linkAuthor'] ) ) . '</span>';
}
if ( ! empty( $attributes['showDate'] ) ) {
	$otv_parts[] = $otv_date();
}
if ( ! $otv_parts ) {
	return;
}
printf(
	'<div %s>%s</div>',
	get_block_wrapper_attributes( array( 'class' => 'otv-meta' ) ),
	implode( '<span class="otv-meta__sep" aria-hidden="true">-</span>', $otv_parts ) // phpcs:ignore WordPress.Security.EscapeOutput
);
