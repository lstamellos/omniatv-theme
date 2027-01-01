<?php
/**
 * WP Telegram: an article goes to the channels once.
 *
 * Its "Send to Telegram" switch stays on in the editor after publishing, so a
 * quick correction followed by "Save" sends the same article again. With the
 * setting on, an article that has been sent is not sent again by saving it;
 * the plugin's own "send now" action still does.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * What started the send the plugin is working on.
 */
function otv_telegram_trigger( ?string $set = null ): string {
	static $trigger = '';
	if ( null !== $set ) {
		$trigger = $set;
	}
	return $trigger;
}

add_action(
	'wptelegram_p2tg_post_init',
	static function ( $post, $trigger ) {
		otv_telegram_trigger( (string) $trigger );
	},
	10,
	2
);

add_filter(
	'wptelegram_p2tg_rules_apply',
	static function ( $apply, $options, $post ) {
		// "instant" and "non_wp": someone asked for this send.
		if ( ! $apply || ! get_option( 'otv_telegram_once' ) || in_array( otv_telegram_trigger(), array( 'instant', 'non_wp' ), true ) ) {
			return $apply;
		}
		// The plugin writes this after a successful send.
		return ! get_post_meta( $post->ID, '_wptg_p2tg_sent2tg', true );
	},
	20,
	3
);

/* Rows of Appearance → Theme settings, under Articles; only with the plugin. */
function otv_telegram_rows(): void {
	if ( ! function_exists( 'WPTG' ) ) {
		// Keep the saved choice while the plugin is off.
		if ( get_option( 'otv_telegram_once' ) ) {
			echo '<input type="hidden" name="otv_telegram_once" value="1">';
		}
		return;
	}
	?>
	<tr>
		<th scope="row">Telegram</th>
		<td>
			<label><input type="checkbox" name="otv_telegram_once" value="1" <?php checked( (bool) get_option( 'otv_telegram_once' ) ); ?>> <?php esc_html_e( 'Send each article only once', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Saving a published article again does not post it a second time, even with “Send to Telegram” still on in the editor. To send it again on purpose, use the send action of WP Telegram in the list of posts.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
