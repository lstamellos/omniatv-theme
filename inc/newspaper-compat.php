<?php
/**
 * Compatibility with content created under the tagDiv Newspaper theme.
 *
 * Reads Newspaper's per-post settings as they are stored (no migration) and
 * keeps them editable, so a site can switch themes in either direction.
 *
 * - td_post_theme_settings[td_subtitle]   Subtitle under the title.
 * - td_post_theme_settings[td_source|td_source_url|td_via|td_via_url]
 * - td_post_theme_settings[td_primary_cat] Category shown on cards.
 * - Leftover tagDiv Composer / WPBakery shortcodes are unwrapped so their
 *   text still shows and no raw [shortcode] tags reach visitors.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Newspaper per-post settings array.
 */
function otv_td_settings( int $post_id ): array {
	$settings = get_post_meta( $post_id, 'td_post_theme_settings', true );
	return is_array( $settings ) ? $settings : array();
}

/**
 * Article source: name and (optional) link.
 *
 * @return array{name:string,url:string}
 */
function otv_get_source( int $post_id ): array {
	$settings = otv_td_settings( $post_id );
	$source   = array(
		'name' => trim( (string) ( $settings['td_source'] ?? '' ) ),
		'url'  => trim( (string) ( $settings['td_source_url'] ?? '' ) ),
	);
	return (array) apply_filters( 'otv_source', $source, $post_id );
}

/**
 * Post subtitle.
 */
function otv_get_subtitle( int $post_id ): string {
	$settings = otv_td_settings( $post_id );
	return (string) apply_filters( 'otv_subtitle', trim( (string) ( $settings['td_subtitle'] ?? '' ) ), $post_id );
}

/**
 * Category shown on cards: the primary category if set, otherwise the first.
 */
function otv_get_primary_category( int $post_id ): ?WP_Term {
	$settings = otv_td_settings( $post_id );
	$primary  = (int) ( $settings['td_primary_cat'] ?? 0 );
	if ( ! $primary && defined( 'WPSEO_VERSION' ) ) {
		// Yoast SEO primary term, only while Yoast is active.
		$primary = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );
	}
	if ( $primary ) {
		$term = get_term( $primary, 'category' );
		if ( $term instanceof WP_Term && has_term( $term->term_id, 'category', $post_id ) ) {
			return $term;
		}
	}
	$terms = get_the_category( $post_id );
	// On a category archive, the archive's own category wins.
	if ( $terms && is_category() ) {
		$current = (int) get_queried_object_id();
		foreach ( $terms as $term ) {
			if ( $term->term_id === $current ) {
				return $term;
			}
		}
	}
	return $terms ? $terms[0] : null;
}

/**
 * REST/editor access to the settings array.
 */
add_action(
	'init',
	static function () {
		register_post_meta(
			'post',
			'td_post_theme_settings',
			array(
				'type'          => 'object',
				'single'        => true,
				'auth_callback' => static fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
				'show_in_rest'  => array(
					'schema' => array(
						'type'                 => 'object',
						'properties'           => array(
							'td_subtitle'    => array( 'type' => 'string' ),
							'td_source'      => array( 'type' => 'string' ),
							'td_source_url'  => array( 'type' => 'string' ),
							'td_via'         => array( 'type' => 'string' ),
							'td_via_url'     => array( 'type' => 'string' ),
							'td_primary_cat' => array( 'type' => 'string' ),
						),
						'additionalProperties' => array( 'type' => 'string' ),
					),
				),
			)
		);

		// Block bindings: bind any paragraph/heading to these values.
		if ( function_exists( 'register_block_bindings_source' ) ) {
			register_block_bindings_source(
				'omniatv/post-data',
				array(
					'label'              => __( 'Article data', 'omniatv-theme' ),
					'uses_context'       => array( 'postId' ),
					'get_value_callback' => static function ( array $args, $block ) {
						$post_id  = (int) ( $block->context['postId'] ?? get_the_ID() );
						$settings = otv_td_settings( $post_id );
						switch ( $args['key'] ?? '' ) {
							case 'subtitle':
								return esc_html( otv_get_subtitle( $post_id ) );
							case 'source':
								return esc_html( (string) ( $settings['td_source'] ?? '' ) );
							case 'via':
								return esc_html( (string) ( $settings['td_via'] ?? '' ) );
						}
						return null;
					},
				)
			);
		}
	}
);

