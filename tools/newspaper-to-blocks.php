<?php
/**
 * Rewrite tagDiv Composer / WPBakery shortcodes as blocks, once.
 *
 * The theme does not render those shortcodes; a page built with Newspaper is
 * converted with this tool and then edited like any other page. Not part of
 * the release zip.
 *
 *   wp eval-file tools/newspaper-to-blocks.php [--url=…] <id>…            Print the result.
 *   wp eval-file tools/newspaper-to-blocks.php [--url=…] apply <id>…      Save it (a revision keeps the old content).
 *   wp eval-file tools/newspaper-to-blocks.php [--url=…] copy <from> <to> Convert <from>'s content into page <to>
 *                                                                        (for example a shop template into the shop page).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Attribute helpers ---------- */

/** Decode a tagDiv value that may be base64 (+ urlencoded) JSON or text. */
function otv_conv_decode( $value ) {
	if ( ! is_string( $value ) || '' === $value || ! preg_match( '~^[A-Za-z0-9+/]+=*$~', $value ) || strlen( $value ) % 4 ) {
		return $value;
	}
	$raw = base64_decode( $value, true );
	if ( false === $raw || ! mb_check_encoding( $raw, 'UTF-8' ) ) {
		return $value;
	}
	$json = json_decode( $raw, true );
	return is_array( $json ) ? $json : rawurldecode( $raw );
}

/** A decoded value as one string (the desktop value when given per device). */
function otv_conv_str( $value ): string {
	$value = otv_conv_decode( (string) $value );
	return is_array( $value ) ? (string) ( $value['all'] ?? '' ) : (string) $value;
}

/** Plain text of an encoded title or label. */
function otv_conv_text( $value ): string {
	$value = otv_conv_str( $value );
	if ( preg_match( '/%[0-9A-F]{2}/i', $value ) ) {
		$value = rawurldecode( $value );
	}
	return trim( html_entity_decode( html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES ), ENT_QUOTES ) );
}

function otv_conv_color( $value ): string {
	return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d.,\s]+\))$/i', trim( (string) $value ) ) ? trim( (string) $value ) : '';
}

function otv_conv_list( $value ): array {
	return array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ), 'strlen' ) );
}

function otv_conv_centered( array $atts ): bool {
	return str_contains( (string) ( $atts['content_align_horizontal'] ?? '' ), 'center' );
}

/**
 * Block "style" attribute and the matching HTML from a "tdc_css" attribute
 * (desktop values only). $supports: margin, padding, background, border.
 *
 * @return array{style:array,css:string,classes:string}
 */
function otv_conv_style( array $atts, array $supports ): array {
	$data  = otv_conv_decode( (string) ( $atts['tdc_css'] ?? '' ) );
	$all   = is_array( $data ) ? (array) ( $data['all'] ?? array() ) : array();
	$px    = static function ( $v ) {
		$v = trim( (string) $v );
		if ( is_numeric( $v ) ) {
			return $v . 'px';
		}
		return preg_match( '/^-?[\d.]+(px|%|em|rem)$|^auto$/', $v ) ? $v : '';
	};
	$style   = array();
	$css     = array();
	$classes = array();

	$border = array();
	foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
		$width = $px( $all[ "border-$side-width" ] ?? ( $all['border-width'] ?? '' ) );
		if ( '' !== $width && in_array( 'border', $supports, true ) ) {
			$color             = otv_conv_color( $all['border-color'] ?? '' );
			$border[ $side ]   = array_filter( array( 'color' => $color, 'style' => 'solid', 'width' => $width ) );
			foreach ( $border[ $side ] as $k => $v ) {
				$css[] = "border-$side-$k:$v";
			}
		}
	}
	if ( in_array( 'border', $supports, true ) ) {
		$radius = $px( $all['border-radius'] ?? '' );
		if ( $radius ) {
			$border['radius'] = $radius;
			$css[]            = 'border-radius:' . $radius;
		}
		if ( $border ) {
			$style['border'] = $border;
		}
	}
	$background = otv_conv_color( $all['background-color'] ?? '' );
	if ( $background && in_array( 'background', $supports, true ) && ! preg_match( '/,\s*0\)$/', $background ) ) {
		$style['color']['background'] = $background;
		$classes[]                    = 'has-background';
		$css[]                        = 'background-color:' . $background;
	}
	foreach ( array( 'margin', 'padding' ) as $prop ) {
		if ( ! in_array( $prop, $supports, true ) ) {
			continue;
		}
		foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
			if ( 'margin' === $prop && ( 'left' === $side || 'right' === $side ) ) {
				continue; // Would fight the layout's centering.
			}
			$value = $px( $all[ "$prop-$side" ] ?? '' );
			if ( '' !== $value ) {
				$style['spacing'][ $prop ][ $side ] = $value;
				$css[]                              = "$prop-$side:$value";
			}
		}
	}
	return array( 'style' => $style, 'css' => implode( ';', $css ), 'classes' => implode( ' ', $classes ) );
}

/**
 * The bottom margin of a row's only column, '' when there is none or the row
 * has several. The column block has no margin setting, and the design sets the
 * rows' margins, so the row carries it as padding.
 */
function otv_conv_column_margin( string $row ): string {
	if ( 1 !== preg_match_all( '/\[vc_column(?:_inner)?(?=[\s\]])([^\]]*)\]/', preg_replace( '/\[vc_row_inner.*?\[\/vc_row_inner\]/s', '', $row ), $m ) ) {
		return '';
	}
	$data  = otv_conv_decode( (string) ( shortcode_parse_atts( $m[1][0] )['tdc_css'] ?? '' ) );
	$value = is_array( $data ) ? trim( (string) ( $data['all']['margin-bottom'] ?? '' ) ) : '';
	$value = is_numeric( $value ) ? $value . 'px' : $value;
	return preg_match( '/^-?[\d.]+(px|%|em|rem)$/', $value ) && (float) $value ? $value : '';
}

/** The class for a box whose builder settings center its content. */
function otv_conv_align_class( array $atts ): string {
	$data = otv_conv_decode( (string) ( $atts['tdc_css'] ?? '' ) );
	return is_array( $data ) && str_contains( (string) ( $data['all']['content-h-align'] ?? '' ), 'center' ) ? 'otv-lay-center' : '';
}

/* ---------- Block writers ---------- */

/** A block: self-closing when $html is null. */
function otv_conv_block( string $name, array $attrs = array(), ?string $html = null ): string {
	$json = $attrs ? serialize_block_attributes( $attrs ) . ' ' : '';
	return null === $html ? "<!-- wp:$name $json/-->\n" : "<!-- wp:$name $json-->\n$html\n<!-- /wp:$name -->\n";
}

