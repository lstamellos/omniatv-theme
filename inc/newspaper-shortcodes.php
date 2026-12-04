<?php
/**
 * Fallback rendering for tagDiv Composer / WPBakery page content.
 *
 * Pages built with Newspaper keep their layout as shortcodes
 * ([vc_row], [td_flex_block_1], ...). When those builders are not active,
 * this file renders the common ones with the theme's own blocks: rows and
 * columns, block titles, post grids, buttons, images, tag clouds, menus and
 * WooCommerce product lists. Anything unknown is unwrapped (see
 * newspaper-compat.php), so text is never lost.
 *
 * Pages can later be rebuilt with blocks in the editor; until then they keep
 * working without the old builder.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the tagDiv/WPBakery builders are absent, so the theme renders.
 */
function otv_np_fallback_active(): bool {
	return ! class_exists( 'tdc_state' ) && ! defined( 'WPB_VC_VERSION' ) && (bool) apply_filters( 'otv_newspaper_shortcodes', true );
}

/**
 * Decode a tagDiv attribute that may be base64 (+ urlencoded) JSON or text.
 *
 * @return mixed Decoded value, or the input when it is not encoded.
 */
function otv_np_decode( $value ) {
	if ( ! is_string( $value ) || '' === $value || ! preg_match( '~^[A-Za-z0-9+/]+=*$~', $value ) || strlen( $value ) % 4 ) {
		return $value;
	}
	$raw = base64_decode( $value, true );
	if ( false === $raw || ! mb_check_encoding( $raw, 'UTF-8' ) ) {
		return $value;
	}
	$json = json_decode( $raw, true );
	if ( is_array( $json ) ) {
		return $json;
	}
	return rawurldecode( $raw );
}

/**
 * Columns for a "modules_on_row" value ("33.33%", or encoded {"all": "25%"}).
 */
function otv_np_columns( $value, int $fallback ): int {
	$value = otv_np_decode( $value );
	if ( is_array( $value ) ) {
		$value = $value['all'] ?? '';
	}
	$pct = (float) $value;
	if ( $pct <= 0 ) {
		return $fallback;
	}
	return max( 1, min( 4, (int) round( 100 / $pct ) ) );
}

/**
 * Inline style from a tagDiv "tdc_css" attribute (desktop values only).
 */
function otv_np_style( $tdc_css ): string {
	$css = otv_np_decode( (string) $tdc_css );
	$all = is_array( $css ) ? (array) ( $css['all'] ?? array() ) : array();
	$out = array();
	$has_width = (bool) preg_grep( '/^border(-(top|right|bottom|left))?-width$/', array_keys( $all ) );
	foreach ( $all as $prop => $value ) {
		if ( 'border-color' === $prop && ! $has_width ) {
			continue; // tagDiv draws no border without a width.
		}
		$value = (string) $value;
		if ( '' === $value || ! preg_match( '/^(margin|padding|border)(-(top|right|bottom|left))?(-(width|radius|color))?$|^background-color$|^border-(radius|color)$/', $prop ) ) {
			continue;
		}
		if ( is_numeric( $value ) ) {
			$value .= 'px';
		}
		if ( ! preg_match( '/^[#a-z0-9.,%()\s-]+$/i', $value ) ) {
			continue;
		}
		$out[] = $prop . ':' . $value;
		if ( str_ends_with( $prop, '-width' ) ) {
			$out[] = 'border-style:solid';
		}
	}
	return $out ? implode( ';', array_unique( $out ) ) : '';
}

/**
 * Comma list to ids/slugs.
 */
function otv_np_list( $value ): array {
	return array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ), 'strlen' ) );
}

/**
 * A block title in the theme's badge style.
 */
function otv_np_title( string $title, string $url = '', string $color = '', string $tag = 'h2', bool $center = false ): string {
	$title = trim( wp_strip_all_tags( (string) otv_np_decode( $title ) ) );
	if ( '' === $title ) {
		return '';
	}
	$tag     = in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $tag : 'h2';
	$classes = 'wp-block-heading is-style-badge has-background otv-np-title' . ( $center ? ' has-text-align-center' : ' otv-np-title--left' );
	$style   = '';
	if ( $color && preg_match( '/^#[0-9a-f]{3,8}$/i', $color ) ) {
		$style = sprintf( ' style="background-color:%1$s;--otv-caret:%1$s"', esc_attr( $color ) );
	} else {
		$classes .= ' has-accent-background-color';
	}
	$text = $url ? sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $title ) ) : esc_html( $title );
	return sprintf( '<%1$s class="%2$s"%3$s>%4$s</%1$s>', $tag, $classes, $style, $text );
}

