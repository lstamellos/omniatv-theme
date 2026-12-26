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
		add_editor_style( array( 'assets/css/theme.css', 'assets/css/layouts.css' ) );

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

/**
 * Front-end stylesheet and small scripts.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'omniatv-theme', OTV_URI . '/assets/css/theme.css', array(), otv_asset_version( 'assets/css/theme.css' ) );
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
