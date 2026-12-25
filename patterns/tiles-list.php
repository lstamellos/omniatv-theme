<?php
/**
 * Title: Article list (new design)
 * Slug: omniatv/tiles-list
 * Categories: omniatv
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:query {"queryId":1,"query":{"perPage":20,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":true}} -->
<div class="wp-block-query">
<!-- wp:post-template {"className":"otv-list","layout":{"type":"default"}} -->

<!-- wp:group {"className":"otv-card","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card">
<!-- wp:omniatv/list-part {"part":"stamp"} /-->
<!-- wp:group {"className":"otv-card__media","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__media">
<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"20/13","sizeSlug":"medium_large"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__body">
<!-- wp:omniatv/post-category /-->
<!-- wp:post-title {"level":2,"isLink":true,"className":"otv-card__title"} /-->
<!-- wp:omniatv/list-part {"part":"excerpt","words":50} /-->
<!-- wp:group {"className":"otv-card__foot","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__foot">
<!-- wp:omniatv/post-meta {"className":"otv-card__meta"} /-->
<!-- wp:omniatv/list-part {"part":"tags"} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- /wp:post-template -->
<!-- wp:query-pagination {"layout":{"type":"flex","justifyContent":"left"},"className":"otv-pagination"} -->

<!-- wp:query-pagination-previous {"label":"‹"} /-->
<!-- wp:query-pagination-numbers /-->
<!-- wp:query-pagination-next {"label":"›"} /-->

<!-- /wp:query-pagination -->
<!-- wp:query-no-results -->

<!-- wp:pattern {"slug":"omniatv/no-results"} /-->

<!-- /wp:query-no-results -->
</div>
<!-- /wp:query -->
