<?php
/**
 * The theme's design: rounded tiles, the colours and fonts that go with them
 * (assets/css/theme.css), the omniatv/stories and omniatv/support blocks, and
 * the few template choices WordPress cannot make by the file name alone.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/*
 * The editor's canvas has none of the body classes the design's rules start with,
 * so it gets a copy of the stylesheet without them. The front page is edited
 * without its template, so there the blocks' root stands in for the template.
 */
add_filter(
	'block_editor_settings_all',
	static function ( $settings, $context ) {
		$post = $context->post ?? null;
		$front = $post && (int) get_option( 'page_on_front' ) === $post->ID;
		$text  = $post && ! $front && in_array( $post->post_type, array( 'post', 'page' ), true ) ? $post->post_type : '';
		$css   = otv_design_editor_css( $front, $text );
		if ( '' !== $css ) {
			$settings['styles'][] = array(
				'css'     => $css,
				'baseURL' => OTV_URI . '/assets/css/theme.css',
			);
		}
		return $settings;
	},
	10,
	2
);

/* A switch to preview the dark colours in the editors. */
add_action(
	'enqueue_block_editor_assets',
	static function () {
		// Not in the widgets editors: "wp-editor" must not load there.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && in_array( $screen->base, array( 'widgets', 'customize' ), true ) ) {
			return;
		}
		wp_enqueue_script( 'omniatv-editor-scheme', OTV_URI . '/assets/js/editor-scheme.js', array( 'wp-plugins', 'wp-editor', 'wp-element' ), otv_asset_version( 'assets/js/editor-scheme.js' ), true );
		wp_localize_script(
			'omniatv-editor-scheme',
			'otvEditorScheme',
			array(
				'dark'  => __( 'Preview dark colours', 'omniatv-theme' ),
				'light' => __( 'Preview light colours', 'omniatv-theme' ),
			)
		);
	}
);

/**
 * @param bool   $front Editing the static front page.
 * @param string $text  "post" or "page" when its text is edited without the
 *                      template: the editor's root then stands in for the
 *                      template's text box.
 */
