<?php
/**
 * The inner pages of the "tiles" design: rows of articles,
 * filters, side boxes, the topics page and the video lists. All of it follows
 * the site's own categories, tags, series and menus.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Terms found on the latest articles of a list: what else it talks about.
 * Returns array( 'tags' => WP_Term[], 'series' => WP_Term[] ), kept for an hour.
 */
function otv_list_related( WP_Term $term ): array {
	$key = 'otv_related_' . $term->term_id;
	$ids = get_transient( $key );
	if ( ! is_array( $ids ) ) {
		$posts = get_posts(
			array(
				'posts_per_page' => 60,
				'fields'         => 'ids',
				'tax_query'      => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		update_object_term_cache( $posts, 'post' );
		$seen = array(
			'tags'   => array(),
			'series' => array(),
		);
		foreach ( $posts as $post_id ) {
			foreach ( (array) ( get_the_tags( $post_id ) ?: array() ) as $tag ) {
				$seen['tags'][ $tag->term_id ] = ( $seen['tags'][ $tag->term_id ] ?? 0 ) + 1;
			}
			foreach ( get_the_category( $post_id ) as $category ) {
				if ( otv_is_series( $category ) ) {
					$seen['series'][ $category->term_id ] = ( $seen['series'][ $category->term_id ] ?? 0 ) + 1;
				}
			}
		}
		$ids = array();
		foreach ( $seen as $kind => $found ) {
			unset( $found[ $term->term_id ] );
			arsort( $found );
			$ids[ $kind ] = array_slice( array_keys( $found ), 0, 8 );
		}
		set_transient( $key, $ids, HOUR_IN_SECONDS );
	}
	$out = array();
	foreach ( array( 'tags' => 'post_tag', 'series' => 'category' ) as $kind => $taxonomy ) {
		$out[ $kind ] = array_values( array_filter( array_map( static fn( $id ) => get_term( (int) $id, $taxonomy ), (array) ( $ids[ $kind ] ?? array() ) ), static fn( $t ) => $t instanceof WP_Term ) );
	}
	return $out;
}

/* A box of the side column: title and the terms as pills. */
function otv_list_box( string $title, array $terms, string $kind ): string {
	$items = '';
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$items .= '<a class="otv-label otv-label--' . $kind . '" href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a>';
		}
	}
	return $items ? '<section class="otv-aside__box"><h2 class="otv-aside__title">' . esc_html( $title ) . '</h2><div class="otv-aside__pills">' . $items . '</div></section>' : '';
}

function otv_list_aside(): string {
	$html = '';
	if ( is_tag() || is_category() ) {
		$term = get_queried_object();
		if ( ! $term instanceof WP_Term ) {
			return '';
		}
		$related = otv_list_related( $term );
		if ( is_tag() ) {
			$html = otv_list_box( __( 'Related topics', 'omniatv-theme' ), $related['tags'], 'topic' ) . otv_list_box( __( 'Our series', 'omniatv-theme' ), $related['series'], 'series' );
		} else {
			$html = otv_list_box( otv_is_series( $term ) ? __( 'Topics of the series', 'omniatv-theme' ) : __( 'Topics', 'omniatv-theme' ), $related['tags'], 'topic' );
		}
	} elseif ( is_home() || is_date() ) {
		$series = get_categories(
			array(
				'meta_key'   => 'otv_is_series', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);
		$topics = otv_list_top_tags( 10 );
		$html   = otv_list_box( __( 'Our series', 'omniatv-theme' ), $series, 'series' ) . otv_list_box( __( 'Topics', 'omniatv-theme' ), $topics, 'topic' );
		$html  .= render_block( array( 'blockName' => 'omniatv/calendar', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	}
	return $html ? '<aside class="otv-aside">' . $html . '</aside>' : '';
}

/* Tags with the most articles. */
function otv_list_top_tags( int $count ): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'post_tag',
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => $count,
			'hide_empty' => true,
		)
	);
	return is_wp_error( $terms ) ? array() : array_values( $terms );
}

