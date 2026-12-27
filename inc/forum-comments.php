<?php
/**
 * Forum replies shown under an article (WP Discourse), in the site's own style,
 * off by default: each reply with a round picture, the person's full name (the
 * username when the forum has none) and a date linking to the reply there.
 * Only WP Discourse's template filters and a small stylesheet; no requests.
 *
 * @link https://meta.discourse.org/t/wp-discourse-template-customization/50754
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

function otv_forum_comments_on(): bool {
	return (bool) get_option( 'otv_forum_comments' );
}

/*
 * One reply. Both names are printed and the stylesheet shows the username only
 * when the name is empty. `<article class="comment-body"` stays as WP Discourse
 * writes it, for scripts that look for it.
 */
add_filter(
	'discourse_comment_html',
	static function ( $html ) {
		if ( ! otv_forum_comments_on() ) {
			return $html;
		}
		return '<li class="comment otv-fc">
<article class="comment-body">
<footer class="comment-meta">
<div class="comment-author vcard">
<img alt="" src="{avatar_url}" class="avatar photo" width="44" height="44" loading="lazy">
<b class="fn"><a href="{comment_url}" rel="external">{fullname}</a></b><b class="otv-fc__user"><a href="{comment_url}" rel="external">{username}</a></b>
</div>
<div class="comment-metadata"><a href="{comment_url}" rel="external"><time>{comment_created_at}</time></a></div>
</footer>
<div class="comment-content">{comment_body}</div>
</article>
</li>';
	},
	5
);

/* The people in the topic: the username shows when pointing at a picture. */
add_filter(
	'discourse_participant_html',
	static function ( $html ) {
		if ( ! otv_forum_comments_on() ) {
			return $html;
		}
		return '<img alt="{username}" title="{username}" src="{avatar_url}" class="avatar photo otv-fc__who" width="32" height="32" loading="lazy">';
	},
	5
);

/* Pictures sharp on high-density screens. */
add_filter(
	'discourse_post_avatar_template_size',
	static fn( $size ) => otv_forum_comments_on() ? max( 96, (int) $size ) : $size
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( otv_forum_comments_on() && is_singular() && get_post_meta( (int) get_queried_object_id(), 'discourse_topic_id', true ) ) {
			wp_enqueue_style( 'omniatv-forum-comments', OTV_URI . '/assets/css/forum-comments.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/forum-comments.css' ) );
		}
	},
	30
);
