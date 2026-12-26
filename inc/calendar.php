<?php
/**
 * The archive calendar: which days have articles, and the calendar itself.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/* The days of a month with published articles. */
function otv_calendar_days( int $year, int $month ): array {
	global $wpdb;
	$key  = 'days:' . $year . '-' . $month . ':' . wp_cache_get_last_changed( 'posts' );
	$days = wp_cache_get( $key, 'otv_calendar' );
	if ( ! is_array( $days ) ) {
		$from = sprintf( '%04d-%02d-01 00:00:00', $year, $month );
		$to   = 12 === $month ? sprintf( '%04d-01-01 00:00:00', $year + 1 ) : sprintf( '%04d-%02d-01 00:00:00', $year, $month + 1 );
		$days = array_map(
			'intval',
			$wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT DISTINCT DAYOFMONTH(post_date) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_date >= %s AND post_date < %s",
					$from,
					$to
				)
			)
		);
		sort( $days );
		wp_cache_set( $key, $days, 'otv_calendar', HOUR_IN_SECONDS );
	}
	return $days;
}

/* Dates of the oldest and the newest article, as array( year, month ) each. */
function otv_calendar_range(): array {
	$range = array();
	foreach ( array( 'ASC', 'DESC' ) as $order ) {
		$posts   = get_posts( array( 'numberposts' => 1, 'orderby' => 'date', 'order' => $order, 'suppress_filters' => false ) );
		$date    = $posts ? $posts[0]->post_date : current_time( 'mysql' );
		$range[] = array( (int) substr( $date, 0, 4 ), (int) substr( $date, 5, 2 ) );
	}
	return $range;
}

/* The month the calendar opens on: that of the date being read, else the newest. */
function otv_calendar_current( array $last ): array {
	if ( is_date() ) {
		$year  = (int) get_query_var( 'year' );
		$month = (int) get_query_var( 'monthnum' );
		$m     = (string) get_query_var( 'm' );
		if ( ! $year && strlen( $m ) >= 4 ) {
			$year  = (int) substr( $m, 0, 4 );
			$month = (int) substr( $m, 4, 2 );
		}
		if ( $year ) {
			return array( $year, $month ? $month : ( $year === $last[0] ? $last[1] : 12 ) );
		}
	}
	return $last;
}

