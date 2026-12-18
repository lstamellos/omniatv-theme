<?php
/**
 * A sortable "Views" column in the admin post list, with the page views of each
 * article as Matomo counted them.
 *
 * Off until Appearance → Theme settings has Matomo's database and site id
 * (options otv_views_db, otv_views_prefix, otv_views_site_id; each site of a
 * network has its own). Matomo's raw log tables are read, so its database must
 * be on the same server and the WordPress database user must be allowed to
 * SELECT from it. Nothing is written to Matomo and nothing is added to the
 * public pages. Numbers are cached: 15 minutes for posts of the last 30 days,
 * 6 hours for older ones.
 *
 * Articles are matched by addresses of the form /<post id>/…, so the permalink
 * structure has to start with %post_id%.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** A database or table name: nothing that could leave its backticks. */
function otv_views_identifier( $name ): string {
	return (string) preg_replace( '/[^A-Za-z0-9_$-]/', '', (string) $name );
}

/**
 * Where Matomo is, null while the feature is off.
 *
 * @return array{db:string,prefix:string,site:int}|null
 */
function otv_views_config(): ?array {
	$config = array(
		'db'     => otv_views_identifier( get_option( 'otv_views_db', '' ) ),
		'prefix' => otv_views_identifier( get_option( 'otv_views_prefix', 'matomo_' ) ),
		'site'   => absint( get_option( 'otv_views_site_id', 0 ) ),
	);
	return $config['db'] && $config['site'] && str_starts_with( (string) get_option( 'permalink_structure' ), '/%post_id%' ) ? $config : null;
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

	$config = otv_views_config();
	if ( ! $config ) {
		return '';
	}
	$db     = $config['db'];
	$prefix = $config['prefix'];
	$site   = $config['site'];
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
	$config = otv_views_config();
	$db     = $config['db'];
	$pre    = $config['prefix'];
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

	$config = otv_views_config();
	if ( ! $config ) {
		return null;
	}
	$key = 'otv_views_' . substr( md5( implode( '|', $config ) ), 0, 6 ) . '_';

	if ( ! array_key_exists( $post->ID, $seen ) ) {
		$listed  = isset( $GLOBALS['wp_query']->posts ) ? (array) $GLOBALS['wp_query']->posts : array();
		$missing = array();
		foreach ( array_merge( array( $post ), $listed ) as $item ) {
			$item = get_post( $item );
			if ( ! $item || 'publish' !== $item->post_status || array_key_exists( $item->ID, $seen ) ) {
				continue;
			}
			$cached = get_transient( $key . $item->ID );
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
					set_transient( $key . $id, $views[ $id ], $recent ? 15 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS );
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
		if ( ! otv_views_config() ) {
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
		if ( otv_views_config() ) {
			$columns['otv_views'] = array( 'otv_views', true );
		}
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

/* Settings: their own section on Appearance → Theme settings. */
add_action(
	'admin_init',
	static function () {
		$fields = array(
			'otv_views_db'      => array( 'string', 'otv_views_identifier', '' ),
			'otv_views_prefix'  => array( 'string', 'otv_views_identifier', 'matomo_' ),
			'otv_views_site_id' => array( 'integer', 'absint', 0 ),
		);
		foreach ( $fields as $name => $field ) {
			register_setting(
				'otv_settings',
				$name,
				array(
					'type'              => $field[0],
					'sanitize_callback' => $field[1],
					'default'           => $field[2],
				)
			);
		}
	}
);

/** Table rows of the settings screen. */
function otv_views_settings_rows(): void {
	?>
	<tr>
		<th scope="row"><label for="otv-views-db"><?php esc_html_e( 'Post views: Matomo database', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-views-db" type="text" name="otv_views_db" class="regular-text" placeholder="matomo" value="<?php echo esc_attr( (string) get_option( 'otv_views_db', '' ) ); ?>">
			<p class="description"><?php esc_html_e( 'Adds a sortable “Views” column to the list of posts. Matomo’s database has to be on the same server and readable by the WordPress database user, and permalinks have to start with %post_id%. Empty: no column.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-views-prefix"><?php esc_html_e( 'Matomo table prefix', 'omniatv-theme' ); ?></label></th>
		<td><input id="otv-views-prefix" type="text" name="otv_views_prefix" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'otv_views_prefix', 'matomo_' ) ); ?>"></td>
	</tr>
	<tr>
		<th scope="row"><label for="otv-views-site"><?php esc_html_e( 'Matomo site ID', 'omniatv-theme' ); ?></label></th>
		<td>
			<input id="otv-views-site" type="number" min="0" name="otv_views_site_id" class="small-text" value="<?php echo esc_attr( (string) absint( get_option( 'otv_views_site_id', 0 ) ) ); ?>">
			<p class="description"><?php esc_html_e( 'The ID of this website in Matomo. 0: no column.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
