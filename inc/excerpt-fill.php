<?php
/**
 * The "Fill the space" style of the post excerpt: a long piece of the article,
 * cut by the stylesheet at the last whole line the card has room for.
 * With the extra class "otv-skip-2" it starts after the first two paragraphs
 * (an article that opens with what the column already says).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_block_style(
			'core/post-excerpt',
			array(
				'name'  => 'fill',
				'label' => __( 'Fill the space', 'omniatv-theme' ),
			)
		);
	}
);

/* The article's opening, after its hand-written excerpt when that says something else. */
function otv_long_excerpt( WP_Post $post, int $skip = 0, int $words = 200 ): string {
	$plain = static fn( string $html ): string => trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ) );
	$html  = excerpt_remove_blocks( strip_shortcodes( $post->post_content ) );
	$own   = $plain( (string) $post->post_excerpt );
	if ( $skip > 0 && preg_match_all( '~<p\b[^>]*>.*?</p>~s', wpautop( $html ), $found ) ) {
		$rest = $plain( implode( ' ', array_slice( array_values( array_filter( $found[0], static fn( $p ) => '' !== $plain( $p ) ) ), $skip ) ) );
		if ( '' !== $rest ) {
			return wp_trim_words( $rest, $words, '…' );
		}
	}
	$text  = $plain( $html );
	if ( '' !== $own && ! str_starts_with( $text, mb_substr( $own, 0, 60 ) ) ) {
		$text = trim( $own . ' ' . $text );
	}
	return wp_trim_words( $text, $words, '…' );
}

add_filter(
	'render_block_core/post-excerpt',
	static function ( $html, $parsed, $instance ) {
		if ( ! preg_match( '/(?:^|\s)is-style-fill(?:\s|$)/', (string) ( $parsed['attrs']['className'] ?? '' ) ) ) {
			return $html;
		}
		$post = get_post( (int) ( $instance->context['postId'] ?? 0 ) );
		if ( ! $post || post_password_required( $post ) ) {
			return $html;
		}
		$skip = preg_match( '/(?:^|\s)otv-skip-(\d+)(?:\s|$)/', (string) $parsed['attrs']['className'], $m ) ? (int) $m[1] : 0;
		$text = otv_long_excerpt( $post, $skip );
		return (string) preg_replace_callback(
			'~(<p class="wp-block-post-excerpt__excerpt">).*?(</p>)~s',
			static fn( $m ) => $m[1] . esc_html( html_entity_decode( $text, ENT_QUOTES ) ) . $m[2],
			$html,
			1
		);
	},
	10,
	3
);
