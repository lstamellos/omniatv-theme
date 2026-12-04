<?php
/**
 * Sub-categories (or siblings) of the current category archive.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_category() ) {
	return;
}
$otv_term  = get_queried_object();
$otv_terms = get_terms( array( 'taxonomy' => 'category', 'parent' => $otv_term->term_id, 'hide_empty' => true ) );
if ( ! $otv_terms && ! empty( $attributes['siblings'] ) && $otv_term->parent ) {
	$otv_terms = get_terms( array( 'taxonomy' => 'category', 'parent' => $otv_term->parent, 'hide_empty' => true, 'exclude' => array( $otv_term->term_id ) ) );
}
if ( ! $otv_terms || is_wp_error( $otv_terms ) ) {
	return;
}
$otv_out = '';
foreach ( $otv_terms as $otv_t ) {
	$otv_out .= '<a class="otv-badge" href="' . esc_url( get_term_link( $otv_t ) ) . '">' . esc_html( $otv_t->name ) . '</a>';
}
printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-term-children' ) ), $otv_out ); // phpcs:ignore WordPress.Security.EscapeOutput
