<?php
/**
 * One-time changes to what a site has saved, after an update of the theme.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/*
 * The theme had two designs, with "header" and "footer" parts for the old one
 * and "header-tiles" and "footer-tiles" for the new. The new ones are now the
 * "header" and "footer". A header or footer of the old design saved in the site
 * editor would take their place, so it is set aside under another name
 * ("header-classic"), still there in the site editor. One saved for the new
 * design under its former name gets the new name. Runs once per site.
 */
add_action(
	'init',
	static function () {
		if ( get_option( 'otv_one_design' ) ) {
			return;
		}
		global $wpdb;
		$parts = get_posts(
			array(
				'post_type'        => 'wp_template_part',
				'post_status'      => array( 'publish', 'draft', 'auto-draft' ),
				'post_name__in'    => array( 'header', 'footer', 'header-tiles', 'footer-tiles' ),
				'numberposts'      => -1,
				'suppress_filters' => true,
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => get_stylesheet() ),
				),
			)
		);
		// Old ones first: they free the names.
		usort( $parts, static fn( $a, $b ) => strlen( $a->post_name ) <=> strlen( $b->post_name ) );
		foreach ( $parts as $part ) {
			$area = strtok( $part->post_name, '-' );
			$new  = str_contains( $part->post_content, 'header' === $area ? 'otv-header--tiles' : 'otv-tfooter' );
			$old  = str_contains( $part->post_content, 'header' === $area ? 'otv-header' : 'otv-footer' ) && ! $new;
			if ( $part->post_name === $area && $old ) {
				$name = $area . '-classic';
			} elseif ( $part->post_name !== $area ) {
				$name = $area;
			} else {
				continue;
			}
			// Only the name changes: saving the post would filter its markup, with nobody logged in.
			$wpdb->update( $wpdb->posts, array( 'post_name' => $name ), array( 'ID' => $part->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( $part->ID );
		}
		update_option( 'otv_one_design', 1 );
	},
	20
);
