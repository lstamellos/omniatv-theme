<?php
/**
 * Series (podcast) links on categories.
 *
 * A category marked "series" can carry links to the places where the series
 * can be followed: Spotify, YouTube, PeerTube and a podcast RSS feed. The
 * omniatv/series-links block shows them on the category archive and on every
 * article of the series, so a new series only needs its fields filled in.
 *
 * Term meta: otv_is_series (1), otv_series_spotify, otv_series_youtube,
 * otv_series_peertube, otv_series_rss. Empty links are never shown. A category
 * without links of its own uses the nearest parent that has some. When a
 * PeerTube channel link is given and no RSS link, the channel's podcast feed is
 * looked up on the PeerTube instance when the category is saved.
 * Filter otv_series_links changes the final list ( key => url ).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Link fields: meta key suffix => label.
 */
function otv_series_services(): array {
	return array(
		'spotify'  => array( 'Spotify', 'spotify' ),
		'youtube'  => array( 'YouTube', 'youtube' ),
		'peertube' => array( 'PeerTube', 'peertube' ),
		'rss'      => array( __( 'Podcast RSS', 'omniatv-theme' ), 'rss' ),
	);
}

/**
 * Whether a category is marked as a series.
 */
function otv_is_series( $term ): bool {
	$term = get_term( $term, 'category' );
	return $term instanceof WP_Term && (bool) get_term_meta( $term->term_id, 'otv_is_series', true );
}

add_action(
	'init',
	static function () {
		$auth = static fn( $allowed, $meta_key, $term_id ) => current_user_can( 'edit_term', (int) $term_id );
		register_term_meta(
			'category',
			'otv_is_series',
			array(
				'type'              => 'boolean',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( $value ) => $value ? 1 : 0,
				'auth_callback'     => $auth,
			)
		);
		foreach ( array_keys( otv_series_services() ) as $key ) {
			register_term_meta(
				'category',
				'otv_series_' . $key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'esc_url_raw',
					'auth_callback'     => $auth,
				)
			);
		}
	}
);

/**
 * Podcast feed of a PeerTube channel link (/c/name or /video-channels/name), or ''.
 *
 * PeerTube's feed wants the channel's numeric id, so the id is asked from the
 * instance's API. Done once, when the category is saved (not on page views).
 */
function otv_series_peertube_feed( string $url ): string {
	$parts = wp_parse_url( $url );
	if ( ! $parts || empty( $parts['host'] ) || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) ) {
		return '';
	}
	if ( ! preg_match( '~^/(?:c|video-channels)/([^/?#]+)~', $parts['path'] ?? '', $m ) ) {
		return '';
	}
	$origin = $parts['scheme'] . '://' . $parts['host'] . ( ! empty( $parts['port'] ) ? ':' . $parts['port'] : '' );
	$reply  = wp_safe_remote_get( $origin . '/api/v1/video-channels/' . rawurlencode( rawurldecode( $m[1] ) ), array( 'timeout' => 5 ) );
	if ( is_wp_error( $reply ) || 200 !== wp_remote_retrieve_response_code( $reply ) ) {
		return '';
	}
	$data = json_decode( wp_remote_retrieve_body( $reply ), true );
	$id   = is_array( $data ) ? (int) ( $data['id'] ?? 0 ) : 0;
	return $id > 0 ? $origin . '/feeds/podcast/videos.xml?videoChannelId=' . $id : '';
}

/**
 * Links of one category: key => url, only the filled ones; array() when it
 * is not a series or has none.
 */
