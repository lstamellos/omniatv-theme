<?php
/**
 * Query Loop extensions, set as extra keys of the block's "query" attribute
 * (editable in the code editor; kept by the block editor):
 *
 * - "otvExcludeCategories": [ids]  Leave out posts in these categories.
 * - "otvExcludeTerms": {"post_tag": [ids]} Leave out posts with these terms.
 * - "otvRelated": "tags"|"category" Posts related to the current single post.
 * - "otvExcludeCurrent": true      Leave out the post being viewed.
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

		return $vars;
	},
	10,
	2
);
