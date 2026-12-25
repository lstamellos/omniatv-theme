<?php
/**
 * Pieces of the article lists (see inc/lists.php).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

echo otv_list_part( (string) ( $attributes['part'] ?? 'aside' ), otv_context_post_id( $block ), (int) ( $attributes['words'] ?? 25 ) ); // phpcs:ignore WordPress.Security.EscapeOutput
