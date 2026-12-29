<?php
/**
 * Featured video: storage, provider detection, rendering and thumbnails.
 *
 * Storage is compatible with the tagDiv Newspaper theme: post meta
 * `td_post_video` holding an array with the URL under `td_video`. Sites coming
 * from Newspaper keep every existing featured video without any migration,
 * and new posts are stored the same way.
 *
 * Supported: YouTube, Vimeo, Dailymotion, any PeerTube instance, self-hosted
 * video files, and anything else WordPress can embed through oEmbed.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta key holding the featured video array.
 */
function otv_video_meta_key(): string {
	return (string) apply_filters( 'otv_video_meta_key', 'td_post_video' );
}

/**
 * Featured video URL of a post, or ''.
 */
function otv_get_video_url( int $post_id = 0 ): string {
	$post_id = $post_id ? $post_id : (int) get_the_ID();
	if ( ! $post_id ) {
		return '';
	}
	$meta = get_post_meta( $post_id, otv_video_meta_key(), true );
	$url  = is_array( $meta ) ? (string) ( $meta['td_video'] ?? '' ) : '';
	$url  = trim( $url );
	return (string) apply_filters( 'otv_video_url', $url, $post_id );
}

/**
 * Whether a post is presented as a video post (play icon on cards).
 */
function otv_is_video_post( int $post_id = 0 ): bool {
	$post_id = $post_id ? $post_id : (int) get_the_ID();
	return 'video' === get_post_format( $post_id ) || '' !== otv_get_video_url( $post_id );
}

/**
 * Parse a video URL.
 *
 * @return array{provider:string,id:string,embed:string,thumb:string,host?:string}|null
 */
function otv_parse_video_url( string $url ): ?array {
	$url = trim( $url );
	// Checked by form only: wp_http_validate_url() looks the host up in DNS on
	// every page view. What the server itself fetches goes through
	// wp_safe_remote_*(), which does that check.
	$parts = wp_parse_url( $url );
	if ( ! $parts || ! in_array( strtolower( (string) ( $parts['scheme'] ?? '' ) ), array( 'http', 'https' ), true )
		|| ! preg_match( '~^[^\s.]+(\.[^\s.]+)+$~u', (string) ( $parts['host'] ?? '' ) ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || preg_match( '~[\s<>"]~', $url ) ) {
		return null;
	}
	$host  = strtolower( preg_replace( '/^www\./', '', (string) ( $parts['host'] ?? '' ) ) );
	$path  = (string) ( $parts['path'] ?? '' );
	parse_str( (string) ( $parts['query'] ?? '' ), $query );

	// YouTube.
	if ( in_array( $host, array( 'youtube.com', 'm.youtube.com', 'youtu.be', 'youtube-nocookie.com' ), true ) ) {
		$id = '';
		if ( 'youtu.be' === $host ) {
			$id = trim( $path, '/' );
		} elseif ( ! empty( $query['v'] ) ) {
			$id = (string) $query['v'];
		} elseif ( preg_match( '~^/(?:embed|shorts|live|v)/([^/?#]+)~', $path, $m ) ) {
			$id = $m[1];
		}
		$id = preg_replace( '/[^A-Za-z0-9_-]/', '', $id );
		if ( '' === $id ) {
			return null;
		}
		$start = 0;
		if ( ! empty( $query['t'] ) && preg_match( '/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$/', (string) $query['t'], $t ) ) {
			$start = (int) ( $t[1] ?? 0 ) * 3600 + (int) ( $t[2] ?? 0 ) * 60 + (int) ( $t[3] ?? 0 );
		}
		$embed = 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0' . ( $start ? '&start=' . $start : '' );
		return array(
			'provider' => 'youtube',
			'id'       => $id,
			'embed'    => $embed,
			'thumb'    => 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg',
		);
	}

	// Vimeo, including unlisted videos with a privacy hash.
	if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) ) {
		if ( preg_match( '~/(?:video/)?(\d+)(?:/([0-9a-f]+))?~', $path, $m ) ) {
			$hash = $m[2] ?? ( $query['h'] ?? '' );
			return array(
				'provider' => 'vimeo',
				'id'       => $m[1],
				'embed'    => 'https://player.vimeo.com/video/' . $m[1] . ( $hash ? '?h=' . rawurlencode( $hash ) : '' ),
				'thumb'    => '',
			);
		}
		return null;
	}

	// Dailymotion.
	if ( in_array( $host, array( 'dailymotion.com', 'dai.ly' ), true ) ) {
		$id = 'dai.ly' === $host ? trim( $path, '/' ) : ( preg_match( '~/video/([A-Za-z0-9]+)~', $path, $m ) ? $m[1] : '' );
		if ( '' === $id ) {
			return null;
		}
		return array(
			'provider' => 'dailymotion',
			'id'       => $id,
			'embed'    => 'https://www.dailymotion.com/embed/video/' . $id,
			'thumb'    => 'https://www.dailymotion.com/thumbnail/video/' . $id,
		);
	}

	// Self-hosted files.
	if ( preg_match( '/\.(mp4|m4v|webm|ogv|mov)$/i', $path ) ) {
		return array(
			'provider' => 'file',
			'id'       => '',
			'embed'    => $url,
			'thumb'    => '',
		);
	}

	// PeerTube: any instance. Watch URLs are /w/<id> or /videos/watch/<id>.
	if ( preg_match( '~^/(?:w|videos/watch|videos/embed)/([A-Za-z0-9_-]{6,})/?$~', $path, $m ) && ! preg_match( '~^/w/p/~', $path ) ) {
		$base = ( $parts['scheme'] ?? 'https' ) . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
		return array(
			'provider' => 'peertube',
			'id'       => $m[1],
			'host'     => $base,
			'embed'    => $base . '/videos/embed/' . $m[1],
			'thumb'    => '',
		);
	}

	return array(
		'provider' => 'oembed',
		'id'       => '',
		'embed'    => $url,
		'thumb'    => '',
	);
}

