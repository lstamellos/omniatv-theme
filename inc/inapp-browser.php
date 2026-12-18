<?php
/**
 * "Open in your browser" notice for readers inside the in-app browsers of
 * social apps (Facebook, Instagram, TikTok, X ...).
 *
 * Those browsers are controlled by the app, which can watch the pages and the
 * sign-ins that happen in them, and some sign-in providers (Google) refuse to
 * work in them. The notice is a polite, dismissible bar: nothing opens or
 * redirects without a tap. Off until switched on in Appearance → Theme settings.
 *
 * Detection runs in the browser, so pages stay identical for everyone and fully
 * cacheable; the bar is built by a ~2 KB inline script only when it is wanted, and
 * crawlers (who never match) see nothing different. The message, button text,
 * iOS hint and icon are settings.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Built-in icons: 24x24 paths (stroke icons). */
function otv_inapp_icons(): array {
	return array(
		'external' => array( __( 'Open in new window', 'omniatv-theme' ), 'M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5' ),
		'shield'   => array( __( 'Shield', 'omniatv-theme' ), 'M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6zM9 12l2 2 4-4' ),
		'browser'  => array( __( 'Browser window', 'omniatv-theme' ), 'M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM3 9h18M6.5 7h.01M9.5 7h.01' ),
		'compass'  => array( __( 'Compass', 'omniatv-theme' ), 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM15.5 8.5l-2 5-5 2 2-5z' ),
	);
}

add_action(
	'admin_init',
	static function () {
		$text = array( 'string', 'sanitize_text_field', '' );
		$flag = array( 'boolean', static fn( $on ) => $on ? '1' : '', false );
		$icon = array(
			'string',
			static function ( $value ) {
				$value = sanitize_key( (string) $value );
				return ( 'custom' === $value || isset( otv_inapp_icons()[ $value ] ) ) ? $value : '';
			},
			'external',
		);
		$fields = array(
			'otv_inapp_banner'    => $flag,
			'otv_inapp_account'   => $flag,
			'otv_inapp_message'   => $text,
			'otv_inapp_button'    => $text,
			'otv_inapp_hint'      => $text,
			'otv_inapp_icon'      => $icon,
			'otv_inapp_icon_id'   => array( 'integer', 'absint', 0 ),
		);
		foreach ( $fields as $name => $field ) {
			register_setting(
				'otv_settings',
				$name,
				array(
					'type'              => $field[0],
					'sanitize_callback' => $field[1],
					'default'           => $field[2],
				)
			);
		}
	}
);

/** The pages the notice may appear on: all, or only sign-in / account / checkout. */
function otv_inapp_applies(): bool {
	if ( ! get_option( 'otv_inapp_banner' ) || is_admin() || is_feed() || is_embed() || is_customize_preview() ) {
		return false;
	}
	if ( get_option( 'otv_inapp_account' ) ) {
		$on = ( function_exists( 'is_account_page' ) && is_account_page() ) || ( function_exists( 'is_checkout' ) && is_checkout() );
		return (bool) apply_filters( 'otv_inapp_account_page', $on );
	}
	return true;
}

add_action(
	'wp_footer',
	static function () {
		if ( ! otv_inapp_applies() ) {
			return;
		}
		$message = trim( (string) get_option( 'otv_inapp_message', '' ) );
		$button  = trim( (string) get_option( 'otv_inapp_button', '' ) );
		$hint    = trim( (string) get_option( 'otv_inapp_hint', '' ) );

		/* The icon: markup built here, so the script only places it. */
		$icon_html = '';
		$kind      = (string) get_option( 'otv_inapp_icon', 'external' );
		$icons     = otv_inapp_icons();
		if ( 'custom' === $kind ) {
			$url = wp_get_attachment_image_url( absint( get_option( 'otv_inapp_icon_id', 0 ) ), 'thumbnail' );
			if ( $url ) {
				$icon_html = '<img src="' . esc_url( $url ) . '" alt="" width="28" height="28" decoding="async">';
			}
		} elseif ( isset( $icons[ $kind ] ) ) {
			$icon_html = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . esc_attr( $icons[ $kind ][1] ) . '"/></svg>';
		}

		$config = array(
			'm'  => '' !== $message ? $message : __( 'Open this page in your browser for safer browsing and sign-in.', 'omniatv-theme' ),
			'b'  => '' !== $button ? $button : __( 'Open in browser', 'omniatv-theme' ),
			'h'  => '' !== $hint ? $hint : __( 'Tap the ⋯ or share button, then “Open in browser”.', 'omniatv-theme' ),
			'c'  => __( 'Copy link', 'omniatv-theme' ),
			'k'  => __( 'Link copied', 'omniatv-theme' ),
			'x'  => __( 'Dismiss', 'omniatv-theme' ),
			'i'  => $icon_html,
		);

		$css = '#otv-inapp{position:fixed;left:0;right:0;bottom:0;z-index:99999;display:flex;gap:12px;align-items:center;padding:12px 16px calc(12px + env(safe-area-inset-bottom));background:var(--wp--preset--color--header,#fff);color:var(--wp--preset--color--body,#222);border-top:3px solid var(--wp--preset--color--accent,#00a1b9);box-shadow:0 -4px 16px rgba(0,0,0,.18);font:15px/1.4 system-ui,sans-serif}'
			. '#otv-inapp .i{flex:none;color:var(--wp--preset--color--accent,#00a1b9);display:flex}#otv-inapp img{border-radius:6px}'
			. '#otv-inapp .t{flex:1;min-width:0}#otv-inapp .a{margin-top:8px;display:flex;flex-wrap:wrap;gap:8px}'
			. '#otv-inapp a,#otv-inapp button{font:inherit;font-weight:600;border-radius:6px;padding:7px 14px;cursor:pointer;text-decoration:none;border:1px solid var(--wp--preset--color--accent,#00a1b9);background:transparent;color:inherit}'
			. '#otv-inapp a.p{background:var(--wp--preset--color--accent,#00a1b9);color:#fff}'
			. '#otv-inapp .x{flex:none;align-self:flex-start;border:0;padding:4px 8px;font-size:22px;line-height:1}';
		?>
<script id="otv-inapp-script">(function(c,css){
var u=navigator.userAgent,i=/iPhone|iPad|iPod/.test(u),a=/Android/.test(u),m=/FBAN|FBAV|FB_IAB|FBIOS|Instagram|Barcelona/.test(u),
w=/FBAN|FBAV|FB_IAB|FBIOS|Instagram|Barcelona|musical_ly|TikTok|Bytedance|Snapchat|LinkedInApp|Pinterest|Twitter|Line\/|MicroMessenger|KAKAOTALK|Viber|; wv\)/i.test(u)||(i&&!/Safari\/|CriOS|FxiOS|EdgiOS|OPiOS/.test(u));
if(!w||!(i||a))return;
try{if(sessionStorage.getItem("otv-inapp"))return}catch(e){}
function go(){var d=document,b=d.createElement("div"),h=location.href,l=location,x,btn="",t=d.createElement("div");
b.id="otv-inapp";b.setAttribute("role","region");
if(a){x="intent://"+l.host+l.pathname+l.search+l.hash+"#Intent;scheme="+l.protocol.slice(0,-1)+";action=android.intent.action.VIEW;end";}
else if(!m){x="x-safari-"+h}
var s=d.createElement("style");s.textContent=css;d.head.appendChild(s);
var ic=d.createElement("div");ic.className="i";ic.innerHTML=c.i;if(c.i)b.appendChild(ic);
t.className="t";var p=d.createElement("div");p.textContent=c.m;t.appendChild(p);
if(!x){var q=d.createElement("div");q.textContent=c.h;q.style.opacity=".8";q.style.marginTop="4px";t.appendChild(q)}
var r=d.createElement("div");r.className="a";
if(x){var o=d.createElement("a");o.className="p";o.href=x;o.rel="noopener";o.textContent=c.b;r.appendChild(o)}
var k=d.createElement("button");k.type="button";k.textContent=c.c;
k.onclick=function(){function ok(){k.textContent=c.k}
if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(h).then(ok,fb)}else fb();
function fb(){var e=d.createElement("textarea");e.value=h;e.style.position="fixed";e.style.opacity="0";d.body.appendChild(e);e.select();try{d.execCommand("copy");ok()}catch(z){}d.body.removeChild(e)}};
r.appendChild(k);t.appendChild(r);b.appendChild(t);
var z=d.createElement("button");z.type="button";z.className="x";z.setAttribute("aria-label",c.x);z.textContent="\u00d7";
z.onclick=function(){try{sessionStorage.setItem("otv-inapp","1")}catch(e){}b.remove()};b.appendChild(z);d.body.appendChild(b)}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();
})(<?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?>,<?php echo wp_json_encode( $css, JSON_HEX_TAG | JSON_HEX_AMP ); ?>);</script>
		<?php
	},
	50
);

