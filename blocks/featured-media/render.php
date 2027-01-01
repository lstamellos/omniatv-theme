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
	// The picture sits whole in a 16:9 box as wide as its container and opens full size on click.
	$otv_id    = get_post_thumbnail_id( $otv_post_id );
	$otv_full  = wp_get_attachment_image_src( $otv_id, 'full' );
	$otv_shape = $otv_full && $otv_full[1] && $otv_full[2] ? ( $otv_full[1] / $otv_full[2] ) / ( 16 / 9 ) : 1; // 1 = exactly 16:9.
	$otv_share = min( 1, $otv_shape ); // Part of the box's width the picture covers.
	$otv_alt   = trim( (string) get_post_meta( $otv_id, '_wp_attachment_image_alt', true ) );
	$otv_attr  = array();
	if ( '' === $otv_alt && get_option( 'otv_auto_alt' ) ) {
		$otv_own         = otv_alt_clean( (string) wp_get_attachment_caption( $otv_id ) );
		$otv_attr['alt'] = '' !== $otv_own ? $otv_own : otv_alt_clean( get_the_title( $otv_post_id ) );
	}
	$otv_img   = get_the_post_thumbnail(
		$otv_post_id,
		'full',
		$otv_attr + array(
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			// No pixel width: the container's can change, and it is never wider than the screen.
			'sizes'         => sprintf( '%dvw', ceil( 100 * $otv_share ) ),
		)
	);
	// Other shapes get a blurred copy behind them, like list thumbnails (inc/blocks.php).
	if ( abs( $otv_shape - 1 ) > .01 ) {
		$otv_img = preg_replace( '/(<img\b[^>]*?\sclass="[^"]*)"/', '$1 otv-thumb__img"', $otv_img, 1 );
	}
	$otv_html = sprintf(
		'<figure class="otv-featured-image"><a class="otv-featured-image__box otv-thumb" href="%s" aria-label="%s">%s</a>',
		esc_url( $otv_full ? $otv_full[0] : '' ),
		esc_attr( $otv_alt ? $otv_alt : wp_strip_all_tags( get_the_title( $otv_post_id ) ) ),
		$otv_img
	);
	if ( ! empty( $attributes['showCaption'] ) ) {
		$otv_caption = wp_get_attachment_caption( $otv_id );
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
