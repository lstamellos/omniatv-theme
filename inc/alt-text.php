<?php
/**
 * A description for pictures of an article that have none: the caption, else
 * the title of the article. Filled in when the page is shown; nothing is saved.
 * Off until "otv_auto_alt" is on. Pictures in lists keep an empty description:
 * the title stands next to them.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Text fit for an alt attribute. */
function otv_alt_clean( string $text ): string {
	return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
}

/** Gives $alt to every picture of $html that has no description. */
function otv_alt_apply( string $html, string $alt ): string {
	if ( '' === $alt || false === stripos( $html, '<img' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'img' ) ) {
		// Pictures marked as decoration stay silent.
		if ( 'presentation' === $tags->get_attribute( 'role' ) || 'true' === $tags->get_attribute( 'aria-hidden' ) ) {
			continue;
		}
		$now = $tags->get_attribute( 'alt' );
		if ( ! is_string( $now ) || '' === trim( $now ) ) {
			$tags->set_attribute( 'alt', $alt );
		}
	}
	return $tags->get_updated_html();
}

/** The text of an article: captioned pictures first, then the rest with the title. */
function otv_alt_content( string $html, string $title ): string {
	// Innermost figures only, so each picture of a gallery gets its own caption.
	$html = (string) preg_replace_callback(
		'~<figure\b[^>]*>(?:(?!<figure\b).)*?</figure>~is',
		static function ( $figure ) {
			return preg_match( '~<figcaption\b[^>]*>(.*?)</figcaption>~is', $figure[0], $caption )
				? otv_alt_apply( $figure[0], otv_alt_clean( $caption[1] ) )
				: $figure[0];
		},
		$html
	);
	return otv_alt_apply( $html, $title );
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! get_option( 'otv_auto_alt' ) || ! is_singular() || is_feed() || get_the_ID() !== get_queried_object_id() ) {
			return $content;
		}
		return otv_alt_content( (string) $content, otv_alt_clean( get_the_title() ) );
	},
	20
);
