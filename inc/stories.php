<?php
/**
 * Data and markup of the omniatv/stories block (blocks/stories).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * The terms named in a block's "terms" field (names, slugs or ids, comma
 * separated). Tags are looked for first, then categories.
 *
 * @return WP_Term[]
 */
function otv_stories_terms( string $list ): array {
	$terms = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', $list ) ) ) as $wanted ) {
		$found = null;
		if ( ctype_digit( $wanted ) ) {
			$term  = get_term( (int) $wanted );
			$found = $term instanceof WP_Term && in_array( $term->taxonomy, array( 'post_tag', 'category' ), true ) ? $term : null;
		}
		foreach ( array( 'name', 'slug' ) as $field ) {
			foreach ( array( 'post_tag', 'category' ) as $taxonomy ) {
				$term  = $found ? false : get_term_by( $field, $wanted, $taxonomy );
				$found = $term instanceof WP_Term ? $term : $found;
			}
		}
		if ( $found ) {
			$terms[ $found->term_id ] = $found;
		}
	}
	return array_values( $terms );
}

/**
 * Tags of the latest articles, the most recently used first, each with the
 * date of its latest article. One query of recent posts, kept for 15 minutes.
 *
 * @return array<int,int> Term id => timestamp.
 */
function otv_stories_active_tags(): array {
	$active = get_transient( 'otv_active_tags' );
	if ( is_array( $active ) ) {
		return $active;
	}
	$active = array();
	$posts  = get_posts( array( 'posts_per_page' => 80, 'ignore_sticky_posts' => true, 'suppress_filters' => false ) );
	foreach ( $posts as $post ) {
		foreach ( (array) get_the_tags( $post->ID ) as $tag ) {
			if ( $tag instanceof WP_Term && ! isset( $active[ $tag->term_id ] ) ) {
				$active[ $tag->term_id ] = (int) get_post_time( 'U', true, $post );
			}
		}
	}
	set_transient( 'otv_active_tags', $active, 15 * MINUTE_IN_SECONDS );
	return $active;
}

/**
 * Tags with at least $min articles, among those with an article in the last
 * $days days (0: all), each with the date of its latest article: the ones with
 * the most articles first, or with $latest_first the most recently used. One
 * query, kept for 15 minutes.
 *
 * @return array<int,int> Term id => timestamp.
 */
function otv_stories_ranked_tags( int $days, int $min = 1, bool $latest_first = false ): array {
	global $wpdb;
	$key    = 'otv_tags_' . $days . '_' . $min . '_' . (int) $latest_first;
	$ranked = get_transient( $key );
	if ( is_array( $ranked ) ) {
		return $ranked;
	}
	$since = $days > 0 ? gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) : '1970-01-01 00:00:00';
	$order = $latest_first ? 'latest DESC, tt.count DESC' : 'tt.count DESC, latest DESC';
	$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT tt.term_id, MAX(p.post_date_gmt) AS latest
			FROM {$wpdb->term_taxonomy} tt
			INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
			WHERE tt.taxonomy = 'post_tag' AND tt.count >= %d AND p.post_type = 'post' AND p.post_status = 'publish' AND p.post_date_gmt >= %s
			GROUP BY tt.term_id, tt.count
			ORDER BY {$order}
			LIMIT 48", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$min,
			$since
		)
	);
	$ranked = array();
	foreach ( (array) $rows as $row ) {
		$ranked[ (int) $row->term_id ] = (int) strtotime( $row->latest . ' UTC' );
	}
	set_transient( $key, $ranked, 15 * MINUTE_IN_SECONDS );
	return $ranked;
}

/**
 * The topic strip's choice of tags: the block's own settings, else the theme's
 * (Appearance → Theme settings).
 *
 * @return array{mode:string,days:int,min:int,manual:string}
 */
function otv_stories_topic_choice( array $a ): array {
	$mode = (string) ( $a['mode'] ?? '' );
	$mode = '' !== $mode ? $mode : (string) get_option( 'otv_topics_mode', '' );
	return array(
		'mode'   => in_array( $mode, array( 'total', 'recent', 'manual' ), true ) ? $mode : 'active',
		'days'   => (int) ( $a['days'] ?? 0 ) ?: ( (int) get_option( 'otv_topics_days', 90 ) ?: 90 ),
		'min'    => (int) ( $a['min'] ?? 0 ) ?: ( (int) get_option( 'otv_topics_min', 5 ) ?: 5 ),
		'manual' => (string) get_option( 'otv_topics_manual', '' ),
	);
}

