<?php
/**
 * Personal data request form.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_form = otv_data_request_form();
if ( '' !== $otv_form ) {
	printf( '<div %s>%s</div>', get_block_wrapper_attributes(), $otv_form ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped where it is built.
}
