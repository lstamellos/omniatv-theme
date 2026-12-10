<?php
/**
 * Author profile: picture, name and biography of the author whose archive is shown.
 *
 * Reads the queried author, never the post in the loop: on an author archive
 * the global post is the first listed article, which may have several authors.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_profile = otv_queried_author_profile( (int) ( $attributes['avatarSize'] ?? 144 ) );
if ( ! $otv_profile ) {
	return;
}

$otv_out = '';
if ( ! empty( $attributes['showAvatar'] ) && '' !== $otv_profile['avatar'] ) {
	$otv_out .= '<div class="otv-author-profile__avatar">' . $otv_profile['avatar'] . '</div>';
}
$otv_body = '<h1 class="otv-author-profile__name">' . esc_html( $otv_profile['name'] ) . '</h1>';
if ( ! empty( $attributes['showBio'] ) && '' !== $otv_profile['bio'] ) {
	$otv_body .= '<div class="otv-author-profile__bio">' . wp_kses_post( wpautop( $otv_profile['bio'] ) ) . '</div>';
}
$otv_out .= '<div class="otv-author-profile__body">' . $otv_body . '</div>';

printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-author-profile' ) ), $otv_out ); // phpcs:ignore WordPress.Security.EscapeOutput