/**
 * The next recently active tag no earlier block of this page has shown, with
 * at least two articles.
 */
function otv_stories_next_topic(): ?WP_Term {
	static $used = array();
	foreach ( array_keys( otv_stories_active_tags() ) as $id ) {
		$term = get_term( $id, 'post_tag' );
		if ( $term instanceof WP_Term && $term->count > 1 && ! isset( $used[ $id ] ) ) {
			$used[ $id ] = true;
			return $term;
		}
	}
	return null;
}

/**
 * Articles of the given terms (any of them), newest first, leaving out those
 * already on the page.
 *
 * @param WP_Term[] $terms  Empty: all articles.
 * @param array     $extra  Extra WP_Query arguments.
 * @return WP_Post[]
 */
function otv_stories_posts( array $terms, int $count, array $extra = array() ): array {
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'has_password'        => false,
		'post__not_in'        => otv_unique_posts(),
	);
	if ( $terms ) {
		$tax = array( 'relation' => 'OR' );
		foreach ( $terms as $term ) {
			$tax[] = array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id );
		}
		$args['tax_query'] = $tax;
	}
	$posts = ( new WP_Query( array_merge( $args, $extra ) ) )->posts;
	otv_unique_posts( wp_list_pluck( $posts, 'ID' ) );
	return $posts;
}

/**
 * Labels of an article: its series (a category marked as one) or else its
 * primary category, then up to $topics tags. $part "kind" gives only the first,
 * "topics" only the tags (a row of their own, under the title).
 */
function otv_stories_labels( WP_Post $post, int $topics = 1, string $part = '' ): string {
	$html   = '';
	$series = null;
	foreach ( get_the_category( $post->ID ) as $category ) {
		if ( otv_is_series( $category ) ) {
			$series = $category;
			break;
		}
	}
	if ( 'topics' === $part ) {
		$html = '';
	} elseif ( $series ) {
		$html .= '<span class="otv-label otv-label--series">' . esc_html( $series->name ) . '</span>';
	} else {
		$primary = otv_get_primary_category( $post->ID );
		if ( $primary ) {
			$html .= '<span class="otv-label otv-label--format">' . esc_html( $primary->name ) . '</span>';
		}
	}
	foreach ( array_slice( (array) ( get_the_tags( $post->ID ) ?: array() ), 0, 'kind' === $part ? 0 : $topics ) as $tag ) {
		$html .= '<span class="otv-label otv-label--topic">' . esc_html( $tag->name ) . '</span>';
	}
	return '' === $html ? '' : '<span class="otv-labels' . ( $part ? ' otv-labels--' . $part : '' ) . '">' . $html . '</span>';
}

/**
 * The article's picture, whole, in a box of the given shape; the space left over
 * is filled with a blurred copy (as in the other lists). An empty box without one.
 */
function otv_stories_image( WP_Post $post, string $class, string $size = 'medium_large', bool $first = false, string $sizes = '' ): string {
	$attrs = array( 'alt' => '', 'class' => 'otv-st__img' );
	// How wide the box is, so that the browser does not take a file for the whole screen.
	if ( '' !== $sizes ) {
		$attrs['sizes'] = $sizes;
	}
	if ( $first ) {
		$attrs['loading']       = 'eager';
		$attrs['fetchpriority'] = 'high';
	}
	$image = get_the_post_thumbnail( $post, $size, $attrs );
	if ( '' !== $image ) {
		$image .= otv_thumb_copy( $image );
		$class .= ' otv-thumb';
	}
	if ( otv_is_video_post( $post->ID ) ) {
		$image .= '<span class="otv-st__play" aria-hidden="true">' . otv_icon( 'play' ) . '</span>';
	}
	return '<span class="otv-st__media ' . esc_attr( $class ) . '">' . $image . '</span>';
}

function otv_stories_date( WP_Post $post ): string {
	/* translators: short date of article lists (day/month), see https://www.php.net/date */
	$format = get_the_date( 'Y', $post ) === wp_date( 'Y' ) ? _x( 'd/m', 'short date', 'omniatv-theme' ) : _x( 'd/m/Y', 'short date with year', 'omniatv-theme' );
	return '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( $format, $post ) ) . '</time>';
}

function otv_stories_byline( WP_Post $post ): string {
	$names = wp_strip_all_tags( otv_author_links( $post->ID, false ) );
	return '<span class="otv-st__meta">' . ( '' !== trim( $names ) ? esc_html( trim( $names ) ) . ' · ' : '' ) . otv_stories_date( $post ) . '</span>';
}

