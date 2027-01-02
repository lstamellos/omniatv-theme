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
	$color = array( 'string', static fn( $value ) => (string) sanitize_hex_color( trim( (string) $value ) ), '' );
	$table = array( 'string', static fn( $name ) => preg_replace( '/[^A-Za-z0-9_$]/', '', (string) $name ), '' );

	return array(
		/* New design. */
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
		'otv_stream_no_subtitles'   => $flag,
		'otv_feed_media'            => $flag,
		/* Statistics and site behaviour. */
		'otv_matomo_site_id'        => $id,
		'otv_matomo_db'             => $table,
		'otv_matomo_prefix'         => $table,
		'otv_matomo_tracking'       => $flag,
		'otv_matomo_url'            => $url,
		'otv_matomo_consent'        => array( 'string', static fn( $v ) => in_array( $v, array( 'only', 'cookieless' ), true ) ? $v : '', '' ),
		'otv_matomo_own'            => $flag,
		/* Cookie consent. */
		'otv_consent'               => $flag,
		'otv_consent_own'           => $flag,
		'otv_cookie_list_own'       => $flag,
		'otv_consent_embeds'        => $flag,
		'otv_consent_ignore_gpc'    => $flag,
		'otv_consent_title'         => $text,
		'otv_consent_message'       => array( 'string', 'sanitize_textarea_field', '' ),
		'otv_consent_position'      => array( 'string', static fn( $v ) => 'bar' === $v ? 'bar' : '', '' ),
		'otv_consent_days'          => $id,
		'otv_consent_version'       => $id,
		'otv_consent_hosts'         => array( 'string', 'sanitize_textarea_field', '' ),
		'otv_consent_scripts'       => array( 'string', 'sanitize_textarea_field', '' ),
		'otv_consent_skip'          => array( 'string', 'sanitize_textarea_field', '' ),
		'otv_consent_cookie_page'   => $id,
		'otv_consent_intro'         => array( 'string', static fn( $html ) => wp_kses_post( (string) $html ), '' ),
		'otv_consent_cookies'       => array( 'string', 'sanitize_textarea_field', '' ),
		'otv_data_requests'         => $flag,
		'otv_liveblog_archive_days' => $id,
		'otv_webp_sizes'            => $flag,
		'otv_campaign_category'     => array( 'string', 'sanitize_title', '' ),
		'otv_yoast_no_wordcount'    => $flag,
		'otv_single_signin'         => $flag,
		'otv_signin_text'           => $text,
		'otv_hide_memberships'      => $flag,
		'otv_posts_no_sticky'       => $flag,
		'otv_edit_button'           => $flag,
		'otv_contributors'          => $flag,
		'otv_pagination_position'   => array( 'string', static fn( $v ) => in_array( $v, array( 'top', 'both' ), true ) ? $v : '', '' ),
		'otv_shop_page_content'     => $flag,
		'otv_mobile_bar'            => $flag,
		'otv_maintenance'           => $flag,
		'otv_emails_off'            => $flag,
		'otv_popups'                => $flag,
		/* Sign-in page. */
		'otv_login_style'           => $flag,
		'otv_login_logo'            => $url,
		'otv_login_link'            => $url,
		'otv_login_remember'        => $flag,
		'otv_login_bg_image'        => $url,
		'otv_login_bg'              => $color,
		'otv_login_text'            => $color,
		'otv_login_accent'          => $color,
		'otv_login_css'             => array( 'string', static fn( $css ) => trim( wp_strip_all_tags( (string) $css ) ), '' ),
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
		'otv_credit_main_author'    => $flag,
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
		/* Search engines. */
		'otv_news_sitemap'          => $flag,
		'otv_news_name'             => $text,
		'otv_video_seo'             => $flag,
		'otv_hreflang'              => $flag,
		'otv_home_h1'               => $flag,
		'otv_category_addresses'    => $flag,
		'otv_auto_alt'              => $flag,
		'otv_archive_descriptions'  => $flag,
		/* Latin addresses (inc/slugs.php). */
		'otv_latin_slugs'           => $flag,
		'otv_latin_diphthongs'      => $flag,
		/* WP Telegram (inc/telegram.php). */
		'otv_telegram_once'         => $flag,
		/* Checks before publishing (inc/checklist.php). */
		'otv_checks'                => array( 'array', 'otv_checks_sanitize', array() ),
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

/**
 * The tabs of the screen: slug => label and the functions that print its rows.
 * A tab whose rows print nothing (the forum, without WP Discourse) is left out.
 * The share buttons are a tab with a form of its own (inc/share.php).
 */
function otv_settings_tabs(): array {
	return array(
		'home'        => array( __( 'Look and front page', 'omniatv-theme' ), array( 'otv_design_rows', 'otv_posts_page_rows', 'otv_pagination_rows', 'otv_popup_rows' ) ),
		'articles'    => array( __( 'Articles', 'omniatv-theme' ), array( 'otv_feed_reading_rows', 'otv_author_names_rows', 'otv_author_credit_rows', 'otv_article_rows', 'otv_checklist_rows', 'otv_telegram_rows', 'otv_contributors_rows', 'otv_edit_button_rows' ) ),
		'seo'         => array( __( 'Search engines', 'omniatv-theme' ), array( 'otv_seo_rows', 'otv_slug_rows' ) ),
		'video'       => array( __( 'Video and embeds', 'omniatv-theme' ), array( 'otv_video_rows' ) ),
		'share'       => array( __( 'Share buttons', 'omniatv-theme' ), array() ),
		'forum'       => array( __( 'Forum', 'omniatv-theme' ), array( 'otv_forum_rows' ) ),
		'woocommerce' => array( 'WooCommerce', array( 'otv_woocommerce_rows' ) ),
		'phones'      => array( __( 'Phones', 'omniatv-theme' ), array( 'otv_mobile_bar_rows', 'otv_inapp_rows' ) ),
		'signin'      => array( __( 'Sign-in page', 'omniatv-theme' ), array( 'otv_login_rows' ) ),
		'cookies'     => array( __( 'Cookies', 'omniatv-theme' ), array( 'otv_consent_rows', 'otv_cookie_list_rows', 'otv_data_request_rows' ) ),
		'statistics'  => array( __( 'Statistics', 'omniatv-theme' ), array( 'otv_matomo_views_rows', 'otv_matomo_tracking_rows' ) ),
		'maintenance' => array( __( 'Maintenance', 'omniatv-theme' ), array( 'otv_maintenance_rows', 'otv_email_rows' ) ),
	);
}

/**
 * The screen. All tabs but the share buttons are one form, so one save keeps
 * them all: options.php empties every option of a group that was not sent.
 * Tabs are switched in the browser; without scripts they show one after another.
 */
function otv_settings_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$tabs = array();
	foreach ( otv_settings_tabs() as $slug => list( $label, $callbacks ) ) {
		ob_start();
		array_map( 'call_user_func', $callbacks );
		$rows = trim( (string) ob_get_clean() );
		if ( '' !== $rows || 'share' === $slug ) {
			$tabs[ $slug ] = array( $label, $rows );
		}
	}
	$active = sanitize_key( (string) ( $_GET['tab'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$active = isset( $tabs[ $active ] ) ? $active : 'home';
	$panel  = static function ( string $slug ) use ( $tabs ): void {
		printf( '<div class="otv-tab" id="otv-tab-%1$s" data-tab="%1$s"><h2>%2$s</h2>', esc_attr( $slug ), esc_html( $tabs[ $slug ][0] ) );
	};
	?>
	<div class="wrap" id="otv-settings" data-active="<?php echo esc_attr( $active ); ?>">
		<h1><?php esc_html_e( 'Theme settings', 'omniatv-theme' ); ?></h1>
		<?php settings_errors(); ?>
		<nav class="nav-tab-wrapper wp-clearfix" aria-label="<?php esc_attr_e( 'Groups of settings', 'omniatv-theme' ); ?>">
			<?php foreach ( $tabs as $slug => list( $label ) ) : ?>
				<a class="nav-tab" data-tab="<?php echo esc_attr( $slug ); ?>" href="<?php echo esc_url( admin_url( 'themes.php?page=otv-settings&tab=' . $slug ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<form id="otv-settings-form" method="post" action="options.php">
			<?php settings_fields( 'otv_settings' ); ?>
			<?php foreach ( $tabs as $slug => list( , $rows ) ) : ?>
				<?php
				if ( 'share' === $slug ) {
					continue;
				}
				$panel( $slug );
				?>
					<table class="form-table" role="presentation">
						<?php echo $rows; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped where it is printed. ?>
					</table>
				</div>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
		<?php
		$panel( 'share' );
		otv_share_form();
		?>
		</div>
	</div>
	<script>
	( function () {
		var root = document.getElementById( 'otv-settings' ),
			nav = root.querySelector( '.nav-tab-wrapper' ),
			main = document.getElementById( 'otv-settings-form' );

		function show( tab ) {
			root.querySelectorAll( '.otv-tab' ).forEach( function ( panel ) {
				panel.hidden = panel.dataset.tab !== tab;
				panel.querySelector( 'h2' ).className = 'screen-reader-text';
			} );
			nav.querySelectorAll( '.nav-tab' ).forEach( function ( link ) {
				var on = link.dataset.tab === tab;
				link.classList.toggle( 'nav-tab-active', on );
				if ( on ) {
					link.setAttribute( 'aria-current', 'true' );
				} else {
					link.removeAttribute( 'aria-current' );
				}
			} );
			main.querySelector( '.submit' ).hidden = 'share' === tab;
			/* Saving comes back to the tab it was done from. */
			root.querySelectorAll( 'input[name="_wp_http_referer"]' ).forEach( function ( field ) {
				var url = new URL( field.value, location.origin );
				url.searchParams.set( 'tab', tab );
				url.searchParams.delete( 'settings-updated' );
				field.value = url.pathname + url.search;
			} );
		}

		nav.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( '.nav-tab' );
			if ( ! link || e.ctrlKey || e.metaKey || e.shiftKey ) {
				return;
			}
			e.preventDefault();
			show( link.dataset.tab );
			history.replaceState( null, '', link.href );
		} );

		/* A field the browser refuses on save may be on a hidden tab. */
		main.addEventListener( 'invalid', function ( e ) {
			var panel = e.target.closest( '.otv-tab' );
			if ( panel && panel.hidden && ! main.querySelector( '.otv-tab:not([hidden]) :invalid' ) ) {
				show( panel.dataset.tab );
				e.target.focus();
			}
		}, true );

		show( root.dataset.active );
	}() );
	</script>
	<?php
}

/** Video platform, live programme and embeds. */
function otv_video_rows(): void {
	?>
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
		<th scope="row"><?php esc_html_e( 'Live programme subtitles', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_stream_no_subtitles" value="1" <?php checked( (bool) get_option( 'otv_stream_no_subtitles' ) ); ?>> <?php esc_html_e( 'No subtitles on the video preview', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'The preview is muted, so it shows the video’s subtitles when it has any, in the page’s language if possible.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-stream-page"><?php esc_html_e( 'Live programme page', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-stream-page" type="url" name="otv_stream_page_url" class="regular-text" placeholder="https://peertube.example/p/tv" value="<?php echo esc_attr( (string) get_option( 'otv_stream_page_url', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'Where a click on the video preview leads. Empty: the /p/tv page of the status address above.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}

/** Reader view, printing and feeds. */
function otv_feed_reading_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Reader view and printing', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_reading" value="1" <?php checked( (bool) get_option( 'otv_reading' ) ); ?>> <?php esc_html_e( 'Complete articles in reader views', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'The browser’s reader view also gets the subtitle, the picture, the date, the categories, the source and the tags. Printing needs no setting: a printed page leaves out menus, buttons, forms and related articles, and uses the light colours.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Feeds', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_feed_media" value="1" <?php checked( (bool) get_option( 'otv_feed_media' ) ); ?>> <?php esc_html_e( 'Show the featured image and the subtitle above the text', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Applies to feeds that carry the full text of articles.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}

/** The Views column. */
function otv_matomo_views_rows(): void {
	?>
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
	<?php
}
