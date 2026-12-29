<?php
/**
 * The sign-in page (wp-login.php) in the site's look: logo, background, accent
 * colour and extra CSS. Off until switched on in Appearance → Theme settings.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

function otv_login_on(): bool {
	return (bool) get_option( 'otv_login_style' );
}

/** The CSS of the sign-in page, from the settings. */
function otv_login_css(): string {
	$logo = (string) get_option( 'otv_login_logo', '' );
	if ( '' === $logo && has_custom_logo() ) {
		$logo = (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
	}
	$image  = (string) get_option( 'otv_login_bg_image', '' );
	$back   = (string) get_option( 'otv_login_bg', '' );
	$text   = (string) get_option( 'otv_login_text', '' );
	$accent = (string) get_option( 'otv_login_accent', '' );
	$url    = static fn( $u ) => 'url("' . str_replace( array( '"', '\\', '<', "\n" ), array( '%22', '%5C', '%3C', '' ), esc_url_raw( $u ) ) . '")';

	$css = '';
	if ( '' !== $logo ) {
		$css .= '.login h1 a{background-image:' . $url( $logo ) . ';background-size:contain;background-position:center;width:100%;height:84px}';
	}
	if ( '' !== $back ) {
		$css .= 'body.login{background-color:' . $back . '}';
	}
	if ( '' !== $image ) {
		$css .= 'body.login{background-image:' . $url( $image ) . ';background-size:cover;background-position:center;background-attachment:fixed}';
	}
	if ( '' !== $text ) {
		$css .= '.login #nav a,.login #backtoblog a,.login .privacy-policy-page-link a,.login .language-switcher label .dashicons{color:' . $text . '}';
	}
	if ( '' !== $accent ) {
		$css .= '.wp-core-ui .button-primary{background:' . $accent . ';border-color:' . $accent . '}'
			. '.wp-core-ui .button-primary:hover,.wp-core-ui .button-primary:focus{background:' . $accent . ';border-color:' . $accent . ';filter:brightness(.9)}'
			. '.wp-core-ui .button-secondary{color:' . $accent . ';border-color:' . $accent . '}'
			. '.login input:focus,.login input[type=checkbox]:focus{border-color:' . $accent . ';box-shadow:0 0 0 1px ' . $accent . '}';
	}
	return $css . wp_strip_all_tags( (string) get_option( 'otv_login_css', '' ) );
}

add_action(
	'login_head',
	static function () {
		if ( otv_login_on() && '' !== otv_login_css() ) {
			echo '<style id="otv-login">' . otv_login_css() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- tags stripped, addresses escaped.
		}
	},
	50
);

/* The logo leads to the site, not to wordpress.org. */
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
add_action(
	'login_footer',
	static function () {
		if ( otv_login_on() && get_option( 'otv_login_remember' ) ) {
			wp_print_inline_script_tag( 'var r=document.getElementById("rememberme");if(r)r.checked=true;' );
		}
	}
);
add_filter( 'login_headertext', static fn( $name ) => otv_login_on() ? get_bloginfo( 'name' ) : $name );

function otv_login_rows(): void {
	$field = static function ( string $name, string $label, string $type, string $placeholder ): void {
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input id="%1$s" name="%1$s" type="%3$s" class="regular-text" placeholder="%4$s" value="%5$s"></td></tr>',
			esc_attr( $name ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $placeholder ),
			esc_attr( (string) get_option( $name, '' ) )
		);
	};
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Sign-in page', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_login_style" value="1" <?php checked( otv_login_on() ); ?>> <?php esc_html_e( 'Use the look set below', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Empty fields keep the WordPress look; an empty logo uses the site logo.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
	$field( 'otv_login_logo', __( 'Logo address', 'omniatv-theme' ), 'url', 'https://' );
	$field( 'otv_login_link', __( 'Where the logo leads', 'omniatv-theme' ), 'url', home_url( '/' ) );
	$field( 'otv_login_bg_image', __( 'Background image address', 'omniatv-theme' ), 'url', 'https://' );
	$field( 'otv_login_bg', __( 'Background colour', 'omniatv-theme' ), 'text', '#f0f0f1' );
	$field( 'otv_login_text', __( 'Colour of the links below the form', 'omniatv-theme' ), 'text', '#50575e' );
	$field( 'otv_login_accent', __( 'Button colour', 'omniatv-theme' ), 'text', '#2271b1' );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Remember me', 'omniatv-theme' ); ?></th>
		<td><label><input type="checkbox" name="otv_login_remember" value="1" <?php checked( (bool) get_option( 'otv_login_remember' ) ); ?>> <?php esc_html_e( 'Tick “Remember me” in advance', 'omniatv-theme' ); ?></label></td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-login-css"><?php esc_html_e( 'Extra CSS', 'omniatv-theme' ); ?></label></th>
		<td><textarea id="otv-login-css" name="otv_login_css" rows="6" class="large-text code"><?php echo esc_textarea( (string) get_option( 'otv_login_css', '' ) ); ?></textarea></td>
	</tr>
	<?php
}
