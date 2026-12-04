<?php
/**
 * Title: Section: framed, 1 large + 2 rows
 * Slug: omniatv/section-featured
 * Categories: omniatv-sections
 * Inserter: true
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:heading {"textAlign":"center","className":"is-style-badge","backgroundColor":"accent"} -->
<h2 class="wp-block-heading has-text-align-center is-style-badge has-accent-background-color has-background"><?php echo esc_html__( 'Section', 'omniatv-theme' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"is-style-frame","style":{"border":{"color":"#00a1b9","width":"1px"},"color":{"background":"rgba(0,161,185,0.25)"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-frame has-border-color has-background" style="border-color:#00a1b9;border-width:1px;background-color:rgba(0,161,185,0.25)">
<!-- wp:query {"queryId":11,"query":{"perPage":1,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false}} -->
<div class="wp-block-query">
<!-- wp:post-template {"className":"is-style-cards otv-cols-1","layout":{"type":"default"}} -->

<!-- wp:group {"className":"otv-card","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card">
<!-- wp:group {"className":"otv-card__media","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__media">
<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"20/13","sizeSlug":"medium_large"} /-->
<!-- wp:omniatv/post-category {"overlay":true} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__body">
<!-- wp:post-title {"level":3,"isLink":true,"className":"otv-card__title"} /-->
<!-- wp:omniatv/post-meta {"className":"otv-card__meta"} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- /wp:post-template -->
</div>
<!-- /wp:query -->
<!-- wp:query {"queryId":12,"query":{"perPage":2,"pages":0,"offset":1,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false}} -->
<div class="wp-block-query">
<!-- wp:post-template {"className":"is-style-rows otv-cols-1","layout":{"type":"default"}} -->

<!-- wp:group {"className":"otv-card otv-card--row","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card otv-card--row">
<!-- wp:group {"className":"otv-card__media","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__media">
<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"1","sizeSlug":"thumbnail"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__body">
<!-- wp:post-title {"level":3,"isLink":true,"className":"otv-card__title"} /-->
<!-- wp:omniatv/post-meta {"className":"otv-card__meta","showAuthor":true} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- /wp:post-template -->
</div>
<!-- /wp:query -->
</div>
<!-- /wp:group -->