function otv_conv_class( string ...$classes ): string {
	return implode( ' ', array_filter( $classes, 'strlen' ) );
}

/** A group, columns or column around inner blocks. */
function otv_conv_wrap( string $name, string $class, string $inner, array $atts, array $supports, array $attrs = array(), string $extra_css = '' ): string {
	$class = otv_conv_class( $class, otv_conv_align_class( $atts ) );
	$s     = otv_conv_style( $atts, $supports );
	$block = array_filter( array( 'className' => $class ) ) + $attrs;
	if ( $s['style'] ) {
		$block['style'] = array_replace_recursive( $block['style'] ?? array(), $s['style'] );
	}
	if ( 'group' === $name ) {
		$block['layout'] = array( 'type' => 'default' );
	}
	$align = isset( $attrs['align'] ) ? 'align' . $attrs['align'] : '';
	$css   = implode( ';', array_filter( array( $s['css'], $extra_css ) ) );
	$html  = sprintf(
		'<div class="%s"%s>%s</div>',
		esc_attr( otv_conv_class( 'wp-block-' . $name, $align, $class, $s['classes'] ) ),
		$css ? ' style="' . esc_attr( $css ) . '"' : '',
		'' === $inner ? '' : "\n" . $inner
	);
	return otv_conv_block( $name, $block, $html );
}

function otv_conv_heading( string $text, int $level, string $class = '', array $opts = array() ): string {
	$attrs   = array();
	$classes = array( 'wp-block-heading' );
	$css     = array();
	if ( ! empty( $opts['center'] ) ) {
		$attrs['textAlign'] = 'center';
		$classes[]          = 'has-text-align-center';
	}
	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( $class ) {
		$attrs['className'] = $class;
		$classes[]          = $class;
	}
	if ( isset( $opts['background'] ) ) {
		$color = $opts['background'];
		if ( $color ) {
			$attrs['style']['color']['background'] = $color;
			$css[]                                 = 'background-color:' . $color;
		} else {
			$attrs['backgroundColor'] = 'black';
			$classes[]                = 'has-black-background-color';
		}
		$classes[] = 'has-background';
	}
	if ( ! empty( $opts['color'] ) ) {
		$attrs['style']['color']['text'] = $opts['color'];
		$classes[]                       = 'has-text-color';
		$css[]                           = 'color:' . $opts['color'];
	}
	if ( ! empty( $opts['case'] ) ) {
		$attrs['style']['typography']['textTransform'] = $opts['case'];
		$css[]                                         = 'text-transform:' . $opts['case'];
	}
	$html = sprintf(
		'<h%1$d class="%2$s"%3$s>%4$s</h%1$d>',
		$level,
		esc_attr( implode( ' ', $classes ) ),
		$css ? ' style="' . esc_attr( implode( ';', $css ) ) . '"' : '',
		! empty( $opts['html'] ) ? $text : esc_html( $text )
	);
	return otv_conv_block( 'heading', $attrs, $html );
}

/** A section title in the theme's badge style. */
function otv_conv_title( array $atts, string $title ): string {
	if ( '' === $title ) {
		return '';
	}
	$url    = (string) ( $atts['custom_url'] ?? '' );
	$center = otv_conv_centered( $atts );
	$tag    = preg_match( '/^h([1-6])$/', (string) ( $atts['title_tag'] ?? '' ), $m ) ? (int) $m[1] : 2;
	$text   = $url ? sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $title ) ) : esc_html( $title );
	return otv_conv_heading(
		$text,
		$tag,
		otv_conv_class( 'is-style-badge', 'otv-lay-title', $center ? '' : 'otv-lay-title--left' ),
		array( 'html' => true, 'center' => $center, 'background' => otv_conv_color( $atts['header_color'] ?? '' ) )
	);
}

function otv_conv_paragraph( string $html, string $class = '' ): string {
	return otv_conv_block( 'paragraph', array_filter( array( 'className' => $class ) ), sprintf( '<p%s>%s</p>', $class ? ' class="' . esc_attr( $class ) . '"' : '', $html ) );
}

/** The inner HTML of a DOM node. */
function otv_conv_inner_html( DOMNode $node ): string {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		$out .= $node->ownerDocument->saveHTML( $child );
	}
	return trim( $out );
}

/** A list and its nested lists as blocks, or null when it needs more than that. */
function otv_conv_dom_list( DOMElement $list ): ?string {
	$ordered = 'ol' === $list->nodeName;
	$items   = '';
	if ( $list->attributes->length ) {
		return null;
	}
	foreach ( $list->childNodes as $li ) {
		if ( XML_TEXT_NODE === $li->nodeType && '' === trim( $li->textContent ) ) {
			continue;
		}
		if ( ! $li instanceof DOMElement || 'li' !== $li->nodeName || $li->attributes->length ) {
			return null;
		}
		$nested = '';
		foreach ( iterator_to_array( $li->childNodes ) as $child ) {
			if ( in_array( $child->nodeName, array( 'ul', 'ol' ), true ) ) {
				$sub = otv_conv_dom_list( $child );
				if ( null === $sub ) {
					return null;
				}
				$nested .= $sub;
				$li->removeChild( $child );
			} elseif ( in_array( $child->nodeName, array( 'p', 'div', 'table', 'blockquote', 'figure', 'iframe' ), true ) ) {
				return null;
			}
		}
		$items .= otv_conv_block( 'list-item', array(), '<li>' . otv_conv_inner_html( $li ) . ( $nested ? "\n" . $nested : '' ) . '</li>' );
	}
	$tag = $ordered ? 'ol' : 'ul';
	return otv_conv_block( 'list', $ordered ? array( 'ordered' => true ) : array(), "<$tag class=\"wp-block-list\">\n$items</$tag>" );
}

