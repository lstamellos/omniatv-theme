<?php
/**
 * Classic menu by location. The off-canvas variant renders a toggle button
 * and a dialog panel (mobile navigation).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_location = (string) ( $attributes['location'] ?? 'primary' );
$otv_variant  = (string) ( $attributes['variant'] ?? 'horizontal' );

if ( ! has_nav_menu( $otv_location ) ) {
	if ( current_user_can( 'edit_theme_options' ) && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		echo '<p>' . esc_html__( 'Assign a menu to this location under Appearance > Menus.', 'omniatv-theme' ) . '</p>';
	}
	return;
}

$otv_menu = wp_nav_menu(
	array(
		'theme_location' => $otv_location,
		'container'      => false,
		'menu_class'     => 'otv-menu__list',
		'depth'          => (int) ( $attributes['depth'] ?? 0 ),
		'echo'           => false,
		'fallback_cb'    => false,
	)
);
if ( ! $otv_menu ) {
	return;
}
// Submenu indicator for items with children (horizontal menus).
if ( 'horizontal' === $otv_variant ) {
	$otv_menu = preg_replace( '/(<li[^>]*menu-item-has-children[^>]*>\s*<a[^>]*>)(.*?)(<\/a>)/s', '$1$2' . otv_icon( 'chevron-down', 'otv-menu__caret' ) . '$3', $otv_menu );
}

if ( 'offcanvas' === $otv_variant ) {
	$otv_id = wp_unique_id( 'otv-offcanvas-' );
	printf(
		'<div %1$s><button type="button" class="otv-offcanvas__open" aria-controls="%2$s" aria-expanded="false" aria-label="%3$s">%4$s</button><div class="otv-offcanvas__panel" id="%2$s" role="dialog" aria-modal="true" aria-label="%3$s" hidden><button type="button" class="otv-offcanvas__close" aria-label="%5$s">%6$s</button><nav aria-label="%3$s">%7$s</nav></div></div>',
		get_block_wrapper_attributes( array( 'class' => 'otv-menu otv-offcanvas' ) ), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_attr( $otv_id ),
		esc_attr__( 'Menu', 'omniatv-theme' ),
		otv_icon( 'menu' ), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_attr__( 'Close menu', 'omniatv-theme' ),
		otv_icon( 'x' ), // phpcs:ignore WordPress.Security.EscapeOutput
		$otv_menu // phpcs:ignore WordPress.Security.EscapeOutput
	);
	return;
}

$otv_locations = get_registered_nav_menus();
printf(
	'<nav %s aria-label="%s">%s</nav>',
	get_block_wrapper_attributes( array( 'class' => 'otv-menu otv-menu--' . sanitize_html_class( $otv_variant ) . ' otv-menu--' . sanitize_html_class( $otv_location ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_attr( $otv_locations[ $otv_location ] ?? $otv_location ),
	$otv_menu // phpcs:ignore WordPress.Security.EscapeOutput
);
