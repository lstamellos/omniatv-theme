<?php
/**
 * Title: Front page: opening of the new design
 * Slug: omniatv/tiles-front-top
 * Categories: omniatv
 * Inserter: true
 * Description: Topic chips, leading articles, latest, live TV, support box and topic tiles. Put it at the top of the front page's content; the classic design does not show it.
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"otv-new-only","layout":{"type":"default"}} -->
<div class="wp-block-group otv-new-only">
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
<!-- wp:omniatv/stories {"layout":"topics","title":"<?php echo esc_attr__( 'Topics we follow', 'omniatv-theme' ); ?>"} /-->
</div>
<!-- /wp:group -->
