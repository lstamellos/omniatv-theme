<?php
/**
 * Contribution banner for a WooCommerce product.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_product' ) || ! function_exists( 'woocommerce_template_single_add_to_cart' ) ) {
	return;
}
$otv_product = wc_get_product( (int) ( $attributes['productId'] ?? 0 ) );
if ( ! $otv_product instanceof WC_Product || ! $otv_product->is_purchasable() ) {
	if ( current_user_can( 'edit_posts' ) && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		echo '<p>' . esc_html__( 'Set a purchasable WooCommerce product ID.', 'omniatv-theme' ) . '</p>';
	}
	return;
}

$otv_title  = '' !== $attributes['title'] ? $attributes['title'] : $otv_product->get_name();
$otv_button = (string) $attributes['buttonText'];
$otv_image  = $attributes['imageUrl'] ? $attributes['imageUrl'] : ( $otv_product->get_image_id() ? wp_get_attachment_image_url( $otv_product->get_image_id(), 'full' ) : '' );
$otv_ratio  = in_array( $attributes['aspectRatio'], array( '2 / 1', '3 / 1', '4 / 1', '5 / 1' ), true ) ? $attributes['aspectRatio'] : '5 / 1';

// Progress, from Crowdfunding for WooCommerce when available.
$otv_progress = '';
if ( ! empty( $attributes['showProgress'] ) && shortcode_exists( 'product_crowdfunding_total_sum' ) ) {
	$otv_goal = (float) get_post_meta( $otv_product->get_id(), '_alg_crowdfunding_goal_sum', true );
	if ( $otv_goal > 0 ) {
		$otv_raw = do_shortcode( sprintf( '[product_crowdfunding_total_sum product_id="%d" type="percent" round_precision="0" show_if_zero="yes"]', $otv_product->get_id() ) );
		$otv_raw = str_replace( ',', '.', trim( html_entity_decode( wp_strip_all_tags( (string) $otv_raw ), ENT_QUOTES ) ) );
		if ( preg_match( '/-?\d+(?:\.\d+)?/', $otv_raw, $otv_m ) ) {
			$otv_pct      = max( 0, (float) $otv_m[0] );
			$otv_label    = number_format_i18n( $otv_pct, 0 ) . '%';
			$otv_progress = sprintf(
				'<div class="otv-cfb-banner__progress" role="progressbar" aria-label="%3$s" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%1$s" aria-valuetext="%2$s"><span class="otv-cfb-banner__progress-fill" style="width:%1$s%%"></span><span class="otv-cfb-banner__progress-label">%2$s</span></div>',
				esc_attr( (string) round( min( 100, $otv_pct ) ) ),
				esc_html( $otv_label ),
				esc_attr( $otv_title )
			);
		}
	}
}

// The product's own add-to-cart form, so open-pricing plugins add their field.
$otv_prev_product = $GLOBALS['product'] ?? null;
$otv_prev_post    = $GLOBALS['post'] ?? null;
$GLOBALS['product'] = $otv_product;
$GLOBALS['post']    = get_post( $otv_product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
setup_postdata( $GLOBALS['post'] );
$otv_button_filter = static fn( $text, $p ) => ( '' !== $otv_button && $p instanceof WC_Product && $p->get_id() === $otv_product->get_id() ) ? $otv_button : $text;
add_filter( 'woocommerce_product_single_add_to_cart_text', $otv_button_filter, 9999, 2 );
ob_start();
woocommerce_template_single_add_to_cart();
$otv_form = (string) ob_get_clean();
remove_filter( 'woocommerce_product_single_add_to_cart_text', $otv_button_filter, 9999 );
$GLOBALS['product'] = $otv_prev_product;
$GLOBALS['post']    = $otv_prev_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
if ( $otv_prev_post instanceof WP_Post ) {
	setup_postdata( $otv_prev_post );
} else {
	wp_reset_postdata();
}
if ( '' === trim( $otv_form ) ) {
	return;
}
// Unique ids so several banners can coexist.
$otv_suffix = wp_unique_id( '-otvcfb' );
$otv_form   = preg_replace( '/\b(id|for)="(alg_open_price_\d+|alg_crowdfunding_open_price)"/', '$1="$2' . $otv_suffix . '"', $otv_form );

$otv_more = '';
if ( '' !== $attributes['moreText'] ) {
	$otv_more_url = $attributes['moreUrl'] ? $attributes['moreUrl'] : get_permalink( $otv_product->get_id() );
	$otv_more     = '<a class="button otv-cfb-banner__more-link" href="' . esc_url( $otv_more_url ) . '">' . esc_html( $attributes['moreText'] ) . '</a>';
}

$otv_style = sprintf(
	'--otv-cfb-aspect-ratio:%s;--otv-cfb-title-font-family:var(--otv-font-heading);--otv-cfb-control-font-family:var(--otv-font-body);--otv-cfb-control-font-size:12px;--otv-cfb-title-font-size:clamp(18px, 2.4vw, 34px);--otv-cfb-progress-height:28px;--otv-cfb-overlay-opacity:%s;--otv-cfb-content-items:center;--otv-cfb-form-justify:center;--otv-cfb-text-align:center;%s',
	$otv_ratio,
	max( 0, min( 100, (int) $attributes['overlayOpacity'] ) ) / 100,
	$otv_image ? "--otv-cfb-bg-image:url('" . esc_url( $otv_image ) . "');" : ''
);

printf(
	'<div %1$s>%2$s<div class="otv-cfb-banner" style="%3$s"><div class="otv-cfb-banner__shade" aria-hidden="true"></div><div class="otv-cfb-banner__content"><div class="otv-cfb-banner__title">%4$s</div>%5$s<div class="otv-cfb-banner__form">%6$s%7$s</div></div></div></div>',
	get_block_wrapper_attributes( array( 'class' => 'otv-cfb' ) ), // phpcs:ignore WordPress.Security.EscapeOutput
	'' !== $attributes['label'] ? '<p class="otv-cfb__label"><span class="otv-pill">' . esc_html( $attributes['label'] ) . '</span></p>' : '',
	esc_attr( $otv_style ),
	esc_html( $otv_title ),
	$otv_progress, // phpcs:ignore WordPress.Security.EscapeOutput
	$otv_form, // phpcs:ignore WordPress.Security.EscapeOutput
	$otv_more // phpcs:ignore WordPress.Security.EscapeOutput
);