function otv_design_editor_css( bool $front, string $text = '' ): string {
	// phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the theme.
	$css   = (string) file_get_contents( OTV_DIR . '/assets/css/theme.css' )
		. (string) file_get_contents( OTV_DIR . '/assets/css/theme-inner.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$fonts = otv_has_own_fonts() ? array( '.otv-site-fonts', ':not(.otv-site-fonts)' ) : array( ':not(.otv-site-fonts)', '.otv-site-fonts' );
	// A class for each one dropped, so that the rules keep winning over what they beat on the site.
	$css   = str_replace( 'body.otv-tiles' . $fonts[0], 'body.editor-styles-wrapper.editor-styles-wrapper', $css );
	$css   = str_replace( 'body.otv-tiles' . $fonts[1], 'body.otv-never', $css );
	$css   = str_replace( 'body.otv-tiles', 'body.editor-styles-wrapper', $css );
	if ( $front ) {
		$css = str_replace( '.otv-front-content .wp-block-post-content', '.is-root-container', $css );
		$css = (string) preg_replace( '/(\.otv-main)?\.otv-front(-content)?(?![\w-])/', '.is-root-container', $css );
	}
	if ( '' !== $text ) {
		$css = str_replace( '.otv-content-box', '.is-root-container', $css );
	}
	if ( '' !== $text ) {
		// On the site the text's links, buttons too, take the accent's ink.
		$css .= '.editor-styles-wrapper .is-root-container .wp-block-button .wp-block-button__link { color: var(--ot-accent-ink); }';
	}
	if ( 'page' === $text ) {
		// The site's side gutters around a page's text box.
		$css .= '.editor-styles-wrapper.editor-styles-wrapper .is-root-container { box-sizing: border-box; width: calc(100% - 48px); margin-inline: auto !important; }';
		// And, on a wide screen, its greatest width (the title's too).
		$css .= '.editor-styles-wrapper.editor-styles-wrapper .is-root-container, .editor-styles-wrapper .editor-visual-editor__post-title-wrapper { box-sizing: border-box; max-width: var(--wp--style--global--wide-size, 1392px); margin-inline: auto !important; }';
	}
	if ( 'post' === $text ) {
		// The article's column is 920px wide on the site (theme-inner.css).
		$css .= '.editor-styles-wrapper.editor-styles-wrapper .is-root-container, .editor-styles-wrapper .editor-visual-editor__post-title-wrapper { box-sizing: border-box; max-width: 920px; margin-inline: auto !important; }'
			. 'body .editor-visual-editor__post-title-wrapper .editor-post-title { font-size: clamp(30px, 5.2vw, 52px); line-height: 1.08; letter-spacing: -.035em; }';
	}
	// A server-rendered block sits inside one more box in the editor, which has to fill the column.
	// The site shows no title above the front page: small and pale here, still editable.
	if ( $front ) {
		// The site's front page stops at the wide width (plus the side gutters here).
		$css .= '.editor-styles-wrapper.editor-styles-wrapper .is-root-container, .editor-styles-wrapper .editor-visual-editor__post-title-wrapper { box-sizing: border-box; width: 100%; max-width: calc(var(--wp--style--global--wide-size, 1392px) + 56px); margin-inline: auto !important; padding-inline: 28px !important; }';
		$css .= '@media (max-width: 700px) { .editor-styles-wrapper.editor-styles-wrapper .is-root-container, .editor-styles-wrapper .editor-visual-editor__post-title-wrapper { padding-inline: 18px !important; } }';
		$css .= 'body .editor-visual-editor__post-title-wrapper .editor-post-title { font-size: 15px; opacity: .45; }';
	}
	// The header's "set this up" messages are editor only: kept small, so they do not push the menus aside.
	$css .= '.otv-header--tiles [data-type="omniatv/support"] > *, .otv-header--tiles [data-type="omniatv/sidebar"] { max-width: 220px; font-size: 11px; line-height: 1.3; }'
		. '.otv-header--tiles .otv-sidebar--placeholder p { margin: 0; font-size: inherit; }';
	return $css . '.otv-hero__lead > * { flex: 1; min-width: 0; }';
}
add_filter(
	'body_class',
	static function ( $classes ) {
		$classes[] = 'otv-tiles';
		if ( otv_has_own_fonts() ) {
			$classes[] = 'otv-site-fonts';
		}
		return $classes;
	}
);

/**
 * Whether the site chose its own fonts under Styles: the design then uses them
 * instead of the ones it comes with.
 */
function otv_has_own_fonts(): bool {
	static $own = null;
	if ( null === $own ) {
		$own = false;
		foreach ( array( 'body', 'heading' ) as $role ) {
			$path = array( 'custom', 'font', $role );
			if ( wp_get_global_settings( $path ) !== wp_get_global_settings( $path, array( 'origin' => 'base' ) ) ) {
				$own = true;
				break;
			}
		}
	}
	return $own;
}

/*
 * templates/front-page.html shows a static front page's own content, edited in
 * the page editor. WordPress would also use it for a front page that lists posts
 * and for further pages of a paged one: those keep the posts list and the page.
 */
add_filter(
	'frontpage_template_hierarchy',
	static function ( $templates ) {
		return is_page() && ! is_paged() ? $templates : array_values( array_diff( $templates, array( 'front-page.php' ) ) );
	}
);

/*
 * The shop draws its checkout (also: order received, pay for an order) with a
 * bare header of its own and no footer. templates/page-checkout.html keeps the
 * site's, as on the cart. After the shop's filter, so that it comes first.
 */
add_filter(
	'page_template_hierarchy',
	static function ( $templates ) {
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			array_unshift( $templates, 'page-checkout.php' );
		}
		return $templates;
	},
	20
);

/**
 * Width and height of the light logo. An SVG is read from its file (WordPress
 * keeps no size for it, and on a network the file may be the main site's),
 * other pictures from the media library. Kept until the address changes.
 *
 * @return float[] Empty when unknown.
 */
function otv_logo_light_size( string $url ): array {
	$kept = get_option( 'otv_logo_light_dims' );
	if ( is_array( $kept ) && ( $kept['url'] ?? '' ) === $url ) {
		return $kept['size'];
	}
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( str_ends_with( strtolower( $path ), '.svg' ) ) {
		$size = otv_svg_size( otv_content_file( $path ) );
	} else {
		$id   = attachment_url_to_postid( $url );
		$meta = $id ? wp_get_attachment_metadata( $id ) : false;
		$size = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? array( (float) $meta['width'], (float) $meta['height'] ) : array();
	}
	update_option( 'otv_logo_light_dims', array( 'url' => $url, 'size' => $size ), true );
	return $size;
}

