<?php
/**
 * Popups (Theme settings): written in the block editor, shown once a reader has
 * been on the page for a few seconds. Publishing one turns it on; a draft or a
 * scheduled one waits. Styles and script load only on pages that have a popup.
 *
 * Which popup a reader has closed is remembered in their browser, so pages stay
 * cacheable. Only one popup shows on a page.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

function otv_popups_on(): bool {
	return (bool) get_option( 'otv_popups' );
}

/** Meta key => default, for a popup that was never saved with the box. */
function otv_popup_fields(): array {
	return array(
		'front'      => '1',
		'posts'      => '1',
		'everywhere' => '',
		'pages'      => '',
		'position'   => 'bottom',
		'delay'      => '2',
		'days'       => '7',
		'until'      => '',
		'heading'    => '1',
	);
}

function otv_popup_field( int $id, string $name ): string {
	return metadata_exists( 'post', $id, '_otv_popup_' . $name )
		? (string) get_post_meta( $id, '_otv_popup_' . $name, true )
		: otv_popup_fields()[ $name ];
}

add_action(
	'init',
	static function () {
		if ( ! otv_popups_on() ) {
			return;
		}
		register_post_type(
			'otv_popup',
			array(
				'labels'          => array(
					'name'          => __( 'Popups', 'omniatv-theme' ),
					'singular_name' => __( 'Popup', 'omniatv-theme' ),
					'add_new_item'  => __( 'Add popup', 'omniatv-theme' ),
					'edit_item'     => __( 'Edit popup', 'omniatv-theme' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => true,
				'menu_icon'       => 'dashicons-megaphone',
				'menu_position'   => 25,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => array( 'title', 'editor', 'revisions', 'page-attributes' ),
			)
		);
	}
);

add_action(
	'add_meta_boxes_otv_popup',
	static function () {
		add_meta_box( 'otv-popup', __( 'Where and when', 'omniatv-theme' ), 'otv_popup_box', 'otv_popup', 'side', 'high' );
	}
);

function otv_popup_box( WP_Post $post ): void {
	$value = static fn( string $name ): string => otv_popup_field( $post->ID, $name );
	$check = static function ( string $name, string $label ) use ( $value ): void {
		printf( '<p><label><input type="checkbox" name="otv_popup[%s]" value="1" %s> %s</label></p>', esc_attr( $name ), checked( '1', $value( $name ), false ), esc_html( $label ) );
	};
	$input = static function ( string $name, string $label, string $attributes ) use ( $value ): void {
		printf( '<p><label>%s<br><input name="otv_popup[%s]" value="%s" %s></label></p>', esc_html( $label ), esc_attr( $name ), esc_attr( $value( $name ) ), $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed attributes.
	};
	wp_nonce_field( 'otv_popup', 'otv_popup_nonce' );
	$check( 'front', __( 'Front page', 'omniatv-theme' ) );
	$check( 'posts', __( 'Articles', 'omniatv-theme' ) );
	$check( 'everywhere', __( 'Every page', 'omniatv-theme' ) );
	$input( 'pages', __( 'Also these pages (ids or slugs, with commas)', 'omniatv-theme' ), 'type="text" class="widefat"' );
	echo '<p><label>' . esc_html__( 'Position', 'omniatv-theme' ) . '<br><select name="otv_popup[position]">';
	foreach (
		array(
			'bottom' => __( 'Bottom of the window', 'omniatv-theme' ),
			'top'    => __( 'Top of the window', 'omniatv-theme' ),
			'center' => __( 'Middle, over a dimmed page', 'omniatv-theme' ),
		) as $key => $label
	) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $key, $value( 'position' ), false ), esc_html( $label ) );
	}
	echo '</select></label></p>';
	$input( 'delay', __( 'Seconds before it shows', 'omniatv-theme' ), 'type="number" min="0" class="small-text"' );
	$input( 'days', __( 'Days until it returns after being closed (0: on every page)', 'omniatv-theme' ), 'type="number" min="0" class="small-text"' );
	$input( 'until', __( 'Last day (empty: no end)', 'omniatv-theme' ), 'type="date"' );
	$check( 'heading', __( 'Show the title', 'omniatv-theme' ) );
	if ( 'auto-draft' !== $post->post_status ) {
		printf(
			'<p><a href="%s" target="_blank" rel="noopener">%s</a></p>',
			esc_url( add_query_arg( 'otv_popup_preview', $post->ID, home_url( '/' ) ) ),
			esc_html__( 'Preview on the front page (save first)', 'omniatv-theme' )
		);
	}
}

