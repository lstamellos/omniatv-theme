<?php
/**
 * Molongui Authorship lets an article's main author be someone else than the
 * account that uploaded it (say a guest author). Some plugins go by the account
 * anyway: the forum topic of WP Discourse, and Yoast SEO's author tags and
 * schema. With "otv_credit_main_author" on, they credit the main author, and the
 * uploader's name, profile and picture are left out. Off by default.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * The main author of a post when it is not the account that uploaded it, else
 * null.
 *
 * @param int $post_id Post.
 * @return array{type:string,id:int,name:string}|null
 */
function otv_credited_author( int $post_id ): ?array {
	if ( $post_id < 1 || ! get_option( 'otv_credit_main_author' ) ) {
		return null;
	}
	/* Molongui's own record: "guest-123" or "user-45". */
	if ( ! preg_match( '/^(guest|user)-(\d+)$/', (string) get_post_meta( $post_id, '_molongui_main_author', true ), $ref ) ) {
		return null;
	}
	$type = $ref[1];
	$id   = (int) $ref[2];
	if ( 'user' === $type ) {
		if ( (int) get_post_field( 'post_author', $post_id ) === $id ) {
			return null;
		}
		$user = get_userdata( $id );
		$name = $user ? (string) otv_localized_name( $user->display_name, $id ) : '';
	} else {
		$guest = get_post( $id );
		$name  = $guest && 'guest_author' === $guest->post_type ? $guest->post_title : '';
	}
	$name = trim( wp_strip_all_tags( $name ) );
	return '' === $name ? null : compact( 'type', 'id', 'name' );
}

/** Address of the author page of a credited author, or ''. */
function otv_credited_author_url( array $author ): string {
	if ( ! class_exists( '\Molongui\Authorship\Author' ) ) {
		return '';
	}
	$url = (string) ( new \Molongui\Authorship\Author( $author['id'], $author['type'] ) )->get_archive_url();
	/* Molongui gives "#…" when author pages of that type are off. */
	return preg_match( '~^https?://~', $url ) ? $url : '';
}

/*
 * WP Discourse opens a topic as the forum account of the uploader. Its username
 * filter does not say which post, the body filter just before it does. An empty
 * username means the "publishing username" of the WP Discourse settings.
 */
function otv_publishing_post( $post_id = null ): int {
	static $current = 0;
	if ( null !== $post_id ) {
		$current = (int) $post_id;
	}
	return $current;
}

add_filter(
	'wpdc_publish_body',
	static function ( $body, $type = '', $post_id = 0 ) {
		otv_publishing_post( (int) $post_id );
		return $body;
	},
	20,
	3
);

add_filter(
	'wpdc_discourse_username',
	static function ( $username ) {
		$author = otv_credited_author( otv_publishing_post() );
		if ( ! $author ) {
			return $username;
		}
		return 'user' === $author['type'] ? (string) get_user_meta( $author['id'], 'discourse_username', true ) : '';
	},
	20
);

/* Yoast SEO: the post a presentation is about, when it is an article. */
function otv_presented_author( $presentation ): ?array {
	if ( 'post' !== ( $presentation->model->object_type ?? '' ) ) {
		return null;
	}
	return otv_credited_author( (int) ( $presentation->model->object_id ?? 0 ) );
}

add_filter(
	'wpseo_meta_author',
	static function ( $name, $presentation = null ) {
		$author = otv_presented_author( $presentation );
		return $author ? $author['name'] : $name;
	},
	30,
	2
);

/* "Written by" of link previews (Slack and others). */
add_filter(
	'wpseo_enhanced_slack_data',
	static function ( $data, $presentation = null ) {
		$author = otv_presented_author( $presentation );
		$label  = __( 'Written by', 'wordpress-seo' ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- Yoast's own label.
		if ( $author && isset( $data[ $label ] ) ) {
			$data[ $label ] = $author['name'];
		}
		return $data;
	},
	30,
	2
);

/* The uploader's Facebook and X profiles are not the author's. */
foreach ( array( 'wpseo_opengraph_author_facebook', 'wpseo_twitter_creator_account' ) as $otv_hook ) {
	add_filter(
		$otv_hook,
		static function ( $value, $presentation = null ) {
			$post_id = $presentation->model->object_id ?? ( is_singular() ? get_queried_object_id() : 0 );
			return otv_credited_author( (int) $post_id ) ? '' : $value;
		},
		30,
		2
	);
}
unset( $otv_hook );

/* Schema: the uploader's person becomes the main author, under an id of its own. */
add_filter(
	'wpseo_schema_graph',
	static function ( $graph, $context = null ) {
		if ( ! is_array( $graph ) || 'post' !== ( $context->indexable->object_type ?? '' ) || ! isset( $context->post->post_author ) ) {
			return $graph;
		}
		$author = otv_credited_author( (int) $context->indexable->object_id );
		if ( ! $author || ! function_exists( 'YoastSEO' ) ) {
			return $graph;
		}
		$old    = YoastSEO()->helpers->schema->id->get_user_schema_id( $context->post->post_author, $context );
		$new    = $context->site_url . '#/schema/person/' . $author['type'] . '-' . $author['id'];
		$person = array_filter(
			array(
				'@type' => 'Person',
				'@id'   => $new,
				'name'  => $author['name'],
				'url'   => otv_credited_author_url( $author ),
			)
		);
		return otv_replace_schema_person( $graph, $old, $person );
	},
	1000,
	2
);

/**
 * Replace the person $old in a schema graph by $person, the references to it
 * included. A list of persons in the graph is Molongui's co-authors: they keep
 * their names and only leave the uploader's id. A publisher stays as it is.
 *
 * @param array  $graph  Schema graph.
 * @param string $old    Schema id of the uploader.
 * @param array  $person Piece of the main author.
 */
function otv_replace_schema_person( array $graph, string $old, array $person ): array {
	$out   = array();
	$found = false;
	foreach ( $graph as $piece ) {
		if ( is_array( $piece ) && array_is_list( $piece ) ) {
			foreach ( $piece as $i => $co_author ) {
				$main            = ( $co_author['name'] ?? '' ) === $person['name'];
				$piece[ $i ]['@id'] = $main ? $person['@id'] : $person['@id'] . '-' . $i;
				$found           = $found || $main;
			}
		} elseif ( is_array( $piece ) && ( $piece['@id'] ?? '' ) === $old ) {
			if ( in_array( 'Organization', (array) ( $piece['@type'] ?? '' ), true ) ) {
				$out[] = $piece;
				continue;
			}
			$piece = $person;
			$found = true;
		} elseif ( is_array( $piece ) && ( $piece['author']['@id'] ?? '' ) === $old ) {
			if ( isset( $piece['author']['name'] ) ) {
				$piece['author']['name'] = $person['name'];
			}
			$piece['author']['@id'] = $person['@id'];
		}
		$out[] = $piece;
	}
	/* Without an author piece (switched off in Yoast's settings), add the person. */
	if ( ! $found ) {
		$out[] = $person;
	}
	return $out;
}

/* The switch on Appearance → Theme settings. */
function otv_author_credit_rows(): void {
	if ( ! post_type_exists( 'guest_author' ) ) {
		return;
	}
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Main author', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_credit_main_author" value="1" <?php checked( (bool) get_option( 'otv_credit_main_author' ) ); ?>> <?php esc_html_e( 'Credit the article’s main author, not the account that uploaded it', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'For guest authors (Molongui Authorship): search engines and link previews (Yoast SEO) name the main author, and new forum topics (WP Discourse) are opened with the publishing username of that plugin, or the forum account of the main author if that is a user.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
