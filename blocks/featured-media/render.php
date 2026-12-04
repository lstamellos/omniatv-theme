<?php
/**
 * Featured video or image.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_post_id = otv_context_post_id( $block );
$otv_html    = otv_render_featured_video( $otv_post_id );

if ( '' === $otv_html && has_post_thumbnail( $otv_post_id ) ) {
	$otv_html = '<figure class="otv-featured-image">' . get_the_post_thumbnail(
		$otv_post_id,
		'full',
		array(
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'sizes'         => '(max-width: 1240px) 100vw, 1192px',
		)
	);
	if ( ! empty( $attributes['showCaption'] ) ) {
		$otv_caption = wp_get_attachment_caption( get_post_thumbnail_id( $otv_post_id ) );
		if ( $otv_caption ) {
			$otv_html .= '<figcaption>' . wp_kses_post( $otv_caption ) . '</figcaption>';
		}
	}
	$otv_html .= '</figure>';
}

if ( '' === $otv_html ) {
	return;
}

printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-featured-media' ) ), $otv_html ); // phpcs:ignore WordPress.Security.EscapeOutput
