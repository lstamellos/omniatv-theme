<?php
/**
 * Liveblog: a place and a look for the Liveblog plugin's live coverage.
 * Empty on posts without a liveblog, or without the plugin.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_post_id = otv_context_post_id( $block );
$otv_state   = otv_liveblog_state( $otv_post_id );

if ( '' === $otv_state ) {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { // Editor preview.
		printf( '<div %s><p>%s</p></div>', get_block_wrapper_attributes( array( 'class' => 'otv-lb otv-lb--placeholder' ) ), esc_html__( 'Liveblog: the live coverage appears here on posts with a liveblog.', 'omniatv-theme' ) );
	}
	return;
}

$otv_a    = $attributes;
$otv_text = static function ( string $key, string $fallback ) use ( $otv_a ): string {
	$value = (string) ( $otv_a[ $key ] ?? '' );
	return '' === $value ? $fallback : trim( $value ); // A single space hides it.
};

$otv_title   = $otv_text( 'title', __( 'Live updates', 'omniatv-theme' ) );
$otv_notice  = $otv_text( 'archiveNotice', __( 'This live coverage has ended', 'omniatv-theme' ) );
$otv_keys_h  = $otv_text( 'keyEventsTitle', __( 'Key points', 'omniatv-theme' ) );
$otv_key_lbl = $otv_text( 'keyLabel', __( 'Key point', 'omniatv-theme' ) );
$otv_per     = max( 1, min( 100, (int) ( $otv_a['entriesPerPage'] ?? 20 ) ) );
$otv_choice  = static function ( string $key, array $allowed ) use ( $otv_a ): string {
	return in_array( $otv_a[ $key ] ?? '', $allowed, true ) ? $otv_a[ $key ] : $allowed[0];
};

$otv_author = ! empty( $otv_a['showAuthor'] );
$otv_avatar = ! empty( $otv_a['showAvatar'] );
$otv_time   = ! empty( $otv_a['showTime'] );

$otv_classes = array_filter(
	array(
		'otv-lb',
		'otv-lb--' . $otv_state,
		'otv-lb--' . $otv_choice( 'metaLayout', array( 'inline', 'stacked' ) ),
		'otv-lb--time-' . $otv_choice( 'timeDisplay', array( 'exact', 'relative', 'both' ) ),
		'otv-lb--align-' . $otv_choice( 'metaAlign', array( 'left', 'center', 'right' ) ),
		'bottom' === ( $otv_a['metaPosition'] ?? '' ) ? 'otv-lb--meta-bottom' : '',
		'author_time' === ( $otv_a['metaOrder'] ?? '' ) ? 'otv-lb--author-first' : '',
		$otv_author ? '' : 'otv-lb--no-author',
		$otv_avatar ? '' : 'otv-lb--no-avatar',
		$otv_time ? '' : 'otv-lb--no-time',
		! empty( $otv_a['timeline'] ) ? 'otv-lb--timeline' : '',
		! empty( $otv_a['keyHighlight'] ) ? 'otv-lb--key-highlight' : '',
		'' !== $otv_key_lbl ? 'otv-lb--key-label' : '',
		/* The plugin's per-post key point layout: "list" leaves out the times. */
		'list' === get_post_meta( $otv_post_id, '_liveblog_key_entry_template', true ) ? 'otv-lb--keys-list' : '',
	)
);

