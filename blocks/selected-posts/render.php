<?php
/**
 * Hand-picked posts as cards: the same markup as a card list made with a
 * Query Loop, so lists of both kinds look alike.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $attributes['ids'] ?? array() ) ) ) ) );
if ( ! $otv_ids ) {
	return; // An empty "only these" list would show the latest posts instead.
}
$otv_cols  = max( 1, min( 4, (int) ( $attributes['columns'] ?? 4 ) ) );
$otv_query = array(
	'queryId'   => wp_unique_id( 'otv-selected-' ),
	'query'     => array(
		'perPage'   => count( $otv_ids ),
		'postType'  => 'post',
		'order'     => 'desc',
		'orderBy'   => 'date',
		'inherit'   => false,
		'otvPostIn' => $otv_ids,
	),
	'className' => 'otv-lay-posts',
);
$otv_group = static fn( string $class_name, string $inner ): string => sprintf(
	'<!-- wp:group {"className":"%1$s","layout":{"type":"default"}} --><div class="wp-block-group %1$s">%2$s</div><!-- /wp:group -->',
	$class_name,
	$inner
);
$otv_card  = $otv_group(
	'otv-card',
	$otv_group(
		'otv-card__media',
		'<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"20/13","sizeSlug":"medium_large"} /--><!-- wp:omniatv/post-category {"overlay":true} /-->'
	)
	. $otv_group(
		'otv-card__body',
		'<!-- wp:post-title {"level":3,"isLink":true,"className":"otv-card__title"} /--><!-- wp:omniatv/post-meta {"className":"otv-card__meta"} /-->'
	)
);
$otv_list  = sprintf(
	'<!-- wp:query %s --><div class="wp-block-query otv-lay-posts"><!-- wp:post-template {"className":"is-style-cards otv-cols-%d","layout":{"type":"default"}} -->%s<!-- /wp:post-template --></div><!-- /wp:query -->',
	wp_json_encode( $otv_query ),
	$otv_cols,
	$otv_card
);
printf( '<div %s>%s</div>', get_block_wrapper_attributes(), do_blocks( $otv_list ) ); // phpcs:ignore WordPress.Security.EscapeOutput
