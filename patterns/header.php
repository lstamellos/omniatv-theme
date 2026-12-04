<?php
/**
 * Title: Header
 * Slug: omniatv/header
 * Categories: header
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"otv-header","layout":{"type":"default"}} -->
<div class="wp-block-group otv-header">
<!-- wp:group {"className":"otv-header__top","backgroundColor":"header","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group otv-header__top has-header-background-color has-background">
<!-- wp:omniatv/menu {"location":"mobile","variant":"offcanvas","className":"otv-only-mobile"} /-->
<!-- wp:group {"className":"otv-brand","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group otv-brand">
<!-- wp:site-logo {"width":150,"shouldSyncIcon":false,"className":"otv-logo"} /-->
<!-- wp:site-tagline {"className":"otv-tagline"} /-->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/menu {"location":"top","className":"otv-only-desktop"} /-->
<!-- wp:search {"label":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","showLabel":false,"buttonText":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","buttonPosition":"button-only","buttonUseIcon":true,"isSearchFieldHidden":true,"className":"otv-header-search"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"otv-header__main","backgroundColor":"accent","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group otv-header__main has-accent-background-color has-background">
<!-- wp:omniatv/account {"className":"otv-only-desktop"} /-->
<!-- wp:omniatv/menu {"location":"primary","className":"otv-menu-main"} /-->
<!-- wp:social-links {"className":"otv-social otv-only-desktop","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<ul class="wp-block-social-links otv-social otv-only-desktop">
<!-- wp:social-link {"url":"/feed/","service":"feed"} /-->
</ul>
<!-- /wp:social-links -->
</div>
<!-- /wp:group -->
<!-- wp:omniatv/account {"className":"otv-only-mobile otv-account--mobile"} /-->
</div>
<!-- /wp:group -->
