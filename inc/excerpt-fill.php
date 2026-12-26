<?php
/**
 * The "Fill the space" style of the post excerpt: a long piece of the article,
 * cut by the stylesheet at the last whole line the card has room for.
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
function otv_long_excerpt( WP_Post $post, int $words = 200 ): string {
	$plain = static fn( string $html ): string => trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ) );
	$text  = $plain( excerpt_remove_blocks( strip_shortcodes( $post->post_content ) ) );
	$own   = $plain( (string) $post->post_excerpt );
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
		$text = otv_long_excerpt( $post );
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