function otv_stories_title( WP_Post $post, string $tag = 'h3' ): string {
	return '<' . $tag . ' class="otv-st__title">' . wp_kses_post( get_the_title( $post ) ) . '</' . $tag . '>';
}

/* Minutes of reading; counts words by spaces, which also works for Greek. */
function otv_stories_minutes( WP_Post $post ): int {
	$words = preg_split( '/\s+/u', trim( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ), -1, PREG_SPLIT_NO_EMPTY );
	return max( 1, (int) ceil( count( (array) $words ) / 200 ) );
}

/**
 * Heading row of a section: title and the link to everything.
 */
function otv_stories_head( string $title, string $url, string $more, string $tag = 'h2' ): string {
	if ( '' === $title ) {
		return '';
	}
	$link = '';
	if ( '' !== $url ) {
		$link = '<a class="otv-st__more" href="' . esc_url( $url ) . '">' . esc_html( '' !== $more ? $more : __( 'All', 'omniatv-theme' ) ) . ' <span aria-hidden="true">→</span></a>';
	}
	return '<div class="otv-st__head"><' . $tag . ' class="otv-st__heading">' . esc_html( $title ) . '</' . $tag . '>' . $link . '</div>';
}

/**
 * The block's HTML, empty when there is nothing to show.
 */
