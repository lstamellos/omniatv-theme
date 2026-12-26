<?php
/**
 * The archive calendar (see inc/calendar.php).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

echo otv_calendar( get_block_wrapper_attributes( array( 'class' => 'otv-cal' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
