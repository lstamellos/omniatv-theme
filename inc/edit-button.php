<?php
/**
 * An "edit" button on the article cards, for signed-in people, only on the
 * articles each may edit (setting "otv_edit_button", off by default).
 *
 * The articles linked on a page are noted as their addresses are asked for, and
 * those the user may edit are listed for assets/js/edit-button.js.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Whether this request is a page view that gets the button. */
function otv_edit_button_wanted(): bool {
	return ! is_admin() && ! is_feed() && ! is_embed() && is_user_logged_in() && current_user_can( 'edit_posts' ) && get_option( 'otv_edit_button' );
}

/**
 * The posts whose address was asked for during this page view.
 *
 * @return array<int,string> Addresses by post ID.
 */
function otv_edit_button_posts( int $id = 0, string $url = '' ): array {
	static $posts = array();
	if ( $id ) {
		$posts[ $id ] = $url;
	}
	return $posts;
}

add_filter(
	'post_link',
	static function ( $url, $post ) {
		// Only from the page's own rendering on, not while WordPress finds the request.
		if ( did_action( 'template_redirect' ) && otv_edit_button_wanted() ) {
			otv_edit_button_posts( (int) $post->ID, (string) $url );
		}
		return $url;
	},
	PHP_INT_MAX,
	2
);

add_action(
	'wp_footer',
	static function () {
		if ( ! otv_edit_button_wanted() ) {
			return;
		}
		$editable = array();
		foreach ( otv_edit_button_posts() as $id => $url ) {
			if ( current_user_can( 'edit_post', $id ) ) {
				$editable[ $url ] = (string) get_edit_post_link( $id, 'raw' );
			}
		}
		if ( ! $editable ) {
			return;
		}
		$data = array(
			'label' => __( 'Edit article', 'omniatv-theme' ),
			'posts' => $editable,
		);
		echo '<style>.otv-edit{position:absolute;z-index:80;display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:#111;color:#fff;border:2px solid #fff;font-size:17px;line-height:1;text-decoration:none;box-shadow:0 2px 8px rgba(0,0,0,.35)}.otv-edit:hover,.otv-edit:focus{color:#fff;background:#000}.otv-edit[hidden]{display:none}@media print{.otv-edit{display:none}}</style>';
		wp_print_inline_script_tag( 'window.otvEditButton = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';' );
		wp_print_script_tag( array( 'src' => OTV_URI . '/assets/js/edit-button.js?ver=' . otv_asset_version( 'assets/js/edit-button.js' ) ) );
	},
	60
);

/** Row of the articles tab. */
function otv_edit_button_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Edit button on articles', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_edit_button" value="1" <?php checked( (bool) get_option( 'otv_edit_button' ) ); ?>> <?php esc_html_e( 'Show it on the article cards', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Appears when the pointer is over a card, only for signed-in people and only on the articles they may edit. Touch screens have no pointer, so it does not show there.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