function otv_stories_render( array $a ): string {
	$layout   = (string) ( $a['layout'] ?? 'cards' );
	$defaults = array( 'lead' => 3, 'list' => 3, 'box' => 3, 'cards' => 4, 'text' => 4, 'topics' => 6, 'video' => 3, 'feed' => 4, 'index' => 60 );
	$count    = min( 'index' === $layout ? 200 : 24, (int) ( $a['count'] ?? 0 ) ?: ( $defaults[ $layout ] ?? 4 ) );
	$terms    = otv_stories_terms( (string) ( $a['terms'] ?? '' ) );
	$named    = '' !== trim( (string) ( $a['terms'] ?? '' ) );
	$title    = (string) ( $a['title'] ?? '' );
	$more     = (string) ( $a['more'] ?? '' );
	$url      = (string) ( $a['moreUrl'] ?? '' );

	if ( $named && ! $terms && 'topics' !== $layout ) {
		return ''; // A misspelt topic shows nothing rather than everything.
	}
	if ( 1 === count( $terms ) ) {
		$link  = get_term_link( $terms[0] );
		$url   = '' !== $url ? $url : ( is_wp_error( $link ) ? '' : $link );
		$title = '' !== $title ? $title : ( 'box' === $layout ? $terms[0]->name : '' );
	}

	// Articles chosen by hand, in the chosen order, instead of the automatic ones.
	$ids  = 'manual' === ( $a['source'] ?? '' ) && ! in_array( $layout, array( 'topics', 'index', 'feed' ), true )
		? array_values( array_unique( array_filter( array_map( 'absint', (array) ( $a['ids'] ?? array() ) ) ) ) )
		: array();
	if ( 'manual' === ( $a['source'] ?? '' ) && ! $ids && ! in_array( $layout, array( 'topics', 'index', 'feed' ), true ) ) {
		return ''; // Nothing chosen yet: not the newest in their place.
	}
	$pick = static fn( array $from, int $many, array $extra = array() ): array => $ids
		? otv_stories_posts( array(), count( $ids ), array( 'post__in' => $ids, 'orderby' => 'post__in' ) )
		: otv_stories_posts( $from, $many, $extra );

	switch ( $layout ) {
		case 'lead':
			// Pinned (sticky) posts come first, whatever the block's topics; the rest
			// are the newest, unless the theme is set to lead with pinned posts only.
			// The first is the big one, the others sit under it.
			$posts  = array();
			$sticky = ! $ids && ( ! empty( $a['sticky'] ) || ! isset( $a['sticky'] ) )
				? array_diff( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ), otv_unique_posts() )
				: array();
			if ( $sticky ) {
				$posts = otv_stories_posts( array(), $count, array( 'post__in' => $sticky ) );
			}
			// With no pinned post to show, the newest still lead: the top is never empty.
			$only = (string) ( $a['stickyOnly'] ?? '' );
			$only = '' === $only ? (bool) get_option( 'otv_lead_sticky_only' ) : 'yes' === $only;
			if ( $ids ) {
				$posts = $pick( $terms, $count );
			} elseif ( count( $posts ) < $count && ( ! $posts || ! $only ) ) {
				$posts = array_merge( $posts, otv_stories_posts( $terms, $count - count( $posts ) ) );
			}
			if ( ! $posts ) {
				return '';
			}
			$post  = $posts[0];
			$intro = otv_get_subtitle( $post->ID );
			$intro = '' !== $intro ? $intro : (string) $post->post_excerpt;
			$names = trim( wp_strip_all_tags( otv_author_links( $post->ID, false ) ) );
			$meta  = array_filter(
				array(
					'' !== $intro ? wp_trim_words( $intro, 30 ) : '',
					$names,
					/* translators: %d: minutes of reading. */
					otv_minutes_label( $post ),
				)
			);
			$big = '<a class="otv-st-lead" href="' . esc_url( get_permalink( $post ) ) . '">' . otv_stories_image( $post, 'otv-st-lead__media', 'large', true, '(max-width: 1000px) 100vw, 820px' )
				. '<span class="otv-st-lead__card">' . otv_stories_labels( $post, 0, 'kind' ) . otv_stories_title( $post, is_front_page() && ! get_option( 'otv_home_h1' ) ? 'h1' : 'h2' ) . otv_stories_labels( $post, 3, 'topics' )
				. '<span class="otv-st__meta">' . esc_html( implode( ' · ', $meta ) ) . '</span></span></a>';
			$rest = '';
			foreach ( array_slice( $posts, 1 ) as $other ) {
				$rest .= '<a class="otv-tile otv-st-second" href="' . esc_url( get_permalink( $other ) ) . '">' . otv_stories_image( $other, 'otv-st-second__media', 'medium_large', false, '(max-width: 700px) 100vw, 400px' )
					. '<span class="otv-st-second__body">' . otv_stories_labels( $other, 0, 'kind' ) . otv_stories_title( $other, 'h2' ) . otv_stories_labels( $other, 2, 'topics' )
					. '<span class="otv-st__meta">' . otv_stories_date( $other ) . '</span></span></a>';
			}
			return '' === $rest ? $big : '<div class="otv-st-leadset">' . $big . '<div class="otv-st-leadset__more">' . $rest . '</div></div>';

		case 'list':
			$posts = $pick( $terms, $count );
			if ( ! $posts ) {
				return '';
			}
			if ( '' === $url ) {
				$url = otv_posts_page_url();
			}
			$items = '';
			foreach ( $posts as $post ) {
				$items .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . otv_stories_labels( $post, 0, 'kind' ) . otv_stories_title( $post ) . otv_stories_labels( $post, 2, 'topics' ) . '</a></li>';
			}
			return '<div class="otv-tile otv-st-list">' . otv_stories_head( '' !== $title ? $title : __( 'Latest', 'omniatv-theme' ), $url, $more ) . '<ul>' . $items . '</ul></div>';

		case 'box':
			if ( ! $terms && ! $ids ) {
				$topic = otv_stories_next_topic();
				if ( ! $topic ) {
					return '';
				}
				$terms = array( $topic );
				$link  = get_term_link( $topic );
				$url   = is_wp_error( $link ) ? '' : $link;
				$title = '' !== $title ? $title : $topic->name;
			}
			$posts = $pick( $terms, $count );
			if ( ! $posts ) {
				return '';
			}
			return otv_stories_box( $posts, $title, $url, $more, (string) ( $a['tone'] ?? '' ) );

		case 'cards':
		case 'video':
		case 'text':
			$extra = 'video' === $layout && ! $terms ? array( 'meta_query' => array( array( 'key' => otv_video_meta_key(), 'compare' => 'EXISTS' ) ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
			$posts = $pick( $terms, $count, $extra );
			if ( ! $posts ) {
				return '';
			}
			$items = '';
			foreach ( $posts as $post ) {
				$items .= '<li><a class="otv-tile" href="' . esc_url( get_permalink( $post ) ) . '">';
				if ( 'text' === $layout ) {
					$items .= otv_stories_title( $post ) . otv_stories_byline( $post );
				} else {
					$items .= otv_stories_image(
						$post,
						'otv-st-card__media',
						'medium_large',
						false,
						'video' === $layout ? '(max-width: 600px) 100vw, (max-width: 1000px) 50vw, 400px' : '(max-width: 600px) 112px, (max-width: 1000px) 50vw, 300px'
					) . '<span class="otv-st-card__body">'
						. ( 'video' === $layout ? otv_stories_labels( $post, 0 ) : '' ) . otv_stories_title( $post )
						. ( 'video' === $layout ? '' : otv_stories_byline( $post ) ) . '</span>';
				}
				$items .= '</a></li>';
			}
			return '<section class="otv-st-' . $layout . '">' . otv_stories_head( $title, $url, $more ) . '<ul class="otv-st-grid">' . $items . '</ul></section>';

		case 'topics':
			$dates  = array();
			$choice = otv_stories_topic_choice( $a );
			if ( ! $named && 'manual' === $choice['mode'] ) {
				$terms = otv_stories_terms( $choice['manual'] );
				$named = true;
			}
			if ( ! $named ) {
				$ranked = 'recent' === $choice['mode']
					? otv_stories_ranked_tags( 0, $choice['min'], true )
					: otv_stories_ranked_tags( 'total' === $choice['mode'] ? 0 : $choice['days'] );
				$hidden = otv_stories_terms( (string) ( $a['hide'] ?? '' ) . ',' . get_option( 'otv_hidden_topics', '' ) );
				$ranked = array_diff_key( $ranked, array_flip( wp_list_pluck( $hidden, 'term_id' ) ) );
				foreach ( array_slice( $ranked, 0, $count, true ) as $id => $time ) {
					$term = get_term( $id, 'post_tag' );
					if ( $term instanceof WP_Term ) {
						$terms[]      = $term;
						$dates[ $id ] = $time;
					}
				}
			} else {
				$active = otv_stories_active_tags();
				foreach ( $terms as $term ) {
					$dates[ $term->term_id ] = $active[ $term->term_id ] ?? otv_stories_latest( $term );
				}
			}
			$items = '';
			foreach ( $terms as $term ) {
				$link = get_term_link( $term );
				if ( is_wp_error( $link ) ) {
					continue;
				}
				$date = '';
				if ( ! empty( $dates[ $term->term_id ] ) ) {
					/* translators: %s: date of the latest article. */
					$date = '<span class="otv-st__meta">' . esc_html( sprintf( __( 'Latest article %s', 'omniatv-theme' ), wp_date( _x( 'd/m', 'short date', 'omniatv-theme' ), $dates[ $term->term_id ] ) ) ) . '</span>';
				}
				$number = number_format_i18n( $term->count );
				$spoken = otv_articles_label( $term->count );
				$total  = '<span class="otv-st__count"><span aria-hidden="true">' . esc_html( $number ) . '</span><span class="screen-reader-text">' . esc_html( $spoken ) . '</span></span>';
				$items .= '<li><a class="otv-tile" href="' . esc_url( $link ) . '">' . $total . '<span class="otv-st__title">' . esc_html( $term->name ) . '</span>' . $date . '</a></li>';
			}
			return $items ? '<section class="otv-st-topics">' . otv_stories_head( $title, $url, $more ) . '<ul>' . $items . '</ul></section>' : '';

		case 'index':
			$all = $named ? $terms : get_terms( array( 'taxonomy' => 'post_tag', 'orderby' => 'count', 'order' => 'DESC', 'number' => $count, 'hide_empty' => true ) );
			if ( is_wp_error( $all ) ) {
				return '';
			}
			$items = '';
			foreach ( $all as $term ) {
				$link = get_term_link( $term );
				if ( is_wp_error( $link ) ) {
					continue;
				}
				$number = otv_articles_label( $term->count );
				$items .= '<li><a class="otv-tile" href="' . esc_url( $link ) . '"><span class="otv-st__title">' . esc_html( $term->name ) . '</span><span class="otv-st__meta">' . esc_html( $number ) . '</span></a></li>';
			}
			return $items ? '<section class="otv-st-index">' . otv_stories_head( $title, $url, $more ) . '<ul>' . $items . '</ul></section>' : '';

		case 'feed':
			return otv_stories_feed( (string) ( $a['feedUrl'] ?? '' ), $count, $title, $url, $more );
	}
	return '';
}

/* A topic's box: its first article large, the others as rows with a small picture. */
function otv_stories_box( array $posts, string $title, string $url, string $more = '', string $tone = '' ): string {
	$first = array_shift( $posts );
	$rows  = '';
	foreach ( $posts as $post ) {
		$rows .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '"><span class="otv-st-box__text">' . otv_stories_title( $post, 'h4' ) . otv_stories_byline( $post ) . '</span>'
			. otv_stories_image( $post, 'otv-st-box__thumb', 'medium', false, '84px' ) . '</a></li>';
	}
	$tone = sanitize_html_class( $tone );
	return '<section class="otv-st-box' . ( $tone ? ' otv-tone-' . $tone : '' ) . '">' . otv_stories_head( $title, $url, '' !== $more ? $more : __( 'The whole topic', 'omniatv-theme' ) )
		. '<a class="otv-st-box__first" href="' . esc_url( get_permalink( $first ) ) . '">' . otv_stories_image( $first, 'otv-st-box__media', 'medium_large', false, '(max-width: 700px) 100vw, 400px' )
		. '<span class="otv-st-box__body">' . otv_stories_title( $first ) . otv_stories_byline( $first ) . '</span></a>'
		. ( $rows ? '<ul>' . $rows . '</ul>' : '' ) . '</section>';
}

/* Timestamp of a term's latest article, kept for 15 minutes. */
function otv_stories_latest( WP_Term $term ): int {
	$key  = 'otv_latest_' . $term->term_id;
	$time = get_transient( $key );
	if ( false === $time ) {
		$posts = get_posts(
			array(
				'posts_per_page' => 1,
				'tax_query'      => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$time  = $posts ? (int) get_post_time( 'U', true, $posts[0] ) : 0;
		set_transient( $key, $time, 15 * MINUTE_IN_SECONDS );
	}
	return (int) $time;
}

/* Cards from another site's RSS feed (a forum, for instance). WordPress caches the feed. */
function otv_stories_feed( string $feed_url, int $count, string $title, string $url, string $more ): string {
	if ( '' === $feed_url ) {
		if ( current_user_can( 'edit_theme_options' ) && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<p>' . esc_html__( 'Set the RSS feed address in the block settings.', 'omniatv-theme' ) . '</p>';
		}
		return '';
	}
	include_once ABSPATH . WPINC . '/feed.php';
	$feed = fetch_feed( esc_url_raw( $feed_url ) );
	if ( is_wp_error( $feed ) ) {
		return '';
	}
	$items = '';
	foreach ( $feed->get_items( 0, $count ) as $item ) {
		$category = $item->get_category();
		$date     = $item->get_date( 'U' );
		$items   .= '<li><a class="otv-tile" href="' . esc_url( $item->get_permalink() ) . '">'
			. ( $category ? '<span class="otv-label otv-label--format">' . esc_html( $category->get_label() ) . '</span>' : '' )
			. '<h3 class="otv-st__title">' . esc_html( wp_strip_all_tags( (string) $item->get_title() ) ) . '</h3>'
			. ( $date ? '<span class="otv-st__meta">' . esc_html( wp_date( _x( 'd/m', 'short date', 'omniatv-theme' ), (int) $date ) ) . '</span>' : '' )
			. '</a></li>';
	}
	return $items ? '<section class="otv-st-feed">' . otv_stories_head( $title, $url, $more ) . '<ul class="otv-st-grid">' . $items . '</ul></section>' : '';
}

/**
 * The editor draws each block with a request of its own, so a section would not
 * know what the sections above it show. Before previewing one, draw (and throw
 * away) the sections above it in the saved page, as the site does.
 *
 * @param array $attributes Attributes of the section about to be previewed.
 */
function otv_stories_replay( array $attributes ): void {
	static $done = false;
	$post_id = absint( $_GET['post_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$type    = WP_Block_Type_Registry::get_instance()->get_registered( 'omniatv/stories' );
	if ( $done || ! $type || ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$done = true;
	// Only what decides the section's content, so that classes and spacing do not matter.
	$own    = array_diff_key( (array) $type->get_attributes(), array_flip( array( 'className', 'style', 'lock', 'metadata', 'align', 'anchor' ) ) );
	$key    = static function ( array $a ) use ( $type, $own ): array {
		$a = array_intersect_key( $type->prepare_attributes_for_render( $a ), $own );
		ksort( $a );
		return $a;
	};
	$target = $key( $attributes );
	$above  = array();
	$walk   = static function ( array $blocks ) use ( &$walk, &$above, $key, $target ): bool {
		foreach ( $blocks as $block ) {
			if ( 'omniatv/stories' === $block['blockName'] ) {
				if ( $key( $block['attrs'] ) === $target ) {
					return true;
				}
				$above[] = $block['attrs'];
			}
			if ( $walk( $block['innerBlocks'] ) ) {
				return true;
			}
		}
		return false;
	};
	// A section not found in the saved page (just added or changed) is drawn on its own.
	if ( $walk( parse_blocks( (string) get_post_field( 'post_content', $post_id ) ) ) ) {
		foreach ( $above as $attrs ) {
			otv_stories_render( $type->prepare_attributes_for_render( $attrs ) );
		}
	}
}
