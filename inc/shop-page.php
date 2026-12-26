<?php
/**
 * WooCommerce shop page: optionally show what was written on the shop page
 * itself, as a wide page, instead of the product list. Off by default.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'template_redirect',
	static function () {
		if ( ! get_option( 'otv_shop_page_content' ) || ! function_exists( 'is_shop' ) || ! is_shop() || is_search() || is_paged() || ! empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$shop_id = (int) wc_get_page_id( 'shop' );
		$page    = $shop_id > 0 ? get_post( $shop_id ) : null;
		if ( ! $page || 'publish' !== $page->post_status || '' === trim( $page->post_content ) ) {
			return;
		}
		global $wp_query, $wp_the_query, $post;
		$wp_query     = new WP_Query( array( 'page_id' => $shop_id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$wp_the_query = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( ! $wp_query->have_posts() ) {
			return;
		}
		$post = $wp_query->post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		add_filter( 'body_class', static fn( $classes ) => array_merge( $classes, array( 'otv-shop-content' ) ) );
		add_filter( 'page_template_hierarchy', static fn( $templates ) => array_merge( array( 'page-wide.php' ), (array) $templates ) );
	}
);
