<?php
/**
 * `wp otv latin-slugs`: converts the Greek slugs already in the database.
 *
 * Slugs are written straight to the tables, so the posts keep their dates and
 * nothing that follows an update (Telegram, forum, ActivityPub) runs. Every
 * change goes to a file, from which it can be undone.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Posts and terms with Greek slugs, and those whose address contains one. */
function otv_slug_plan(): array {
	global $wpdb;
	$posts = array();
	$terms = array();
	$types = otv_slug_post_types();
	$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_name, post_title, post_type, post_status, post_parent FROM $wpdb->posts WHERE post_type IN ($in) AND post_status NOT IN ('trash','auto-draft') AND post_name <> ''", $types ) ); // phpcs:ignore WordPress.DB
	$children = array();
	foreach ( $rows as $row ) {
		if ( otv_has_greek( $row->post_name ) ) {
			$posts[ (int) $row->ID ] = $row;
		}
		if ( $row->post_parent ) {
			$children[ (int) $row->post_parent ][] = $row;
		}
	}
	// Pages and attachments under a converted post change address with it.
	$moved = array();
	$queue = array_keys( $posts );
	while ( $queue ) {
		foreach ( $children[ array_pop( $queue ) ] ?? array() as $child ) {
			$id = (int) $child->ID;
			if ( ! isset( $posts[ $id ] ) && ! isset( $moved[ $id ] ) ) {
				$moved[ $id ] = $child;
				$queue[]      = $id;
			}
		}
	}

	$taxonomies = otv_slug_taxonomies();
	$in         = implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) );
	$rows       = $wpdb->get_results( $wpdb->prepare( "SELECT t.term_id, t.slug, t.name, tt.taxonomy, tt.parent FROM $wpdb->terms t JOIN $wpdb->term_taxonomy tt USING (term_id) WHERE tt.taxonomy IN ($in)", $taxonomies ) ); // phpcs:ignore WordPress.DB
	$children   = array();
	foreach ( $rows as $row ) {
		if ( otv_has_greek( $row->slug ) ) {
			$terms[ (int) $row->term_id ] = $row;
		}
		if ( $row->parent ) {
			$children[ (int) $row->parent ][] = $row;
		}
	}
	$moved_terms = array();
	$queue       = array_keys( $terms );
	while ( $queue ) {
		foreach ( $children[ array_pop( $queue ) ] ?? array() as $child ) {
			$id = (int) $child->term_id;
			if ( ! isset( $terms[ $id ] ) && ! isset( $moved_terms[ $id ] ) ) {
				$moved_terms[ $id ] = $child;
				$queue[]            = $id;
			}
		}
	}
	return array(
		'posts'       => $posts,
		'moved'       => $moved,
		'terms'       => $terms,
		'moved_terms' => $moved_terms,
	);
}

/** The public addresses of what the plan touches: key => URL. */
function otv_slug_addresses( array $plan ): array {
	$urls = array();
	foreach ( $plan['posts'] + $plan['moved'] as $id => $row ) {
		$public = 'publish' === $row->post_status
			|| ( 'attachment' === $row->post_type && 'inherit' === $row->post_status && in_array( get_post_status( $id ), array( 'publish', false ), true ) );
		if ( $public ) {
			$urls[ "post:$id" ] = (string) get_permalink( $id );
		}
	}
	foreach ( $plan['terms'] + $plan['moved_terms'] as $id => $row ) {
		$link = get_term_link( (int) $id, $row->taxonomy );
		if ( is_string( $link ) ) {
			$urls[ "term:$id" ] = $link;
		}
	}
	return $urls;
}

function otv_slug_write_post( int $id, string $slug ): void {
	global $wpdb;
	$wpdb->update( $wpdb->posts, array( 'post_name' => $slug ), array( 'ID' => $id ) );
	clean_post_cache( $id );
}

function otv_slug_write_term( int $id, string $taxonomy, string $slug ): void {
	global $wpdb;
	$wpdb->update( $wpdb->terms, array( 'slug' => $slug ), array( 'term_id' => $id ) );
	clean_term_cache( $id, $taxonomy );
}