/** The file behind an address path inside wp-content, or an empty string. */
function otv_content_file( string $path ): string {
	$base = (string) wp_parse_url( content_url( '/' ), PHP_URL_PATH );
	$at   = strpos( $path, '/' . basename( WP_CONTENT_DIR ) . '/' );
	if ( 0 === strpos( $path, $base ) ) {
		$rest = substr( $path, strlen( $base ) );
	} elseif ( false !== $at ) { // A site under a folder of the network.
		$rest = substr( $path, $at + strlen( basename( WP_CONTENT_DIR ) ) + 2 );
	} else {
		return '';
	}
	$file = realpath( WP_CONTENT_DIR . '/' . rawurldecode( $rest ) );
	return $file && str_starts_with( wp_normalize_path( $file ), trailingslashit( wp_normalize_path( (string) realpath( WP_CONTENT_DIR ) ) ) ) ? $file : '';
}

/** @return float[] Width and height of an SVG file's viewBox, empty when it has none. */
function otv_svg_size( string $file ): array {
	$head = is_readable( $file ) ? (string) file_get_contents( $file, false, null, 0, 4096 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	$num  = '[\s,]+(-?[\d.]+)';
	if ( preg_match( '/<svg\b[^>]*?\sviewBox\s*=\s*["\']\s*-?[\d.]+[\s,]+-?[\d.]+' . $num . $num . '/i', $head, $m ) && $m[1] > 0 && $m[2] > 0 ) {
		return array( (float) $m[1], (float) $m[2] );
	}
	return array();
}

/*
 * A logo made for a dark header may not show on the new light one: the setting
 * adds a second picture, used in the light color scheme.
 */
add_filter(
	'render_block_core/site-logo',
	static function ( $html ) {
		$light = (string) get_option( 'otv_logo_light', '' );
		if ( '' === $light || '' === $html ) {
			return $html;
		}
		return (string) preg_replace_callback(
			'/<img\b[^>]*>/',
			static function ( $m ) use ( $light ) {
				$dark  = preg_replace( '/class="/', 'class="otv-logo-dark ', $m[0], 1 );
				$image = preg_replace( '/\s(?:srcset|sizes|height)="[^"]*"/', '', $m[0] );
				$image = preg_replace( '/\ssrc="[^"]*"/', ' src="' . esc_url( $light ) . '"', $image, 1 );
				// The height that keeps this picture's shape, so that its room is there before it loads.
				$size = otv_logo_light_size( $light );
				if ( $size && preg_match( '/\swidth="(\d+)"/', $image, $w ) ) {
					$image = preg_replace( '/<img\b/', '<img height="' . (int) round( $w[1] * $size[1] / $size[0] ) . '"', $image, 1 );
				}
				return preg_replace( '/class="/', 'class="otv-logo-light ', $image, 1 ) . $dark;
			},
			$html,
			1
		);
	}
);

add_action(
	'after_setup_theme',
	static function () {
		register_nav_menus(
			array(
				'header-main'  => __( 'Header: main menu', 'omniatv-theme' ),
				'list-filters' => __( 'Lists: category filters', 'omniatv-theme' ),
				'chips'        => __( 'Front page: topic chips', 'omniatv-theme' ),
				'footer-legal' => __( 'Footer: legal pages', 'omniatv-theme' ),
			)
		);
	}
);

/**
 * How far a Crowdfunding for WooCommerce product has got, in percent of its
 * goal. Null when there is no goal or the plugin is not active.
 */
function otv_crowdfunding_percent( int $product_id ): ?float {
	if ( $product_id <= 0 || ! shortcode_exists( 'product_crowdfunding_total_sum' )
		|| (float) get_post_meta( $product_id, '_alg_crowdfunding_goal_sum', true ) <= 0 ) {
		return null;
	}
	// The plugin adds up the orders each time: keep the answer for five minutes.
	$key    = 'otv_cfb_pct_' . $product_id;
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached[0];
	}
	$raw = do_shortcode( sprintf( '[product_crowdfunding_total_sum product_id="%d" type="percent" round_precision="0" show_if_zero="yes"]', $product_id ) );
	$raw = str_replace( ',', '.', trim( html_entity_decode( wp_strip_all_tags( (string) $raw ), ENT_QUOTES ) ) );
	$percent = preg_match( '/-?\d+(?:\.\d+)?/', $raw, $m ) ? max( 0.0, (float) $m[0] ) : null;
	set_transient( $key, array( $percent ), 5 * MINUTE_IN_SECONDS );
	return $percent;
}