function otv_calendar( string $attributes ): string {
	global $wp_locale;
	list( $first, $last )  = otv_calendar_range();
	list( $year, $month )  = otv_calendar_current( $last );
	$start                 = (int) get_option( 'start_of_week', 1 );
	$days                  = array_flip( otv_calendar_days( $year, $month ) );
	$stamp                 = gmmktime( 12, 0, 0, $month, 1, $year );
	$blank                 = ( (int) gmdate( 'w', $stamp ) - $start + 7 ) % 7;
	$chosen                = is_day() && (int) get_query_var( 'year' ) === $year && (int) get_query_var( 'monthnum' ) === $month ? (int) get_query_var( 'day' ) : 0;

	$months = '';
	for ( $i = 1; $i <= 12; $i++ ) {
		$months .= '<option value="' . $i . '"' . selected( $i, $month, false ) . '>' . esc_html( $wp_locale->get_month( $i ) ) . '</option>';
	}
	$years = '';
	for ( $i = $last[0]; $i >= $first[0]; $i-- ) {
		$years .= '<option value="' . $i . '"' . selected( $i, $year, false ) . '>' . $i . '</option>';
	}

	$step = static function ( int $by, string $class, string $label, string $sign ) use ( $year, $month, $first, $last ): string {
		$y = $year + ( 12 === $month && $by > 0 ? 1 : ( 1 === $month && $by < 0 ? -1 : 0 ) );
		$m = ( $month - 1 + $by + 12 ) % 12 + 1;
		$n = $y * 12 + $m;
		$off = $n < $first[0] * 12 + $first[1] || $n > $last[0] * 12 + $last[1];
		return '<a class="otv-cal__step ' . $class . '"' . ( $off ? ' aria-disabled="true"' : ' href="' . esc_url( get_month_link( $y, $m ) ) . '"' ) . ' aria-label="' . esc_attr( $label ) . '">' . $sign . '</a>';
	};

	$head = '';
	for ( $i = 0; $i < 7; $i++ ) {
		$name  = $wp_locale->get_weekday( ( $start + $i ) % 7 );
		$head .= '<th scope="col" abbr="' . esc_attr( $name ) . '">' . esc_html( $wp_locale->get_weekday_abbrev( $name ) ) . '</th>';
	}
	$cells = str_repeat( '<td></td>', $blank );
	$count = (int) gmdate( 't', $stamp );
	for ( $day = 1; $day <= $count; $day++ ) {
		$cells .= '<td>' . ( isset( $days[ $day ] )
			? '<a href="' . esc_url( get_day_link( $year, $month, $day ) ) . '"' . ( $chosen === $day ? ' aria-current="date"' : '' ) . '>' . $day . '</a>'
			: '<span>' . $day . '</span>' ) . '</td>';
		if ( 0 === ( $blank + $day ) % 7 && $day < $count ) {
			$cells .= '</tr><tr>';
		}
	}
	$cells .= str_repeat( '<td></td>', ( 7 - ( $blank + $count ) % 7 ) % 7 );

	$data = array(
		'api'    => rest_url( 'otv/v1/calendar' ),
		'month'  => str_replace( array( '9999', '88' ), array( '%y', '%m' ), get_month_link( 9999, 88 ) ),
		'day'    => str_replace( array( '9999', '88', '77' ), array( '%y', '%m', '%d' ), get_day_link( 9999, 88, 77 ) ),
		'start'  => $start,
		'first'  => $first[0] * 12 + $first[1],
		'last'   => $last[0] * 12 + $last[1],
		'chosen' => $chosen ? sprintf( '%d-%d-%d', $year, $month, $chosen ) : '',
	);

	$id = wp_unique_id( 'otv-cal-' );
	return '<section ' . $attributes . ' data-cal="' . esc_attr( wp_json_encode( $data ) ) . '">'
		. '<h2 class="otv-cal__title"><button type="button" class="otv-cal__toggle" aria-expanded="false" aria-controls="' . $id . '">' . esc_html__( 'Archive calendar', 'omniatv-theme' ) . '</button></h2>'
		. '<div class="otv-cal__body" id="' . $id . '"><div class="otv-cal__nav">'
		. $step( -1, 'is-prev', __( 'Previous month', 'omniatv-theme' ), '‹' )
		. '<select class="otv-cal__month" aria-label="' . esc_attr__( 'Month', 'omniatv-theme' ) . '">' . $months . '</select>'
		. '<select class="otv-cal__year" aria-label="' . esc_attr__( 'Year', 'omniatv-theme' ) . '">' . $years . '</select>'
		. $step( 1, 'is-next', __( 'Next month', 'omniatv-theme' ), '›' )
		. '</div><table class="otv-cal__grid"><thead><tr>' . $head . '</tr></thead><tbody aria-live="polite"><tr>' . $cells . '</tr></tbody></table>'
		. '<p class="otv-cal__all"><a href="' . esc_url( get_month_link( $year, $month ) ) . '">' . esc_html__( 'All articles of the month', 'omniatv-theme' ) . '</a></p>'
		. '</div></section>';
}

/* Another month of the calendar, without loading a page. */
add_action(
	'rest_api_init',
	static function () {
		// The second name is the old one, still asked for by pages kept in a cache.
		foreach ( array( 'otv/v1', 'omniatv/v1' ) as $namespace ) {
			register_rest_route(
				$namespace,
				'/calendar/(?P<year>\d{4})/(?P<month>\d{1,2})',
				array(
					'methods'             => 'GET',
					'permission_callback' => '__return_true',
					'callback'            => static function ( $request ) {
						$month = (int) $request['month'];
						if ( $month < 1 || $month > 12 ) {
							return new WP_Error( 'otv_month', 'Bad month', array( 'status' => 400 ) );
						}
						$response = rest_ensure_response( array( 'days' => otv_calendar_days( (int) $request['year'], $month ) ) );
						$response->header( 'Cache-Control', 'public, max-age=300' );
						return $response;
					},
				)
			);
		}
	}
);

/* A day, month or year reads like the other lists of the new design. */
add_filter(
	'date_template_hierarchy',
	static function ( $templates ) {
		if ( otv_is_tiles() ) {
			array_unshift( $templates, 'tiles-blog.php' );
		}
		return $templates;
	}
);
