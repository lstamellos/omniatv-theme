<?php
/**
 * Account: login button or user dropdown.
 *
 * The login URL is WordPress' own (wp_login_url), so SSO plugins that filter
 * login_url take over transparently. Override with the otv_account_login_url
 * filter.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_wrapper = get_block_wrapper_attributes( array( 'class' => 'otv-account' ) );

if ( ! is_user_logged_in() ) {
	/* The page being viewed. Not home_url( path ): on a site in a subfolder (/en/) the path already has it. */
	$otv_current = otv_url_origin( home_url( '/' ) ) . ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$otv_login   = (string) apply_filters( 'otv_account_login_url', wp_login_url( $otv_current ), $otv_current );
	$otv_label   = '' !== ( $attributes['label'] ?? '' ) ? $attributes['label'] : __( 'Sign in / Register', 'omniatv-theme' );
	printf(
		'<div %s><a class="otv-account__login" href="%s" rel="nofollow">%s<span>%s</span></a></div>',
		$otv_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput
		esc_url( $otv_login ),
		otv_icon( 'user' ), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( $otv_label )
	);
	return;
}

$otv_user  = wp_get_current_user();
$otv_links = '';
if ( has_nav_menu( 'account' ) ) {
	$otv_links = (string) wp_nav_menu(
		array(
			'theme_location' => 'account',
			'container'      => false,
			'menu_class'     => 'otv-account__list',
			'depth'          => 1,
			'echo'           => false,
			'fallback_cb'    => false,
		)
	);
} else {
	$otv_profile = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : get_edit_profile_url();
	$otv_links   = '<ul class="otv-account__list"><li><a href="' . esc_url( $otv_profile ) . '">' . otv_icon( 'user', 'otv-account__icon' ) . '<span>' . esc_html__( 'My account', 'omniatv-theme' ) . '</span></a></li></ul>';
}
$otv_links = otv_cart_menu_link( $otv_links );
/* Community services (forum, video platform) of the site, when known. */
$otv_services = '';
foreach ( otv_account_service_links() as $otv_service ) {
	$otv_badge = '';
	if ( '' !== $otv_service['key'] ) {
		$otv_badge = ' data-otv-badge="' . esc_attr( $otv_service['key'] ) . '"';
		otv_badges_enqueue();
	}
	if ( false !== strpos( $otv_links, 'href="' . esc_url( $otv_service['url'] ) . '"' ) ) {
		// Already in the Account menu: the unread count goes on that link.
		$otv_href  = 'href="' . esc_url( $otv_service['url'] ) . '"';
		$otv_links = str_replace( $otv_href, $otv_href . $otv_badge, $otv_links );
		// The menu item gets the service icon too (menu items have none of their own).
		$otv_menu_icon = '' !== $otv_service['icon']
			? '<img class="otv-account__icon" src="' . esc_url( $otv_service['icon'] ) . '" width="18" height="18" alt="" loading="lazy" decoding="async">'
			: otv_icon( $otv_service['fallback'], 'otv-account__icon' );
		$otv_links     = (string) preg_replace_callback(
			'~(<a\b[^>]*' . preg_quote( $otv_href, '~' ) . '[^>]*>)(.*?)(</a>)~s',
			static fn( $m ) => $m[1] . $otv_menu_icon . '<span>' . $m[2] . '</span>' . $m[3],
			$otv_links,
			1
		);
		continue;
	}
	$otv_icon = '' !== $otv_service['icon']
		? '<img class="otv-account__icon" src="' . esc_url( $otv_service['icon'] ) . '" width="18" height="18" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">'
		: otv_icon( $otv_service['fallback'], 'otv-account__icon' );
	$otv_services .= '<li><a href="' . esc_url( $otv_service['url'] ) . '" rel="noopener"' . $otv_badge . '>' . $otv_icon . '<span>' . esc_html( $otv_service['label'] ) . '</span></a></li>';
}
if ( '' !== $otv_services ) {
	$otv_links .= '<ul class="otv-account__services">' . $otv_services . '</ul>';
}
$otv_links .= '<a class="otv-account__logout" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . otv_icon( 'log-out', 'otv-account__icon' ) . '<span>' . esc_html__( 'Sign out', 'omniatv-theme' ) . '</span></a>';

printf(
	'<div %1$s><details class="otv-account__menu"><summary>%2$s<span class="otv-account__name">%3$s</span>%4$s</summary><nav class="otv-account__links" aria-label="%5$s">%6$s</nav></details></div>',
	$otv_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput
	get_avatar( $otv_user->ID, 26 ),
	esc_html( otv_localized_name( $otv_user->display_name, $otv_user->ID ) ),
	otv_icon( 'chevron-down' ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_attr__( 'Account', 'omniatv-theme' ),
	$otv_links // phpcs:ignore WordPress.Security.EscapeOutput
);
