<?php
/**
 * Title: Footer
 * Slug: omniatv/footer
 * Categories: footer
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"footer","className":"otv-footer","backgroundColor":"footer","layout":{"type":"default"}} -->
<footer class="wp-block-group otv-footer has-footer-background-color has-background">
<!-- wp:group {"className":"otv-footer__cols","layout":{"type":"grid","columnCount":3}} -->
<div class="wp-block-group otv-footer__cols">
<!-- wp:group {"className":"otv-footer__col","layout":{"type":"default"}} -->
<div class="wp-block-group otv-footer__col">
<!-- wp:group {"className":"otv-brand","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group otv-brand">
<!-- wp:site-logo {"width":260,"shouldSyncIcon":false,"className":"otv-logo"} /-->
<!-- wp:site-tagline {"className":"otv-tagline"} /-->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/menu {"location":"footer","variant":"vertical","depth":1} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-footer__col","layout":{"type":"default"}} -->
<div class="wp-block-group otv-footer__col">
<!-- wp:omniatv/menu {"location":"footer-sections","variant":"vertical"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-footer__col","layout":{"type":"default"}} -->
<div class="wp-block-group otv-footer__col">
<!-- wp:social-links {"className":"otv-social","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<ul class="wp-block-social-links otv-social">
<!-- wp:social-link {"url":"/feed/","service":"feed"} /-->
</ul>
<!-- /wp:social-links -->
<!-- wp:search {"label":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","showLabel":false,"placeholder":"<?php echo esc_html__( 'search', 'omniatv-theme' ); ?>","buttonText":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","buttonUseIcon":true,"className":"otv-footer-search"} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-footer__bottom","layout":{"type":"default"}} -->
<div class="wp-block-group otv-footer__bottom">
<!-- wp:paragraph {"className":"otv-footer__copy"} -->
<p class="otv-footer__copy">© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/color-scheme-toggle {"floating":true} /-->
<!-- wp:omniatv/back-to-top /-->
</footer>
<!-- /wp:group -->
