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
		?>
<meta name="color-scheme" content="light dark">
<script id="otv-scheme-bootstrap">(function(){var d=document.documentElement,p="auto",k="otv-color-scheme";try{var s=localStorage.getItem(k);if(s==="light"||s==="dark")p=s}catch(e){}var dark=p==="dark"||(p==="auto"&&window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches);d.setAttribute("data-otv-scheme",p);d.setAttribute("data-otv-resolved",dark?"dark":"light")})();</script>
		<?php
	},
	1
);
