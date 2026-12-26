<?php
/**
 * Title: Article (new design)
 * Slug: omniatv/tiles-single
 * Categories: omniatv
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:template-part {"slug":"post-before"} /-->
<!-- wp:group {"className":"otv-single-cols","layout":{"type":"default"}} -->
<div class="wp-block-group otv-single-cols">
<!-- wp:group {"className":"otv-article","layout":{"type":"default"}} -->
<div class="wp-block-group otv-article">
<!-- wp:omniatv/post-category {"all":true,"topic":true,"className":"otv-article__cats"} /-->
<!-- wp:post-title {"level":1,"className":"otv-single-title"} /-->
<!-- wp:omniatv/subtitle {"tagName":"p"} /-->
<!-- wp:group {"className":"otv-article__meta","layout":{"type":"default"}} -->
<div class="wp-block-group otv-article__meta">
<!-- wp:omniatv/byline /-->
<!-- wp:post-date {"format":"j F Y, H:i","className":"otv-single-date"} /-->
<!-- wp:omniatv/list-part {"part":"reading"} /-->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/featured-media {"showCaption":true} /-->
<!-- wp:omniatv/share {"position":"top","className":"otv-share--boxed"} /-->
<!-- wp:omniatv/support {"variant":"card","className":"otv-article__support"} /-->
<!-- wp:post-content {"layout":{"type":"constrained","contentSize":"1192px"},"className":"otv-content-box"} /-->
<!-- wp:omniatv/liveblog /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-article-foot","layout":{"type":"default"}} -->
<div class="wp-block-group otv-article-foot">
<!-- wp:omniatv/sidebar {"sidebar":"otv-article-after","style":{"spacing":{"margin":{"top":"20px"}}}} /-->
<!-- wp:group {"className":"otv-article__terms","layout":{"type":"default"}} -->
<div class="wp-block-group otv-article__terms">
<!-- wp:post-terms {"term":"post_tag","prefix":"<?php echo esc_html__( 'Topics:', 'omniatv-theme' ); ?> ","className":"otv-single-tags"} /-->
<!-- wp:omniatv/post-source {"className":"otv-single-source"} /-->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/series-links /-->
<!-- wp:omniatv/share {"position":"bottom","className":"otv-share--boxed"} /-->
</div>
<!-- /wp:group -->
<!-- wp:comments {"className":"otv-comments"} -->
<div class="wp-block-comments otv-comments">
<!-- wp:pattern {"slug":"omniatv/comments"} /-->
</div>
<!-- /wp:comments -->
<!-- wp:group {"className":"otv-related","layout":{"type":"default"}} -->
<div class="wp-block-group otv-related">
<!-- wp:heading {"className":"otv-section-title"} -->
<h2 class="wp-block-heading otv-section-title"><?php echo esc_html__( 'Related', 'omniatv-theme' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:query {"queryId":2,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"otvRelated":"tags"}} -->
<div class="wp-block-query">
<!-- wp:post-template {"className":"is-style-cards otv-cols-3","layout":{"type":"default"}} -->

<!-- wp:group {"className":"otv-card","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card">
<!-- wp:group {"className":"otv-card__media","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__media">
<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"20/13","sizeSlug":"medium_large"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__body">
<!-- wp:omniatv/post-category /-->
<!-- wp:post-title {"level":3,"isLink":true,"className":"otv-card__title"} /-->
<!-- wp:omniatv/post-meta {"className":"otv-card__meta","showAuthor":false} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- /wp:post-template -->
</div>
<!-- /wp:query -->
</div>
<!-- /wp:group -->
<!-- wp:template-part {"slug":"post-after"} /-->
<!-- wp:group {"className":"otv-postnav","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group otv-postnav">
<!-- wp:post-navigation-link {"type":"previous","showTitle":true,"label":"<?php echo esc_html__( 'Previous article', 'omniatv-theme' ); ?>","arrow":"none"} /-->
<!-- wp:post-navigation-link {"textAlign":"right","showTitle":true,"label":"<?php echo esc_html__( 'Next article', 'omniatv-theme' ); ?>","arrow":"none"} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
