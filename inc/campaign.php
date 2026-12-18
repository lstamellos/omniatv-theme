<?php
/**
 * Campaign (crowdfunding) products: a landing-page layout for the single
 * product page, chosen automatically. Styles are in assets/css/campaign.css
 * and load on those pages only.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a product is a campaign. By default: crowdfunding is enabled for it
 * in the "Crowdfunding for WooCommerce" plugin, or the product is in the
 * category set in Theme settings. Sites with another mechanism use the `otv_is_campaign_product` filter.
 */
function otv_is_campaign_product( int $product_id ): bool {
	$campaign = 'yes' === get_post_meta( $product_id, '_alg_crowdfunding_enabled', true );
	$category = (string) get_option( 'otv_campaign_category', '' );
	if ( ! $campaign && '' !== $category ) {
		$campaign = has_term( $category, 'product_cat', $product_id );
	}
	return (bool) apply_filters( 'otv_is_campaign_product', $campaign, $product_id );
}

add_action(
	'wp',
	static function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! otv_is_campaign_product( (int) get_queried_object_id() ) ) {
			return;
		}

		add_filter(
			'body_class',
			static function ( $classes ) {
				$classes[] = 'otv-campaign';
				return $classes;
			}
		);

		add_action(
			'wp_enqueue_scripts',
			static function () {
				wp_enqueue_style( 'omniatv-campaign', OTV_URI . '/assets/css/campaign.css', array( 'omniatv-theme' ), otv_asset_version( 'assets/css/campaign.css' ) );
			},
			// Before the per-post CSS, which may override this design.
			20
		);

		// The contribution form spans the page, under the image and the introduction.
		if ( has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart' ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
			add_action( 'woocommerce_after_single_product_summary', 'woocommerce_template_single_add_to_cart', 5 );
		}
	}
);