/**
 * Whether a tagDiv element is centered.
 */
function otv_np_centered( array $atts ): bool {
	return str_contains( (string) ( $atts['content_align_horizontal'] ?? '' ), 'center' );
}

/**
 * A post grid built from a Query Loop with the theme's card layout.
 *
 * @param array $atts Shortcode attributes (tagDiv names).
 */
function otv_np_posts( array $atts, int $default_cols = 3 ): string {
	static $query_id = 900;
	++$query_id;

	$query = array(
		'perPage'  => max( 1, (int) ( $atts['limit'] ?? 5 ) ),
		'pages'    => 0,
		'offset'   => max( 0, (int) ( $atts['offset'] ?? 0 ) ),
		'postType' => 'post',
		'order'    => 'desc',
		'orderBy'  => 'date',
		'author'   => '',
		'search'   => '',
		'exclude'  => array(),
		'sticky'   => '',
		'inherit'  => false,
		'taxQuery' => array(),
		// Newspaper's category filters include subcategories.
		'otvIncludeChildren' => true,
	);

	// "category_ids" may hold any term ids (negative = leave out).
	$cats = array_merge( otv_np_list( $atts['category_id'] ?? '' ), otv_np_list( $atts['category_ids'] ?? '' ) );
	foreach ( array_map( 'intval', $cats ) as $id ) {
		$term = $id ? get_term( abs( $id ) ) : null;
		if ( ! $term instanceof WP_Term ) {
			continue;
		}
		if ( $id > 0 ) {
			$query['taxQuery'][ $term->taxonomy ][] = (int) $term->term_id;
		} else {
			$query['otvExcludeTerms'][ $term->taxonomy ][] = (int) $term->term_id;
		}
	}

	$tags = array();
	foreach ( otv_np_list( $atts['tag_slug'] ?? '' ) as $slug ) {
		$term = get_term_by( 'slug', sanitize_title( $slug ), 'post_tag' );
		if ( $term ) {
			$tags[] = (int) $term->term_id;
		}
	}
	if ( $tags ) {
		$query['taxQuery']['post_tag'] = array_merge( $query['taxQuery']['post_tag'] ?? array(), $tags );
	}
	if ( ! $query['taxQuery'] ) {
		unset( $query['taxQuery'] );
	}

	$authors = array_filter( array_map( 'absint', otv_np_list( $atts['autors_id'] ?? '' ) ) );
	if ( $authors ) {
		$query['author'] = implode( ',', $authors );
	}
	$ids = array_filter( array_map( 'absint', otv_np_list( $atts['post_ids'] ?? '' ) ) );
	if ( $ids ) {
		$query['otvPostIn'] = array_values( $ids );
	}
	switch ( (string) ( $atts['sort'] ?? '' ) ) {
		case 'random_posts':
		case 'random_today':
		case 'random_7_day':
			$query['otvOrderBy'] = 'rand';
			break;
		case 'comment_count':
			$query['otvOrderBy'] = 'comment_count';
			break;
		case 'alphabetical_order':
			$query['orderBy'] = 'title';
			$query['order']   = 'asc';
			break;
		case 'oldest_posts':
			$query['order'] = 'asc';
			break;
	}

	// Newspaper's per-page "unique articles" setting.
	$page_settings = get_post_meta( (int) get_the_ID(), 'td_page', true );
	if ( is_array( $page_settings ) && 'enabled' === ( $page_settings['td_unique_articles'] ?? '' ) ) {
		$query['otvUnique'] = true;
	}

	$cols = otv_np_columns( $atts['modules_on_row'] ?? '', $default_cols );
	$rows = in_array( (string) ( $atts['image_floated'] ?? '' ), array( 'float_left', 'float_right' ), true );
	$card = '<!-- wp:group {"className":"otv-card' . ( $rows ? ' otv-card--row' : '' ) . '","layout":{"type":"default"}} --><div class="wp-block-group otv-card' . ( $rows ? ' otv-card--row' : '' ) . '">'
		. '<!-- wp:group {"className":"otv-card__media","layout":{"type":"default"}} --><div class="wp-block-group otv-card__media">'
		. ( $rows ? '<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"20/13","sizeSlug":"medium"} /-->' : '<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"20/13","sizeSlug":"medium_large"} /-->' )
		. '<!-- wp:omniatv/post-category {"overlay":true} /-->'
		. '</div><!-- /wp:group -->'
		. '<!-- wp:group {"className":"otv-card__body","layout":{"type":"default"}} --><div class="wp-block-group otv-card__body">'
		. '<!-- wp:post-title {"level":3,"isLink":true,"className":"otv-card__title"} /-->'
		. '<!-- wp:omniatv/post-meta {"className":"otv-card__meta"} /-->'
		. '</div><!-- /wp:group -->'
		. '</div><!-- /wp:group -->';

	$markup = sprintf(
		'<!-- wp:query %1$s --><div class="wp-block-query otv-np-posts"><!-- wp:post-template %2$s -->%3$s<!-- /wp:post-template --></div><!-- /wp:query -->',
		wp_json_encode( array( 'queryId' => $query_id, 'query' => $query ) ),
		wp_json_encode( array( 'className' => ( $rows ? 'is-style-rows otv-np-rows' : 'is-style-cards' ) . ' otv-cols-' . $cols, 'layout' => array( 'type' => 'default' ) ) ),
		$card
	);

	$title = otv_np_title( (string) ( $atts['custom_title'] ?? '' ), (string) ( $atts['custom_url'] ?? '' ), (string) ( $atts['header_color'] ?? '' ), 'h2', otv_np_centered( $atts ) );
	return '<div class="otv-np-block">' . $title . do_blocks( $markup ) . '</div>';
}

