<?php
/**
 * The "tiles" design: a second look of the theme (rounded tiles, its own
 * header, footer and front page), chosen under Appearance → Theme settings.
 * The classic look stays the default.
 *
 * Before switching, whoever may edit the theme can preview it: add
 * ?otv_design=tiles to any address (or use the admin bar). Only that account
 * sees it, until ?otv_design=classic or the admin bar link ends it.
 *
 * The design is made of templates/tiles-*.html, the header-tiles and
 * footer-tiles parts (used wherever a template asks for the header or footer),
 * the omniatv/stories and omniatv/support blocks, and assets/css/tiles.css.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

const OTV_PREVIEW_META = 'otv_design_preview';

/**
 * The design of this page view: "tiles" or "classic".
 */
function otv_design(): string {
	if ( is_user_logged_in() && current_user_can( 'edit_theme_options' ) ) {
		$preview = (string) get_user_meta( get_current_user_id(), OTV_PREVIEW_META, true );
		if ( 'tiles' === $preview ) {
			return 'tiles';
		}
	}
	return 'tiles' === get_option( 'otv_design' ) ? 'tiles' : 'classic';
}

/* The design applies to the site's pages, never to wp-admin, the editor or the REST API. */
function otv_is_tiles(): bool {
	return ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && 'tiles' === otv_design();
}

add_action(
	'template_redirect',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification -- only changes what the current account itself sees.
		$wanted = isset( $_GET['otv_design'] ) ? sanitize_key( wp_unslash( $_GET['otv_design'] ) ) : '';
		if ( '' === $wanted || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		if ( 'tiles' === $wanted ) {
			update_user_meta( get_current_user_id(), OTV_PREVIEW_META, 'tiles' );
		} else {
			delete_user_meta( get_current_user_id(), OTV_PREVIEW_META );
		}
		nocache_headers();
		wp_safe_redirect( remove_query_arg( 'otv_design' ) );
		exit;
	},
	1
);

add_action(
	'admin_bar_menu',
	static function ( $bar ) {
		if ( is_admin() || ! current_user_can( 'edit_theme_options' ) || 'tiles' === get_option( 'otv_design' ) ) {
			return;
		}
		$on = 'tiles' === otv_design();
		$bar->add_node(
			array(
				'id'    => 'otv-design',
				'title' => esc_html( $on ? __( 'End new design preview', 'omniatv-theme' ) : __( 'Preview new design', 'omniatv-theme' ) ),
				'href'  => esc_url( add_query_arg( 'otv_design', $on ? 'classic' : 'tiles' ) ),
			)
		);
	},
	80
);

/* The stylesheet: also asked for by the blocks of the design (block.json "style"). */
add_action(
	'init',
	static function () {
		// Blocks of the design name this as their style, which the editor always loads: nothing there while the classic design is in use.
		$src = is_admin() && 'tiles' !== get_option( 'otv_design' ) ? false : OTV_URI . '/assets/css/tiles.css';
		wp_register_style( 'omniatv-tiles', $src, array(), otv_asset_version( 'assets/css/tiles.css' ) );
		wp_register_style( 'omniatv-tiles-inner', OTV_URI . '/assets/css/tiles-inner.css', array(), otv_asset_version( 'assets/css/tiles-inner.css' ) );
	},
	5
);
/*
 * The editor's canvas has none of the body classes the design's rules start with,
 * so it gets a copy of the stylesheet without them. The front page is edited
 * without its template, so there the blocks' root stands in for the template.
 */
add_filter(
	'block_editor_settings_all',
	static function ( $settings, $context ) {
		if ( 'tiles' !== otv_design() ) {
			return $settings;
		}
		$post = $context->post ?? null;
		$css  = otv_design_editor_css( $post && (int) get_option( 'page_on_front' ) === $post->ID );
		if ( '' !== $css ) {
			$settings['styles'][] = array(
				'css'     => $css,
				'baseURL' => OTV_URI . '/assets/css/tiles.css',
			);
		}
		return $settings;
	},
	10,
	2
);

