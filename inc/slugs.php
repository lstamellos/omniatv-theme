<?php
/**
 * Latin addresses: Greek slugs of posts, terms and authors are written in Latin
 * characters when they are saved (setting, off by default), and the WP-CLI
 * command `wp otv latin-slugs` converts the ones already there.
 *
 * Only what is stored is converted. sanitize_title() is left alone, so lookups
 * of old addresses and of names used as keys keep working.
 *
 * The letter table follows AutoConvert Greeklish Permalinks (GPL-2.0+) by
 * Dimitris Mavroudis, so new addresses look like the ones that plugin made.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Term meta with a slug the term had before it was converted. */
const OTV_OLD_SLUG_META = '_otv_old_slug';

function otv_has_greek( string $slug ): bool {
	return (bool) preg_match( '/[\x{0370}-\x{03FF}\x{1F00}-\x{1FFF}]/u', rawurldecode( $slug ) );
}

/** Greek letters of a text as Latin ones. */
function otv_greek_to_latin( string $text, bool $diphthongs ): string {
	static $letters = array(
		'a'  => 'ἀἁἈἉᾶἄἅἌἍἆἇἎἏἂἃἊἋᾳᾼᾴᾲᾀᾈᾁᾉᾷᾆᾎᾇᾏᾂᾊᾃᾋὰάαΑΆᾄᾅᾌᾍᾺᾰᾱᾸᾹ',
		'v'  => 'βΒϐ',
		'g'  => 'γΓ',
		'd'  => 'δΔ',
		'e'  => 'ἐἑἘἙἔἕἜἝἒἓἚἛὲέεΕΈ',
		'z'  => 'ζΖ',
		'i'  => 'ἠἡἨἩἤἥἬἭῆἦἧἮἯἢἣἪἫῃῌῄῂᾐᾑᾘᾙᾖᾗᾞᾟᾒᾚᾛὴήηΗΉᾓᾔᾕῇᾜᾝῊἰἱἸἹἴἵἼἽῖἶἷἾἿἲἳἺἻῒῗὶίιϊΐΙΊΪῐῑῚῘῙ',
		'th' => 'θΘϑ',
		'k'  => 'κΚ',
		'l'  => 'λΛ',
		'm'  => 'μΜ',
		'n'  => 'νΝ',
		'x'  => 'ξΞ',
		'o'  => 'ὀὁὈὉὄὅὌὍὂὃὊὋὸόοΟΌῸὠὡὨὩὤὥὬὭῶὦὧὮὯὢὣὪὫῳῼᾠᾡᾨᾩᾤᾥᾬᾭᾦᾧᾮᾯᾢᾣᾪᾫὼώωΩΏῲῷῴ',
		'p'  => 'πΠ',
		'r'  => 'ρΡῥῬ',
		's'  => 'σςΣϲϹ',
		't'  => 'τΤ',
		'y'  => 'ὐὑὙὔὕὝῦὖὗὒὓὛὺῒῧύυϋΰΥΎΫῢῠῡὟῪῨῩ',
		'f'  => 'φΦϕ',
		'ch' => 'χΧ',
		'ps' => 'ψΨ',
	);

	// Tonos and breathing marks typed as characters of their own (δ΄).
	$text = (string) preg_replace( '/[\x{0300}-\x{036F}\x{0374}\x{0375}\x{037A}\x{0384}\x{0385}\x{1FBD}-\x{1FC1}\x{1FCD}-\x{1FCF}\x{1FDD}-\x{1FDF}\x{1FED}-\x{1FEF}\x{1FFD}\x{1FFE}]/u', '', $text );

	if ( $diphthongs ) {
		$i = '[ἰἱἸἹἴἵἼἽῖἶἷἾἿἲἳἺἻὶίιΙΊ]';
		$u = '[ὐὑὙὔὕὝῦὖὗὒὓὛὺύυΥΎ]';
		// Before a voiceless consonant or at the end of a word.
		$f    = '(?=[θΘκΚξΞπΠσςΣτTφΦχΧψΨ]|[\s-]|$)';
		$text = (string) preg_replace(
			array(
				"/[αΑ]$i/u",
				"/[οΟ]$i/u",
				"/[εΕ]$i/u",
				"/[αΑ]$u$f/u",
				"/[αΑ]$u/u",
				"/[εΕ]$u$f/u",
				"/[εΕ]$u/u",
				"/[οΟ]$u/u",
				'/[μΜ][πΠ]/u',
				'/[νΝ][τΤ]/u',
				'/[τΤ][σΣ]/u',
				'/[τΤ][ζΖ]/u',
				'/[γΓ][γΓ]/u',
				'/[γΓ][κΚ]/u',
				"/[ηΗ]$u$f/u",
				"/[ηΗ]$u/u",
			),
			array( 'ai', 'oi', 'ei', 'af', 'av', 'ef', 'ev', 'ou', 'b', 'nt', 'ts', 'tz', 'ng', 'gk', 'if', 'iu' ),
			$text
		);
	}

	foreach ( $letters as $latin => $greek ) {
		$text = (string) preg_replace( "/[$greek]/u", $latin, $text );
	}
	return $text;
}

