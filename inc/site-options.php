<?php
/**
 * Small switches for things a site often sets up itself, each off or empty
 * until it is set in Appearance → Theme settings (each site of a network has
 * its own): sticky posts on the posts page, liveblog auto-archive, WebP sizes, a campaign category, the Matomo
 * tracking code, Yoast's Greek word count, and the signed-out My Account page.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/*
 * The address decides which script every page loads: changing it takes
 * the right to put scripts in pages (on a network, super admins).
 */
add_filter(
	'pre_update_option_otv_matomo_url',
	static function ( $value, $old ) {
		return ! get_current_user_id() || current_user_can( 'unfiltered_html' ) ? $value : $old;
	},
	10,
	2
);

/*
 * The posts page in date order: core puts sticky posts first on its first
 * page. A front page that lists the posts keeps them there.
 */
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( $query->is_main_query() && $query->is_posts_page && get_option( 'otv_posts_no_sticky' ) ) {
			$query->set( 'ignore_sticky_posts', true );
		}
	}
);

/* Liveblogs end on their own this many days after the last entry. */
add_filter(
	'liveblog_auto_archive_days',
	static function ( $days ) {
		$set = absint( get_option( 'otv_liveblog_archive_days', 0 ) );
		return $set > 0 ? $set : $days;
	}
);

/*
 * WebP for the generated sizes of JPEG and PNG uploads. Only the sizes WordPress
 * saves without naming a file get it: the uploaded file keeps its format, which
 * sharing previews and newsletter thumbnails are made from.
 */
add_filter(
	'image_editor_output_format',
	static function ( $formats, $filename ) {
		if ( get_option( 'otv_webp_sizes' ) && empty( $filename ) ) {
			$formats['image/jpeg'] = 'image/webp';
			$formats['image/png']  = 'image/webp';
		}
		return $formats;
	},
	10,
	2
);
add_filter( 'wp_editor_set_quality', static fn( $quality, $mime ) => get_option( 'otv_webp_sizes' ) && 'image/webp' === $mime ? 80 : $quality, 10, 2 );
/* The block editor would otherwise make the sizes in the browser, bypassing the above. */
add_filter( 'wp_client_side_media_processing_enabled', static fn( $on ) => get_option( 'otv_webp_sizes' ) ? false : $on );

/**
 * The Matomo tracking code, for sites whose cookie plugin does not print it.
 * Uses the site id of the "views" setting; the tracker is the site's own
 * /analytics/ unless an address is set. With the theme's cookie consent on, it
 * follows the visitor's choice (assets/js/consent.js) in one of three ways.
 */
add_action(
	'wp_head',
	static function () {
		$site = absint( get_option( 'otv_matomo_site_id', 0 ) );
		if ( ! $site || ! otv_consent_option( 'otv_matomo_tracking' ) ) {
			return;
		}
		if ( defined( 'CMPLZ_VERSION' ) ) {
			$cmplz = (array) get_option( 'cmplz_options', array() );
			if ( 'matomo' === ( $cmplz['compile_statistics'] ?? '' ) ) {
				return; /* Complianz prints it. */
			}
		}
		$url = (string) otv_consent_option( 'otv_matomo_url' );
		if ( '' === $url ) {
			$url = otv_url_origin( home_url( '/' ) ) . '/analytics/';
		}
		$first = '';
		$type  = '';
		if ( otv_consent_on() ) {
			$mode = otv_consent_matomo_mode();
			if ( 'cookieless' === $mode ) {
				$first = "_paq.push(['disableCookies']);";
			} else {
				/* The consent script reads the choice and tells the tracker. */
				$first = "_paq.push(['requireCookieConsent']);";
			}
			if ( ! otv_consent_option( 'otv_consent_ignore_gpc' ) ) {
				$first .= "_paq.push(['setDoNotTrack',true]);";
			}
			if ( 'only' === $mode && ! otv_consent_skipped() ) {
				$type = ' type="text/plain" data-otv-category="statistics"';
			} elseif ( 'only' === $mode ) {
				return; /* A page without the banner: nothing to give consent with. */
			}
		}
		printf(
			"<script%s>var _paq=window._paq=window._paq||[];%s_paq.push(['trackPageView']);_paq.push(['enableLinkTracking']);(function(){var u=%s;_paq.push(['setTrackerUrl',u+'matomo.php']);_paq.push(['setSiteId','%d']);var d=document,g=d.createElement('script'),s=d.getElementsByTagName('script')[0];g.async=true;g.src=u+'matomo.js';s.parentNode.insertBefore(g,s)})();</script>\n",
			$type, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed text.
			$first, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed text.
			wp_json_encode( trailingslashit( $url ), JSON_UNESCAPED_SLASHES ),
			$site
		);
	},
	20
);

