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
 * The markup of a Raw HTML block (base64 + urlencoded), as stored by the builder.
 *
 * Raw HTML bypasses the content filters, so it is printed as it is only when
 * the post's author is trusted with it: someone who may post unfiltered HTML,
 * or edit others' posts (on multisite, administrators and editors lack
 * unfiltered_html). For anyone else it goes through the post content filter,
 * so a contributor cannot slip scripts in through an old shortcode.
 */
function otv_np_raw_html( string $encoded ): string {
	$html = rawurldecode( (string) base64_decode( trim( $encoded ), true ) );
	if ( '' === $html ) {
		return '';
	}
	$author  = (int) get_post_field( 'post_author', get_post() );
	$trusted = $author && ( user_can( $author, 'unfiltered_html' ) || user_can( $author, 'edit_others_posts' ) );
	return (bool) apply_filters( 'otv_np_raw_html_allowed', $trusted, get_post() ) ? $html : wp_kses_post( $html );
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
 * The custom classes of a tagDiv block ("el_class"), with a leading space.
 */
function otv_np_extra_class( array $atts ): string {
	$classes = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) ( $atts['el_class'] ?? '' ) ) ) );
	return $classes ? ' ' . implode( ' ', $classes ) : '';
}

/**
 * Inline style from a tagDiv "tdc_css" attribute (desktop values only).
 */
function otv_np_style( $tdc_css ): string {
	$css = otv_np_decode( (string) $tdc_css );
	$all = is_array( $css ) ? (array) ( $css['all'] ?? array() ) : array();
	$out = array();
	if ( isset( $all['height'] ) ) {
		$all['min-height'] = $all['height']; // Boxes grow with their content.
		unset( $all['height'] );
	}
	if ( preg_match( '/content-horiz-(center|right|left)/', (string) ( $all['content-h-align'] ?? '' ), $m ) ) {
		$all['text-align'] = $m[1];
	}
	$has_width = (bool) preg_grep( '/^border(-(top|right|bottom|left))?-width$/', array_keys( $all ) );
	foreach ( $all as $prop => $value ) {
		if ( 'border-color' === $prop && ! $has_width ) {
			continue; // tagDiv draws no border without a width.
		}
		$value = (string) $value;
		if ( '' === $value || ! preg_match( '/^(margin|padding|border)(-(top|right|bottom|left))?(-(width|radius|color))?$|^background-color$|^border-(radius|color)$|^text-align$|^(width|min-height)$/', $prop ) ) {
			continue;
		}
		if ( is_numeric( $value ) ) {
			$value .= 'px';
		}
		if ( ! preg_match( '/^[#a-z0-9.,%()\s-]+$/i', $value ) ) {
			continue;
		}
		$out[] = $prop . ':' . $value;
		if ( preg_match( '/^border(-(top|right|bottom|left))?-width$/', $prop, $side ) ) {
			$out[] = 'border' . ( $side[1] ?? '' ) . '-style:solid';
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
		$classes .= ' has-black-background-color'; // tagDiv's default title color.
	}
	$text = $url ? sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $title ) ) : esc_html( $title );
	return sprintf( '<%1$s class="%2$s"%3$s>%4$s</%1$s>', $tag, $classes, $style, $text );
}

/**
 * A tagDiv button: style 2 is outlined, an icon adds a chevron.
 */
function otv_np_button( array $atts ): string {
	$url  = (string) ( $atts['button_url'] ?? '' );
	$text = trim( (string) otv_np_decode( (string) ( $atts['button_text'] ?? '' ) ) );
	if ( '' === $url || '' === $text ) {
		return '';
	}
	$style2 = 'tds_button2' === ( $atts['tds_button'] ?? '' ) || ( empty( $atts['tds_button'] ) && preg_grep( '/^tds_button2-/', array_keys( $atts ) ) );
	$prefix = $style2 ? 'tds_button2-' : 'tds_button1-';
	$class  = 'otv-np-btn' . ( $style2 ? ' otv-np-btn--outline' : '' ) . ( 'tdm-btn-lg' === ( $atts['button_size'] ?? '' ) ? ' otv-np-btn--lg' : '' );
	$css    = array();
	foreach ( array( 'border_radius' => '--otv-np-btn-radius', 'border_size' => '--otv-np-btn-border', 'f_btn_text_font_size' => '--otv-np-btn-size' ) as $key => $var ) {
		if ( isset( $atts[ $prefix . $key ] ) && is_numeric( $atts[ $prefix . $key ] ) ) {
			$css[] = $var . ':' . (int) $atts[ $prefix . $key ] . 'px';
		}
	}
	if ( 'file_1' === ( $atts[ $prefix . 'f_btn_text_font_family' ] ?? '' ) ) {
		$class .= ' otv-np-btn--heading';
	}
	$icon = str_contains( (string) ( $atts['button_tdicon'] ?? '' ), 'chevron-right' )
		? '<svg class="otv-np-btn__icon" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="3"/></svg>'
		: '';
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $css ? ' style="' . esc_attr( implode( ';', $css ) ) . '"' : '' ) . '>' . esc_html( $text ) . $icon . '</a>';
}

