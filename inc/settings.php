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
			'otv_peertube_url',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'esc_url_raw',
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
		register_setting(
			'otv_settings',
			'otv_matomo_site_id',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);
		foreach ( array( 'otv_matomo_db', 'otv_matomo_prefix' ) as $name ) {
			register_setting(
				'otv_settings',
				$name,
				array(
					'type'              => 'string',
					'sanitize_callback' => static fn( $text ) => preg_replace( '/[^A-Za-z0-9_$]/', '', (string) $text ),
					'default'           => '',
				)
			);
		}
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
				<?php otv_design_rows(); ?>
				<tr>
					<th scope="row"><label for="otv-oembed-instances"><?php esc_html_e( 'Fediverse instances to embed', 'omniatv-theme' ); ?></label></th>
					<td>
						<textarea id="otv-oembed-instances" name="otv_oembed_instances" rows="5" class="regular-text" placeholder="peertube.example"><?php echo esc_textarea( (string) get_option( 'otv_oembed_instances', '' ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line (PeerTube, Mastodon and others). A link to a video or post of these instances, on its own line in an article, shows as a player or card. Add only instances you trust.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="otv-peertube-url"><?php esc_html_e( 'Video platform address', 'omniatv-theme' ); ?></label></th>
					<td>
						<input id="otv-peertube-url" type="url" name="otv_peertube_url" class="regular-text" placeholder="https://peertube.example" value="<?php echo esc_attr( (string) get_option( 'otv_peertube_url', '' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Your PeerTube website. It adds “Video platform” to the account menu, and cards that link there can preview the live programme. Empty: neither.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="otv-stream-status"><?php esc_html_e( 'Live programme status URL', 'omniatv-theme' ); ?></label></th>
					<td>
						<input id="otv-stream-status" type="url" name="otv_stream_status_url" class="regular-text" placeholder="https://peertube.example/plugins/linear-tv/router/status" value="<?php echo esc_attr( (string) get_option( 'otv_stream_status_url', '' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Public status address of the PeerTube Linear TV plugin. A card that links to the video platform (see “Video platform address”) then plays a muted preview of the programme, and so does the “Live programme card” block.', 'omniatv-theme' ); ?></p>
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
				<tr>
					<th scope="row"><label for="otv-matomo-site"><?php esc_html_e( 'Matomo: views column', 'omniatv-theme' ); ?></label></th>
					<td>
						<input id="otv-matomo-site" type="number" min="0" name="otv_matomo_site_id" class="small-text" value="<?php echo esc_attr( (string) (int) get_option( 'otv_matomo_site_id', 0 ) ); ?>">
						<p class="description"><?php esc_html_e( 'Matomo site id of this site. Above 0, Posts shows a sortable Views column with the page views Matomo counted. Articles are matched by the post id at the start of their address.', 'omniatv-theme' ); ?></p>
						<p>
							<label for="otv-matomo-db"><?php esc_html_e( 'Matomo database', 'omniatv-theme' ); ?></label>
							<input id="otv-matomo-db" type="text" name="otv_matomo_db" class="regular-text" placeholder="<?php echo esc_attr( DB_NAME ); ?>" value="<?php echo esc_attr( (string) get_option( 'otv_matomo_db', '' ) ); ?>">
							<label for="otv-matomo-prefix"><?php esc_html_e( 'Table prefix', 'omniatv-theme' ); ?></label>
							<input id="otv-matomo-prefix" type="text" name="otv_matomo_prefix" class="regular-text" placeholder="matomo_" value="<?php echo esc_attr( (string) get_option( 'otv_matomo_prefix', '' ) ); ?>">
						</p>
						<p class="description"><?php esc_html_e( 'Empty database: the WordPress one. The WordPress database user needs read access to it.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<?php otv_site_options_rows(); ?>
				<?php otv_inapp_rows(); ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
