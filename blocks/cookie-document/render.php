<?php
/**
 * Cookie document.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

printf( '<div %s>%s</div>', get_block_wrapper_attributes(), otv_consent_document() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped where it is built.
