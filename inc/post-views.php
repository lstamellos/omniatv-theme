<?php
/**
 * Sortable "Views" column in wp-admin → Posts, with the page views of each
 * article as Matomo counted them. Off until the Matomo site id is set in
 * Appearance → Theme settings (options otv_matomo_site_id, otv_matomo_db,
 * otv_matomo_prefix; each site of a network has its own).
 *
 * Reads Matomo's raw log tables on the same database server (the WordPress
 * database user needs SELECT on them). Nothing is written to Matomo and
 * nothing is added to the public pages. Numbers are cached: 15 minutes for
 * posts of the last 30 days, 6 hours for older ones.
 *
 * Articles are matched by the numeric id that starts their path
 * (/<id>/<slug>/), so the permalink structure must put the post id first.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Matomo's site id for the current WordPress site, 0 when views are off.
 */
function otv_views_site_id(): int {
	return max( 0, (int) apply_filters( 'otv_views_matomo_site_id', get_option( 'otv_matomo_site_id', 0 ) ) );
}

/**
 * Matomo database and table prefix, as set in the theme settings.
 *
 * @return array{0:string,1:string} Database (the WordPress one when empty), prefix.
 */
function otv_views_tables(): array {
	$db     = preg_replace( '/[^A-Za-z0-9_$]/', '', (string) get_option( 'otv_matomo_db', '' ) );
	$prefix = preg_replace( '/[^A-Za-z0-9_$]/', '', (string) get_option( 'otv_matomo_prefix', 'matomo_' ) );
	return array( '' !== $db ? $db : DB_NAME, '' !== $prefix ? $prefix : 'matomo_' );
}

/**
 * SQL that counts Matomo's page views by post id (columns post_id, views).
 *
 * Article addresses are /<post id>/<slug>/, so they are matched by the id:
 * views under an older slug or with tracking parameters count too.
 *
 * @param string[] $post_ids Count only these posts; all of them when empty.
 * @param int      $since    Skip views before this time (Unix).
 * @return string '' when this site is not tracked.
 */
function otv_views_sql( array $post_ids = array(), int $since = 0 ): string {
	global $wpdb;

	$site = otv_views_site_id();
	if ( ! $site ) {
		return '';
	}
	list( $db, $prefix ) = otv_views_tables();
	/* Matomo stores addresses without the scheme and "www.". */
	$home = (string) preg_replace( '~^https?://(www\.)?~', '', home_url( '/' ) );

	$likes = array();
	foreach ( $post_ids ? $post_ids : array( '' ) as $id ) {
		$tail    = '' === $id ? '' : (int) $id . '/';
		$likes[] = $wpdb->prepare( 'a.name LIKE %s', $wpdb->esc_like( $home . $tail ) . '%' );
	}

	/* Events share the page's address, so they are left out. */
	return $wpdb->prepare(
		"SELECT CAST(SUBSTRING_INDEX(SUBSTRING(a.name, %d), '/', 1) AS UNSIGNED) AS post_id, COUNT(*) AS views
		FROM `{$db}`.`{$prefix}log_action` a
		JOIN `{$db}`.`{$prefix}log_link_visit_action` l ON l.idaction_url = a.idaction
		WHERE a.type = 1 AND l.idsite = %d AND l.server_time >= %s AND l.idaction_event_category IS NULL", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		mb_strlen( $home ) + 1,
		$site,
		gmdate( 'Y-m-d H:i:s', $since )
	) . ' AND (' . implode( ' OR ', $likes ) . ') GROUP BY post_id';
}

/**
 * Page views of published posts, asked from Matomo in one query.
 *
 * @param WP_Post[] $posts Published posts.
 * @return array<int,int>|null Views by post id (0 included), null when Matomo cannot be read.
 */
function otv_views_query( array $posts ): ?array {
	global $wpdb;

	if ( ! $posts ) {
		return null;
	}
	$views = array();
	$since = time();
	foreach ( $posts as $post ) {
		$views[ $post->ID ] = 0;
		$since              = min( $since, (int) get_post_timestamp( $post ) );
	}
	/* Nothing to count before the oldest listed post was published, which keeps the scan short for recent posts. */
	$sql = otv_views_sql( array_keys( $views ), max( 0, $since - DAY_IN_SECONDS ) );
	if ( '' === $sql ) {
		return null;
	}

	$hide = $wpdb->suppress_errors();
	$rows = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
	$bad  = '' !== $wpdb->last_error;
	$wpdb->suppress_errors( $hide );
	if ( $bad ) {
		return null;
	}
	foreach ( (array) $rows as $row ) {
		if ( isset( $views[ (int) $row->post_id ] ) ) {
			$views[ (int) $row->post_id ] = (int) $row->views;
		}
	}
	return $views;
}

/**
 * Can Matomo's log tables be read with the current settings?
 */
