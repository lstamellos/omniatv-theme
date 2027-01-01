<?php
/**
 * What search engines read: a news sitemap, video data and a video sitemap,
 * links between an article and its translation, the heading of the front page
 * and old category addresses. Each part is off until it is turned on under
 * Appearance → Theme settings.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Videos per page of the video sitemap. */
const OTV_VIDEO_SITEMAP_PER_PAGE = 500;

/** Post meta with the address of the same article in another language. */
const OTV_TRANSLATION_META = 'otv_translation';

/*
 * Sitemaps.
 */

/** Query of public posts, without the ones the SEO plugin keeps out of search. */
function otv_sitemap_query( array $args ): WP_Query {
	$meta   = $args['meta_query'] ?? array();
	$meta[] = array(
		'relation' => 'OR',
		array( 'key' => '_yoast_wpseo_meta-robots-noindex', 'compare' => 'NOT EXISTS' ),
		array( 'key' => '_yoast_wpseo_meta-robots-noindex', 'value' => '1', 'compare' => '!=' ),
	);
	return new WP_Query(
		array_merge(
			$args,
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'has_password'        => false,
				'ignore_sticky_posts' => true,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'meta_query'          => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		)
	);
}

/** Google reads only the last two days of a news sitemap, up to 1000 articles. */
function otv_news_query(): WP_Query {
	return otv_sitemap_query(
		array(
			'posts_per_page' => 1000,
			'no_found_rows'  => true,
			'date_query'     => array( array( 'after' => gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ), 'column' => 'post_date_gmt' ) ),
		)
	);
}

function otv_video_query( int $page, int $per_page = OTV_VIDEO_SITEMAP_PER_PAGE ): WP_Query {
	$key = otv_video_meta_key();
	return otv_sitemap_query(
		array(
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => $key, 'value' => '"td_video";s:', 'compare' => 'LIKE' ),
				array( 'key' => $key, 'value' => '"td_video";s:0:', 'compare' => 'NOT LIKE' ),
			),
		)
	);
}

