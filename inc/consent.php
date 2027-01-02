<?php
/**
 * Cookie consent (Appearance → Theme settings → Cookies), off by default.
 *
 * - A banner with "Accept", "Reject" and per-category preferences. Nothing that
 *   needs consent runs before the visitor chooses. Pages are the same for every
 *   visitor (the choice is applied in the browser), so page caches keep working.
 * - Third-party embeds load on click (inc/consent-embeds.php), listed scripts,
 *   the Matomo tracker and WooCommerce order attribution wait for consent.
 * - A cookie document (block "Cookie document") with the list and the switches.
 * - Complianz compatibility: while Complianz is active this module does nothing.
 *   Once it is gone, its document and consent shortcodes and blocks, its buttons
 *   and the choices visitors already made keep working.
 * - WP Consent API: when that plugin is installed, the choice is passed to it.
 * - Network: the main site's settings apply to every site, unless a site is set
 *   to use its own (inc/consent-settings.php).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** The settings groups a site of a network can keep for itself: option => its "own" flag. */
function otv_consent_groups(): array {
	return array(
		'otv_consent'             => 'otv_consent_own',
		'otv_consent_title'       => 'otv_consent_own',
		'otv_consent_message'     => 'otv_consent_own',
		'otv_consent_position'    => 'otv_consent_own',
		'otv_consent_days'        => 'otv_consent_own',
		'otv_consent_version'     => 'otv_consent_own',
		'otv_consent_ignore_gpc'  => 'otv_consent_own',
		'otv_consent_embeds'      => 'otv_consent_own',
		'otv_consent_hosts'       => 'otv_consent_own',
		'otv_consent_scripts'     => 'otv_consent_own',
		'otv_consent_cookies'     => 'otv_cookie_list_own',
		'otv_consent_intro'       => 'otv_cookie_list_own',
		'otv_matomo_tracking'     => 'otv_matomo_own',
		'otv_matomo_url'          => 'otv_matomo_own',
		'otv_matomo_consent'      => 'otv_matomo_own',
	);
}

/** Texts are written in one language: a site in another does not inherit them. */
function otv_consent_same_language( int $blog_id ): bool {
	return (string) get_blog_option( $blog_id, 'WPLANG', '' ) === (string) get_option( 'WPLANG', '' );
}

/**
 * A consent setting of this site: its own, or the main site's on a site of a
 * network that keeps none.
 *
 * @return mixed
 */
function otv_consent_option( string $name ) {
	$own = otv_consent_groups()[ $name ] ?? '';
	if ( $own && is_multisite() && ! is_main_site() && ! get_option( $own ) ) {
		$main = get_main_site_id();
		/* Matomo is inherited only along with the consent module: a network that uses neither stays as it is. */
		$inherits = 'otv_matomo_own' !== $own || ( ! defined( 'CMPLZ_VERSION' ) && get_blog_option( $main, 'otv_consent' ) );
		$text     = in_array( $name, array( 'otv_consent_title', 'otv_consent_message', 'otv_consent_cookies', 'otv_consent_intro' ), true );
		if ( $inherits ) {
			return $text && ! otv_consent_same_language( $main ) ? '' : get_blog_option( $main, $name, '' );
		}
	}
	return get_option( $name, '' );
}

/** Whether the theme handles consent on this site. */
function otv_consent_on(): bool {
	return ! defined( 'CMPLZ_VERSION' ) && (bool) otv_consent_option( 'otv_consent' );
}

/** Whether this request is a page that gets the consent scripts. */
function otv_consent_front(): bool {
	return otv_consent_on() && ! is_admin() && ! is_feed() && ! is_embed() && ! is_customize_preview()
		&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
}

/** Pages listed as "no banner, nothing held back" (payment pages and the like). */
function otv_consent_skipped(): bool {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	foreach ( preg_split( '/[\r\n]+/', (string) get_option( 'otv_consent_skip', '' ), -1, PREG_SPLIT_NO_EMPTY ) as $part ) {
		$part = trim( $part );
		if ( '' !== $part && false !== strpos( $path, $part ) ) {
			return true;
		}
	}
	return false;
}

