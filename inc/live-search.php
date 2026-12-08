<?php
/**
 * Live results under the header search box (a search block with the class
 * `otv-header-search`). The box stays a normal search form: the script and
 * styles load when it first gets focus, and ask a small REST route for the
 * best matches. `add_filter( 'otv_live_search', '__return_false' )` turns it
 * off.
 *
 * With ElasticPress the route is answered by Elasticsearch like any search;
 * without it, only titles are searched, which stays quick on large sites.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

const OTV_LIVE_SEARCH_MIN = 3;

/**
 * Whether ElasticPress answers search queries.
 */
function otv_search_uses_elasticpress(): bool {
	if ( ! class_exists( '\ElasticPress\Features' ) ) {
		return false;
	}
	$feature = \ElasticPress\Features::factory()->get_registered_feature( 'search' );
	return $feature && $feature->is_active();
}

/**
 * Mark the header search form for the script.
 */
add_filter(
	'render_block_core/search',
	static function ( $html, $block ) {
		$classes = preg_split( '/\s+/', (string) ( $block['attrs']['className'] ?? '' ) );
		if ( ! in_array( 'otv-header-search', $classes, true ) || ! apply_filters( 'otv_live_search', true ) ) {
			return $html;
		}
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( ! $tags->next_tag( 'form' ) ) {
			return $html;
		}
		$tags->set_attribute(
			'data-otv-live',
			wp_json_encode(
				array(
					'url'     => rest_url( 'otv/v1/search' ),
					'js'      => OTV_URI . '/assets/js/live-search.js?ver=' . otv_asset_version( 'assets/js/live-search.js' ),
					'css'     => OTV_URI . '/assets/css/live-search.css?ver=' . otv_asset_version( 'assets/css/live-search.css' ),
					'min'     => OTV_LIVE_SEARCH_MIN,
					'label'   => __( 'Suggestions', 'omniatv-theme' ),
					'loading' => __( 'Searching…', 'omniatv-theme' ),
					'none'    => __( 'No results', 'omniatv-theme' ),
					/* translators: %d: number of suggestions. */
					'count'   => __( 'Suggestions: %d', 'omniatv-theme' ),
					'all'     => __( 'All results', 'omniatv-theme' ),
				)
			)
		);
		// Without JavaScript the icon button cannot open the field: show it
		// (core hides it with !important).
		$field = '.otv-header-search.wp-block-search__searchfield-hidden .wp-block-search__inside-wrapper .wp-block-search__input';
		return $tags->get_updated_html()
			. '<noscript><style>' . $field . '{width:9em!important;padding:6px 8px!important;border:1px solid #949494!important;flex-basis:auto}</style></noscript>';
	},
	10,
	2
);

/**
 * The few fields a suggestion shows.
 *
 * @param WP_Post $post Post.
 * @return array{t:string,u:string,i:string,c:string,d:string}
 */
function otv_live_search_item( WP_Post $post ): array {
	$plain    = static fn( string $text ): string => html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$category = otv_get_primary_category( $post->ID );
	return array(
		't' => $plain( get_the_title( $post ) ),
		'u' => (string) get_permalink( $post ),
		'i' => (string) get_the_post_thumbnail_url( $post, 'thumbnail' ),
		'c' => $category ? $plain( $category->name ) : '',
		'd' => (string) get_the_date( '', $post ),
	);
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'otv/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // Published posts only.
				'args'                => array(
					'q' => array(
						'type'              => 'string',
						'required'          => true,
						'maxLength'         => 100,
						'sanitize_callback' => 'sanitize_text_field',
						// A custom sanitizer turns the schema checks off unless asked.
						'validate_callback' => 'rest_validate_request_arg',
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					$term  = trim( (string) $request['q'] );
					$items = array();
					if ( mb_strlen( $term ) >= OTV_LIVE_SEARCH_MIN ) {
						$args = array(
							's'                   => $term,
							'post_type'           => 'post',
							'post_status'         => 'publish',
							'has_password'        => false,
							'posts_per_page'      => 6,
							'no_found_rows'       => true,
							'ignore_sticky_posts' => true,
							'otv_prefix'          => true,
						);
						if ( ! otv_search_uses_elasticpress() ) {
							$args['search_columns'] = array( 'post_title' );
						}
						$query = new WP_Query( apply_filters( 'otv_live_search_args', $args ) );
						update_post_thumbnail_cache( $query );
						$items = array_map( 'otv_live_search_item', $query->posts );
					}
					$response = new WP_REST_Response( $items );
					$response->header( 'Cache-Control', 'public, max-age=60' );
					return $response;
				},
			)
		);
	}
);

/*
 * ElasticPress matches whole (stemmed) words, so a half-typed word finds
 * nothing. Also match titles whose words start with what was typed, both for
 * the suggestions and on the results page they link to.
 */
add_action(
	'pre_get_posts',
	static function ( WP_Query $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_search() && apply_filters( 'otv_live_search', true ) ) {
			$query->set( 'otv_prefix', true );
		}
	}
);

add_filter(
	'ep_post_formatted_args_query',
	static function ( $es_query, $args, $text ) {
		if ( empty( $args['otv_prefix'] ) ) {
			return $es_query;
		}
		return array(
			'bool' => array(
				'should' => array(
					$es_query,
					array(
						'match_bool_prefix' => array(
							'post_title' => array(
								'query'    => $text,
								'operator' => 'and',
							),
						),
					),
				),
			),
		);
	},
	110, // After ElasticPress's own adjustments of its query.
	3
);
