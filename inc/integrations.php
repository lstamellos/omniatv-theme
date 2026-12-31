<?php
/**
 * Optional integrations with common plugins. Each one is inert unless the
 * plugin it targets is active.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/*
 * Molongui Authorship replaces avatars of guest authors. On pages where the
 * signed-in user's own avatar is shown (account menu), keep the real one.
 */
add_filter(
	'_authorship/get_avatar_data/filter/author',
	static function ( $author, $id_or_email ) {
		$current_id = get_current_user_id();
		if ( ! $current_id || ! is_object( $author ) ) {
			return $author;
		}
		$requested = 0;
		if ( $id_or_email instanceof WP_User ) {
			$requested = (int) $id_or_email->ID;
		} elseif ( is_int( $id_or_email ) || ( is_string( $id_or_email ) && ctype_digit( $id_or_email ) ) ) {
			$requested = (int) $id_or_email;
		}
		if ( $requested === $current_id ) {
			$author->id     = $current_id;
			$author->type   = 'user';
			$author->object = get_userdata( $current_id );
		}
		return $author;
	},
	PHP_INT_MAX,
	2
);

/*
 * ActivityPub with Molongui Authorship: Molongui points author links at the
 * primary author of the current post, which may be a guest or another user.
 * ActivityPub uses that link as the identity of the WordPress user (actor id,
 * signing key, "attributedTo"), so when ActivityPub itself asks for it, the
 * user's own link must stay. All other links are not affected.
 */
add_filter(
	'authorship/pre_author_link',
	static function ( $pre, $link ) {
		return otv_called_by_activitypub() ? $link : $pre;
	},
	20,
	2
);

/**
 * Whether the current call comes from the code of the ActivityPub plugin.
 * Looking at the caller works the same for its pages, requests and cron jobs.
 */
function otv_called_by_activitypub(): bool {
	if ( ! defined( 'ACTIVITYPUB_PLUGIN_VERSION' ) ) {
		return false;
	}
	// Enough frames to get past the hooks to whoever called get_author_posts_url().
	foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 15 ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		if ( 0 === strpos( $frame['class'] ?? $frame['function'], 'Activitypub\\' ) ) {
			return true;
		}
	}
	return false;
}

/*
 * WooCommerce: block themes do not need the classic product gallery effects.
 */
add_action(
	'wp',
	static function () {
		remove_theme_support( 'wc-product-gallery-zoom' );
		remove_theme_support( 'wc-product-gallery-lightbox' );
		remove_theme_support( 'wc-product-gallery-slider' );
	},
	99
);

/*
 * WooCommerce My Account dashboard: the items of the "Account" menu location
 * as cards (title + menu item description), above WooCommerce's own text.
 */
add_action(
	'woocommerce_account_dashboard',
	static function () {
		$locations = get_nav_menu_locations();
		if ( empty( $locations['account'] ) ) {
			return;
		}
		$items = wp_get_nav_menu_items( $locations['account'] );
		if ( ! $items ) {
			return;
		}
		echo '<div class="otv-services">';
		foreach ( $items as $item ) {
			if ( (int) $item->menu_item_parent ) {
				continue;
			}
			printf(
				'<a class="otv-services__card" href="%s"><strong>%s</strong>%s</a>',
				esc_url( $item->url ),
				esc_html( $item->title ),
				$item->description ? '<small>' . esc_html( $item->description ) . '</small>' : ''
			);
		}
		echo '</div>';
	},
	5
);

/*
 * Social links: add PeerTube to the core Social Icons block.
 */
add_filter(
	'block_core_social_link_get_services',
	static function ( $services ) {
		if ( ! isset( $services['peertube'] ) ) {
			$services['peertube'] = array(
				'name' => 'PeerTube',
				'icon' => otv_icon( 'peertube' ),
			);
		}
		return $services;
	}
);

/*
 * The filter above reaches the site only: the editors know the block's services
 * as variations registered in JavaScript. Without one, PeerTube shows there as
 * an unnamed link icon and cannot be picked when adding an icon.
 */