function otv_design_editor_css( bool $front ): string {
	// phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the theme.
	$css   = (string) file_get_contents( OTV_DIR . '/assets/css/tiles.css' )
		. (string) file_get_contents( OTV_DIR . '/assets/css/tiles-inner.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$fonts = otv_has_own_fonts() ? array( '.otv-site-fonts', ':not(.otv-site-fonts)' ) : array( ':not(.otv-site-fonts)', '.otv-site-fonts' );
	$css   = str_replace( 'body.otv-tiles' . $fonts[0], 'body', $css );
	$css   = str_replace( 'body.otv-tiles' . $fonts[1], 'body.otv-never', $css );
	$css   = str_replace( 'body.otv-tiles', 'body', $css );
	if ( $front ) {
		$css = str_replace( '.otv-front-content .wp-block-post-content', '.is-root-container', $css );
		$css = (string) preg_replace( '/(\.otv-main)?\.otv-front(-content)?(?![\w-])/', '.is-root-container', $css );
	}
	// A server-rendered block sits inside one more box in the editor, which has to fill the column.
	return $css . '.otv-hero__lead > * { flex: 1; min-width: 0; }';
}
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( otv_is_tiles() ) {
			wp_enqueue_style( 'omniatv-tiles' );
		}
	},
	20
);
/*
 * The inner pages' part of the design goes right after tiles.css, wherever that
 * is in the queue: the design's blocks ask for it while the page renders, which
 * puts it ahead of the theme's own stylesheet, and the two halves keep together.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$styles = wp_styles();
		$at     = array_search( 'omniatv-tiles', $styles->queue, true );
		if ( false !== $at && otv_needs_inner_css() && ! in_array( 'omniatv-tiles-inner', $styles->queue, true ) ) {
			array_splice( $styles->queue, $at + 1, 0, 'omniatv-tiles-inner' );
		}
	},
	21
);
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( otv_is_tiles() ) {
			$classes[] = 'otv-tiles';
			if ( otv_has_own_fonts() ) {
				$classes[] = 'otv-site-fonts';
			}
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
 * Front page. A static front page shows that page's own content, edited in the
 * page editor (templates/tiles-front-page.html). A front page that lists posts
 * is the design's posts list, like any further page of it.
 */
add_filter(
	'frontpage_template_hierarchy',
	static function ( $templates ) {
		if ( otv_is_tiles() && is_front_page() && is_page() && ! is_paged() ) {
			array_unshift( $templates, 'tiles-front-page.php' );
		}
		return $templates;
	}
);

/*
 * The design's own layout of the other pages, built from the same blocks:
 * articles (posts only), lists and search.
 */
foreach ( array( 'single', 'category', 'tag', 'author', 'search', 'home' ) as $otv_type ) {
	add_filter(
		$otv_type . '_template_hierarchy',
		static function ( $templates ) use ( $otv_type ) {
			$map = array(
				'single'   => 'tiles-single',
				'category' => 'tiles-archive',
				'tag'      => 'tiles-archive',
				'author'   => 'tiles-author',
				'search'   => 'tiles-search',
				'home'     => 'tiles-blog',
			);
			if ( ! otv_is_tiles()
				|| ( 'single' === $otv_type && ! is_singular( 'post' ) ) ) {
				return $templates;
			}
			/* A custom template chosen for one post or term stays. */
			$at = 0;
			if ( 'single' === $otv_type ) {
				$custom = (string) get_page_template_slug();
				if ( '' !== $custom ) {
					$at = 1;
				}
			}
			array_splice( $templates, $at, 0, $map[ $otv_type ] . '.php' );
			return $templates;
		}
	);
}
unset( $otv_type );

/*
 * The shop draws its checkout (also: order received, pay for an order) with a
 * bare header of its own and no footer. The design keeps the site's, as on the
 * cart. After the shop's filter, so that this template comes first.
 */
