<?php
/**
 * Query Loop extensions, set as extra keys of the block's "query" attribute
 * (editable in the code editor; kept by the block editor):
 *
 * - "otvExcludeCategories": [ids]  Leave out posts in these categories.
 * - "otvExcludeTerms": {"post_tag": [ids]} Leave out posts with these terms.
 * - "otvRelated": "tags"|"category" Posts related to the current single post.
 * - "otvExcludeCurrent": true      Leave out the post being viewed.
 * - "otvPostIn": [ids]             Only these posts, in this order (no pinned extras).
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
			// Pinned posts would otherwise be put on top, though not in the list.
			$vars['ignore_sticky_posts'] = true;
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

/**
 * The page that lists what a query shows: the archive of the single term it
 * includes, or the posts page when it includes no particular term (leaving
 * terms out does not count). Empty when there is no such page, or it is the
 * one being viewed.
 *
 * @param array $query Query Loop "query" attribute.
 */
function otv_query_archive_url( array $query ): string {
	foreach ( array( 'inherit', 'otvRelated', 'otvPostIn', 'author', 'search', 'parents' ) as $key ) {
		if ( ! empty( $query[ $key ] ) ) {
			return '';
		}
	}
	if ( 'only' === ( $query['sticky'] ?? '' ) || 'post' !== ( $query['postType'] ?? 'post' ) ) {
		return '';
	}

	$terms = (array) ( $query['taxQuery'] ?? array() );
	$terms = isset( $terms['include'] ) || isset( $terms['exclude'] ) ? (array) ( $terms['include'] ?? array() ) : $terms;
	$ids   = $terms ? array_unique( array_merge( ...array_values( array_map( 'array_values', $terms ) ) ) ) : array();

	if ( ! $ids ) {
		$page = (int) get_option( 'page_for_posts' );
		if ( ! $page || get_queried_object_id() === $page ) {
			return '';
		}
		return (string) get_permalink( $page );
	}
	if ( 1 !== count( $ids ) ) {
		return '';
	}
	$term    = get_term( (int) reset( $ids ) );
	$current = get_queried_object();
	if ( ! $term instanceof WP_Term || ! is_taxonomy_viewable( $term->taxonomy ) || ( $current instanceof WP_Term && $current->term_id === $term->term_id ) ) {
		return '';
	}
	$link = get_term_link( $term );
	return is_wp_error( $link ) ? '' : $link;
}

/**
 * The "query" attributes of every Query Loop in a block, or null when the
 * block holds a heading of its own (it is then a section, not one list).
 */
function otv_block_queries( array $block ): ?array {
	if ( 'core/heading' === $block['blockName'] ) {
		return null;
	}
	if ( 'core/query' === $block['blockName'] ) {
		return array( (array) ( $block['attrs']['query'] ?? array() ) );
	}
	$queries = array();
	foreach ( $block['innerBlocks'] as $inner ) {
		$found = otv_block_queries( $inner );
		if ( null === $found ) {
			return null;
		}
		array_push( $queries, ...$found );
	}
	return $queries;
}

/**
 * Whether a block is, or holds, a list of forum topics: a Discourse topics
 * block or the forum's <d-topics-list> embed. False for a section with a
 * heading of its own.
 */