function otv_series_own_links( int $term_id ): array {
	if ( ! get_term_meta( $term_id, 'otv_is_series', true ) ) {
		return array();
	}
	$links = array();
	foreach ( array_keys( otv_series_services() ) as $key ) {
		$url = (string) get_term_meta( $term_id, 'otv_series_' . $key, true );
		if ( '' !== $url && '' !== esc_url( $url, array( 'http', 'https' ) ) ) {
			$links[ $key ] = $url;
		}
	}
	if ( empty( $links['rss'] ) && ! empty( $links['peertube'] ) ) {
		// Made when the category was saved; only valid for the PeerTube link it was made from.
		$feed = (string) get_term_meta( $term_id, '_otv_series_rss_auto', true );
		if ( '' !== $feed && get_term_meta( $term_id, '_otv_series_rss_src', true ) === $links['peertube'] ) {
			$links['rss'] = $feed;
		}
	}
	// Fixed order of the services, whatever the order they were found in.
	return array_intersect_key( array_replace( array_fill_keys( array_keys( otv_series_services() ), null ), $links ), $links );
}

/**
 * Links of a category, or else of its nearest ancestor that has some.
 *
 * @return array{0:?WP_Term,1:array<string,string>} The category they belong to, and the links.
 */
function otv_series_resolve( WP_Term $term ): array {
	$ids = array_merge( array( $term->term_id ), get_ancestors( $term->term_id, 'category', 'taxonomy' ) );
	foreach ( $ids as $id ) {
		$links = otv_series_own_links( (int) $id );
		if ( $links ) {
			return array( get_term( $id, 'category' ), $links );
		}
	}
	return array( null, array() );
}

/**
 * Series links for the current page: the archive's category, or the series
 * category of a post (its primary category first, then the others).
 *
 * @return array<string,string>
 */
function otv_series_links_for( int $post_id = 0 ): array {
	$links = array();
	if ( ! $post_id && is_category() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			list( , $links ) = otv_series_resolve( $term );
		}
	} elseif ( $post_id ) {
		$terms   = get_the_category( $post_id );
		$primary = otv_get_primary_category( $post_id );
		if ( $primary ) {
			array_unshift( $terms, $primary );
		}
		foreach ( (array) $terms as $term ) {
			list( , $links ) = otv_series_resolve( $term );
			if ( $links ) {
				break;
			}
		}
	}
	return (array) apply_filters( 'otv_series_links', $links, $post_id );
}

/**
 * Class "is-series" on the body of the archive and of the articles of a series.
 */
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( is_category() || is_singular( 'post' ) ) {
			if ( otv_series_links_for( is_singular() ? (int) get_queried_object_id() : 0 ) ) {
				$classes[] = 'is-series';
			}
		}
		return $classes;
	}
);

/* ---- Admin: fields on the category screens ---- */

/**
 * The fields. $term is the category being edited, null on the "add" form.
 */
function otv_series_fields_html( ?WP_Term $term ): void {
	$id      = $term ? $term->term_id : 0;
	$is      = $term ? (bool) get_term_meta( $id, 'otv_is_series', true ) : false;
	$edit    = null !== $term;
	$wrap    = $edit ? 'tr' : 'div';
	$cell_th = $edit ? 'th' : 'span';
	$cell_td = $edit ? 'td' : 'span';
	wp_nonce_field( 'otv_series_save', 'otv_series_nonce' );
	printf( '<%1$s class="form-field"><%2$s scope="row">', esc_attr( $wrap ), esc_attr( $cell_th ) );
	echo '<label for="otv_is_series">' . esc_html__( 'Series / podcast', 'omniatv-theme' ) . '</label>';
	printf( '</%1$s><%2$s>', esc_attr( $cell_th ), esc_attr( $cell_td ) );
	printf( '<label><input type="checkbox" name="otv_is_series" id="otv_is_series" value="1"%s> %s</label>', checked( $is, true, false ), esc_html__( 'This category is a series / podcast', 'omniatv-theme' ) );
	printf( '<p class="description">%s</p>', esc_html__( 'Shows buttons with the links below on the category page and on each of its articles.', 'omniatv-theme' ) );
	printf( '</%1$s></%2$s>', esc_attr( $cell_td ), esc_attr( $wrap ) );

	$hints = array(
		'spotify'  => __( 'Link of the podcast on Spotify.', 'omniatv-theme' ),
		'youtube'  => __( 'Link of the playlist or the channel of the series.', 'omniatv-theme' ),
		'peertube' => __( 'Link of the channel or the playlist. For a channel the podcast RSS link is made automatically when the category is saved.', 'omniatv-theme' ),
		'rss'      => __( 'Optional. Full link of a podcast feed; overrides the automatic one.', 'omniatv-theme' ),
	);
	foreach ( otv_series_services() as $key => $service ) {
		$value = $term ? (string) get_term_meta( $id, 'otv_series_' . $key, true ) : '';
		printf( '<%1$s class="form-field otv-series-dep"><%2$s scope="row">', esc_attr( $wrap ), esc_attr( $cell_th ) );
		printf( '<label for="otv_series_%s">%s</label>', esc_attr( $key ), esc_html( $service[0] ) );
		printf( '</%1$s><%2$s>', esc_attr( $cell_th ), esc_attr( $cell_td ) );
		printf( '<input type="url" name="otv_series_%1$s" id="otv_series_%1$s" value="%2$s" placeholder="https://" class="large-text">', esc_attr( $key ), esc_attr( $value ) );
		printf( '<p class="description">%s</p>', esc_html( $hints[ $key ] ) );
		printf( '</%1$s></%2$s>', esc_attr( $cell_td ), esc_attr( $wrap ) );
	}
}

