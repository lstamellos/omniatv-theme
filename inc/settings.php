<?php
/**
 * Appearance → Theme settings: the screen and the list of its options.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every option of the settings screen: name => type, sanitize callback, default.
 * The share buttons have their own group (inc/share.php).
 */
function otv_settings_table(): array {
	$flag  = array( 'boolean', static fn( $on ) => $on ? '1' : '', false );
	$id    = array( 'integer', 'absint', 0 );
	$url   = array( 'string', 'esc_url_raw', '' );
	$text  = array( 'string', 'sanitize_text_field', '' );
	$table = array( 'string', static fn( $name ) => preg_replace( '/[^A-Za-z0-9_$]/', '', (string) $name ), '' );

	return array(
		/* New design. */
		'otv_design'                => array( 'string', static fn( $v ) => 'tiles' === $v ? 'tiles' : '', '' ),
		'otv_topics_mode'           => array( 'string', static fn( $v ) => in_array( $v, array( 'total', 'active', 'recent', 'manual' ), true ) ? $v : 'active', 'active' ),
		'otv_topics_days'           => array( 'integer', 'absint', 90 ),
		'otv_topics_min'            => array( 'integer', 'absint', 5 ),
		'otv_topics_manual'         => $text,
		'otv_lead_sticky_only'      => $flag,
		'otv_hidden_topics'         => $text,
		'otv_topics_page'           => $id,
		'otv_logo_light'            => $url,
		'otv_support_url'           => $url,
		'otv_support_product'       => $id,
		/* Video, embeds, feeds, reading. */
		'otv_reading'               => $flag,
		'otv_oembed_instances'      => array( 'string', static fn( $list ) => implode( "\n", otv_share_domains( (string) $list ) ), '' ),
		'otv_peertube_url'          => $url,
		'otv_stream_status_url'     => $url,
		'otv_stream_page_url'       => $url,
		'otv_feed_media'            => $flag,
		/* Statistics and site behaviour. */
		'otv_matomo_site_id'        => $id,
		'otv_matomo_db'             => $table,
		'otv_matomo_prefix'         => $table,
		'otv_matomo_tracking'       => $flag,
		'otv_matomo_url'            => $url,
		'otv_liveblog_archive_days' => $id,
		'otv_webp_sizes'            => $flag,
		'otv_campaign_category'     => array( 'string', 'sanitize_title', '' ),
		'otv_yoast_no_wordcount'    => $flag,
		'otv_single_signin'         => $flag,
		'otv_signin_text'           => $text,
		'otv_hide_memberships'      => $flag,
		'otv_posts_no_sticky'       => $flag,
		'otv_shop_page_content'     => $flag,
		'otv_mobile_bar'            => $flag,
		/* Forum (WP Discourse). */
		'otv_forum_full'            => array( 'string', static fn( $v ) => in_array( $v, array( 'chosen', 'all' ), true ) ? $v : '', '' ),
		'otv_forum_full_posts'      => array( 'string', static fn( $list ) => implode( "\n", otv_forum_ids( (string) $list ) ), '' ),
		'otv_forum_comments'        => $flag,
		'otv_forum_reply'           => $flag,
		'otv_forum_topic_image'     => $flag,
		'otv_forum_since'           => array( 'string', static fn( $day ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $day ) ? (string) $day : '', '' ),
		/* WooCommerce. */
		'otv_account_cart'          => $flag,
		'otv_subscription_form'     => $flag,
		'otv_sub_role_fix'          => $flag,
		'otv_sub_expire_first'      => $flag,
		'otv_switch_plans'          => array( 'string', static fn( $lines ) => implode( "\n", array_map( static fn( $p, $product ) => $product . ' ' . implode( ' ', $p ), otv_switch_parse( (string) $lines ), array_keys( otv_switch_parse( (string) $lines ) ) ) ), '' ),
		'otv_site_author_names'     => $flag,
		/* In-app browser notice. */
		'otv_inapp_banner'          => $flag,
		'otv_inapp_account'         => $flag,
		'otv_inapp_message'         => $text,
		'otv_inapp_button'          => $text,
		'otv_inapp_hint'            => $text,
		'otv_inapp_icon'            => array(
			'string',
			static function ( $value ) {
				$value = sanitize_key( (string) $value );
				return ( 'custom' === $value || isset( otv_inapp_icons()[ $value ] ) ) ? $value : '';
			},
			'external',
		),
		'otv_inapp_icon_id'         => $id,
	);
}

add_action(
	'admin_init',
	static function () {
		foreach ( otv_settings_table() as $name => $setting ) {
			register_setting(
				'otv_settings',
				$name,
				array(
					'type'              => $setting[0],
					'sanitize_callback' => $setting[1],
					'default'           => $setting[2],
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
					<th scope="row"><?php esc_html_e( 'Reader view and printing', 'omniatv-theme' ); ?></th>
					<td>
						<label><input type="checkbox" name="otv_reading" value="1" <?php checked( (bool) get_option( 'otv_reading' ) ); ?>> <?php esc_html_e( 'Complete articles in reader views, and clean printing', 'omniatv-theme' ); ?></label>
						<p class="description"><?php esc_html_e( 'The browser’s reader view also gets the subtitle, the picture, the date, the categories, the source and the tags. A printed page leaves out menus, buttons, forms and related articles, and uses the light colours.', 'omniatv-theme' ); ?></p>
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
				<?php otv_author_names_rows(); ?>
				<?php otv_forum_rows(); ?>
				<?php otv_inapp_rows(); ?>
				<?php otv_mobile_bar_rows(); ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
