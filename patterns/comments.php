<?php
/**
 * Title: Comments
 * Slug: omniatv/comments
 * Categories: omniatv
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:heading {"textAlign":"center","className":"is-style-badge"} -->
<h2 class="wp-block-heading has-text-align-center is-style-badge"><?php echo esc_html__( 'Discussion', 'omniatv-theme' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:comments-title {"level":3} /-->
<!-- wp:comment-template -->

<!-- wp:group {"className":"otv-comment","layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} -->
<div class="wp-block-group otv-comment">
<!-- wp:avatar {"size":40} /-->
<!-- wp:group {"className":"otv-comment__body","layout":{"type":"default"}} -->
<div class="wp-block-group otv-comment__body">
<!-- wp:comment-author-name /-->
<!-- wp:comment-date /-->
<!-- wp:comment-content /-->
<!-- wp:comment-reply-link /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- /wp:comment-template -->
<!-- wp:comments-pagination /-->
<!-- wp:post-comments-form /-->