/* Yoast counts the Article wordCount with str_word_count(), which cannot count Greek: better none than a wrong one. */
add_filter(
	'wpseo_schema_article',
	static function ( $data ) {
		if ( get_option( 'otv_yoast_no_wordcount' ) && is_array( $data ) ) {
			unset( $data['wordCount'] );
		}
		return $data;
	},
	20
);

/* Hide the empty "Memberships" tab Subscriptions For WooCommerce adds to My Account. */
add_filter(
	'woocommerce_account_menu_items',
	static function ( $items ) {
		if ( get_option( 'otv_hide_memberships' ) ) {
			unset( $items['wps_memberships'] );
		}
		return $items;
	},
	99
);
add_action(
	'template_redirect',
	static function () {
		if ( get_option( 'otv_hide_memberships' ) && function_exists( 'is_account_page' ) && is_account_page() && isset( $GLOBALS['wp']->query_vars['wps_memberships'] ) ) {
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ), 302 );
			exit;
		}
	}
);

/*
 * Signed-out My Account: one sign-in button instead of the login, register and
 * lost-password forms, for sites whose accounts live in an external sign-in.
 * wp_login_url() is what such an integration redirects, and wp-login.php stays
 * untouched so administrators are not locked out. Nothing else is printed
 * between the two hooks, which would otherwise be dropped.
 */
add_action(
	'woocommerce_before_customer_login_form',
	static function () {
		if ( get_option( 'otv_single_signin' ) ) {
			$GLOBALS['otv_signin_level'] = ob_get_level() + 1;
			ob_start();
		}
	},
	PHP_INT_MIN
);
add_action(
	'woocommerce_after_customer_login_form',
	static function () {
		if ( ! get_option( 'otv_single_signin' ) || ob_get_level() !== ( $GLOBALS['otv_signin_level'] ?? -1 ) ) {
			return; /* Not our buffer: leave the page as it is. */
		}
		ob_end_clean();
		$text = (string) get_option( 'otv_signin_text', '' );
		printf(
			'<div class="otv-signin">%s<p><a class="button wp-element-button" href="%s" rel="nofollow">%s</a></p></div>',
			'' === $text ? '' : '<p>' . esc_html( $text ) . '</p>',
			esc_url( wp_login_url( wc_get_page_permalink( 'myaccount' ) ) ),
			esc_html__( 'Sign in / Register', 'omniatv-theme' )
		);
	},
	PHP_INT_MAX
);

/** “Posts page”, on the front page tab of the settings screen. */
function otv_posts_page_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Posts page', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_posts_no_sticky" value="1" <?php checked( (bool) get_option( 'otv_posts_no_sticky' ) ); ?>> <?php esc_html_e( 'List by date only: sticky posts are not moved to the top', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'For the separate page that lists the latest posts. Sticky posts stay sticky everywhere else.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}

