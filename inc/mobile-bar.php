<?php
/**
 * Phones: one bottom toolbar (contents, back to top, appearance) in place of the
 * floating buttons, off until it is set in Appearance → Theme settings.
 *
 * With it on, phones also lose the floating tabs of Easy Table of Contents and
 * Complianz. The consent choice is reopened from the end of the menu and from
 * the footer, and the consent banner is a low card with its buttons side by side.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

function otv_mobile_bar_on(): bool {
	return (bool) get_option( 'otv_mobile_bar' ) && ! is_admin() && ! is_feed() && ! is_embed();
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! otv_mobile_bar_on() ) {
			return;
		}
		wp_enqueue_style( 'omniatv-mobile-bar', OTV_URI . '/assets/css/mobile-bar.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/mobile-bar.css' ) );
		wp_enqueue_script( 'omniatv-mobile-bar', OTV_URI . '/assets/js/mobile-bar.js', array( 'omniatv-theme' ), otv_asset_version( 'assets/js/mobile-bar.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	},
	20
);

add_action(
	'wp_footer',
	static function () {
		if ( ! otv_mobile_bar_on() ) {
			return;
		}
		/* Without a table of contents plugin, the script lists the article's own headings. */
		$own = is_singular() && ! class_exists( 'ezTOC' );
		printf(
			'<nav class="otv-mbar is-away" aria-label="%s"%s>',
			esc_attr__( 'Page tools', 'omniatv-theme' ),
			$own ? ' data-headings=".wp-block-post-content :is(h2, h3)"' : ''
		);
		/* "Contents" stays hidden until the script finds something to list. */
		printf(
			'<div class="otv-mbar__item otv-mbar__toc" hidden><button type="button" class="otv-mbar__btn" aria-expanded="false" aria-controls="otv-mbar-toc">%s<span>%s</span></button><div id="otv-mbar-toc" class="otv-mbar__sheet" hidden></div></div>',
			otv_icon( 'list' ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html__( 'Contents', 'omniatv-theme' )
		);
		printf(
			'<div class="otv-mbar__item"><button type="button" class="otv-mbar__btn otv-mbar__top">%s<span>%s</span></button></div>',
			otv_icon( 'arrow-up' ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html__( 'Top', 'omniatv-theme' )
		);
		/* The same classes as the colour scheme block, so theme.js runs it. */
		if ( apply_filters( 'otv_color_scheme_enabled', true ) ) {
			printf(
				'<div class="otv-mbar__item"><button type="button" class="otv-mbar__btn otv-scheme__toggle" aria-expanded="false">%1$s<span>%2$s</span></button><div class="otv-mbar__sheet otv-scheme__menu" role="group" aria-label="%2$s" hidden>',
				otv_icon( 'contrast' ), // phpcs:ignore WordPress.Security.EscapeOutput
				esc_html__( 'Appearance', 'omniatv-theme' )
			);
			foreach (
				array(
					'auto'  => array( 'contrast', __( 'Automatic', 'omniatv-theme' ) ),
					'light' => array( 'sun', __( 'Light', 'omniatv-theme' ) ),
					'dark'  => array( 'moon', __( 'Dark', 'omniatv-theme' ) ),
				) as $scheme => $choice
			) {
				printf(
					'<button type="button" data-scheme="%s" aria-pressed="false">%s<span>%s</span></button>',
					esc_attr( $scheme ),
					otv_icon( $choice[0] ), // phpcs:ignore WordPress.Security.EscapeOutput
					esc_html( $choice[1] )
				);
			}
			echo '</div></div>';
		}
		echo '</nav>';
	},
	30
);

/* A button Complianz listens to: it reopens the consent banner. */
function otv_cookie_button(): string {
	if ( otv_consent_front() ) {
		return otv_consent_button( '', 'otv-cookie-button' );
	}
	if ( ! defined( 'CMPLZ_VERSION' ) ) {
		return '';
	}
	return '<button type="button" class="cmplz-manage-consent otv-cookie-button">' . esc_html__( 'Cookie settings', 'omniatv-theme' ) . '</button>';
}

/* At the end of the phone menu. */
add_filter(
	'render_block_omniatv/menu',
	static function ( $html ) {
		if ( ! otv_mobile_bar_on() || '' === otv_cookie_button() ) {
			return $html;
		}
		return str_replace( '</nav></div></div>', '</nav>' . otv_cookie_button() . '</div></div>', $html );
	}
);

/* At the end of the footer. */
add_filter(
	'render_block_core/template-part',
	static function ( $html, $block ) {
		$end = strrpos( $html, '</footer>' );
		if ( false === $end || otv_consent_on() || ! otv_mobile_bar_on() || '' === otv_cookie_button() || 0 !== strpos( (string) ( $block['attrs']['slug'] ?? '' ), 'footer' ) ) {
			return $html;
		}
		return substr_replace( $html, '<p class="otv-cookie-footer">' . otv_cookie_button() . '</p>', $end, 0 );
	},
	10,
	2
);

/** The settings row (called from the Theme settings screen). */
function otv_mobile_bar_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Toolbar on phones', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_mobile_bar" value="1" <?php checked( (bool) get_option( 'otv_mobile_bar' ) ); ?>> <?php esc_html_e( 'Replace the floating buttons with a toolbar at the bottom', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Contents, back to top and appearance. It appears when the reader scrolls up and hides while they scroll down. With Complianz, its floating tab is replaced on phones by “Cookie settings” in the menu and the footer, and the banner becomes lower. The floating tab of Easy Table of Contents is hidden on phones.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
