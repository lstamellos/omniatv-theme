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
	if ( ! $primary ) {
		// Yoast SEO primary term, when present.
		$primary = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );
	}
	if ( $primary ) {
		$term = get_term( $primary, 'category' );
		if ( $term instanceof WP_Term && has_term( $term->term_id, 'category', $post_id ) ) {
			return $term;
		}
	}
	$terms = get_the_category( $post_id );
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
		$content = preg_replace_callback(
			'/\[vc_raw_html[^\]]*\](.*?)\[\/vc_raw_html\]/s',
			static fn( $m ) => rawurldecode( (string) base64_decode( trim( $m[1] ), true ) ),
			$content
		);
		// Drop the shortcode tags, keep what they enclosed.
		return preg_replace( '/\[\/?(?:vc_|tdc_|tdm_|td_|tdb_)[a-z0-9_]*(?:\s[^\]]*)?\]/i', '', $content );
	},
	9
);
