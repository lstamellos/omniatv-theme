<?php
/**
 * Theme blocks: dynamic, server-rendered, registered from blocks/<name>/block.json.
 *
 * All of them share one tiny editor script that previews them with
 * ServerSideRender and builds their sidebar controls from block.json.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script(
			'omniatv-editor-blocks',
			OTV_URI . '/assets/js/editor-blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			otv_asset_version( 'assets/js/editor-blocks.js' ),
			true
		);

		$names = array();
		foreach ( glob( OTV_DIR . '/blocks/*/block.json' ) as $file ) {
			$type = register_block_type( dirname( $file ) );
			if ( $type ) {
				$names[ $type->name ] = array(
					'title'      => $type->title,
					'icon'       => $type->icon ? $type->icon : 'layout',
					'attributes' => $type->attributes,
				);
			}
		}
		wp_localize_script( 'omniatv-editor-blocks', 'otvBlocks', $names );
	}
);

/**
 * Play icon on featured images of video posts (cards, query loops).
 */
add_filter(
	'render_block_core/post-featured-image',
	static function ( $html, $block, $instance ) {
		if ( '' === $html ) {
			return $html;
		}
		$post_id = otv_context_post_id( $instance );
		if ( ! $post_id || is_singular() && get_queried_object_id() === $post_id && empty( $instance->context['queryId'] ) ) {
			return $html;
		}
		if ( ! otv_is_video_post( $post_id ) ) {
			return $html;
		}
		$html = preg_replace( '/class="wp-block-post-featured-image/', 'class="wp-block-post-featured-image otv-has-video', $html, 1 );
		return preg_replace( '/<\/figure>\s*$/', '<span class="otv-play-ico" aria-hidden="true"></span></figure>', $html, 1 );
	},
	10,
	3
);