/** One top-level element of classic text as a block; anything unusual as Custom HTML. */
function otv_conv_node( DOMNode $node ): string {
	$dom = $node->ownerDocument;
	if ( XML_TEXT_NODE === $node->nodeType ) {
		return '' === trim( $node->textContent ) ? '' : otv_conv_paragraph( trim( $dom->saveHTML( $node ) ) );
	}
	if ( XML_COMMENT_NODE === $node->nodeType ) {
		return '';
	}
	$html  = $dom->saveHTML( $node );
	$style = trim( (string) $node->getAttribute( 'style' ), "; \t\n" );
	$align = preg_match( '/^text-align:\s*(left|center|right)$/', $style, $m ) ? $m[1] : '';
	$plain = 0 === $node->attributes->length || ( 1 === $node->attributes->length && $align );
	$block = $node->getElementsByTagName( 'img' )->length + $node->getElementsByTagName( 'iframe' )->length + $node->getElementsByTagName( 'script' )->length + $node->getElementsByTagName( 'div' )->length;

	if ( $plain && ! $block && 'p' === $node->nodeName ) {
		$inner = otv_conv_inner_html( $node );
		if ( '' === $inner ) {
			return '';
		}
		return $align
			? otv_conv_block( 'paragraph', array( 'align' => $align ), sprintf( '<p class="has-text-align-%s">%s</p>', $align, $inner ) )
			: otv_conv_paragraph( $inner );
	}
	if ( $plain && ! $block && preg_match( '/^h([1-6])$/', $node->nodeName, $m ) ) {
		return otv_conv_heading( otv_conv_inner_html( $node ), (int) $m[1], '', array( 'html' => true, 'center' => 'center' === $align ) );
	}
	if ( ! $block && ( 'ul' === $node->nodeName || 'ol' === $node->nodeName ) ) {
		$list = otv_conv_dom_list( $node );
		if ( null !== $list ) {
			return $list;
		}
	}
	return otv_conv_block( 'html', array(), trim( $html ) );
}

/**
 * Classic text. Inside a block ($nested) it must be blocks itself: paragraphs,
 * headings and lists, and Custom HTML for the rest. At the top level it stays
 * classic text, so nothing in it changes.
 */
function otv_conv_html( string $html, bool $nested ): string {
	$html = trim( $html );
	if ( '' === $html ) {
		return '';
	}
	if ( str_contains( $html, '<!-- wp:' ) ) {
		return $html . "\n";
	}
	$html = trim( wpautop( $html ) );
	if ( ! $nested ) {
		return $html . "\n";
	}
	$dom      = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	$out = '';
	foreach ( iterator_to_array( $dom->getElementsByTagName( 'body' )->item( 0 )->childNodes ) as $node ) {
		$out .= otv_conv_node( $node );
	}
	return $out;
}

/** Markup stored by the Raw HTML element, filtered unless its author is trusted. */
function otv_conv_raw_html( string $encoded ): string {
	$html = trim( rawurldecode( (string) base64_decode( trim( wp_strip_all_tags( $encoded ) ), true ) ) );
	if ( '' === $html ) {
		return '';
	}
	$author = (int) get_post_field( 'post_author', get_post() );
	if ( ! $author || ! ( user_can( $author, 'unfiltered_html' ) || user_can( $author, 'edit_others_posts' ) ) ) {
		$html = wp_kses_post( $html );
	}
	// Its own box, as the element had: consent tools put their placeholder on an
	// iframe's parent.
	return otv_conv_block( 'html', array(), "<div class=\"otv-lay-html\">\n$html\n</div>" );
}

function otv_conv_button( array $atts, bool $center, bool $spaced = false ): string {
	$url  = (string) ( $atts['button_url'] ?? '' );
	$text = otv_conv_text( $atts['button_text'] ?? '' );
	if ( '' === $url || '' === $text ) {
		return '';
	}
	$outline = 'tds_button2' === ( $atts['tds_button'] ?? '' ) || ( empty( $atts['tds_button'] ) && preg_grep( '/^tds_button2-/', array_keys( $atts ) ) );
	$class   = otv_conv_class(
		'otv-lay-btn',
		$outline ? 'is-style-outline' : '',
		'tdm-btn-lg' === ( $atts['button_size'] ?? '' ) ? 'otv-lay-btn--lg' : '',
		str_contains( (string) ( $atts['button_tdicon'] ?? '' ), 'chevron-right' ) ? 'otv-lay-btn--next' : ''
	);
	$radius  = $atts[ ( $outline ? 'tds_button2' : 'tds_button1' ) . '-border_radius' ] ?? '';
	$attrs   = array( 'className' => $class );
	$css     = '';
	if ( is_numeric( $radius ) ) {
		$attrs['style']['border']['radius'] = (int) $radius . 'px';
		$css                                = ' style="border-radius:' . (int) $radius . 'px"';
	}
	$button = otv_conv_block(
		'button',
		$attrs,
		sprintf( '<div class="wp-block-button %s"><a class="wp-block-button__link wp-element-button" href="%s"%s>%s</a></div>', esc_attr( $class ), esc_url( $url ), $css, esc_html( $text ) )
	);
	$group  = array( 'className' => 'otv-lay-button' );
	if ( $center ) {
		$group['layout'] = array( 'type' => 'flex', 'justifyContent' => 'center' );
	}
	$s = $spaced ? otv_conv_style( $atts, array( 'margin', 'padding' ) ) : array( 'style' => array(), 'css' => '' );
	if ( $s['style'] ) {
		$group['style'] = $s['style'];
	}
	$css = $s['css'] ? ' style="' . esc_attr( $s['css'] ) . '"' : '';
	return otv_conv_block( 'buttons', $group, "<div class=\"wp-block-buttons otv-lay-button\"$css>\n$button</div>" );
}

function otv_conv_image( int $id, array $atts, string $url = '', int $height = 0, string $class = '', array $spacing = array() ): string {
	$src = wp_get_attachment_image_url( $id, 'large' );
	if ( ! $src ) {
		return '';
	}
	$attrs   = array( 'id' => $id, 'sizeSlug' => 'large', 'linkDestination' => $url ? 'custom' : 'none' );
	$classes = array( 'wp-block-image', 'size-large' );
	$css     = '';
	if ( $height ) {
		$scale           = 'contain' === ( $atts['size'] ?? '' ) ? 'contain' : 'cover';
		$attrs['height'] = $height . 'px';
		$attrs['width']  = 'auto';
		$attrs['scale']  = $scale;
		$classes[]       = 'is-resized';
		$css             = sprintf( ' style="object-fit:%s;width:auto;height:%dpx"', $scale, $height );
		$class           = otv_conv_class( $class, 'otv-lay-image--fixed' );
	}
	$attrs['className'] = otv_conv_class( 'otv-lay-image', $class );
	$classes[]          = $attrs['className'];
	$img                = sprintf( '<img src="%s" alt="%s" class="wp-image-%d"%s/>', esc_url( $src ), esc_attr( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ), $id, $css );
	if ( $url ) {
		$img = sprintf( '<a href="%s">%s</a>', esc_url( $url ), $img );
	}
	return otv_conv_block( 'image', $attrs, sprintf( '<figure class="%s">%s</figure>', esc_attr( implode( ' ', $classes ) ), $img ) );
}

