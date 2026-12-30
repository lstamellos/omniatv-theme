<?php
/**
 * Personal data requests from visitors (GDPR): a form, shown by the "Data
 * request" block or [otv-data-request], that opens one of WordPress's own
 * requests. The address gets WordPress's confirmation email; confirmed
 * requests wait in Tools → Export / Erase Personal Data, and the site's
 * administrator is told by email. Off unless turned on in Theme settings.
 *
 * The form carries no nonce, so it works on cached pages: all a forged or
 * automated submission can do is send a confirmation email, and those are
 * limited per address and per hour.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** Confirmation emails the form may send in an hour, for all addresses together. */
const OTV_DATA_REQUEST_HOURLY = 20;

/**
 * The form, with the answer to a submission above it. Empty when turned off.
 */
function otv_data_request_form(): string {
	if ( ! get_option( 'otv_data_requests' ) ) {
		return '';
	}
	$answers = array(
		'sent'    => __( 'Check your email: we sent a link to confirm the request. If a request of yours is already being handled, no new email is sent.', 'omniatv-theme' ),
		'invalid' => __( 'Enter a valid email address and choose what you ask for.', 'omniatv-theme' ),
		'later'   => __( 'Too many requests just now. Try again in a while.', 'omniatv-theme' ),
		'failed'  => __( 'The request could not be sent. Contact us instead.', 'omniatv-theme' ),
	);
	$state   = sanitize_key( (string) ( $_GET['otv_request'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- only picks a message.
	$out     = '<div class="otv-data-request" id="otv-data-request">';
	if ( isset( $answers[ $state ] ) ) {
		$out .= sprintf( '<p class="otv-data-request__answer" role="status">%s</p>', esc_html( $answers[ $state ] ) );
	}
	$choices = array(
		'export' => __( 'A copy of the data you hold about me', 'omniatv-theme' ),
		'erase'  => __( 'Deletion of my data', 'omniatv-theme' ),
	);
	$radios  = '';
	foreach ( $choices as $value => $label ) {
		$radios .= sprintf( '<label><input type="radio" name="otv_type" value="%1$s" required> %2$s</label>', esc_attr( $value ), esc_html( $label ) );
	}
	return $out . sprintf(
		'<form method="post" action="%1$s"><input type="hidden" name="action" value="otv_data_request"><input type="hidden" name="otv_back" value="%2$s">'
		. '<fieldset><legend>%3$s</legend>%4$s</fieldset>'
		. '<p><label for="otv-data-request-email">%5$s</label><input type="email" id="otv-data-request-email" name="otv_email" required autocomplete="email"></p>'
		. '<p class="otv-data-request__extra" aria-hidden="true"><label>Website<input type="text" name="otv_website" tabindex="-1" autocomplete="off"></label></p>'
		. '<p><button type="submit" class="wp-element-button">%6$s</button></p></form></div>',
		esc_url( admin_url( 'admin-post.php' ) ),
		esc_url( (string) get_permalink() ),
		esc_html__( 'What do you ask for?', 'omniatv-theme' ),
		$radios,
		esc_html__( 'Your email address', 'omniatv-theme' ),
		esc_html__( 'Send request', 'omniatv-theme' )
	);
}

add_shortcode( 'otv-data-request', 'otv_data_request_form' );

/** Whether one more confirmation email may go to this address; counts it. */
function otv_data_request_allowed( string $email ): bool {
	$mine  = 'otv_dr_' . md5( strtolower( $email ) );
	$hour  = 'otv_dr_' . gmdate( 'YmdH' );
	$count = (int) get_transient( $hour );
	if ( get_transient( $mine ) || $count >= OTV_DATA_REQUEST_HOURLY ) {
		return false;
	}
	set_transient( $mine, 1, 10 * MINUTE_IN_SECONDS );
	set_transient( $hour, $count + 1, HOUR_IN_SECONDS );
	return true;
}

/**
 * Open the request and send its confirmation link. The answer does not say
 * whether the address is known or already has a request.
 */
function otv_data_request_open( string $email, string $type ): string {
	$actions = array(
		'export' => 'export_personal_data',
		'erase'  => 'remove_personal_data',
	);
	if ( ! is_email( $email ) || ! isset( $actions[ $type ] ) ) {
		return 'invalid';
	}
	if ( ! otv_data_request_allowed( $email ) ) {
		return 'later';
	}
	$id = wp_create_user_request( $email, $actions[ $type ] );
	if ( is_wp_error( $id ) ) {
		if ( 'duplicate_request' !== $id->get_error_code() ) {
			return 'failed';
		}
		// A lost email: send the link of a still unconfirmed request again.
		$waiting = get_posts(
			array(
				'post_type'   => 'user_request',
				'post_status' => 'request-pending',
				'name'        => $actions[ $type ],
				'title'       => $email,
				'fields'      => 'ids',
				'numberposts' => 1,
			)
		);
		if ( ! $waiting ) {
			return 'sent';
		}
		$id = $waiting[0];
	}
	return is_wp_error( wp_send_user_request( $id ) ) ? 'failed' : 'sent';
}

function otv_data_request_submit(): void {
	if ( ! get_option( 'otv_data_requests' ) ) {
		wp_die( '', '', array( 'response' => 404 ) );
	}
	// phpcs:disable WordPress.Security.NonceVerification -- see the file's header.
	$back = wp_validate_redirect( esc_url_raw( wp_unslash( (string) ( $_POST['otv_back'] ?? '' ) ) ), home_url( '/' ) );
	// The hidden field is filled only by scripts that fill every field.
	$state = empty( $_POST['otv_website'] )
		? otv_data_request_open( sanitize_email( wp_unslash( (string) ( $_POST['otv_email'] ?? '' ) ) ), sanitize_key( (string) ( $_POST['otv_type'] ?? '' ) ) )
		: 'sent';
	// phpcs:enable
	wp_safe_redirect( add_query_arg( 'otv_request', $state, $back ) . '#otv-data-request' );
	exit;
}
add_action( 'admin_post_otv_data_request', 'otv_data_request_submit' );
add_action( 'admin_post_nopriv_otv_data_request', 'otv_data_request_submit' );

/* ---------- Setting ---------- */

function otv_data_request_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Personal data requests', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_data_requests" value="1" <?php checked( (bool) get_option( 'otv_data_requests' ) ); ?>> <?php esc_html_e( 'Accept requests from a form on the site', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Put the “Data request” block on a page. Visitors confirm by email; confirmed requests are under Tools → Export Personal Data and Erase Personal Data.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