/** The categories: name => label and what it is for. */
function otv_consent_categories(): array {
	return array(
		'functional'  => array( __( 'Necessary', 'omniatv-theme' ), __( 'Needed for the website to work: signing in, the cart, payments, security and remembering your choice here.', 'omniatv-theme' ) ),
		'preferences' => array( __( 'Preferences', 'omniatv-theme' ), __( 'Remember choices that change how the website looks or behaves.', 'omniatv-theme' ) ),
		'statistics'  => array( __( 'Statistics', 'omniatv-theme' ), __( 'Count visits and show which pages are read.', 'omniatv-theme' ) ),
		'marketing'   => array( __( 'Content from other websites and marketing', 'omniatv-theme' ), __( 'Videos, posts and maps from other companies, which may follow you across websites, and the record of where a shop order came from.', 'omniatv-theme' ) ),
	);
}

/**
 * Names and scope of the consent cookies. Sites that use the network's settings
 * share one choice; a site with its own settings keeps its own.
 *
 * @return array{prefix:string,path:string}
 */
function otv_consent_cookie_scope(): array {
	$path = defined( 'SITECOOKIEPATH' ) ? SITECOOKIEPATH : '/';
	if ( is_multisite() && ! is_main_site() && get_option( 'otv_consent_own' ) ) {
		return array(
			'prefix' => 'otv_consent' . get_current_blog_id() . '_',
			'path'   => COOKIEPATH ? COOKIEPATH : '/',
		);
	}
	if ( is_multisite() ) {
		$path = (string) get_network()->path;
	}
	return array(
		'prefix' => 'otv_consent_',
		'path'   => $path ? $path : '/',
	);
}

/** How long a choice is remembered. */
function otv_consent_days(): int {
	$days = (int) otv_consent_option( 'otv_consent_days' );
	return $days > 0 ? min( $days, 395 ) : 180;
}

/** The Matomo tracker's behaviour under consent: "until", "only" or "cookieless". */
function otv_consent_matomo_mode(): string {
	$mode = (string) otv_consent_option( 'otv_matomo_consent' );
	return in_array( $mode, array( 'only', 'cookieless' ), true ) ? $mode : 'until';
}

/** The privacy and cookie pages of this site, as label => address. */
function otv_consent_links(): array {
	$links  = array();
	$cookie = (int) get_option( 'otv_consent_cookie_page', 0 );
	if ( $cookie && 'publish' === get_post_status( $cookie ) ) {
		$links[ __( 'Cookie policy', 'omniatv-theme' ) ] = (string) get_permalink( $cookie );
	}
	$privacy = (string) get_privacy_policy_url();
	if ( $privacy ) {
		$links[ __( 'Privacy policy', 'omniatv-theme' ) ] = $privacy;
	}
	return $links;
}

/** A button that opens the choices again. */
function otv_consent_button( string $label = '', string $class = '' ): string {
	return sprintf(
		'<button type="button" class="cmplz-manage-consent otv-consent-open %s">%s</button>',
		esc_attr( $class ),
		esc_html( $label ? $label : __( 'Cookie settings', 'omniatv-theme' ) )
	);
}

/** The banner's text: what the site wrote, or the theme's own. */
function otv_consent_text( string $name ): string {
	$text = trim( (string) otv_consent_option( $name ) );
	if ( '' !== $text ) {
		return $text;
	}
	if ( 'otv_consent_title' === $name ) {
		return __( 'Cookies', 'omniatv-theme' );
	}
	return __( 'We use the cookies the website needs to work. With your permission we also use cookies for statistics and load content from other websites. You can change your choice at any time.', 'omniatv-theme' );
}

