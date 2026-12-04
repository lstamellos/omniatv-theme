<?php
/**
 * Query Loop extensions, set as extra keys of the block's "query" attribute
 * (editable in the code editor; kept by the block editor):
 *
 * - "otvExcludeCategories": [ids]  Leave out posts in these categories.
 * - "otvExcludeTerms": {"post_tag": [ids]} Leave out posts with these terms.
 * - "otvRelated": "tags"|"category" Posts related to the current single post.
 * - "otvExcludeCurrent": true      Leave out the post being viewed.
 * - "otvPostIn": [ids]             Only these posts, in this order.
 * - "otvOrderBy": "rand"|"comment_count" Extra sort orders.
 * - "otvIncludeChildren": true     Category filters also match subcategories.
 * - "otvUnique": true              Skip posts already shown by an earlier
 *                                  "otvUnique" loop on the same page.
 *
 * Set by the theme: "otvNoCount" on loops without pagination (no total count).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'query_loop_block_query_vars',
	static function ( $vars, $block ) {
		$q = $block->context['query'] ?? array();

		if ( ! empty( $q['otvExcludeCategories'] ) ) {
			$vars['category__not_in'] = array_map( 'absint', (array) $q['otvExcludeCategories'] );
		}

		if ( ! empty( $q['otvExcludeTerms'] ) && is_array( $q['otvExcludeTerms'] ) ) {
			$tax_query = (array) ( $vars['tax_query'] ?? array() );
			foreach ( $q['otvExcludeTerms'] as $taxonomy => $ids ) {
				if ( taxonomy_exists( $taxonomy ) && $ids ) {
					$tax_query[] = array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => array_map( 'absint', (array) $ids ), 'operator' => 'NOT IN' );
				}
			}
			$vars['tax_query'] = $tax_query;
		}

		$current = is_singular() ? get_queried_object_id() : 0;

		if ( ! empty( $q['otvRelated'] ) && $current ) {
			if ( 'category' === $q['otvRelated'] ) {
				$ids = wp_get_post_categories( $current );
				if ( $ids ) {
					$vars['category__in'] = $ids;
				}
			} else {
				$ids = wp_get_post_tags( $current, array( 'fields' => 'ids' ) );
				if ( $ids ) {
					$vars['tag__in'] = $ids;
				} else {
					$vars['category__in'] = wp_get_post_categories( $current );
				}
			}
			$vars['ignore_sticky_posts'] = true;
			$q['otvExcludeCurrent']      = true;
		}

		if ( ! empty( $q['otvExcludeCurrent'] ) && $current ) {
			$vars['post__not_in'] = array_merge( (array) ( $vars['post__not_in'] ?? array() ), array( $current ) );
		}

		if ( ! empty( $q['otvIncludeChildren'] ) && ! empty( $vars['tax_query'] ) ) {
			foreach ( $vars['tax_query'] as $i => $clause ) {
				if ( is_array( $clause ) && isset( $clause['taxonomy'] ) && is_taxonomy_hierarchical( $clause['taxonomy'] ) && 'NOT IN' !== ( $clause['operator'] ?? 'IN' ) ) {
					$vars['tax_query'][ $i ]['include_children'] = true;
				}
			}
		}

		if ( ! empty( $q['otvUnique'] ) ) {
			$shown = otv_unique_posts();
			if ( $shown ) {
				$vars['post__not_in'] = array_merge( (array) ( $vars['post__not_in'] ?? array() ), $shown );
			}
		}

		if ( ! empty( $q['otvPostIn'] ) ) {
			$vars['post__in'] = array_map( 'absint', (array) $q['otvPostIn'] );
			$vars['orderby']  = 'post__in';
		}

		if ( ! empty( $q['otvOrderBy'] ) && in_array( $q['otvOrderBy'], array( 'rand', 'comment_count' ), true ) ) {
			$vars['orderby'] = $q['otvOrderBy'];
		}

		/* No pagination below the loop: skip counting every matching post (see otv_query_counts()). */
		if ( ! empty( $q['otvNoCount'] ) ) {
			$vars['no_found_rows'] = true;
		}

		return $vars;
	},
	10,
	2
);

/**
 * Posts shown so far by "unique" loops on this page; add more with $add.
 *
 * @param int[] $add Post ids to record.
 * @return int[]
 */
function otv_unique_posts( array $add = array() ): array {
	static $shown = array();
	foreach ( $add as $id ) {
		$shown[ (int) $id ] = (int) $id;
	}
	return array_values( $shown );
}

/*
 * Record posts as they are rendered by a "unique" loop (each card has a post
 * title). Counting rendered posts, not queried ones, keeps the extra queries
 * of pagination blocks from hiding posts. Post Template renders its cards
 * without the loop's context, so the loop's setting is kept here meanwhile.
 */
function otv_unique_loop( ?bool $set = null ): bool {
	static $active = false;
	if ( null !== $set ) {
		$active = $set;
	}
	return $active;
}
add_filter(
	'render_block_context',
	static function ( $context, $parsed ) {
		if ( 'core/post-template' === ( $parsed['blockName'] ?? '' ) ) {
			otv_unique_loop( ! empty( $context['query']['otvUnique'] ) );
		}
		return $context;
	},
	10,
	2
);
add_filter(
	'render_block_core/post-template',
	static function ( $html ) {
		otv_unique_loop( false );
		return $html;
	}
);
add_filter(
	'render_block_core/post-title',
	static function ( $html, $parsed, $instance ) {
		if ( otv_unique_loop() && $instance instanceof WP_Block && ! empty( $instance->context['postId'] ) ) {
			otv_unique_posts( array( (int) $instance->context['postId'] ) );
		}
		return $html;
	},
	10,
	3
);

/**
 * Whether any of these blocks shows the number of results or pages.
 */
function otv_query_counts( array $blocks ): bool {
	foreach ( $blocks as $block ) {
		$name = (string) ( $block['blockName'] ?? '' );
		if ( str_starts_with( $name, 'core/query-pagination' ) || 'core/query-total' === $name || 'core/query' === $name ) {
			return true; // A nested loop keeps its own count; play safe.
		}
		if ( ! empty( $block['innerBlocks'] ) && otv_query_counts( $block['innerBlocks'] ) ) {
			return true;
		}
	}
	return false;
}

/*
 * A Query Loop without pagination needs only its posts, not the total number
 * of matching posts, which the database has to count over the whole table on
 * every loop (SQL_CALC_FOUND_ROWS). The loop's Post Template gets a mark in
 * its query context, and its query skips the count.
 */
add_filter(
	'render_block_context',
	static function ( $context, $parsed, $parent = null ) {
		if ( 'core/post-template' === ( $parsed['blockName'] ?? '' ) && $parent instanceof WP_Block && 'core/query' === $parent->name
			&& isset( $context['query'] ) && is_array( $context['query'] ) && empty( $context['query']['inherit'] )
			&& ! otv_query_counts( (array) ( $parent->parsed_block['innerBlocks'] ?? array() ) )
			&& apply_filters( 'otv_query_skip_count', true, $parent->parsed_block ) ) {
			$context['query']['otvNoCount'] = true;
		}
		return $context;
	},
	10,
	3
);