function otv_design_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Leading articles', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_lead_sticky_only" value="1" <?php checked( (bool) get_option( 'otv_lead_sticky_only' ) ); ?>> <?php esc_html_e( 'Only pinned (sticky) posts', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'The leading articles of the front page are the newest pinned posts, up to three, and are not filled up with other articles. The list of latest articles has all the others, by date. With no pinned post at all, the newest articles lead.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-topics-mode"><?php esc_html_e( 'Tags in the topic strip', 'omniatv-theme' ); ?></label></th>
		<td>
			<select id="otv-topics-mode" name="otv_topics_mode">
				<?php
				$otv_modes = array(
					'total'  => __( 'Most articles overall', 'omniatv-theme' ),
					'active' => __( 'Most articles, among the recently active', 'omniatv-theme' ),
					'recent' => __( 'Latest articles, with a minimum number', 'omniatv-theme' ),
					'manual' => __( 'Chosen by hand', 'omniatv-theme' ),
				);
				foreach ( $otv_modes as $otv_value => $otv_name ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $otv_value ), selected( get_option( 'otv_topics_mode', 'active' ), $otv_value, false ), esc_html( $otv_name ) );
				}
				?>
			</select>
			<p>
				<label for="otv-topics-days"><?php esc_html_e( 'Recently active: days', 'omniatv-theme' ); ?></label>
				<input id="otv-topics-days" type="number" min="1" name="otv_topics_days" class="small-text" value="<?php echo esc_attr( (string) (int) get_option( 'otv_topics_days', 90 ) ); ?>">
			</p>
			<p>
				<label for="otv-topics-min"><?php esc_html_e( 'Latest articles: minimum number', 'omniatv-theme' ); ?></label>
				<input id="otv-topics-min" type="number" min="1" name="otv_topics_min" class="small-text" value="<?php echo esc_attr( (string) (int) get_option( 'otv_topics_min', 5 ) ); ?>">
			</p>
			<p>
				<label for="otv-topics-manual"><?php esc_html_e( 'Chosen by hand: tags', 'omniatv-theme' ); ?></label><br>
				<input id="otv-topics-manual" type="text" name="otv_topics_manual" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'otv_topics_manual', '' ) ); ?>">
			</p>
			<p class="description"><?php esc_html_e( 'Names, slugs or IDs, comma separated, shown in this order.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-hidden-topics"><?php esc_html_e( 'Tags to leave out of the topic tiles', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-hidden-topics" type="text" name="otv_hidden_topics" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'otv_hidden_topics', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'Names, slugs or IDs, comma separated. They are left out of the topic tiles only; everywhere else they show as usual.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv_topics_page"><?php esc_html_e( 'Topics page', 'omniatv-theme' ); ?></label></th>
		<td>
			<?php wp_dropdown_pages( array( 'name' => 'otv_topics_page', 'id' => 'otv_topics_page', 'selected' => (int) get_option( 'otv_topics_page', 0 ), 'show_option_none' => esc_html__( '— none —', 'omniatv-theme' ), 'option_none_value' => 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p class="description"><?php esc_html_e( 'This page starts with the topics that have the most articles, then all the others.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-logo-light"><?php esc_html_e( 'Logo for light backgrounds', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-logo-light" type="url" name="otv_logo_light" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'otv_logo_light', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'Picture address from the Media library, when the site logo is made for a dark header. Empty: the site logo.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-support-url"><?php esc_html_e( 'Support button', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-support-url" type="url" name="otv_support_url" class="regular-text" placeholder="https://example.org/support/" value="<?php echo esc_attr( (string) get_option( 'otv_support_url', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'Used by the support buttons. With a support product (see “WooCommerce: support product”) they also show the funding progress. Both empty: no support buttons.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
