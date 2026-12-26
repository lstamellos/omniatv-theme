<?php
/**
 * Page layouts made of core blocks with "otv-lay-" classes (full-width bands,
 * rows, feature and price boxes): their style sheet, and the small things
 * blocks cannot express.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Whether this page renders any layout block (set as it renders). */
function otv_layouts_used( bool $set = false ): bool {
	static $used = false;
	$used = $used || $set;
	return $used;
}

add_filter(
	'render_block',
	static function ( $html, $block ) {
		if ( str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'otv-lay-' ) ) {
			otv_layouts_used( true );
		}
		return $html;
	},
	10,
	2
);

/*
 * Block themes render the page before <head>, so by now we know. Queued here,
 * the file comes after the theme's and the global styles.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( otv_layouts_used() ) {
			wp_enqueue_style( 'omniatv-layouts', OTV_URI . '/assets/css/layouts.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/layouts.css' ) );
		}
	},
	20
);

/* A badge title's caret and underline follow the background chosen for it. */
add_filter(
	'render_block_core/heading',
	static function ( $html, $block ) {
		$color = (string) ( $block['attrs']['style']['color']['background'] ?? '' );
		if ( ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'is-style-badge' ) || ! preg_match( '/^#[0-9a-f]{3,8}$/i', $color ) ) {
			return $html;
		}
		$tag = new WP_HTML_Tag_Processor( $html );
		if ( $tag->next_tag() ) {
			$tag->set_attribute( 'style', rtrim( (string) $tag->get_attribute( 'style' ), ';' ) . ';--otv-caret:' . $color );
		}
		return $tag->get_updated_html();
	},
	10,
	2
);

/*
 * Social links of a layout ("otv-lay-social") keep the theme's own icons; core
 * has no PeerTube service, so a generic link with that label gets its icon.
 */
add_filter(
	'render_block_core/social-link',
	static function ( $html, $block ) {
		if ( ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'otv-lay-social' ) ) {
			return $html;
		}
		$service = (string) ( $block['attrs']['service'] ?? '' );
		$label   = strtolower( (string) ( $block['attrs']['label'] ?? '' ) );
		$map     = array( 'feed' => 'rss', 'x' => 'x-twitter', 'chain' => 'peertube' === $label ? 'peertube' : 'play' );
		$icon    = otv_icon( $map[ $service ] ?? $service );
		return '' === $icon ? $html : (string) preg_replace_callback( '~<svg\b.*?</svg>~s', static fn() => $icon, $html, 1 );
	},
	10,
	2
);
