<?php
/**
 * A mailer for the Newsletter plugin that sends nothing (inc/email-switch.php).
 * In a file of its own: its parent class exists only with that plugin.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

class OTV_Silent_Mailer extends NewsletterMailer {

	public function send( $message ) {
		return true;
	}

	public function send_batch( $messages ) {
		return true;
	}
}