/**
 * Live programme card in place of a text + image + button element whose button
 * goes to the video platform (option otv_peertube_url) when the site has a
 * programme status URL (option otv_stream_status_url). Otherwise (and while the
 * preview is not playing) the original element, $fallback.
 */
function otv_np_stream_card( array $atts, string $title_html, string $desc, string $fallback ): string {
	$platform = otv_stream_origin( (string) get_option( 'otv_peertube_url', '' ) );
	$status   = (string) get_option( 'otv_stream_status_url', '' );
	$url      = (string) ( $atts['button_url'] ?? '' );
	if ( '' === $platform || '' === $status || '' === $url || otv_stream_origin( $url ) !== $platform ) {
		return $fallback;
	}
	return otv_stream_card_html(
		array(
			'title'      => trim( wp_strip_all_tags( str_replace( '</span><span', ' </span><span', $title_html ) ) ),
			'text'       => trim( $desc ),
			'buttonText' => trim( (string) otv_np_decode( (string) ( $atts['button_text'] ?? '' ) ) ),
			'href'       => $url,
			'imageUrl'   => (string) wp_get_attachment_image_url( (int) ( $atts['image'] ?? 0 ), 'large' ),
		),
		$fallback
	);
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
function otv_np_posts( array $atts, int $default_cols = 3, string $variant = '' ): string {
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

	$cols  = otv_np_columns( $atts['modules_on_row'] ?? '', $default_cols );
	$rows  = in_array( (string) ( $atts['image_floated'] ?? '' ), array( 'float_left', 'float_right' ), true );
	$cat   = 'none' !== ( $atts['show_cat'] ?? '' ) && '' === $variant;
	$pager = (string) ( $atts['ajax_pagination'] ?? '' );
	$card = '<!-- wp:group {"className":"otv-card' . ( $rows ? ' otv-card--row' : '' ) . '","layout":{"type":"default"}} --><div class="wp-block-group otv-card' . ( $rows ? ' otv-card--row' : '' ) . '">'
		. '<!-- wp:group {"className":"otv-card__media","layout":{"type":"default"}} --><div class="wp-block-group otv-card__media">'
		. ( $rows ? '<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"20/13","sizeSlug":"medium"} /-->' : '<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"20/13","sizeSlug":"medium_large"} /-->' )
		. ( $cat ? '<!-- wp:omniatv/post-category {"overlay":true} /-->' : '' )
		. '</div><!-- /wp:group -->'
		. '<!-- wp:group {"className":"otv-card__body","layout":{"type":"default"}} --><div class="wp-block-group otv-card__body">'
		. '<!-- wp:post-title {"level":3,"isLink":true,"className":"otv-card__title"} /-->'
		. '<!-- wp:omniatv/post-meta {"className":"otv-card__meta"} /-->'
		. '</div><!-- /wp:group -->'
		. '</div><!-- /wp:group -->';

	// Pagination: "load more" and numbered pages, loaded in place.
	$nav = '';
	if ( 'load_more' === $pager || 'next_prev' === $pager ) {
		$nav = '<!-- wp:query-pagination {"className":"otv-np-more","layout":{"type":"flex","justifyContent":"center"}} -->'
			. ( 'next_prev' === $pager ? '<!-- wp:query-pagination-previous {"label":"‹"} /-->' : '' )
			. '<!-- wp:query-pagination-next ' . wp_json_encode( array( 'label' => 'load_more' === $pager ? __( 'Load more', 'omniatv-theme' ) : '›' ) ) . ' /-->'
			. '<!-- /wp:query-pagination -->';
	} elseif ( 'numbered' === $pager ) {
		$nav = '<!-- wp:query-pagination {"className":"otv-pagination","layout":{"type":"flex","justifyContent":"left"}} --><!-- wp:query-pagination-numbers /--><!-- wp:query-pagination-next {"label":"›"} /--><!-- /wp:query-pagination -->';
	}

	$classes = ( $rows ? 'is-style-rows otv-np-rows' : 'is-style-cards' ) . ' otv-cols-' . $cols . ( $variant ? ' otv-np-posts--' . $variant : '' );
	$markup  = sprintf(
		'<!-- wp:query %1$s --><div class="wp-block-query otv-np-posts%5$s"><!-- wp:post-template %2$s -->%3$s<!-- /wp:post-template -->%4$s</div><!-- /wp:query -->',
		wp_json_encode( array( 'queryId' => $query_id, 'query' => $query, 'enhancedPagination' => '' !== $nav ) ),
		wp_json_encode( array( 'className' => $classes, 'layout' => array( 'type' => 'default' ) ) ),
		$card,
		$nav,
		esc_attr( otv_np_extra_class( $atts ) )
	);

	$url = (string) ( $atts['custom_url'] ?? '' );
	if ( '' === $url ) {
		$url = otv_query_archive_url( $query );
	}
	$title = otv_np_title( (string) ( $atts['custom_title'] ?? '' ), $url, (string) ( $atts['header_color'] ?? '' ), 'h2', otv_np_centered( $atts ) );
	return '<div class="otv-np-block">' . $title . do_blocks( $markup ) . '</div>';
}

/**
 * A Newspaper video playlist as one player per video (no oEmbed requests).
 */
function otv_np_playlist( array $atts, string $key, string $url ): string {
	$out = '';
	foreach ( otv_np_list( $atts[ $key ] ?? '' ) as $id ) {
		$id = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $id );
		if ( '' === $id ) {
			continue;
		}
		$out .= sprintf(
			'<figure class="wp-block-embed is-type-video wp-embed-aspect-16-9 wp-has-aspect-ratio"><div class="wp-block-embed__wrapper"><iframe src="%s" title="%s" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" style="width:100%%;height:auto;aspect-ratio:16/9;border:0"></iframe></div></figure>',
			esc_url( sprintf( $url, $id ) ),
			esc_attr( (string) ( $atts['playlist_title'] ?? '' ) )
		);
	}
	if ( '' === $out ) {
		return '';
	}
	$title = trim( (string) ( $atts['playlist_title'] ?? '' ) );
	return '<div class="otv-np-playlist">' . ( '' !== $title ? '<h2 class="otv-np-playlist__title">' . esc_html( html_entity_decode( $title, ENT_QUOTES ) ) . '</h2>' : '' ) . $out . '</div>';
}