/**
 * Render the featured video of a post.
 *
 * Players load as a lightweight facade: the poster image with a play button,
 * and the provider's iframe only after a click.
 */
function otv_render_featured_video( int $post_id, array $args = array() ): string {
	$url   = otv_get_video_url( $post_id );
	$video = otv_parse_video_url( $url );
	if ( ! $video ) {
		return '';
	}

	$args  = wp_parse_args( $args, array( 'size' => 'full', 'class' => '' ) );
	$title = get_the_title( $post_id );
	$class = trim( 'otv-video otv-video--' . $video['provider'] . ' ' . $args['class'] );

	if ( 'file' === $video['provider'] ) {
		$poster = get_the_post_thumbnail_url( $post_id, $args['size'] );
		return sprintf(
			'<figure class="%s"><video controls preload="none" playsinline src="%s"%s></video></figure>',
			esc_attr( $class ),
			esc_url( $video['embed'] ),
			$poster ? ' poster="' . esc_url( $poster ) . '"' : ''
		);
	}

	if ( 'oembed' === $video['provider'] ) {
		$html = otv_featured_oembed( $url, $post_id );
		return $html ? '<figure class="' . esc_attr( $class ) . ' otv-video--raw">' . $html . '</figure>' : '';
	}

	$poster = '';
	if ( has_post_thumbnail( $post_id ) ) {
		$poster = get_the_post_thumbnail(
			$post_id,
			$args['size'],
			array(
				'class'         => 'otv-video__poster',
				'alt'           => '',
				'loading'       => 'eager',
				'fetchpriority' => 'high',
				'sizes'         => '(max-width: 1240px) 100vw, 1192px',
			)
		);
	} elseif ( $video['thumb'] ) {
		$poster = '<img class="otv-video__poster" src="' . esc_url( $video['thumb'] ) . '" alt="" loading="eager">';
	}

	$label = sprintf(
		/* translators: %s: post title */
		__( 'Play video: %s', 'omniatv-theme' ),
		wp_strip_all_tags( $title )
	);

	return sprintf(
		'<figure class="%1$s" data-embed="%2$s" data-title="%3$s"><button type="button" class="otv-video__facade" aria-label="%4$s">%5$s<span class="otv-play-ico otv-play-ico--large" aria-hidden="true"></span></button><noscript><a href="%6$s">%7$s</a></noscript></figure>',
		esc_attr( $class ),
		esc_url( $video['embed'] ),
		esc_attr( wp_strip_all_tags( $title ) ),
		esc_attr( $label ),
		$poster,
		esc_url( $url ),
		esc_html__( 'Watch the video', 'omniatv-theme' )
	);
}

/**
 * oEmbed markup for a featured video, or ''.
 *
 * Through WordPress' own embed handler, which keeps the provider's answer in
 * the post's meta (as for embeds in the text), so a page view does not ask
 * the provider again. Embed filters (embed_oembed_html) apply as usual.
 */
function otv_featured_oembed( string $url, int $post_id ): string {
	global $wp_embed;
	if ( ! $wp_embed instanceof WP_Embed ) {
		return (string) wp_oembed_get( $url, array( 'width' => 1200 ) );
	}
	$saved                          = array( $wp_embed->post_ID, $wp_embed->return_false_on_fail );
	$wp_embed->post_ID              = $post_id;
	$wp_embed->return_false_on_fail = true;
	$html                           = $wp_embed->shortcode( array( 'width' => 1200 ), $url );
	list( $wp_embed->post_ID, $wp_embed->return_false_on_fail ) = $saved;
	return is_string( $html ) ? $html : '';
}