/**
 * The Latin form of a stored slug with Greek letters.
 *
 * WordPress cuts a percent-encoded slug at 200 bytes, about 33 Greek letters.
 * Such a slug is rebuilt from the title it was cut from.
 *
 * @param string $slug  Slug as stored.
 * @param string $title Title of the post or name of the term.
 * @return string The given slug when there is nothing to convert.
 */
function otv_latin_slug( string $slug, string $title = '' ): string {
	if ( ! otv_has_greek( $slug ) ) {
		return $slug;
	}
	$source = wp_check_invalid_utf8( rawurldecode( $slug ), true );
	// Cutting the title the same way gives the stored slug, less a "-2" at its end.
	if ( strlen( $slug ) >= 180 && '' !== $title && str_starts_with( sanitize_title_with_dashes( remove_accents( $title ), '', 'save' ), substr( $slug, 0, 170 ) ) ) {
		$source = $title;
	}
	$latin = otv_greek_to_latin( $source, (bool) get_option( 'otv_latin_diphthongs' ) );
	$latin = sanitize_title_with_dashes( remove_accents( wp_strip_all_tags( $latin ) ), '', 'save' );
	$latin = rtrim( substr( $latin, 0, 200 ), '-' );
	return '' !== $latin ? $latin : $slug;
}

/** Post types whose posts have addresses of their own. */
function otv_slug_post_types(): array {
	$types = array_filter( get_post_types(), 'is_post_type_viewable' );
	return (array) apply_filters( 'otv_latin_slug_post_types', array_values( $types ) );
}

/** Taxonomies whose terms have addresses of their own. */
function otv_slug_taxonomies(): array {
	$taxonomies = array_filter( get_taxonomies(), 'is_taxonomy_viewable' );
	return (array) apply_filters( 'otv_latin_slug_taxonomies', array_values( $taxonomies ) );
}

/*
 * New and edited addresses.
 */

/** wp_insert_post_data and wp_insert_attachment_data: the data is slashed. */
function otv_latin_post_data( array $data, array $postarr ): array {
	$slug = (string) ( $data['post_name'] ?? '' );
	if ( ! get_option( 'otv_latin_slugs' ) || ! otv_has_greek( $slug ) || ! in_array( $data['post_type'], otv_slug_post_types(), true ) ) {
		return $data;
	}
	$latin             = otv_latin_slug( $slug, (string) wp_unslash( $data['post_title'] ) );
	$data['post_name'] = wp_unique_post_slug( $latin, (int) ( $postarr['ID'] ?? 0 ), $data['post_status'], $data['post_type'], (int) $data['post_parent'] );
	return $data;
}
add_filter( 'wp_insert_post_data', 'otv_latin_post_data', 20, 2 );
add_filter( 'wp_insert_attachment_data', 'otv_latin_post_data', 20, 2 );

/** The address the editor shows before the post is saved. */
add_filter(
	'get_sample_permalink',
	static function ( $permalink, $post_id ) {
		if ( get_option( 'otv_latin_slugs' ) && is_array( $permalink ) && in_array( get_post_type( $post_id ), otv_slug_post_types(), true ) ) {
			$permalink[1] = otv_latin_slug( (string) $permalink[1], (string) get_post_field( 'post_title', $post_id, 'raw' ) );
		}
		return $permalink;
	},
	10,
	2
);

/** A term about to be written, new ($term_id 0) or edited. */
function otv_latin_term_data( array $data, string $taxonomy, int $term_id, array $args ): array {
	$slug = (string) ( $data['slug'] ?? '' );
	if ( ! get_option( 'otv_latin_slugs' ) || ! otv_has_greek( $slug ) || ! in_array( $taxonomy, otv_slug_taxonomies(), true ) ) {
		return $data;
	}
	$latin        = otv_latin_slug( $slug, (string) wp_unslash( $data['name'] ) );
	$data['slug'] = wp_unique_term_slug(
		$latin,
		(object) array(
			'taxonomy' => $taxonomy,
			'term_id'  => $term_id,
			'parent'   => (int) ( $args['parent'] ?? 0 ),
		)
	);
	return $data;
}
add_filter( 'wp_insert_term_data', static fn( $data, $taxonomy, $args ) => otv_latin_term_data( $data, $taxonomy, 0, (array) $args ), 20, 3 );
add_filter( 'wp_update_term_data', static fn( $data, $term_id, $taxonomy, $args ) => otv_latin_term_data( $data, $taxonomy, (int) $term_id, (array) $args ), 20, 4 );

/*
 * Authors. A user's address is the same on every site of a network.
 */