function otv_block_has_forum_list( array $block ): bool {
	$name = (string) $block['blockName'];
	if ( 'core/heading' === $name ) {
		return false;
	}
	if ( ( str_contains( $name, 'discourse' ) && str_contains( $name, 'topics' ) ) || str_contains( (string) $block['innerHTML'], '<d-topics-list' ) ) {
		return true;
	}
	foreach ( $block['innerBlocks'] as $inner ) {
		if ( otv_block_has_forum_list( $inner ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Forum list blocks without their own "more" link under the list, for a section
 * whose title already has the link at its side.
 */
function otv_block_without_forum_more( array $block ): array {
	$name = (string) $block['blockName'];
	if ( str_contains( $name, 'discourse' ) && str_contains( $name, 'topics' ) ) {
		$block['attrs']['moreText'] = '';
	}
	foreach ( $block['innerBlocks'] as $i => $inner ) {
		$block['innerBlocks'][ $i ] = otv_block_without_forum_more( $inner );
	}
	return $block;
}

/**
 * The link at the side of a section title.
 */
function otv_badge_more( string $url, string $label ): string {
	return '<a class="otv-badge-more" href="' . esc_url( $url ) . '">' . esc_html( $label ) . ' <span aria-hidden="true">→</span></a>';
}

/**
 * Link each badge heading to the archive of the Query Loop(s) right after it.
 * Headings that already contain a link keep it. With $more, a heading that
 * leads somewhere also gets an "All →" link at its side, and one above a list
 * of forum topics gets "Join the community →".
 *
 * @param array $blocks Sibling blocks, as parsed.
 * @param bool  $more   Add the "All →" link.
 */
function otv_link_block_titles( array $blocks, bool $more = false ): array {
	$heading = null; // Index of a badge heading waiting for its list.
	foreach ( $blocks as $i => $block ) {
		if ( null === $block['blockName'] && '' === trim( $block['innerHTML'] ) ) {
			continue; // Whitespace between blocks.
		}
		if ( null !== $heading ) {
			$queries = (array) otv_block_queries( $block );
			$html    = $blocks[ $heading ]['innerHTML'];
			$urls    = array_unique( array_map( 'otv_query_archive_url', $queries ) );
			if ( ! str_contains( $html, '<a ' ) && 1 === count( $urls ) && '' !== $urls[0] ) {
				$html = preg_replace_callback(
					'~(<h([1-6])\b[^>]*>)(.*?)(</h\2>)~s',
					static fn( $m ) => $m[1] . '<a href="' . esc_url( $urls[0] ) . '">' . $m[3] . '</a>' . $m[4],
					$html,
					1
				);
			}
			// The title's own link, set by hand or just above, is where "All" leads.
			$side = '';
			if ( $more && $queries && preg_match( '~<a\s[^>]*?href="([^"]+)"~', $html, $link ) ) {
				$side = otv_badge_more( html_entity_decode( $link[1] ), __( 'All', 'omniatv-theme' ) );
			} elseif ( $more && ! $queries && otv_block_has_forum_list( $block ) && '' !== otv_forum_address() ) {
				$side         = otv_badge_more( otv_forum_address(), __( 'Join the community', 'omniatv-theme' ) );
				$blocks[ $i ] = otv_block_without_forum_more( $block );
				$block        = $blocks[ $i ]; // The walk below goes on from the changed block.
			}
			if ( $side ) {
				$html = preg_replace_callback( '~</h[1-6]>~', static fn( $m ) => ' ' . $side . $m[0], $html, 1 );
			}
			$blocks[ $heading ]['innerHTML']    = $html;
			$blocks[ $heading ]['innerContent'] = array( $html );
		}
		$heading = 'core/heading' === $block['blockName']
			&& str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'is-style-badge' ) ? $i : null;

		if ( $block['innerBlocks'] ) {
			$blocks[ $i ]['innerBlocks'] = otv_link_block_titles( $block['innerBlocks'], $more );
		}
	}
	return $blocks;
}

/* Before do_blocks (priority 9), while the content is still block markup. */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! str_contains( $content, 'is-style-badge' ) || ( ! str_contains( $content, '<!-- wp:query ' ) && ! str_contains( $content, 'discourse' ) && ! str_contains( $content, '<d-topics-list' ) ) ) {
			return $content;
		}
		// The front page of the new design shows "All →" beside its section titles, as its own blocks do.
		$more = is_front_page() && otv_is_tiles();
		return serialize_blocks( otv_link_block_titles( parse_blocks( $content ), $more ) );
	},
	8
);
