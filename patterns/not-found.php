<?php
/**
 * Title: 404
 * Slug: omniatv/not-found
 * Categories: omniatv
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:heading {"level":1,"className":"otv-404-title","textAlign":"center"} -->
<h1 class="wp-block-heading has-text-align-center otv-404-title"><?php echo esc_html__( 'Page not found', 'omniatv-theme' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"otv-404-text has-text-align-center"} -->
<p class="otv-404-text has-text-align-center"><?php echo esc_html__( 'The page you are looking for does not exist or has moved. Try a search:', 'omniatv-theme' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:search {"label":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","showLabel":false,"buttonText":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","buttonUseIcon":true,"className":"otv-search-form"} /-->
<!-- wp:heading {"textAlign":"center","className":"is-style-badge"} -->
<h2 class="wp-block-heading has-text-align-center is-style-badge"><?php echo esc_html__( 'Latest', 'omniatv-theme' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:query {"queryId":3,"query":{"perPage":4,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false}} -->
<div class="wp-block-query">
<!-- wp:post-template {"className":"is-style-cards otv-cols-4","layout":{"type":"default"}} -->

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