function otv_conv_bullets( array $items, string $class, array $atts = array() ): string {
	if ( ! $items ) {
		return '';
	}
	$out = '';
	foreach ( $items as $item ) {
		$out .= otv_conv_block( 'list-item', array(), '<li>' . wp_kses_post( $item ) . '</li>' );
	}
	$s     = otv_conv_style( $atts, array( 'margin', 'padding' ) );
	$attrs = array( 'className' => $class ) + ( $s['style'] ? array( 'style' => $s['style'] ) : array() );
	$css   = $s['css'] ? ' style="' . esc_attr( $s['css'] ) . '"' : '';
	return otv_conv_block( 'list', $attrs, '<ul class="wp-block-list ' . esc_attr( $class ) . '"' . $css . ">\n$out</ul>" );
}

/** The lines of an encoded textarea value. */
function otv_conv_lines( $value ): array {
	return array_values( array_filter( array_map( 'trim', explode( "\n", rawurldecode( otv_conv_str( $value ) ) ) ), 'strlen' ) );
}

/* ---------- Post lists ---------- */

function otv_conv_columns_count( $value, int $fallback ): int {
	$pct = (float) otv_conv_str( $value );
	return $pct > 0 ? max( 1, min( 4, (int) round( 100 / $pct ) ) ) : $fallback;
}

function otv_conv_query( array $atts, int $cols, string $variant = '' ): string {
	static $query_id = 900;
	++$query_id;

	$query = array(
		'perPage'            => max( 1, (int) ( $atts['limit'] ?? 5 ) ),
		'pages'              => 0,
		'offset'             => max( 0, (int) ( $atts['offset'] ?? 0 ) ),
		'postType'           => 'post',
		'order'              => 'desc',
		'orderBy'            => 'date',
		'author'             => '',
		'search'             => '',
		'exclude'            => array(),
		'sticky'             => '',
		'inherit'            => false,
		'taxQuery'           => array(),
		'otvIncludeChildren' => true,
	);
	// "category_ids" may hold any term ids (negative = leave out).
	foreach ( array_map( 'intval', array_merge( otv_conv_list( $atts['category_id'] ?? '' ), otv_conv_list( $atts['category_ids'] ?? '' ) ) ) as $id ) {
		$term = $id ? get_term( abs( $id ) ) : null;
		if ( $term instanceof WP_Term ) {
			$key                                 = $id > 0 ? 'taxQuery' : 'otvExcludeTerms';
			$query[ $key ][ $term->taxonomy ][] = (int) $term->term_id;
		}
	}
	foreach ( otv_conv_list( $atts['tag_slug'] ?? '' ) as $slug ) {
		$term = get_term_by( 'slug', sanitize_title( $slug ), 'post_tag' );
		if ( $term ) {
			$query['taxQuery']['post_tag'][] = (int) $term->term_id;
		} else {
			WP_CLI::warning( "No tag \"$slug\"." );
		}
	}
	foreach ( array( 'taxQuery', 'otvExcludeTerms' ) as $key ) {
		foreach ( $query[ $key ] ?? array() as $taxonomy => $ids ) {
			$query[ $key ][ $taxonomy ] = array_values( array_unique( $ids ) );
		}
	}
	if ( ! $query['taxQuery'] ) {
		unset( $query['taxQuery'] );
	}
	$authors = array_filter( array_map( 'absint', otv_conv_list( $atts['autors_id'] ?? '' ) ) );
	if ( $authors ) {
		$query['author'] = implode( ',', $authors );
	}
	$ids = array_values( array_filter( array_map( 'absint', otv_conv_list( $atts['post_ids'] ?? '' ) ) ) );
	if ( $ids ) {
		$query['otvPostIn'] = $ids;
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
	$page = get_post_meta( (int) get_the_ID(), 'td_page', true );
	if ( is_array( $page ) && 'enabled' === ( $page['td_unique_articles'] ?? '' ) ) {
		$query['otvUnique'] = true;
	}

	$cols  = otv_conv_columns_count( $atts['modules_on_row'] ?? '', $cols );
	$rows  = in_array( (string) ( $atts['image_floated'] ?? '' ), array( 'float_left', 'float_right' ), true );
	$cat   = 'none' !== ( $atts['show_cat'] ?? '' ) && '' === $variant;
	$pager = (string) ( $atts['ajax_pagination'] ?? '' );
	$group = static fn( string $class, string $inner ) => otv_conv_block(
		'group',
		array( 'className' => $class, 'layout' => array( 'type' => 'default' ) ),
		'<div class="wp-block-group ' . $class . "\">\n$inner</div>"
	);
	$card  = $group(
		'otv-card' . ( $rows ? ' otv-card--row' : '' ),
		$group(
			'otv-card__media',
			otv_conv_block( 'post-featured-image', array( 'isLink' => true, 'aspectRatio' => '20/13', 'sizeSlug' => $rows ? 'medium' : 'medium_large' ) )
			. ( $cat ? otv_conv_block( 'omniatv/post-category', array( 'overlay' => true ) ) : '' )
		)
		. $group(
			'otv-card__body',
			otv_conv_block( 'post-title', array( 'level' => 3, 'isLink' => true, 'className' => 'otv-card__title' ) )
			. otv_conv_block( 'omniatv/post-meta', array( 'className' => 'otv-card__meta' ) )
		)
	);

	$nav = '';
	if ( 'load_more' === $pager || 'next_prev' === $pager ) {
		$nav = ( 'next_prev' === $pager ? otv_conv_block( 'query-pagination-previous', array( 'label' => '‹' ) ) : '' )
			. otv_conv_block( 'query-pagination-next', array( 'label' => 'load_more' === $pager ? __( 'Load more', 'omniatv-theme' ) : '›' ) );
		$nav = otv_conv_block( 'query-pagination', array( 'className' => 'otv-lay-more', 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center' ) ), $nav );
	} elseif ( 'numbered' === $pager ) {
		$nav = otv_conv_block(
			'query-pagination',
			array( 'className' => 'otv-pagination', 'layout' => array( 'type' => 'flex', 'justifyContent' => 'left' ) ),
			otv_conv_block( 'query-pagination-numbers' ) . otv_conv_block( 'query-pagination-next', array( 'label' => '›' ) )
		);
	}

	$template = otv_conv_class( $rows ? 'is-style-rows otv-lay-rows' : 'is-style-cards', 'otv-cols-' . $cols, $variant ? 'otv-lay-posts--' . $variant : '' );
	// The element's own classes stay, with the old list class beside them: custom
	// CSS written for the previous renderer keeps matching.
	$own     = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) ( $atts['el_class'] ?? '' ) ) ) );
	$wrapper = otv_conv_class( 'otv-lay-posts', $own ? 'otv-np-posts' : '', ...array_values( $own ) );
	$attrs    = array( 'queryId' => $query_id, 'query' => $query, 'className' => $wrapper );
	if ( $nav ) {
		$attrs['enhancedPagination'] = true;
	}
	return otv_conv_block(
		'query',
		$attrs,
		'<div class="wp-block-query ' . esc_attr( $wrapper ) . "\">\n"
		. otv_conv_block( 'post-template', array( 'className' => $template, 'layout' => array( 'type' => 'default' ) ), $card )
		. $nav . '</div>'
	);
}

