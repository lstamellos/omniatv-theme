<?php
/**
 * A button under My account → Subscriptions: a subscriber on a plan that renews
 * every few months or yearly moves to a monthly charge of the support product
 * (inc/subscription-frequency.php), from the next renewal. Nothing is charged
 * at the change and the date stays. Off until the plans are listed in
 * Appearance → Theme settings.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		register_setting(
			'otv_settings',
			'otv_switch_plans',
			array(
				'type'              => 'string',
				'sanitize_callback' => static fn( $text ) => implode( "\n", array_map( static fn( $p, $id ) => $id . ' ' . implode( ' ', $p ), otv_switch_parse( (string) $text ), array_keys( otv_switch_parse( (string) $text ) ) ) ),
				'default'           => '',
			)
		);
	}
);

/** An amount the way the shop writes prices, as plain text. */
function otv_sub_money( $amount ): string {
	$args = floor( (float) $amount ) === (float) $amount ? array( 'decimals' => 0 ) : array();
	return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount, $args ) ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Lines of "product number interval old new" (old amount per period, new per
 * month), as product id => array( number, interval, old, new ).
 */
function otv_switch_parse( string $text ): array {
	$plans = array();
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		if ( preg_match( '/^\s*(\d+)\s+(\d+)\s+(day|week|month|year)\s+(\d+(?:\.\d+)?)\s+(\d+(?:\.\d+)?)\s*$/', $line, $m ) ) {
			$plans[ (int) $m[1] ] = array( (int) $m[2], $m[3], $m[4] + 0, $m[5] + 0 );
		}
	}
	return $plans;
}

/* A must-use plugin of a site that did this before the theme did wins. */
if ( function_exists( 'otv_ms_plans' ) ) {
	return;
}

function otv_switch_plans(): array {
	return otv_sub_product_id() ? otv_switch_parse( (string) get_option( 'otv_switch_plans', '' ) ) : array();
}

/** What the change would be, if this user's subscription qualifies; null otherwise. */
function otv_switch_offer( $sub_id, $user_id ): ?array {
	$sub_id = (int) $sub_id;
	if ( ! $user_id || 'wps_subscriptions' !== get_post_type( $sub_id ) ) {
		return null;
	}
	$m     = static function ( $key ) use ( $sub_id ) {
		return get_post_meta( $sub_id, $key, true );
	};
	$plans = otv_switch_plans();
	$pid   = (int) $m( 'product_id' );
	if ( (int) $m( 'wps_customer_id' ) !== (int) $user_id || 'active' !== $m( 'wps_subscription_status' )
		|| 'stripe' !== $m( '_payment_method' ) || ! isset( $plans[ $pid ] ) ) {
		return null;
	}
	list( $number, $interval, $old, $new ) = $plans[ $pid ];
	$qty  = max( 1, (int) $m( 'product_qty' ) );
	$next = (int) $m( 'wps_next_payment_date' );
	/* Only the original terms, without discounts, and with the next charge far enough ahead. */
	if ( (int) $m( 'wps_sfw_subscription_number' ) !== $number || $m( 'wps_sfw_subscription_interval' ) !== $interval
		|| abs( (float) $m( 'line_total' ) - $old * $qty ) > 0.001 || $next < time() + HOUR_IN_SECONDS ) {
		return null;
	}
	return array(
		'old'   => $old * $qty,
		'new'   => $new * $qty,
		'next'  => $next,
		/* translators: %d: number of months. */
		'every' => 'year' === $interval ? __( 'every year', 'omniatv-theme' ) : sprintf( __( 'every %d months', 'omniatv-theme' ), $number ),
	);
}

/** Makes the change. Charges nothing and keeps the next payment date. */
function otv_switch_apply( $sub_id, $user_id ): bool {
	$sub_id = (int) $sub_id;
	$offer  = otv_switch_offer( $sub_id, $user_id );
	$target = $offer ? wc_get_product( otv_sub_product_id() ) : null;
	if ( ! $target ) {
		return false;
	}
	$keys   = array( 'line_total', 'line_subtotal', 'wps_recurring_total', 'wps_sfw_subscription_number', 'wps_sfw_subscription_interval', '_order_total', 'product_name', 'product_id' );
	$before = array();
	foreach ( $keys as $key ) {
		$before[ $key ] = get_post_meta( $sub_id, $key, true );
	}
	add_post_meta(
		$sub_id,
		'_otv_monthly_switch',
		array(
			'time'   => time(),
			'user'   => (int) $user_id,
			'before' => $before,
		)
	);

	$new  = (string) $offer['new'];
	$name = $target->get_name();
	update_post_meta( $sub_id, 'product_id', $target->get_id() );
	foreach ( array( 'line_total', 'line_subtotal', 'wps_recurring_total' ) as $key ) {
		update_post_meta( $sub_id, $key, $new );
	}
	update_post_meta( $sub_id, 'wps_sfw_subscription_number', '1' );
	update_post_meta( $sub_id, 'wps_sfw_subscription_interval', 'month' );
	update_post_meta( $sub_id, 'product_name', $name );

	/*
	 * The total shown in the account is read from the subscription's record. No
	 * $order->save(): it would lose the status the plugin gives the record.
	 */
	$order = wc_get_order( $sub_id );
	if ( $order ) {
		foreach ( $order->get_items() as $item ) {
			$item->set_name( $name );
			$item->set_product_id( $target->get_id() );
			$item->set_subtotal( $new );
			$item->set_total( $new );
			$item->save();
		}
		update_post_meta( $sub_id, '_order_total', $new );
		clean_post_cache( $sub_id );
	}
	wp_insert_comment(
		array(
			'comment_post_ID' => $sub_id,
			'comment_type'    => 'order_note',
			'comment_author'  => 'WooCommerce',
			'comment_agent'   => 'WooCommerce',
			/* translators: 1: old amount, 2: old period, 3: new amount, 4: date. */
			'comment_content' => sprintf( __( 'The subscriber asked to change to monthly: from %1$s %2$s to %3$s a month, from %4$s.', 'omniatv-theme' ), otv_sub_money( $offer['old'] ), $offer['every'], otv_sub_money( $new ), wp_date( 'j/n/Y', $offer['next'] ) ),
		)
	);
	return true;
}

