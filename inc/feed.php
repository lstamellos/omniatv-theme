<?php
/**
 * Feeds: the featured image and the subtitle above the text of full-content
 * feeds, when turned on under Appearance → Theme settings.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'the_content_feed',
	static function ( $content ) {
		$post_id = (int) get_the_ID();
		if ( ! get_option( 'otv_feed_media' ) || ! $post_id || 'post' !== get_post_type( $post_id ) ) {
			return $content;
		}
		$prefix = '';
		$image  = has_post_thumbnail( $post_id )
			? get_the_post_thumbnail( $post_id, 'full', array( 'style' => 'max-width:100%;height:auto;', 'loading' => 'eager' ) )
			: '';
		if ( $image ) {
			$prefix .= '<p class="otv-feed-image">' . $image . '</p>';
		}
		$subtitle = trim( wp_strip_all_tags( otv_get_subtitle( $post_id ) ) );
		if ( '' !== $subtitle ) {
			$prefix .= '<p class="otv-feed-subtitle"><strong>' . esc_html( $subtitle ) . '</strong></p>';
		}
		return $prefix . $content;
	},
	20
);
