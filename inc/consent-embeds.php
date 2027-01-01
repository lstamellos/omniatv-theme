<?php
/**
 * Consent: content from other websites loads on click.
 *
 * In the text of articles and pages, an iframe of another website is kept inside
 * an inert <template>, with a button to load it. Scripts of embeds (social posts
 * and the like) wait for the "marketing" consent; their text stays readable.
 * The theme's featured video already loads only on click.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Hosts that load without asking: this website and the ones listed in the settings. */
function otv_consent_own_hosts(): array {
	$hosts = array( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	foreach ( preg_split( '/[\s,]+/', (string) otv_consent_option( 'otv_consent_hosts' ), -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
		$host    = false !== strpos( $line, '//' ) ? (string) wp_parse_url( $line, PHP_URL_HOST ) : $line;
		$hosts[] = $host;
	}
	return array_map( 'strtolower', array_filter( $hosts ) );
}

/** The host of an address that needs consent, or ''. */
function otv_consent_foreign_host( string $src ): string {
	$host = strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) );
	return '' === $host || in_array( $host, otv_consent_own_hosts(), true ) ? '' : $host;
}

/** A name a reader knows for a host. */
function otv_consent_service( string $host ): string {
	$known = array(
		'youtube'    => 'YouTube',
		'youtu.be'   => 'YouTube',
		'vimeo'      => 'Vimeo',
		'soundcloud' => 'SoundCloud',
		'spotify'    => 'Spotify',
		'google'     => 'Google',
		'twitter'    => 'X (Twitter)',
		'facebook'   => 'Facebook',
		'instagram'  => 'Instagram',
		'tiktok'     => 'TikTok',
		'dailymotion' => 'Dailymotion',
		'mixcloud'   => 'Mixcloud',
		'archive.org' => 'Internet Archive',
	);
	foreach ( $known as $part => $name ) {
		if ( false !== strpos( $host, $part ) ) {
			return $name;
		}
	}
	return preg_replace( '/^www\./', '', $host );
}

/** The placeholder of one held-back iframe. */
function otv_consent_gate( string $iframe ): string {
	$p = new WP_HTML_Tag_Processor( $iframe );
	if ( ! $p->next_tag( 'IFRAME' ) ) {
		return $iframe;
	}
	$src  = (string) $p->get_attribute( 'src' );
	$host = otv_consent_foreign_host( $src );
	if ( '' === $host ) {
		return $iframe;
	}
	$service = otv_consent_service( $host );
	$width   = (int) $p->get_attribute( 'width' );
	$height  = (int) $p->get_attribute( 'height' );
	$audio   = in_array( $service, array( 'SoundCloud', 'Spotify', 'Mixcloud' ), true );
	$style   = $width > 0 && $height > 0 && ! $audio ? sprintf( ' style="aspect-ratio:%d/%d"', $width, $height ) : '';
	$link    = 0 === strpos( $src, '//' ) ? 'https:' . $src : $src;

	return sprintf(
		'<span class="otv-gate%1$s" data-service="%2$s"%3$s><span class="otv-gate__text">%4$s</span><span class="otv-gate__actions"><button type="button" class="otv-gate__load">%5$s</button><a href="%6$s" target="_blank" rel="noopener nofollow">%7$s</a></span><template>%8$s</template></span>',
		$audio ? ' otv-gate--audio' : '',
		esc_attr( $service ),
		$style,
		/* translators: %s: name of the other website, such as YouTube. */
		esc_html( sprintf( __( 'This content comes from %s, which may set cookies and see that you read this page.', 'omniatv-theme' ), $service ) ),
		esc_html__( 'Load content', 'omniatv-theme' ),
		esc_url( $link ),
		/* translators: %s: name of the other website, such as YouTube. */
		esc_html( sprintf( __( 'Open on %s', 'omniatv-theme' ), $service ) ),
		$iframe
	);
}

/** Hold back what a piece of content embeds from other websites. */
function otv_consent_gate_content( string $html ): string {
	if ( ( false === stripos( $html, '<iframe' ) && false === stripos( $html, '<script' ) )
		|| doing_filter( 'get_the_excerpt' ) || ! otv_consent_front() || otv_consent_skipped() || ! otv_consent_option( 'otv_consent_embeds' ) ) {
		return $html;
	}
	/*
	 * The gate fills the wrapper of a responsive embed, which has its size and
	 * position from the embed block's style. Markup pasted without block
	 * comments does not load that style, and the gate would cover the page.
	 */
	if ( false !== strpos( $html, 'wp-has-aspect-ratio' ) ) {
		wp_enqueue_style( 'wp-block-embed' );
	}

	/* What is already inside a <template> stays as it is, so a second pass changes nothing. */
	$parts = preg_split( '~(<template\b.*?</template>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $part ) {
		if ( $i % 2 ) {
			continue;
		}
		$part = (string) preg_replace_callback( '~<iframe\b[^>]*>.*?</iframe>~is', static fn( $m ) => otv_consent_gate( $m[0] ), $part );
		$part = (string) preg_replace_callback(
			'~<script\b[^>]*>.*?</script>~is',
			static function ( $m ) {
				$p = new WP_HTML_Tag_Processor( $m[0] );
				$p->next_tag( 'SCRIPT' );
				$src = $p->get_attribute( 'src' );
				return is_string( $src ) && otv_consent_foreign_host( $src ) ? otv_consent_hold_scripts( $m[0], 'marketing' ) : $m[0];
			},
			$part
		);
		$parts[ $i ] = $part;
	}
	return implode( '', $parts );
}

/* After embeds and shortcodes are expanded. */
add_filter( 'the_content', 'otv_consent_gate_content', 200 );
add_filter( 'widget_text_content', 'otv_consent_gate_content', 200 );
/* HTML and embed blocks placed in templates and widgets, outside an article's text. */
foreach ( array( 'core/html', 'core/embed' ) as $otv_block ) {
	add_filter( 'render_block_' . $otv_block, 'otv_consent_gate_content', 200 );
}
unset( $otv_block );
