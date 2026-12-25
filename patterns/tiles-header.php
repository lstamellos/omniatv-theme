<?php
/**
 * Title: Header (new design)
 * Slug: omniatv/tiles-header
 * Categories: header
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"otv-header otv-header--tiles","layout":{"type":"default"}} -->
<div class="wp-block-group otv-header otv-header--tiles">
<!-- wp:group {"className":"otv-header__top","layout":{"type":"default"}} -->
<div class="wp-block-group otv-header__top">
<!-- wp:group {"className":"otv-header__inner","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group otv-header__inner">
<!-- wp:omniatv/menu {"location":"mobile","variant":"offcanvas","className":"otv-only-compact"} /-->
<!-- wp:site-logo {"width":170,"shouldSyncIcon":false,"className":"otv-logo"} /-->
<!-- wp:omniatv/menu {"location":"primary","className":"otv-header__nav"} /-->
<!-- wp:search {"label":"<?php echo esc_attr__( 'Search', 'omniatv-theme' ); ?>","showLabel":false,"buttonText":"<?php echo esc_attr__( 'Search', 'omniatv-theme' ); ?>","buttonPosition":"button-only","buttonUseIcon":true,"isSearchFieldHidden":true,"className":"otv-header-search"} /-->
<!-- wp:omniatv/account {"className":"otv-header__account"} /-->
<!-- wp:omniatv/support {"variant":"pill"} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
