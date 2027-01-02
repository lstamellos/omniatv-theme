<?php
/**
 * A different author name on each site of a network (say one per language),
 * for the same user account. Off until "otv_site_author_names" is on; a user
 * without a name for a site keeps the display name of the account.
 *
 * Only what is shown changes: the account, author addresses and posts stay.
 * Guest authors (Molongui) are records of one site and have their own name.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** User meta key of the name on a site: like a user option, per site prefix. */
function otv_author_name_key( int $blog_id = 0 ): string {
	global $wpdb;
	return $wpdb->get_blog_prefix( $blog_id ? $blog_id : get_current_blog_id() ) . 'otv_author_name';
}

/** The user's name for this site, or '' when the account's name applies. */
function otv_site_author_name( int $user_id ): string {
	if ( $user_id < 1 || ! is_multisite() || ! get_option( 'otv_site_author_names' ) ) {
		return '';
	}
	return (string) get_user_meta( $user_id, otv_author_name_key(), true );
}

/**
 * $name, or the user's name for this site if $name is the account's display
 * name. Anything else (a byline of several authors) is left alone.
 *
 * @param mixed $name    Name about to be shown.
 * @param int   $user_id User it belongs to.
 * @return mixed
 */
function otv_localized_name( $name, int $user_id ) {
	$local = otv_site_author_name( $user_id );
	if ( '' === $local ) {
		return $name;
	}
	$user = get_userdata( $user_id );
	return $user && $name === $user->display_name ? $local : $name;
}

/* Molongui: bylines, author boxes, author archives and lists. */
add_filter(
	'molongui_authorship/author/display_name',
	static function ( $name, $author = null ) {
		if ( ! is_object( $author ) || ! method_exists( $author, 'get_type' ) || 'user' !== $author->get_type() ) {
			return $name;
		}
		$local = otv_site_author_name( (int) $author->get_id() );
		return '' === $local ? $name : $local;
	},
	10,
	2
);

/* Core: get_the_author_meta() (also feeds of other plugins, ActivityPub). */
add_filter(
	'get_the_author_display_name',
	static fn( $name, $user_id = 0 ) => otv_localized_name( $name, (int) $user_id ),
	20,
	2
);

/* Core: get_the_author() (feeds, author archive titles). */
add_filter(
	'the_author',
	static function ( $name ) {
		global $authordata;
		return $authordata instanceof WP_User ? otv_localized_name( $name, (int) $authordata->ID ) : $name;
	},
	20
);

/* Core takes the title of an author archive straight from the account. */
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		$author = is_author() ? get_queried_object() : null;
		if ( $author instanceof WP_User && isset( $parts['title'] ) ) {
			$parts['title'] = otv_localized_name( $parts['title'], (int) $author->ID );
		}
		return $parts;
	}
);

/* Yoast SEO: the person in the schema and the author meta tag. */
add_filter(
	'wpseo_schema_person_data',
	static function ( $data, $user_id = 0 ) {
		if ( is_array( $data ) && isset( $data['name'] ) ) {
			$data['name'] = otv_localized_name( $data['name'], (int) $user_id );
		}
		return $data;
	},
	20,
	2
);
add_filter(
	'wpseo_meta_author',
	static function ( $name, $presentation = null ) {
		$user_id = (int) ( $presentation->context->post->post_author ?? 0 );
		return otv_localized_name( $name, $user_id );
	},
	20,
	2
);

/*
 * Molongui writes the shown name on the user object of public pages. Should
 * that object be saved, the name of one site must not become the account's.
 * A display name typed in the profile form is kept.
 */
add_filter(
	'wp_pre_insert_user_data',
	static function ( $data, $update, $user_id ) {
		if ( ! $update || ! is_multisite() || empty( $data['display_name'] ) ) {
			return $data;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- only compared.
		if ( is_admin() && isset( $_POST['display_name'] ) ) {
			return $data;
		}
		$user = get_userdata( (int) $user_id );
		if ( ! $user || $data['display_name'] === $user->display_name ) {
			return $data;
		}
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 50 ) ) as $blog_id ) {
			if ( get_user_meta( (int) $user_id, otv_author_name_key( (int) $blog_id ), true ) === $data['display_name'] ) {
				$data['display_name'] = $user->display_name;
				break;
			}
		}
		return $data;
	},
	20,
	3
);