/**
 * Meta registration so the editor and REST API can read and write it.
 */
add_action(
	'init',
	static function () {
		foreach ( (array) apply_filters( 'otv_video_post_types', array( 'post' ) ) as $post_type ) {
			register_post_meta(
				$post_type,
				otv_video_meta_key(),
				array(
					'type'          => 'object',
					'single'        => true,
					'auth_callback' => static fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
					'show_in_rest'  => array(
						'schema' => array(
							'type'                 => 'object',
							'properties'           => array(
								'td_video'      => array( 'type' => 'string' ),
								'td_last_video' => array( 'type' => 'string' ),
							),
							'additionalProperties' => array( 'type' => 'string' ),
						),
					),
				)
			);
		}
	}
);

/**
 * Editor panel: "Featured video" in the post sidebar.
 */
add_action(
	'enqueue_block_editor_assets',
	static function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->post_type, (array) apply_filters( 'otv_video_post_types', array( 'post' ) ), true ) ) {
			return;
		}
		wp_enqueue_script(
			'omniatv-editor-video',
			OTV_URI . '/assets/js/editor-video.js',
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-dom-ready' ),
			otv_asset_version( 'assets/js/editor-video.js' ),
			true
		);
		wp_localize_script( 'omniatv-editor-video', 'otvVideo', array( 'metaKey' => otv_video_meta_key() ) );
		wp_set_script_translations( 'omniatv-editor-video', 'omniatv-theme', OTV_DIR . '/languages' );
	}
);

/**
 * When a video is set and the post has no featured image, download the
 * provider's thumbnail and use it, like Newspaper did. Runs once per URL.
 */
// After the meta: the block editor saves it through REST, later than save_post.
add_action(
	'wp_after_insert_post',
	static function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'trash' === $post->post_status ) {
			return;
		}
		if ( ! in_array( $post->post_type, (array) apply_filters( 'otv_video_post_types', array( 'post' ) ), true ) ) {
			return;
		}
		$url = otv_get_video_url( $post_id );
		if ( '' === $url ) {
			return;
		}
		if ( ! get_post_format( $post_id ) ) {
			set_post_format( $post_id, 'video' );
		}
		if ( has_post_thumbnail( $post_id ) || get_post_meta( $post_id, 'td_last_set_video', true ) === $url ) {
			return;
		}
		// Contributors cannot add files: it happens when someone who can saves the post.
		if ( is_user_logged_in() && ! current_user_can( 'upload_files' ) ) {
			return;
		}
		if ( ! apply_filters( 'otv_video_fetch_thumbnail', true, $post_id, $url ) ) {
			return;
		}
		$thumb = otv_fetch_video_thumbnail_url( $url );
		update_post_meta( $post_id, 'td_last_set_video', $url );
		if ( ! $thumb ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attachment_id = media_sideload_image( $thumb, $post_id, get_the_title( $post_id ), 'id' );
		if ( ! is_wp_error( $attachment_id ) ) {
			set_post_thumbnail( $post_id, (int) $attachment_id );
		}
	},
	20,
	2
);

/**
 * Best available thumbnail URL from the provider, or ''.
 */
function otv_fetch_video_thumbnail_url( string $url ): string {
	$video = otv_parse_video_url( $url );
	if ( ! $video ) {
		return '';
	}
	switch ( $video['provider'] ) {
		case 'youtube':
			foreach ( array( 'maxresdefault', 'sddefault', 'hqdefault' ) as $size ) {
				$candidate = 'https://i.ytimg.com/vi/' . $video['id'] . '/' . $size . '.jpg';
				$res       = wp_safe_remote_head( $candidate, array( 'timeout' => 8 ) );
				if ( 200 === wp_remote_retrieve_response_code( $res ) ) {
					return $candidate;
				}
			}
			return '';
		case 'peertube':
			$res  = wp_safe_remote_get( $video['host'] . '/api/v1/videos/' . rawurlencode( $video['id'] ), array( 'timeout' => 10 ) );
			$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			$path = is_array( $data ) ? ( $data['previewPath'] ?? $data['thumbnailPath'] ?? '' ) : '';
			// A path on that instance, nothing that could name another host.
			return is_string( $path ) && str_starts_with( $path, '/' ) ? $video['host'] . $path : '';
		case 'vimeo':
		case 'dailymotion':
			$endpoint = 'vimeo' === $video['provider']
				? 'https://vimeo.com/api/oembed.json?width=1280&url=' . rawurlencode( $url )
				: 'https://www.dailymotion.com/services/oembed?url=' . rawurlencode( $url );
			$res      = wp_safe_remote_get( $endpoint, array( 'timeout' => 10 ) );
			$data     = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			return is_array( $data ) ? (string) ( $data['thumbnail_url'] ?? '' ) : '';
	}
	return '';
}
