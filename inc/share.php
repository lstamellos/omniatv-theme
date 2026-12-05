<?php
/**
 * Share buttons: the site-wide settings (Appearance → Share buttons)
 * and the list of supported services.
 *
 * The omniatv/share block uses these settings unless a block instance
 * sets its own buttons.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every supported button: key => [ label, icon ].
 * "native" is the device's own share sheet (shown only where the browser has one).
 */
function otv_share_services(): array {
	return array(
		'copy'      => array( __( 'Copy URL', 'omniatv-theme' ), 'link' ),
		'email'     => array( __( 'Email', 'omniatv-theme' ), 'mail' ),
		'fediverse' => array( __( 'Fediverse', 'omniatv-theme' ), 'fediverse' ),
		'bluesky'   => array( 'Bluesky', 'bluesky' ),
		'facebook'  => array( 'Facebook', 'facebook' ),
		'x'         => array( 'X', 'x-twitter' ),
		'threads'   => array( 'Threads', 'threads' ),
		'linkedin'  => array( 'LinkedIn', 'linkedin' ),
		'telegram'  => array( 'Telegram', 'telegram' ),
		'reddit'    => array( 'Reddit', 'reddit' ),
		'viber'     => array( 'Viber', 'viber' ),
		'whatsapp'  => array( 'WhatsApp', 'whatsapp' ),
		'qr'        => array( __( 'QR code', 'omniatv-theme' ), 'qr-code' ),
		'native'    => array( __( 'More', 'omniatv-theme' ), 'share' ),
	);
}

function otv_share_defaults(): array {
	return array(
		'networks'  => array( 'copy', 'email', 'fediverse', 'bluesky', 'facebook', 'telegram', 'whatsapp', 'qr', 'native' ),
		'label'     => true,
		'text'      => true,
		'positions' => array( 'top', 'bottom' ),
		'instances' => 'mastodon.social',
		'via'       => '',
	);
}

/**
 * The saved settings, merged over the defaults.
 */
function otv_share_settings(): array {
	$saved = get_option( 'otv_share', array() );
	return array_merge( otv_share_defaults(), is_array( $saved ) ? $saved : array() );
}

/**
 * A comma list of keys → known, unique keys ("mastodon" is the old name of "fediverse").
 */
function otv_share_keys( $list ): array {
	$list = is_array( $list ) ? $list : explode( ',', (string) $list );
	$keys = array();
	foreach ( $list as $key ) {
		$key = sanitize_key( trim( (string) $key ) );
		$key = 'mastodon' === $key ? 'fediverse' : $key;
		if ( isset( otv_share_services()[ $key ] ) ) {
			$keys[ $key ] = $key;
		}
	}
	return array_values( $keys );
}

/**
 * Instance domains from free text: one per line or comma separated,
 * with or without https:// or an @user@ handle.
 */
function otv_share_domains( string $text ): array {
	$out = array();
	foreach ( preg_split( '/[\s,]+/', strtolower( $text ) ) as $item ) {
		$item = preg_replace( '~^https?://~', '', $item );
		$item = preg_replace( '~^@?[^@/]+@~', '', $item );
		$item = preg_replace( '~[/?#].*$~', '', $item );
		if ( preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $item ) ) {
			$out[ $item ] = $item;
		}
	}
	return array_values( $out );
}

function otv_share_sanitize( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$via   = trim( sanitize_text_field( (string) ( $input['via'] ?? '' ) ) );
	if ( '' !== $via && ! preg_match( '/^@?[\w.-]+@[a-z0-9.-]+\.[a-z]{2,}$/i', $via ) ) {
		add_settings_error( 'otv_share', 'via', __( 'The account to mention must look like @name@instance.social.', 'omniatv-theme' ) );
		$via = '';
	}
	return array(
		'networks'  => otv_share_keys( (array) ( $input['networks'] ?? array() ) ),
		'label'     => ! empty( $input['label'] ),
		'text'      => ! empty( $input['text'] ),
		'positions' => array_values( array_intersect( array( 'top', 'bottom' ), (array) ( $input['positions'] ?? array() ) ) ),
		'instances' => implode( "\n", otv_share_domains( (string) ( $input['instances'] ?? '' ) ) ),
		'via'       => '' === $via ? '' : '@' . ltrim( $via, '@' ),
	);
}

add_action(
	'admin_init',
	static function () {
		register_setting(
			'otv_share',
			'otv_share',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'otv_share_sanitize',
				'default'           => otv_share_defaults(),
			)
		);
	}
);