$otv_vars = array();
foreach ( array( 'titleColor' => '--otv-lb-title', 'accentColor' => '--otv-lb-accent', 'highlightColor' => '--otv-lb-highlight' ) as $otv_key => $otv_var ) {
	$otv_color = otv_liveblog_color( (string) ( $otv_a[ $otv_key ] ?? '' ) );
	if ( '' !== $otv_color ) {
		$otv_vars[] = $otv_var . ':' . $otv_color;
	}
}
$otv_vars[] = '--otv-lb-radius:' . max( 0, min( 40, (int) ( $otv_a['radius'] ?? 15 ) ) ) . 'px';
foreach ( array( 'separator' => '--otv-lb-sep', 'timePrefix' => '--otv-lb-time-prefix', 'authorPrefix' => '--otv-lb-author-prefix' ) as $otv_key => $otv_var ) {
	$otv_value = trim( (string) ( $otv_a[ $otv_key ] ?? '' ) );
	if ( '' !== $otv_value ) {
		$otv_vars[] = $otv_var . ':' . otv_liveblog_css_text( $otv_value );
	}
}
if ( '' !== $otv_key_lbl ) {
	$otv_vars[] = '--otv-lb-key-label:' . otv_liveblog_css_text( $otv_key_lbl );
}

wp_enqueue_style( 'omniatv-liveblog', OTV_URI . '/blocks/liveblog/style.css', array(), otv_asset_version( 'blocks/liveblog/style.css' ) );

otv_liveblog_attach_script();

$otv_out = '';
if ( '' !== $otv_title ) {
	$otv_out .= '<h2 class="otv-lb__title"><span class="otv-lb__dot" aria-hidden="true"></span>' . esc_html( $otv_title ) . '</h2>';
}

$otv_slot = '';
if ( otv_liveblog_can_manage( $otv_post_id ) ) {
	$otv_live   = 'enable' === $otv_state;
	$otv_manage = array(
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'key'     => WPCOM_Liveblog::NONCE_KEY,
		'nonce'   => wp_create_nonce( WPCOM_Liveblog::NONCE_ACTION ),
		'post'    => $otv_post_id,
		'state'   => $otv_live ? 'archive' : 'enable',
		'confirm' => $otv_live ? __( 'End this live coverage? Readers will no longer get new entries.', 'omniatv-theme' ) : '',
		'working' => __( 'Updating…', 'omniatv-theme' ),
		'error'   => __( 'The liveblog could not be updated. Please try again.', 'omniatv-theme' ),
	);
	$otv_slot  .= sprintf(
		'<div class="otv-lb__manage" data-otv-lb-manage="%s"><span class="otv-lb__status">%s</span><button type="button" class="otv-lb__btn">%s</button><span class="otv-lb__feedback" role="status" aria-live="polite"></span></div>',
		esc_attr( wp_json_encode( $otv_manage ) ),
		esc_html( $otv_live ? __( 'This liveblog is live.', 'omniatv-theme' ) : __( 'This liveblog has ended.', 'omniatv-theme' ) ),
		esc_html( $otv_live ? __( 'Archive', 'omniatv-theme' ) : __( 'Reopen', 'omniatv-theme' ) )
	);
}
if ( 'archive' === $otv_state && '' !== $otv_notice ) {
	$otv_slot .= '<p class="otv-lb__notice">' . esc_html( $otv_notice ) . '</p>';
}

/* The plugin fills a single key point list per page. */
if ( ! empty( $otv_a['keyEvents'] ) && ! did_action( 'otv_liveblog_keys' ) ) {
	do_action( 'otv_liveblog_keys' );
	$otv_slot .= '<section class="otv-lb__keys liveblog-key-events"><div id="liveblog-key-events" data-title="' . esc_attr( $otv_keys_h ) . '"></div></section>';
}

$otv_out .= sprintf(
	'<div class="otv-lb__slot" data-otv-lb-key="%s" data-otv-lb="%s">%s</div>',
	esc_attr( otv_liveblog_key() ),
	esc_attr( wp_json_encode( array( 'post' => $otv_post_id, 'perPage' => $otv_per ) ) ),
	$otv_slot
);

printf(
	'<div %s>%s</div>',
	get_block_wrapper_attributes( array( 'class' => implode( ' ', $otv_classes ), 'style' => implode( ';', $otv_vars ) ) ),
	$otv_out // phpcs:ignore WordPress.Security.EscapeOutput
);