/** Row of the front page tab: where the lists' page numbers go. */
function otv_pagination_rows(): void {
	$at = (string) get_option( 'otv_pagination_position', '' );
	?>
	<tr>
		<th scope="row"><label for="otv-pagination-at"><?php esc_html_e( 'Page numbers of article lists', 'omniatv-theme' ); ?></label></th>
		<td>
			<select id="otv-pagination-at" name="otv_pagination_position">
				<option value="" <?php selected( $at, '' ); ?>><?php esc_html_e( 'Below the list', 'omniatv-theme' ); ?></option>
				<option value="top" <?php selected( $at, 'top' ); ?>><?php esc_html_e( 'Above the list', 'omniatv-theme' ); ?></option>
				<option value="both" <?php selected( $at, 'both' ); ?>><?php esc_html_e( 'Above and below', 'omniatv-theme' ); ?></option>
			</select>
		</td>
	</tr>
	<?php
}

/** Rows of the articles tab. */
function otv_article_rows(): void {
	?>
	<tr>
		<th scope="row"><label for="otv-lb-days"><?php esc_html_e( 'Liveblogs: archive after (days)', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-lb-days" type="number" min="0" name="otv_liveblog_archive_days" class="small-text" value="<?php echo esc_attr( (string) absint( get_option( 'otv_liveblog_archive_days', 0 ) ) ); ?>">
			<p class="description"><?php esc_html_e( 'A liveblog ends on its own this many days after its last entry. 0: the plugin’s own default.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Images', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_webp_sizes" value="1" <?php checked( (bool) get_option( 'otv_webp_sizes' ) ); ?>> <?php esc_html_e( 'Make the generated image sizes WebP', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'JPEG and PNG uploads keep their own format; only the sizes WordPress generates become WebP, and the browser does not make the sizes itself.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Yoast SEO', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_yoast_no_wordcount" value="1" <?php checked( (bool) get_option( 'otv_yoast_no_wordcount' ) ); ?>> <?php esc_html_e( 'Leave wordCount out of the Article data', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Yoast counts words with a function that cannot count Greek and would publish a wrong number.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}

/** Rows of the WooCommerce tab. */
function otv_woocommerce_rows(): void {
	?>
	<tr>
		<th scope="row"><label for="otv-support-product"><?php esc_html_e( 'WooCommerce: support product', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-support-product" type="number" min="0" name="otv_support_product" value="<?php echo (int) get_option( 'otv_support_product', 0 ); ?>">
			<p class="description"><?php esc_html_e( 'ID of an open price subscription product that readers pay every month or once. Adds the choice to it, the [otv_support_form] shortcode, and a form in the cart and checkout to change it.', 'omniatv-theme' ); ?></p>
			<p><label for="otv-switch-plans"><?php esc_html_e( 'Plans offered a change to monthly', 'omniatv-theme' ); ?></label><br>
			<textarea id="otv-switch-plans" name="otv_switch_plans" rows="4" class="regular-text code"><?php echo esc_textarea( (string) get_option( 'otv_switch_plans', '' ) ); ?></textarea></p>
			<p class="description"><?php esc_html_e( 'One per line: product ID, number, interval (day, week, month, year), amount per period, new monthly amount. For example: 123 3 month 12 4', 'omniatv-theme' ); ?></p>
			<p class="description"><?php esc_html_e( 'The change is offered only for subscriptions paid with Stripe.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'WooCommerce: product page', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_subscription_form" value="1" <?php checked( (bool) get_option( 'otv_subscription_form' ) ); ?>> <?php esc_html_e( 'Subscription and open price products: amount first, duration as an optional extra', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'For Subscriptions For WooCommerce and Product Open Pricing. The frequency choice becomes two buttons, the amount a large field, and the duration is closed under the button.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-campaign-cat"><?php esc_html_e( 'Campaign product category', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-campaign-cat" type="text" name="otv_campaign_category" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'otv_campaign_category', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'Slug of a product category. Its products get the campaign layout even when crowdfunding is switched off for them.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'WooCommerce: end of subscriptions', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_sub_expire_first" value="1" <?php checked( (bool) get_option( 'otv_sub_expire_first' ) ); ?>> <?php esc_html_e( 'Close ended subscriptions before charging renewals', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'For Subscriptions For WooCommerce: without it a subscription with a duration can be charged once more after its end.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'WooCommerce: subscriber roles', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_sub_role_fix" value="1" <?php checked( (bool) get_option( 'otv_sub_role_fix' ) ); ?>> <?php esc_html_e( 'Read the role “none” of Subscriptions For WooCommerce Pro as no role', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'The plugin stores “none” for “Choose any role” and then gives it to the subscriber as a role.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'WooCommerce: shop page', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_shop_page_content" value="1" <?php checked( (bool) get_option( 'otv_shop_page_content' ) ); ?>> <?php esc_html_e( 'Show what is written on the shop page, instead of the product list', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Search results, paging and filters still show products.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'WooCommerce: My Account', 'omniatv-theme' ); ?></th>
		<td>
			<p><label><input type="checkbox" name="otv_account_cart" value="1" <?php checked( (bool) get_option( 'otv_account_cart' ) ); ?>> <?php esc_html_e( 'Add “My cart” to the account menu, with the number of items in it', 'omniatv-theme' ); ?></label></p>
			<label><input type="checkbox" name="otv_single_signin" value="1" <?php checked( (bool) get_option( 'otv_single_signin' ) ); ?>> <?php esc_html_e( 'Signed out: one sign-in button instead of the login and register forms', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'For sites where accounts live in an external sign-in (Keycloak and the like). wp-login.php stays as it is.', 'omniatv-theme' ); ?></p>
			<p>
				<label for="otv-signin-text"><?php esc_html_e( 'Text above the button', 'omniatv-theme' ); ?></label>
				<input id="otv-signin-text" type="text" name="otv_signin_text" class="large-text" value="<?php echo esc_attr( (string) get_option( 'otv_signin_text', '' ) ); ?>">
			</p>
			<p><label><input type="checkbox" name="otv_hide_memberships" value="1" <?php checked( (bool) get_option( 'otv_hide_memberships' ) ); ?>> <?php esc_html_e( 'Hide the empty “Memberships” tab of Subscriptions For WooCommerce', 'omniatv-theme' ); ?></label></p>
		</td>
	</tr>
	<?php
}

/** The tracking code, on the statistics tab. */
function otv_matomo_tracking_rows(): void {
	otv_consent_own_row( 'otv_matomo_own' );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Matomo tracking code', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_matomo_tracking" value="1" <?php checked( (bool) get_option( 'otv_matomo_tracking' ) ); ?>> <?php esc_html_e( 'Print the Matomo tracking code', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Uses the Matomo site id set above. Leave it off while Complianz prints it.', 'omniatv-theme' ); ?></p>
			<p>
				<label for="otv-matomo-url"><?php esc_html_e( 'Matomo address', 'omniatv-theme' ); ?></label>
				<input id="otv-matomo-url" type="url" name="otv_matomo_url" class="regular-text" placeholder="https://example.com/analytics/" <?php wp_readonly( ! current_user_can( 'unfiltered_html' ) ); ?> value="<?php echo esc_attr( (string) get_option( 'otv_matomo_url', '' ) ); ?>">
			</p>
			<p class="description"><?php esc_html_e( 'Empty: /analytics/ on this website’s own domain.', 'omniatv-theme' ); ?></p>
			<?php $mode = (string) get_option( 'otv_matomo_consent', '' ); ?>
			<p>
				<label for="otv-matomo-consent"><?php esc_html_e( 'With the theme’s cookie consent', 'omniatv-theme' ); ?></label>
				<select id="otv-matomo-consent" name="otv_matomo_consent">
					<option value="" <?php selected( $mode, '' ); ?>><?php esc_html_e( 'Without cookies until “Statistics” is accepted', 'omniatv-theme' ); ?></option>
					<option value="only" <?php selected( $mode, 'only' ); ?>><?php esc_html_e( 'Nothing loads until “Statistics” is accepted', 'omniatv-theme' ); ?></option>
					<option value="cookieless" <?php selected( $mode, 'cookieless' ); ?>><?php esc_html_e( 'Always without cookies', 'omniatv-theme' ); ?></option>
				</select>
			</p>
		</td>
	</tr>
	<?php
}