/*
 * Filters of a list. The choices are the categories of the menu assigned to
 * "List filters": on the posts page they lead to the category, on a topic they
 * narrow the topic.
 */
function otv_list_filters(): string {
	$html = '';
	if ( is_category() && otv_is_series( get_queried_object() ) ) {
		return is_paged() ? '' : '<h2 class="otv-list-heading">' . esc_html__( 'Latest in the series', 'omniatv-theme' ) . '</h2>';
	}
	$locations = get_nav_menu_locations();
	if ( ( is_home() || is_tag() ) && ! empty( $locations['list-filters'] ) ) {
		$items = (array) wp_get_nav_menu_items( $locations['list-filters'] );
		$kind  = otv_list_kind();
		$base  = is_tag() ? get_term_link( get_queried_object() ) : otv_posts_page_url();
		if ( is_wp_error( $base ) || ! $base ) {
			$base = home_url( '/' );
		}
		$html = '<a href="' . esc_url( $base ) . '"' . ( $kind ? '' : ' aria-current="page"' ) . '>' . esc_html__( 'All', 'omniatv-theme' ) . '</a>';
		foreach ( $items as $item ) {
			if ( 'category' !== ( $item->object ?? '' ) ) {
				continue;
			}
			$id    = (int) $item->object_id;
			$url   = is_tag() ? add_query_arg( 'kind', $id, $base ) : $item->url;
			$html .= '<a href="' . esc_url( $url ) . '"' . ( $kind === $id ? ' aria-current="page"' : '' ) . '>' . esc_html( $item->title ) . '</a>';
		}
		$html = '<nav class="otv-filters" aria-label="' . esc_attr__( 'Filters', 'omniatv-theme' ) . '">' . $html . '</nav>';
	}
	return $html;
}

/* The category a topic is narrowed to (?kind=ID). */
function otv_list_kind(): int {
	return isset( $_GET['kind'] ) ? absint( $_GET['kind'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
}
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_tag() && otv_list_kind() ) {
			$query->set( 'cat', otv_list_kind() );
		}
	}
);

/* The topics page: most covered topics as large tiles, then the rest. */
function otv_list_topics(): string {
	$terms = otv_list_top_tags( 60 );
	if ( ! $terms ) {
		return '';
	}
	$tiles = '';
	foreach ( array_slice( $terms, 0, 6 ) as $term ) {
		$tiles .= '<li><a class="otv-tile" href="' . esc_url( get_term_link( $term ) ) . '"><span class="otv-tx__count">' . esc_html( number_format_i18n( $term->count ) ) . '</span><h2 class="otv-tx__name">' . esc_html( $term->name ) . '</h2></a></li>';
	}
	$pills = '';
	foreach ( array_slice( $terms, 6 ) as $term ) {
		$pills .= '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . ' <span>' . esc_html( number_format_i18n( $term->count ) ) . '</span></a></li>';
	}
	return '<div class="otv-tx"><ul class="otv-tx__top">' . $tiles . '</ul>'
		. ( $pills ? '<h2 class="otv-list-heading">' . esc_html__( 'All topics', 'omniatv-theme' ) . '</h2><ul class="otv-tx__all">' . $pills . '</ul>' : '' ) . '</div>';
}

/* The first words of an article: its subtitle or excerpt, else the start of the text. */
function otv_list_excerpt( WP_Post $post, int $words ): string {
	if ( $words <= 0 || post_password_required( $post ) ) {
		return '';
	}
	$text = otv_get_subtitle( $post->ID );
	$text = '' !== $text ? $text : (string) $post->post_excerpt;
	$text = '' !== trim( $text ) ? $text : excerpt_remove_blocks( strip_shortcodes( $post->post_content ) );
	$text = wp_trim_words( $text, $words );
	return '' === $text ? '' : '<p class="otv-card__excerpt">' . esc_html( html_entity_decode( $text, ENT_QUOTES ) ) . '</p>';
}

