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
		return absint( $_GET['post_id'] ); // Editor preview (ServerSideRender).
	}
	return (int) get_the_ID();
}

/**
 * Linked author names, aware of multi-author plugins
 * (Molongui Authorship, Co-Authors Plus).
 */
function otv_author_links( int $post_id, bool $linked = true ): string {
	$html = '';
	if ( function_exists( 'molongui_get_the_author_posts_link' ) ) {
		$html = $linked ? molongui_get_the_author_posts_link( $post_id, ', ', ' ' . __( 'and', 'omniatv-theme' ) . ' ' ) : molongui_get_the_author( $post_id, ', ', ' ' . __( 'and', 'omniatv-theme' ) . ' ' );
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
