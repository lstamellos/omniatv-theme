<?php
/**
 * Support button, box or band (address and product: Theme settings).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

$otv_product = (int) get_option( 'otv_support_product', 0 );
$otv_url     = (string) get_option( 'otv_support_url', '' );
if ( '' === $otv_url && $otv_product > 0 ) {
	$otv_url = (string) get_permalink( $otv_product );
}
if ( '' === $otv_url ) {
	if ( current_user_can( 'edit_theme_options' ) && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		echo '<p>' . esc_html__( 'Set the support address under Appearance > Theme settings.', 'omniatv-theme' ) . '</p>';
	}
	return;
}

$otv_variant = (string) ( $attributes['variant'] ?? 'card' );
$otv_pct     = otv_crowdfunding_percent( $otv_product );
$otv_title   = '' !== $attributes['title'] ? $attributes['title'] : __( 'Support our work', 'omniatv-theme' );
$otv_button  = '' !== $attributes['button'] ? $attributes['button'] : __( 'Contribute', 'omniatv-theme' );
$otv_label   = null === $otv_pct ? '' : number_format_i18n( $otv_pct, 0 ) . '%';

if ( 'pill' === $otv_variant ) {
	$otv_bar = '';
	if ( null !== $otv_pct ) {
		$otv_bar = sprintf(
			'<span class="otv-support-pill__pct"><span class="otv-support-pill__bar" role="progressbar" aria-label="%1$s" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%2$d"><span style="width:%2$d%%"></span></span>%3$s</span>',
			esc_attr__( 'Funding progress', 'omniatv-theme' ),
			(int) round( min( 100, $otv_pct ) ),
			esc_html( $otv_label )
		);
	}
	printf(
		'<div %1$s><a class="otv-support-pill" href="%2$s"><span class="otv-support-pill__text">%3$s</span>%4$s</a></div>',
		get_block_wrapper_attributes( array( 'class' => 'otv-support otv-support--pill' ) ), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_url( $otv_url ),
		esc_html( '' !== $attributes['button'] ? $attributes['button'] : __( 'Support us', 'omniatv-theme' ) ),
		$otv_bar // phpcs:ignore WordPress.Security.EscapeOutput
	);
	return;
}

$otv_text = (string) $attributes['text'];
if ( 'band' === $otv_variant && null !== $otv_pct ) {
	/* translators: %s: percentage of the funding goal. */
	$otv_text = trim( $otv_text . ' ' . sprintf( __( '%s of the goal reached.', 'omniatv-theme' ), $otv_label ) );
}
printf(
	'<div %1$s><div><p class="otv-support__title">%2$s</p>%3$s</div><a class="otv-support__button" href="%4$s">%5$s</a></div>',
	get_block_wrapper_attributes( array( 'class' => 'otv-support otv-support--' . ( 'band' === $otv_variant ? 'band' : 'card' ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_html( $otv_title ),
	'' !== $otv_text && 'band' === $otv_variant ? '<p class="otv-support__text">' . esc_html( $otv_text ) . '</p>' : '',
	esc_url( $otv_url ),
	esc_html( $otv_button )
);
