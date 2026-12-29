<?php
/**
 * The WordPress sign-in page (Theme settings): the site's logo and accent colour.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

function otv_login_on(): bool {
	return (bool) get_option( 'otv_login_style' );
}

/** The accent colour of the active style, for pages that do not load global styles. */
function otv_accent_color(): string {
	$palette = (array) wp_get_global_settings( array( 'color', 'palette' ) );
	foreach ( array( 'custom', 'theme' ) as $origin ) {
		foreach ( (array) ( $palette[ $origin ] ?? array() ) as $color ) {
			if ( 'accent' === ( $color['slug'] ?? '' ) && preg_match( '/^#[0-9a-f]{3,8}$/i', (string) $color['color'] ) ) {
				return $color['color'];
			}
		}
	}
	return '#00a1b9';
}

/** The chosen logo, else the header's logo, else the site logo. */
function otv_login_logo(): string {
	foreach ( array( 'otv_login_logo', 'otv_logo_light' ) as $option ) {
		$url = (string) get_option( $option, '' );
		if ( '' !== $url ) {
			return $url;
		}
	}
	return (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
}

add_action(
	'login_enqueue_scripts',
	static function () {
		if ( ! otv_login_on() ) {
			return;
		}
		$accent = otv_accent_color();
		$css    = 'body.login .button-primary{background:' . $accent . ';border-color:' . $accent . ';color:#fff}'
			. 'body.login .button-primary:hover,body.login .button-primary:focus{background:' . $accent . ';border-color:' . $accent . ';color:#fff;filter:brightness(.9)}'
			. 'body.login a:hover,body.login a:focus,body.login #nav a:hover,body.login #backtoblog a:hover{color:' . $accent . '}'
			. 'body.login input:focus,body.login input[type=checkbox]:focus{border-color:' . $accent . ';box-shadow:0 0 0 1px ' . $accent . '}';
		$logo   = esc_url_raw( otv_login_logo() );
		if ( '' !== $logo ) {
			$css .= 'body.login h1 a{background-image:url("' . str_replace( array( '"', '\\', '<' ), array( '%22', '%5C', '%3C' ), $logo ) . '");background-size:contain;background-position:center;width:100%;height:84px}';
		}
		wp_add_inline_style( 'login', $css );
	}
);

add_filter(
	'login_headerurl',
	static function ( $url ) {
		if ( ! otv_login_on() ) {
			return $url;
		}
		$own = (string) get_option( 'otv_login_link', '' );
		return '' !== $own ? $own : home_url( '/' );
	}
);

add_filter(
	'login_headertext',
	static function ( $text ) {
		return otv_login_on() ? get_bloginfo( 'name' ) : $text;
	}
);

add_action(
	'login_footer',
	static function () {
		if ( otv_login_on() && get_option( 'otv_login_remember' ) ) {
			wp_print_inline_script_tag( 'var r=document.getElementById("rememberme");if(r)r.checked=true;' );
		}
	}
);

/** The settings row (called from the Theme settings screen). */
function otv_login_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Sign-in page', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_login_style" value="1" <?php checked( otv_login_on() ); ?>> <?php esc_html_e( 'Use the site’s logo and accent colour on the WordPress sign-in page', 'omniatv-theme' ); ?></label>
			<p>
				<label for="otv-login-logo"><?php esc_html_e( 'Logo address', 'omniatv-theme' ); ?></label><br>
				<input id="otv-login-logo" type="url" name="otv_login_logo" class="large-text" value="<?php echo esc_attr( (string) get_option( 'otv_login_logo', '' ) ); ?>">
			</p>
			<p>
				<label for="otv-login-link"><?php esc_html_e( 'Where the logo leads', 'omniatv-theme' ); ?></label><br>
				<input id="otv-login-link" type="url" name="otv_login_link" class="large-text" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" value="<?php echo esc_attr( (string) get_option( 'otv_login_link', '' ) ); ?>">
			</p>
			<p><label><input type="checkbox" name="otv_login_remember" value="1" <?php checked( (bool) get_option( 'otv_login_remember' ) ); ?>> <?php esc_html_e( 'Tick “Remember me” in advance', 'omniatv-theme' ); ?></label></p>
			<p class="description"><?php esc_html_e( 'An empty logo address uses the header logo. With single sign-in, readers see the provider’s page instead of this one.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