/* An article's tags for its row. */
function otv_list_tags( WP_Post $post ): string {
	$terms = get_the_terms( $post, 'post_tag' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$items = '';
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$items .= '<li><a href="' . esc_url( $link ) . '" rel="tag">' . esc_html( $term->name ) . '</a></li>';
		}
	}
	return $items ? '<ul class="otv-card__tags" aria-label="' . esc_attr__( 'Topics', 'omniatv-theme' ) . '">' . $items . '</ul>' : '';
}

function otv_list_part( string $part, int $post_id, int $words = 50 ): string {
	switch ( $part ) {
		case 'filters':
			return otv_list_filters();
		case 'aside':
			return otv_list_aside();
		case 'topics':
			return otv_list_topics();
		case 'reading':
			$post = get_post( $post_id );
			/* translators: %d: minutes of reading. */
			return $post ? '<span class="otv-reading">' . esc_html( otv_minutes_label( $post ) ) . '</span>' : '';
	}
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	if ( 'excerpt' === $part ) {
		return otv_list_excerpt( $post, $words );
	}
	if ( 'tags' === $part ) {
		return otv_list_tags( $post );
	}
	if ( 'stamp' === $part ) {
		// Date and time in a box beside the title; the year only when it is not this one.
		$year = get_the_date( 'Y', $post );
		return '<span class="otv-card__when"><time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">'
			. '<strong>' . esc_html( get_the_date( _x( 'd/m', 'short date', 'omniatv-theme' ), $post ) ) . '</strong>'
			. ( wp_date( 'Y' ) === $year ? '' : '<small>' . esc_html( $year ) . '</small>' )
			. '<span>' . esc_html( get_the_date( 'H:i', $post ) ) . '</span></time></span>';
	}
	return '';
}

/* A topics page of its own (theme setting): templates/topics.html. */
add_filter(
	'page_template_hierarchy',
	static function ( $templates ) {
		if ( is_page() && (int) get_option( 'otv_topics_page', 0 ) === get_queried_object_id() ) {
			array_unshift( $templates, 'topics.php' );
		}
		return $templates;
	}
);
/* There the topics are already listed: a tag cloud written in the page would repeat them. */
add_filter(
	'render_block_core/tag-cloud',
	static function ( $html, $block ) {
		if ( ! is_page( (int) get_option( 'otv_topics_page', 0 ) ?: -1 ) ) {
			return $html;
		}
		// An empty mark stays in a layout row, so that the row and its title are hidden with it.
		return str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'otv-lay-terms' ) ? '<span class="otv-lay-terms" hidden></span>' : '';
	},
	10,
	2
);

/* Topics under an article also say how many articles each has. */
add_filter(
	'render_block_core/post-terms',
	static function ( $html, $block ) {
		if ( 'post_tag' !== ( $block['attrs']['term'] ?? '' ) || false === strpos( (string) ( $block['attrs']['className'] ?? '' ), 'otv-single-tags' ) ) {
			return $html;
		}
		foreach ( (array) ( get_the_tags() ?: array() ) as $tag ) {
			$html = str_replace( '>' . esc_html( $tag->name ) . '</a>', '>' . esc_html( $tag->name ) . ' <span class="otv-count">' . esc_html( number_format_i18n( $tag->count ) ) . '</span></a>', $html );
		}
		return $html;
	},
	10,
	2
);

