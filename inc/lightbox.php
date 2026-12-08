<?php
/**
 * Image lightbox and gallery (assets/js/lightbox.js).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load the script on single posts and pages that can have pictures.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( ! has_post_thumbnail( $post ) && ! preg_match( '/<img|\[(?:gallery|caption|vc_|td_)|wp:(?:image|gallery|media-text)/', $post->post_content ) && ! get_post_meta( $post->ID, 'liveblog', true ) ) {
			return;
		}
		wp_enqueue_script( 'omniatv-lightbox', OTV_URI . '/assets/js/lightbox.js', array(), otv_asset_version( 'assets/js/lightbox.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		$settings = array(
			'all'   => is_singular( 'post' ),
			'open'  => __( 'Open image', 'omniatv-theme' ),
			'close' => __( 'Close', 'omniatv-theme' ),
			'prev'  => __( 'Previous image', 'omniatv-theme' ),
			'next'  => __( 'Next image', 'omniatv-theme' ),
		);
		wp_add_inline_script( 'omniatv-lightbox', 'var otvLightbox=' . wp_json_encode( $settings ) . ';', 'before' );
	}
);

/**
 * Tell the lightbox where the full size file of a picture in the text is.
 */
add_filter(
	'wp_content_img_tag',
	static function ( $img, $context, $attachment_id ) {
		if ( 'the_content' !== $context || ! $attachment_id || ! is_singular( 'post' ) || str_contains( $img, ' data-full=' ) ) {
			return $img;
		}
		$full = wp_get_attachment_url( $attachment_id );
		if ( ! $full || ! preg_match( '/\ssrc="([^"]+)"/', $img, $src ) ) {
			return $img;
		}
		// Old posts can carry another picture's ID in their class: the file names must match.
		$name = static fn( $url ) => preg_replace( '/(?:-\d+x\d+|-scaled)*\.\w+(?:\?.*)?$/', '', wp_basename( $url ) );
		if ( $name( $full ) !== $name( $src[1] ) ) {
			return $img;
		}
		return str_replace( '<img ', '<img data-full="' . esc_url( $full ) . '" ', $img );
	},
	10,
	3
);

/**
 * [gallery] thumbnails in posts link to the picture itself, not to its
 * attachment page, so they open in the lightbox.
 */
add_filter(
	'shortcode_atts_gallery',
	static function ( $atts ) {
		if ( is_singular( 'post' ) ) {
			$atts['link'] = 'file';
		}
		return $atts;
	}
);
