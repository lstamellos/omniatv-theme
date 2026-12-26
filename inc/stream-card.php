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
 * Site settings (Appearance → Theme settings): options otv_stream_status_url
 * and otv_stream_page_url.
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
 * The programme's own page: the setting, or else the Linear TV plugin's /p/tv
 * on the instance of the status URL.
 */
function otv_stream_page_url(): string {
	$page = (string) get_option( 'otv_stream_page_url', '' );
	if ( '' !== $page ) {
		return $page;
	}
	$status = (string) get_option( 'otv_stream_status_url', '' );
	$origin = otv_stream_origin( $status );
	return '' !== $origin && str_contains( $status, '/plugins/linear-tv/' ) ? $origin . '/p/tv' : '';
}

/**
 * The card's markup. $atts are the block's attributes. $fallback is trusted
 * markup shown instead of the card until the preview plays, and again when it
 * stops (e.g. the element this card replaces). $body_html, also trusted markup,
 * is used as the card's body instead of the title, text and button.
 */
function otv_stream_card_html( array $atts, string $fallback = '', string $body_html = '' ): string {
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
	$page = otv_stream_page_url();
	$href = esc_url( '' !== (string) $atts['href'] ? (string) $atts['href'] : ( '' !== $page ? $page : (string) get_option( 'otv_peertube_url', $instance ) ) );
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
	// Filled by the card's script with the programme on air, from the status URL.
	if ( '' === $body_html && '' !== $status && otv_is_tiles() ) {
		$head .= '<p class="otv-sc__now" hidden><span class="otv-sc__live" hidden><span class="otv-sc__dot" aria-hidden="true"></span>'
			. esc_html__( 'Live now', 'omniatv-theme' ) . '</span> <span class="otv-sc__name"></span></p>';
	}
	$label = '' !== $title ? $title : $btn;
	$link  = $href ? '<a class="otv-sc__link" href="' . $href . '" aria-label="' . esc_attr( '' !== $body_html ? __( 'Watch the programme', 'omniatv-theme' ) : $label ) . '"></a>' : '';

	$staged = '' !== $fallback && $can_play;
	// Printed from a shortcode, not rendered as a block: the block's own assets are not queued by core then.
	if ( $can_play ) {
		wp_enqueue_style( 'omniatv-stream-card-style' );
		wp_enqueue_script( 'omniatv-stream-card-view-script' );
	}
	if ( '' !== $fallback && ! $can_play ) {
		return $fallback;
	}
	// Block wrapper attributes only when this block is what is being rendered: elsewhere they would be those of the surrounding block.
	$class   = 'otv-sc' . ( $staged ? ' otv-sc--staged' : '' );
	$wrapper = 'omniatv/stream-card' === ( WP_Block_Supports::$block_to_render['blockName'] ?? '' )
		? get_block_wrapper_attributes( array( 'class' => $class ) )
		: 'class="' . esc_attr( $class ) . '"';
	// With a body of its own links, only the video is the card's link; otherwise the whole card.
	if ( '' !== $body_html ) {
		$media .= $link;
		$link   = '';
	}
	$card = sprintf(
		'<div %1$s%2$s><div class="otv-sc__media">%3$s</div>%4$s<div class="otv-sc__body">%5$s%6$s%7$s</div></div>',
		$wrapper, // phpcs:ignore WordPress.Security.EscapeOutput
		$data, // phpcs:ignore WordPress.Security.EscapeOutput -- Attributes escaped above.
		$media, // phpcs:ignore WordPress.Security.EscapeOutput
		$link, // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
		'' !== $body_html ? $body_html : $head, // phpcs:ignore WordPress.Security.EscapeOutput
		'' !== $body_html ? '' : $body, // phpcs:ignore WordPress.Security.EscapeOutput
		'' === $body_html && '' !== $btn ? '<span class="otv-np-btn otv-np-btn--outline otv-sc__btn">' . esc_html( $btn ) . '</span>' : ''
	);
	return $staged ? '<div class="otv-sc-wrap"><div class="otv-sc-old">' . $fallback . '</div>' . $card . '</div>' : $card; // phpcs:ignore WordPress.Security.EscapeOutput -- Both parts are built above.
}

/**
 * The same card in place of a promo for the video platform made of core blocks:
 * a Group with the class "otv-peertube-promo" holding an image, text and a
 * button to the platform. The group stays as the fallback.
 */
add_filter(
	'render_block_core/group',
	static function ( $html, $block ) {
		$classes = explode( ' ', (string) ( $block['attrs']['className'] ?? '' ) );
		return in_array( 'otv-peertube-promo', $classes, true ) ? otv_stream_promo_card( (string) $html ) : $html;
	},
	10,
	2
);

/**
 * The promo group's markup as a live programme card, or unchanged when no
 * programme is set up or its button leads elsewhere.
 */
function otv_stream_promo_card( string $html ): string {
	$status = otv_stream_origin( (string) get_option( 'otv_stream_status_url', '' ) );
	if ( '' === $status || ! preg_match( '~<a\b[^>]*\bwp-block-button__link\b[^>]*>(.*?)</a>~s', $html, $button ) ) {
		return $html;
	}
	$link = new WP_HTML_Tag_Processor( $button[0] );
	$url  = $link->next_tag( 'a' ) ? (string) $link->get_attribute( 'href' ) : '';
	$to   = otv_stream_origin( $url );
	if ( '' === $to || ! in_array( $to, array( $status, otv_stream_origin( (string) get_option( 'otv_peertube_url', '' ) ) ), true ) ) {
		return $html;
	}
	$img = new WP_HTML_Tag_Processor( $html );
	return otv_stream_card_html(
		array(
			'buttonText' => trim( html_entity_decode( wp_strip_all_tags( $button[1] ), ENT_QUOTES, 'UTF-8' ) ),
			// The video leads to the programme's page; the button keeps its own link.
			'href'       => otv_stream_page_url() ? otv_stream_page_url() : $url,
			'imageUrl'   => $img->next_tag( 'img' ) ? (string) $img->get_attribute( 'src' ) : '',
		),
		$html,
		// The group itself without its picture, so the card's text and button look as they did.
		(string) preg_replace( '~<figure\b[^>]*>.*?</figure>~s', '', $html, 1 )
	);
}
