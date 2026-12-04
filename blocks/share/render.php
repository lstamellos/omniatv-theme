<?php
/**
 * Share buttons. Plain links, no third-party scripts.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_post_id = otv_context_post_id( $block );
$otv_url     = rawurlencode( (string) get_permalink( $otv_post_id ) );
$otv_title   = rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title( $otv_post_id ) ), ENT_QUOTES ) );

$otv_networks = array(
	'copy'     => array( __( 'Copy URL', 'omniatv-theme' ), 'link', '#' ),
	'email'    => array( __( 'Email', 'omniatv-theme' ), 'mail', "mailto:?subject={$otv_title}&body={$otv_url}" ),
	'facebook' => array( 'Facebook', 'facebook', "https://www.facebook.com/sharer/sharer.php?u={$otv_url}" ),
	'x'        => array( 'X', 'x-twitter', "https://x.com/intent/post?url={$otv_url}&text={$otv_title}" ),
	'telegram' => array( 'Telegram', 'telegram', "https://t.me/share/url?url={$otv_url}&text={$otv_title}" ),
	'reddit'   => array( 'Reddit', 'reddit', "https://www.reddit.com/submit?url={$otv_url}&title={$otv_title}" ),
	'viber'    => array( 'Viber', 'viber', "viber://forward?text={$otv_title}%20{$otv_url}" ),
	'whatsapp' => array( 'WhatsApp', 'whatsapp', "https://api.whatsapp.com/send?text={$otv_title}%20{$otv_url}" ),
	'mastodon' => array( 'Mastodon', 'mastodon', "https://mastodonshare.com/?text={$otv_title}&url={$otv_url}" ),
	'bluesky'  => array( 'Bluesky', 'bluesky', "https://bsky.app/intent/compose?text={$otv_title}%20{$otv_url}" ),
);

$otv_items = '';
if ( ! empty( $attributes['showLabel'] ) ) {
	$otv_items .= '<span class="otv-share__label">' . otv_icon( 'share' ) . '<span>' . esc_html__( 'Share', 'omniatv-theme' ) . '</span></span>';
}
foreach ( array_map( 'trim', explode( ',', (string) $attributes['networks'] ) ) as $otv_key ) {
	if ( ! isset( $otv_networks[ $otv_key ] ) ) {
		continue;
	}
	list( $otv_label, $otv_ico, $otv_href ) = $otv_networks[ $otv_key ];
	$otv_extra = 'copy' === $otv_key
		? ' data-otv-copy="' . esc_attr( get_permalink( $otv_post_id ) ) . '" data-copied="' . esc_attr__( 'Copied', 'omniatv-theme' ) . '"'
		: ( in_array( $otv_key, array( 'email', 'viber' ), true ) ? '' : ' target="_blank" rel="noopener nofollow"' );
	$otv_items .= sprintf(
		'<a class="otv-share__btn otv-share__btn--%1$s" href="%2$s"%3$s><span class="otv-share__ico">%4$s</span><span class="otv-share__txt">%5$s</span></a>',
		esc_attr( $otv_key ),
		esc_attr( $otv_href ),
		$otv_extra,
		otv_icon( $otv_ico ),
		esc_html( $otv_label )
	);
}

printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'otv-share' ) ), $otv_items ); // phpcs:ignore WordPress.Security.EscapeOutput
