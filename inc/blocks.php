<?php
/**
 * Theme blocks: dynamic, server-rendered, registered from blocks/<name>/block.json.
 *
 * All of them share one tiny editor script that previews them with
 * ServerSideRender and builds their sidebar controls from block.json.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script(
			'omniatv-editor-blocks',
			OTV_URI . '/assets/js/editor-blocks.js',
			array( 'wp-hooks', 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n', 'wp-data', 'wp-core-data', 'wp-html-entities' ),
			otv_asset_version( 'assets/js/editor-blocks.js' ),
			true
		);
		wp_set_script_translations( 'omniatv-editor-blocks', 'omniatv-theme', OTV_DIR . '/languages' );
		// Releases carry all block.json files as one PHP array (tools/blocks_manifest.py).
		if ( is_readable( OTV_DIR . '/blocks/blocks-manifest.php' ) ) {
			wp_register_block_metadata_collection( OTV_DIR . '/blocks', OTV_DIR . '/blocks/blocks-manifest.php' );
		}
		foreach ( glob( OTV_DIR . '/blocks/*/block.json' ) as $file ) {
			$type = register_block_type( dirname( $file ) );
			// Files of a block served with the theme's version, not WordPress's: a changed file is fetched again after an update.
			if ( $type instanceof WP_Block_Type ) {
				foreach ( array( 'view_script_handles', 'script_handles' ) as $prop ) {
					foreach ( (array) $type->$prop as $handle ) {
						$script = wp_scripts()->query( $handle, 'registered' );
						if ( $script ) {
							$script->ver = OTV_VERSION;
						}
					}
				}
				foreach ( (array) $type->style_handles as $handle ) {
					$style = wp_styles()->query( $handle, 'registered' );
					if ( $style ) {
						$style->ver = OTV_VERSION;
					}
				}
			}
		}
	}
);

/* The theme's blocks have a section of their own in the inserter. */
add_filter(
	'block_categories_all',
	static fn( array $categories ): array => array_merge( array( array( 'slug' => 'omniatv', 'title' => 'OmniaTV' ) ), $categories )
);

add_action(
	'enqueue_block_editor_assets',
	static function () {
		wp_enqueue_script( 'omniatv-editor-schedule', OTV_URI . '/assets/js/editor-schedule.js', array( 'wp-hooks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-i18n' ), otv_asset_version( 'assets/js/editor-schedule.js' ), false );
		wp_set_script_translations( 'omniatv-editor-schedule', 'omniatv-theme', OTV_DIR . '/languages' );
	},
	1
);

/**
 * The editor script's block definitions: titles, icons and sidebar controls.
 * Built only for the block editor, not on every page view.
 */
add_action(
	'enqueue_block_editor_assets',
	static function () {
		$registry = WP_Block_Type_Registry::get_instance();
		$names    = array();
		$labels   = require OTV_DIR . '/inc/block-labels.php';
		foreach ( glob( OTV_DIR . '/blocks/*/block.json' ) as $file ) {
			$own  = (array) wp_json_file_decode( $file, array( 'associative' => true ) );
			$type = $registry->get_registered( (string) ( $own['name'] ?? '' ) );
			if ( ! $type ) {
				continue;
			}
			/*
			 * Only the block's own attributes (block.json). Plugins add theirs to
			 * every block, some only on admin pages: the block renderer (REST)
			 * then refuses them, and they are not settings of this block.
			 */
			$own                  = (array) ( $own['attributes'] ?? array() );
			$attributes           = array_intersect_key( (array) $type->attributes, $own );
			foreach ( $attributes as &$attribute ) {
				if ( isset( $attribute['label'] ) ) {
					$attribute['label'] = $labels[ $attribute['label'] ] ?? $attribute['label'];
				}
				foreach ( (array) ( $attribute['labels'] ?? array() ) as $value => $label ) {
					$attribute['labels'][ $value ] = $labels[ $label ] ?? $label;
				}
			}
			unset( $attribute );
			$names[ $type->name ] = array(
				'title'      => $type->title,
				'icon'       => $type->icon ? $type->icon : 'layout',
				'attributes' => $attributes,
				/* Sent to the preview: its own and those of the block supports. */
				'preview'    => array_merge( array_keys( $own ), array( 'className', 'style', 'textColor', 'backgroundColor', 'borderColor', 'gradient', 'fontSize', 'fontFamily', 'align', 'anchor' ) ),
			);
		}
		// Each piece of the article lists under its own name and icon.
		if ( isset( $names['omniatv/list-part'] ) ) {
			foreach ( array(
				'stamp'   => array( __( 'List row: date and time', 'omniatv-theme' ), 'calendar-alt' ),
				'tags'    => array( __( 'List row: tags', 'omniatv-theme' ), 'tag' ),
				'excerpt' => array( __( 'List row: excerpt', 'omniatv-theme' ), 'text' ),
				'reading' => array( __( 'List row: reading time', 'omniatv-theme' ), 'clock' ),
				'filters' => array( __( 'List filters', 'omniatv-theme' ), 'filter' ),
				'aside'   => array( __( 'List side boxes', 'omniatv-theme' ), 'align-pull-right' ),
				'topics'  => array( __( 'Topics page', 'omniatv-theme' ), 'index-card' ),
			) as $part => $variation ) {
				$names['omniatv/list-part']['variations'][] = array( 'name' => $part, 'title' => $variation[0], 'icon' => $variation[1] );
			}
		}
		wp_localize_script( 'omniatv-editor-blocks', 'otvBlocks', apply_filters( 'otv_block_editor_defs', $names ) );
	},
	1
);