/* The screen is for whoever may edit the theme options; saving it too (options.php asks for manage_options otherwise). */
add_filter( 'option_page_capability_otv_share', static fn() => 'edit_theme_options' );

add_action(
	'admin_menu',
	static function () {
		add_theme_page( __( 'Share buttons', 'omniatv-theme' ), __( 'Share buttons', 'omniatv-theme' ), 'edit_theme_options', 'otv-share', 'otv_share_page' );
	}
);

/**
 * The settings screen: every service in the saved order, enabled ones first.
 */
function otv_share_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$s        = otv_share_settings();
	$services = otv_share_services();
	$order    = array_merge( $s['networks'], array_diff( array_keys( $services ), $s['networks'] ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Share buttons', 'omniatv-theme' ); ?></h1>
		<p><?php esc_html_e( 'The buttons shown on articles. Tick the ones to show and use the arrows to set their order.', 'omniatv-theme' ); ?></p>
		<?php settings_errors( 'otv_share' ); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'otv_share' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Buttons', 'omniatv-theme' ); ?></th>
					<td>
						<ul id="otv-share-order" style="margin:0;max-width:420px;border-top:1px solid #dcdcde">
							<?php foreach ( $order as $key ) : ?>
								<li style="display:flex;align-items:center;gap:6px;margin:0;padding:6px 8px;border:1px solid #dcdcde;border-top-width:0;background:#fff">
									<label style="flex:1">
										<input type="checkbox" name="otv_share[networks][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $s['networks'], true ) ); ?>>
										<?php echo esc_html( $services[ $key ][0] ); ?>
									</label>
									<button type="button" class="button-link" data-move="-1" aria-label="<?php esc_attr_e( 'Move up', 'omniatv-theme' ); ?>">↑</button>
									<button type="button" class="button-link" data-move="1" aria-label="<?php esc_attr_e( 'Move down', 'omniatv-theme' ); ?>">↓</button>
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="description"><?php esc_html_e( '"QR code" shows a code of the article link, made on the reader\'s device, to scan with a phone or download.', 'omniatv-theme' ); ?></p>
						<p class="description"><?php esc_html_e( '"More" opens the device\'s own share menu and only appears on devices that have one (mostly phones).', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Position', 'omniatv-theme' ); ?></th>
					<td>
						<label><input type="checkbox" name="otv_share[positions][]" value="top" <?php checked( in_array( 'top', $s['positions'], true ) ); ?>> <?php esc_html_e( 'Above the article', 'omniatv-theme' ); ?></label><br>
						<label><input type="checkbox" name="otv_share[positions][]" value="bottom" <?php checked( in_array( 'bottom', $s['positions'], true ) ); ?>> <?php esc_html_e( 'Below the article', 'omniatv-theme' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Labels', 'omniatv-theme' ); ?></th>
					<td>
						<label><input type="checkbox" name="otv_share[label]" value="1" <?php checked( $s['label'] ); ?>> <?php esc_html_e( 'Show the "Share" label', 'omniatv-theme' ); ?></label><br>
						<label><input type="checkbox" name="otv_share[text]" value="1" <?php checked( $s['text'] ); ?>> <?php esc_html_e( 'Show the service names next to the icons (on wide screens)', 'omniatv-theme' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="otv-share-instances"><?php esc_html_e( 'Suggested Fediverse instances', 'omniatv-theme' ); ?></label></th>
					<td>
						<textarea id="otv-share-instances" name="otv_share[instances]" rows="4" class="regular-text"><?php echo esc_textarea( $s['instances'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line. Readers can type any instance; these are offered as suggestions. The reader\'s own choice is remembered in their browser.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="otv-share-via"><?php esc_html_e( 'Fediverse account to mention', 'omniatv-theme' ); ?></label></th>
					<td>
						<input id="otv-share-via" type="text" name="otv_share[via]" value="<?php echo esc_attr( $s['via'] ); ?>" class="regular-text" placeholder="@name@instance.social">
						<p class="description"><?php esc_html_e( 'Optional. Added as "via @account" to posts shared on the Fediverse.', 'omniatv-theme' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<script>
	document.getElementById( 'otv-share-order' ).addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-move]' ), li, to;
		if ( ! b ) { return; }
		li = b.closest( 'li' );
		to = '1' === b.dataset.move ? li.nextElementSibling : li.previousElementSibling;
		if ( to ) { li.parentNode.insertBefore( li, '1' === b.dataset.move ? to.nextElementSibling : to ); b.focus(); }
	} );
	</script>
	<?php
}
