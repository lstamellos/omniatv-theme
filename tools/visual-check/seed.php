<?php
/**
 * Installs the throwaway site of setup.sh and fills it. Command line only.
 */

if ( PHP_SAPI !== 'cli' || ! getenv( 'OTV_WP' ) ) {
	exit;
}
$otv_url                 = 'http://localhost:' . ( getenv( 'OTV_PORT' ) ?: '8089' );
$_SERVER['HTTP_HOST']    = (string) parse_url( $otv_url, PHP_URL_HOST ) . ':' . parse_url( $otv_url, PHP_URL_PORT );
$_SERVER['REQUEST_URI']  = '/';
$otv_install = 'install' === ( $argv[1] ?? '' );
if ( $otv_install ) {
	define( 'WP_INSTALLING', true );
}
require getenv( 'OTV_WP' ) . '/wp-load.php';

// Two runs: the theme and its patterns are not loaded while installing.
if ( $otv_install ) {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	wp_install( 'OmniaTV', 'admin', 'admin@example.org', true, '', 'pass', 'el' );
	update_option( 'siteurl', $otv_url );
	update_option( 'home', $otv_url );
	activate_plugin( 'sqlite-database-integration/load.php' );
	switch_theme( 'omniatv-theme' );
	exit;
}
wp_set_current_user( 1 );
update_option( 'permalink_structure', '' );
update_option( 'otv_support_url', $otv_url . '/?support' );

$category = wp_insert_term( 'Ρεπορτάζ', 'category' );
$paragraph = '<!-- wp:paragraph --><p>Παράγραφος με <a href="#">σύνδεσμο</a>, <strong>έντονα</strong> και αρκετό κείμενο για να φανεί το πλάτος της στήλης και η τυπογραφία του περιεχομένου.</p><!-- /wp:paragraph -->';
for ( $i = 1; $i <= 12; $i++ ) {
	$id = wp_insert_post(
		array(
			'post_title'    => "Δοκιμαστικό άρθρο $i με έναν αρκετά μακρύ τίτλο για δύο γραμμές",
			'post_content'  => $paragraph,
			'post_excerpt'  => 'Εισαγωγικό κείμενο του άρθρου για τις λίστες.',
			'post_status'   => 'publish',
			'post_date'     => gmdate( 'Y-m-d H:i:s', strtotime( '2026-01-31 12:00' ) - $i * HOUR_IN_SECONDS ),
			'post_category' => array( $category['term_id'] ),
			'tags_input'    => 'Δικαιοσύνη',
		)
	);
	if ( 1 === $i ) {
		stick_post( $id );
	}
}

$elements = $paragraph
	. '<!-- wp:heading --><h2 class="wp-block-heading">Ενδιάμεσος τίτλος</h2><!-- /wp:heading -->'
	. '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Τίτλος τρίτου επιπέδου</h3><!-- /wp:heading -->'
	. '<!-- wp:quote --><blockquote class="wp-block-quote">' . $paragraph . '</blockquote><!-- /wp:quote -->'
	. '<!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li>Στοιχείο</li><!-- /wp:list-item --></ul><!-- /wp:list -->'
	. '<!-- wp:table --><figure class="wp-block-table"><table><tbody><tr><td>Α</td><td>Β</td></tr></tbody></table></figure><!-- /wp:table -->'
	. '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Κουμπί</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
	. '<!-- wp:omniatv/support {"variant":"card"} /-->'
	. '<!-- wp:omniatv/selected-posts {"ids":[5,6,7],"columns":3} /-->';
$post = wp_insert_post( wp_slash( array( 'post_title' => 'Άρθρο με τα στοιχεία του κειμένου', 'post_content' => $elements, 'post_status' => 'publish', 'post_date' => '2026-01-01 10:00:00', 'post_category' => array( $category['term_id'] ) ) ) );
$page = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_title' => 'Σελίδα με τα στοιχεία', 'post_content' => $elements, 'post_status' => 'publish' ) ) );

$top   = WP_Block_Patterns_Registry::get_instance()->get_registered( 'omniatv/front-top' );
$front = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_title' => 'Αρχική', 'post_content' => $top['content'], 'post_status' => 'publish' ) ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $front );

file_put_contents( getenv( 'OTV_WP' ) . '/otv-check.json', wp_json_encode( compact( 'post', 'page', 'front' ) ) );
echo "Ready: $otv_url (admin / pass)\n";