/**
 * In an editor, a block of the theme with nothing to show here says which block
 * it is, instead of the editor's "Block rendered as empty".
 */
add_filter(
	'render_block',
	static function ( $html, $block ) {
		$name = (string) ( $block['blockName'] ?? '' );
		if ( '' !== trim( (string) $html ) || ! str_starts_with( $name, 'omniatv/' ) || otv_previewed_block() !== $name ) {
			return $html;
		}
		// The small pieces inside a list's rows are often empty: a message in every row would hide the list.
		if ( 'omniatv/list-part' === $name ) {
			return '<span></span>';
		}
		$type = WP_Block_Type_Registry::get_instance()->get_registered( $name );
		return sprintf(
			'<p style="margin:0;padding:10px 14px;border:1px dashed currentColor;border-radius:12px;opacity:.6;font-size:13px;line-height:1.5">%s</p>',
			/* translators: %s: block name */
			esc_html( sprintf( __( '%s: nothing to show here yet.', 'omniatv-theme' ), $type ? $type->title : $name ) )
		);
	},
	20,
	2
);

/**
 * Play icon on featured images of video posts (cards, query loops).
 */
add_filter(
	'render_block_core/post-featured-image',
	static function ( $html, $block, $instance ) {
		if ( '' === $html ) {
			return $html;
		}
		$post_id = otv_context_post_id( $instance );
		if ( ! $post_id || is_singular() && get_queried_object_id() === $post_id && empty( $instance->context['queryId'] ) ) {
			return $html;
		}
		if ( ! otv_is_video_post( $post_id ) ) {
			return $html;
		}
		$html = preg_replace( '/class="wp-block-post-featured-image/', 'class="wp-block-post-featured-image otv-has-video', $html, 1 );
		return preg_replace( '/<\/figure>\s*$/', '<span class="otv-play-ico" aria-hidden="true"></span></figure>', $html, 1 );
	},
	10,
	3
);

/**
 * Thumbnails in post lists show the whole picture (contain) inside the box set
 * by the block; any space left over is filled with an enlarged, blurred copy.
 * The block only marks its image. The copy is made once core has settled the
 * image's loading and sizes attributes, so both ask for the same file (one
 * request) and lazy loading still applies.
 */
add_filter(
	'render_block_data',
	static function ( $block ) {
		// The "thumbnail" size is hard cropped: use one that keeps the whole picture.
		if ( 'core/post-featured-image' === $block['blockName'] && 'thumbnail' === ( $block['attrs']['sizeSlug'] ?? '' ) && ! empty( $block['attrs']['aspectRatio'] ) ) {
			$block['attrs']['sizeSlug'] = 'medium';
		}
		return $block;
	}
);
add_filter(
	'render_block_core/post-featured-image',
	static function ( $html, $block, $instance ) {
		// Only blocks with a box of their own, and not the viewed post's own image.
		if ( empty( $block['attrs']['aspectRatio'] ) && empty( $block['attrs']['height'] ) ) {
			return $html;
		}
		if ( is_singular() && get_queried_object_id() === otv_context_post_id( $instance ) ) {
			return $html;
		}
		$html = preg_replace( '/(<img\b[^>]*?\sclass="[^"]*)"/', '$1 otv-thumb__img"', $html, 1, $found );
		return $found ? preg_replace( '/class="wp-block-post-featured-image/', 'class="wp-block-post-featured-image otv-thumb', $html, 1 ) : $html;
	},
	10,
	3
);
add_filter(
	'wp_content_img_tag',
	static function ( $img ) {
		if ( ! str_contains( $img, ' otv-thumb__img"' ) ) {
			return $img;
		}
		// Dropping the marker keeps a second pass (post content, then template) from copying again.
		$img = str_replace( ' otv-thumb__img"', '"', $img );
		return $img . otv_thumb_copy( $img );
	}
);

