<?php
/**
 * Widgets and sidebars (widget areas).
 *
 * - Areas of the theme: before and after the article text (article template), and the social
 *   icons of the new design (header and footer) and the information at the bottom
 *   of the footer.
 * - Areas made under Appearance → Sidebars (option otv_sidebars), placed anywhere
 *   with the Sidebar block in the site editor.
 * - Areas left by the previous theme that still exist in the widget settings stay
 *   registered, so their widgets are kept when switching themes and pages that
 *   show them keep working. They can be renamed or removed.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * The theme's own areas: id => [ name, description ].
 */
function otv_sidebars_builtin(): array {
	return array(
		'otv-article-before' => array( __( 'Before the article text', 'omniatv-theme' ), __( 'Shown on articles, between the share buttons and the text.', 'omniatv-theme' ) ),
		'otv-article-after'  => array( __( 'After the article text', 'omniatv-theme' ), __( 'Shown on articles, after the text and before the share buttons.', 'omniatv-theme' ) ),
		'otv-social'         => array( __( 'Social icons (header and footer)', 'omniatv-theme' ), __( 'Shown under the logo in the footer and, on wider screens, to the right of the topic menu. Meant for a Social Icons block.', 'omniatv-theme' ) ),
		'otv-footer-info'    => array( __( 'Footer information', 'omniatv-theme' ), __( 'Shown at the bottom of the footer, each block in its own column. Meant for ownership, registration numbers and the licence of the content. Write [otv_year] for the current year.', 'omniatv-theme' ) ),
	);
}

/* The current year, in the site's time zone: for a copyright line that stays up to date. */
add_shortcode( 'otv_year', static fn() => esc_html( wp_date( 'Y' ) ) );

/**
 * The areas made by the site: id => [ name, description ].
 */
function otv_sidebars_custom(): array {
	$saved = get_option( 'otv_sidebars', array() );
	$out   = array();
	foreach ( is_array( $saved ) ? $saved : array() as $id => $item ) {
		$id = sanitize_key( (string) $id );
		if ( '' !== $id && is_array( $item ) && ! isset( otv_sidebars_builtin()[ $id ] ) ) {
			$out[ $id ] = array( (string) ( $item[0] ?? $id ), (string) ( $item[1] ?? '' ) );
		}
	}
	return $out;
}

/**
 * Areas in the widget settings that nothing registers (left by the previous theme).
 */
function otv_sidebars_legacy(): array {
	$known = otv_sidebars_builtin() + otv_sidebars_custom();
	$out   = array();
	foreach ( array_keys( (array) get_option( 'sidebars_widgets', array() ) ) as $id ) {
		$id = (string) $id;
		if ( 'wp_inactive_widgets' === $id || 'array_version' === $id || str_starts_with( $id, 'orphaned_widgets' ) || isset( $known[ $id ] ) ) {
			continue;
		}
		$out[ $id ] = array( ucfirst( trim( str_replace( array( '-', '_' ), ' ', preg_replace( '/^td-/', '', $id ) ) ) ), __( 'Kept from the previous theme. Rename or remove it under Appearance → Sidebars.', 'omniatv-theme' ) );
	}
	return $out;
}

add_action(
	'widgets_init',
	static function () {
		$args = array(
			'before_widget'  => '<section id="%1$s" class="otv-widget %2$s">',
			'after_widget'   => '</section>',
			'before_title'   => '<h2 class="otv-widget__title">',
			'after_title'    => '</h2>',
			'before_sidebar' => '',
			'after_sidebar'  => '',
		);
		$builtin = otv_sidebars_builtin();
		$used    = (array) get_option( 'sidebars_widgets', array() );
		foreach ( array( 'otv-article-before', 'otv-article-after' ) as $id ) {
			// The "Before/After article" template parts do the same job in the site editor.
			if ( empty( $used[ $id ] ) ) {
				unset( $builtin[ $id ] );
			}
		}
		foreach ( $builtin + otv_sidebars_custom() + otv_sidebars_legacy() as $id => $item ) {
			register_sidebar( array( 'id' => $id, 'name' => $item[0], 'description' => $item[1] ) + $args );
		}
	}
);

/**
 * The Sidebar block's area list in the editor: every registered area, by name.
 */
add_filter(
	'otv_block_editor_defs',
	static function ( array $defs ) {
		if ( isset( $defs['omniatv/sidebar'] ) ) {
			$labels = array( '' => __( '— Choose —', 'omniatv-theme' ) );
			foreach ( $GLOBALS['wp_registered_sidebars'] as $id => $sidebar ) {
				$labels[ $id ] = $sidebar['name'];
			}
			$defs['omniatv/sidebar']['attributes']['sidebar']['enum']   = array_map( 'strval', array_keys( $labels ) );
			$defs['omniatv/sidebar']['attributes']['sidebar']['labels'] = $labels;
		}
		return $defs;
	}
);

/*
 * Appearance → Sidebars: make, rename and remove areas.
 */
