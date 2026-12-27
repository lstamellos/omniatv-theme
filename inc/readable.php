<?php
/**
 * Colors written into the content (in the editor or an older one) were chosen
 * for a white page. In the new design's dark mode this marks them, so that the
 * style sheet can keep the text readable. The content itself is not changed.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/* Relative luminance (0 black, 1 white) of a CSS color, or null when unknown or see-through. */
function otv_color_luminance( string $color ): ?float {
	$color = strtolower( trim( $color ) );
	$named = array( 'white' => '#ffffff', 'black' => '#000000', 'yellow' => '#ffff00', 'silver' => '#c0c0c0', 'gray' => '#808080', 'grey' => '#808080', 'whitesmoke' => '#f5f5f5', 'purple' => '#800080', 'navy' => '#000080' );
	$color = $named[ $color ] ?? $color;
	if ( preg_match( '/^#([0-9a-f]{6})([0-9a-f]{2})$/', $color, $m ) ) {
		if ( hexdec( $m[2] ) < 128 ) {
			return null;
		}
		$color = '#' . $m[1];
	}
	if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color, $m ) ) {
		$hex = 3 === strlen( $m[1] ) ? $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2] : $m[1];
		$rgb = array_map( 'hexdec', str_split( $hex, 2 ) );
	} elseif ( preg_match( '/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)(?:[\s,\/]+([\d.]+))?/', $color, $m ) ) {
		if ( isset( $m[4] ) && (float) $m[4] < 0.5 ) {
			return null;
		}
		$rgb = array( (int) $m[1], (int) $m[2], (int) $m[3] );
	} else {
		return null;
	}
	$linear = array_map(
		static function ( $v ) {
			$v /= 255;
			return $v <= 0.04045 ? $v / 12.92 : ( ( $v + 0.055 ) / 1.055 ) ** 2.4;
		},
		$rgb
	);
	return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

/* Whether a hand-picked background is a light grey or white: a box, not a color that says something. */
function otv_is_gray_box( WP_HTML_Tag_Processor $tag, string $style ): bool {
	$class = (string) $tag->get_attribute( 'class' );
	if ( ! preg_match( '/(?:^|\s)wp-block-(?!table)/', $class )
		|| preg_match( '/(?:^|;)\s*color\s*:/i', $style ) || preg_match( '/(?:^|\s)has-text-color(?:\s|$)/', $class ) ) {
		return false;
	}
	if ( preg_match( '/(?:^|\s)has-white-background-color(?:\s|$)/', $class ) ) {
		return true;
	}
	if ( ! preg_match( '/(?:^|;)\s*background(?:-color)?\s*:\s*#([0-9a-f]{6}|[0-9a-f]{3})(?![0-9a-f])/i', $style, $m ) ) {
		return false;
	}
	$hex = 3 === strlen( $m[1] ) ? $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2] : $m[1];
	$rgb = array_map( 'hexdec', str_split( $hex, 2 ) );
	return min( $rgb ) >= 0xd0 && max( $rgb ) - min( $rgb ) <= 12;
}

/* The background color an element was given by hand, if any. */
function otv_own_background( WP_HTML_Tag_Processor $tag, string $style ): ?float {
	if ( preg_match( '/(?:^|;)\s*background(?:-color)?\s*:\s*(#[0-9a-f]{3,8}|rgba?\([^)]*\)|[a-z]+)/i', $style, $m ) ) {
		return otv_color_luminance( $m[1] );
	}
	$attribute = $tag->get_attribute( 'bgcolor' );
	if ( is_string( $attribute ) ) {
		return otv_color_luminance( $attribute );
	}
	// The editor's standard colors, which keep their value in dark mode.
	$standard = array( 'white' => '#ffffff', 'cyan-bluish-gray' => '#abb8c3', 'pale-pink' => '#f78da7', 'luminous-vivid-orange' => '#ff6900', 'luminous-vivid-amber' => '#fcb900', 'light-green-cyan' => '#7bdcb5', 'vivid-green-cyan' => '#00d084', 'pale-cyan-blue' => '#8ed1fc' );
	$class    = (string) $tag->get_attribute( 'class' );
	if ( preg_match( '/\bhas-([a-z-]+)-background-color\b/', $class, $m ) && isset( $standard[ $m[1] ] ) ) {
		return otv_color_luminance( $standard[ $m[1] ] );
	}
	return null;
}

function otv_mark_colors( string $html ): string {
	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) || ! preg_match( '/color|background/i', $html ) ) {
		return $html;
	}
	$tag = new WP_HTML_Tag_Processor( $html );
	while ( $tag->next_tag() ) {
		// The layout's own pieces are recolored by the style sheet.
		if ( preg_match( '/(?:^|\s)otv-lay-/', (string) $tag->get_attribute( 'class' ) ) ) {
			continue;
		}
		$style      = (string) $tag->get_attribute( 'style' );
		$background = otv_own_background( $tag, $style );
		if ( null !== $background ) {
			$light = otv_is_gray_box( $tag, $style ) ? 'otv-graybox' : 'otv-onlight';
			$tag->add_class( $background > 0.25 ? $light : 'otv-ondark' );
			continue;
		}
		if ( preg_match( '/(?:^|;)\s*color\s*:\s*(#[0-9a-f]{3,8}|rgba?\([^)]*\)|[a-z]+)/i', $style, $m ) ) {
			$text = otv_color_luminance( $m[1] );
			if ( null !== $text && $text < 0.09 ) {
				$tag->add_class( 'otv-darktext' );
			}
		}
	}
	return $tag->get_updated_html();
}

foreach ( array( 'the_content', 'woocommerce_short_description' ) as $otv_hook ) {
	add_filter(
		$otv_hook,
		static function ( $html ) {
			return otv_is_tiles() && ! is_admin() ? otv_mark_colors( (string) $html ) : $html;
		},
		99
	);
}
