<?php
/**
 * Title: 404
 * Slug: omniatv/not-found
 * Categories: omniatv
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"otv-404","layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} -->
<div class="wp-block-group otv-404">
<!-- wp:template-part {"slug":"not-found-aside"} /-->
<!-- wp:group {"className":"otv-404__main","layout":{"type":"default"}} -->
<div class="wp-block-group otv-404__main">
<!-- wp:paragraph {"className":"otv-404-sorry"} -->
<p class="otv-404-sorry"><?php echo esc_html__( 'Sorry', 'omniatv-theme' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"otv-404-title"} -->
<h1 class="wp-block-heading otv-404-title"><?php echo esc_html__( '404 - Not found', 'omniatv-theme' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"otv-404-text"} -->
<p class="otv-404-text"><?php echo esc_html__( 'It looks like you followed a link that no longer exists, or there is a typo in the address.', 'omniatv-theme' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"otv-404-text"} -->
<p class="otv-404-text"><?php echo esc_html__( 'Try searching for what you were looking for:', 'omniatv-theme' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:search {"label":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","showLabel":false,"buttonText":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","className":"otv-search-wide"} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
