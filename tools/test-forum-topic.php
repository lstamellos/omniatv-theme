<?php
/**
 * Tests of inc/forum-topic.php that need no WordPress: php tools/test-forum-topic.php
 */
define( 'ABSPATH', '/' );
function add_filter() {}
require __DIR__ . '/../inc/forum-topic.php';

$failed = 0;
function check( $name, $ok ) {
	global $failed;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$failed += $ok ? 0 : 1;
}

check( 'ids from ids and addresses', array( 853525180, 12, 77 ) === otv_forum_ids( "853525180\nhttps://omniatv.com/853525180/slug/\n12, https://example.org/?p=77" ) );
check( 'youtube player address', 'https://www.youtube.com/watch?v=abcDEF123' === otv_forum_watch_url( '//www.youtube.com/embed/abcDEF123?rel=0' ) );
check( 'peertube player address', 'https://video.example/w/abcDEF123' === otv_forum_watch_url( 'https://video.example/videos/embed/abcDEF123?warningTitle=0' ) );

$b = otv_forum_blocks( "<div class=\"wp-block-columns\">\n  <div>\n    <p class=\"x\" style=\"a\">Γεια   <a href=\"https://e.org/a b\" onclick=\"x()\">σας</a></p>\n  </div>\n</div><script>bad()</script><p></p>" );
check( 'wrappers and attributes go', array( array( 'out' => '<p>Γεια <a href="https://e.org/a%20b">σας</a></p>', 'chars' => 8 ) ) === $b );
$b = otv_forum_blocks( '<figure class="wp-block-embed"><div class="wp-block-embed__wrapper">https://youtu.be/abcdefgh</div></figure><iframe src="https://video.example/videos/embed/abcDEF123"></iframe>' );
check( 'embeds become address lines', array( 'https://youtu.be/abcdefgh', 'https://video.example/w/abcDEF123' ) === array_column( $b, 'url' ) );
$b = otv_forum_blocks( "one<br>\ntwo <em>three</em><!--more--><p>four</p>" );
check( 'loose text and the More mark', '<p>one<br> two <em>three</em></p>' === $b[0]['out'] && ! empty( $b[1]['more'] ) );
$b = otv_forum_blocks( '<figure><img src="https://e.org/i.jpg" alt="a &quot;b&quot;"><figcaption>Cap</figcaption></figure><a href="javascript:x()">y</a><pre>a

b</pre>' );
check( 'image with caption', '<p><img src="https://e.org/i.jpg" alt="a &quot;b&quot;"><br><em>Cap</em></p>' === $b[0]['out'] );
check( 'script address dropped', '<p>y</p>' === $b[1]['out'] );
check( 'no blank line inside pre', '<pre><code>a&#10;&#10;b</code></pre>' === $b[2]['out'] );

$p    = static fn( $n, $c = 'a' ) => array( 'out' => '<p>' . str_repeat( $c, $n ) . '</p>', 'chars' => $n );
$args = array( 'head' => 'HEAD', 'media' => 'MEDIA', 'fold' => 'FOLD', 'rest' => 'REST' );

$t = otv_forum_assemble( array( $p( 100 ) ), $args );
check( 'short article: no fold, link first and last', false === strpos( $t, '<details>' ) && 0 === strpos( $t, "HEAD\n\nMEDIA\n\n<p>" ) && str_ends_with( $t, "<hr>\n\nHEAD" ) );
$t = otv_forum_assemble( array( $p( 1600, 'a' ), $p( 900, 'b' ) ), $args );
check( 'long article: rest folded', strpos( $t, 'aaa' ) < strpos( $t, '<details>' ) && strpos( $t, 'bbb' ) > strpos( $t, "<summary>FOLD</summary>\n\n" ) && false !== strpos( $t, "\n\n</details>\n\n<hr>" ) );
$t = otv_forum_assemble( array( $p( 1600 ), $p( 100 ) ), $args );
check( 'tiny rest is not folded', false === strpos( $t, '<details>' ) );
$t = otv_forum_assemble( array( $p( 10, 'a' ), array( 'more' => true ), $p( 10, 'b' ) ), $args );
check( 'More block decides the fold', strpos( $t, 'bbb' ) > strpos( $t, '<details>' ) );
$t = otv_forum_assemble( array_fill( 0, 50, $p( 1000 ) ), $args );
check( 'long-read cut under the limit', mb_strlen( $t ) <= OTV_FORUM_MAX && false !== strpos( $t, "REST\n\n</details>" ) );
$t = otv_forum_assemble( array( $p( 40000 ) ), $args );
check( 'one huge block: link instead', "HEAD\n\nMEDIA\n\nREST\n\n<hr>\n\nHEAD" === $t );

$pic  = array( 'out' => '<p><img src="https://e.org/late.jpg" alt=""><br><em>Cap</em></p>', 'chars' => 3 );
$in   = array( 'out' => '<blockquote><p>' . str_repeat( 'q', 900 ) . '<img src="https://e.org/quoted.jpg" alt=""></p></blockquote>', 'chars' => 900 );
$t    = otv_forum_assemble( array_merge( array_fill( 0, 50, $p( 1000 ) ), array( $pic, $in ) ), $args );
check( 'images after the cut stay', false !== strpos( $t, $pic['out'] ) && false !== strpos( $t, '<p><img src="https://e.org/quoted.jpg" alt=""></p>' ) && strpos( $t, 'late.jpg' ) < strpos( $t, 'REST' ) && mb_strlen( $t ) <= OTV_FORUM_MAX );

check( 'older than the date', otv_forum_too_old( '2026-12-25 23:59:59', '2026-12-26' ) );
check( 'the date itself and later are new', ! otv_forum_too_old( '2026-12-26 00:10:00', '2026-12-26' ) && ! otv_forum_too_old( '2011-01-01 00:00:00', '' ) );

exit( $failed ? 1 : 0 );
