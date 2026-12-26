<?php
/**
 * Scheduled display: any block can be given a time it appears from and a time
 * it is shown until (block sidebar, "Scheduled display"). Times are in the
 * site's timezone and are checked when the page is built, so the change does
 * not wait for WP-Cron. Cron only tells page caches that the page changed.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

const OTV_WINDOW_ATTRIBUTES = array( 'otvShowFrom', 'otvShowUntil' );

/* Blocks rendered by the server refuse attributes they do not know. */
add_filter(
	'register_block_type_args',
	static function ( $args ) {
		foreach ( OTV_WINDOW_ATTRIBUTES as $name ) {
			$args['attributes']         = (array) ( $args['attributes'] ?? array() );
			$args['attributes'][ $name ] = array( 'type' => 'string' );
		}
		return $args;
	}
);

/* Timestamp of a "2026-01-31T08:00" attribute, 0 when empty or unreadable. */
function otv_window_time( $value ): int {
	if ( ! is_string( $value ) || '' === $value ) {
		return 0;
	}
	$date = date_create_immutable( $value, wp_timezone() );
	return $date ? $date->getTimestamp() : 0;
}

/* Whether a block with these attributes is shown at $now. */
function otv_window_open( array $attrs, int $now ): bool {
	$from  = otv_window_time( $attrs['otvShowFrom'] ?? '' );
	$until = otv_window_time( $attrs['otvShowUntil'] ?? '' );
	return ( ! $from || $now >= $from ) && ( ! $until || $now < $until );
}

add_filter(
	'pre_render_block',
	static function ( $html, $block ) {
		$attrs = (array) ( $block['attrs'] ?? array() );
		if ( ( empty( $attrs['otvShowFrom'] ) && empty( $attrs['otvShowUntil'] ) ) || otv_window_open( $attrs, time() ) ) {
			return $html;
		}
		/* Editors see it in the editor, whose previews come over the REST API. */
		if ( is_admin() || ( wp_is_serving_rest_request() && current_user_can( 'edit_posts' ) ) ) {
			return $html;
		}
		return '';
	},
	10,
	2
);

/* The times still to come in some blocks. */
function otv_window_boundaries( array $blocks, int $now ): array {
	$times = array();
	foreach ( $blocks as $block ) {
		foreach ( OTV_WINDOW_ATTRIBUTES as $name ) {
			$time = otv_window_time( $block['attrs'][ $name ] ?? '' );
			if ( $time > $now ) {
				$times[ $time ] = $time;
			}
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$times += otv_window_boundaries( $block['innerBlocks'], $now );
		}
	}
	return $times;
}

add_action(
	'save_post',
	static function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || ! str_contains( (string) $post->post_content, '"otvShow' ) ) {
			return;
		}
		foreach ( otv_window_boundaries( parse_blocks( $post->post_content ), time() ) as $time ) {
			if ( ! wp_next_scheduled( 'otv_show_window', array( (int) $post_id, $time ) ) ) {
				wp_schedule_single_event( $time, 'otv_show_window', array( (int) $post_id, $time ) );
			}
		}
	},
	10,
	2
);

/*
 * A block of this post has just appeared or gone. Announcing the post as
 * "published again" makes page cache plugins drop it (and the front page);
 * nothing in the database changes.
 */
add_action(
	'otv_show_window',
	static function ( $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}
		clean_post_cache( $post );
		wp_transition_post_status( 'publish', 'publish', $post );
		do_action( 'otv_show_window_changed', $post->ID );
	}
);