/** The settings the script needs. */
function otv_consent_config(): array {
	$scope = otv_consent_cookie_scope();
	return array(
		'prefix'  => $scope['prefix'],
		'path'    => $scope['path'],
		'days'    => otv_consent_days(),
		'version' => max( 1, (int) otv_consent_option( 'otv_consent_version' ) ),
		'gpc'     => ! otv_consent_option( 'otv_consent_ignore_gpc' ),
		'skip'    => otv_consent_skipped(),
		/* translators: %s: name of the other website, such as YouTube. */
		'always'  => __( 'Always load content from %s', 'omniatv-theme' ),
	);
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! otv_consent_front() ) {
			return;
		}
		wp_enqueue_style( 'omniatv-consent', OTV_URI . '/assets/css/consent.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/consent.css' ) );
		wp_enqueue_script( 'omniatv-consent', OTV_URI . '/assets/js/consent.js', array(), otv_asset_version( 'assets/js/consent.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'omniatv-consent', 'window.otvConsentConfig=' . wp_json_encode( otv_consent_config() ) . ';', 'before' );
		/*
		 * WooCommerce writes its order attribution cookies (sbjs_*) as soon as
		 * its script runs: it starts with the visitor's choice, read in the browser.
		 */
		if ( wp_script_is( 'wc-order-attribution', 'registered' ) ) {
			wp_add_inline_script(
				'wc-order-attribution',
				sprintf(
					'(function(o){if(o&&o.params){o.params.allowTracking=document.cookie.split("; ").indexOf(%s)>-1;}})(window.wc_order_attribution);',
					wp_json_encode( otv_consent_cookie_scope()['prefix'] . 'marketing=allow' )
				),
				'before'
			);
		}
	},
	100
);

/* The banner: in every page, shown by the script when there is no choice yet. */
add_action(
	'wp_footer',
	static function () {
		if ( ! otv_consent_front() ) {
			return;
		}
		$position   = 'bar' === otv_consent_option( 'otv_consent_position' ) ? 'bar' : 'corner';
		$categories = otv_consent_categories();
		printf( '<div class="otv-consent otv-consent--%s" role="dialog" aria-labelledby="otv-consent-title" aria-describedby="otv-consent-text" tabindex="-1" hidden>', esc_attr( $position ) );
		printf( '<h2 id="otv-consent-title" class="otv-consent__title">%s</h2>', esc_html( otv_consent_text( 'otv_consent_title' ) ) );
		printf( '<p id="otv-consent-text" class="otv-consent__text">%s</p>', esc_html( otv_consent_text( 'otv_consent_message' ) ) );
		echo '<div class="otv-consent__prefs" id="otv-consent-prefs" hidden>';
		foreach ( $categories as $name => list( $label, $about ) ) {
			printf(
				'<label class="otv-consent__cat"><input type="checkbox" data-otv-category="%1$s"%2$s><span><strong>%3$s</strong><small>%4$s</small></span></label>',
				esc_attr( $name ),
				'functional' === $name ? ' checked disabled' : '',
				esc_html( $label ),
				esc_html( $about )
			);
		}
		echo '</div><div class="otv-consent__buttons">';
		printf( '<button type="button" data-otv-consent="accept">%s</button>', esc_html__( 'Accept all', 'omniatv-theme' ) );
		printf( '<button type="button" data-otv-consent="reject">%s</button>', esc_html__( 'Reject all', 'omniatv-theme' ) );
		printf( '<button type="button" data-otv-consent="prefs" aria-expanded="false" aria-controls="otv-consent-prefs">%s</button>', esc_html__( 'Preferences', 'omniatv-theme' ) );
		printf( '<button type="button" data-otv-consent="save" hidden>%s</button>', esc_html__( 'Save preferences', 'omniatv-theme' ) );
		echo '</div>';
		$links = otv_consent_links();
		if ( $links ) {
			echo '<p class="otv-consent__links">';
			foreach ( $links as $label => $url ) {
				printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $label ) );
			}
			echo '</p>';
		}
		echo '</div>';
		otv_consent_reveal();
	},
	25
);

/**
 * Shows the banner while the page is still being read, not after the deferred
 * scripts: on phones it is often the largest thing on screen. The same test as
 * start() in consent.js, which takes over from here; the choices a Complianz
 * visitor made count as a choice.
 */
