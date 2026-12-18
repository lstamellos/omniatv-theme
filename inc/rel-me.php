<?php
/**
 * rel="me" on the site's own social profile links.
 *
 * Mastodon and other Fediverse services verify a profile link by finding
 * rel="me" on the page it points to. Every link in a Social Icons block (core)
 * is a profile of this site, so it gets "me" next to the existing rel values
 * (noopener, nofollow ...). The feed icon is skipped, it is not a profile.
 * Filter `otv_rel_me_services` to change which services are skipped.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'render_block_core/social-link',
	static function ( $html, $block ) {
		$service = (string) ( $block['attrs']['service'] ?? '' );
		$skip    = (array) apply_filters( 'otv_rel_me_services', array( 'feed', 'mail' ) );
		if ( '' === $html || in_array( $service, $skip, true ) ) {
			return $html;
		}
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'a' ) ) {
			$rel = trim( (string) $tags->get_attribute( 'rel' ) );
			if ( ! in_array( 'me', preg_split( '/\s+/', $rel ), true ) ) {
				$tags->set_attribute( 'rel', trim( $rel . ' me' ) );
			}
			return $tags->get_updated_html();
		}
		return $html;
	},
	10,
	2
);
