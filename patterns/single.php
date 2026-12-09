<?php
/**
 * Title: Article
 * Slug: omniatv/single
 * Categories: omniatv
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:template-part {"slug":"post-before"} /-->
<!-- wp:post-title {"level":1,"className":"otv-single-title"} /-->
<!-- wp:omniatv/subtitle {"tagName":"p"} /-->
<!-- wp:omniatv/featured-media {"showCaption":true} /-->
<!-- wp:group {"className":"otv-single-meta is-style-box","layout":{"type":"default"}} -->
<div class="wp-block-group otv-single-meta is-style-box">
<!-- wp:post-date {"format":"l, j F Y, H:i:s","className":"otv-single-date"} /-->
<!-- wp:omniatv/byline /-->
<!-- wp:omniatv/post-category {"all":true,"className":"otv-single-cats"} /-->
<!-- wp:post-terms {"term":"post_tag","prefix":"<?php echo esc_html__( 'Topics:', 'omniatv-theme' ); ?> ","className":"otv-single-tags"} /-->
<!-- wp:omniatv/post-source {"className":"otv-single-source"} /-->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/series-links /-->
<!-- wp:omniatv/share {"position":"top","className":"otv-share--boxed"} /-->
<!-- wp:omniatv/sidebar {"sidebar":"otv-article-before","style":{"spacing":{"margin":{"top":"20px"}}}} /-->
<!-- wp:post-content {"layout":{"type":"constrained","contentSize":"1192px"},"className":"otv-content-box"} /-->
<!-- wp:omniatv/sidebar {"sidebar":"otv-article-after","style":{"spacing":{"margin":{"top":"20px"}}}} /-->
<!-- wp:omniatv/liveblog /-->
<!-- wp:omniatv/share {"position":"bottom","className":"otv-share--boxed"} /-->
<!-- wp:group {"className":"otv-related","layout":{"type":"default"}} -->
<div class="wp-block-group otv-related">
<!-- wp:heading {"textAlign":"center","className":"is-style-badge"} -->
<h2 class="wp-block-heading has-text-align-center is-style-badge"><?php echo esc_html__( 'Related', 'omniatv-theme' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:query {"queryId":2,"query":{"perPage":4,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"otvRelated":"tags"}} -->
<div class="wp-block-query">
<!-- wp:post-template {"className":"is-style-rows otv-cols-2","layout":{"type":"default"}} -->

<!-- wp:group {"className":"otv-card otv-card--row","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card otv-card--row">
<!-- wp:group {"className":"otv-card__media","layout":{"type":"default"}} -->
<div class="wp-block-group otv-card__media">
<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"1","sizeSlug":"thumbnail"} /-->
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
<!-- wp:comments {"className":"otv-comments"} -->
<div class="wp-block-comments otv-comments">
<!-- wp:pattern {"slug":"omniatv/comments"} /-->
</div>
<!-- /wp:comments -->
<!-- wp:group {"className":"otv-postnav","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group otv-postnav">
<!-- wp:post-navigation-link {"type":"previous","showTitle":true,"label":"<?php echo esc_html__( 'Previous article', 'omniatv-theme' ); ?>","arrow":"none"} /-->
<!-- wp:post-navigation-link {"textAlign":"right","showTitle":true,"label":"<?php echo esc_html__( 'Next article', 'omniatv-theme' ); ?>","arrow":"none"} /-->
</div>
<!-- /wp:group -->