/**
 * Shortcode handlers.
 */
function otv_np_shortcodes(): array {
	$wrap = static function ( string $class ) {
		return static function ( $atts, $content = '' ) use ( $class ) {
			$style = otv_np_style( $atts['tdc_css'] ?? '' );
			return '<div class="' . esc_attr( $class ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . do_shortcode( shortcode_unautop( (string) $content ) ) . '</div>';
		};
	};
	$column = static function ( $atts, $content = '' ) {
		$width = (string) ( $atts['width'] ?? '1/1' );
		$basis = '100%';
		if ( preg_match( '~^(\d+)/(\d+)$~', $width, $m ) && (int) $m[2] > 0 ) {
			$basis = round( 100 * (int) $m[1] / (int) $m[2], 4 ) . '%';
		}
		$style = otv_np_style( $atts['tdc_css'] ?? '' );
		return '<div class="otv-np-col" style="--otv-np-basis:' . esc_attr( $basis . ( $style ? ';' . $style : '' ) ) . '">' . do_shortcode( shortcode_unautop( (string) $content ) ) . '</div>';
	};
	$posts = static fn( int $cols ) => static fn( $atts ) => otv_np_posts( (array) $atts, $cols );

	return array(
		'tdc_zone'                   => $wrap( 'otv-np-zone' ),
		'vc_row'                     => static function ( $atts, $content = '' ) use ( $wrap ) {
			$atts  = (array) $atts;
			$class = 'otv-np-row';
			if ( preg_match( '/stretch_row(?:_(\d+))?/', (string) ( $atts['full_width'] ?? '' ), $m ) ) {
				$class .= ' otv-np-row--stretch';
				if ( ! empty( $m[1] ) ) {
					$class .= ' otv-np-row--max-' . (int) $m[1];
				} elseif ( str_contains( (string) $atts['full_width'], 'stretch_row_content' ) ) {
					$class .= ' otv-np-row--full';
				}
			}
			return $wrap( $class )( $atts, $content );
		},
		'vc_row_inner'               => $wrap( 'otv-np-row otv-np-row--inner' ),
		'vc_column'                  => $column,
		'vc_column_inner'            => $column,
		'vc_column_text'             => static function ( $atts, $content = '' ) {
			$atts  = (array) $atts;
			$style = otv_np_style( $atts['tdc_css'] ?? '' );
			$color = (string) ( $atts['post_color'] ?? '' );
			if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $color ) ) {
				$style = trim( 'color:' . $color . ';' . $style, ';' );
			}
			return '<div class="otv-np-text"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . do_shortcode( shortcode_unautop( (string) $content ) ) . '</div>';
		},

		'vc_raw_html'                => static fn( $atts, $content = '' ) => rawurldecode( (string) base64_decode( trim( wp_strip_all_tags( (string) $content ) ), true ) ),
		'vc_empty_space'             => static fn( $atts ) => '<div class="otv-np-space" style="height:' . esc_attr( preg_replace( '/[^0-9.a-z%]/i', '', (string) ( $atts['height'] ?? '32px' ) ) ) . '"></div>',
		'vc_widget_sidebar'          => static function ( $atts ) {
			ob_start();
			dynamic_sidebar( (string) ( $atts['sidebar_id'] ?? '' ) );
			return (string) ob_get_clean();
		},
		'vc_single_image'            => static function ( $atts ) {
			$img = wp_get_attachment_image( (int) ( $atts['image'] ?? 0 ), 'large' );
			if ( ! $img ) {
				return '';
			}
			$url = (string) ( $atts['image_url'] ?? '' );
			return '<figure class="otv-np-image">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $img . '</a>' : $img ) . '</figure>';
		},
		'td_block_title'             => static fn( $atts ) => otv_np_title( (string) ( $atts['custom_title'] ?? '' ), (string) ( $atts['custom_url'] ?? '' ), (string) ( $atts['header_color'] ?? '' ), (string) ( $atts['title_tag'] ?? 'h2' ), otv_np_centered( (array) $atts ) ),
		'td_block_text_with_title'   => static fn( $atts, $content = '' ) => '<div class="otv-np-text">' . otv_np_title( (string) ( $atts['custom_title'] ?? '' ), (string) ( $atts['custom_url'] ?? '' ), (string) ( $atts['header_color'] ?? '' ), 'h2', otv_np_centered( (array) $atts ) ) . wpautop( do_shortcode( (string) $content ) ) . '</div>',
		'td_flex_block_1'            => $posts( 1 ),
		'td_flex_block_2'            => $posts( 1 ),
		'td_flex_block_4'            => $posts( 3 ),
		'td_flex_block_5'            => $posts( 1 ),
		'td_block_5'                 => static fn( $atts ) => otv_np_posts( array_merge( array( 'image_floated' => 'float_left' ), (array) $atts ), 1 ),
		'td_block_16'                => static fn( $atts ) => otv_np_posts( array_merge( array( 'image_floated' => 'float_left' ), (array) $atts ), 1 ),
		'tdb_loop'                   => static fn( $atts ) => otv_np_posts( array( 'limit' => $atts['limit'] ?? 10, 'modules_on_row' => $atts['modules_on_row'] ?? '' ), 4 ),
		'tdb_title'                  => static fn() => '<h1 class="otv-page-title">' . esc_html( get_the_title() ) . '</h1>',
		'tdb_breadcrumbs'            => static fn() => '',
		'tdm_block_button'           => static function ( $atts ) {
			$url  = (string) ( $atts['button_url'] ?? '' );
			$text = (string) otv_np_decode( (string) ( $atts['button_text'] ?? '' ) );
			if ( '' === $url || '' === $text ) {
				return '';
			}
			$align = str_contains( (string) ( $atts['content_align_horizontal'] ?? '' ), 'center' ) ? ' has-text-align-center' : '';
			return '<p class="otv-np-button' . $align . '"><a class="td_btn td_btn_md" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a></p>';
		},
		'tdm_block_fancy_text_image' => static function ( $atts ) {
			$img   = wp_get_attachment_image( (int) ( $atts['image'] ?? 0 ), 'large' );
			$title = trim( otv_np_decode( (string) ( $atts['title1'] ?? '' ) ) . ' ' . otv_np_decode( (string) ( $atts['title2'] ?? '' ) ) );
			$desc  = (string) otv_np_decode( (string) ( $atts['description'] ?? '' ) );
			$url   = (string) ( $atts['button_url'] ?? '' );
			$btn   = (string) otv_np_decode( (string) ( $atts['button_text'] ?? '' ) );
			$out   = '<div class="otv-np-fancy">' . ( $img ? '<figure class="otv-np-image">' . $img . '</figure>' : '' ) . '<div class="otv-np-fancy__text">';
			$out  .= $title ? '<h3>' . esc_html( $title ) . '</h3>' : '';
			$out  .= $desc ? wpautop( wp_kses_post( $desc ) ) : '';
			$out  .= ( $url && $btn ) ? '<p><a class="td_btn td_btn_md" href="' . esc_url( $url ) . '">' . esc_html( $btn ) . '</a></p>' : '';
			return $out . '</div></div>';
		},
		'tdm_block_hero'             => static function ( $atts ) {
			$img   = wp_get_attachment_image_url( (int) ( $atts['image'] ?? 0 ), 'full' );
			$title = (string) otv_np_decode( (string) ( $atts['title_text'] ?? '' ) );
			$url   = (string) ( $atts['button_url'] ?? '' );
			$btn   = (string) otv_np_decode( (string) ( $atts['button_text'] ?? '' ) );
			$out   = '<div class="otv-np-hero"' . ( $img ? ' style="background-image:url(' . esc_url( $img ) . ')"' : '' ) . '>';
			$out  .= $title ? '<h2>' . esc_html( $title ) . '</h2>' : '';
			$out  .= ( $url && $btn ) ? '<p><a class="td_btn td_btn_md" href="' . esc_url( $url ) . '">' . esc_html( $btn ) . '</a></p>' : '';
			return $out . '</div>';
		},
		'td_block_list_menu'         => static function ( $atts ) {
			$menu = (int) ( $atts['menu_id'] ?? 0 );
			if ( ! $menu ) {
				return '';
			}
			return (string) wp_nav_menu( array( 'menu' => $menu, 'container' => 'nav', 'container_class' => 'otv-np-menu', 'echo' => false, 'fallback_cb' => false ) );
		},
		'td_block_categories_tags'   => static function ( $atts ) {
			$taxonomy = 'tags' === ( $atts['type'] ?? '' ) ? 'post_tag' : 'category';
			$terms    = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'orderby'    => 'count' === ( $atts['order_by'] ?? '' ) ? 'count' : 'name',
					'order'      => 'count' === ( $atts['order_by'] ?? '' ) ? 'DESC' : 'ASC',
					'number'     => max( 1, (int) ( $atts['limit'] ?? 30 ) ),
					'hide_empty' => true,
				)
			);
			if ( is_wp_error( $terms ) || ! $terms ) {
				return '';
			}
			$count = 'yes' === ( $atts['post_count'] ?? '' );
			$out   = otv_np_title( (string) ( $atts['custom_title'] ?? '' ), '', '', 'h2' ) . '<ul class="otv-np-terms">';
			foreach ( $terms as $term ) {
				$out .= '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . ( $count ? ' <span>(' . (int) $term->count . ')</span>' : '' ) . '</a></li>';
			}
			return $out . '</ul>';
		},
		'td_woo_products_block'      => static function ( $atts ) {
			if ( ! class_exists( 'WooCommerce' ) ) {
				return '';
			}
			$args = array(
				'limit'   => max( 1, (int) ( $atts['limit'] ?? 4 ) ),
				'columns' => otv_np_columns( $atts['modules_on_row'] ?? '', 4 ),
			);
			if ( ! empty( $atts['products_ids'] ) ) {
				$args['ids'] = implode( ',', array_map( 'absint', otv_np_list( $atts['products_ids'] ) ) );
			}
			$cats = array_merge( otv_np_list( $atts['product_cat'] ?? '' ), otv_np_list( $atts['product_categories_ids'] ?? '' ) );
			$cats = array_filter( array_map( 'absint', $cats ) );
			if ( $cats ) {
				$slugs            = array_filter( array_map( static fn( $id ) => get_term( $id, 'product_cat' )->slug ?? '', $cats ) );
				$args['category'] = implode( ',', $slugs );
			}
			$sc = '[products';
			foreach ( $args as $k => $v ) {
				$sc .= ' ' . $k . '="' . esc_attr( (string) $v ) . '"';
			}
			$class = 'otv-np-products' . ( 'yes' === ( $atts['hide_image'] ?? '' ) || 'hidden' === ( $atts['img_pos'] ?? '' ) ? ' otv-np-products--no-image' : '' );
			return '<div class="' . $class . '">' . do_shortcode( $sc . ']' ) . '</div>';
		},
	);
}

add_action(
	'init',
	static function () {
		if ( ! otv_np_fallback_active() ) {
			return;
		}
		foreach ( otv_np_shortcodes() as $tag => $callback ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, $callback );
			}
		}
	},
	20
);