function otv_consent_reveal(): void {
	if ( otv_consent_skipped() ) {
		return;
	}
	$config = otv_consent_config();
	$chosen = array( $config['prefix'] . 'version=' . $config['version'] );
	$legacy = 1 === $config['version'] ? array( 'cmplz_banner-status=dismissed', 'cmplz_rt_banner-status=dismissed' ) : array();
	wp_print_inline_script_tag(
		sprintf(
			'(function(c,k,v,o){if(c.indexOf(k)>-1%s)return;if(c.join(";").indexOf(v)<0&&o.some(function(x){return c.indexOf(x)>-1}))return;document.querySelector(".otv-consent").hidden=false})(document.cookie.split("; "),%s,%s,%s);',
			$config['gpc'] ? '||navigator.globalPrivacyControl===true||navigator.doNotTrack==="1"' : '',
			wp_json_encode( $chosen[0] ),
			wp_json_encode( $config['prefix'] . 'version=' ),
			wp_json_encode( $legacy )
		),
		array( 'data-cfasync' => 'false' ) // Cloudflare's Rocket Loader would put it off again.
	);
}

/* A way back to the choices at the end of every page (the toolbar on phones adds its own). */
add_filter(
	'render_block_core/template-part',
	static function ( $html, $block ) {
		$end = strrpos( $html, '</footer>' );
		if ( false === $end || ! otv_consent_front() || 0 !== strpos( (string) ( $block['attrs']['slug'] ?? '' ), 'footer' ) ) {
			return $html;
		}
		return substr_replace( $html, '<p class="otv-cookie-footer is-always">' . otv_consent_button( '', 'otv-cookie-button' ) . '</p>', $end, 0 );
	},
	11,
	2
);

/* ---------- WP Consent API (the plugin, when it is there) ---------- */

add_filter(
	'wp_get_consent_type',
	static function ( $type ) {
		return otv_consent_on() ? 'optin' : $type;
	}
);

add_filter(
	'wp_consent_api_registered_' . get_template(),
	static function ( $registered ) {
		return otv_consent_on() ? true : $registered;
	}
);

/* ---------- Scripts that wait for consent ---------- */

/**
 * The script rules: category => list of handles ("handle:name") or parts of addresses.
 */
function otv_consent_script_rules(): array {
	static $rules = array();
	$blog = get_current_blog_id();
	if ( ! isset( $rules[ $blog ] ) ) {
		$rules[ $blog ] = array();
		foreach ( preg_split( '/[\r\n]+/', (string) otv_consent_option( 'otv_consent_scripts' ), -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
			if ( preg_match( '/^\s*(preferences|statistics|marketing)\s+(\S+)\s*$/', $line, $m ) ) {
				$rules[ $blog ][ $m[1] ][] = $m[2];
			}
		}
	}
	return $rules[ $blog ];
}

/** Mark every script of a piece of markup as waiting for a category. */
function otv_consent_hold_scripts( string $html, string $category ): string {
	$p = new WP_HTML_Tag_Processor( $html );
	while ( $p->next_tag( 'SCRIPT' ) ) {
		$type = strtolower( (string) $p->get_attribute( 'type' ) );
		if ( 'application/ld+json' === $type || 'application/json' === $type ) {
			continue;
		}
		if ( '' !== $type && 'text/javascript' !== $type ) {
			$p->set_attribute( 'data-otv-type', $type );
		}
		$p->set_attribute( 'type', 'text/plain' );
		$p->set_attribute( 'data-otv-category', $category );
	}
	return $p->get_updated_html();
}

add_filter(
	'script_loader_tag',
	static function ( $tag, $handle, $src ) {
		if ( ! otv_consent_front() || otv_consent_skipped() || 'omniatv-consent' === $handle ) {
			return $tag;
		}
		foreach ( otv_consent_script_rules() as $category => $rules ) {
			foreach ( $rules as $rule ) {
				if ( 'handle:' . $handle === $rule || ( 0 !== strpos( $rule, 'handle:' ) && false !== strpos( (string) $src, $rule ) ) ) {
					return otv_consent_hold_scripts( $tag, $category );
				}
			}
		}
		return $tag;
	},
	20,
	3
);
