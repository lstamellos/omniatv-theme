<?php
/**
 * Maintenance mode (Theme settings): visitors get one page saying the site will
 * be back, with status 503 so search engines come again later. Whoever may
 * write posts sees the site as usual. The dashboard, signing in, the REST API
 * and payment callbacks keep working.
 *
 * The page is the "maintenance" block template, editable in the site editor.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this visitor gets the maintenance page.
 */
function otv_maintenance_active(): bool {
	return (bool) get_option( 'otv_maintenance' ) && ! current_user_can( 'edit_posts' );
}

add_action(
	'template_redirect',
	static function () {
		if ( ! otv_maintenance_active() || is_robots() || is_favicon() ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // Page caching plugins.
		}
		nocache_headers();
		status_header( 503 );
		header( 'Retry-After: 3600' );
		if ( is_feed() || is_embed() || is_trackback() || get_query_var( 'sitemap' ) || get_query_var( 'sitemap-stylesheet' ) ) {
			exit; // Nothing of the content outside the page.
		}
	},
	0
);
add_filter(
	'template_include',
	static function ( $template ) {
		return otv_maintenance_active() ? locate_block_template( '', 'maintenance', array( 'maintenance.php' ) ) : $template;
	},
	999
);

add_filter(
	'default_template_types',
	static function ( $types ) {
		$types['maintenance'] = array(
			'title'       => __( 'Maintenance', 'omniatv-theme' ),
			'description' => __( 'What visitors see while maintenance mode is on.', 'omniatv-theme' ),
		);
		return $types;
	}
);

/* Whoever works on the site sees that visitors cannot. */
add_action(
	'admin_bar_menu',
	static function ( $bar ) {
		if ( get_option( 'otv_maintenance' ) && current_user_can( 'edit_posts' ) ) {
			$bar->add_node(
				array(
					'id'    => 'otv-maintenance',
					'title' => esc_html__( 'Maintenance mode is on', 'omniatv-theme' ),
					'href'  => current_user_can( 'edit_theme_options' ) ? admin_url( 'themes.php?page=otv-settings&tab=maintenance' ) : false,
					'meta'  => array( 'class' => 'otv-maintenance-bar' ),
				)
			);
		}
	},
	90
);

function otv_maintenance_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Maintenance mode', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_maintenance" value="1" <?php checked( (bool) get_option( 'otv_maintenance' ) ); ?>> <?php esc_html_e( 'Take the site offline for visitors', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Visitors and subscribers see the maintenance page; whoever may write posts keeps working on the site. Signing in, the dashboard and payment notifications keep working. If a cache or CDN keeps copies of pages, empty it after switching.', 'omniatv-theme' ); ?></p>
			<p><a href="<?php echo esc_url( admin_url( 'site-editor.php?p=%2Fwp_template%2Fomniatv-theme%2F%2Fmaintenance&canvas=edit' ) ); ?>"><?php esc_html_e( 'Edit the maintenance page', 'omniatv-theme' ); ?></a></p>
		</td>
	</tr>
	<?php
}