/**
 * Cards in the theme's lists and grids are far narrower than the screen, which
 * is what core's "sizes" assumes: say how wide each picture is shown, so that
 * the browser takes a small file. The block sets the layout, not the picture,
 * hence on the list as a whole.
 */
add_filter(
	'render_block_core/post-template',
	static function ( $html, $block ) {
		$class = ' ' . ( $block['attrs']['className'] ?? '' ) . ' ';
		if ( str_contains( $class, ' otv-list ' ) ) {
			$sizes = '(max-width: 767px) 92px, 173px';
		} elseif ( str_contains( $class, ' is-style-cards ' ) && preg_match( '/ otv-cols-([234]) /', $class, $m ) ) {
			$sizes = '(max-width: 599px) 100vw, (max-width: 1140px) 50vw, ' . array( 2 => 600, 3 => 400, 4 => 300 )[ $m[1] ] . 'px';
		} else {
			return $html;
		}
		$tags = new WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag( 'img' ) ) {
			if ( null !== $tags->get_attribute( 'srcset' ) ) {
				$tags->set_attribute( 'sizes', $sizes );
			}
		}
		return $tags->get_updated_html();
	},
	10,
	2
);

/**
 * The copy of an image that fills its box behind it. It keeps the sources and
 * loading attributes, so both ask for the same file.
 */
function otv_thumb_copy( string $img ): string {
	// Without width and height, core does not count the copy as a page image.
	$copy = preg_replace( '/\s(?:class|alt|title|id|width|height|fetchpriority)="[^"]*"/', '', $img );
	return '<img class="otv-thumb__bg" alt="" aria-hidden="true"' . substr( $copy, 4 );
}

/**
 * Replace what a heading holds. A callback, so that "$1" or a backslash in a
 * search term or term name is text, not a reference.
 */
function otv_heading_content( string $html, string $inner ): string {
	return (string) preg_replace_callback( '~(<h[1-6][^>]*>).*?(</h[1-6]>)~s', static fn( $m ) => $m[1] . $inner . $m[2], $html, 1 );
}

/*
 * Archive titles in the Newspaper style:
 * - topic (tag) archives: tag icon, light "Topic:" prefix, bold name;
 * - search: "Search: <terms>", plus the page number.
 */
add_filter(
	'render_block_core/query-title',
	static function ( $html, $block ) {
		$class = (string) ( $block['attrs']['className'] ?? '' );
		if ( str_contains( $class, 'otv-topic-title' ) && ( is_tag() || is_category() || is_tax() ) ) {
			$inner = otv_icon( 'tag', 'otv-topic-title__icon' )
				. '<span class="otv-topic-title__prefix">' . esc_html( is_tag() ? __( 'Topic:', 'omniatv-theme' ) : __( 'Category:', 'omniatv-theme' ) ) . '</span> '
				. '<strong>' . esc_html( single_term_title( '', false ) ) . '</strong>';
			return otv_heading_content( $html, $inner );
		}
		if ( str_contains( $class, 'otv-search-title' ) && is_search() ) {
			$paged = max( 1, (int) get_query_var( 'paged' ) );
			$inner = '<span class="otv-search-title__prefix">' . esc_html__( 'Search:', 'omniatv-theme' ) . '</span> '
				. esc_html( get_search_query() )
				/* translators: %d: page number. */
				. ' <span class="otv-search-title__page">– ' . esc_html( sprintf( __( 'Page %d', 'omniatv-theme' ), $paged ) ) . '</span>';
			return otv_heading_content( $html, $inner );
		}
		return $html;
	},
	10,
	2
);

/**
 * Social links: a relative link (such as /feed/) is a link on this site. The
 * block itself would turn it into https:///feed/.
 */
add_filter(
	'render_block_core/social-link',
	static function ( $html, $block ) {
		$url = (string) ( $block['attrs']['url'] ?? '' );
		if ( ! str_starts_with( $url, '/' ) || str_starts_with( $url, '//' ) ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		if ( $p->next_tag( 'a' ) ) {
			$p->set_attribute( 'href', esc_url_raw( home_url( $url ) ) ); // set_attribute() escapes.
		}
		return $p->get_updated_html();
	},
	10,
	2
);