/**
 * Shortcode handlers.
 */
function otv_np_shortcodes(): array {
	$wrap = static function ( string $class ) {
		return static function ( $atts, $content = '' ) use ( $class ) {
			$atts  = (array) $atts;
			$style = otv_np_style( $atts['tdc_css'] ?? '' );
			// Flex settings (desktop value when given per device).
			$flex = static function ( $value ) {
				$value = otv_np_decode( (string) $value );
				return is_array( $value ) ? (string) ( $value['all'] ?? '' ) : (string) $value;
			};
			$justify = $flex( $atts['flex_horiz_align'] ?? '' );
			if ( in_array( $justify, array( 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly' ), true ) ) {
				$style .= ( $style ? ';' : '' ) . 'justify-content:' . $justify;
			}
			$reverse = 'yes' === ( $atts['flex_layout_reverse'] ?? '' ) && 'row' === $flex( $atts['flex_layout'] ?? 'row' );
			return '<div class="' . esc_attr( $class . ( $reverse ? ' otv-np-row--reverse' : '' ) ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . do_shortcode( shortcode_unautop( (string) $content ) ) . '</div>';
		};
	};
	$column = static function ( $atts, $content = '' ) {
		$width = (string) ( $atts['width'] ?? '1/1' );
		$basis = '100%';
		if ( preg_match( '~^(\d+)/(\d+)$~', $width, $m ) && (int) $m[2] > 0 ) {
			$basis = round( 100 * (int) $m[1] / (int) $m[2], 4 ) . '%';
		}
		$style = otv_np_style( $atts['tdc_css'] ?? '' );
		if ( preg_match( '/(^|;)width:/', $style ) ) {
			$basis = 'auto'; // A fixed-width box.
		}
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

		// Wrapped, as in tagDiv: consent tools turn an embed's parent into its placeholder.
		'vc_raw_html'                => static fn( $atts, $content = '' ) => '<div class="otv-np-html">' . otv_np_raw_html( wp_strip_all_tags( (string) $content ) ) . '</div>',
		'vc_empty_space'             => static fn( $atts ) => '<div class="otv-np-space" style="height:' . esc_attr( preg_replace( '/[^0-9.a-z%]/i', '', (string) ( $atts['height'] ?? '32px' ) ) ) . '"></div>',
		'vc_widget_sidebar'          => static function ( $atts ) {
			$id = (string) ( $atts['sidebar_id'] ?? '' );
			ob_start();
			dynamic_sidebar( $id );
			$html = trim( (string) ob_get_clean() );
			return '' === $html ? '' : '<div class="otv-sidebar otv-sidebar--' . sanitize_html_class( $id ) . '">' . $html . '</div>';
		},
		'vc_single_image'            => static function ( $atts ) {
			$atts   = (array) $atts;
			$height = (int) ( $atts['height'] ?? 0 );
			$img    = wp_get_attachment_image( (int) ( $atts['image'] ?? 0 ), 'large', false, $height ? array( 'style' => 'height:' . $height . 'px;width:auto;max-width:100%;object-fit:' . ( 'contain' === ( $atts['size'] ?? '' ) ? 'contain' : 'cover' ) ) : array() );
			if ( ! $img ) {
				return '';
			}
			$url   = (string) ( $atts['image_url'] ?? '' );
			$style = otv_np_style( $atts['tdc_css'] ?? '' );
			return '<figure class="otv-np-image' . ( $height ? ' otv-np-image--fixed' : '' ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $img . '</a>' : $img ) . '</figure>';
		},
		'td_block_title'             => static fn( $atts ) => ! empty( $atts['big_title_text'] )
			? '<div class="otv-np-bigtitle"><span class="otv-np-bigtitle__bg" aria-hidden="true">' . esc_html( $atts['big_title_text'] ) . '</span><h2 class="otv-np-bigtitle__title"' . ( preg_match( '/^#[0-9a-f]{3,8}$/i', (string) ( $atts['header_text_color'] ?? '' ) ) ? ' style="color:' . esc_attr( $atts['header_text_color'] ) . '"' : '' ) . '>' . esc_html( otv_np_decode( (string) ( $atts['custom_title'] ?? '' ) ) ) . '</h2></div>'
			: otv_np_title( (string) ( $atts['custom_title'] ?? '' ), (string) ( $atts['custom_url'] ?? '' ), (string) ( $atts['header_color'] ?? '' ), (string) ( $atts['title_tag'] ?? 'h2' ), otv_np_centered( (array) $atts ) ),
		'td_block_text_with_title'   => static fn( $atts, $content = '' ) => '<div class="otv-np-text" style="' . esc_attr( otv_np_style( ( (array) $atts )['tdc_css'] ?? '' ) ) . '">' . otv_np_title( (string) ( $atts['custom_title'] ?? '' ), (string) ( $atts['custom_url'] ?? '' ), (string) ( $atts['header_color'] ?? '' ), 'h2', otv_np_centered( (array) $atts ) ) . wpautop( do_shortcode( (string) $content ) ) . '</div>',
		'td_flex_block_1'            => $posts( 1 ),
		'td_flex_block_2'            => $posts( 1 ),
		'td_flex_block_4'            => $posts( 3 ),
		'td_flex_block_5'            => $posts( 1 ),
		// Classic blocks: plain modules without a card box.
		// Grid of 3 (Newspaper "Block 14"). Titles may hold double-encoded brackets ("&amp;#91;").
		'td_block_14'                => static function ( $atts ) {
			$atts = (array) $atts;
			if ( isset( $atts['custom_title'] ) ) {
				$atts['custom_title'] = html_entity_decode( html_entity_decode( (string) $atts['custom_title'], ENT_QUOTES ), ENT_QUOTES );
			}
			return otv_np_posts( $atts, 3 );
		},
		// Video playlists: one embed per video id, with the playlist title.
		'td_block_video_youtube'     => static fn( $atts ) => otv_np_playlist( (array) $atts, 'playlist_yt', 'https://www.youtube-nocookie.com/embed/%s' ),
		'td_block_video_vimeo'       => static fn( $atts ) => otv_np_playlist( (array) $atts, 'playlist_v', 'https://player.vimeo.com/video/%s?dnt=1' ),
		'td_block_5'                 => static fn( $atts ) => otv_np_posts( (array) $atts, 1, 'plain' ),
		'td_block_16'                => static fn( $atts ) => otv_np_posts( array_merge( (array) $atts, array( 'image_floated' => 'float_left' ) ), 1, 'plain' ),
		// The latest-posts loop: Newspaper shows it in its 3-column article list.
		'tdb_loop'                   => static fn( $atts ) => '<div class="otv-np-loop">' . otv_np_posts( array( 'limit' => ( (array) $atts )['limit'] ?? 10, 'ajax_pagination' => 'numbered' ), 3, 'plain' ) . '</div>',
		'tdb_title'                  => static fn() => '<h1 class="otv-page-title">' . esc_html( get_the_title() ) . '</h1>',
		'tdb_breadcrumbs'            => static fn() => '',
		'tdm_block_button'           => static function ( $atts ) {
			$atts  = (array) $atts;
			$btn   = otv_np_button( $atts );
			$align = str_contains( (string) ( $atts['content_align_horizontal'] ?? '' ), 'center' ) ? ' has-text-align-center' : '';
			$style = otv_np_style( $atts['tdc_css'] ?? '' );
			return $btn ? '<p class="otv-np-button' . $align . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . $btn . '</p>' : '';
		},
		'tdm_block_fancy_text_image' => static function ( $atts ) {
			$atts  = (array) $atts;
			$img   = wp_get_attachment_image( (int) ( $atts['image'] ?? 0 ), 'large' );
			$desc  = (string) otv_np_decode( (string) ( $atts['description'] ?? '' ) );
			$style = otv_np_style( $atts['tdc_css'] ?? '' );
			$title = '';
			foreach ( array( 1, 2 ) as $i ) {
				$text = trim( (string) otv_np_decode( (string) ( $atts[ 'title' . $i ] ?? '' ) ) );
				if ( '' === $text ) {
					continue;
				}
				$css   = array();
				$color = (string) ( $atts[ 'text' . $i . '_color' ] ?? '' );
				if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $color ) ) {
					$css[] = 'color:' . $color;
				}
				$size = (int) ( $atts[ 'f_title' . $i . '_font_size' ] ?? 0 );
				if ( $size ) {
					$css[] = '--otv-np-size:' . $size . 'px';
				}
				$title .= '<span class="otv-np-fancy__line"' . ( $css ? ' style="' . esc_attr( implode( ';', $css ) ) . '"' : '' ) . '>' . esc_html( $text ) . '</span>';
			}
			// An image + text + button that links to the site's video platform becomes a live preview card when a programme is set up.
			$tag  = in_array( $atts['title_tag'] ?? '', array( 'h1', 'h2', 'h3', 'h4' ), true ) ? $atts['title_tag'] : 'h3';
			$out  = '<div class="otv-np-fancy"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . ( $img ? '<figure class="otv-np-image">' . $img . '</figure>' : '' ) . '<div class="otv-np-fancy__text">';
			$out .= $title ? '<' . $tag . ' class="otv-np-fancy__title">' . $title . '</' . $tag . '>' : '';
			$out .= $desc ? '<div class="otv-np-fancy__desc">' . wpautop( wp_kses_post( $desc ) ) . '</div>' : '';
			$btn  = otv_np_button( $atts );
			$out .= $btn ? '<p class="otv-np-button">' . $btn . '</p>' : '';
			$out .= '</div></div>';
			// Live preview card when the button goes to the video platform; the element above stays as the fallback.
			return otv_np_stream_card( $atts, $title, $desc, $out );
		},
		'tdm_block_hero'             => static function ( $atts ) {
			$atts  = (array) $atts;
			$img   = wp_get_attachment_image_url( (int) ( $atts['image'] ?? 0 ), 'full' );
			$title = (string) otv_np_decode( (string) ( $atts['title_text'] ?? '' ) );
			$out   = '<div class="otv-np-hero"' . ( $img ? ' style="background-image:url(' . esc_url( $img ) . ')"' : '' ) . '>';
			$out  .= $title ? '<h2>' . esc_html( $title ) . '</h2>' : '';
			$btn   = otv_np_button( $atts );
			$out  .= $btn ? '<p class="otv-np-button">' . $btn . '</p>' : '';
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
		'td_block_crowdfunding_banner' => static function ( $atts ) {
			$atts = (array) $atts;
			if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'omniatv/contribution-banner' ) ) {
				return '';
			}
			$ratio = (string) ( $atts['aspect_ratio'] ?? '5 / 1' );
			return render_block(
				array(
					'blockName'    => 'omniatv/contribution-banner',
					'attrs'        => array(
						'productId'   => (int) ( $atts['product_id'] ?? 0 ),
						'label'       => (string) otv_np_decode( (string) ( $atts['custom_title'] ?? '' ) ),
						'buttonText'  => (string) ( $atts['button_text'] ?? '' ),
						'moreText'    => (string) ( $atts['more_text'] ?? '' ),
						'moreUrl'     => (string) ( $atts['custom_url'] ?? '' ),
						'aspectRatio' => in_array( $ratio, array( '2 / 1', '3 / 1', '4 / 1', '5 / 1' ), true ) ? $ratio : '5 / 1',
					),
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				)
			);
		},
		'tdm_block_column_title'     => static function ( $atts ) {
			$atts  = (array) $atts;
			$title = wp_kses( rawurldecode( (string) otv_np_decode( (string) ( $atts['title_text'] ?? '' ) ) ), array( 'span' => array( 'style' => true ), 'br' => array(), 'b' => array(), 'strong' => array(), 'em' => array() ) );
			if ( '' === trim( wp_strip_all_tags( $title ) ) ) {
				return '';
			}
			$tag   = in_array( $atts['title_tag'] ?? '', array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $atts['title_tag'] : 'h3';
			$css   = array();
			$color = (string) ( $atts['tds_title1-title_color'] ?? '' );
			if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $color ) ) {
				$css[] = 'color:' . $color;
			}
			if ( otv_np_centered( $atts ) ) {
				$css[] = 'text-align:center';
			}
			$class = 'otv-np-coltitle' . ( 'tds_title2' === ( $atts['tds_title'] ?? '' ) ? ' otv-np-coltitle--line' : '' )
				. ( 'file_1' === ( $atts['tds_title1-f_title_font_family'] ?? '' ) ? ' otv-np-coltitle--heading' : '' );
			return '<' . $tag . ' class="' . $class . '"' . ( $css ? ' style="' . esc_attr( implode( ';', $css ) ) . '"' : '' ) . '>' . $title . '</' . $tag . '>';
		},
		'tdm_block_column_title_simplified_2' => static function ( $atts ) {
			$atts = (array) $atts;
			$text = wp_kses( str_replace( '</br>', '<br>', rawurldecode( (string) otv_np_decode( (string) ( $atts['text'] ?? '' ) ) ) ), array( 'br' => array(), 'b' => array(), 'span' => array() ) );
			$tag  = in_array( $atts['tag'] ?? '', array( 'h1', 'h2', 'h3', 'h4' ), true ) ? $atts['tag'] : 'h2';
			$case = in_array( $atts['f_title_font_transform'] ?? '', array( 'uppercase', 'lowercase', 'capitalize' ), true ) ? ' style="text-transform:' . $atts['f_title_font_transform'] . '"' : '';
			return $text ? '<' . $tag . ' class="otv-np-coltitle otv-np-coltitle--simple"' . $case . '>' . $text . '</' . $tag . '>' : '';
		},
		'tdm_block_list'             => static function ( $atts ) {
			$atts  = (array) $atts;
			$items = array_filter( array_map( 'trim', explode( "\n", rawurldecode( (string) otv_np_decode( (string) ( $atts['items'] ?? '' ) ) ) ) ), 'strlen' );
			if ( ! $items ) {
				return '';
			}
			$color = (string) ( $atts['icon_color'] ?? '' );
			$style = preg_match( '/^#[0-9a-f]{3,8}$/i', $color ) ? ' style="--otv-np-icon:' . esc_attr( $color ) . '"' : '';
			$box   = otv_np_style( $atts['tdc_css'] ?? '' );
			$style = $style || $box ? ' style="' . esc_attr( trim( ( $style ? '--otv-np-icon:' . $color . ';' : '' ) . $box ) ) . '"' : '';
			$out   = '<ul class="otv-np-list' . ( otv_np_centered( $atts ) ? ' otv-np-list--center' : '' ) . '"' . $style . '>';
			foreach ( $items as $item ) {
				$out .= '<li><span>' . wp_kses_post( $item ) . '</span></li>';
			}
			return $out . '</ul>';
		},
		'tdm_block_pricing'          => static function ( $atts ) {
			$atts     = (array) $atts;
			$title    = trim( rawurldecode( (string) otv_np_decode( (string) ( $atts['title_text'] ?? '' ) ) ) );
			$price    = (string) ( $atts['initial_price'] ?? '' );
			$desc     = trim( rawurldecode( (string) otv_np_decode( (string) ( $atts['description'] ?? '' ) ) ) );
			$features = array_filter( array_map( 'trim', explode( "\n", rawurldecode( (string) otv_np_decode( (string) ( $atts['features'] ?? '' ) ) ) ) ), 'strlen' );
			$out      = '<div class="otv-np-pricing">';
			$out     .= $title ? '<h3 class="otv-np-pricing__title">' . esc_html( $title ) . '</h3>' : '';
			if ( '' !== $price ) {
				$numeric = is_numeric( $price );
				$out    .= '<div class="otv-np-pricing__price' . ( $numeric ? '' : ' otv-np-pricing__price--text' ) . '">'
					. ( $numeric && ! empty( $atts['currency'] ) ? '<span class="otv-np-pricing__currency">' . esc_html( $atts['currency'] ) . '</span>' : '' )
					. '<span class="otv-np-pricing__amount">' . esc_html( $price ) . '</span>'
					. ( ! empty( $atts['period'] ) ? '<span class="otv-np-pricing__period">' . esc_html( $atts['period'] ) . '</span>' : '' )
					. '</div>';
			}
			$out .= $desc ? '<p class="otv-np-pricing__desc">' . wp_kses_post( $desc ) . '</p>' : '';
			if ( $features ) {
				$out .= '<ul class="otv-np-list otv-np-pricing__features">';
				foreach ( $features as $feature ) {
					$out .= '<li><span>' . wp_kses_post( $feature ) . '</span></li>';
				}
				$out .= '</ul>';
			}
			$btn  = otv_np_button( $atts );
			$out .= $btn ? '<p class="otv-np-button">' . $btn . '</p>' : '';
			return $out . '</div>';
		},
		'tdm_block_socials'          => static function ( $atts ) {
			$atts  = (array) $atts;
			$names = array( 'rss' => 'Rss', 'mastodon' => 'Mastodon', 'bluesky' => 'Bluesky', 'youtube' => 'Youtube', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'telegram' => 'Telegram', 'twitter' => 'Twitter' );
			$order = array_filter( array_map( 'trim', explode( ',', (string) ( $atts['social_order'] ?? '' ) ) ) );
			$order = $order ? $order : array_keys( $names );
			$out   = '';
			foreach ( $order as $key ) {
				if ( empty( $atts[ $key ] ) || ! isset( $names[ $key ] ) ) {
					continue;
				}
				$icon = otv_icon( 'twitter' === $key ? 'x-twitter' : $key );
				$out .= '<a class="otv-np-social" href="' . esc_url( $atts[ $key ] ) . '" target="_blank" rel="noopener me">' . $icon . '<span>' . esc_html( $names[ $key ] ) . '</span></a>';
			}
			if ( ! empty( $atts['extra_social_url'] ) ) {
				$name = (string) ( $atts['extra_social_name'] ?? '' );
				$out .= '<a class="otv-np-social" href="' . esc_url( $atts['extra_social_url'] ) . '" target="_blank" rel="noopener me">' . otv_icon( 'peertube' === strtolower( $name ) ? 'peertube' : 'play' ) . '<span>' . esc_html( $name ) . '</span></a>';
			}
			$style = otv_np_style( $atts['tdc_css'] ?? '' );
			return $out ? '<div class="otv-np-socials"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . $out . '</div>' : '';
		},
		'vc_separator'               => static function ( $atts ) {
			$atts  = (array) $atts;
			$color = (string) ( $atts['color'] ?? '' );
			$width = (int) ( $atts['el_width'] ?? 100 );
			return '<hr class="otv-np-separator" style="width:' . max( 1, min( 100, $width ) ) . '%' . ( preg_match( '/^#[0-9a-f]{3,8}$/i', $color ) ? ';border-color:' . esc_attr( $color ) : '' ) . '">';
		},
		'td_block_page_content_renderer' => static fn() => '',
		'td_woo_products_block'      => static function ( $atts ) {
			if ( ! class_exists( 'WooCommerce' ) ) {
				return '';
			}
			$args = array(
				'limit'   => max( 1, (int) ( $atts['limit'] ?? 4 ) ),
				'columns' => otv_np_columns( $atts['modules_on_row'] ?? '', 4 ),
			);
			if ( ! empty( $atts['products_ids'] ) ) {
				$ids             = array_map( 'absint', otv_np_list( $atts['products_ids'] ) );
				$args['ids']     = implode( ',', $ids );
				$args['limit']   = count( $ids );
				$args['orderby'] = 'post__in';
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
			$class = 'otv-np-products'
				. ( 'yes' === ( $atts['hide_image'] ?? '' ) || 'hidden' === ( $atts['img_pos'] ?? '' ) ? ' otv-np-products--no-image' : '' )
				. ( '0' === (string) ( $atts['f_price_font_size'] ?? '' ) ? ' otv-np-products--no-price' : '' )
				. ( ! empty( $atts['meta_info_border_size'] ) ? ' otv-np-products--boxed' : '' );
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
				add_shortcode(
					$tag,
					static function ( ...$args ) use ( $callback ) {
						otv_np_used( true );
						return $callback( ...$args );
					}
				);
			}
		}
	},
	20
);

