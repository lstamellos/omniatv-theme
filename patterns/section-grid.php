<?php
/**
 * Title: Section: title + 4 cards
 * Slug: omniatv/section-grid
 * Categories: omniatv-sections
 * Inserter: true
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:heading {"textAlign":"center","className":"is-style-badge","backgroundColor":"accent"} -->
<h2 class="wp-block-heading has-text-align-center is-style-badge has-accent-background-color has-background"><?php echo esc_html__( 'Latest', 'omniatv-theme' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:query {"queryId":10,"query":{"perPage":4,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false}} -->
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
