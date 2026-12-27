<?php
/**
 * Theme setup: supports, menus, assets.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'omniatv-theme', OTV_DIR . '/languages' );

		add_theme_support( 'post-formats', array( 'video', 'audio', 'gallery' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'woocommerce' );
		add_editor_style( array( 'assets/css/theme.css', 'assets/css/theme-inner.css', 'assets/css/layouts.css' ) );

		/*
		 * Classic menu locations. They keep the Appearance > Menus screen
		 * available, so existing menus keep working without migration, and the
		 * theme's Menu block renders them by location.
		 */
		register_nav_menus(
			array(
				'top'     => __( 'Header top bar', 'omniatv-theme' ),
				'primary' => __( 'Header main bar', 'omniatv-theme' ),
				'mobile'  => __( 'Mobile menu (off-canvas)', 'omniatv-theme' ),
				'footer'  => __( 'Footer: pages', 'omniatv-theme' ),
				'footer-sections' => __( 'Footer: sections', 'omniatv-theme' ),
				'account' => __( 'Account dropdown (logged-in users)', 'omniatv-theme' ),
			)
		);
	}
);

/** Whether this page rendered a block that needs the inner-page rules (set as it renders). */
function otv_inner_blocks_used( bool $set = false ): bool {
	static $used = false;
	$used = $used || $set;
	return $used;
}

add_filter(
	'render_block',
	static function ( $html, $block ) {
		$inner = array( 'omniatv/share', 'omniatv/series-links', 'omniatv/byline', 'omniatv/author-profile', 'omniatv/featured-media', 'omniatv/subtitle', 'omniatv/term-head', 'omniatv/term-children' );
		if ( '' !== $html && in_array( $block['blockName'], $inner, true ) ) {
			otv_inner_blocks_used( true );
		}
		return $html;
	},
	10,
	2
);

/**
 * The rules for articles, lists, pages and sharing are in *-inner.css. A static
 * front page of the tiles design shows none of them, so it does not wait for
 * them, unless one of the blocks or page layouts on it does. Block themes
 * render the page before <head>, so by wp_enqueue_scripts the answer is known.
 */
function otv_needs_inner_css(): bool {
	$needed = ! ( otv_is_tiles() && is_front_page() && is_page() && ! is_paged() )
		|| otv_inner_blocks_used() || otv_layouts_used();
	return (bool) apply_filters( 'otv_needs_inner_css', $needed );
}

/**
 * Front-end stylesheet and small scripts.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'omniatv-theme', OTV_URI . '/assets/css/theme.css', array(), otv_asset_version( 'assets/css/theme.css' ) );
		if ( otv_needs_inner_css() ) {
			wp_enqueue_style( 'omniatv-theme-inner', OTV_URI . '/assets/css/theme-inner.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/theme-inner.css' ) );
		}
		wp_enqueue_script( 'omniatv-theme', OTV_URI . '/assets/js/theme.js', array(), otv_asset_version( 'assets/js/theme.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		if ( apply_filters( 'otv_live_search', true ) ) {
			$files = array(
				'js'  => OTV_URI . '/assets/js/live-search.js?ver=' . otv_asset_version( 'assets/js/live-search.js' ),
				'css' => OTV_URI . '/assets/css/live-search.css?ver=' . otv_asset_version( 'assets/css/live-search.css' ),
			);
			wp_add_inline_script( 'omniatv-theme', 'var otvLiveFiles=' . wp_json_encode( $files ) . ';', 'before' );
		}
	}
);

/*
 * A front page without the inner-page rules waits for few stylesheets. WordPress
 * prints block and theme styles inline up to styles_inline_size_limit (40 000
 * bytes, smallest first), so one more small file there can push a block's
 * stylesheet out to a request of its own. The front page gets room for those,
 * and for the small files of Complianz (blocked content) and Newsletter.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( otv_needs_inner_css() ) {
			return;
		}
		$content = trailingslashit( content_url() );
		foreach ( array( 'cmplz-general', 'newsletter' ) as $handle ) {
			$src = wp_styles()->registered[ $handle ]->src ?? null;
			if ( ! is_string( $src ) || ! str_starts_with( $src, $content ) ) {
				continue;
			}
			$path = WP_CONTENT_DIR . '/' . strtok( substr( $src, strlen( $content ) ), '?' );
			if ( is_file( $path ) ) {
				wp_style_add_data( $handle, 'path', $path );
			}
		}
	},
	100
);

add_filter(
	'styles_inline_size_limit',
	static function ( $limit ) {
		// Before the main query (the editor, REST) there is no front page to ask about.
		return did_action( 'wp' ) && ! otv_needs_inner_css() ? max( (int) $limit, 60000 ) : $limit;
	}
);

/**
 * Pattern categories.
 */
add_action(
	'init',
	static function () {
		register_block_pattern_category( 'omniatv', array( 'label' => __( 'OmniaTV', 'omniatv-theme' ) ) );
		register_block_pattern_category( 'omniatv-sections', array( 'label' => __( 'OmniaTV: home sections', 'omniatv-theme' ) ) );
	}
);

/**
 * Block styles that map to the theme's card and badge designs.
 */
add_action(
	'init',
	static function () {
		register_block_style( 'core/heading', array( 'name' => 'badge', 'label' => __( 'Badge title', 'omniatv-theme' ) ) );
		register_block_style( 'core/group', array( 'name' => 'frame', 'label' => __( 'Section frame', 'omniatv-theme' ) ) );
		register_block_style( 'core/group', array( 'name' => 'box', 'label' => __( 'White box', 'omniatv-theme' ) ) );
		register_block_style( 'core/post-template', array( 'name' => 'cards', 'label' => __( 'Cards', 'omniatv-theme' ) ) );
		register_block_style( 'core/post-template', array( 'name' => 'rows', 'label' => __( 'Rows (image left)', 'omniatv-theme' ) ) );
	}
);

/**
 * WordPress prints its default gradients, duotone filters and shadows on every
 * page even when the theme hides them from the editor. The theme uses none of
 * them, so leave them out of the page's CSS. (Default colors and font sizes
 * stay: older post content uses their classes.)
 */
add_filter(
	'wp_theme_json_data_default',
	static function ( $theme_json ) {
		return $theme_json->update_with(
			array(
				'version'  => 3,
				'settings' => array(
					'color'  => array(
						'gradients' => array(),
						'duotone'   => array(),
					),
					'shadow' => array( 'presets' => array() ),
				),
			)
		);
	}
);
