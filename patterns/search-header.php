<?php
/**
 * Title: Search header
 * Slug: omniatv/search-header
 * Categories: omniatv
 * Inserter: false
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:query-title {"type":"search","className":"otv-search-title"} /-->
<!-- wp:search {"label":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","showLabel":false,"buttonText":"<?php echo esc_html__( 'Search', 'omniatv-theme' ); ?>","className":"otv-search-wide"} /-->
<!-- wp:paragraph {"className":"otv-search-hint has-text-align-center"} -->
<p class="otv-search-hint has-text-align-center"><?php echo esc_html__( 'If you cannot find what you are looking for, try more specific or fewer keywords.', 'omniatv-theme' ); ?></p>
<!-- /wp:paragraph -->