/** Title (linked to the list's archive by the theme when it has no link) and list. */
function otv_conv_posts( array $atts, int $cols, string $variant = '' ): string {
	$title = otv_conv_title( array_diff_key( $atts, array( 'title_tag' => 1 ) ), otv_conv_text( $atts['custom_title'] ?? '' ) );
	return otv_conv_wrap( 'group', 'otv-lay-block', $title . otv_conv_query( $atts, $cols, $variant ), array(), array() );
}

/*
 * One player per video, as Custom HTML blocks with the address the playlist
 * used: no oEmbed request, so restricted or old videos keep playing.
 */
function otv_conv_playlist( array $atts, string $key, string $player ): string {
	$out   = '';
	$title = otv_conv_text( $atts['playlist_title'] ?? '' );
	foreach ( otv_conv_list( $atts[ $key ] ?? '' ) as $id ) {
		$id = preg_replace( '/[^A-Za-z0-9_-]/', '', $id );
		if ( '' === $id ) {
			continue;
		}
		$out .= otv_conv_block(
			'html',
			array(),
			sprintf(
				'<figure class="wp-block-embed is-type-video wp-embed-aspect-16-9 wp-has-aspect-ratio"><div class="wp-block-embed__wrapper"><iframe src="%s" title="%s" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" style="width:100%%;height:auto;aspect-ratio:16/9;border:0"></iframe></div></figure>',
				esc_url( sprintf( $player, $id ) ),
				esc_attr( $title )
			)
		);
	}
	if ( '' === $out ) {
		return '';
	}
	return ( '' !== $title ? otv_conv_heading( $title, 2, 'otv-lay-playlist__title' ) : '' ) . $out;
}

/* ---------- Elements ---------- */