/* The box tint closest to a color the author gave a column. */
function otv_list_tone( string $color ): string {
	if ( ! preg_match( '/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $color, $m ) ) {
		return 'slate';
	}
	list( $r, $g, $b ) = array_map( 'hexdec', array_slice( $m, 1 ) );
	$max = max( $r, $g, $b );
	$d   = $max - min( $r, $g, $b );
	if ( $d < 40 ) {
		return 'slate';
	}
	if ( $max === $r ) {
		$hue = fmod( 60 * ( $g - $b ) / $d + 360, 360 );
	} elseif ( $max === $g ) {
		$hue = 60 * ( $b - $r ) / $d + 120;
	} else {
		$hue = 60 * ( $r - $g ) / $d + 240;
	}
	if ( $hue < 20 || $hue >= 330 ) {
		return 'rose';
	}
	if ( $hue < 70 ) {
		return 'sand';
	}
	if ( $hue < 170 ) {
		return 'mint';
	}
	return $hue < 250 ? 'sky' : 'lilac';
}

/*
 * On the topics page, a layout column made of a title and articles is
 * drawn as the front page's topic box: same title, link and articles.
 */
function otv_list_topic_boxes( string $html ): string {
	if ( ! class_exists( 'DOMDocument' ) || false === strpos( $html, 'otv-lay-title' ) ) {
		return $html;
	}
	$dom      = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$loaded   = $dom->loadHTML( '<?xml encoding="utf-8"?><div id="otv-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	if ( ! $loaded ) {
		return $html;
	}
	$xpath = new DOMXPath( $dom );
	$boxes = array();
	$has   = static fn( string $name ): string => 'contains(concat(" ",normalize-space(@class)," ")," ' . $name . ' ")';
	foreach ( iterator_to_array( $xpath->query( '//div[' . $has( 'otv-lay-col' ) . '][*[' . $has( 'otv-lay-title' ) . ']]' ) ) as $column ) {
		$heading = $xpath->query( '*[' . $has( 'otv-lay-title' ) . ']', $column )->item( 0 );
		$posts   = array();
		foreach ( $xpath->query( './/li[' . $has( 'wp-block-post' ) . ']', $column ) as $item ) {
			if ( preg_match( '/(?:^|\s)post-(\d+)(?:\s|$)/', $item->getAttribute( 'class' ), $m ) && get_post( (int) $m[1] ) ) {
				$posts[] = get_post( (int) $m[1] );
			}
		}
		if ( ! $posts ) {
			continue;
		}
		$link  = $xpath->query( './/a', $heading )->item( 0 );
		$color = preg_match( '/--otv-caret:\s*(#[0-9a-f]{6})/i', $heading->getAttribute( 'style' ), $m ) ? $m[1] : '';
		$mark  = 'otv-box-' . count( $boxes );

		$boxes[ '<!--' . $mark . '-->' ] = '<div class="otv-stories otv-stories--box">' . otv_stories_box( $posts, trim( $heading->textContent ), $link ? $link->getAttribute( 'href' ) : '', '', otv_list_tone( $color ) ) . '</div>';
		while ( $column->firstChild ) {
			$column->removeChild( $column->firstChild );
		}
		$column->appendChild( $dom->createComment( $mark ) );
	}
	if ( ! $boxes ) {
		return $html;
	}
	$out  = '';
	$root = $dom->getElementById( 'otv-root' ) ?? $xpath->query( '//div[@id="otv-root"]' )->item( 0 );
	foreach ( $root->childNodes as $node ) {
		$out .= $dom->saveHTML( $node );
	}
	return strtr( $out, $boxes );
}
add_filter(
	'render_block_core/post-content',
	static function ( $html ) {
		return is_page( (int) get_option( 'otv_topics_page', 0 ) ?: -1 ) ? otv_list_topic_boxes( $html ) : $html;
	}
);

/*
 * The page numbers of a list of articles: below it, above it or both (setting
 * "otv_pagination_position"). The theme's lists mark theirs "otv-pagination".
 */
add_filter(
	'render_block_core/query',
	static function ( $html ) {
		$at = (string) get_option( 'otv_pagination_position', '' );
		if ( '' === $at || ! preg_match( '~<nav\b[^>]*\botv-pagination\b[^>]*>.*?</nav>~s', $html, $nav ) ) {
			return $html;
		}
		if ( 'top' === $at ) {
			$html = str_replace( $nav[0], '', $html );
		}
		$copy = str_replace( 'otv-pagination', 'otv-pagination otv-pagination--top', $nav[0] );
		// The list's own wrapper: a div, or the element chosen for it in the editor.
		return (string) preg_replace_callback( '~^\s*<[a-z][a-z0-9-]*\b[^>]*>~', static fn( $open ) => $open[0] . $copy, $html, 1 );
	}
);