function otv_views_readable(): bool {
	global $wpdb;

	list( $db, $prefix ) = otv_views_tables();
	$hide = $wpdb->suppress_errors();
	$wpdb->query( "SELECT 1 FROM `{$db}`.`{$prefix}log_action` LIMIT 1" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$ok = '' === $wpdb->last_error;
	$wpdb->suppress_errors( $hide );
	return $ok;
}

/**
 * Order a post query by views: the totals of all posts are joined to it.
 * Posts with no views (drafts too) count as 0; equal ones keep newest first.
 *
 * @param array  $clauses Query clauses.
 * @param string $order   ASC or DESC.
 */
function otv_views_order( array $clauses, string $order ): array {
	global $wpdb;

	$sql = otv_views_sql();
	if ( '' === $sql ) {
		return $clauses;
	}
	/* Without access to Matomo the join would empty the list: leave the order as it is. */
	$hide = $wpdb->suppress_errors();
	list( $db, $pre ) = otv_views_tables();
	$wpdb->query( "SELECT 1 FROM `{$db}`.`{$pre}log_action` a, `{$db}`.`{$pre}log_link_visit_action` l LIMIT 0" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$bad = '' !== $wpdb->last_error;
	$wpdb->suppress_errors( $hide );
	if ( $bad ) {
		return $clauses;
	}
	$order              = 'ASC' === strtoupper( $order ) ? 'ASC' : 'DESC';
	$clauses['join']   .= " LEFT JOIN ($sql) otv_v ON otv_v.post_id = {$wpdb->posts}.ID";
	$clauses['orderby'] = "COALESCE(otv_v.views, 0) $order, {$wpdb->posts}.post_date DESC";
	return $clauses;
}

/**
 * Views of one post. The first call asks for every post of the list on screen.
 *
 * @param WP_Post $post Published post.
 * @return int|null Null when unknown.
 */
function otv_views_of( WP_Post $post ): ?int {
	static $seen = array();

	if ( ! array_key_exists( $post->ID, $seen ) ) {
		$listed  = isset( $GLOBALS['wp_query']->posts ) ? (array) $GLOBALS['wp_query']->posts : array();
		$missing = array();
		foreach ( array_merge( array( $post ), $listed ) as $item ) {
			$item = get_post( $item );
			if ( ! $item || 'publish' !== $item->post_status || array_key_exists( $item->ID, $seen ) ) {
				continue;
			}
			$cached = get_transient( 'otv_views_' . $item->ID );
			if ( false === $cached ) {
				$missing[ $item->ID ] = $item;
			} else {
				$seen[ $item->ID ] = (int) $cached;
			}
		}
		if ( $missing ) {
			$views = otv_views_query( array_values( $missing ) );
			foreach ( $missing as $id => $item ) {
				$seen[ $id ] = null === $views ? null : $views[ $id ];
				if ( null !== $views ) {
					$recent = get_post_timestamp( $item ) > time() - 30 * DAY_IN_SECONDS;
					set_transient( 'otv_views_' . $id, $views[ $id ], $recent ? 15 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS );
				}
			}
		}
	}
	return $seen[ $post->ID ] ?? null;
}

/* The column, before the date. */
add_filter(
	'manage_post_posts_columns',
	static function ( $columns ) {
		if ( ! otv_views_site_id() ) {
			return $columns;
		}
		$title = __( 'Views', 'omniatv-theme' );
		$new   = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$new['otv_views'] = $title;
			}
			$new[ $key ] = $label;
		}
		$new['otv_views'] = $title;
		return $new;
	},
	20
);

add_action(
	'manage_post_posts_custom_column',
	static function ( $column, $post_id ) {
		if ( 'otv_views' !== $column ) {
			return;
		}
		$post  = get_post( $post_id );
		$views = $post && 'publish' === $post->post_status ? otv_views_of( $post ) : null;
		echo null === $views ? '—' : esc_html( number_format_i18n( $views ) );
	},
	10,
	2
);

/* Sorting by the column; the first click puts the most read on top. */
add_filter(
	'manage_edit-post_sortable_columns',
	static function ( $columns ) {
		if ( ! otv_views_site_id() ) {
			return $columns;
		}
		$columns['otv_views'] = array( 'otv_views', true );
		return $columns;
	}
);

add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( is_admin() && $query->is_main_query() && 'otv_views' === $query->get( 'orderby' ) ) {
			$query->set( 'ep_integrate', false ); /* ElasticPress could not join Matomo. */
		}
	},
	100
);

add_filter(
	'posts_clauses',
	static function ( $clauses, $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'otv_views' !== $query->get( 'orderby' ) || 'post' !== $query->get( 'post_type' ) ) {
			return $clauses;
		}
		return otv_views_order( $clauses, (string) $query->get( 'order' ) ?: 'DESC' );
	},
	100,
	2
);

add_action(
	'admin_head-edit.php',
	static function () {
		echo '<style>.fixed .column-otv_views{width:7em}</style>';
	}
);

/* A column that stays empty says why, instead of quietly showing dashes. */
add_action(
	'admin_notices',
	static function () {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-post' !== $screen->id || ! otv_views_site_id() || ! current_user_can( 'edit_theme_options' ) || otv_views_readable() ) {
			return;
		}
		list( $db, $prefix ) = otv_views_tables();
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			wp_kses(
				sprintf(
					/* translators: 1: database name, 2: table prefix, 3: link to the settings. */
					__( 'The Views column cannot read Matomo (database “%1$s”, table prefix “%2$s”). Check the %3$s.', 'omniatv-theme' ),
					esc_html( $db ),
					esc_html( $prefix ),
					'<a href="' . esc_url( admin_url( 'themes.php?page=otv-settings&tab=statistics' ) ) . '">' . esc_html__( 'theme settings', 'omniatv-theme' ) . '</a>'
				),
				array( 'a' => array( 'href' => array() ) )
			)
		);
	}
);
