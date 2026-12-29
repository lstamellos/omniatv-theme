<?php
/**
 * Small helpers.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cache-busting version for a theme asset.
 */
function otv_asset_version( string $relative ): string {
	$file = OTV_DIR . '/' . ltrim( $relative, '/' );
	return is_readable( $file ) ? OTV_VERSION . '.' . filemtime( $file ) : OTV_VERSION;
}

/**
 * Scheme, host and port of an http(s) address, or ''.
 */
function otv_url_origin( string $url ): string {
	$parts = wp_parse_url( $url );
	if ( ! $parts || empty( $parts['host'] ) || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) ) {
		return '';
	}
	return $parts['scheme'] . '://' . $parts['host'] . ( ! empty( $parts['port'] ) ? ':' . $parts['port'] : '' );
}

/** “5 minutes”: the reading time of a post. */
function otv_minutes_label( WP_Post $post ): string {
	$minutes = otv_stories_minutes( $post );
	/* translators: %d: minutes. */
	return sprintf( _n( '%d minute', '%d minutes', $minutes, 'omniatv-theme' ), $minutes );
}

/** “12 articles”. */
function otv_articles_label( int $count ): string {
	/* translators: %s: number of articles. */
	return sprintf( _n( '%s article', '%s articles', $count, 'omniatv-theme' ), number_format_i18n( $count ) );
}

/** The page that lists the posts, or '' when the site has none. */
function otv_posts_page_url(): string {
	$page = (int) get_option( 'page_for_posts' );
	return $page ? (string) get_permalink( $page ) : '';
}

/**
 * Inline SVG icon from assets/images/icons.
 */
function otv_icon( string $name, string $class = '' ): string {
	static $cache = array();
	if ( ! isset( $cache[ $name ] ) ) {
		$file           = OTV_DIR . '/assets/images/icons/' . sanitize_file_name( $name ) . '.svg';
		$cache[ $name ] = is_readable( $file ) ? trim( (string) file_get_contents( $file ) ) : '';
	}
	if ( '' === $cache[ $name ] ) {
		return '';
	}
	$svg = $cache[ $name ];
	$attrs = ' aria-hidden="true" focusable="false"' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' );
	return preg_replace( '/<svg\b/', '<svg' . $attrs, $svg, 1 );
}

/**
 * The post id for the current block context or loop.
 */
function otv_context_post_id( $block = null ): int {
	if ( $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
		return (int) $block->context['postId'];
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_GET['post_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$post_id = absint( $_GET['post_id'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( current_user_can( 'edit_post', $post_id ) ) {
			return $post_id; // Editor preview (ServerSideRender).
		}
	}
	$post_id = (int) get_the_ID();
	// A template in the site editor has no article: preview its blocks with the latest one.
	if ( ! $post_id && otv_previewed_block() ) {
		$latest  = get_posts( array( 'numberposts' => 1, 'fields' => 'ids' ) );
		$post_id = (int) ( $latest[0] ?? 0 );
	}
	return $post_id;
}

/**
 * The block an editor is asking the server to draw (its preview), or ''.
 */
function otv_previewed_block(): string {
	$route = (string) ( $GLOBALS['wp']->query_vars['rest_route'] ?? '' );
	return preg_match( '~^/wp/v2/block-renderer/(.+?)/?$~', $route, $found ) && current_user_can( 'edit_posts' ) ? $found[1] : '';
}

/**
 * Linked author names, aware of multi-author plugins
 * (Molongui Authorship, Co-Authors Plus).
 */
function otv_author_links( int $post_id, bool $linked = true ): string {
	$html = '';
	if ( function_exists( 'molongui_get_the_author_posts_link' ) ) {
		// Molongui adds the spaces around the separators itself.
		$html = $linked ? molongui_get_the_author_posts_link( $post_id, ',', __( 'and', 'omniatv-theme' ) ) : molongui_get_the_author( $post_id, ',', __( 'and', 'omniatv-theme' ) );
	} elseif ( function_exists( 'coauthors_posts_links' ) && $linked ) {
		$html = coauthors_posts_links( ', ', ' ' . __( 'and', 'omniatv-theme' ) . ' ', null, null, false );
	}
	if ( '' === trim( (string) $html ) ) {
		$author_id = (int) get_post_field( 'post_author', $post_id );
		$name      = esc_html( get_the_author_meta( 'display_name', $author_id ) );
		$html      = $linked ? '<a href="' . esc_url( get_author_posts_url( $author_id ) ) . '">' . $name . '</a>' : $name;
	}
	return (string) apply_filters( 'otv_author_links', $html, $post_id, $linked );
}

