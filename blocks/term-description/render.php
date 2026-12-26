<?php
/**
 * The description of a named tag or category.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_terms = otv_stories_terms( (string) ( $attributes['term'] ?? '' ) );
$otv_text  = $otv_terms ? trim( (string) term_description( $otv_terms[0]->term_id ) ) : '';
if ( '' !== $otv_text ) {
	printf( '<div %s>%s</div>', get_block_wrapper_attributes(), wp_kses_post( $otv_text ) ); // phpcs:ignore WordPress.Security.EscapeOutput
}