add_action(
	'template_redirect',
	static function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['otv_ms_sub'] ) || ! is_user_logged_in() ) {
			return;
		}
		$sub_id = absint( $_POST['otv_ms_sub'] );
		$nonce  = sanitize_text_field( wp_unslash( $_POST['otv_ms_nonce'] ?? '' ) );
		$ok     = wp_verify_nonce( $nonce, 'otv_ms_' . $sub_id ) && ! empty( $_POST['otv_ms_agree'] )
			&& otv_switch_apply( $sub_id, get_current_user_id() );
		wc_add_notice(
			$ok ? __( 'Your subscription is now monthly. Nothing was charged now.', 'omniatv-theme' ) : __( 'The change was not made. Reload the page and try again.', 'omniatv-theme' ),
			$ok ? 'success' : 'error'
		);
		wp_safe_redirect( wc_get_account_endpoint_url( 'wps_subscriptions' ) );
		exit;
	}
);

/** Under the table of subscriptions. */
function otv_switch_panel(): void {
	$user_id = get_current_user_id();
	if ( ! $user_id || ! otv_switch_plans() ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'        => 'wps_subscriptions',
			'post_status'      => 'wc-wps_renewal',
			'posts_per_page'   => 50,
			'fields'           => 'ids',
			'meta_key'         => 'wps_customer_id',
			'meta_value'       => $user_id,
			'suppress_filters' => true,
		)
	);
	foreach ( $ids as $sub_id ) {
		$offer = otv_switch_offer( $sub_id, $user_id );
		if ( ! $offer ) {
			continue;
		}
		$date = wp_date( 'j/n/Y', $offer['next'] );
		?>
		<form method="post" class="otv-monthly-switch" style="margin:1.5em 0;padding:1em;border:1px solid currentColor;border-radius:8px">
			<?php /* translators: %d: subscription number. */ ?>
			<p><strong><?php echo esc_html( sprintf( __( 'Change your subscription #%d to monthly', 'omniatv-theme' ), $sub_id ) ); ?></strong></p>
			<?php /* translators: 1: old amount, 2: old period, 3: new amount, 4: date. */ ?>
			<p><?php echo esc_html( sprintf( __( 'You now pay %1$s %2$s. After the change you will pay %3$s every month, with the same card, from %4$s. Nothing extra is charged.', 'omniatv-theme' ), otv_sub_money( $offer['old'] ), $offer['every'], otv_sub_money( $offer['new'] ), $date ) ); ?></p>
			<?php /* translators: 1: new amount, 2: date. */ ?>
			<p><label><input type="checkbox" name="otv_ms_agree" value="1" required> <?php echo esc_html( sprintf( __( 'I agree to be charged %1$s every month from %2$s.', 'omniatv-theme' ), otv_sub_money( $offer['new'] ), $date ) ); ?></label></p>
			<input type="hidden" name="otv_ms_sub" value="<?php echo (int) $sub_id; ?>">
			<?php wp_nonce_field( 'otv_ms_' . (int) $sub_id, 'otv_ms_nonce', false ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'Change to monthly', 'omniatv-theme' ); ?></button>
		</form>
		<?php
	}
}
add_action( 'woocommerce_account_wps_subscriptions_endpoint', 'otv_switch_panel', 20 );

/* The "Parent ID" column (the first order's number) reads like the subscription's number. */
add_action(
	'woocommerce_account_wps_subscriptions_endpoint',
	static function () {
		if ( otv_switch_plans() ) {
			echo '<style>.wps_sfw_account_wrap th:nth-child(2),.wps_sfw_account_wrap td.woocommerce-orders-table__cell-parent-id{display:none !important}</style>';
		}
	},
	5
);
