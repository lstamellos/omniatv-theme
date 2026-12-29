<?php
/**
 * "Do not send email" (Theme settings): stops every email of this site, for
 * copies of a site, imports and tests. Off until switched on.
 *
 * WordPress mail (and so WooCommerce, forms, password resets) is stopped at
 * wp_mail. The Newsletter plugin can send through add-ons that do not use
 * wp_mail, so it is stopped separately: its delivery run does not happen, so
 * queued newsletters wait (and are not counted as sent), and single messages
 * (confirmation, welcome, tests) are dropped.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

function otv_emails_off(): bool {
	return (bool) get_option( 'otv_emails_off' );
}

/* Callers are told the mail went, so that nothing retries or shows an error. */
add_filter( 'pre_wp_mail', static fn( $sent ) => otv_emails_off() ? true : $sent, PHP_INT_MAX );

/* Newsletter: take its delivery run off the scheduled hook before it fires (it sits at priority 1). */
add_action(
	'newsletter',
	static function () {
		if ( otv_emails_off() && class_exists( 'Newsletter' ) ) {
			remove_action( 'newsletter', array( Newsletter::instance(), 'hook_newsletter' ), 1 );
		}
	},
	0
);

/*
 * "Send now" and "Run manually" call the delivery engine directly, and it counts
 * a subscriber as sent before sending. An empty sending window makes it skip
 * every newsletter instead, so the queue stays as it is. In memory only.
 */
add_action(
	'wp_loaded',
	static function () {
		if ( otv_emails_off() && class_exists( 'NewsletterEngine' ) ) {
			NewsletterEngine::instance()->options['schedule']       = 1;
			NewsletterEngine::instance()->options['schedule_hours'] = array();
		}
	},
	PHP_INT_MAX
);

/* A delivery add-on's test button calls its own mailer: its page does not get the action. */
add_action(
	'admin_init',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification -- only takes an action away.
		$page   = sanitize_key( (string) ( $_GET['page'] ?? '' ) );
		$action = sanitize_key( (string) ( $_REQUEST['act'] ?? '' ) );
		// phpcs:enable
		if ( ! otv_emails_off() || ! preg_match( '/^newsletter_[a-z0-9-]+_index$/', $page ) || false === strpos( $action, 'test' ) ) {
			return;
		}
		$_REQUEST['act'] = '';
		$_POST['act']    = '';
		/* Newsletter clears all notices on its pages (at in_admin_header), so this one is added after that. */
		add_action(
			'in_admin_header',
			static function () {
				add_action(
					'admin_notices',
					static function () {
						echo '<div class="notice notice-warning"><p>' . esc_html__( 'Email is off (Theme settings): no test was sent and nothing on this page was saved.', 'omniatv-theme' ) . '</p></div>';
					}
				);
			},
			PHP_INT_MAX
		);
	}
);

/* Newsletter: whatever else it sends goes to a mailer that sends nothing. Registered last, so it wins over add-ons. */
add_action(
	'newsletter_register_mailer',
	static function () {
		if ( otv_emails_off() && class_exists( 'NewsletterMailer' ) ) {
			require_once OTV_DIR . '/inc/email-switch-mailer.php';
			Newsletter::instance()->register_mailer( new OTV_Silent_Mailer( 'off' ) );
		}
	},
	PHP_INT_MAX
);

/* Whoever manages the site sees that it sends nothing. */
add_action(
	'admin_bar_menu',
	static function ( $bar ) {
		if ( otv_emails_off() && current_user_can( 'edit_theme_options' ) ) {
			$bar->add_node(
				array(
					'id'    => 'otv-emails-off',
					'title' => esc_html__( 'Email is off', 'omniatv-theme' ),
					'href'  => admin_url( 'themes.php?page=otv-settings&tab=maintenance' ),
				)
			);
		}
	},
	91
);

function otv_email_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Email', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_emails_off" value="1" <?php checked( otv_emails_off() ); ?>> <?php esc_html_e( 'Send no email from this site', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Stops all email, including password resets, order and subscription messages, and the newsletters of the Newsletter plugin. Queued newsletters wait and go out when this is switched off again. Single messages sent meanwhile are lost. Plugins that send through their own service, without WordPress, are not affected.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