/**
 * preg_replace_callback() on the text between HTML tags only.
 *
 * Post HTML was filtered on save with the shortcode tags still in it. Taking
 * one out of a tag's attributes afterwards could turn harmless markup into
 * script, so tags (and comments) are left exactly as they are.
 */
function otv_np_replace_in_text( string $pattern, callable $callback, string $content ): string {
	$parts = wp_html_split( $content );
	// Even offsets are text, odd ones are HTML elements.
	for ( $i = 0, $n = count( $parts ); $i < $n; $i += 2 ) {
		if ( str_contains( $parts[ $i ], '[' ) ) {
			$parts[ $i ] = (string) preg_replace_callback( $pattern, $callback, $parts[ $i ] );
		}
	}
	return implode( '', $parts );
}

/**
 * Unwrap tagDiv Composer / WPBakery shortcodes when their plugins are gone.
 */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, '[' ) ) {
			return $content;
		}
		if ( class_exists( 'tdc_state' ) || defined( 'WPB_VC_VERSION' ) ) {
			return $content; // The builders are active and render these.
		}
		if ( ! preg_match( '/\[\/?(?:vc_|tdc_|tdm_|td_|tdb_)/', $content ) ) {
			return $content;
		}
		// Raw HTML blocks hold base64 + urlencoded markup.
		if ( ! shortcode_exists( 'vc_raw_html' ) ) {
			$content = otv_np_replace_in_text(
				'/\[vc_raw_html[^\]]*\](.*?)\[\/vc_raw_html\]/s',
				static fn( $m ) => otv_np_raw_html( $m[1] ),
				$content
			);
		}
		// Builder layouts are not paragraphs: skip wpautop for this content only.
		if ( shortcode_exists( 'vc_row' ) && str_contains( $content, '[vc_row' ) && false !== has_filter( 'the_content', 'wpautop' ) ) {
			$priority = has_filter( 'the_content', 'wpautop' );
			remove_filter( 'the_content', 'wpautop', $priority );
			$restore = static function ( $html ) use ( &$restore, $priority ) {
				add_filter( 'the_content', 'wpautop', $priority );
				remove_filter( 'the_content', $restore, 999 );
				return $html;
			};
			add_filter( 'the_content', $restore, 999 );
		}
		// Drop the tags nobody renders (see newspaper-shortcodes.php), keep what they enclosed.
		return otv_np_replace_in_text(
			'/\[\/?((?:vc_|tdc_|tdm_|td_|tdb_)[a-z0-9_]*)(?:\s[^\]]*)?\]/i',
			static fn( $m ) => shortcode_exists( $m[1] ) ? $m[0] : '',
			$content
		);
	},
	9
);

/*
 * Menu items whose title is only a Font Awesome icon (<i class="fa fa-tags">,
 * as Newspaper menus had): the theme's icon of the same name, with the linked
 * page's or term's name for screen readers. Unchanged when the theme has no
 * such icon.
 */
add_filter(
	'nav_menu_item_title',
	static function ( $title, $item ) {
		if ( ! is_string( $title ) || ! str_contains( $title, 'fa-' ) || ! preg_match( '/^\s*<i\s+class=["\']fa[srbl]?\s+fa-([a-z0-9-]+)["\'][^>]*>\s*<\/i>\s*$/', $title, $m ) ) {
			return $title;
		}
		$icon = otv_icon( $m[1], 'otv-menu__icon' );
		if ( '' === $icon ) {
			return $title;
		}
		$label = trim( (string) $item->attr_title );
		if ( '' === $label && 'post_type' === $item->type ) {
			$label = get_the_title( (int) $item->object_id );
		} elseif ( '' === $label && 'taxonomy' === $item->type ) {
			$term  = get_term( (int) $item->object_id );
			$label = $term instanceof WP_Term ? $term->name : '';
		}
		return $icon . ( '' !== $label ? '<span class="screen-reader-text">' . esc_html( wp_strip_all_tags( $label ) ) . '</span>' : '' );
	},
	10,
	2
);