function otv_conv_element( string $tag, array $atts, string $content ): string {
	$inner  = static fn() => otv_conv_content( $content, true );
	$center = otv_conv_centered( $atts );
	$class  = implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) ( $atts['el_class'] ?? '' ) ) ) ) );
	$class  = trim( str_replace( array( 'horiz_block', 'td-center-title' ), '', $class ) );

	switch ( $tag ) {
		case 'tdc_zone':
			if ( 'tdc_content' !== ( $atts['type'] ?? 'tdc_content' ) ) {
				return ''; // Header and footer zones belong to the old theme.
			}
			$body = $inner();
			return '' === trim( $body ) ? '' : otv_conv_wrap( 'group', 'otv-lay-zone', $body, $atts, array( 'background' ), array( 'align' => 'full' ) );

		case 'vc_row':
		case 'vc_row_inner':
			$body = $inner();
			if ( '' === trim( $body ) ) {
				return '';
			}
			$row = 'otv-lay-row' . ( 'vc_row_inner' === $tag ? ' otv-lay-row--inner' : '' );
			if ( preg_match( '/stretch_row(?:_(\d+))?/', (string) ( $atts['full_width'] ?? '' ), $m ) ) {
				$row .= ' otv-lay-row--stretch';
				if ( ! empty( $m[1] ) ) {
					$row .= ' otv-lay-row--max-' . (int) $m[1];
				} elseif ( str_contains( (string) $atts['full_width'], 'stretch_row_content' ) ) {
					$row .= ' otv-lay-row--full';
				}
			}
			if ( 'yes' === ( $atts['flex_layout_reverse'] ?? '' ) && 'row' === otv_conv_str( $atts['flex_layout'] ?? 'row' ) ) {
				$row .= ' otv-lay-row--reverse';
			}
			$justify = otv_conv_str( $atts['flex_horiz_align'] ?? '' );
			if ( in_array( $justify, array( 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly' ), true ) ) {
				$row .= ' otv-lay-row--' . $justify;
			}
			$below = otv_conv_column_margin( $content );
			return otv_conv_wrap( 'columns', otv_conv_class( $row, $class ), $body, $atts, array( 'margin', 'padding', 'background', 'border' ), $below ? array( 'style' => array( 'spacing' => array( 'padding' => array( 'bottom' => $below ) ) ) ) : array(), $below ? 'padding-bottom:' . $below : '' );

		case 'vc_column':
		case 'vc_column_inner':
			$attrs = array();
			$basis = '';
			if ( preg_match( '~^(\d+)/(\d+)$~', (string) ( $atts['width'] ?? '' ), $m ) && (int) $m[2] > (int) $m[1] ) {
				$attrs['width'] = round( 100 * (int) $m[1] / (int) $m[2], 2 ) . '%';
				$basis          = 'flex-basis:' . $attrs['width'];
			}
			$css   = otv_conv_decode( (string) ( $atts['tdc_css'] ?? '' ) );
			$fixed = is_array( $css ) ? (string) ( $css['all']['width'] ?? '' ) : '';
			if ( preg_match( '/^\d+(\.\d+)?(px|%)?$/', $fixed ) ) {
				$attrs['width'] = is_numeric( $fixed ) ? $fixed . 'px' : $fixed;
				$basis          = 'flex-basis:' . $attrs['width'];
			}
			return otv_conv_wrap( 'column', otv_conv_class( 'otv-lay-col', $class ), $inner(), $atts, array( 'padding', 'background', 'border' ), $attrs, $basis );

		case 'vc_column_text':
			$color = otv_conv_color( $atts['post_color'] ?? '' );
			$extra = $color ? array( 'style' => array( 'color' => array( 'text' => $color ) ) ) : array();
			$body  = $inner();
			if ( '' === trim( $body ) ) {
				return '';
			}
			$s = otv_conv_style( $atts, array( 'margin', 'padding', 'background', 'border' ) );
			if ( $color ) {
				$s['style']['color']['text'] = $color;
				$s['classes']                = trim( 'has-text-color ' . $s['classes'] );
				$s['css']                    = trim( 'color:' . $color . ';' . $s['css'], ';' );
			}
			$class = otv_conv_class( 'otv-lay-text', otv_conv_align_class( $atts ) );
			return otv_conv_block(
				'group',
				array_filter( array( 'className' => $class, 'style' => $s['style'], 'layout' => array( 'type' => 'default' ) ) ),
				sprintf( '<div class="%s"%s>', esc_attr( otv_conv_class( 'wp-block-group', $class, $s['classes'] ) ), $s['css'] ? ' style="' . esc_attr( $s['css'] ) . '"' : '' ) . "\n$body</div>"
			);

		case 'td_block_text_with_title':
			return otv_conv_wrap( 'group', 'otv-lay-text', otv_conv_title( $atts, otv_conv_text( $atts['custom_title'] ?? '' ) ) . $inner(), $atts, array( 'margin', 'padding', 'background', 'border' ) );

		case 'vc_raw_html':
			return otv_conv_raw_html( $content );

		case 'vc_empty_space':
			$height = preg_replace( '/[^0-9.a-z%]/i', '', (string) ( $atts['height'] ?? '32px' ) );
			$height = is_numeric( $height ) ? $height . 'px' : $height;
			return otv_conv_block( 'spacer', array( 'height' => $height ), '<div style="height:' . $height . '" aria-hidden="true" class="wp-block-spacer"></div>' );

		case 'vc_separator':
			$width = (int) ( $atts['el_width'] ?? 100 );
			$class = 'is-style-wide otv-lay-separator' . ( $width > 0 && $width < 95 ? ' otv-lay-separator--w' . max( 1, (int) round( $width / 10 ) ) . '0' : '' );
			return otv_conv_block( 'separator', array( 'className' => $class ), '<hr class="wp-block-separator has-alpha-channel-opacity ' . $class . '"/>' );

		case 'vc_widget_sidebar':
			return otv_conv_block( 'omniatv/sidebar', array( 'sidebar' => (string) ( $atts['sidebar_id'] ?? '' ) ) );

		case 'vc_single_image':
			return otv_conv_image( (int) ( $atts['image'] ?? 0 ), $atts, (string) ( $atts['image_url'] ?? '' ), (int) ( $atts['height'] ?? 0 ), $class );

		case 'td_block_title':
			if ( ! empty( $atts['big_title_text'] ) ) {
				return otv_conv_wrap(
					'group',
					'otv-lay-bigtitle',
					otv_conv_paragraph( esc_html( otv_conv_text( $atts['big_title_text'] ) ), 'otv-lay-bigtitle__bg' )
					. otv_conv_heading( otv_conv_text( $atts['custom_title'] ?? '' ), 2, 'otv-lay-bigtitle__title', array( 'color' => otv_conv_color( $atts['header_text_color'] ?? '' ) ) ),
					array(),
					array()
				);
			}
			return otv_conv_title( $atts, otv_conv_text( $atts['custom_title'] ?? '' ) );

		case 'td_flex_block_1':
		case 'td_flex_block_2':
		case 'td_flex_block_5':
			return otv_conv_posts( $atts, 1 );
		case 'td_flex_block_4':
		case 'td_block_14':
			return otv_conv_posts( $atts, 3 );
		case 'td_block_5':
			return otv_conv_posts( $atts, 1, 'plain' );
		case 'td_block_16':
			return otv_conv_posts( array_merge( $atts, array( 'image_floated' => 'float_left' ) ), 1, 'plain' );
		case 'tdb_loop':
			return otv_conv_wrap( 'group', 'otv-lay-loop', otv_conv_posts( array( 'limit' => $atts['limit'] ?? 10, 'ajax_pagination' => 'numbered' ), 3, 'plain' ), array(), array() );

		case 'td_block_video_youtube':
			return otv_conv_playlist( $atts, 'playlist_yt', 'https://www.youtube-nocookie.com/embed/%s' );
		case 'td_block_video_vimeo':
			return otv_conv_playlist( $atts, 'playlist_v', 'https://player.vimeo.com/video/%s?dnt=1' );

		case 'tdb_title':
			return otv_conv_block( 'post-title', array( 'level' => 1, 'className' => 'otv-page-title' ) );
		case 'tdb_breadcrumbs':
		case 'td_block_page_content_renderer':
			return '';

		case 'tdm_block_button':
			return otv_conv_button( $atts, $center, true );

		case 'tdm_block_fancy_text_image':
			$title = '';
			foreach ( array( 'title1', 'title2' ) as $key ) {
				$line = otv_conv_text( $atts[ $key ] ?? '' );
				if ( '' !== $line ) {
					$title .= '<span class="otv-lay-fancy__line">' . esc_html( $line ) . '</span>';
				}
			}
			$body = '';
			if ( '' !== $title ) {
				$level = preg_match( '/^h([1-4])$/', (string) ( $atts['title_tag'] ?? '' ), $m ) ? (int) $m[1] : 3;
				$body .= otv_conv_heading( $title, $level, 'otv-lay-fancy__title', array( 'html' => true ) );
			}
			$desc = trim( otv_conv_str( $atts['description'] ?? '' ) );
			if ( '' !== $desc ) {
				$body .= otv_conv_paragraph( wp_kses_post( $desc ), 'otv-lay-fancy__desc' );
			}
			$body .= otv_conv_button( $atts, false );
			$id    = (int) ( $atts['image'] ?? 0 );
			$src   = wp_get_attachment_image_url( $id, 'large' );
			if ( ! $src ) {
				return otv_conv_wrap( 'group', 'otv-lay-fancy', $body, $atts, array( 'background', 'border' ) );
			}
			$s     = otv_conv_style( $atts, array( 'background', 'border' ) );
			$attrs = array_filter( array( 'mediaId' => $id, 'mediaType' => 'image', 'mediaWidth' => 40, 'mediaSizeSlug' => 'large', 'className' => 'otv-lay-fancy', 'style' => $s['style'] ) );
			return otv_conv_block(
				'media-text',
				$attrs,
				sprintf(
					'<div class="%s" style="%sgrid-template-columns:40%% auto"><figure class="wp-block-media-text__media"><img src="%s" alt="" class="wp-image-%d size-large"/></figure><div class="wp-block-media-text__content">',
					esc_attr( otv_conv_class( 'wp-block-media-text is-stacked-on-mobile otv-lay-fancy', $s['classes'] ) ),
					$s['css'] ? esc_attr( $s['css'] ) . ';' : '',
					esc_url( $src ),
					$id
				) . "\n$body</div></div>"
			);

		case 'tdm_block_hero':
			$id    = (int) ( $atts['image'] ?? 0 );
			$src   = (string) wp_get_attachment_image_url( $id, 'full' );
			$title = otv_conv_text( $atts['title_text'] ?? '' );
			$body  = ( '' !== $title ? otv_conv_heading( $title, 2, '', array( 'center' => true ) ) : '' ) . otv_conv_button( $atts, true );
			$attrs = array( 'url' => $src, 'id' => $id, 'dimRatio' => 0, 'minHeight' => 220, 'className' => 'otv-lay-hero', 'isDark' => true );
			return otv_conv_block(
				'cover',
				$attrs,
				'<div class="wp-block-cover otv-lay-hero" style="min-height:220px"><img class="wp-block-cover__image-background wp-image-' . $id . '" alt="" src="' . esc_url( $src ) . '" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container">' . "\n$body</div></div>"
			);

		case 'td_block_list_menu':
			$menu     = (int) ( $atts['menu_id'] ?? 0 );
			$location = (string) array_search( $menu, array_map( 'intval', (array) get_nav_menu_locations() ), true );
			$allowed  = WP_Block_Type_Registry::get_instance()->get_registered( 'omniatv/menu' )->attributes['location']['enum'] ?? array();
			foreach ( (array) get_nav_menu_locations() as $name => $id ) {
				if ( (int) $id === $menu && in_array( $name, $allowed, true ) ) {
					$location = $name;
					break;
				}
			}
			if ( in_array( $location, $allowed, true ) ) {
				return otv_conv_block( 'omniatv/menu', array( 'location' => $location, 'variant' => 'vertical', 'className' => 'otv-lay-menu' ) );
			}
			$items = array();
			foreach ( (array) wp_get_nav_menu_items( $menu ) as $item ) {
				$items[] = sprintf( '<a href="%s">%s</a>', esc_url( $item->url ), esc_html( $item->title ) );
			}
			return otv_conv_bullets( $items, 'otv-lay-menu' );

		case 'td_block_categories_tags':
			$taxonomy = 'tags' === ( $atts['type'] ?? '' ) ? 'post_tag' : 'category';
			return otv_conv_title( array(), otv_conv_text( $atts['custom_title'] ?? '' ) )
				. otv_conv_block(
					'tag-cloud',
					array(
						'taxonomy'         => $taxonomy,
						'numberOfTags'     => min( 100, max( 1, (int) ( $atts['limit'] ?? 30 ) ) ),
						'showTagCounts'    => 'yes' === ( $atts['post_count'] ?? '' ),
						'smallestFontSize' => '14px',
						'largestFontSize'  => '14px',
						'className'        => 'otv-lay-terms',
					)
				);

		case 'td_block_crowdfunding_banner':
			$ratio = (string) ( $atts['aspect_ratio'] ?? '5 / 1' );
			return otv_conv_block(
				'omniatv/contribution-banner',
				array(
					'productId'   => (int) ( $atts['product_id'] ?? 0 ),
					'label'       => otv_conv_text( $atts['custom_title'] ?? '' ),
					'buttonText'  => (string) ( $atts['button_text'] ?? '' ),
					'moreText'    => (string) ( $atts['more_text'] ?? '' ),
					'moreUrl'     => (string) ( $atts['custom_url'] ?? '' ),
					'aspectRatio' => in_array( $ratio, array( '2 / 1', '3 / 1', '4 / 1', '5 / 1' ), true ) ? $ratio : '5 / 1',
				)
			);

		case 'tdm_block_column_title':
		case 'tdm_block_column_title_simplified_2':
			$simple = 'tdm_block_column_title' !== $tag;
			$raw    = str_replace( '</br>', '<br>', rawurldecode( otv_conv_str( $atts[ $simple ? 'text' : 'title_text' ] ?? '' ) ) );
			$text   = trim( wp_kses( $raw, array( 'span' => array( 'style' => true ), 'br' => array(), 'strong' => array(), 'em' => array() ) ) );
			if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
				return '';
			}
			$level = preg_match( '/^h([1-6])$/', (string) ( $atts[ $simple ? 'tag' : 'title_tag' ] ?? '' ), $m ) ? (int) $m[1] : ( $simple ? 2 : 3 );
			$case  = (string) ( $atts['f_title_font_transform'] ?? '' );
			return otv_conv_heading(
				$text,
				$level,
				otv_conv_class( 'otv-lay-coltitle', 'tds_title2' === ( $atts['tds_title'] ?? '' ) ? 'otv-lay-coltitle--line' : '', $simple ? 'otv-lay-coltitle--simple' : '', 'file_1' === ( $atts['tds_title1-f_title_font_family'] ?? '' ) ? 'otv-lay-coltitle--heading' : '' ),
				array( 'html' => true, 'center' => $center, 'color' => otv_conv_color( $atts['tds_title1-title_color'] ?? '' ), 'case' => $simple && in_array( $case, array( 'uppercase', 'lowercase', 'capitalize' ), true ) ? $case : '' )
			);

		case 'tdm_block_list':
			return otv_conv_bullets( otv_conv_lines( $atts['items'] ?? '' ), otv_conv_class( 'otv-lay-list', $center ? 'otv-lay-list--center' : '' ), $atts );

		case 'tdm_block_pricing':
			$title = rawurldecode( otv_conv_str( $atts['title_text'] ?? '' ) );
			$price = (string) ( $atts['initial_price'] ?? '' );
			$desc  = trim( rawurldecode( otv_conv_str( $atts['description'] ?? '' ) ) );
			$body  = '' !== trim( $title ) ? otv_conv_heading( trim( wp_strip_all_tags( $title ) ), 3, 'otv-lay-pricing__title' ) : '';
			if ( '' !== $price ) {
				$numeric = is_numeric( $price );
				$amount  = ( $numeric && ! empty( $atts['currency'] ) ? '<span class="otv-lay-pricing__currency">' . esc_html( $atts['currency'] ) . '</span>' : '' )
					. '<span class="otv-lay-pricing__amount">' . esc_html( $price ) . '</span>'
					. ( ! empty( $atts['period'] ) ? '<span class="otv-lay-pricing__period">' . esc_html( $atts['period'] ) . '</span>' : '' );
				$body   .= otv_conv_paragraph( $amount, 'otv-lay-pricing__price' . ( $numeric ? '' : ' otv-lay-pricing__price--text' ) );
			}
			if ( '' !== $desc ) {
				$body .= otv_conv_paragraph( wp_kses_post( $desc ), 'otv-lay-pricing__desc' );
			}
			$body .= otv_conv_bullets( otv_conv_lines( $atts['features'] ?? '' ), 'otv-lay-list otv-lay-pricing__features' );
			$body .= otv_conv_button( $atts, true );
			return otv_conv_wrap( 'group', 'otv-lay-pricing', $body, array(), array() );

		case 'tdm_block_socials':
			$names = array( 'rss' => 'Rss', 'mastodon' => 'Mastodon', 'bluesky' => 'Bluesky', 'youtube' => 'Youtube', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'telegram' => 'Telegram', 'twitter' => 'Twitter' );
			$order = array_filter( array_map( 'trim', explode( ',', (string) ( $atts['social_order'] ?? '' ) ) ) );
			$links = '';
			foreach ( $order ? $order : array_keys( $names ) as $key ) {
				if ( ! empty( $atts[ $key ] ) && isset( $names[ $key ] ) ) {
					$service = 'rss' === $key ? 'feed' : ( 'twitter' === $key ? 'x' : $key );
					$links  .= otv_conv_block( 'social-link', array( 'url' => (string) $atts[ $key ], 'service' => $service, 'label' => $names[ $key ], 'rel' => 'me', 'className' => 'otv-lay-social' ) );
				}
			}
			if ( ! empty( $atts['extra_social_url'] ) ) {
				$links .= otv_conv_block( 'social-link', array( 'url' => (string) $atts['extra_social_url'], 'service' => 'chain', 'label' => (string) ( $atts['extra_social_name'] ?? '' ), 'rel' => 'me', 'className' => 'otv-lay-social' ) );
			}
			$links = '' === $links ? '' : otv_conv_block(
				'social-links',
				array( 'showLabels' => true, 'openInNewTab' => true, 'className' => 'is-style-logos-only otv-lay-socials', 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center' ) ),
				"<ul class=\"wp-block-social-links has-visible-labels is-style-logos-only otv-lay-socials\">\n$links</ul>"
			);
			return '' !== $links && otv_conv_style( $atts, array( 'border' ) )['style'] ? otv_conv_wrap( 'group', 'otv-lay-socials-box', $links, $atts, array( 'padding', 'border', 'background' ) ) : $links;

		case 'td_woo_products_block':
			$args = array(
				'limit'   => max( 1, (int) ( $atts['limit'] ?? 4 ) ),
				'columns' => otv_conv_columns_count( $atts['modules_on_row'] ?? '', 4 ),
			);
			if ( ! empty( $atts['products_ids'] ) ) {
				$ids             = array_filter( array_map( 'absint', otv_conv_list( $atts['products_ids'] ) ) );
				$args['ids']     = implode( ',', $ids );
				$args['limit']   = count( $ids );
				$args['orderby'] = 'post__in';
			}
			$cats = array_filter( array_map( 'absint', array_merge( otv_conv_list( $atts['product_cat'] ?? '' ), otv_conv_list( $atts['product_categories_ids'] ?? '' ) ) ) );
			if ( $cats ) {
				$args['category'] = implode( ',', array_filter( array_map( static fn( $id ) => get_term( $id, 'product_cat' )->slug ?? '', $cats ) ) );
			}
			$shortcode = '[products';
			foreach ( $args as $k => $v ) {
				$shortcode .= ' ' . $k . '="' . esc_attr( (string) $v ) . '"';
			}
			$mods = otv_conv_class(
				'otv-lay-products',
				'yes' === ( $atts['hide_image'] ?? '' ) || 'hidden' === ( $atts['img_pos'] ?? '' ) ? 'otv-lay-products--no-image' : '',
				'0' === (string) ( $atts['f_price_font_size'] ?? '' ) ? 'otv-lay-products--no-price' : '',
				! empty( $atts['meta_info_border_size'] ) ? 'otv-lay-products--boxed' : ''
			);
			return otv_conv_wrap( 'group', $mods, otv_conv_block( 'shortcode', array(), $shortcode . ']' ), array(), array() );
	}

	WP_CLI::warning( "No block for [$tag]; its content is kept." );
	return $inner();
}

/** Convert a piece of content: elements become blocks, the rest classic text. */
function otv_conv_content( string $content, bool $nested = false ): string {
	if ( ! preg_match_all( '/\[((?:vc_|tdc_|tdm_|td_|tdb_)[a-z0-9_]*)\b/i', $content, $m ) ) {
		return otv_conv_html( $content, $nested );
	}
	$regex = '/' . get_shortcode_regex( array_values( array_unique( $m[1] ) ) ) . '/';
	preg_match_all( $regex, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	$out = '';
	$at  = 0;
	foreach ( $matches as $match ) {
		$out  .= otv_conv_html( substr( $content, $at, $match[0][1] - $at ), $nested );
		$atts  = shortcode_parse_atts( $match[3][0] );
		$out  .= otv_conv_element( $match[2][0], is_array( $atts ) ? $atts : array(), $match[5][0] ?? '' );
		$at    = $match[0][1] + strlen( $match[0][0] );
	}
	return $out . otv_conv_html( substr( $content, $at ), $nested );
}

/* ---------- Command ---------- */

$otv_args = $args;
$otv_mode = in_array( $otv_args[0] ?? '', array( 'apply', 'copy' ), true ) ? array_shift( $otv_args ) : 'print';
$otv_to   = 'copy' === $otv_mode ? (int) array_pop( $otv_args ) : 0;

foreach ( array_map( 'intval', $otv_args ) as $otv_id ) {
	$otv_post = get_post( $otv_id );
	if ( ! $otv_post || ! preg_match( '/\[(?:vc_|tdc_|tdm_|td_|tdb_)/', $otv_post->post_content ) ) {
		WP_CLI::warning( "Nothing to convert in $otv_id." );
		continue;
	}
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the elements read the current post.
	$GLOBALS['post'] = $otv_to ? get_post( $otv_to ) : $otv_post;
	setup_postdata( $GLOBALS['post'] );
	$otv_blocks = trim( otv_conv_content( str_replace( "\r\n", "\n", $otv_post->post_content ) ) );

	if ( 'print' === $otv_mode ) {
		WP_CLI::line( $otv_blocks );
		continue;
	}
	$otv_target = $otv_to ? $otv_to : $otv_id;
	// The content is the author's own: keep it as it is, whoever runs the tool.
	kses_remove_filters();
	$otv_update = array( 'ID' => $otv_target, 'post_content' => $otv_blocks );
	// WordPress refuses to save a page that still names a template of the old theme.
	$otv_template = (string) get_page_template_slug( $otv_target );
	if ( $otv_template && ! isset( wp_get_theme()->get_page_templates( get_post( $otv_target ) )[ $otv_template ] ) ) {
		$otv_update['page_template'] = 'default';
	}
	$otv_result = wp_update_post( wp_slash( $otv_update ), true );
	if ( is_wp_error( $otv_result ) ) {
		WP_CLI::warning( "$otv_id: " . $otv_result->get_error_message() );
	} else {
		WP_CLI::success( "Converted $otv_id into $otv_target." );
	}
}
