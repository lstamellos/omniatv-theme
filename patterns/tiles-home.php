<?php
/**
 * Title: Front page (new design)
 * Slug: omniatv/tiles-home
 * Categories: omniatv
 * Inserter: true
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"otv-chips","layout":{"type":"default"}} -->
<div class="wp-block-group otv-chips">
<!-- wp:paragraph {"className":"otv-chips__label"} -->
<p class="otv-chips__label"><?php echo esc_html__( 'In focus', 'omniatv-theme' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:omniatv/menu {"location":"chips","variant":"chips","depth":1} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-hero","layout":{"type":"default"}} -->
<div class="wp-block-group otv-hero">
<!-- wp:group {"className":"otv-hero__lead","layout":{"type":"default"}} -->
<div class="wp-block-group otv-hero__lead">
<!-- wp:omniatv/stories {"layout":"lead"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-hero__side","layout":{"type":"default"}} -->
<div class="wp-block-group otv-hero__side">
<!-- wp:omniatv/stories {"layout":"list"} /-->
<!-- wp:omniatv/stream-card /-->
<!-- wp:omniatv/support {"variant":"card"} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/stories {"layout":"topics","days":90,"hide":"Χρυσή Αυγή","title":"<?php echo esc_attr__( 'Topics we follow', 'omniatv-theme' ); ?>"} /-->
<!-- wp:group {"className":"otv-row otv-row--2","layout":{"type":"default"}} -->
<div class="wp-block-group otv-row otv-row--2">
<!-- wp:omniatv/stories {"layout":"box","tone":"rose"} /-->
<!-- wp:omniatv/stories {"layout":"box","tone":"sky"} /-->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/stories {"layout":"cards","title":"<?php echo esc_attr__( 'Announcements', 'omniatv-theme' ); ?>"} /-->
<!-- wp:group {"className":"otv-row otv-row--3","layout":{"type":"default"}} -->
<div class="wp-block-group otv-row otv-row--3">
<!-- wp:omniatv/stories {"layout":"box","tone":"sand"} /-->
<!-- wp:omniatv/stories {"layout":"box","tone":"slate"} /-->
<!-- wp:omniatv/stories {"layout":"box","tone":"lilac"} /-->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/stories {"layout":"text","title":"<?php echo esc_attr__( 'Opinion and analysis', 'omniatv-theme' ); ?>"} /-->
<!-- wp:omniatv/stories {"layout":"feed","title":"<?php echo esc_attr__( 'From the community', 'omniatv-theme' ); ?>"} /-->
<!-- wp:omniatv/stories {"layout":"video","title":"<?php echo esc_attr__( 'Videos', 'omniatv-theme' ); ?>"} /-->
<!-- wp:group {"className":"otv-row otv-row--3","layout":{"type":"default"}} -->
<div class="wp-block-group otv-row otv-row--3">
<!-- wp:omniatv/stories {"layout":"box","tone":"mint"} /-->
<!-- wp:omniatv/stories {"layout":"box","tone":"rose"} /-->
<!-- wp:omniatv/stories {"layout":"box","tone":"sand"} /-->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/stories {"layout":"cards","title":"<?php echo esc_attr__( 'More', 'omniatv-theme' ); ?>"} /-->
<!-- wp:omniatv/support {"variant":"band"} /-->
