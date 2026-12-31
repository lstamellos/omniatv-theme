<?php
/**
 * One forum for the sites of a network in different languages (WP Discourse):
 * new topics carry the language of their site, and a site in another language
 * than the main one links to the forum with that language (?tl=xx, which the
 * forum honours with its "set locale from param" setting).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** A WordPress locale as Discourse writes it: "en_US" is "en", "pt_BR" stays. */
function otv_forum_lang_code( string $locale ): string {
	if ( in_array( $locale, array( 'en_GB', 'pt_BR', 'zh_CN', 'zh_TW' ), true ) ) {
		return $locale;
	}
	$code = strtolower( (string) strtok( $locale, '_' ) );
	return '' === $code ? 'en' : $code;
}

/** The language forum links of this site ask for, or '' on the main site's language. */
function otv_forum_link_lang(): string {
	if ( ! is_multisite() || is_main_site() ) {
		return '';
	}
	$own  = otv_forum_lang_code( (string) get_locale() );
	$main = otv_forum_lang_code( (string) get_blog_option( get_main_site_id(), 'WPLANG', '' ) );
	return $own === $main ? '' : $own;
}

/** WP Discourse template placeholders used as addresses, with the language added. */
function otv_forum_lang_template( string $html, string $lang ): string {
	if ( '' === $lang ) {
		return $html;
	}
	return str_replace(
		array( 'href="{topic_url}"', 'href="{comment_url}"' ),
		array( 'href="{topic_url}?tl=' . $lang . '"', 'href="{comment_url}?tl=' . $lang . '"' ),
		$html
	);
}

/* After the theme's and other templates (priority 20). */
foreach ( array( 'discourse_comment_html', 'discourse_replies_html', 'discourse_no_replies_html' ) as $otv_forum_template ) {
	add_filter(
		$otv_forum_template,
		static function ( $html ) {
			return otv_forum_lang_template( (string) $html, otv_forum_link_lang() );
		},
		20
	);
}
unset( $otv_forum_template );

/* "Start the discussion" when the replies are not shown under the article. */
add_filter(
	'wpdc_join_discussion_link_html',
	static function ( $html ) {
		$lang = otv_forum_link_lang();
		if ( '' === $lang ) {
			return $html;
		}
		return preg_replace_callback(
			'~href="([^"]+)"~',
			static fn( $m ) => 'href="' . esc_url( add_query_arg( 'tl', $lang, html_entity_decode( $m[1] ) ) ) . '"',
			(string) $html,
			1
		);
	},
	20
);

/* New topics are marked with the site's language, for the forum's translations. */
add_filter(
	'wpdc_publish_body',
	static function ( $body, $type = '' ) {
		if ( 'create_post' === $type && is_array( $body ) ) {
			$body['locale'] = otv_forum_lang_code( (string) get_locale() );
		}
		return $body;
	},
	20,
	2
);
