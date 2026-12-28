<?php
/**
 * Share buttons. Plain links, no third-party scripts. The buttons, labels and
 * positions come from Appearance → Theme settings unless this block sets its own.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_set      = otv_share_settings();
$otv_position = (string) ( $attributes['position'] ?? 'any' );
if ( in_array( $otv_position, array( 'top', 'bottom' ), true ) && ! in_array( $otv_position, $otv_set['positions'], true ) ) {
	return;
}

$otv_keys = trim( (string) ( $attributes['networks'] ?? '' ) );
$otv_keys = '' === $otv_keys ? $otv_set['networks'] : otv_share_keys( $otv_keys );
if ( ! $otv_keys ) {
	return;
}

$otv_post_id = otv_context_post_id( $block );
$otv_link    = (string) get_permalink( $otv_post_id );
$otv_name    = html_entity_decode( wp_strip_all_tags( get_the_title( $otv_post_id ) ), ENT_QUOTES );
$otv_url     = rawurlencode( $otv_link );
$otv_title   = rawurlencode( $otv_name );
$otv_both    = rawurlencode( $otv_name . ' ' . $otv_link );

$otv_hrefs = array(
	'email'    => "mailto:?subject={$otv_title}&body={$otv_url}",
	'bluesky'  => "https://bsky.app/intent/compose?text={$otv_both}",
	'facebook' => "https://www.facebook.com/sharer/sharer.php?u={$otv_url}",
	'x'        => "https://x.com/intent/post?url={$otv_url}&text={$otv_title}",
	'threads'  => "https://www.threads.net/intent/post?text={$otv_both}",
	'linkedin' => "https://www.linkedin.com/sharing/share-offsite/?url={$otv_url}",
	'telegram' => "https://t.me/share/url?url={$otv_url}&text={$otv_title}",
	'reddit'   => "https://www.reddit.com/submit?url={$otv_url}&title={$otv_title}",
	'viber'    => "viber://forward?text={$otv_both}",
	'whatsapp' => "https://api.whatsapp.com/send?text={$otv_both}",
);

$otv_show_label = array_key_exists( 'showLabel', $attributes ) ? ! empty( $attributes['showLabel'] ) : $otv_set['label'];
$otv_items      = '';
if ( $otv_show_label ) {
	$otv_items .= '<span class="otv-share__label">' . otv_icon( 'share' ) . '<span>' . esc_html__( 'Share', 'omniatv-theme' ) . '</span></span>';
}

$otv_services = otv_share_services();
foreach ( $otv_keys as $otv_key ) {
	list( $otv_label, $otv_ico ) = $otv_services[ $otv_key ];
	$otv_inner = '<span class="otv-share__ico">' . otv_icon( $otv_ico ) . '</span><span class="otv-share__txt">' . esc_html( $otv_label ) . '</span>';
	$otv_class = 'otv-share__btn otv-share__btn--' . $otv_key;

	if ( 'copy' === $otv_key ) {
		$otv_items .= sprintf( '<button type="button" class="%s" data-otv-copy="%s" data-copied="%s">%s</button>', esc_attr( $otv_class ), esc_attr( $otv_link ), esc_attr__( 'Copied', 'omniatv-theme' ), $otv_inner );
	} elseif ( 'native' === $otv_key ) {
		$otv_items .= sprintf( '<button type="button" class="%s" data-otv-native="%s" data-title="%s" hidden>%s</button>', esc_attr( $otv_class ), esc_attr( $otv_link ), esc_attr( $otv_name ), $otv_inner );
	} elseif ( 'qr' === $otv_key ) {
		$otv_qr     = array(
			'url'   => wp_get_shortlink( $otv_post_id ) ?: $otv_link, /* Shorter link, smaller code: easier to scan. */
			'title' => $otv_name,
			'file'  => sanitize_file_name( (string) get_post_field( 'post_name', $otv_post_id ) ) ?: 'qr',
			'i18n'  => array(
				'heading'  => __( 'Scan to open the article', 'omniatv-theme' ),
				'download' => __( 'Download', 'omniatv-theme' ),
				'close'    => __( 'Close', 'omniatv-theme' ),
			),
		);
		$otv_items .= sprintf( '<button type="button" class="%s" data-otv-qr="%s" aria-haspopup="dialog">%s</button>', esc_attr( $otv_class ), esc_attr( wp_json_encode( $otv_qr ) ), $otv_inner );
	} elseif ( 'fediverse' === $otv_key ) {
		$otv_fedi = array(
			'url'       => $otv_link,
			'title'     => $otv_name,
			'via'       => $otv_set['via'],
			'instances' => otv_share_domains( $otv_set['instances'] ),
			'i18n'      => array(
				'heading' => __( 'Share on the Fediverse', 'omniatv-theme' ),
				'label'   => __( 'Your instance', 'omniatv-theme' ),
				'help'    => __( 'Mastodon, Misskey, Friendica, Lemmy and other Fediverse services. Your instance is remembered on this device only.', 'omniatv-theme' ),
				'share'   => __( 'Share', 'omniatv-theme' ),
				'cancel'  => __( 'Cancel', 'omniatv-theme' ),
				'invalid' => __( 'Type an instance address, like mastodon.social', 'omniatv-theme' ),
			),
		);
		$otv_items .= sprintf( '<button type="button" class="%s" data-otv-fedi="%s" aria-haspopup="dialog">%s</button>', esc_attr( $otv_class ), esc_attr( wp_json_encode( $otv_fedi ) ), $otv_inner );
	} else {
		$otv_target = in_array( $otv_key, array( 'email', 'viber' ), true ) ? '' : ' target="_blank" rel="noopener nofollow"';
		$otv_items .= sprintf( '<a class="%s" href="%s"%s>%s</a>', esc_attr( $otv_class ), esc_attr( $otv_hrefs[ $otv_key ] ), $otv_target, $otv_inner );
	}
}

/* One row: the script moves the buttons that do not fit behind the (+) button. Without it the buttons simply wrap. */
$otv_more_id = wp_unique_id( 'otv-share-more-' );
$otv_items  .= sprintf(
	'<button type="button" class="otv-share__more" aria-expanded="false" aria-controls="%1$s" aria-label="%2$s" hidden>%3$s</button><div class="otv-share__panel" id="%1$s" hidden></div>',
	esc_attr( $otv_more_id ),
	esc_attr__( 'More share options', 'omniatv-theme' ),
	otv_icon( 'plus' )
);

wp_enqueue_script( 'omniatv-share', OTV_URI . '/assets/js/share.js', array(), otv_asset_version( 'assets/js/share.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
if ( in_array( 'qr', $otv_keys, true ) && ! wp_scripts()->get_data( 'omniatv-share', 'before' ) ) {
	wp_add_inline_script( 'omniatv-share', 'var otvQRFile=' . wp_json_encode( OTV_URI . '/assets/js/qr.js?ver=' . otv_asset_version( 'assets/js/qr.js' ) ) . ';', 'before' );
}

$otv_wrap = 'otv-share' . ( $otv_set['text'] ? '' : ' otv-share--icons' );
printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => $otv_wrap ) ), $otv_items ); // phpcs:ignore WordPress.Security.EscapeOutput
