<?php
/**
 * The description of a named tag or category.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_terms = otv_stories_terms( (string) ( $attributes['term'] ?? '' ) );
$otv_text  = $otv_terms ? trim( (string) term_description( $otv_terms[0]->term_id ) ) : '';
$otv_keep  = (int) ( $attributes['paragraphs'] ?? 0 );
if ( $otv_keep > 0 && preg_match_all( '~<p\b[^>]*>.*?</p>~s', $otv_text, $otv_found ) ) {
	$otv_text = implode( '', array_slice( $otv_found[0], 0, $otv_keep ) );
}
if ( '' !== $otv_text ) {
	printf( '<div %s>%s</div>', get_block_wrapper_attributes(), wp_kses_post( $otv_text ) ); // phpcs:ignore WordPress.Security.EscapeOutput
}
