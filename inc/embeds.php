<?php
/**
 * Embeds.
 *
 * - YouTube iframes in post text and oEmbeds use youtube-nocookie.com and send
 *   the page's origin as referrer (YouTube refuses to play without one). Turn
 *   off with the "otv_youtube_privacy" filter.
 * - Fediverse instances allowed under Appearance → Theme settings (PeerTube,
 *   Mastodon and others with oEmbed) can be embedded by pasting a link on its
 *   own line. Only an iframe from that same instance reaches the page; the
 *   instance's scripts and markup do not.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * YouTube iframes in a piece of HTML: privacy-enhanced address, the page's
 * origin as referrer, and a sandbox that still lets the player run.
 */
function otv_youtube_iframes( string $html ): string {
	if ( false === stripos( $html, '<iframe' ) || ! preg_match( '~youtu(?:be\.com|\.be|be-nocookie\.com)~i', $html )
		|| ! apply_filters( 'otv_youtube_privacy', true ) ) {
		return $html;
	}
	$p = new WP_HTML_Tag_Processor( $html );
	while ( $p->next_tag( 'IFRAME' ) ) {
		$changed = false;
		/* data-src-cmplz: the address a cookie consent plugin holds back. */
		foreach ( array( 'src', 'data-src-cmplz' ) as $attr ) {
			$src = $p->get_attribute( $attr );
			if ( ! is_string( $src ) || ! preg_match( '~^(?:https?:)?//(?:www\.)?youtube(?:-nocookie)?\.com/embed/~i', $src ) ) {
				continue;
			}
			$new = preg_replace( '~//(?:www\.)?youtube\.com/embed/~i', '//www.youtube-nocookie.com/embed/', $src );
			if ( $new !== $src ) {
				$p->set_attribute( $attr, $new );
			}
			$changed = true;
		}
		if ( ! $changed ) {
			continue;
		}
		$p->set_attribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );
		$allow = array_filter( array_map( 'trim', explode( ';', (string) $p->get_attribute( 'allow' ) ) ) );
		foreach ( array( 'autoplay', 'encrypted-media', 'picture-in-picture', 'web-share' ) as $feature ) {
			if ( ! preg_grep( '/^' . preg_quote( $feature, '/' ) . '\b/i', $allow ) ) {
				$allow[] = $feature;
			}
		}
		$p->set_attribute( 'allow', implode( '; ', $allow ) );
		$sandbox = $p->get_attribute( 'sandbox' );
		if ( is_string( $sandbox ) ) {
			foreach ( array( 'allow-same-origin', 'allow-scripts' ) as $token ) {
				if ( false === stripos( $sandbox, $token ) ) {
					$sandbox .= ' ' . $token;
				}
			}
			$p->set_attribute( 'sandbox', trim( $sandbox ) );
		}
	}
	return $p->get_updated_html();
}

/* Post text (iframes pasted as HTML) and oEmbeds (also in widgets). */
add_filter( 'the_content', 'otv_youtube_iframes', 99 );
add_filter( 'widget_block_content', 'otv_youtube_iframes', 99 );
add_filter(
	'embed_oembed_html',
	static function ( $html ) {
		return is_string( $html ) ? otv_youtube_iframes( $html ) : $html;
	}
);

/**
 * The allowed Fediverse instances (host names). The site's own host is never
 * one: an iframe from it could leave its sandbox.
 */
function otv_fediverse_instances(): array {
	$hosts = otv_share_domains( (string) get_option( 'otv_oembed_instances', '' ) );
	$hosts = (array) apply_filters( 'otv_oembed_instances', $hosts );
	return array_values( array_diff( $hosts, array( strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) ) );
}

/** The allowed instance an https address belongs to, or ''. */
function otv_fediverse_host( string $url ): string {
	$parts = wp_parse_url( $url );
	$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
	if ( 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) ) || isset( $parts['port'] ) || isset( $parts['user'] ) ) {
		return '';
	}
	return in_array( $host, otv_fediverse_instances(), true ) ? $host : '';
}

add_action(
	'init',
	static function () {
		foreach ( otv_fediverse_instances() as $host ) {
			/* The endpoint is a default; the real one is found per address below. */
			wp_oembed_add_provider( '#^https://' . preg_quote( $host, '#' ) . '/.+#i', 'https://' . $host . '/services/oembed', true );
		}
	}
);

/*
 * Each software has its own oEmbed address (PeerTube /services/oembed,
 * Mastodon /api/oembed, ...): read it from the page's discovery link, and
 * accept it only on the same instance.
 */
add_filter(
	'oembed_fetch_url',
	static function ( $provider, $url, $args ) {
		$host = otv_fediverse_host( (string) $url );
		if ( '' === $host ) {
			return $provider;
		}
		$found = _wp_oembed_get_object()->discover( $url, $args );
		if ( ! is_string( $found ) || otv_fediverse_host( $found ) !== $host ) {
			return $provider;
		}
		$size = array();
		parse_str( (string) wp_parse_url( (string) $provider, PHP_URL_QUERY ), $size );
		return add_query_arg( array_intersect_key( $size, array_flip( array( 'maxwidth', 'maxheight', 'dnt' ) ) ), $found );
	},
	10,
	3
);

/**
 * The iframe of an allowed instance's reply: its own iframe (PeerTube) or the
 * embed address in its markup (Mastodon). Photos and links are left as
 * WordPress writes them (escaped, no markup of the instance).
 */
add_filter(
	'oembed_dataparse',
	static function ( $html, $data, $url ) {
		$host = otv_fediverse_host( (string) $url );
		if ( '' === $host || ! in_array( $data->type ?? '', array( 'rich', 'video' ), true ) ) {
			return $html;
		}
		$source = new WP_HTML_Tag_Processor( (string) ( $data->html ?? '' ) );
		$src    = '';
		$post   = false;
		while ( '' === $src && $source->next_tag() ) {
			if ( 'IFRAME' === $source->get_tag() ) {
				$src = (string) $source->get_attribute( 'src' );
			} elseif ( is_string( $source->get_attribute( 'data-embed-url' ) ) ) {
				$src  = $source->get_attribute( 'data-embed-url' );
				$post = true;
			}
		}
		if ( otv_fediverse_host( $src ) !== $host ) {
			return false;
		}

		$width  = (int) ( $data->width ?? 0 );
		$height = (int) ( $data->height ?? 0 );
		if ( 'video' === $data->type && $width > 0 && $height > 0 ) {
			$size  = sprintf( 'width="%d" height="%d"', $width, $height );
			$style = sprintf( 'width:100%%;height:auto;aspect-ratio:%d/%d;border:0', $width, $height );
		} else {
			/*
			 * A post starts low: it reports the height of its page, which is
			 * never less than the iframe, when theme.js asks for it.
			 */
			$height = $post ? 200 : ( $height > 0 ? $height : 400 );
			$size   = sprintf( 'width="100%%" height="%d"', $height );
			$style  = 'max-width:100%;border:0';
		}

		return sprintf(
			'<iframe class="otv-fediverse%1$s" src="%2$s" title="%3$s" %4$s style="%5$s" loading="lazy" allow="fullscreen" allowfullscreen sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-forms"></iframe>',
			$post ? ' otv-fediverse--post' : '',
			esc_url( $src, array( 'https' ) ),
			esc_attr( (string) ( $data->title ?? $data->author_name ?? $host ) ),
			$size,
			esc_attr( $style )
		);
	},
	20,
	3
);