/** Id of the group of the Redirection plugin the redirects go to. */
function otv_slug_redirect_group(): int {
	foreach ( (array) Red_Group::get_all_for_module( 1 ) as $group ) {
		$group = (array) ( is_object( $group ) && method_exists( $group, 'to_json' ) ? $group->to_json() : $group );
		if ( 'Latin slugs' === ( $group['name'] ?? '' ) ) {
			return (int) $group['id'];
		}
	}
	$group = Red_Group::create( 'Latin slugs', 1 );
	return $group ? (int) $group->get_id() : 0;
}

/**
 * Converts the Greek slugs of posts and terms to Latin ones.
 *
 * Without --apply or --rollback nothing is changed: the changes are listed.
 *
 * ## OPTIONS
 *
 * [--apply]
 * : Write the new slugs and add the redirects.
 *
 * [--log=<file>]
 * : Where the changes are written. Default: latin-slugs-<site>-<time>.csv here.
 *
 * [--rollback=<file>]
 * : Put back the slugs of a log file and delete its redirects.
 *
 * [--no-redirects]
 * : Apply even though the Redirection plugin is not active.
 *
 * ## EXAMPLES
 *
 *     wp otv latin-slugs --url=example.org
 *     wp otv latin-slugs --url=example.org --apply
 *
 * @param array $args       Unused.
 * @param array $assoc_args The options above.
 */
