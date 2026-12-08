<?php
/**
 * Live programme card (block omniatv/stream-card).
 *
 * Plays a muted, control-less preview of a PeerTube programme in the size of an
 * article card. The programme comes from the public status URL of the PeerTube
 * "Linear TV" plugin ({ current: { uuid }, elapsedSeconds, mode }), or is one
 * fixed video / live. Nothing is loaded until the card is visible; the picture
 * stays when the preview fails or the visitor asks to save data.
 *
 * Site settings (Appearance → Theme settings): option otv_stream_status_url.
 * Filter otv_stream_card_atts changes the settings of a card before it is printed.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Origin ("https://host") of an http(s) URL, or ''.
 */
function otv_stream_origin( string $url ): string {
	$parts = wp_parse_url( $url );
	if ( ! $parts || empty( $parts['host'] ) || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) ) {
		return '';
	}
	return $parts['scheme'] . '://' . $parts['host'] . ( ! empty( $parts['port'] ) ? ':' . $parts['port'] : '' );
}

/**
 * The card's markup. $atts are the block's attributes. $fallback is trusted
 * markup shown instead of the card until the preview plays, and again when it
 * stops (e.g. the element this card replaces).
 */
function otv_stream_card_html( array $atts, string $fallback = '' ): string {
	$atts = (array) apply_filters(
		'otv_stream_card_atts',
		wp_parse_args(
			$atts,
			array(
				'statusUrl'   => '',
				'videoId'     => '',
				'instanceUrl' => '',
				'href'        => '',
				'title'       => '',
				'text'        => '',
				'buttonText'  => '',
				'imageUrl'    => '',
			)
		)
	);

	$status   = esc_url_raw( '' !== (string) $atts['statusUrl'] ? (string) $atts['statusUrl'] : (string) get_option( 'otv_stream_status_url', '' ) );
	$video    = preg_match( '/^[A-Za-z0-9-]{1,64}$/', (string) $atts['videoId'] ) ? (string) $atts['videoId'] : '';
	$instance = otv_stream_origin( (string) $atts['instanceUrl'] );
	if ( '' === $instance ) {
		$instance = otv_stream_origin( $status );
	}
	if ( '' === $instance ) {
		$instance = otv_stream_origin( (string) get_option( 'otv_peertube_url', '' ) );
	}
	$href = esc_url( '' !== (string) $atts['href'] ? (string) $atts['href'] : (string) get_option( 'otv_peertube_url', $instance ) );
	if ( '' === $href ) {
		$href = esc_url( $instance );
	}
	$can_play = '' !== $instance && ( '' !== $status || '' !== $video );
	if ( '' === $href && ! $can_play ) {
		return '';
	}

	$title = trim( (string) $atts['title'] );
	$text  = trim( (string) $atts['text'] );
	$btn   = trim( (string) $atts['buttonText'] );
	$image = esc_url( (string) $atts['imageUrl'] );

	$data = '';
	if ( $can_play ) {
		$data = sprintf(
			' data-instance="%s" data-status="%s" data-video="%s"',
			esc_attr( $instance ),
			esc_attr( $status ),
			esc_attr( $video )
		);
	}

	$media = ( $image ? '<img class="otv-sc__img" src="' . $image . '" alt="" loading="lazy" decoding="async">' : '' )
		. '<span class="otv-sc__play" aria-hidden="true"></span>';
	$head  = '' !== $title ? '<h3 class="otv-sc__title">' . esc_html( $title ) . '</h3>' : '';
	$body  = '' !== $text ? '<div class="otv-sc__text">' . wpautop( wp_kses( $text, array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'br' => array(), 'p' => array(), 'strong' => array(), 'em' => array() ) ) ) . '</div>' : '';
	$label = '' !== $title ? $title : $btn;

	$staged = '' !== $fallback && $can_play;
	// Printed from a shortcode, not rendered as a block: the block's own assets are not queued by core then.
	if ( $can_play ) {
		wp_enqueue_style( 'omniatv-stream-card-style' );
		wp_enqueue_script( 'omniatv-stream-card-view-script' );
	}
	if ( '' !== $fallback && ! $can_play ) {
		return $fallback;
	}
	$card = sprintf(
		'<div %1$s%2$s><div class="otv-sc__media">%3$s%4$s</div><div class="otv-sc__body">%5$s%6$s%7$s</div></div>',
		get_block_wrapper_attributes( array( 'class' => 'otv-sc' . ( $staged ? ' otv-sc--staged' : '' ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput
		$data, // phpcs:ignore WordPress.Security.EscapeOutput -- Attributes escaped above.
		$media, // phpcs:ignore WordPress.Security.EscapeOutput
		$href ? '<a class="otv-sc__link" href="' . $href . '" aria-label="' . esc_attr( $label ) . '"></a>' : '',
		$head, // phpcs:ignore WordPress.Security.EscapeOutput
		$body, // phpcs:ignore WordPress.Security.EscapeOutput
		'' !== $btn ? '<span class="otv-np-btn otv-np-btn--outline otv-sc__btn">' . esc_html( $btn ) . '</span>' : ''
	);
	return $staged ? '<div class="otv-sc-wrap"><div class="otv-sc-old">' . $fallback . '</div>' . $card . '</div>' : $card; // phpcs:ignore WordPress.Security.EscapeOutput -- Both parts are built above.
}
