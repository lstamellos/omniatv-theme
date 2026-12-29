<?php
/**
 * Reader view and printing. Off until switched on in Appearance → Theme settings.
 *
 * Reader views (Firefox, Safari, Edge and the read-later apps) keep the box
 * that holds most of an article's text and drop what is around it: in a block
 * theme that loses the subtitle, the picture, the date, the categories, the
 * tags and the source. A small hidden copy of those goes inside the text's box;
 * the style sheet hides it on the page, which reader views do not apply.
 *
 * Printing gets its own style sheet: the article on white paper, without the
 * menus, buttons, forms and lists of other articles around it.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/*
 * Whether reader views already take the subtitle shown on the page: they add a
 * paragraph standing beside the text's box when it is longer than 80
 * characters, or shorter with a full stop (Mozilla Readability, "siblings").
 * A copy would then show it twice.
 */
function otv_reader_keeps( string $text ): bool {
	$text   = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	$length = mb_strlen( $text );
	return $length > 80 || ( $length < 80 && 1 === preg_match( '/\.( |$)/', $text ) );
}

/* The hidden lines above the text: subtitle, picture, video link, date and categories. */
function otv_reader_head( int $post_id ): string {
	$lines    = '';
	$subtitle = trim( wp_strip_all_tags( otv_get_subtitle( $post_id ) ) );
	if ( '' !== $subtitle && ! otv_reader_keeps( $subtitle ) ) {
		$lines .= '<p class="otv-reader-only"><span data-nosnippet>' . esc_html( $subtitle ) . '</span></p>';
	}

	$image = get_post_thumbnail_id( $post_id );
	if ( $image ) {
		/* Lazy: a hidden picture is then not downloaded until a reader view shows it. */
		$img = wp_get_attachment_image( $image, 'large', false, array( 'loading' => 'lazy' ) );
		if ( $img ) {
			$caption = wp_get_attachment_caption( $image );
			$lines  .= '<figure class="otv-reader-only">' . $img
				. ( $caption ? '<figcaption>' . wp_kses_post( $caption ) . '</figcaption>' : '' )
				. '</figure>';
		}
	}

	$video = otv_get_video_url( $post_id );
	if ( '' !== $video && otv_parse_video_url( $video ) ) {
		$lines .= '<p class="otv-reader-only"><a href="' . esc_url( $video ) . '">' . esc_html__( 'Watch the video', 'omniatv-theme' ) . '</a></p>';
	}

	$meta  = array( '<time datetime="' . esc_attr( (string) get_the_date( DATE_W3C, $post_id ) ) . '">' . esc_html( (string) get_the_date( '', $post_id ) ) . '</time>' );
	$names = wp_get_post_terms( $post_id, 'category', array( 'fields' => 'names' ) );
	if ( $names && ! is_wp_error( $names ) ) {
		$meta[] = esc_html( implode( ', ', $names ) );
	}
	return $lines . '<p class="otv-reader-only"><span data-nosnippet>' . implode( ' · ', $meta ) . '</span></p>';
}

/* The hidden lines below the text: source and tags. */
function otv_reader_tail( int $post_id ): string {
	$lines  = '';
	$source = otv_get_source( $post_id );
	if ( '' !== $source['name'] ) {
		$name = esc_html( $source['name'] );
		if ( '' !== $source['url'] ) {
			$name = '<a href="' . esc_url( $source['url'] ) . '">' . $name . '</a>';
		}
		$lines .= '<p class="otv-reader-only">' . esc_html__( 'Source:', 'omniatv-theme' ) . ' ' . $name . '</p>';
	}
	$tags = wp_get_post_terms( $post_id, 'post_tag', array( 'fields' => 'names' ) );
	if ( $tags && ! is_wp_error( $tags ) ) {
		$lines .= '<p class="otv-reader-only"><span data-nosnippet>' . esc_html__( 'Topics:', 'omniatv-theme' ) . ' ' . esc_html( implode( ', ', $tags ) ) . '</span></p>';
	}
	return $lines;
}

/*
 * Only the article of the page itself: not feeds, excerpts, the REST API or
 * posts listed in a loop, which all see the content without the copy.
 */
add_filter(
	'render_block_core/post-content',
	static function ( $html, $block, $instance ) {
		$post_id = (int) ( $instance->context['postId'] ?? 0 );
		if ( ! get_option( 'otv_reading' ) || ! $post_id || ! is_singular( 'post' ) || get_queried_object_id() !== $post_id || post_password_required( $post_id ) ) {
			return $html;
		}
		$open  = strpos( $html, '>' );
		$close = strrpos( $html, '</div>' );
		if ( false === $open || false === $close || $close <= $open ) {
			return $html;
		}
		return substr( $html, 0, $open + 1 )
			. otv_reader_head( $post_id )
			. substr( $html, $open + 1, $close - $open - 1 )
			. otv_reader_tail( $post_id )
			. substr( $html, $close );
	},
	20,
	3
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		// Always: a correct printed page is not an extra to switch on.
		wp_enqueue_style( 'omniatv-print', OTV_URI . '/assets/css/print.css', array(), otv_asset_version( 'assets/css/print.css' ), 'print' );
		if ( ! get_option( 'otv_reading' ) ) {
			return;
		}
		/* The copy takes no room: the first and last lines of the text keep their margins. */
		wp_add_inline_style( 'omniatv-theme', '.otv-reader-only{display:none!important}.otv-reader-only+:not(.otv-reader-only){margin-block-start:0}' );
	},
	30
);

/*
 * Paper is white: a page read in the dark colours prints in the light ones.
 * Pictures that wait for scrolling are asked for before printing.
 */
add_action(
	'wp_footer',
	static function () {
		echo '<script id="otv-print">(function(){var d=document.documentElement,was=null;addEventListener("beforeprint",function(){was=d.getAttribute("data-otv-resolved");if(was)d.setAttribute("data-otv-resolved","light");document.querySelectorAll(\'img[loading="lazy"]:not(.otv-reader-only img)\').forEach(function(i){i.loading="eager"})});addEventListener("afterprint",function(){if(was)d.setAttribute("data-otv-resolved",was)})})();</script>' . "\n";
	},
	50
);
