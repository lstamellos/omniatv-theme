<?php
/**
 * The inner pages of the "tiles" design: rows of articles grouped by day,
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
	// The videos lists use the whole width for their pictures.
	if ( otv_is_video_list() && ! otv_is_series( get_queried_object() ) ) {
		return '';
	}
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
	} elseif ( is_home() ) {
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
	}
	return $html ? '<aside class="otv-aside">' . $html . '</aside>' : '';
}

/* Tags with the most articles, without the ones hidden in the theme settings. */
function otv_list_top_tags( int $count ): array {
	$hidden = array_map( 'mb_strtolower', array_map( 'trim', explode( ',', (string) get_option( 'otv_hidden_topics', '' ) ) ) );
	$terms  = get_terms(
		array(
			'taxonomy'   => 'post_tag',
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => $count + count( $hidden ),
			'hide_empty' => true,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$terms = array_filter( $terms, static fn( $t ) => ! array_intersect( $hidden, array( mb_strtolower( $t->name ), $t->slug, (string) $t->term_id ) ) );
	return array_slice( array_values( $terms ), 0, $count );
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
		$base  = is_tag() ? get_term_link( get_queried_object() ) : get_permalink( (int) get_option( 'page_for_posts' ) );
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
		if ( ! is_admin() && $query->is_main_query() && $query->is_tag() && otv_list_kind() && otv_is_tiles() ) {
			$query->set( 'cat', otv_list_kind() );
		}
	}
);

/* Whether the page shown is a list of the videos category (theme setting) or of one below it. */
function otv_is_video_list(): bool {
	$video = (int) get_option( 'otv_video_category', 0 );
	if ( ! $video || ! is_category() ) {
		return false;
	}
	$id = (int) get_queried_object_id();
	return $id === $video || cat_is_ancestor_of( $video, $id );
}
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( otv_is_tiles() && otv_is_video_list() && ! is_paged() && ! otv_is_series( get_queried_object() ) ) {
			$classes[] = 'otv-video-list';
		}
		return $classes;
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

function otv_list_part( string $part, int $post_id, int $words = 25 ): string {
	static $day = '', $row = 0;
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
			return $post ? '<span class="otv-reading">' . esc_html( sprintf( _n( '%d minute', '%d minutes', otv_stories_minutes( $post ), 'omniatv-theme' ), otv_stories_minutes( $post ) ) ) . '</span>' : '';
	}
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	if ( 'excerpt' === $part ) {
		return is_home() ? otv_list_excerpt( $post, $words ) : '';
	}
	if ( 'stamp' === $part ) {
		return '<span class="otv-card__when">' . ( is_home() ? '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'H:i', $post ) ) . '</time>' : otv_stories_date( $post ) ) . '</span>';
	}
	// Headings between rows: the day on the posts page, "Archive" after the latest of a series.
	++$row;
	if ( is_home() ) {
		$format = get_the_date( 'Y', $post ) === wp_date( 'Y' )
			/* translators: day heading of the latest articles, see https://www.php.net/date */
			? _x( 'l j F', 'day heading', 'omniatv-theme' )
			/* translators: day heading of an earlier year. */
			: _x( 'l j F Y', 'day heading with year', 'omniatv-theme' );
		$date = get_the_date( $format, $post );
		if ( $date !== $day ) {
			$day = $date;
			return '<h2 class="otv-day">' . esc_html( $date ) . '</h2>';
		}
		return '';
	}
	if ( 4 === $row && ! is_paged() && is_category() && otv_is_series( get_queried_object() ) ) {
		return '<h2 class="otv-list-heading">' . esc_html__( 'From the archive', 'omniatv-theme' ) . '</h2>';
	}
	return '';
}

/* A topics page of its own (theme setting): templates/tiles-topics.html. */
add_filter(
	'page_template_hierarchy',
	static function ( $templates ) {
		if ( otv_is_tiles() && is_page() && (int) get_option( 'otv_topics_page', 0 ) === get_queried_object_id() ) {
			array_unshift( $templates, 'tiles-topics.php' );
		}
		return $templates;
	}
);
/* There the topics are already listed: a tag cloud written in the page would repeat them. */
add_filter(
	'render_block_core/tag-cloud',
	static function ( $html ) {
		return otv_is_tiles() && is_page( (int) get_option( 'otv_topics_page', 0 ) ?: -1 ) ? '' : $html;
	}
);

/* Topics under an article also say how many articles each has. */
add_filter(
	'render_block_core/post-terms',
	static function ( $html, $block ) {
		if ( ! otv_is_tiles() || 'post_tag' !== ( $block['attrs']['term'] ?? '' ) || false === strpos( (string) ( $block['attrs']['className'] ?? '' ), 'otv-single-tags' ) ) {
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
 * On the topics page, a page-builder column made of a title and articles is
 * drawn as the front page's topic box: same title, link and articles.
 */
function otv_list_topic_boxes( string $html ): string {
	if ( ! class_exists( 'DOMDocument' ) || false === strpos( $html, 'otv-np-title' ) ) {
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
	foreach ( iterator_to_array( $xpath->query( '//div[' . $has( 'otv-np-col' ) . '][*[' . $has( 'otv-np-title' ) . ']]' ) ) as $column ) {
		$heading = $xpath->query( '*[' . $has( 'otv-np-title' ) . ']', $column )->item( 0 );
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
		return otv_is_tiles() && is_page( (int) get_option( 'otv_topics_page', 0 ) ?: -1 ) ? otv_list_topic_boxes( $html ) : $html;
	}
);