add_filter(
	'page_template_hierarchy',
	static function ( $templates ) {
		if ( otv_is_tiles() && function_exists( 'is_checkout' ) && is_checkout() ) {
			array_unshift( $templates, 'tiles-checkout.php' );
		}
		return $templates;
	},
	20
);

/* Parts of a page's content that belong to the new design only. */
add_filter(
	'pre_render_block',
	static function ( $html, $block ) {
		$class = (string) ( $block['attrs']['className'] ?? '' );
		return preg_match( '/(?:^|\s)otv-new-only(?:\s|$)/', $class ) && ! otv_is_tiles() && ! is_admin() ? '' : $html;
	},
	10,
	2
);

/* Every template's header and footer become the design's own. */
add_filter(
	'render_block_data',
	static function ( $block ) {
		if ( 'core/template-part' === $block['blockName'] && otv_is_tiles() ) {
			$slug = $block['attrs']['slug'] ?? '';
			if ( 'header' === $slug || 'footer' === $slug ) {
				$block['attrs']['slug'] = $slug . '-tiles';
			}
		}
		return $block;
	}
);

/*
 * A logo made for a dark header may not show on the new light one: the setting
 * adds a second picture, used in the light color scheme.
 */
add_filter(
	'render_block_core/site-logo',
	static function ( $html ) {
		$light = otv_is_tiles() ? (string) get_option( 'otv_logo_light', '' ) : '';
		if ( '' === $light || '' === $html ) {
			return $html;
		}
		return (string) preg_replace_callback(
			'/<img\b[^>]*>/',
			static function ( $m ) use ( $light ) {
				$dark  = preg_replace( '/class="/', 'class="otv-logo-dark ', $m[0], 1 );
				$image = preg_replace( '/\s(?:srcset|sizes|height)="[^"]*"/', '', $m[0] );
				$image = preg_replace( '/\ssrc="[^"]*"/', ' src="' . esc_url( $light ) . '"', $image, 1 );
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
				'header-main'  => __( 'Header: main menu (new design)', 'omniatv-theme' ),
				'list-filters' => __( 'Lists: category filters (new design)', 'omniatv-theme' ),
				'chips'        => __( 'Front page: topic chips (new design)', 'omniatv-theme' ),
				'footer-legal' => __( 'Footer: legal pages (new design)', 'omniatv-theme' ),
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
		<th scope="row"><label for="otv-design"><?php esc_html_e( 'Design', 'omniatv-theme' ); ?></label></th>
		<td>
			<select id="otv-design" name="otv_design">
				<option value=""><?php esc_html_e( 'Classic', 'omniatv-theme' ); ?></option>
				<option value="tiles" <?php selected( get_option( 'otv_design' ), 'tiles' ); ?>><?php esc_html_e( 'New (tiles)', 'omniatv-theme' ); ?></option>
			</select>
			<p class="description">
				<?php esc_html_e( 'The new design has its own header, footer and front page. To see it before switching, only for your account:', 'omniatv-theme' ); ?>
				<a href="<?php echo esc_url( add_query_arg( 'otv_design', 'tiles', home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Preview new design', 'omniatv-theme' ); ?></a>
			</p>
		</td>
	</tr>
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
			<p class="description"><?php esc_html_e( 'In the new design this page starts with the topics that have the most articles, then all the others.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-logo-light"><?php esc_html_e( 'Logo for light backgrounds', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-logo-light" type="url" name="otv_logo_light" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'otv_logo_light', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'Picture address from the Media library, for the new design, when the site logo is made for a dark header. Empty: the site logo.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-support-url"><?php esc_html_e( 'Support button', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-support-url" type="url" name="otv_support_url" class="regular-text" placeholder="https://example.org/support/" value="<?php echo esc_attr( (string) get_option( 'otv_support_url', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'Used by the support buttons of the new design. With a support product (see “WooCommerce: support product”) they also show the funding progress. Both empty: no support buttons.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