/** The settings rows (called from the Theme settings screen). */
function otv_inapp_rows(): void {
	$kind  = (string) get_option( 'otv_inapp_icon', 'external' );
	$id    = absint( get_option( 'otv_inapp_icon_id', 0 ) );
	$thumb = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'In-app browsers', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_inapp_banner" value="1" <?php checked( (bool) get_option( 'otv_inapp_banner' ) ); ?>> <?php esc_html_e( 'Offer to open the page in the phone’s browser', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Readers who arrive from the browser built into Facebook, Instagram, TikTok, X and similar apps see a dismissible bar at the bottom. Nothing opens or redirects until they tap. The app cannot watch what happens in their own browser, and some sign-ins (Google) do not work inside those apps. Detection happens in the browser, so pages stay cacheable.', 'omniatv-theme' ); ?></p>
			<p><label><input type="checkbox" name="otv_inapp_account" value="1" <?php checked( (bool) get_option( 'otv_inapp_account' ) ); ?>> <?php esc_html_e( 'Only on sign-in, account and checkout pages (WooCommerce)', 'omniatv-theme' ); ?></label></p>
			<p>
				<label for="otv-inapp-message"><?php esc_html_e( 'Message', 'omniatv-theme' ); ?></label><br>
				<input id="otv-inapp-message" type="text" name="otv_inapp_message" class="large-text" placeholder="<?php echo esc_attr__( 'Open this page in your browser for safer browsing and sign-in.', 'omniatv-theme' ); ?>" value="<?php echo esc_attr( (string) get_option( 'otv_inapp_message', '' ) ); ?>">
			</p>
			<p>
				<label for="otv-inapp-button"><?php esc_html_e( 'Button text', 'omniatv-theme' ); ?></label><br>
				<input id="otv-inapp-button" type="text" name="otv_inapp_button" class="regular-text" placeholder="<?php echo esc_attr__( 'Open in browser', 'omniatv-theme' ); ?>" value="<?php echo esc_attr( (string) get_option( 'otv_inapp_button', '' ) ); ?>">
			</p>
			<p>
				<label for="otv-inapp-hint"><?php esc_html_e( 'Hint where no button can work (Facebook, Instagram on iPhone)', 'omniatv-theme' ); ?></label><br>
				<input id="otv-inapp-hint" type="text" name="otv_inapp_hint" class="large-text" placeholder="<?php echo esc_attr__( 'Tap the ⋯ or share button, then “Open in browser”.', 'omniatv-theme' ); ?>" value="<?php echo esc_attr( (string) get_option( 'otv_inapp_hint', '' ) ); ?>">
			</p>
			<p>
				<label for="otv-inapp-icon"><?php esc_html_e( 'Icon', 'omniatv-theme' ); ?></label>
				<select id="otv-inapp-icon" name="otv_inapp_icon">
					<option value="" <?php selected( '', $kind ); ?>><?php esc_html_e( 'No icon', 'omniatv-theme' ); ?></option>
					<?php foreach ( otv_inapp_icons() as $key => $icon ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $kind ); ?>><?php echo esc_html( $icon[0] ); ?></option>
					<?php endforeach; ?>
					<option value="custom" <?php selected( 'custom', $kind ); ?>><?php esc_html_e( 'My own image', 'omniatv-theme' ); ?></option>
				</select>
				<input type="hidden" id="otv-inapp-icon-id" name="otv_inapp_icon_id" value="<?php echo esc_attr( (string) $id ); ?>">
				<button type="button" class="button" id="otv-inapp-pick"><?php esc_html_e( 'Choose image', 'omniatv-theme' ); ?></button>
				<img id="otv-inapp-thumb" src="<?php echo esc_url( (string) $thumb ); ?>" alt="" width="28" height="28" style="vertical-align:middle;<?php echo $thumb ? '' : 'display:none'; ?>">
			</p>
		</td>
	</tr>
	<?php
}

/* The media picker for the custom icon, on the settings screen only. */
add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'appearance_page_otv-settings' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_add_inline_script(
			'media-editor',
			'jQuery(function($){var f;$("#otv-inapp-pick").on("click",function(e){e.preventDefault();if(!f){f=wp.media({library:{type:"image"},multiple:false});f.on("select",function(){var a=f.state().get("selection").first().toJSON();$("#otv-inapp-icon-id").val(a.id);$("#otv-inapp-thumb").attr("src",(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url)).show();$("#otv-inapp-icon").val("custom")})}f.open()})});'
		);
	}
);