/** A nicename is 50 characters at most. */
function otv_latin_nicename( string $nicename, string $display_name = '' ): string {
	// A longer encoded name was cut to fit: take the whole name instead.
	if ( strlen( $nicename ) >= 44 && str_contains( $nicename, '%' ) && '' !== $display_name ) {
		$nicename = $display_name;
	}
	return rtrim( substr( otv_latin_slug( $nicename ), 0, 50 ), '-' );
}

add_filter(
	'pre_user_nicename',
	static fn( $nicename ) => get_option( 'otv_latin_slugs' ) && otv_has_greek( (string) $nicename ) ? otv_latin_nicename( (string) $nicename ) : $nicename,
	20
);

/* A user saved again gets a new address: keep the old one. */
add_action(
	'profile_update',
	static function ( $user_id, $old ) {
		$now = get_userdata( $user_id );
		if ( $now && $now->user_nicename !== $old->user_nicename && otv_has_greek( $old->user_nicename ) ) {
			add_user_meta( $user_id, OTV_OLD_SLUG_META, $old->user_nicename );
		}
	},
	10,
	2
);

add_action(
	'template_redirect',
	static function () {
		$name = is_404() || ( is_feed() && ! get_queried_object() ) ? (string) get_query_var( 'author_name' ) : '';
		if ( '' === $name ) {
			return;
		}
		$old = sanitize_title_with_dashes( rawurldecode( $name ), '', 'save' );
		// blog_id 0: any user of the network, as the address was theirs everywhere.
		// Old nicenames may be stored as typed (capitals, spaces): compare them
		// in the form the request has.
		$users = array();
		foreach ( otv_has_greek( $old ) ? get_users( array( 'blog_id' => 0, 'meta_key' => OTV_OLD_SLUG_META ) ) : array() as $user ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			foreach ( get_user_meta( $user->ID, OTV_OLD_SLUG_META ) as $was ) {
				if ( sanitize_title_with_dashes( (string) $was, '', 'save' ) === $old ) {
					$users = array( $user );
					break 2;
				}
			}
		}
		if ( ! $users ) {
			return;
		}
		$link = get_query_var( 'feed' ) ? get_author_feed_link( $users[0]->ID ) : get_author_posts_url( $users[0]->ID, $users[0]->user_nicename );
		if ( ! get_query_var( 'feed' ) && get_query_var( 'paged' ) > 1 ) {
			$link = user_trailingslashit( trailingslashit( $link ) . $GLOBALS['wp_rewrite']->pagination_base . '/' . (int) get_query_var( 'paged' ), 'paged' );
		}
		wp_safe_redirect( $link, 301 );
		exit;
	},
	1
);

/*
 * Old term addresses. Posts are covered by WordPress itself (_wp_old_slug and
 * the post id in the address); terms are not, and their pages and feeds are
 * more addresses than a list of redirects can name.
 */
add_action(
	'template_redirect',
	static function () {
		// The feed of a term that does not exist is empty, not a 404.
		if ( ! is_404() && ! ( is_feed() && ! get_queried_object() ) ) {
			return;
		}
		foreach ( otv_slug_taxonomies() as $taxonomy ) {
			$object = get_taxonomy( $taxonomy );
			$value  = $object && $object->query_var ? get_query_var( $object->query_var ) : '';
			if ( ! is_string( $value ) || '' === $value ) {
				continue;
			}
			$old   = sanitize_title_with_dashes( basename( rawurldecode( $value ) ), '', 'save' );
			$terms = otv_has_greek( $old ) ? get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 1,
					'meta_key'   => OTV_OLD_SLUG_META, // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value' => $old, // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			) : array();
			$link  = is_array( $terms ) && $terms ? get_term_link( $terms[0] ) : null;
			if ( ! is_string( $link ) ) {
				continue;
			}
			if ( get_query_var( 'feed' ) ) {
				$link = get_term_feed_link( $terms[0]->term_id, $taxonomy );
			} elseif ( get_query_var( 'paged' ) > 1 ) {
				$link = user_trailingslashit( trailingslashit( $link ) . $GLOBALS['wp_rewrite']->pagination_base . '/' . (int) get_query_var( 'paged' ), 'paged' );
			}
			wp_safe_redirect( $link, 301 );
			exit;
		}
	},
	1
);

/** Rows of the settings screen. */
function otv_slug_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Latin addresses', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_latin_slugs" value="1" <?php checked( (bool) get_option( 'otv_latin_slugs' ) ); ?>> <?php esc_html_e( 'Write Greek addresses in Latin characters', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'For posts, terms and authors saved from now on. The ones already there are converted with the command “wp otv latin-slugs”, which also adds redirects.', 'omniatv-theme' ); ?></p>
			<label><input type="checkbox" name="otv_latin_diphthongs" value="1" <?php checked( (bool) get_option( 'otv_latin_diphthongs' ) ); ?>> <?php esc_html_e( 'Write diphthongs by their sound (ου as ou, μπ as b) instead of letter by letter', 'omniatv-theme' ); ?></label>
		</td>
	</tr>
	<?php
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/slugs-cli.php';
}
