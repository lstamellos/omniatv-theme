<?php
/**
 * Contributors of an article besides its author (editing, photos, translation…):
 * a box in the post editor to name them with their role, and a list of them
 * at the end of the article. A name that is a user's gets the user's picture
 * and author page; any other name is shown as typed. Off until
 * "otv_contributors" is on.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Post meta: list of array{role: string, name: string, user: int}. */
const OTV_CONTRIBUTORS_META = '_otv_contributors';

/** The contributors of a post. */
function otv_contributors( int $post_id ): array {
	$list = get_post_meta( $post_id, OTV_CONTRIBUTORS_META, true );
	return is_array( $list ) ? $list : array();
}

/** Users who can write here, as id => the name shown on this site. */
function otv_contributor_users(): array {
	static $names = null;
	if ( null === $names ) {
		$names = array();
		foreach ( get_users( array( 'capability' => 'edit_posts', 'fields' => array( 'ID', 'display_name' ), 'orderby' => 'display_name' ) ) as $user ) {
			$local                   = otv_site_author_name( (int) $user->ID );
			$names[ (int) $user->ID ] = '' !== $local ? $local : $user->display_name;
		}
	}
	return $names;
}

add_action(
	'add_meta_boxes_post',
	static function () {
		if ( get_option( 'otv_contributors' ) ) {
			add_meta_box( 'otv-contributors', __( 'Contributors', 'omniatv-theme' ), 'otv_contributors_meta_box', 'post', 'normal', 'high' );
		}
	}
);

/** One row of the editor box. */
function otv_contributor_row( array $row ): void {
	?>
	<p class="otv-contributor-row" style="display:flex;gap:8px;flex-wrap:wrap">
		<input type="text" name="otv_contributor_role[]" list="otv-contributor-roles" value="<?php echo esc_attr( $row['role'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Role', 'omniatv-theme' ); ?>" aria-label="<?php esc_attr_e( 'Role', 'omniatv-theme' ); ?>" style="flex:1 1 10em">
		<input type="text" name="otv_contributor_name[]" list="otv-contributor-names" value="<?php echo esc_attr( $row['name'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Name', 'omniatv-theme' ); ?>" aria-label="<?php esc_attr_e( 'Name', 'omniatv-theme' ); ?>" style="flex:2 1 14em">
		<button type="button" class="button-link otv-contributor-remove"><?php esc_html_e( 'Remove', 'omniatv-theme' ); ?></button>
	</p>
	<?php
}

/** The editor box. An empty name removes the row on save. */
function otv_contributors_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'otv_contributors', 'otv_contributors_nonce' );
	$rows = otv_contributors( $post->ID );
	echo '<div class="otv-contributor-rows">';
	array_map( 'otv_contributor_row', $rows ? $rows : array( array() ) );
	echo '</div>';
	?>
	<p><button type="button" class="button otv-contributor-add"><?php esc_html_e( 'Add contributor', 'omniatv-theme' ); ?></button></p>
	<p class="description"><?php esc_html_e( 'Shown in a box at the end of the article. Pick a user from the list to show their picture and link, or type any name.', 'omniatv-theme' ); ?></p>
	<datalist id="otv-contributor-roles">
		<?php foreach ( array( __( 'Editing', 'omniatv-theme' ), __( 'Photos', 'omniatv-theme' ), __( 'Video', 'omniatv-theme' ), __( 'Translation', 'omniatv-theme' ), __( 'Research', 'omniatv-theme' ), __( 'Illustration', 'omniatv-theme' ) ) as $role ) : ?>
			<option value="<?php echo esc_attr( $role ); ?>"></option>
		<?php endforeach; ?>
	</datalist>
	<datalist id="otv-contributor-names">
		<?php foreach ( otv_contributor_users() as $name ) : ?>
			<option value="<?php echo esc_attr( $name ); ?>"></option>
		<?php endforeach; ?>
	</datalist>
	<script>
	( function () {
		var box = document.getElementById( 'otv-contributors' );
		box.addEventListener( 'click', function ( event ) {
			var rows = box.querySelector( '.otv-contributor-rows' ), row;
			if ( event.target.closest( '.otv-contributor-add' ) ) {
				row = rows.lastElementChild.cloneNode( true );
				row.querySelectorAll( 'input' ).forEach( function ( input ) { input.value = ''; } );
				rows.appendChild( row ).querySelector( 'input' ).focus();
			} else if ( event.target.closest( '.otv-contributor-remove' ) ) {
				row = event.target.closest( '.otv-contributor-row' );
				// The last row stays, empty, as the one new rows are copied from.
				if ( rows.children.length > 1 ) {
					row.remove();
				} else {
					row.querySelectorAll( 'input' ).forEach( function ( input ) { input.value = ''; } );
				}
			}
		} );
	}() );
	</script>
	<?php
}

