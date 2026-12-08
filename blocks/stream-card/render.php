<?php
/**
 * Live programme card: muted preview of a PeerTube programme or video.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

echo otv_stream_card_html( (array) $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in the function.