/**
 * Avatar of one author of a Molongui byline (a user or a guest author):
 * the author's own picture, else Gravatar, else the default avatar.
 *
 * @param object $author Molongui author reference (id, type).
 * @param int    $size   Width and height in pixels.
 */
function otv_molongui_avatar( object $author, int $size ): string {
	$class = 'otv-byline__avatar';
	$html  = '';
	if ( class_exists( '\Molongui\Authorship\Author' ) ) {
		$profile = new \Molongui\Authorship\Author( $author->id, $author->type );
		$html    = (string) $profile->get_avatar( array( $size, $size ), 'screen' );
	}
	// A guest without picture or email has none. Never ask by user ID here.
	return '' !== $html ? $html : (string) get_avatar( 0, $size, '', '', array( 'class' => $class ) );
}

/**
 * The byline of a post, with an avatar before each author's name.
 *
 * With Molongui, its byline is kept as it is (authors, order, links) and an
 * avatar is put before each author link: the nth link is the nth author of the
 * post. Do not create avatars inside Molongui's byline filters: it rebuilds
 * the byline from get_user_by(), which an avatar calls, and recurses.
 * Without Molongui, one avatar of the post author goes before the names.
 */
function otv_byline_html( int $post_id, int $size ): string {
	$names  = otv_author_links( $post_id );
	$show   = (bool) get_option( 'show_avatars' );
	$filter = static function ( $avatar, $author = null ) use ( $post_id, $size ) {
		return (string) apply_filters( 'otv_byline_avatar', $avatar, $post_id, $size, $author );
	};

	$found   = 0;
	$authors = class_exists( '\Molongui\Authorship\Post' ) ? \Molongui\Authorship\Post::get_authors( $post_id ) : false;
	if ( $authors ) {
		$names = (string) preg_replace_callback(
			'~<a\b[^>]*\bmolongui-author-link\b[^>]*>.*?</a>~s',
			static function ( $link ) use ( $authors, &$found, $show, $filter, $size ) {
				$author = $authors[ $found++ ] ?? null;
				if ( ! $author ) {
					return $link[0];
				}
				$avatar = $show ? $filter( otv_molongui_avatar( $author, $size ), $author ) : '';
				return '<span class="otv-byline__author">' . $avatar . $link[0] . '</span>';
			},
			$names
		);
	}

	$lead = '';
	if ( ! $found ) {
		$author_id = (int) get_post_field( 'post_author', $post_id );
		$lead      = $filter( $show ? (string) get_avatar( $author_id, $size, '', '', array( 'class' => 'otv-byline__avatar' ) ) : '' );
	}

	return $lead . '<span class="otv-byline__names">' . $names . '</span>';
}

/**
 * Name, picture and biography of the author whose archive is shown: a user,
 * or a Molongui guest author. In the editor preview (no author archive) the
 * current user stands in, so the block can be styled in the Site Editor.
 *
 * @param int $size Picture width and height in pixels.
 * @return array{name: string, avatar: string, bio: string}|null
 */
function otv_queried_author_profile( int $size ): ?array {
	global $wp_query;
	$id   = 0;
	$type = 'user';
	if ( ! empty( $wp_query->guest_author_id ) ) {
		$id   = (int) $wp_query->guest_author_id;
		$type = 'guest';
	} elseif ( is_author() ) {
		$id = (int) get_queried_object_id();
	} elseif ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_theme_options' ) ) {
		$id = get_current_user_id();
	}
	if ( ! $id ) {
		return null;
	}

	$size = max( 16, min( 512, $size ) );
	$attr = array( 'class' => 'otv-author-profile__img' );
	if ( class_exists( '\Molongui\Authorship\Author' ) ) {
		$author = new \Molongui\Authorship\Author( $id, $type );
		$avatar = get_option( 'show_avatars' ) ? (string) $author->get_avatar( array( $size, $size ), 'screen' ) : '';
		if ( '' === $avatar && get_option( 'show_avatars' ) ) {
			// A guest without picture or email gets the default avatar.
			$avatar = (string) get_avatar( 'user' === $type ? $id : 0, $size, '', '', $attr );
		}
		$profile = array(
			'name'   => (string) $author->get_display_name(),
			'avatar' => $avatar,
			'bio'    => (string) $author->get_description(),
		);
	} else {
		$user = get_userdata( $id );
		if ( ! $user ) {
			return null;
		}
		$profile = array(
			'name'   => (string) otv_localized_name( $user->display_name, $id ),
			'avatar' => get_option( 'show_avatars' ) ? (string) get_avatar( $id, $size, '', '', $attr ) : '',
			'bio'    => (string) get_the_author_meta( 'description', $id ),
		);
	}
	return (array) apply_filters( 'otv_author_profile', $profile, $id, $type, $size );
}