/*
 * A guest author turned into a user moves from /guest-author/slug/ to
 * /author/slug/. When no guest has the slug anymore, send the old address to
 * the user: same slug, slug with WordPress's "-2" of duplicates removed, or
 * the user's name on this site.
 */
add_action(
	'template_redirect',
	static function () {
		if ( ! get_option( 'otv_site_author_names' ) || ! post_type_exists( 'guest_author' ) ) {
			return;
		}
		$path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH );
		if ( ! preg_match( '~/guest-author/([^/]+)/?$~', $path, $match ) ) {
			return;
		}
		$slug = sanitize_title( $match[1] );
		if ( get_posts( array( 'post_type' => 'guest_author', 'name' => $slug, 'post_status' => 'any', 'fields' => 'ids' ) ) ) {
			return;
		}
		$user = get_user_by( 'slug', $slug );
		if ( ! $user ) {
			$user = get_user_by( 'slug', preg_replace( '/-\d+$/', '', $slug ) );
		}
		if ( ! $user ) {
			$named = get_users( array( 'meta_key' => otv_author_name_key(), 'meta_compare' => 'EXISTS', 'number' => 200 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			foreach ( $named as $candidate ) {
				$name = otv_site_author_name( (int) $candidate->ID );
				if ( $slug === ( get_option( 'otv_latin_slugs' ) ? otv_latin_slug( sanitize_title( $name ), $name ) : sanitize_title( $name ) ) ) {
					$user = $candidate;
					break;
				}
			}
		}
		if ( $user && is_user_member_of_blog( $user->ID ) ) {
			/*
			 * Molongui rewrites get_author_posts_url() to the author of the
			 * post at hand; its Author object gives this user's own address.
			 */
			$url = class_exists( '\Molongui\Authorship\Author' )
				? (string) ( new \Molongui\Authorship\Author( $user->ID, 'user' ) )->get_archive_url()
				: '';
			wp_safe_redirect( '' !== $url ? $url : get_author_posts_url( $user->ID, $user->user_nicename ), 301 );
			exit;
		}
	},
	1
);

/**
 * The site whose media library holds a user's Molongui picture. Molongui keeps
 * the attachment number with the user, for the whole network, but the number
 * means something only in the library it was chosen from.
 */
function otv_author_picture_site( int $image_id, string $url ): int {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( '' === $path ) {
		return 0;
	}
	/* The main site's uploads have no sites/N folder, every other site's do. */
	$folder = preg_match( '~/uploads/sites/(\d+)/~', $path, $match ) ? (int) $match[1] : get_main_site_id();
	switch_to_blog( $folder );
	$file = (string) get_post_meta( $image_id, '_wp_attached_file', true );
	restore_current_blog();
	return '' !== $file && str_ends_with( $path, '/' . $file ) ? $folder : 0;
}

/* A picture chosen on another site of the network, shown here too. */
add_filter(
	'molongui_authorship/get_author_avatar',
	static function ( $value, $id, $type, $size = array(), $context = 'screen' ) {
		if ( 'user' !== $type || ! is_multisite() || ! get_option( 'otv_site_author_names' ) ) {
			return $value;
		}
		$image_id = absint( get_user_meta( (int) $id, 'molongui_author_image_id', true ) );
		if ( ! $image_id ) {
			return $value;
		}
		static $sites = array();
		$url = (string) get_user_meta( (int) $id, 'molongui_author_image_url', true );
		$sites[ $image_id . $url ] ??= otv_author_picture_site( $image_id, $url );
		$site = $sites[ $image_id . $url ];
		if ( ! $site || get_current_blog_id() === $site ) {
			return $value;
		}
		$size = is_array( $size ) && 2 === count( $size ) && $size[0] ? array_map( 'intval', array_values( $size ) ) : 'full';
		switch_to_blog( $site );
		$picture = 'url' === $context
			? (string) wp_get_attachment_image_url( $image_id, $size )
			: (string) wp_get_attachment_image( $image_id, $size );
		/* Core builds a switched site's upload address from this request's site: use the stored one. */
		$wrong = dirname( (string) wp_get_attachment_url( $image_id ) );
		restore_current_blog();
		$picture = str_replace( $wrong . '/', set_url_scheme( dirname( $url ) ) . '/', $picture );
		return '' !== $picture ? $picture : $value;
	},
	20,
	5
);

/** Sites of the network where the names are on. */
function otv_author_name_sites(): array {
	$sites = get_sites( array( 'number' => 50, 'archived' => 0, 'deleted' => 0 ) );
	return array_values( array_filter( $sites, static fn( $site ) => get_blog_option( (int) $site->blog_id, 'otv_site_author_names' ) ) );
}

/** Whether the current user may set the name of $user on a site. */
function otv_can_set_author_name( WP_User $user, int $blog_id ): bool {
	return current_user_can( 'manage_network_users' )
		|| ( get_current_user_id() === $user->ID && is_user_member_of_blog( $user->ID, $blog_id ) );
}

/* One field per site in the user's profile. */
foreach ( array( 'show_user_profile', 'edit_user_profile' ) as $otv_hook ) {
	add_action(
		$otv_hook,
		static function ( $user ) {
			if ( ! is_multisite() || ! get_option( 'otv_site_author_names' ) ) {
				return;
			}
			$sites = array_filter( otv_author_name_sites(), static fn( $site ) => otv_can_set_author_name( $user, (int) $site->blog_id ) );
			if ( ! $sites ) {
				return;
			}
			?>
			<h2><?php esc_html_e( 'Author name per site', 'omniatv-theme' ); ?></h2>
			<p><?php esc_html_e( 'The name shown with this user’s posts on each site. Empty: the display name of the account.', 'omniatv-theme' ); ?></p>
			<table class="form-table" role="presentation">
				<?php foreach ( $sites as $site ) : ?>
					<?php $id = (int) $site->blog_id; ?>
					<tr>
						<th scope="row">
							<label for="otv-author-name-<?php echo (int) $id; ?>"><?php echo esc_html( get_blog_option( $id, 'blogname' ) . ' (' . $site->domain . $site->path . ')' ); ?></label>
						</th>
						<td><input type="text" class="regular-text" maxlength="250" id="otv-author-name-<?php echo (int) $id; ?>" name="otv_author_name[<?php echo (int) $id; ?>]" value="<?php echo esc_attr( (string) get_user_meta( $user->ID, otv_author_name_key( $id ), true ) ); ?>"></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php
		}
	);
}
unset( $otv_hook );

/* Saved with the profile form, after core has checked its nonce. */
foreach ( array( 'personal_options_update', 'edit_user_profile_update' ) as $otv_hook ) {
	add_action(
		$otv_hook,
		static function ( $user_id ) {
			check_admin_referer( 'update-user_' . $user_id );
			$user = get_userdata( (int) $user_id );
			if ( ! $user || ! current_user_can( 'edit_user', $user->ID ) || ! isset( $_POST['otv_author_name'] ) || ! is_array( $_POST['otv_author_name'] ) ) {
				return;
			}
			foreach ( otv_author_name_sites() as $site ) {
				$id = (int) $site->blog_id;
				if ( ! isset( $_POST['otv_author_name'][ $id ] ) || ! otv_can_set_author_name( $user, $id ) ) {
					continue;
				}
				$name = sanitize_text_field( wp_unslash( $_POST['otv_author_name'][ $id ] ) );
				if ( '' === $name ) {
					delete_user_meta( $user->ID, otv_author_name_key( $id ) );
				} else {
					update_user_meta( $user->ID, otv_author_name_key( $id ), wp_slash( $name ) );
				}
			}
		}
	);
}
unset( $otv_hook );

/* The switch on Appearance → Theme settings. */
function otv_author_names_rows(): void {
	if ( ! is_multisite() ) {
		return;
	}
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Author names', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_site_author_names" value="1" <?php checked( (bool) get_option( 'otv_site_author_names' ) ); ?>> <?php esc_html_e( 'Allow a different author name for this site, and show user pictures chosen on other sites', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'For a network with a site per language: each user’s profile then has a name field per site. Old guest author addresses of people who became users lead to their author page.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
