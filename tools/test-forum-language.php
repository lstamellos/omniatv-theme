<?php
/**
 * Tests of inc/forum-language.php that need no WordPress: php tools/test-forum-language.php
 */
define( 'ABSPATH', '/' );
function add_filter() {}
require __DIR__ . '/../inc/forum-language.php';

$failed = 0;
function check( $name, $ok ) {
	global $failed;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$failed += $ok ? 0 : 1;
}

check( 'language codes', array( 'en', 'el', 'pt_BR', 'en' ) === array_map( 'otv_forum_lang_code', array( 'en_US', 'el', 'pt_BR', '' ) ) );
check(
	'links ask for the language',
	'<a href="{topic_url}?tl=en">a</a><a href="{comment_url}?tl=en">b</a><article data-otv-dr="{comment_url}">' === otv_forum_lang_template( '<a href="{topic_url}">a</a><a href="{comment_url}">b</a><article data-otv-dr="{comment_url}">', 'en' )
);
check( 'main site untouched', '<a href="{topic_url}">a</a>' === otv_forum_lang_template( '<a href="{topic_url}">a</a>', '' ) );

exit( $failed ? 1 : 0 );