add_action(
	'save_post_post',
	static function ( $post_id ) {
		if ( ! isset( $_POST['otv_contributors_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['otv_contributors_nonce'] ) ), 'otv_contributors' )
			|| ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$roles = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['otv_contributor_role'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$names = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['otv_contributor_name'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$users = otv_contributor_users();
		$list  = array();
		foreach ( $names as $i => $name ) {
			if ( '' === $name ) {
				continue;
			}
			$ids    = array_keys( $users, $name, true );
			$list[] = array(
				'role' => (string) ( $roles[ $i ] ?? '' ),
				'name' => $name,
				'user' => 1 === count( $ids ) ? $ids[0] : 0,
			);
		}
		if ( $list ) {
			update_post_meta( $post_id, OTV_CONTRIBUTORS_META, wp_slash( $list ) );
		} else {
			delete_post_meta( $post_id, OTV_CONTRIBUTORS_META );
		}
	}
);

/** The author page of a user with published posts, or ''. */
function otv_contributor_url( int $user_id ): string {
	if ( ! $user_id || ! count_user_posts( $user_id, 'post', true ) ) {
		return '';
	}
	// Molongui points get_author_posts_url() at the post's author.
	return class_exists( '\Molongui\Authorship\Author' )
		? (string) ( new \Molongui\Authorship\Author( $user_id, 'user' ) )->get_archive_url()
		: get_author_posts_url( $user_id );
}

/** The list printed at the end of an article, or ''. */
function otv_contributors_html( int $post_id ): string {
	$rows = otv_contributors( $post_id );
	if ( ! $rows ) {
		return '';
	}
	$items = '';
	foreach ( $rows as $row ) {
		$user = (int) ( $row['user'] ?? 0 );
		$name = (string) ( $row['name'] ?? '' );
		if ( $user ) {
			$local = otv_site_author_name( $user );
			$data  = get_userdata( $user );
			$name  = '' !== $local ? $local : ( $data ? $data->display_name : $name );
		}
		$picture = $user && get_option( 'show_avatars' )
			? (string) get_avatar( $user, 48, '', '', array( 'class' => 'otv-contributors__picture' ) )
			: '<span class="otv-contributors__picture" aria-hidden="true">' . esc_html( mb_substr( $name, 0, 1 ) ) . '</span>';
		$url     = otv_contributor_url( $user );
		$items  .= '<li class="otv-contributors__item">' . $picture . '<span>'
			. ( '' !== (string) ( $row['role'] ?? '' ) ? '<span class="otv-contributors__role">' . esc_html( $row['role'] ) . '</span>' : '' )
			. ( '' !== $url ? '<a class="otv-contributors__name" href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : '<span class="otv-contributors__name">' . esc_html( $name ) . '</span>' )
			. '</span></li>';
	}
	return '<aside class="otv-contributors" aria-labelledby="otv-contributors-title"><h2 class="otv-contributors__title" id="otv-contributors-title">'
		. esc_html__( 'Contributors', 'omniatv-theme' ) . '</h2><ul class="otv-contributors__list">' . $items . '</ul></aside>';
}

/* After the text and what plugins add to it; not in feeds, excerpts or lists. */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! get_option( 'otv_contributors' ) || ! is_singular( 'post' ) || is_feed() || ! in_the_loop()
			|| get_the_ID() !== get_queried_object_id() || doing_filter( 'get_the_excerpt' ) || post_password_required() ) {
			return $content;
		}
		return $content . otv_contributors_html( (int) get_the_ID() );
	},
	20
);

/** Row of the articles tab. */
function otv_contributors_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Contributors of an article', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_contributors" value="1" <?php checked( (bool) get_option( 'otv_contributors' ) ); ?>> <?php esc_html_e( 'Name them in the editor and list them at the end of the article', 'omniatv-theme' ); ?></label>
		</td>
	</tr>
	<?php
}
