<?php
/**
 * Consent: the cookie document (list of cookies and the visitor's switches),
 * and the shortcodes and blocks of Complianz once that plugin is gone.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * The list the theme starts with: what WordPress, the theme and the plugins it
 * knows of write. A site replaces it with its own (Theme settings → Cookies).
 *
 * @return array<int,array{0:string,1:string,2:string,3:string,4:string}> category, name, provider, purpose, duration.
 */
function otv_consent_default_cookies(): array {
	$own    = get_bloginfo( 'name' );
	$prefix = otv_consent_cookie_scope()['prefix'];
	/* translators: %d: number of days. */
	$days    = sprintf( _n( '%d day', '%d days', otv_consent_days(), 'omniatv-theme' ), otv_consent_days() );
	$session = __( 'Until the browser is closed', 'omniatv-theme' );
	$rows    = array(
		array( 'functional', $prefix . '*', $own, __( 'Remember your cookie choice.', 'omniatv-theme' ), $days ),
		array( 'functional', 'wordpress_logged_in_*, wordpress_sec_*', $own, __( 'Keep you signed in.', 'omniatv-theme' ), __( '2 days, or 14 days with “Remember me”', 'omniatv-theme' ) ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$rows[] = array( 'functional', 'woocommerce_*, wp_woocommerce_session_*', $own, __( 'Keep your cart and order.', 'omniatv-theme' ), __( '2 days', 'omniatv-theme' ) );
		$rows[] = array( 'marketing', 'sbjs_*', $own, __( 'Record where a shop order came from.', 'omniatv-theme' ), $session );
	}
	if ( class_exists( 'WC_Stripe' ) ) {
		$rows[] = array( 'functional', '__stripe_mid, __stripe_sid', 'Stripe', __( 'Secure card payments and fraud prevention.', 'omniatv-theme' ), __( 'Up to 1 year', 'omniatv-theme' ) );
	}
	if ( absint( get_option( 'otv_matomo_site_id', 0 ) ) && otv_consent_option( 'otv_matomo_tracking' ) && 'cookieless' !== otv_consent_matomo_mode() ) {
		$rows[] = array( 'statistics', '_pk_id.*', $own, __( 'Tell visits of the same browser apart (Matomo).', 'omniatv-theme' ), __( '13 months', 'omniatv-theme' ) );
		$rows[] = array( 'statistics', '_pk_ses.*, _pk_ref.*', $own, __( 'Follow one visit (Matomo).', 'omniatv-theme' ), __( '30 minutes to 6 months', 'omniatv-theme' ) );
	}
	$rows[] = array( 'marketing', __( 'Embedded content', 'omniatv-theme' ), 'YouTube, Vimeo, SoundCloud, X, Facebook, Instagram', __( 'Loaded only after you ask for it. The other company may set its own cookies.', 'omniatv-theme' ), __( 'Set by the other company', 'omniatv-theme' ) );
	return $rows;
}

/** The cookies of this site: the list of the settings, else the theme's. */
function otv_consent_cookies(): array {
	$rows = array();
	foreach ( preg_split( '/[\r\n]+/', (string) otv_consent_option( 'otv_consent_cookies' ), -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
		$row = array_map( 'trim', explode( '|', $line ) );
		if ( count( $row ) >= 2 && isset( otv_consent_categories()[ $row[0] ] ) ) {
			$rows[] = array_pad( array_slice( $row, 0, 5 ), 5, '' );
		}
	}
	return $rows ? $rows : otv_consent_default_cookies();
}

/** The document: introduction, then each category with its switch and cookies. */
function otv_consent_document(): string {
	static $copy = 0;
	++$copy;
	$intro = trim( (string) otv_consent_option( 'otv_consent_intro' ) );
	if ( '' === $intro ) {
		$intro = __( "This page lists the cookies and similar technologies this website uses, and lets you choose which of them you allow. A cookie is a small file your browser keeps. Necessary ones cannot be switched off; the others are used only if you allow them, and you can change your mind here at any time.", 'omniatv-theme' );
	}
	$rows = otv_consent_cookies();
	$out  = '<div class="otv-cookiedoc">' . wpautop( wp_kses_post( $intro ) );
	foreach ( otv_consent_categories() as $category => list( $label, $about ) ) {
		$out .= '<section class="otv-cookiedoc__cat"><h2>' . esc_html( $label ) . '</h2>';
		if ( 'functional' === $category ) {
			$out .= '<p><strong>' . esc_html__( 'Always on', 'omniatv-theme' ) . '</strong></p>';
		} elseif ( otv_consent_front() ) {
			/* translators: %s: name of the category. */
			$out .= sprintf( '<p><label class="otv-cookiedoc__switch"><input type="checkbox" data-otv-category="%s"> %s</label></p>', esc_attr( $category ), esc_html( sprintf( __( 'Allow: %s', 'omniatv-theme' ), $label ) ) );
		}
		$out .= '<p>' . esc_html( $about ) . '</p>';
		$mine = array_filter( $rows, static fn( $row ) => $row[0] === $category );
		if ( $mine ) {
			$heads = array( __( 'Name', 'omniatv-theme' ), __( 'Provider', 'omniatv-theme' ), __( 'Purpose', 'omniatv-theme' ), __( 'Duration', 'omniatv-theme' ) );
			$out  .= '<figure class="wp-block-table otv-cookiedoc__table"><table><thead><tr><th>' . implode( '</th><th>', array_map( 'esc_html', $heads ) ) . '</th></tr></thead><tbody>';
			foreach ( $mine as $row ) {
				$out .= '<tr><td>' . implode( '</td><td>', array_map( 'esc_html', array_slice( $row, 1 ) ) ) . '</td></tr>';
			}
			$out .= '</tbody></table></figure>';
		}
		$out .= '</section>';
	}
	if ( otv_consent_front() ) {
		$out .= sprintf(
			'<p class="otv-cookiedoc__buttons"><button type="button" data-otv-consent="save">%s</button> <button type="button" data-otv-consent="accept">%s</button> <button type="button" data-otv-consent="reject">%s</button></p><p class="otv-cookiedoc__saved" role="status" hidden>%s</p>',
			esc_html__( 'Save preferences', 'omniatv-theme' ),
			esc_html__( 'Accept all', 'omniatv-theme' ),
			esc_html__( 'Reject all', 'omniatv-theme' ),
			esc_html__( 'Your choice is saved.', 'omniatv-theme' )
		);
	}
	return $out . '</div>';
}

add_shortcode( 'otv-cookie-document', static fn() => otv_consent_on() ? otv_consent_document() : '' );

/* ---------- Content written for Complianz ---------- */

/* After plugins and the theme's settings are loaded: Complianz registers its own. */
add_action(
	'init',
	static function () {
		if ( ! otv_consent_on() ) {
			return;
		}
		$document = static fn() => otv_consent_document();
		add_shortcode( 'cmplz-document', $document );
		add_shortcode( 'cmplz-manage-consent', $document );
		add_shortcode(
			'cmplz-cookies',
			static fn() => otv_consent_document()
		);
		add_shortcode( 'cmplz-revoke-link', static fn( $atts ) => otv_consent_button( (string) ( ( (array) $atts )['text'] ?? '' ) ) );
		add_shortcode(
			'cmplz-accept-link',
			static function ( $atts ) {
				$text = (string) ( ( (array) $atts )['text'] ?? '' );
				return sprintf( '<button type="button" class="otv-consent-allow" data-otv-allow="marketing">%s</button>', esc_html( $text ? $text : __( 'Allow content from other websites', 'omniatv-theme' ) ) );
			}
		);
		/* [cmplz-consent-area]…[/cmplz-consent-area] and its block: shown with consent. */
		add_shortcode(
			'cmplz-consent-area',
			static function ( $atts, $content = '' ) {
				$atts     = (array) $atts;
				$category = (string) ( $atts['cat'] ?? $atts['category'] ?? 'marketing' );
				$category = isset( otv_consent_categories()[ $category ] ) ? $category : 'marketing';
				if ( is_feed() ) {
					return '';
				}
				return sprintf(
					'<div class="otv-consent-area" data-otv-area="%1$s"><p class="otv-consent-area__ask"><button type="button" data-otv-allow="%1$s">%2$s</button></p><template>%3$s</template></div>',
					esc_attr( $category ),
					esc_html__( 'Allow cookies to see this content', 'omniatv-theme' ),
					do_shortcode( (string) $content )
				);
			}
		);
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'complianz/document' ) ) {
			register_block_type( 'complianz/document', array( 'render_callback' => $document ) );
		}
	},
	20
);