function otv_slug_command( $args, $assoc_args ): void {
	if ( ! empty( $assoc_args['rollback'] ) ) {
		otv_slug_rollback( (string) $assoc_args['rollback'] );
		return;
	}
	$apply     = ! empty( $assoc_args['apply'] );
	$redirects = class_exists( 'Red_Item' ) && class_exists( 'Red_Group' );
	if ( $apply && ! $redirects && \WP_CLI\Utils\get_flag_value( $assoc_args, 'redirects', true ) ) {
		WP_CLI::error( 'The Redirection plugin is not active. Activate it, or pass --no-redirects.' );
	}

	$plan = otv_slug_plan();
	WP_CLI::log( sprintf( '%d posts and %d terms have Greek slugs.', count( $plan['posts'] ), count( $plan['terms'] ) ) );

	if ( ! $apply ) {
		$list = array();
		foreach ( $plan['posts'] as $id => $row ) {
			$list[] = array( 'kind' => $row->post_type, 'id' => $id, 'old' => rawurldecode( $row->post_name ), 'new' => otv_latin_slug( $row->post_name, $row->post_title ) );
		}
		foreach ( $plan['terms'] as $id => $row ) {
			$list[] = array( 'kind' => $row->taxonomy, 'id' => $id, 'old' => rawurldecode( $row->slug ), 'new' => otv_latin_slug( $row->slug, $row->name ) );
		}
		if ( $list ) {
			\WP_CLI\Utils\format_items( 'csv', $list, array( 'kind', 'id', 'old', 'new' ) );
		}
		WP_CLI::success( 'Nothing was changed. Add --apply to convert (a final "-2" may be added where a slug is taken).' );
		return;
	}
	if ( ! $plan['posts'] && ! $plan['terms'] ) {
		WP_CLI::success( 'Nothing to convert.' );
		return;
	}

	$file = (string) ( $assoc_args['log'] ?? sprintf( 'latin-slugs-%d-%s.csv', get_current_blog_id(), gmdate( 'Ymd-His' ) ) );
	$log  = fopen( $file, 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! $log ) {
		WP_CLI::error( "Cannot create the log file $file." );
	}
	$write = static fn( array $row ) => fputcsv( $log, $row, ',', '"', '' );

	// All old addresses first: one converted parent changes its children's.
	$before = otv_slug_addresses( $plan );

	foreach ( $plan['posts'] as $id => $row ) {
		$slug = wp_unique_post_slug( otv_latin_slug( $row->post_name, $row->post_title ), $id, $row->post_status, $row->post_type, (int) $row->post_parent );
		if ( $slug === $row->post_name ) {
			continue;
		}
		$write( array( 'post', $id, $row->post_type, $row->post_name, $slug ) );
		otv_slug_write_post( $id, $slug );
		if ( 'publish' === $row->post_status ) {
			add_post_meta( $id, '_wp_old_slug', $row->post_name );
		}
	}
	foreach ( $plan['terms'] as $id => $row ) {
		$slug = wp_unique_term_slug( otv_latin_slug( $row->slug, $row->name ), (object) array( 'taxonomy' => $row->taxonomy, 'term_id' => $id, 'parent' => (int) $row->parent ) );
		if ( $slug === $row->slug ) {
			continue;
		}
		$write( array( 'term', $id, $row->taxonomy, $row->slug, $slug ) );
		otv_slug_write_term( $id, $row->taxonomy, $slug );
		add_term_meta( $id, OTV_OLD_SLUG_META, $row->slug );
		// WooCommerce variations name their attribute terms by slug.
		if ( str_starts_with( $row->taxonomy, 'pa_' ) ) {
			global $wpdb;
			$metas = $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->postmeta WHERE meta_key = %s AND meta_value = %s", 'attribute_' . $row->taxonomy, $row->slug ) );
			foreach ( $metas as $meta_id ) {
				$write( array( 'meta', (int) $meta_id, $row->taxonomy, $row->slug, $slug ) );
				$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $slug ), array( 'meta_id' => $meta_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			}
		}
	}

	$added = 0;
	if ( $redirects ) {
		$after = otv_slug_addresses( $plan );
		$group = otv_slug_redirect_group();
		foreach ( $before as $key => $old ) {
			$new  = $after[ $key ] ?? '';
			$path = (string) wp_parse_url( $old, PHP_URL_PATH );
			// An address with a query (?p=1) does not contain the slug.
			if ( '' === $new || $new === $old || strlen( $path ) < 2 ) {
				continue;
			}
			$item = Red_Item::create(
				array(
					'url'         => $path,
					'action_data' => array( 'url' => (string) wp_parse_url( $new, PHP_URL_PATH ) ),
					'action_type' => 'url',
					'action_code' => 301,
					'match_type'  => 'url',
					'match_data'  => array( 'source' => array( 'flag_trailing' => true, 'flag_case' => true ) ),
					'group_id'    => $group,
				)
			);
			if ( is_wp_error( $item ) ) {
				WP_CLI::warning( "No redirect for $key: " . $item->get_error_message() );
				continue;
			}
			$write( array( 'redirect', $item->get_id(), '', $old, $new ) );
			++$added;
		}
	}
	fclose( $log ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	flush_rewrite_rules( false );

	WP_CLI::success( "Done: $added redirects. Changes are in $file. Now rebuild what stores addresses (search index, SEO index, page caches)." );
}

/** Undoes what a log file lists. */
function otv_slug_rollback( string $file ): void {
	global $wpdb;
	$log = is_readable( $file ) ? fopen( $file, 'r' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! $log ) {
		WP_CLI::error( "Cannot read $file." );
	}
	$done = 0;
	while ( $row = fgetcsv( $log, null, ',', '"', '' ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
		list( $kind, $id, $type, $old, $new ) = array_pad( $row, 5, '' );
		$id = (int) $id;
		if ( 'post' === $kind && get_post_field( 'post_name', $id, 'raw' ) === $new ) {
			otv_slug_write_post( $id, $old );
			delete_post_meta( $id, '_wp_old_slug', $old );
		} elseif ( 'term' === $kind ) {
			$term = get_term( $id, $type );
			if ( ! $term instanceof WP_Term || $term->slug !== $new ) {
				continue;
			}
			otv_slug_write_term( $id, $type, $old );
			delete_term_meta( $id, OTV_OLD_SLUG_META, $old );
		} elseif ( 'meta' === $kind ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $old ), array( 'meta_id' => $id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		} elseif ( 'redirect' === $kind && class_exists( 'Red_Item' ) ) {
			$item = Red_Item::get_by_id( $id );
			if ( $item ) {
				$item->delete();
			}
		} else {
			continue;
		}
		++$done;
	}
	fclose( $log ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	flush_rewrite_rules( false );
	WP_CLI::success( "Undone: $done changes." );
}

WP_CLI::add_command( 'otv latin-slugs', 'otv_slug_command' );
