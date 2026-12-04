<?php
/**
 * Color scheme toggle: Auto / Light / Dark.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_class = 'otv-scheme' . ( ! empty( $attributes['floating'] ) ? ' is-floating' : '' );
printf(
	'<div %1$s><button type="button" class="otv-scheme__toggle" aria-expanded="false" aria-label="%2$s">%3$s</button><div class="otv-scheme__menu" role="group" aria-label="%2$s" hidden>'
	. '<button type="button" data-scheme="auto">%4$s<span>%5$s</span></button>'
	. '<button type="button" data-scheme="light">%6$s<span>%7$s</span></button>'
	. '<button type="button" data-scheme="dark">%8$s<span>%9$s</span></button></div></div>',
	get_block_wrapper_attributes( array( 'class' => $otv_class ) ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_attr__( 'Color scheme', 'omniatv-theme' ),
	otv_icon( 'contrast' ), // phpcs:ignore WordPress.Security.EscapeOutput
	otv_icon( 'contrast' ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_html__( 'Automatic', 'omniatv-theme' ),
	otv_icon( 'sun' ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_html__( 'Light', 'omniatv-theme' ),
	otv_icon( 'moon' ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_html__( 'Dark', 'omniatv-theme' )
);