add_action(
	'save_post_otv_popup',
	static function ( $id ) {
		if ( ! isset( $_POST['otv_popup_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['otv_popup_nonce'] ), 'otv_popup' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$sent = array_map( 'sanitize_text_field', array_filter( (array) wp_unslash( $_POST['otv_popup'] ?? array() ), 'is_string' ) );
		foreach ( otv_popup_fields() as $name => $default ) {
			$value = $sent[ $name ] ?? '';
			if ( in_array( $name, array( 'front', 'posts', 'everywhere', 'heading' ), true ) ) {
				$value = $value ? '1' : '';
			} elseif ( 'position' === $name ) {
				$value = in_array( $value, array( 'bottom', 'top', 'center' ), true ) ? $value : $default;
			} elseif ( in_array( $name, array( 'delay', 'days' ), true ) ) {
				$value = '' === $value ? $default : (string) absint( $value );
			} elseif ( 'until' === $name ) {
				$value = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
			}
			update_post_meta( $id, '_otv_popup_' . $name, $value );
		}
	}
);

/** The moment a popup stops (Unix time), 0 without a last day. */
function otv_popup_end( int $id ): int {
	$day = otv_popup_field( $id, 'until' );
	$end = '' === $day ? false : date_create_immutable( $day . ' 23:59:59', wp_timezone() );
	return $end ? $end->getTimestamp() : 0;
}

/** Whether the popup belongs on the page being viewed. */
function otv_popup_matches( int $id ): bool {
	$end = otv_popup_end( $id );
	if ( $end && $end < time() ) {
		return false;
	}
	if ( otv_popup_field( $id, 'everywhere' )
		|| ( otv_popup_field( $id, 'front' ) && is_front_page() )
		|| ( otv_popup_field( $id, 'posts' ) && is_singular( 'post' ) ) ) {
		return true;
	}
	$pages = array_filter( array_map( 'trim', explode( ',', otv_popup_field( $id, 'pages' ) ) ) );
	return $pages && is_page( $pages );
}

/** The popups of this page, or the one being previewed. */
function otv_page_popups(): array {
	if ( ! otv_popups_on() || is_admin() || is_feed() || is_embed() || otv_maintenance_active() ) {
		return array();
	}
	$preview = absint( $_GET['otv_popup_preview'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $preview && current_user_can( 'edit_post', $preview ) && 'otv_popup' === get_post_type( $preview ) ) {
		return array( get_post( $preview ) );
	}
	/* Never in the way of a payment or of an account. */
	if ( function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return array();
	}
	$popups = get_posts(
		array(
			'post_type'      => 'otv_popup',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
		)
	);
	return array_values( array_filter( $popups, static fn( $popup ) => otv_popup_matches( $popup->ID ) ) );
}

/*
 * Rendered before the head is printed, so the styles of the blocks inside get
 * loaded with the rest; printed at the end of the page.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$popups = otv_page_popups();
		if ( ! $popups ) {
			return;
		}
		$preview = isset( $_GET['otv_popup_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$html    = '';
		foreach ( $popups as $popup ) {
			$id       = $popup->ID;
			$position = otv_popup_field( $id, 'position' );
			$title    = otv_popup_field( $id, 'heading' ) ? get_the_title( $popup ) : '';
			$html    .= sprintf(
				'<dialog class="otv-popup otv-popup--%1$s" data-id="%2$d" data-delay="%3$d" data-days="%4$d" data-end="%5$d" aria-label="%6$s"><button type="button" class="otv-popup__close" aria-label="%7$s">&times;</button><div class="otv-popup__body">%8$s%9$s</div></dialog>',
				esc_attr( $position ),
				$id,
				$preview ? 0 : (int) otv_popup_field( $id, 'delay' ),
				$preview ? 0 : (int) otv_popup_field( $id, 'days' ),
				$preview ? 0 : otv_popup_end( $id ),
				esc_attr( wp_strip_all_tags( get_the_title( $popup ) ) ),
				esc_attr__( 'Close', 'omniatv-theme' ),
				'' !== $title ? '<h2 class="otv-popup__title">' . esc_html( wp_strip_all_tags( $title ) ) . '</h2>' : '',
				do_shortcode( do_blocks( $popup->post_content ) )
			);
		}
		wp_enqueue_style( 'omniatv-popup', OTV_URI . '/assets/css/popup.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/popup.css' ) );
		wp_enqueue_script( 'omniatv-popup', OTV_URI . '/assets/js/popup.js', array(), otv_asset_version( 'assets/js/popup.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		add_action(
			'wp_footer',
			static function () use ( $html ) {
				echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above; the content is the editor's.
			},
			5
		);
	},
	20
);

/** The settings row (called from the Theme settings screen). */
function otv_popup_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Popups', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_popups" value="1" <?php checked( otv_popups_on() ); ?>> <?php esc_html_e( 'Show popups', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Adds “Popups” to the menu of the dashboard. Each is written in the block editor and says where, when and how often it shows. A reader sees at most one per page, never on the cart, checkout or account pages. If a cache or CDN keeps copies of pages, empty it after publishing.', 'omniatv-theme' ); ?></p>
			<?php if ( otv_popups_on() ) : ?>
				<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=otv_popup' ) ); ?>"><?php esc_html_e( 'Edit the popups', 'omniatv-theme' ); ?></a></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}
