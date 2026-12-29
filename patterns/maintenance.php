<?php
/**
 * Title: Maintenance page
 * Slug: omniatv/maintenance
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"main","className":"otv-main otv-main--maintenance","style":{"dimensions":{"minHeight":"80vh"}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"center","verticalAlignment":"center"}} -->
<main class="wp-block-group otv-main otv-main--maintenance" style="min-height:80vh">
<!-- wp:site-logo {"width":220,"isLink":false,"shouldSyncIcon":false,"className":"otv-logo"} /-->
<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="wp-block-heading has-text-align-center"><?php echo esc_html__( 'We will be back soon', 'omniatv-theme' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><?php echo esc_html__( 'The site is being maintained. Please try again in a little while.', 'omniatv-theme' ); ?></p>
<!-- /wp:paragraph -->
</main>
<!-- /wp:group -->