/** Text safe inside XML: no HTML entities or control characters. */
function otv_xml_text( string $text ): string {
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = (string) preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text );
	return htmlspecialchars( trim( $text ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
}

/** Language of a site as a two or three letter code. */
function otv_site_language(): string {
	$locale = (string) get_option( 'WPLANG', '' );
	return strtolower( strtok( '' !== $locale ? $locale : 'en_US', '_-' ) );
}

/**
 * Facts about the featured video of a post, or null when search engines
 * cannot be told about it (no player address or no picture).
 */
function otv_video_facts( int $post_id ): ?array {
	$video = otv_parse_video_url( otv_get_video_url( $post_id ) );
	if ( ! $video || 'oembed' === $video['provider'] ) {
		return null;
	}
	$picture = (string) get_the_post_thumbnail_url( $post_id, 'full' );
	$picture = '' !== $picture ? $picture : $video['thumb'];
	if ( '' === $picture ) {
		return null;
	}
	$post = get_post( $post_id );
	$text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : strip_shortcodes( $post->post_content );
	$text = trim( wp_trim_words( $text, 55, '…' ) );
	$name = get_the_title( $post );
	return array(
		'name'        => $name,
		'description' => '' !== $text ? $text : $name,
		'picture'     => $picture,
		'date'        => (string) get_post_time( 'c', false, $post ),
		'file'        => 'file' === $video['provider'],
		'address'     => $video['embed'],
	);
}

function otv_news_sitemap_xml(): string {
	$name = (string) get_option( 'otv_news_name', '' );
	$name = '' !== $name ? $name : get_bloginfo( 'name' );
	$xml  = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
	foreach ( otv_news_query()->posts as $post ) {
		$xml .= '<url><loc>' . esc_url( get_permalink( $post ) ) . '</loc><news:news>'
			. '<news:publication><news:name>' . otv_xml_text( $name ) . '</news:name><news:language>' . esc_html( otv_site_language() ) . '</news:language></news:publication>'
			. '<news:publication_date>' . esc_html( (string) get_post_time( 'c', false, $post ) ) . '</news:publication_date>'
			. '<news:title>' . otv_xml_text( get_the_title( $post ) ) . '</news:title>'
			. "</news:news></url>\n";
	}
	return $xml . '</urlset>';
}

function otv_video_sitemap_xml( WP_Query $query ): string {
	$xml = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
	foreach ( $query->posts as $post ) {
		$video = otv_video_facts( $post->ID );
		if ( ! $video ) {
			continue;
		}
		$tag  = $video['file'] ? 'video:content_loc' : 'video:player_loc';
		$xml .= '<url><loc>' . esc_url( get_permalink( $post ) ) . '</loc><video:video>'
			. '<video:thumbnail_loc>' . esc_url( $video['picture'] ) . '</video:thumbnail_loc>'
			. '<video:title>' . otv_xml_text( $video['name'] ) . '</video:title>'
			. '<video:description>' . otv_xml_text( $video['description'] ) . '</video:description>'
			. '<' . $tag . '>' . esc_url( $video['address'] ) . '</' . $tag . '>'
			. '<video:publication_date>' . esc_html( $video['date'] ) . '</video:publication_date>'
			. "</video:video></url>\n";
	}
	return $xml . '</urlset>';
}

/* Answered before the SEO plugin, whose own sitemap rules match these names too. */
add_action(
	'parse_request',
	static function ( $wp ) {
		$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = str_starts_with( $path, $home ) ? substr( $path, strlen( $home ) ) : '';
		if ( 'news-sitemap.xml' === $path && get_option( 'otv_news_sitemap' ) ) {
			$xml = otv_news_sitemap_xml();
		} elseif ( preg_match( '/^video-sitemap(\d*)\.xml$/', $path, $m ) && get_option( 'otv_video_seo' ) ) {
			$page  = max( 1, (int) $m[1] );
			$query = otv_video_query( $page );
			if ( $page > 1 && ! $query->posts ) {
				return;
			}
			$xml = otv_video_sitemap_xml( $query );
		} else {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow' );
		header( 'Cache-Control: public, max-age=300' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $xml; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped where built.
		exit;
	}
);

/** Addresses of the sitemaps this file serves. */
function otv_sitemap_urls(): array {
	$urls = array();
	if ( get_option( 'otv_news_sitemap' ) ) {
		$urls[] = home_url( '/news-sitemap.xml' );
	}
	if ( get_option( 'otv_video_seo' ) ) {
		$pages = (int) otv_video_query( 1 )->max_num_pages;
		for ( $page = 1; $page <= $pages; $page++ ) {
			$urls[] = home_url( '/video-sitemap' . ( $page > 1 ? $page : '' ) . '.xml' );
		}
	}
	return $urls;
}

add_filter(
	'wpseo_sitemap_index',
	static function ( $extra ) {
		foreach ( otv_sitemap_urls() as $url ) {
			$extra .= '<sitemap><loc>' . esc_url( $url ) . '</loc></sitemap>' . "\n";
		}
		return $extra;
	}
);

/* Without the SEO plugin there is no index to join: robots.txt names them. */
add_filter(
	'robots_txt',
	static function ( $output, $public ) {
		if ( $public && ! defined( 'WPSEO_VERSION' ) ) {
			foreach ( otv_sitemap_urls() as $url ) {
				$output .= "\nSitemap: " . esc_url_raw( $url );
			}
		}
		return $output;
	},
	10,
	2
);

/*
 * Video data of an article, for search engines.
 */
add_action(
	'wp_head',
	static function () {
		if ( ! get_option( 'otv_video_seo' ) || ! is_singular( 'post' ) || post_password_required() ) {
			return;
		}
		$video = otv_video_facts( (int) get_queried_object_id() );
		if ( ! $video ) {
			return;
		}
		$data = array(
			'@context'                                  => 'https://schema.org',
			'@type'                                     => 'VideoObject',
			'name'                                      => html_entity_decode( $video['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'description'                               => html_entity_decode( $video['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'thumbnailUrl'                              => $video['picture'],
			'uploadDate'                                => $video['date'],
			$video['file'] ? 'contentUrl' : 'embedUrl' => $video['address'],
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

/*
 * An article and its translation. Only articles that name each other get the
 * hreflang links, so an article that exists in one language gets none.
 */

/** Where an address of this network leads: array( site, post ) or null. */
function otv_resolve_address( string $url ): ?array {
	$parts = wp_parse_url( trim( $url ) );
	if ( empty( $parts['host'] ) ) {
		return null;
	}
	$path  = '/' . ltrim( (string) ( $parts['path'] ?? '' ), '/' );
	$sites = is_multisite() ? array_map( 'intval', get_sites( array( 'fields' => 'ids', 'number' => 50 ) ) ) : array( get_current_blog_id() );
	$site  = 0;
	$base  = '';
	foreach ( $sites as $id ) {
		$home      = wp_parse_url( is_multisite() ? get_home_url( $id, '/' ) : home_url( '/' ) );
		$home_path = (string) ( $home['path'] ?? '/' );
		if ( 0 === strcasecmp( $home['host'], $parts['host'] ) && str_starts_with( $path, $home_path ) && strlen( $home_path ) > strlen( $base ) ) {
			$site = $id;
			$base = $home_path;
		}
	}
	if ( ! $site ) {
		return null;
	}
	$switched = is_multisite() && get_current_blog_id() !== $site;
	if ( $switched ) {
		switch_to_blog( $site );
	}
	$rest = trim( substr( $path, strlen( $base ) ), '/' );
	parse_str( (string) ( $parts['query'] ?? '' ), $query );
	$post = (int) ( $query['p'] ?? $query['page_id'] ?? 0 );
	// Addresses that start with the post id, then pages, then by the last part.
	if ( ! $post && preg_match( '~^(\d+)(/|$)~', $rest, $m ) ) {
		$post = (int) $m[1];
	}
	if ( ! $post && '' !== $rest ) {
		$page = get_page_by_path( $rest );
		if ( ! $page ) {
			$found = get_posts( array( 'name' => sanitize_title( basename( $rest ) ), 'post_type' => 'post', 'posts_per_page' => 1 ) );
			$page  = $found[0] ?? null;
		}
		$post = $page ? (int) $page->ID : 0;
	}
	$found = $post && in_array( get_post_type( $post ), array( 'post', 'page' ), true );
	if ( $switched ) {
		restore_current_blog();
	}
	return $found ? array( $site, $post ) : null;
}

/** What a post on a site names as its translation: array( site, post ) or null. */
function otv_named_translation( int $site, int $post ): ?array {
	$url = (string) ( is_multisite() && get_current_blog_id() !== $site
		? otv_on_site( $site, static fn() => get_post_meta( $post, OTV_TRANSLATION_META, true ) )
		: get_post_meta( $post, OTV_TRANSLATION_META, true ) );
	return '' !== $url ? otv_resolve_address( $url ) : null;
}

/** Runs $task on another site of the network. */
function otv_on_site( int $site, callable $task ) {
	if ( ! is_multisite() || get_current_blog_id() === $site ) {
		return $task();
	}
	switch_to_blog( $site );
	try {
		return $task();
	} finally {
		restore_current_blog();
	}
}

/** Language code => address, for a post and its translation; empty without one. */
function otv_hreflang_links( int $post_id ): array {
	$here  = array( get_current_blog_id(), $post_id );
	$there = otv_named_translation( ...$here );
	if ( ! $there || $there === $here || otv_named_translation( ...$there ) !== $here ) {
		return array();
	}
	$links = array();
	foreach ( array( $here, $there ) as list( $site, $post ) ) {
		$entry = otv_on_site(
			$site,
			static function () use ( $post ) {
				$public = 'publish' === get_post_status( $post ) && '' === (string) get_post_field( 'post_password', $post )
					&& '1' !== (string) get_post_meta( $post, '_yoast_wpseo_meta-robots-noindex', true );
				return $public ? array( otv_site_language(), (string) get_permalink( $post ) ) : null;
			}
		);
		if ( ! $entry ) {
			return array();
		}
		$links[ $entry[0] ] = $entry[1];
	}
	return count( $links ) > 1 ? $links : array();
}

add_action(
	'wp_head',
	static function () {
		if ( ! get_option( 'otv_hreflang' ) || ! is_singular( array( 'post', 'page' ) ) ) {
			return;
		}
		foreach ( otv_hreflang_links( (int) get_queried_object_id() ) as $language => $url ) {
			printf( '<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr( $language ), esc_url( $url ) );
		}
	},
	2
);

/*
 * Naming the translation on one side writes the return link on the other, and
 * changing or clearing it takes the old return link away.
 */
function otv_sync_translation( int $post_id, string $old, string $new ): void {
	static $busy = false;
	if ( $busy || ! in_array( get_post_type( $post_id ), array( 'post', 'page' ), true ) ) {
		return;
	}
	$busy = true;
	$here = array( get_current_blog_id(), $post_id );
	$mine = (string) get_permalink( $post_id );
	$was  = '' !== $old ? otv_resolve_address( $old ) : null;
	$is   = '' !== $new ? otv_resolve_address( $new ) : null;
	$may  = static fn( int $post ) => ! get_current_user_id() || current_user_can( 'edit_post', $post );
	if ( $was && $was !== $is && otv_named_translation( ...$was ) === $here ) {
		otv_on_site( $was[0], static fn() => $may( $was[1] ) && delete_post_meta( $was[1], OTV_TRANSLATION_META ) );
	}
	if ( $is && $is !== $here ) {
		otv_on_site( $is[0], static fn() => $may( $is[1] ) && update_post_meta( $is[1], OTV_TRANSLATION_META, $mine ) );
	}
	$busy = false;
}

add_action(
	'update_post_meta',
	static function ( $meta_id, $post_id, $key, $value ) {
		if ( OTV_TRANSLATION_META === $key && get_option( 'otv_hreflang' ) ) {
			otv_sync_translation( (int) $post_id, (string) get_post_meta( $post_id, $key, true ), (string) $value );
		}
	},
	10,
	4
);
add_action(
	'added_post_meta',
	static function ( $meta_id, $post_id, $key, $value ) {
		if ( OTV_TRANSLATION_META === $key && get_option( 'otv_hreflang' ) ) {
			otv_sync_translation( (int) $post_id, '', (string) $value );
		}
	},
	10,
	4
);
add_action(
	'delete_post_meta',
	static function ( $meta_ids, $post_id, $key ) {
		if ( OTV_TRANSLATION_META === $key && get_option( 'otv_hreflang' ) ) {
			otv_sync_translation( (int) $post_id, (string) get_post_meta( $post_id, $key, true ), '' );
		}
	},
	10,
	3
);

add_action(
	'init',
	static function () {
		if ( ! get_option( 'otv_hreflang' ) ) {
			return;
		}
		foreach ( array( 'post', 'page' ) as $type ) {
			register_post_meta(
				$type,
				OTV_TRANSLATION_META,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'esc_url_raw',
					'auth_callback'     => static fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
				)
			);
		}
	}
);

add_action(
	'enqueue_block_editor_assets',
	static function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! get_option( 'otv_hreflang' ) || ! $screen || ! in_array( $screen->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}
		wp_enqueue_script(
			'omniatv-editor-translation',
			OTV_URI . '/assets/js/editor-translation.js',
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n' ),
			otv_asset_version( 'assets/js/editor-translation.js' ),
			true
		);
		wp_set_script_translations( 'omniatv-editor-translation', 'omniatv-theme', OTV_DIR . '/languages' );
	}
);

/*
 * The front page has the name of the site as its first heading; the title of
 * the leading article then is a second level one (inc/stories.php).
 */
add_filter(
	'render_block_core/post-content',
	static function ( $html ) {
		static $done = false;
		if ( $done || ! get_option( 'otv_home_h1' ) || ! is_front_page() || is_paged() || false !== stripos( $html, '<h1' ) ) {
			return $html;
		}
		$done    = true;
		$tagline = get_bloginfo( 'description' );
		return '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) . ( '' !== $tagline ? ' — ' . $tagline : '' ) ) . '</h1>' . $html;
	}
);

/*
 * Old category addresses (/category/parent/child/ and the like): WordPress
 * guesses an article whose name starts alike. Lead to the category instead,
 * and when there is none, say the page does not exist.
 */
function otv_is_category_address(): bool {
	$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$path = str_starts_with( $path, $home ) ? substr( $path, strlen( $home ) ) : '';
	$base = trim( (string) get_option( 'category_base' ), '/' );
	return (bool) preg_match( '~^(category' . ( '' !== $base ? '|' . preg_quote( $base, '~' ) : '' ) . ')/~', $path );
}

add_action(
	'template_redirect',
	static function () {
		if ( ! is_404() || ! get_option( 'otv_category_addresses' ) || ! otv_is_category_address() ) {
			return;
		}
		$path  = trim( (string) wp_parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security
		$parts = explode( '/', $path );
		$term  = get_term_by( 'slug', sanitize_title( end( $parts ) ), 'category' );
		$link  = $term ? get_term_link( $term ) : null;
		if ( is_string( $link ) && trim( (string) wp_parse_url( $link, PHP_URL_PATH ), '/' ) !== $path ) {
			wp_safe_redirect( $link, 301 );
			exit;
		}
	},
	1
);

add_filter(
	'do_redirect_guess_404_permalink',
	static fn( $guess ) => get_option( 'otv_category_addresses' ) && otv_is_category_address() ? false : $guess
);

/*
 * Archives of a category, topic or writer often have no description of their
 * own, and then none is sent at all.
 */
function otv_archive_description(): string {
	$site = get_bloginfo( 'name' );
	if ( is_category() || is_tag() || is_tax() ) {
		$text = wp_strip_all_tags( term_description() );
		/* translators: 1: category or topic name, 2: site title. */
		$else = sprintf( __( 'Articles and videos on %1$s from %2$s.', 'omniatv-theme' ), single_term_title( '', false ), $site );
	} elseif ( is_author() ) {
		$author = get_queried_object();
		$text   = wp_strip_all_tags( (string) ( $author->description ?? '' ) );
		/* translators: 1: author name, 2: site title. */
		$else = sprintf( __( 'Articles and videos by %1$s on %2$s.', 'omniatv-theme' ), $author->display_name ?? '', $site );
	} else {
		return '';
	}
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	return '' === $text ? $else : wp_html_excerpt( $text, 155, '…' );
}
add_filter(
	'wpseo_metadesc',
	static function ( $description ) {
		return '' === (string) $description && get_option( 'otv_archive_descriptions' ) ? otv_archive_description() : $description;
	}
);

/** Rows of the settings screen. */
function otv_seo_rows(): void {
	$check = static function ( string $name, string $title, string $label, string $help ): void {
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $title ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( (bool) get_option( $name ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<p class="description"><?php echo esc_html( $help ); ?></p>
			</td>
		</tr>
		<?php
	};
	$check( 'otv_news_sitemap', __( 'News sitemap', 'omniatv-theme' ), __( 'Publish a news sitemap', 'omniatv-theme' ), __( 'The articles of the last two days, at news-sitemap.xml, listed in the sitemap index.', 'omniatv-theme' ) );
	?>
	<tr>
		<th scope="row"><label for="otv-news-name"><?php esc_html_e( 'Publication name', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-news-name" type="text" name="otv_news_name" class="regular-text" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" value="<?php echo esc_attr( (string) get_option( 'otv_news_name', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'As Google News shows it. Empty: the site title.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
	$check( 'otv_video_seo', __( 'Videos', 'omniatv-theme' ), __( 'Tell search engines about featured videos', 'omniatv-theme' ), __( 'Adds video data to articles with a featured video and publishes video-sitemap.xml.', 'omniatv-theme' ) );
	$check( 'otv_hreflang', __( 'Translations', 'omniatv-theme' ), __( 'Link an article with its translation', 'omniatv-theme' ), __( 'Adds a field to the editor for the address of the same article in another language, on this site or another of the network. Only linked articles are marked as translations.', 'omniatv-theme' ) );
	$check( 'otv_home_h1', __( 'Front page heading', 'omniatv-theme' ), __( 'Use the site title and tagline as the main heading', 'omniatv-theme' ), __( 'Not visible on the page; read by search engines and screen readers.', 'omniatv-theme' ) );
	$check( 'otv_auto_alt', __( 'Picture descriptions', 'omniatv-theme' ), __( 'Describe pictures that have no alternative text', 'omniatv-theme' ), __( 'In an article, such a picture is described by its caption, else by the article title. Nothing is saved in the media library.', 'omniatv-theme' ) );
	$check( 'otv_archive_descriptions', __( 'Archive descriptions', 'omniatv-theme' ), __( 'Give category, topic and author pages a description', 'omniatv-theme' ), __( 'Used with Yoast SEO when a page has no description set there: its own text, else one sentence with its name and the site title.', 'omniatv-theme' ) );
	$check( 'otv_category_addresses', __( 'Old category addresses', 'omniatv-theme' ), __( 'Send them to the category', 'omniatv-theme' ), __( 'An address under “category” that matches nothing goes to the category with that name, never to a guessed article.', 'omniatv-theme' ) );
}