add_action(
	'enqueue_block_editor_assets',
	static function () {
		wp_register_script( 'omniatv-editor-social', false, array( 'wp-blocks', 'wp-element', 'wp-dom-ready' ), OTV_VERSION, true );
		wp_enqueue_script( 'omniatv-editor-social' );
		wp_add_inline_script(
			'omniatv-editor-social',
			sprintf(
				'( function ( svg ) {
	wp.domReady( function () {
		var source = new window.DOMParser().parseFromString( svg, "image/svg+xml" ).documentElement;
		var draw = function ( node, key ) {
			var props = { key: key };
			Array.prototype.forEach.call( node.attributes, function ( a ) {
				if ( "xmlns" !== a.name ) {
					props[ a.name ] = a.value;
				}
			} );
			return wp.element.createElement( node.nodeName, props, Array.prototype.map.call( node.children, draw ) );
		};
		wp.blocks.registerBlockVariation( "core/social-link", { name: "peertube", title: "PeerTube", icon: draw( source, 0 ), attributes: { service: "peertube" }, isActive: [ "service" ] } );
	} );
} )( %s );',
				wp_json_encode( otv_icon( 'peertube' ) )
			)
		);
	}
);

/**
 * Discourse topic lists (<d-topics-list discourse-url="…">) placed in content:
 * load the forum's embed script, only on pages that have one.
 */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( is_string( $content ) && str_contains( $content, '<d-topics-list' ) && preg_match( '~<d-topics-list\b[^>]*\bdiscourse-url=(["\'])(https://[^"\'\s<>]+?)/?\1~i', $content, $m ) ) {
			$src = esc_url_raw( untrailingslashit( $m[2] ) . '/javascripts/embed-topics.js', array( 'https' ) );
			if ( $src ) {
				wp_enqueue_script( 'otv-discourse-topics', $src, array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The forum's own file.
			}
		}
		return $content;
	},
	20
);

/*
 * Comment plugins (Discourse, Disqus and similar) take over comments through
 * the classic `comments_template` filter, which the Comments block does not
 * call. When a plugin asks for its own template, or prints something there,
 * render the classic comments template in place of the block.
 */
add_filter(
	'render_block_core/comments',
	static function ( $content, $parsed_block, $instance ) {
		global $wp_filter, $post;
		if ( empty( $parsed_block['innerBlocks'] ) || ! has_filter( 'comments_template' ) || is_admin() || wp_is_serving_rest_request() ) {
			return $content; // Legacy mode already calls comments_template().
		}
		$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : get_the_ID();
		if ( ! $post_id ) {
			return $content;
		}
		$previous_post = $post;
		$post          = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );

		$sentinel = get_stylesheet_directory() . '/comments.php';
		ob_start();
		$file    = apply_filters( 'comments_template', $sentinel );
		$printed = ob_get_clean();

		if ( $file === $sentinel ) {
			// The plugin keeps the native comments (perhaps after its own output).
			$output = '' === $printed ? $content : $printed . $content;
		} else {
			// Render the plugin's template with the comment query core sets up,
			// without running the filter (and its output) a second time.
			$saved                         = $wp_filter['comments_template'];
			$wp_filter['comments_template'] = new WP_Hook(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			add_filter(
				'comments_template',
				static function () use ( $file ) {
					return $file;
				}
			);
			ob_start();
			comments_template();
			$output                         = $printed . ob_get_clean();
			$wp_filter['comments_template'] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$output = '<div class="wp-block-comments otv-comments otv-comments--plugin">' . $output . '</div>';
		}

		$post = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( $previous_post ) {
			setup_postdata( $previous_post );
		}
		return $output;
	},
	10,
	3
);

/**
 * The Discourse forum's address as set in the WP Discourse plugin, or ''.
 */
function otv_forum_address(): string {
	foreach ( array( 'discourse_connect', 'discourse' ) as $option ) {
		$value = get_option( $option );
		if ( is_array( $value ) && ! empty( $value['url'] ) && is_string( $value['url'] ) ) {
			return $value['url'];
		}
	}
	return '';
}

/**
 * Links to the site's community services, shown in the signed-in account menu.
 *
 * Discourse: the forum address configured in the WP Discourse plugin.
 * PeerTube: the `otv_peertube_url` option. Both can be changed or extended
 * with the `otv_account_service_links` filter (array of label + url pairs,
 * optionally `icon` (image URL), `fallback` (theme icon name) and `key` (for
 * the unread count, see inc/badges.php); return an empty array to hide them).
 *
 * @return array<int,array{label:string,url:string}>
 */