/*
 * WooCommerce shop page: the tagDiv theme shows its "Woo Shop Base" cloud
 * template there instead of the product archive. Keep doing that, as a wide
 * page, while the builders are absent and the template still exists.
 */
add_action(
	'template_redirect',
	static function () {
		if ( ! otv_np_fallback_active() || ! function_exists( 'is_shop' ) || ! is_shop() || is_search() || is_paged() || ! empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$options = get_option( 'td_011' );
		$ref     = is_array( $options ) ? (string) ( $options['tdb_woo_shop_base_template'] ?? '' ) : '';
		$shop_id = (int) wc_get_page_id( 'shop' );
		if ( $shop_id <= 0 || ! preg_match( '/^tdb_template_(\d+)$/', $ref, $m ) ) {
			return;
		}
		$template = get_post( (int) $m[1] );
		if ( ! $template || 'publish' !== $template->post_status || '' === trim( $template->post_content ) ) {
			return;
		}

		global $wp_query, $wp_the_query, $post;
		$wp_query     = new WP_Query( array( 'page_id' => $shop_id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$wp_the_query = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( ! $wp_query->have_posts() ) {
			return;
		}
		$post = $wp_query->post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		add_filter( 'body_class', static fn( $classes ) => array_merge( $classes, array( 'otv-np-shop' ) ) );
		add_filter(
			'page_template_hierarchy',
			static function ( $templates ) {
				return array_merge( array( 'page-wide.php' ), (array) $templates );
			}
		);
		add_filter(
			'the_content',
			static function ( $content ) use ( $shop_id, $template ) {
				return (int) get_the_ID() === $shop_id ? $template->post_content : $content;
			},
			1
		);
	}
);

/**
 * Whether this page renders any Newspaper content (set as it renders).
 */
function otv_np_used( bool $set = false ): bool {
	static $used = false;
	$used = $used || $set;
	return $used;
}

/*
 * Their styles load only on pages that use them. Block themes render the
 * page before <head>, so by now we know; queued here, the file comes after
 * the theme's and the global styles, as if it were part of theme.css.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( otv_np_used() ) {
			wp_enqueue_style( 'omniatv-newspaper', OTV_URI . '/assets/css/newspaper.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/newspaper.css' ) );
		}
	},
	20
);
