<?php
/**
 * Category badge(s).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_post_id = otv_context_post_id( $block );
$otv_terms   = ! empty( $attributes['all'] ) ? get_the_category( $otv_post_id ) : array_filter( array( otv_get_primary_category( $otv_post_id ) ) );
if ( ! $otv_terms ) {
	return;
}
$otv_links = array();
foreach ( $otv_terms as $otv_term ) {
	$otv_links[] = '<a class="otv-badge' . ( otv_is_series( $otv_term ) ? ' otv-badge--series' : '' ) . '" href="' . esc_url( get_category_link( $otv_term ) ) . '">' . esc_html( $otv_term->name ) . '</a>';
}
// The article's first topic beside its categories.
if ( ! empty( $attributes['topic'] ) ) {
	$otv_tags = get_the_tags( $otv_post_id );
	if ( $otv_tags ) {
		$otv_links[] = '<a class="otv-badge otv-badge--topic" href="' . esc_url( get_tag_link( $otv_tags[0] ) ) . '">' . esc_html( $otv_tags[0]->name ) . '</a>';
	}
}
$otv_class = 'otv-post-category' . ( ! empty( $attributes['overlay'] ) ? ' is-overlay' : '' );
printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => $otv_class ) ), implode( '', $otv_links ) ); // phpcs:ignore WordPress.Security.EscapeOutput
