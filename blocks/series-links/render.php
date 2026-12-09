<?php
/**
 * Series links: buttons to follow a series on Spotify, YouTube, PeerTube, RSS.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_in_loop = isset( $block ) && $block instanceof WP_Block && ! empty( $block->context['postId'] );
$otv_links   = otv_series_links_for( $otv_in_loop || is_singular() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? otv_context_post_id( $block ?? null ) : 0 );
if ( ! $otv_links ) {
	return;
}
$otv_label = '' !== trim( (string) ( $attributes['label'] ?? '' ) ) ? $attributes['label'] : __( 'Follow the series:', 'omniatv-theme' );
$otv_items = '<span class="otv-series-links__label">' . esc_html( $otv_label ) . '</span>';
foreach ( otv_series_services() as $otv_key => $otv_service ) {
	if ( empty( $otv_links[ $otv_key ] ) ) {
		continue;
	}
	$otv_items .= sprintf(
		'<a class="otv-series-links__btn otv-series-links__btn--%s" href="%s" target="_blank" rel="noopener"><span class="otv-series-links__ico">%s</span><span>%s</span></a>',
		esc_attr( $otv_key ),
		esc_url( $otv_links[ $otv_key ], array( 'http', 'https' ) ),
		otv_icon( $otv_service[1] ), // phpcs:ignore WordPress.Security.EscapeOutput -- Theme's own SVG.
		esc_html( $otv_service[0] )
	);
}
printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-series-links' ) ), $otv_items ); // phpcs:ignore WordPress.Security.EscapeOutput
