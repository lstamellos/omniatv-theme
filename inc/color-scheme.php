<?php
/**
 * Light / dark color scheme.
 *
 * Automatic by default (prefers-color-scheme), with a per-browser override
 * stored in localStorage. No cookies, one HTML variant, cache friendly.
 * Dark colors are CSS custom properties in assets/css/theme.css.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve the scheme before the first paint to avoid a light flash.
 */
add_action(
	'wp_head',
	static function () {
		if ( ! apply_filters( 'otv_color_scheme_enabled', true ) ) {
			return;
		}
		/* The browser storage key of the reader's choice. A site moving from another theme can keep its key, so the choice carries over. */
		$key = (string) apply_filters( 'otv_color_scheme_storage_key', 'otv-color-scheme' );
		$key = preg_match( '/^[A-Za-z0-9_.-]{1,64}$/', $key ) ? $key : 'otv-color-scheme';
		?>
<meta name="color-scheme" content="light dark">
<script id="otv-scheme-bootstrap">(function(){var d=document.documentElement,p="auto",k="<?php echo esc_js( $key ); ?>";d.setAttribute("data-otv-scheme-key",k);try{var s=localStorage.getItem(k);if(s==="light"||s==="dark")p=s}catch(e){}var dark=p==="dark"||(p==="auto"&&window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches);d.setAttribute("data-otv-scheme",p);d.setAttribute("data-otv-resolved",dark?"dark":"light")})();</script>
		<?php
	},
	1
);

/*
 * Posts embedded in other posts are WordPress' own embed page in a sandboxed
 * iframe (allow-scripts only), which cannot read the reader's stored choice.
 * It starts from the system preference and asks the page around it, which
 * answers, and tells it again on every change (assets/js/theme.js).
 */
add_action(
	'embed_head',
	static function () {
		if ( ! apply_filters( 'otv_color_scheme_enabled', true ) ) {
			return;
		}
		?>
<style id="otv-embed-scheme">
html[data-otv-resolved="light"]{color-scheme:light}
html[data-otv-resolved="dark"]{color-scheme:dark}
html[data-otv-resolved="dark"] .wp-embed{background:#1d2125;border-color:#2c3237;color:#9aa3a8}
html[data-otv-resolved="dark"] :is(.wp-embed-heading,.wp-embed-heading a){color:#f1f3f4}
html[data-otv-resolved="dark"] :is(.wp-embed-more,.wp-embed-heading a:hover,.wp-embed-meta a:hover){color:#4fc3d6}
html[data-otv-resolved="dark"] :is(.wp-embed-site-title a,.wp-embed-meta,.wp-embed-meta a){color:#9aa3a8}
html[data-otv-resolved="dark"] .wp-embed-meta .dashicons{filter:brightness(1.6)}
</style>
<script id="otv-embed-scheme-js">(function(){var d=document.documentElement,q=window.matchMedia?matchMedia("(prefers-color-scheme: dark)"):null,told="";function set(){d.setAttribute("data-otv-resolved",told||(q&&q.matches?"dark":"light"))}set();if(q&&q.addEventListener)q.addEventListener("change",set);if(window.parent===window)return;addEventListener("message",function(e){var s=e.data&&e.data.otvScheme;if(e.source===window.parent&&(s==="dark"||s==="light")){told=s;set()}});window.parent.postMessage({otv:"scheme?"},"*")})();</script>
		<?php
	},
	30
);
