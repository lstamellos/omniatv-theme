<?php
/**
 * Back to top button.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

printf(
	'<a %s href="#top" aria-label="%s">%s</a>',
	get_block_wrapper_attributes( array( 'class' => 'otv-totop' ) ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_attr__( 'Back to top', 'omniatv-theme' ),
	otv_icon( 'arrow-up' ) // phpcs:ignore WordPress.Security.EscapeOutput
);