function otv_account_service_links(): array {
	$links = array();

	$discourse = otv_forum_address();
	if ( '' !== $discourse ) {
		$links[] = array(
			'label'    => __( 'Community forum', 'omniatv-theme' ),
			// In the site's language, where the network has sites in several.
			'url'      => otv_forum_link_lang() ? add_query_arg( 'tl', otv_forum_link_lang(), trailingslashit( $discourse ) ) : $discourse,
			'fallback' => 'forum',
		);
	}

	$peertube = get_option( 'otv_peertube_url' );
	if ( is_string( $peertube ) && '' !== $peertube ) {
		$links[] = array(
			'label'    => __( 'Video platform', 'omniatv-theme' ),
			'url'      => $peertube,
			'fallback' => 'peertube',
		);
	}

	$links = (array) apply_filters( 'otv_account_service_links', $links );
	$out   = array();
	foreach ( $links as $link ) {
		$url = isset( $link['url'] ) ? esc_url_raw( (string) $link['url'], array( 'http', 'https' ) ) : '';
		if ( '' !== $url && ! empty( $link['label'] ) ) {
			/* The link's own image, else the site's icon kept on this site (see below); the inline SVG shows until then. */
			$icon  = isset( $link['icon'] ) ? esc_url_raw( (string) $link['icon'], array( 'http', 'https' ) ) : otv_service_icon_url( $url );
			$out[] = array(
				'label'    => (string) $link['label'],
				'url'      => $url,
				'icon'     => $icon,
				'fallback' => isset( $link['fallback'] ) ? (string) $link['fallback'] : 'link',
				'key'      => isset( $link['key'] ) ? sanitize_key( (string) $link['key'] ) : '',
			);
		}
	}
	return $out;
}

/**
 * Icons of the services in the account menu, kept on this site.
 *
 * One copy for the whole site (uploads/otv-service-icons), refreshed in the
 * background every 3 days by WP-Cron, never while a page is built. Readers
 * load the local file only; until it exists the menu shows an inline SVG.
 * Option otv_service_icons_v3: service url => array( file name, time fetched ).
 */
const OTV_SERVICE_ICONS_EVERY = 3 * DAY_IN_SECONDS;

add_filter(
	'cron_schedules',
	static function ( $schedules ) {
		$schedules['otv_three_days'] = array(
			'interval' => OTV_SERVICE_ICONS_EVERY,
			'display'  => __( 'Every 3 days', 'omniatv-theme' ),
		);
		return $schedules;
	}
);
add_action( 'otv_refresh_service_icons', 'otv_refresh_service_icons' );

/**
 * Local URL of the stored icon of a service; remembers new services for the next refresh.
 *
 * @param string $site_url Address of the service.
 * @return string Icon URL, or '' when there is none (yet).
 */
function otv_service_icon_url( string $site_url ): string {
	/* One icon per site, whatever the link is (a login address changes, the site stays). */
	$parts = wp_parse_url( $site_url );
	if ( empty( $parts['host'] ) ) {
		return '';
	}
	$site_url = ( $parts['scheme'] ?? 'https' ) . '://' . strtolower( $parts['host'] ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) . '/';
	$icons    = get_option( 'otv_service_icons_v3', array() );
	$icons    = is_array( $icons ) ? $icons : array();
	if ( ! isset( $icons[ $site_url ] ) ) {
		$icons[ $site_url ] = array( '', 0 );
		update_option( 'otv_service_icons_v3', $icons, false );
		if ( ! wp_next_scheduled( 'otv_refresh_service_icons' ) ) {
			wp_schedule_event( time() + 30, 'otv_three_days', 'otv_refresh_service_icons' );
		}
		// A new service gets its icon soon, not at the next 3-day run.
		wp_schedule_single_event( time() + 30, 'otv_refresh_service_icons' );
		return '';
	}
	$file = (string) $icons[ $site_url ][0];
	if ( '' === $file ) {
		return '';
	}
	$upload = wp_upload_dir( null, false );
	return $upload['baseurl'] . '/otv-service-icons/' . $file;
}

