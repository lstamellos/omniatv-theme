<?php
/**
 * Title: Section: list of rows
 * Slug: omniatv/section-list
 * Categories: omniatv-sections
 * Inserter: true
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:heading {"textAlign":"center","className":"is-style-badge","backgroundColor":"red"} -->
<h2 class="wp-block-heading has-text-align-center is-style-badge has-red-background-color has-background"><?php echo esc_html__( 'Section', 'omniatv-theme' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:query {"queryId":13,"query":{"perPage":4,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false}} -->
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
