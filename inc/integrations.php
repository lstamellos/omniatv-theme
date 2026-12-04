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
