<?php
/**
 * Reply form in the forum replies WP Discourse shows under an article, off by
 * default. A reply goes to the article's topic as the signed-in reader's own
 * forum account. Needs WP Discourse with comments shown ("display-comments"),
 * WordPress as the DiscourseConnect provider (this site, or the main site of
 * its network for the same forum) and an API key for all users.
 * "Reply" under a comment puts a short quote of it in the box.
 *
 * The browser sends the text to a REST route (cookie and nonce, signed-in
 * readers only). The forum account is found by the WordPress id, never by
 * anything the browser sends, and the post is made with WP Discourse's API
 * credentials in that account's name, so the forum's own rules apply (trust
 * level, rate limits, approval queue, silencing). The key never reaches the page.
 *
 * Also here, with its own setting: the featured image on top of new topics.
 *
 * Texts: filter `otv_discourse_reply_strings`. Limits: filters
 * `otv_discourse_reply_min_interval` (seconds, default 20) and
 * `otv_discourse_reply_hourly_limit` (default 30).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

final class OTV_Forum_Reply {

	const REST_NS = 'otv-discourse/v1';
	const MAX_LEN = 32000; // Discourse's default max_post_length.

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 25 );
		add_filter( 'discourse_comment_html', array( __CLASS__, 'comment_html' ) );
	}

	/** On in the theme settings, and no older plugin of the same form is active. */
	public static function on(): bool {
		return get_option( 'otv_forum_reply' ) && ! class_exists( 'OTV_Discourse_Reply', false );
	}

	/** The site that signs readers into the forum: this one, the network's main one, or 0. */
	private static function sso_site( array $options ): int {
		if ( ! empty( $options['enable-sso'] ) ) {
			return get_current_blog_id();
		}
		if ( ! is_multisite() || is_main_site() || empty( $options['url'] ) ) {
			return 0;
		}
		$main     = get_main_site_id();
		$provider = (array) get_blog_option( $main, 'discourse_sso_provider', array() );
		$connect  = (array) get_blog_option( $main, 'discourse_connect', array() );
		$same     = untrailingslashit( (string) ( $connect['url'] ?? '' ) ) === untrailingslashit( (string) $options['url'] );
		return $same && ! empty( $provider['enable-sso'] ) ? $main : 0;
	}

	private static function utils() {
		return class_exists( '\WPDiscourse\Utilities\Utilities' ) ? '\WPDiscourse\Utilities\Utilities' : null;
	}

	/** Topic id when replies from WordPress are possible for this post, else 0. */
	private static function topic_for( $post_id ) {
		$utils = self::utils();
		if ( ! $utils || ! $post_id ) {
			return 0;
		}
		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return 0;
		}
		$o = $utils::get_options();
		if ( empty( $o['enable-discourse-comments'] ) || ! self::sso_site( $o ) || ( $o['comment-type'] ?? '' ) !== 'display-comments' ) {
			return 0;
		}
		return (int) get_post_meta( $post_id, 'discourse_topic_id', true );
	}

	public static function strings() {
		return apply_filters(
			'otv_discourse_reply_strings',
			array(
				'heading'     => __( 'Write a comment', 'omniatv-theme' ),
				'placeholder' => __( 'Your comment…', 'omniatv-theme' ),
				'hint'        => __( 'Posted to the forum under your account. Markdown is supported.', 'omniatv-theme' ),
				'submit'      => __( 'Post comment', 'omniatv-theme' ),
				'sending'     => __( 'Sending…', 'omniatv-theme' ),
				'cancel'      => __( 'Cancel', 'omniatv-theme' ),
				'reply'       => __( 'Reply', 'omniatv-theme' ),
				/* translators: %s: a person's name. */
				'replying_to' => __( 'Replying to %s', 'omniatv-theme' ),
				'login'       => __( 'Sign in to comment', 'omniatv-theme' ),
				'posted'      => __( 'Your comment was posted.', 'omniatv-theme' ),
				'view'        => __( 'See it in the forum', 'omniatv-theme' ),
				'queued'      => __( 'Your comment will appear once the moderators approve it.', 'omniatv-theme' ),
				'error'       => __( 'The comment was not sent. Please try again in a while.', 'omniatv-theme' ),
				'too_fast'    => __( 'Please wait a little before sending another comment.', 'omniatv-theme' ),
				'no_account'  => __( 'Your forum account was not found. Sign in there once and try again.', 'omniatv-theme' ),
			)
		);
	}

	/** Lets the script find each comment's post number. */
	public static function comment_html( $html ) {
		return self::on() ? preg_replace( '/<article class="comment-body"/', '<article class="comment-body" data-otv-dr="{comment_url}"', $html, 1 ) : $html;
	}

	public static function assets() {
		if ( ! self::on() || ! is_singular() ) {
			return;
		}
		$post_id  = get_queried_object_id();
		$topic_id = self::topic_for( $post_id );
		if ( ! $topic_id ) {
			return;
		}
		$config = array(
			'post'  => $post_id,
			'topic' => $topic_id,
			'login' => is_user_logged_in() ? '' : wp_login_url( get_permalink( $post_id ) . '#wpdc-comments' ),
			'max'   => self::MAX_LEN,
			's'     => self::strings(),
		);
		if ( is_user_logged_in() ) {
			$config['api']   = rest_url( self::REST_NS . '/reply' );
			$config['nonce'] = wp_create_nonce( 'wp_rest' );
		}
		wp_enqueue_script( 'omniatv-forum-reply', OTV_URI . '/assets/js/forum-reply.js', array(), otv_asset_version( 'assets/js/forum-reply.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'omniatv-forum-reply', 'window.otvDR=' . wp_json_encode( $config ) . ';', 'before' );
		wp_enqueue_style( 'omniatv-forum-reply', OTV_URI . '/assets/css/forum-reply.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/forum-reply.css' ) );
	}

	public static function routes() {
		if ( ! self::on() ) {
			return;
		}
		register_rest_route(
			self::REST_NS,
			'/reply',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'is_user_logged_in',
				'callback'            => array( __CLASS__, 'reply' ),
				'args'                => array(
					'post_id'  => array(
						'type'     => 'integer',
						'required' => true,
					),
					'raw'      => array(
						'type'     => 'string',
						'required' => true,
					),
					'reply_to' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
			)
		);
	}

	private static function fail( $code, $message, $status ) {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/** The reader's Discourse username, found by their WordPress id; creates the account if needed. */
	private static function discourse_username( WP_User $user ) {
		$utils = self::utils();
		$found = $utils::get_discourse_user( $user->ID );
		if ( is_wp_error( $found ) || empty( $found->username ) ) {
			// The account is created by the site that signs readers into the forum.
			$site = self::sso_site( (array) $utils::get_options() );
			if ( ! $site ) {
				return '';
			}
			$switch = get_current_blog_id() !== $site;
			if ( $switch ) {
				switch_to_blog( $site );
			}
			try {
				$synced = $utils::sync_sso_record( $utils::get_sso_params( $user ) );
			} finally {
				if ( $switch ) {
					restore_current_blog();
				}
			}
			if ( is_wp_error( $synced ) ) {
				return '';
			}
			$found = $utils::get_discourse_user( $user->ID );
		}
		return ( ! is_wp_error( $found ) && ! empty( $found->username ) && empty( $found->suspended_till ) ) ? (string) $found->username : '';
	}

	public static function reply( WP_REST_Request $request ) {
		$s        = self::strings();
		$post_id  = (int) $request['post_id'];
		$topic_id = self::topic_for( $post_id );
		if ( ! $topic_id ) {
			return self::fail( 'otv_dr_no_topic', $s['error'], 404 );
		}

		$raw = trim( str_replace( "\0", '', (string) $request['raw'] ) );
		if ( '' === $raw || mb_strlen( $raw ) > self::MAX_LEN ) {
			return self::fail( 'otv_dr_length', $s['error'], 400 );
		}

		$user    = wp_get_current_user();
		$now     = time();
		$last    = (int) get_user_meta( $user->ID, 'otv_dr_last', true );
		$hour    = get_user_meta( $user->ID, 'otv_dr_hour', true );
		$hour    = is_array( $hour ) && ( $hour['start'] ?? 0 ) > $now - HOUR_IN_SECONDS ? $hour : array(
			'start' => $now,
			'n'     => 0,
		);
		$min_gap = (int) apply_filters( 'otv_discourse_reply_min_interval', 20 );
		$limit   = (int) apply_filters( 'otv_discourse_reply_hourly_limit', 30 );
		if ( $now - $last < $min_gap || $hour['n'] >= $limit ) {
			return self::fail( 'otv_dr_rate', $s['too_fast'], 429 );
		}

		$username = self::discourse_username( $user );
		if ( '' === $username ) {
			return self::fail( 'otv_dr_no_account', $s['no_account'], 403 );
		}

		update_user_meta( $user->ID, 'otv_dr_last', $now );
		++$hour['n'];
		update_user_meta( $user->ID, 'otv_dr_hour', $hour );

		$body = array(
			'topic_id' => $topic_id,
			'raw'      => $raw,
		);
		if ( $request['reply_to'] > 1 ) {
			$body['reply_to_post_number'] = (int) $request['reply_to'];
		}
		$utils    = self::utils();
		$response = $utils::discourse_request(
			'/posts.json',
			array(
				'method'       => 'POST',
				'body'         => $body,
				'api_username' => $username,
				'raw'          => true,
			)
		);
		if ( is_wp_error( $response ) ) {
			return self::fail( 'otv_dr_http', $s['error'], 502 );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code > 299 || ! is_array( $data ) ) {
			// Discourse explains refusals (too short, closed topic, limits, silenced) in the reader's terms: pass that on.
			$message = is_array( $data ) && ! empty( $data['errors'] ) ? implode( ' ', array_map( 'wp_strip_all_tags', (array) $data['errors'] ) ) : $s['error'];
			return self::fail( 'otv_dr_refused', $message, 429 === $code ? 429 : 422 );
		}

		if ( 'enqueued' === ( $data['action'] ?? '' ) ) {
			return rest_ensure_response( array( 'status' => 'queued' ) );
		}

		$options = $utils::get_options();
		$url     = untrailingslashit( $options['url'] ) . '/p/' . (int) ( $data['id'] ?? 0 );
		$html    = $utils::get_discourse_comments( $post_id, true, true );

		return rest_ensure_response(
			array(
				'status' => 'posted',
				'url'    => esc_url_raw( otv_forum_link_lang() ? add_query_arg( 'tl', otv_forum_link_lang(), $url ) : $url ),
				'html'   => wp_kses_post( $html ),
			)
		);
	}
}

OTV_Forum_Reply::init();

/*
 * Topics published from WordPress start with the post's featured image (when
 * the publish format has no {featuredimage} of its own).
 */
add_filter(
	'discourse_publish_format_html',
	static function ( $html, $post_id ) {
		if ( ! get_option( 'otv_forum_topic_image' ) || ! has_post_thumbnail( $post_id ) || false !== strpos( (string) $html, '{featuredimage}' ) ) {
			return $html;
		}
		return str_replace( '{excerpt}', "\n\n{featuredimage}\n\n{excerpt}", (string) $html );
	},
	10,
	2
);