add_action( 'category_add_form_fields', static fn() => otv_series_fields_html( null ) );
add_action( 'category_edit_form_fields', static fn( $term ) => otv_series_fields_html( $term ) );

/**
 * Save the fields (add and edit forms).
 */
function otv_series_save( int $term_id ): void {
	if ( ! isset( $_POST['otv_series_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['otv_series_nonce'] ) ), 'otv_series_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}
	update_term_meta( $term_id, 'otv_is_series', empty( $_POST['otv_is_series'] ) ? 0 : 1 );
	foreach ( array_keys( otv_series_services() ) as $key ) {
		$url = isset( $_POST[ 'otv_series_' . $key ] ) ? esc_url_raw( wp_unslash( $_POST[ 'otv_series_' . $key ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === $url ) {
			delete_term_meta( $term_id, 'otv_series_' . $key );
		} else {
			update_term_meta( $term_id, 'otv_series_' . $key, $url );
		}
	}
	// Podcast feed of a PeerTube channel, kept for the shown links.
	$peertube = (string) get_term_meta( $term_id, 'otv_series_peertube', true );
	$feed     = '' !== $peertube && '' === (string) get_term_meta( $term_id, 'otv_series_rss', true ) ? otv_series_peertube_feed( $peertube ) : '';
	if ( '' !== $feed ) {
		update_term_meta( $term_id, '_otv_series_rss_auto', $feed );
		update_term_meta( $term_id, '_otv_series_rss_src', $peertube );
	} else {
		delete_term_meta( $term_id, '_otv_series_rss_auto' );
		delete_term_meta( $term_id, '_otv_series_rss_src' );
	}
}
add_action( 'created_category', 'otv_series_save' );
add_action( 'edited_category', 'otv_series_save' );

/**
 * On the category screens only: the link fields show while the box is ticked.
 */
add_action(
	'admin_print_footer_scripts',
	static function () {
		$screen = get_current_screen();
		if ( ! $screen || 'category' !== $screen->taxonomy || ! in_array( $screen->base, array( 'edit-tags', 'term' ), true ) ) {
			return;
		}
		?>
<script>
( function () {
	var box = document.getElementById( 'otv_is_series' );
	if ( ! box ) { return; }
	function sync() {
		document.querySelectorAll( '.otv-series-dep' ).forEach( function ( el ) { el.style.display = box.checked ? '' : 'none'; } );
	}
	box.addEventListener( 'change', sync );
	// The "add" form is cleared by WordPress after saving; follow it.
	document.addEventListener( 'ajaxComplete', function () { setTimeout( sync, 0 ); } );
	sync();
}() );
</script>
		<?php
	}
);
