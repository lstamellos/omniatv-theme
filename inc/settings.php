<?php
/**
 * Appearance → Theme settings: Fediverse instances that may be embedded
 * (option otv_oembed_instances) and feed content (option otv_feed_media).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		register_setting(
			'otv_settings',
			'otv_oembed_instances',
			array(
				'type'              => 'string',
				'sanitize_callback' => static fn( $text ) => implode( "\n", otv_share_domains( (string) $text ) ),
				'default'           => '',
			)
		);
		register_setting(
			'otv_settings',
			'otv_stream_status_url',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'esc_url_raw',
				'default'           => '',
			)
		);
		register_setting(
			'otv_settings',
			'otv_stream_page_url',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'esc_url_raw',
				'default'           => '',
			)
		);
		register_setting(
			'otv_settings',
			'otv_feed_media',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static fn( $on ) => $on ? '1' : '',
				'default'           => false,
			)
		);
	}
);

/* The screen is for whoever may edit the theme options; saving it too (options.php asks for manage_options otherwise). */
add_filter( 'option_page_capability_otv_settings', static fn() => 'edit_theme_options' );

add_action(
	'admin_menu',
	static function () {
		add_theme_page( __( 'Theme settings', 'omniatv-theme' ), __( 'Theme settings', 'omniatv-theme' ), 'edit_theme_options', 'otv-settings', 'otv_settings_page' );
	}
);

function otv_settings_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Theme settings', 'omniatv-theme' ); ?></h1>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'otv_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="otv-oembed-instances"><?php esc_html_e( 'Fediverse instances to embed', 'omniatv-theme' ); ?></label></th>
					<td>
						<textarea id="otv-oembed-instances" name="otv_oembed_instances" rows="5" class="regular-text" placeholder="peertube.example"><?php echo esc_textarea( (string) get_option( 'otv_oembed_instances', '' ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line (PeerTube, Mastodon and others). A link to a video or post of these instances, on its own line in an article, shows as a player or card. Add only instances you trust.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="otv-stream-status"><?php esc_html_e( 'Live programme status URL', 'omniatv-theme' ); ?></label></th>
					<td>
						<input id="otv-stream-status" type="url" name="otv_stream_status_url" class="regular-text" placeholder="https://peertube.example/plugins/linear-tv/router/status" value="<?php echo esc_attr( (string) get_option( 'otv_stream_status_url', '' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Public status address of the PeerTube Linear TV plugin. A card that links to the video platform (setting otv_peertube_url) then plays a muted preview of the programme, and so does the “Live programme card” block.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="otv-stream-page"><?php esc_html_e( 'Live programme page', 'omniatv-theme' ); ?></label></th>
					<td>
						<input id="otv-stream-page" type="url" name="otv_stream_page_url" class="regular-text" placeholder="https://peertube.example/p/tv" value="<?php echo esc_attr( (string) get_option( 'otv_stream_page_url', '' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Where a click on the video preview leads. Empty: the /p/tv page of the status address above.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Feeds', 'omniatv-theme' ); ?></th>
					<td>
						<label><input type="checkbox" name="otv_feed_media" value="1" <?php checked( (bool) get_option( 'otv_feed_media' ) ); ?>> <?php esc_html_e( 'Show the featured image and the subtitle above the text', 'omniatv-theme' ); ?></label>
						<p class="description"><?php esc_html_e( 'Applies to feeds that carry the full text of articles.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<?php otv_views_settings_rows(); ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
