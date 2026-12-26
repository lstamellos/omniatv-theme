<?php
/**
 * Heading of a list of articles.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_term  = is_category() || is_tag() ? get_queried_object() : null;
$otv_extra = '';
if ( $otv_term instanceof WP_Term ) {
	$otv_series = 'category' === $otv_term->taxonomy && otv_is_series( $otv_term );
	$otv_kind   = $otv_series ? __( 'Series', 'omniatv-theme' ) : ( 'post_tag' === $otv_term->taxonomy ? __( 'Topic', 'omniatv-theme' ) : __( 'Category', 'omniatv-theme' ) );
	$otv_title  = $otv_term->name;
	$otv_desc   = term_description( $otv_term );
	$otv_count  = (int) $otv_term->count;
	$otv_feed   = get_term_feed_link( $otv_term->term_id, $otv_term->taxonomy );
	if ( $otv_series ) {
		$otv_extra = render_block( array( 'blockName' => 'omniatv/series-links', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	}
} else {
	$otv_series = false;
	$otv_kind   = '';
	$otv_page   = (int) get_option( 'page_for_posts' );
	$otv_title  = $otv_page ? get_the_title( $otv_page ) : __( 'Latest', 'omniatv-theme' );
	$otv_desc   = '';
	$otv_count  = (int) wp_count_posts()->publish;
	$otv_feed   = get_feed_link();
	if ( is_date() ) {
		global $wp_query;
		$otv_kind  = __( 'Archive calendar', 'omniatv-theme' );
		$otv_stamp = (string) ( $wp_query->posts[0]->post_date ?? '' );
		if ( '' !== $otv_stamp ) {
			$otv_format = is_day() ? get_option( 'date_format' ) : ( is_month() ? 'F Y' : 'Y' );
			$otv_title  = mysql2date( is_day() ? _x( 'j F Y', 'day of the archive', 'omniatv-theme' ) : $otv_format, $otv_stamp );
		}
		$otv_count = (int) $wp_query->found_posts;
		$otv_feed  = '';
	}
}

$otv_meta = array();
if ( ! empty( $attributes['showCount'] ) ) {
	/* translators: %s: number of articles. */
	$otv_meta[] = '<span class="otv-term-head__count">' . esc_html( sprintf( _n( '%s article', '%s articles', $otv_count, 'omniatv-theme' ), number_format_i18n( $otv_count ) ) ) . '</span>';
}
if ( ! empty( $attributes['showRss'] ) && $otv_feed ) {
	$otv_meta[] = '<a class="otv-term-head__rss" href="' . esc_url( $otv_feed ) . '">RSS</a>';
}

$otv_topic = $otv_term instanceof WP_Term && 'post_tag' === $otv_term->taxonomy && otv_is_tiles();
$otv_art   = '';
// A description with a picture of its own needs no second one.
if ( $otv_series && otv_is_tiles() && false === stripos( (string) $otv_desc, '<img' ) ) {
	// The picture of the series' newest article stands beside its name.
	$otv_newest = get_posts( array( 'posts_per_page' => 1, 'cat' => $otv_term->term_id, 'meta_key' => '_thumbnail_id' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$otv_art    = $otv_newest ? get_the_post_thumbnail( $otv_newest[0], 'large', array( 'alt' => '' ) ) : '';
}
if ( $otv_topic ) {
	// A topic: the number of articles stands large beside the name.
	$otv_meta = array(
		'<strong class="otv-term-head__big">' . esc_html( number_format_i18n( $otv_count ) ) . '</strong>',
		'<span>' . esc_html( _n( 'article', 'articles', $otv_count, 'omniatv-theme' ) ) . '</span>',
		'<a class="otv-term-head__rss" href="' . esc_url( $otv_feed ) . '">' . esc_html__( 'Follow (RSS)', 'omniatv-theme' ) . '</a>',
	);
}

$otv_out  = '' !== $otv_kind ? '<p class="otv-term-head__kind">' . esc_html( $otv_kind ) . '</p>' : '';
$otv_out .= '<h1 class="otv-term-head__title">' . wp_kses_post( $otv_title ) . '</h1>';
$otv_out .= $otv_desc ? '<div class="otv-term-head__desc">' . wp_kses_post( $otv_desc ) . '</div>' : '';
$otv_out .= $otv_meta ? '<p class="otv-term-head__meta">' . implode( ' ', $otv_meta ) . '</p>' : '';
$otv_out .= $otv_extra;

if ( '' !== $otv_art ) {
	$otv_out = '<div class="otv-term-head__text">' . $otv_out . '</div><div class="otv-term-head__art">' . $otv_art . '</div>';
}

$otv_class = 'otv-term-head' . ( $otv_series ? ' is-series' : '' ) . ( $otv_topic ? ' is-topic' : '' ) . ( '' !== $otv_art ? ' has-art' : '' );
printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => $otv_class ) ), $otv_out ); // phpcs:ignore WordPress.Security.EscapeOutput