/** Cron: download again the icons older than 3 days (or never fetched). */
function otv_refresh_service_icons(): void {
	$icons = get_option( 'otv_service_icons_v3', array() );
	if ( ! is_array( $icons ) || ! $icons ) {
		return;
	}
	$upload = wp_upload_dir( null, false );
	$dir    = $upload['basedir'] . '/otv-service-icons';
	foreach ( $icons as $url => $entry ) {
		if ( time() - (int) $entry[1] < OTV_SERVICE_ICONS_EVERY - HOUR_IN_SECONDS ) {
			continue;
		}
		$file = '';
		foreach ( otv_service_icon_candidates( (string) $url ) as $remote ) {
			$response = wp_safe_remote_get( $remote, array( 'timeout' => 10, 'limit_response_size' => 200 * KB_IN_BYTES ) );
			$type     = is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ? '' : strtolower( strtok( (string) wp_remote_retrieve_header( $response, 'content-type' ), ';' ) );
			$exts     = array(
				'image/png'                => 'png',
				'image/jpeg'               => 'jpg',
				'image/gif'                => 'gif',
				'image/webp'               => 'webp',
				'image/x-icon'             => 'ico',
				'image/vnd.microsoft.icon' => 'ico',
			);
			$body     = isset( $exts[ $type ] ) ? (string) wp_remote_retrieve_body( $response ) : '';
			if ( '' !== $body && wp_mkdir_p( $dir ) ) {
				$name = md5( (string) $url ) . '.' . $exts[ $type ];
				if ( false !== file_put_contents( $dir . '/' . $name, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
					$file = $name;
					break;
				}
			}
		}
		// A failed fetch keeps the previous file and tries again in an hour.
		$icons[ $url ] = '' !== $file ? array( $file, time() ) : array( (string) $entry[0], time() - OTV_SERVICE_ICONS_EVERY + HOUR_IN_SECONDS );
	}
	update_option( 'otv_service_icons_v3', $icons, false );
}

/**
 * Addresses to try for the icon of a service, best first.
 *
 * Always starts from the home page of the service's host (a link may be a
 * login redirect such as /session/sso). An icon on another host, for example
 * after a redirect to a login server, is ignored.
 *
 * @param string $site_url Address of the service.
 * @return string[]
 */
function otv_service_icon_candidates( string $site_url ): array {
	$parts = wp_parse_url( $site_url );
	$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
	if ( '' === $host ) {
		return array();
	}
	$root = ( $parts['scheme'] ?? 'https' ) . '://' . $host . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) . '/';
	$list = array();

	$response = wp_safe_remote_get( $root, array( 'timeout' => 5, 'redirection' => 3, 'limit_response_size' => 200 * KB_IN_BYTES ) );
	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$final = $root;
		$obj   = $response['http_response'] ?? null;
		if ( is_object( $obj ) && method_exists( $obj, 'get_response_object' ) && ! empty( $obj->get_response_object()->url ) ) {
			$final = (string) $obj->get_response_object()->url;
		}
		if ( strtolower( (string) wp_parse_url( $final, PHP_URL_HOST ) ) === $host ) {
			$best = '';
			if ( preg_match_all( '~<link\b[^>]*>~i', (string) wp_remote_retrieve_body( $response ), $tags ) ) {
				foreach ( $tags[0] as $tag ) {
					if ( ! preg_match( '~\brel=(["\'])(.*?)\1~i', $tag, $rel ) || ! preg_match( '~\bhref=(["\'])(.*?)\1~i', $tag, $href ) ) {
						continue;
					}
					$rels = preg_split( '~\s+~', strtolower( trim( $rel[2] ) ) );
					if ( in_array( 'icon', $rels, true ) ) {
						$best = $href[2];
						break; // A plain icon wins.
					}
					if ( '' === $best && in_array( 'apple-touch-icon', $rels, true ) ) {
						$best = $href[2];
					}
				}
			}
			if ( '' !== $best ) {
				$best = html_entity_decode( $best, ENT_QUOTES );
				if ( str_starts_with( $best, '//' ) ) {
					$best = 'https:' . $best;
				} elseif ( ! preg_match( '~^https?://~i', $best ) ) {
					$fp   = wp_parse_url( $final );
					$base = ( $fp['scheme'] ?? 'https' ) . '://' . $host . ( isset( $fp['port'] ) ? ':' . $fp['port'] : '' );
					if ( ! str_starts_with( $best, '/' ) ) {
						$dir  = isset( $fp['path'] ) ? preg_replace( '~[^/]*$~', '', $fp['path'] ) : '/';
						$best = $dir . $best;
					}
					$best = $base . $best;
				}
				if ( strtolower( (string) wp_parse_url( $best, PHP_URL_HOST ) ) === $host ) {
					$list[] = esc_url_raw( $best, array( 'http', 'https' ) );
				}
			}
		}
	}
	// Usual places, the last one is Nextcloud's.
	$list[] = $root . 'favicon.ico';
	$list[] = $root . 'core/img/favicon.ico';
	return array_values( array_unique( array_filter( $list ) ) );
}
