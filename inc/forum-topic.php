<?php
/**
 * The whole article in its Discourse topic (WP Discourse), off by default:
 * the original linked first and last, the featured video or image, the first
 * part of the text and the rest behind a fold.
 *
 * Only the text of the topic's first post changes, through WP Discourse's own
 * publish format filter. Login, comments and the plugin's settings stay as
 * they are.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Characters of text shown before the fold, when the article has no "More" block. */
const OTV_FORUM_VISIBLE = 1500;
/** A shorter rest than this is not worth folding. */
const OTV_FORUM_MIN_FOLD = 500;
/** Longest topic text; Discourse refuses posts over 32000 characters by default. */
const OTV_FORUM_MAX = 30000;

/**
 * Post ids in a list of ids or article addresses, one per line.
 *
 * @return int[]
 */
function otv_forum_ids( string $list ): array {
	$ids = array();
	foreach ( preg_split( '/[\s,]+/', $list, -1, PREG_SPLIT_NO_EMPTY ) as $entry ) {
		if ( ctype_digit( $entry ) ) {
			$ids[] = (int) $entry;
		} else {
			$id = function_exists( 'url_to_postid' ) ? (int) url_to_postid( $entry ) : 0;
			// Addresses that carry the id, when WordPress cannot resolve them.
			if ( ! $id && preg_match( '~(?:[?&]p=|/)(\d{6,}|(?<=p=)\d+)(?=[/&]|$)~', $entry, $m ) ) {
				$id = (int) $m[1];
			}
			$ids[] = $id;
		}
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/** Text as it can stand inside an HTML block of the forum. */
function otv_forum_text( string $text ): string {
	return htmlspecialchars( $text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

/** An absolute web or mail address, safe in an attribute, or ''. */
function otv_forum_url( string $url ): string {
	$url = trim( $url );
	if ( 0 === strpos( $url, '//' ) ) {
		$url = 'https:' . $url;
	}
	if ( ! preg_match( '~^(https?://|mailto:)~i', $url ) ) {
		return '';
	}
	return str_replace( array( ' ', '"', '<', '>' ), array( '%20', '%22', '%3C', '%3E' ), $url );
}

/** The page of a player address: a line with it becomes a player in the forum. */
function otv_forum_watch_url( string $url ): string {
	if ( 0 === strpos( $url, '//' ) ) {
		$url = 'https:' . $url;
	}
	if ( preg_match( '~^https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{6,})~', $url, $m ) ) {
		return 'https://www.youtube.com/watch?v=' . $m[1];
	}
	if ( preg_match( '~^(https?://[^/]+)/videos/embed/([A-Za-z0-9_-]{6,})~', $url, $m ) ) {
		return $m[1] . '/w/' . $m[2];
	}
	return otv_forum_url( $url );
}

/** One node as plain forum HTML: known tags only, on one line. */
function otv_forum_inline( DOMNode $node ): string {
	if ( XML_TEXT_NODE === $node->nodeType || XML_CDATA_SECTION_NODE === $node->nodeType ) {
		return otv_forum_text( (string) preg_replace( '/\s+/u', ' ', $node->textContent ) );
	}
	if ( ! $node instanceof DOMElement ) {
		return '';
	}
	$tag = strtolower( $node->tagName );
	if ( in_array( $tag, array( 'script', 'style', 'noscript', 'form', 'button', 'input', 'select', 'textarea', 'svg', 'nav' ), true ) ) {
		return '';
	}
	if ( 'br' === $tag ) {
		return '<br>';
	}
	if ( 'img' === $tag ) {
		$src = otv_forum_url( $node->getAttribute( 'src' ) );
		return $src ? '<img src="' . $src . '" alt="' . str_replace( '"', '&quot;', otv_forum_text( $node->getAttribute( 'alt' ) ) ) . '">' : '';
	}
	if ( 'iframe' === $tag ) {
		$url = otv_forum_watch_url( $node->getAttribute( 'src' ) );
		return $url ? '<a href="' . $url . '">' . otv_forum_text( $url ) . '</a>' : '';
	}
	if ( 'pre' === $tag ) {
		// A blank line would end the HTML block, so line breaks are written as entities.
		return '<pre><code>' . str_replace( array( "\r", "\n" ), array( '', '&#10;' ), otv_forum_text( $node->textContent ) ) . '</code></pre>';
	}

	$inner = '';
	foreach ( $node->childNodes as $child ) {
		$inner .= otv_forum_inline( $child );
	}
	if ( 'a' === $tag ) {
		$href = otv_forum_url( $node->getAttribute( 'href' ) );
		return $href && '' !== trim( $inner ) ? '<a href="' . $href . '">' . $inner . '</a>' : $inner;
	}
	$keep = array( 'strong', 'b', 'em', 'i', 'u', 's', 'sup', 'sub', 'code', 'p', 'ul', 'ol', 'li', 'blockquote', 'h2', 'h3', 'h4', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'cite' );
	if ( in_array( $tag, $keep, true ) ) {
		$inner = in_array( $tag, array( 'p', 'li', 'h2', 'h3', 'h4', 'th', 'td' ), true ) ? trim( $inner ) : $inner;
		return '' === trim( $inner ) && ! in_array( $tag, array( 'td', 'th' ), true ) ? '' : "<$tag>$inner</$tag>";
	}
	// Anything else is unwrapped; block containers keep their words apart.
	return in_array( $tag, array( 'div', 'section', 'figure', 'figcaption' ), true ) ? ' ' . $inner . ' ' : $inner;
}

/**
 * The article's HTML as a list of blocks.
 *
 * Each block: array{out:string, chars:int}, or array{url:string, chars:int} for
 * an address on its own line (player or card), or array{more:true}.
 */
function otv_forum_blocks( string $html ): array {
	$doc   = new DOMDocument();
	$saved = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="UTF-8"><div id="otv-root">' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING );
	libxml_clear_errors();
	libxml_use_internal_errors( $saved );

	$root   = $doc->getElementById( 'otv-root' );
	$blocks = array();
	if ( $root ) {
		otv_forum_walk( $root, $blocks );
	}
	return $blocks;
}

function otv_forum_walk( DOMNode $parent, array &$blocks ): void {
	$run   = '';
	$flush = static function () use ( &$run, &$blocks ) {
		$run = trim( $run );
		if ( '' !== $run && ( '' !== trim( strip_tags( $run ) ) || false !== strpos( $run, '<img' ) ) ) {
			$blocks[] = array( 'out' => '<p>' . $run . '</p>', 'chars' => mb_strlen( html_entity_decode( strip_tags( $run ) ) ) );
		}
		$run = '';
	};
	$url = static function ( string $address ) use ( &$blocks, $flush ) {
		$flush();
		if ( '' !== $address ) {
			$blocks[] = array( 'url' => $address, 'chars' => 0 );
		}
	};

	foreach ( $parent->childNodes as $node ) {
		if ( XML_COMMENT_NODE === $node->nodeType ) {
			if ( 0 === strpos( trim( $node->textContent ), 'more' ) ) {
				$flush();
				$blocks[] = array( 'more' => true );
			}
			continue;
		}
		$tag = $node instanceof DOMElement ? strtolower( $node->tagName ) : '';

		if ( '' === $tag || in_array( $tag, array( 'a', 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'sup', 'sub', 'br', 'code', 'mark', 'small', 'font', 'cite' ), true ) ) {
			// Loose text and inline tags of old articles gather into a paragraph.
			$run .= otv_forum_inline( $node );
			continue;
		}
		if ( in_array( $tag, array( 'script', 'style', 'noscript', 'form', 'button', 'input', 'select', 'textarea', 'svg', 'nav' ), true ) ) {
			continue;
		}
		if ( 'iframe' === $tag ) {
			$url( otv_forum_watch_url( $node->getAttribute( 'src' ) ) );
			continue;
		}
		if ( in_array( $tag, array( 'video', 'audio' ), true ) ) {
			$source = $node->getElementsByTagName( 'source' )->item( 0 );
			$url( otv_forum_url( $node->getAttribute( 'src' ) ? $node->getAttribute( 'src' ) : ( $source ? $source->getAttribute( 'src' ) : '' ) ) );
			continue;
		}

		$text = trim( $node->textContent );
		// An embed that was not turned into a player: its address is all the text.
		if ( preg_match( '~^https?://\S+$~', $text ) && ! $node->getElementsByTagName( 'a' )->length && ! $node->getElementsByTagName( 'img' )->length ) {
			$url( otv_forum_url( $text ) );
			continue;
		}
		if ( in_array( $tag, array( 'div', 'section', 'article', 'main', 'aside', 'header', 'footer', 'figure', 'center' ), true ) ) {
			$flush();
			if ( 'figure' === $tag && $node->getElementsByTagName( 'img' )->length && ! $node->getElementsByTagName( 'figure' )->length ) {
				$out = '';
				foreach ( $node->getElementsByTagName( 'img' ) as $img ) {
					$out .= otv_forum_inline( $img );
				}
				$caption = $node->getElementsByTagName( 'figcaption' )->item( 0 );
				$caption = $caption ? trim( otv_forum_inline( $caption ) ) : '';
				if ( '' !== $out ) {
					$out     .= '' === $caption ? '' : '<br><em>' . $caption . '</em>';
					$blocks[] = array( 'out' => '<p>' . $out . '</p>', 'chars' => mb_strlen( strip_tags( $caption ) ) );
				}
				continue;
			}
			otv_forum_walk( $node, $blocks );
			continue;
		}

		$flush();
		$out = 'img' === $tag ? '<p>' . otv_forum_inline( $node ) . '</p>' : otv_forum_inline( $node );
		if ( '' !== $out && '<p></p>' !== $out ) {
			$blocks[] = array( 'out' => $out, 'chars' => mb_strlen( trim( html_entity_decode( strip_tags( $out ) ) ) ) );
		}
	}
	$flush();
}

/**
 * The topic text from the article's blocks. Parts are separated by a blank line,
 * which the forum needs around addresses and around the fold's tags.
 *
 * @param array $args head (first and last line), media, fold (summary), rest (link
 *                    shown when the text is cut), visible, min_fold, max.
 */
function otv_forum_assemble( array $blocks, array $args ): string {
	$args += array(
		'head'     => '',
		'media'    => '',
		'fold'     => '',
		'rest'     => '',
		'visible'  => OTV_FORUM_VISIBLE,
		'min_fold' => OTV_FORUM_MIN_FOLD,
		'max'      => OTV_FORUM_MAX,
	);

	$has_more = (bool) array_filter( $blocks, static fn( $b ) => ! empty( $b['more'] ) );
	$first    = array();
	$later    = array();
	$count    = 0;
	$folded   = false;
	foreach ( $blocks as $block ) {
		if ( ! empty( $block['more'] ) ) {
			$folded = true;
			continue;
		}
		if ( $folded ) {
			$later[] = $block;
			continue;
		}
		$first[] = $block;
		$count  += $block['chars'];
		$folded  = ! $has_more && $count >= $args['visible'];
	}
	if ( ! $has_more && array_sum( array_column( $later, 'chars' ) ) < $args['min_fold'] ) {
		$first = array_merge( $first, $later );
		$later = array();
	}

	$text = static fn( $b ) => $b['url'] ?? $b['out'];
	// Room left for the article once the fixed lines and the fold's tags are counted.
	$room = $args['max'] - 2 * mb_strlen( $args['head'] ) - mb_strlen( $args['media'] . $args['fold'] . $args['rest'] ) - 100;
	// The images of a block, to keep when its text does not fit under the limit.
	$pictures = static function ( array $b ) use ( $text ) {
		if ( 0 === strpos( $text( $b ), '<p><img' ) ) {
			return $text( $b );
		}
		return preg_match_all( '/<img [^>]*>/', $text( $b ), $m ) ? '<p>' . implode( '', $m[0] ) . '</p>' : '';
	};
	foreach ( array_merge( $first, $later ) as $block ) {
		$picture = $pictures( $block );
		$room   -= '' === $picture ? 0 : mb_strlen( $picture ) + 2;
	}
	$cut = false;
	$fit = static function ( array $list ) use ( &$room, &$cut, $text, $pictures ) {
		$kept = array();
		foreach ( $list as $block ) {
			$picture  = $pictures( $block );
			$reserved = '' === $picture ? 0 : mb_strlen( $picture ) + 2;
			$size     = mb_strlen( $text( $block ) ) + 2;
			if ( ! $cut && $size <= $room + $reserved ) {
				$room  -= $size - $reserved;
				$kept[] = $text( $block );
				continue;
			}
			$cut    = true;
			$kept[] = $picture;
		}
		return array_values( array_filter( $kept, 'strlen' ) );
	};
	$first = $fit( $first );
	$later = $fit( $later );

	$parts = array_merge( array( $args['head'], $args['media'] ), $first );
	if ( $later ) {
		$parts = array_merge( $parts, array( "<details>\n<summary>" . $args['fold'] . '</summary>' ), $later, $cut ? array( $args['rest'] ) : array(), array( '</details>' ) );
	} elseif ( $cut ) {
		$parts[] = $args['rest'];
	}
	array_push( $parts, '<hr>', $args['head'] );

	return implode( "\n\n", array_filter( $parts, 'strlen' ) );
}

/** Whether this article's topic gets the whole text. */
function otv_forum_wants( int $post_id ): bool {
	$mode = (string) get_option( 'otv_forum_full', '' );
	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type || '' !== $post->post_password ) {
		return false;
	}
	if ( 'all' !== $mode && ! ( 'chosen' === $mode && in_array( $post_id, otv_forum_ids( (string) get_option( 'otv_forum_full_posts', '' ) ), true ) ) ) {
		return false;
	}
	// Members-only text never leaves the site.
	$restricted = function_exists( 'wc_memberships_is_post_content_restricted' ) && wc_memberships_is_post_content_restricted( $post_id );
	return (bool) apply_filters( 'otv_forum_full_article', ! $restricted, $post_id );
}

/** The topic text of an article, with WP Discourse's {featuredimage} left for it to fill. */
function otv_forum_topic_text( int $post_id ): string {
	$post = get_post( $post_id );
	$html = $post->post_content;
	$html = (string) preg_replace( '~\[/?(?:ez-toc|toc|vc_|td_|tdc_|tdm_)[^\]]*\]~', '', $html );
	$html = has_blocks( $html ) ? do_blocks( $html ) : wpautop( $html );
	$html = do_shortcode( $html );

	$blocks = otv_forum_blocks( $html );
	$media  = has_post_thumbnail( $post_id ) ? '{featuredimage}' : '';
	$video  = otv_parse_video_url( otv_get_video_url( $post_id ) );
	if ( $video ) {
		$media = otv_forum_watch_url( otv_get_video_url( $post_id ) );
		// The same player again in the text would show twice.
		$blocks = array_values(
			array_filter(
				$blocks,
				static function ( $b ) use ( $video ) {
					$other = isset( $b['url'] ) ? otv_parse_video_url( $b['url'] ) : null;
					return ! $other || $other['embed'] !== $video['embed'];
				}
			)
		);
	} elseif ( '' !== $media ) {
		// An article that opens with its own featured image would show it twice.
		$name = preg_replace( '/(-\d+x\d+|-scaled)?\.\w+$/', '', wp_basename( (string) wp_get_attachment_url( get_post_thumbnail_id( $post_id ) ) ) );
		if ( $name && isset( $blocks[0]['out'] ) && preg_match( '~^<p><img src="[^"]*/' . preg_quote( $name, '~' ) . '(-\d+x\d+|-scaled)?\.\w+"~', $blocks[0]['out'] ) ) {
			array_shift( $blocks );
		}
	}
	if ( ! $blocks ) {
		return '';
	}

	$link  = otv_forum_url( (string) get_permalink( $post_id ) );
	$texts = (array) get_option( 'discourse_configurable_text', array() );
	$label = (string) ( $texts['published-at-text'] ?? '' );
	$label = '' === $label ? __( 'Originally published at:', 'omniatv-theme' ) : $label;
	$host  = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

	return otv_forum_assemble(
		$blocks,
		array(
			'head'  => '<p><small>' . otv_forum_text( $label ) . ' <a href="' . $link . '">' . otv_forum_text( urldecode( $link ) ) . '</a></small></p>',
			'media' => $media,
			'fold'  => otv_forum_text( __( 'Read the rest of the article', 'omniatv-theme' ) ),
			/* translators: %s: site address */
			'rest'  => '<p><a href="' . $link . '">' . otv_forum_text( sprintf( __( 'Continue reading on %s', 'omniatv-theme' ), $host ) ) . '</a></p>',
		)
	);
}

/*
 * After other changes to the format (priority 20): the whole topic text replaces
 * the excerpt one. Publishing happens while the article is saved, so any failure
 * keeps the excerpt format instead of breaking the save.
 */
add_filter(
	'discourse_publish_format_html',
	static function ( $format, $post_id = null ) {
		try {
			if ( $post_id && otv_forum_wants( (int) $post_id ) ) {
				// The site's language, not that of whoever presses Publish.
				$switched = switch_to_locale( get_locale() );
				try {
					$text = otv_forum_topic_text( (int) $post_id );
				} finally {
					if ( $switched ) {
						restore_previous_locale();
					}
				}
				return '' === $text ? $format : $text;
			}
		} catch ( \Throwable $e ) {
			error_log( 'omniatv-theme forum topic, post ' . (int) $post_id . ': ' . $e->getMessage() ); // phpcs:ignore
		}
		return $format;
	},
	20,
	2
);

/**
 * Whether an article is older than the date from which saving creates a topic.
 *
 * @param string $date  The article's publish date, "Y-m-d H:i:s".
 * @param string $since "Y-m-d", or '' for no limit.
 */
function otv_forum_too_old( string $date, string $since ): bool {
	return '' !== $since && substr( $date, 0, 10 ) < $since;
}

/*
 * WP Discourse's automatic publishing also sends an old article the first time
 * someone saves it. Older than the set date: no new topic on save. Topics that
 * exist still update, and publishing by hand from the editor still works.
 */
add_filter(
	'wpdc_publish_after_save',
	static function ( $publish, $post_id = 0, $post = null ) {
		if ( $publish && $post && 'post' === $post->post_type && ! get_post_meta( $post_id, 'discourse_post_id', true )
			&& otv_forum_too_old( (string) $post->post_date, (string) get_option( 'otv_forum_since', '' ) ) ) {
			return false;
		}
		return $publish;
	},
	20,
	3
);

/** Rows of Appearance → Theme settings, on sites that publish to a forum. */
function otv_forum_rows(): void {
	$mode  = (string) get_option( 'otv_forum_full', '' );
	$since = (string) get_option( 'otv_forum_since', '' );
	if ( ! class_exists( '\WPDiscourse\Discourse\Discourse' ) && ! defined( 'WPDISCOURSE_VERSION' ) && '' === $mode && '' === $since && ! otv_forum_comments_on() && ! get_option( 'otv_forum_reply' ) && ! get_option( 'otv_forum_topic_image' ) ) {
		return;
	}
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Forum replies under articles', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_forum_comments" value="1" <?php checked( otv_forum_comments_on() ); ?>> <?php esc_html_e( 'Show them in the site’s style', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Round pictures, full names (the username when there is no name), dates linking to the reply in the forum. Replies already cached by WP Discourse change within ten minutes.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Reply form under articles', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_forum_reply" value="1" <?php checked( (bool) get_option( 'otv_forum_reply' ) ); ?>> <?php esc_html_e( 'Signed-in readers reply to the forum topic from the article', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Needs WP Discourse with replies shown under articles, DiscourseConnect with WordPress as the provider and an API key for all users. “Reply” under a comment quotes it.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Featured image in forum topics', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_forum_topic_image" value="1" <?php checked( (bool) get_option( 'otv_forum_topic_image' ) ); ?>> <?php esc_html_e( 'New topics start with the article’s featured image', 'omniatv-theme' ); ?></label>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-forum-full"><?php esc_html_e( 'Whole article in the forum topic', 'omniatv-theme' ); ?></label></th>
		<td>
			<select id="otv-forum-full" name="otv_forum_full">
				<option value="" <?php selected( $mode, '' ); ?>><?php esc_html_e( 'Off', 'omniatv-theme' ); ?></option>
				<option value="chosen" <?php selected( $mode, 'chosen' ); ?>><?php esc_html_e( 'Only the articles listed below', 'omniatv-theme' ); ?></option>
				<option value="all" <?php selected( $mode, 'all' ); ?>><?php esc_html_e( 'All articles', 'omniatv-theme' ); ?></option>
			</select>
			<p class="description"><?php esc_html_e( 'WP Discourse topics carry the full text, folded after the “More” block or the first paragraphs, with the video or featured image on top and a link to the article first and last. Applies when a topic is published or updated.', 'omniatv-theme' ); ?></p>
			<p><textarea name="otv_forum_full_posts" rows="4" class="large-text code" aria-label="<?php esc_attr_e( 'Only the articles listed below', 'omniatv-theme' ); ?>"><?php echo esc_textarea( (string) get_option( 'otv_forum_full_posts', '' ) ); ?></textarea></p>
			<p class="description"><?php esc_html_e( 'Article addresses or ids, one per line.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-forum-since"><?php esc_html_e( 'No forum topics for articles older than', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-forum-since" type="date" name="otv_forum_since" value="<?php echo esc_attr( $since ); ?>">
			<p class="description"><?php esc_html_e( 'Saving an article published before this date does not create a topic. Empty: no limit.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