add_action(
	'admin_menu',
	static function () {
		add_theme_page( __( 'Sidebars', 'omniatv-theme' ), __( 'Sidebars', 'omniatv-theme' ), 'edit_theme_options', 'otv-sidebars', 'otv_sidebars_page' );
	}
);

add_action(
	'admin_post_otv_sidebars',
	static function () {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'omniatv-theme' ), 403 );
		}
		check_admin_referer( 'otv_sidebars' );
		$post    = wp_unslash( $_POST );
		$current = otv_sidebars_custom() + otv_sidebars_legacy();
		$saved   = array();
		$removed = array();

		foreach ( $current as $id => $item ) {
			if ( ! empty( $post['remove'][ $id ] ) ) {
				$removed[] = $id;
				continue;
			}
			$name         = sanitize_text_field( (string) ( $post['name'][ $id ] ?? $item[0] ) );
			$saved[ $id ] = array( '' === $name ? $item[0] : $name, sanitize_text_field( (string) ( $post['description'][ $id ] ?? $item[1] ) ) );
		}

		$new = sanitize_text_field( (string) ( $post['new_name'] ?? '' ) );
		if ( '' !== $new ) {
			$base = 'otv-' . ( sanitize_title( remove_accents( $new ) ) ?: 'sidebar' );
			$id   = $base;
			for ( $i = 2; isset( $saved[ $id ] ) || isset( otv_sidebars_builtin()[ $id ] ) || in_array( $id, $removed, true ); $i++ ) {
				$id = $base . '-' . $i;
			}
			$saved[ $id ] = array( $new, sanitize_text_field( (string) ( $post['new_description'] ?? '' ) ) );
		}
		update_option( 'otv_sidebars', $saved );

		/* The widgets of a removed area are kept as inactive widgets. */
		if ( $removed ) {
			$widgets = wp_get_sidebars_widgets();
			foreach ( $removed as $id ) {
				$widgets['wp_inactive_widgets'] = array_merge( $widgets['wp_inactive_widgets'] ?? array(), (array) ( $widgets[ $id ] ?? array() ) );
				unset( $widgets[ $id ] );
			}
			wp_set_sidebars_widgets( $widgets );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'otv-sidebars', 'updated' => 1 ), admin_url( 'themes.php' ) ) );
		exit;
	}
);

function otv_sidebars_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$widgets = wp_get_sidebars_widgets();
	$count   = static fn( $id ) => count( (array) ( $widgets[ $id ] ?? array() ) );
	$groups  = array(
		'builtin' => otv_sidebars_builtin(),
		'custom'  => otv_sidebars_custom(),
		'legacy'  => otv_sidebars_legacy(),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Sidebars', 'omniatv-theme' ); ?></h1>
		<p><?php esc_html_e( 'Sidebars are areas that hold widgets. Fill them under Appearance → Widgets and place them on pages and templates with the Sidebar block in the site editor.', 'omniatv-theme' ); ?></p>
		<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Sidebars saved.', 'omniatv-theme' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="otv_sidebars">
			<?php wp_nonce_field( 'otv_sidebars' ); ?>
			<table class="widefat striped" style="max-width:960px">
				<thead><tr>
					<th><?php esc_html_e( 'Name', 'omniatv-theme' ); ?></th>
					<th><?php esc_html_e( 'Description', 'omniatv-theme' ); ?></th>
					<th><?php esc_html_e( 'ID', 'omniatv-theme' ); ?></th>
					<th><?php esc_html_e( 'Widgets', 'omniatv-theme' ); ?></th>
					<th><?php esc_html_e( 'Remove', 'omniatv-theme' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $groups as $group => $items ) : ?>
					<?php foreach ( $items as $id => $item ) : ?>
						<tr>
							<?php if ( 'builtin' === $group ) : ?>
								<td><strong><?php echo esc_html( $item[0] ); ?></strong></td>
								<td><?php echo esc_html( $item[1] ); ?></td>
							<?php else : ?>
								<td><input type="text" class="regular-text" style="width:100%" name="name[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $item[0] ); ?>"></td>
								<td><input type="text" class="regular-text" style="width:100%" name="description[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $item[1] ); ?>"></td>
							<?php endif; ?>
							<td><code><?php echo esc_html( $id ); ?></code></td>
							<td><?php echo (int) $count( $id ); ?></td>
							<td><?php if ( 'builtin' !== $group ) : ?><input type="checkbox" name="remove[<?php echo esc_attr( $id ); ?>]" value="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: sidebar name */ __( 'Remove %s', 'omniatv-theme' ), $item[0] ) ); ?>"><?php endif; ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endforeach; ?>
				<tr>
					<td><input type="text" class="regular-text" style="width:100%" name="new_name" placeholder="<?php esc_attr_e( 'New sidebar name', 'omniatv-theme' ); ?>"></td>
					<td><input type="text" class="regular-text" style="width:100%" name="new_description" placeholder="<?php esc_attr_e( 'Description (optional)', 'omniatv-theme' ); ?>"></td>
					<td colspan="3"></td>
				</tr>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'The widgets of a removed sidebar are kept under "Inactive widgets". Sidebars of the theme cannot be removed.', 'omniatv-theme' ); ?></p>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
