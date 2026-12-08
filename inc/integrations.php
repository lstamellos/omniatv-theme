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

	$discourse = '';
	foreach ( array( 'discourse_connect', 'discourse' ) as $option ) {
		$value = get_option( $option );
		if ( is_array( $value ) && ! empty( $value['url'] ) && is_string( $value['url'] ) ) {
			$discourse = $value['url'];
			break;
		}
	}
	if ( '' !== $discourse ) {
		$links[] = array(
			'label'    => __( 'Community forum', 'omniatv-theme' ),
			'url'      => $discourse,
			'fallback' => 'link',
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
			$icon  = isset( $link['icon'] ) ? esc_url_raw( (string) $link['icon'], array( 'http', 'https' ) ) : otv_site_icon_url( $url );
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
 * The icon a site announces for itself (<link rel="icon"> of its home page).
 *
 * Looked up once and kept for a week (an hour when the site did not answer),
 * only while a signed-in user's menu is rendered. Only the URL is stored: the
 * browser loads the image itself, and only when the menu is opened.
 *
 * @param string $site_url Address of the site.
 * @return string Icon URL, or '' when there is none.
 */
function otv_site_icon_url( string $site_url ): string {
	$key    = 'otv_icon_' . md5( $site_url );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return (string) $cached;
	}

	$icon     = '';
	$response = wp_safe_remote_get(
		$site_url,
		array(
			'timeout'             => 3,
			'redirection'         => 3,
			'limit_response_size' => 200 * KB_IN_BYTES,
		)
	);
	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$html = (string) wp_remote_retrieve_body( $response );
		$best = '';
		if ( preg_match_all( '~<link\b[^>]*>~i', $html, $tags ) ) {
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
				$parts = wp_parse_url( $site_url );
				$base  = ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
				$best  = $base . ( str_starts_with( $best, '/' ) ? '' : '/' ) . $best;
			}
			$icon = esc_url_raw( $best, array( 'http', 'https' ) );
		}
	}

	set_transient( $key, $icon, '' === $icon ? HOUR_IN_SECONDS : WEEK_IN_SECONDS );
	return $icon;
}
