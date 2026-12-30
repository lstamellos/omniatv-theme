<?php
/**
 * Consent: the "Cookies" tab of Theme settings.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** On a site of a network: take the main site's settings, or its own. */
function otv_consent_own_row( string $option ): void {
	if ( ! is_multisite() || is_main_site() ) {
		return;
	}
	$own = (bool) get_option( $option );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Settings of this site', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="radio" name="<?php echo esc_attr( $option ); ?>" value="" <?php checked( ! $own ); ?>> <?php esc_html_e( 'As on the main site', 'omniatv-theme' ); ?></label><br>
			<label><input type="radio" name="<?php echo esc_attr( $option ); ?>" value="1" <?php checked( $own ); ?>> <?php esc_html_e( 'Its own (the fields below)', 'omniatv-theme' ); ?></label>
		</td>
	</tr>
	<?php
}

/** The banner and what is held back. */
function otv_consent_rows(): void {
	if ( defined( 'CMPLZ_VERSION' ) ) {
		?>
		<tr><th></th><td><p><strong><?php esc_html_e( 'Complianz is active: the theme’s consent stays off. These settings take effect once Complianz is deactivated.', 'omniatv-theme' ); ?></strong></p></td></tr>
		<?php
	}
	otv_consent_own_row( 'otv_consent_own' );
	$position = (string) get_option( 'otv_consent_position', '' );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Cookie consent', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_consent" value="1" <?php checked( (bool) get_option( 'otv_consent' ) ); ?>> <?php esc_html_e( 'Ask visitors before cookies that are not necessary', 'omniatv-theme' ); ?></label><br>
			<label><input type="checkbox" name="otv_consent_embeds" value="1" <?php checked( (bool) get_option( 'otv_consent_embeds' ) ); ?>> <?php esc_html_e( 'Load videos, posts and maps of other websites only on click', 'omniatv-theme' ); ?></label><br>
			<label><input type="checkbox" name="otv_consent_ignore_gpc" value="1" <?php checked( (bool) get_option( 'otv_consent_ignore_gpc' ) ); ?>> <?php esc_html_e( 'Ask also browsers that send “Global Privacy Control” or “Do Not Track” (by default they count as a rejection)', 'omniatv-theme' ); ?></label>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-consent-title"><?php esc_html_e( 'Banner text', 'omniatv-theme' ); ?></label></th>
		<td>
			<p><input id="otv-consent-title" type="text" name="otv_consent_title" class="regular-text" placeholder="Cookies" value="<?php echo esc_attr( (string) get_option( 'otv_consent_title', '' ) ); ?>"></p>
			<p><textarea name="otv_consent_message" rows="3" class="large-text" aria-label="<?php esc_attr_e( 'Banner text', 'omniatv-theme' ); ?>"><?php echo esc_textarea( (string) get_option( 'otv_consent_message', '' ) ); ?></textarea></p>
			<p class="description"><?php esc_html_e( 'Empty: the theme’s text, in the language of the site.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Banner and choice', 'omniatv-theme' ); ?></th>
		<td>
			<p><label><?php esc_html_e( 'Place', 'omniatv-theme' ); ?>
				<select name="otv_consent_position">
					<option value="" <?php selected( $position, '' ); ?>><?php esc_html_e( 'Card in the corner', 'omniatv-theme' ); ?></option>
					<option value="bar" <?php selected( $position, 'bar' ); ?>><?php esc_html_e( 'Bar at the bottom', 'omniatv-theme' ); ?></option>
				</select></label></p>
			<p><label><?php esc_html_e( 'Days a choice is remembered', 'omniatv-theme' ); ?> <input type="number" min="0" max="395" name="otv_consent_days" class="small-text" placeholder="180" value="<?php echo esc_attr( (string) ( (int) get_option( 'otv_consent_days', 0 ) ?: '' ) ); ?>"></label></p>
			<p><label><?php esc_html_e( 'Policy version', 'omniatv-theme' ); ?> <input type="number" min="1" name="otv_consent_version" class="small-text" placeholder="1" value="<?php echo esc_attr( (string) ( (int) get_option( 'otv_consent_version', 0 ) ?: '' ) ); ?>"></label></p>
			<p class="description"><?php esc_html_e( 'Raise the version after the cookies change: everyone is asked again. At version 1, choices made with Complianz are kept.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-consent-hosts"><?php esc_html_e( 'Websites that load without asking', 'omniatv-theme' ); ?></label></th>
		<td>
			<textarea id="otv-consent-hosts" name="otv_consent_hosts" rows="3" class="regular-text" placeholder="video.example.org"><?php echo esc_textarea( (string) get_option( 'otv_consent_hosts', '' ) ); ?></textarea>
			<p class="description"><?php esc_html_e( 'One per line: your own video platform and the like. This website always does.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-consent-scripts"><?php esc_html_e( 'Scripts that wait for consent', 'omniatv-theme' ); ?></label></th>
		<td>
			<textarea id="otv-consent-scripts" name="otv_consent_scripts" rows="4" class="large-text code" placeholder="statistics example.com/analytics.js&#10;marketing handle:chat-widget"><?php echo esc_textarea( (string) get_option( 'otv_consent_scripts', '' ) ); ?></textarea>
			<p class="description"><?php esc_html_e( 'One per line: a category (preferences, statistics, marketing), then part of the script’s address or handle:name.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Pages', 'omniatv-theme' ); ?></th>
		<td>
			<p><label><?php esc_html_e( 'Cookie page', 'omniatv-theme' ); ?>
				<?php
				wp_dropdown_pages(
					array(
						'name'              => 'otv_consent_cookie_page',
						'selected'          => (int) get_option( 'otv_consent_cookie_page', 0 ),
						'show_option_none'  => esc_html__( '— None —', 'omniatv-theme' ),
						'option_none_value' => '0',
					)
				);
				?>
			</label></p>
			<p class="description"><?php esc_html_e( 'A page with the “Cookie document” block. The banner links to it and to the privacy policy page of WordPress.', 'omniatv-theme' ); ?></p>
			<p><label for="otv-consent-skip"><?php esc_html_e( 'No banner and nothing held back on addresses containing', 'omniatv-theme' ); ?></label></p>
			<textarea id="otv-consent-skip" name="otv_consent_skip" rows="3" class="regular-text" placeholder="/checkout/"><?php echo esc_textarea( (string) get_option( 'otv_consent_skip', '' ) ); ?></textarea>
			<p class="description"><?php esc_html_e( 'These two are always of this site.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}

/** The cookie document's text and list. */
function otv_cookie_list_rows(): void {
	otv_consent_own_row( 'otv_cookie_list_own' );
	?>
	<tr>
		<th scope="row"><label for="otv-consent-intro"><?php esc_html_e( 'Cookie document: introduction', 'omniatv-theme' ); ?></label></th>
		<td>
			<textarea id="otv-consent-intro" name="otv_consent_intro" rows="4" class="large-text"><?php echo esc_textarea( (string) get_option( 'otv_consent_intro', '' ) ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Empty: the theme’s text. Basic HTML is allowed (links, bold).', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-consent-cookies"><?php esc_html_e( 'Cookie list', 'omniatv-theme' ); ?></label></th>
		<td>
			<textarea id="otv-consent-cookies" name="otv_consent_cookies" rows="10" class="large-text code" placeholder="statistics | _pk_id.* | Example | Visit statistics | 13 months"><?php echo esc_textarea( (string) get_option( 'otv_consent_cookies', '' ) ); ?></textarea>
			<p class="description"><?php esc_html_e( 'One cookie per line: category (functional, preferences, statistics, marketing) | name | provider | purpose | duration. Empty: the theme’s list of what WordPress, the shop and Matomo write.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
