<?php
/**
 * "Stop all email" (Theme settings): nothing leaves this site, newsletters too.
 *
 * Messages sent through wp_mail() are dropped and reported as sent. The
 * Newsletter plugin can deliver on its own (SMTP and service add-ons), so its
 * queue is also paused and its mailer replaced: what is queued stays queued and
 * goes out after the switch is turned off.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

function otv_mail_off(): bool {
	return (bool) get_option( 'otv_mail_off' );
}

add_filter(
	'pre_wp_mail',
	static function ( $sent ) {
		return otv_mail_off() ? true : $sent;
	},
	PHP_INT_MAX
);

add_action(
	'wp_loaded',
	static function () {
		if ( ! otv_mail_off() || ! class_exists( 'Newsletter' ) || ! class_exists( 'NewsletterMailer' ) ) {
			return;
		}
		/* The queue: no scheduled run (sequences hang on the same hook), and no room left in a run started any other way. */
		remove_all_actions( 'newsletter' );
		remove_all_actions( 'newsletter_send_error_recover' );
		if ( class_exists( 'NewsletterEngine' ) ) {
			NewsletterEngine::instance()->max_emails = 0;
		}
		/* Single messages (confirmations, welcome, tests) do not count against the queue: drop them here. */
		Newsletter::instance()->register_mailer(
			new class( 'otv-off' ) extends NewsletterMailer {
				public function send( $message ) {
					return true;
				}

				public function get_description() {
					return __( 'No delivery: all email is stopped in the theme settings', 'omniatv-theme' );
				}
			}
		);
	},
	PHP_INT_MAX
);

function otv_mail_off_link(): string {
	return admin_url( 'themes.php?page=otv-settings&tab=maintenance' );
}

add_action(
	'admin_notices',
	static function () {
		if ( ! otv_mail_off() || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'All outgoing email is stopped, newsletters included.', 'omniatv-theme' ),
			esc_url( otv_mail_off_link() ),
			esc_html__( 'Theme settings', 'omniatv-theme' )
		);
	}
);

add_action(
	'admin_bar_menu',
	static function ( $bar ) {
		if ( otv_mail_off() && current_user_can( 'edit_theme_options' ) ) {
			$bar->add_node(
				array(
					'id'    => 'otv-mail-off',
					'title' => esc_html__( 'Email is stopped', 'omniatv-theme' ),
					'href'  => otv_mail_off_link(),
				)
			);
		}
	},
	90
);

/** The settings row (called from the Theme settings screen). */
function otv_mail_off_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Email', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_mail_off" value="1" <?php checked( otv_mail_off() ); ?>> <?php esc_html_e( 'Stop all outgoing email, newsletters included', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'For test copies of the site and for emergencies. Messages from WordPress and plugins (password resets, orders, subscription confirmations) are discarded and are not sent later. Newsletters waiting in the Newsletter plugin stay queued and continue when this is turned off.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
