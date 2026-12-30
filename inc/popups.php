<?php
/**
 * Popups: written in the block editor like a page, shown in a native dialog.
 * Off until switched on in Appearance → Theme settings; then "Popups" appears
 * in the dashboard.
 *
 * Each popup says where it shows, when it opens (after some seconds, after
 * scrolling, or only from a link to #popup-ID) and how long it stays away once
 * closed. Publishing date schedules it, "Show until" ends it. Timing and "seen"
 * are kept in the browser, so pages stay cacheable. An automatic popup waits
 * while a consent banner or the in-app browser notice is on screen.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** The fields of a popup: meta key => default. */
function otv_popup_fields(): array {
	return array(
		'_otv_popup_where'    => 'all',
		'_otv_popup_position' => 'center',
		'_otv_popup_pages'    => '',
		'_otv_popup_trigger'  => 'time',
		'_otv_popup_delay'    => '5',
		'_otv_popup_scroll'   => '50',
		'_otv_popup_days'     => '7',
		'_otv_popup_until'    => '',
		'_otv_popup_guests'   => '',
		'_otv_popup_width'    => '560',
	);
}

/** One field of a popup, or its default. */
function otv_popup_get( int $id, string $key ): string {
	return metadata_exists( 'post', $id, $key ) ? (string) get_post_meta( $id, $key, true ) : otv_popup_fields()[ $key ];
}

/** A submitted value made safe. */
function otv_popup_clean( string $key, string $value ): string {
	switch ( $key ) {
		case '_otv_popup_where':
			return in_array( $value, array( 'all', 'home', 'posts', 'chosen', 'mixed' ), true ) ? $value : 'all';
		case '_otv_popup_position':
			return in_array( $value, array( 'center', 'top', 'bottom' ), true ) ? $value : 'center';
		case '_otv_popup_trigger':
			return in_array( $value, array( 'time', 'scroll', 'link' ), true ) ? $value : 'time';
		case '_otv_popup_pages':
			return implode( ',', array_filter( array_map( 'absint', preg_split( '/[\s,]+/', $value ) ) ) );
		case '_otv_popup_until':
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
		case '_otv_popup_guests':
			return $value ? '1' : '';
		case '_otv_popup_scroll':
			return (string) min( 100, absint( $value ) );
		case '_otv_popup_width':
			return (string) min( 1200, max( 240, absint( $value ) ) );
		default:
			return (string) absint( $value );
	}
}

add_action(
	'init',
	static function () {
		if ( ! get_option( 'otv_popups' ) ) {
			return;
		}
		register_post_type(
			'otv_popup',
			array(
				'labels'          => array(
					'name'          => __( 'Popups', 'omniatv-theme' ),
					'singular_name' => __( 'Popup', 'omniatv-theme' ),
					'add_new_item'  => __( 'Add popup', 'omniatv-theme' ),
					'edit_item'     => __( 'Edit popup', 'omniatv-theme' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => true,
				'menu_icon'       => 'dashicons-slides',
				'menu_position'   => 21,
				'supports'        => array( 'title', 'editor', 'revisions' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);
	}
);

add_action(
	'add_meta_boxes_otv_popup',
	static function () {
		add_meta_box( 'otv-popup', __( 'When and where', 'omniatv-theme' ), 'otv_popup_box', 'otv_popup', 'side' );
	}
);

function otv_popup_box( WP_Post $post ): void {
	wp_nonce_field( 'otv_popup', 'otv_popup_nonce' );
	$value  = static fn( string $key ) => otv_popup_get( $post->ID, $key );
	$select = static function ( string $key, string $label, array $choices ) use ( $value ): void {
		echo '<p><label>' . esc_html( $label ) . '<br><select name="' . esc_attr( $key ) . '" style="width:100%;box-sizing:border-box">';
		foreach ( $choices as $choice => $name ) {
			echo '<option value="' . esc_attr( $choice ) . '"' . selected( $value( $key ), $choice, false ) . '>' . esc_html( $name ) . '</option>';
		}
		echo '</select></label></p>';
	};
	$input = static function ( string $key, string $label, string $type ) use ( $value ): void {
		echo '<p><label>' . esc_html( $label ) . '<br><input type="' . esc_attr( $type ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value( $key ) ) . '" style="width:100%;box-sizing:border-box"></label></p>';
	};
	$select(
		'_otv_popup_where',
		__( 'Show on', 'omniatv-theme' ),
		array(
			'all'    => __( 'All pages', 'omniatv-theme' ),
			'home'   => __( 'Front page', 'omniatv-theme' ),
			'posts'  => __( 'Articles', 'omniatv-theme' ),
			'chosen' => __( 'Chosen pages or articles', 'omniatv-theme' ),
			'mixed'  => __( 'Front page, articles and chosen pages', 'omniatv-theme' ),
		)
	);
	$input( '_otv_popup_pages', __( 'Their ids, separated by commas', 'omniatv-theme' ), 'text' );
	$select(
		'_otv_popup_position',
		__( 'Position', 'omniatv-theme' ),
		array(
			'center' => __( 'Middle of the screen', 'omniatv-theme' ),
			'top'    => __( 'Bar at the top', 'omniatv-theme' ),
			'bottom' => __( 'Bar at the bottom', 'omniatv-theme' ),
		)
	);
	$select(
		'_otv_popup_trigger',
		__( 'Opens', 'omniatv-theme' ),
		array(
			'time'   => __( 'After some seconds', 'omniatv-theme' ),
			'scroll' => __( 'After scrolling down', 'omniatv-theme' ),
			'link'   => __( 'Only from a link', 'omniatv-theme' ),
		)
	);
	$input( '_otv_popup_delay', __( 'Seconds', 'omniatv-theme' ), 'number' );
	$input( '_otv_popup_scroll', __( 'Scrolled, % of the page', 'omniatv-theme' ), 'number' );
	$input( '_otv_popup_days', __( 'Days it stays away after closing (0: until the next visit)', 'omniatv-theme' ), 'number' );
	$input( '_otv_popup_until', __( 'Show until (included)', 'omniatv-theme' ), 'date' );
	$input( '_otv_popup_width', __( 'Width in pixels', 'omniatv-theme' ), 'number' );
	echo '<p><label><input type="checkbox" name="_otv_popup_guests" value="1"' . checked( $value( '_otv_popup_guests' ), '1', false ) . '> ' . esc_html__( 'Only to visitors who are not signed in', 'omniatv-theme' ) . '</label></p>';
	/* translators: %s: the address to link to, such as #popup-12. */
	echo '<p class="description">' . sprintf( esc_html__( 'A link to %s opens it on any page where it shows.', 'omniatv-theme' ), '<code>#popup-' . (int) $post->ID . '</code>' ) . '</p>';
}

add_action(
	'save_post_otv_popup',
	static function ( $id ) {
		if ( ! isset( $_POST['otv_popup_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['otv_popup_nonce'] ), 'otv_popup' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		foreach ( otv_popup_fields() as $key => $unused ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			update_post_meta( $id, $key, otv_popup_clean( $key, $value ) );
		}
	}
);

/** The popups of the page being shown. */
function otv_popups_here(): array {
	if ( ! get_option( 'otv_popups' ) || is_feed() || is_embed() || is_customize_preview() || ( function_exists( 'otv_maintenance_active' ) && otv_maintenance_active() ) ) {
		return array();
	}
	/* Never over a payment or an account. */
	if ( function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return array();
	}
	$popups = get_posts(
		array(
			'post_type'   => 'otv_popup',
			'numberposts' => 20,
			'post_status' => 'publish',
		)
	);
	return array_filter(
		$popups,
		static function ( $popup ) {
			$until = otv_popup_get( $popup->ID, '_otv_popup_until' );
			if ( ( '' !== $until && wp_date( 'Y-m-d' ) > $until ) || ( otv_popup_get( $popup->ID, '_otv_popup_guests' ) && is_user_logged_in() ) ) {
				return false;
			}
			$chosen = static function () use ( $popup ) {
				$ids = array_map( 'absint', explode( ',', otv_popup_get( $popup->ID, '_otv_popup_pages' ) ) );
				return is_singular() && in_array( get_queried_object_id(), $ids, true );
			};
			switch ( otv_popup_get( $popup->ID, '_otv_popup_where' ) ) {
				case 'home':
					return is_front_page();
				case 'posts':
					return is_singular( 'post' );
				case 'chosen':
					return $chosen();
				case 'mixed':
					return is_front_page() || is_singular( 'post' ) || $chosen();
				default:
					return true;
			}
		}
	);
}

add_action(
	'wp_footer',
	static function () {
		$popups = otv_popups_here();
		if ( ! $popups ) {
			return;
		}
		foreach ( $popups as $popup ) {
			printf(
				'<dialog class="otv-popup otv-popup-%10$s" id="popup-%1$d" aria-label="%2$s" data-trigger="%3$s" data-delay="%4$d" data-scroll="%5$d" data-days="%6$d" style="--otv-popup-width:%7$dpx"><form method="dialog"><button class="otv-popup-close" aria-label="%8$s">&#215;</button></form><div class="otv-popup-content">%9$s</div></dialog>',
				(int) $popup->ID,
				esc_attr( get_the_title( $popup ) ),
				esc_attr( otv_popup_get( $popup->ID, '_otv_popup_trigger' ) ),
				(int) otv_popup_get( $popup->ID, '_otv_popup_delay' ),
				(int) otv_popup_get( $popup->ID, '_otv_popup_scroll' ),
				(int) otv_popup_get( $popup->ID, '_otv_popup_days' ),
				(int) otv_popup_get( $popup->ID, '_otv_popup_width' ),
				esc_attr__( 'Close', 'omniatv-theme' ),
				otv_consent_gate_content( do_shortcode( do_blocks( $GLOBALS['wp_embed']->autoembed( $popup->post_content ) ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput -- content by users who may publish pages.
				esc_attr( otv_popup_get( $popup->ID, '_otv_popup_position' ) )
			);
		}
		?>
<style id="otv-popup-css">.otv-popup{box-sizing:border-box;width:min(var(--otv-popup-width,560px),calc(100vw - 24px));max-height:calc(100dvh - 24px);overflow:auto;border:0;border-radius:10px;padding:44px 24px 24px;background:var(--otv-surface,#fff);color:var(--otv-text,#222);box-shadow:0 10px 40px rgba(0,0,0,.35);overscroll-behavior:contain}.otv-popup::backdrop{background:rgba(0,0,0,.6)}.otv-popup form{position:absolute;top:6px;right:8px;margin:0}.otv-popup-close{border:0;background:none;color:inherit;font:28px/1 system-ui,sans-serif;padding:4px 8px;cursor:pointer}.otv-popup-content>:first-child{margin-top:0}.otv-popup-content>:last-child{margin-bottom:0}.otv-popup-content img{max-width:100%;height:auto}.otv-popup-top,.otv-popup-bottom{position:fixed;z-index:99990;width:100%;max-width:100%;max-height:45dvh;margin:0;left:0;border-radius:0}.otv-popup-top{top:0;bottom:auto}.otv-popup-bottom{top:auto;bottom:0}</style>
<script id="otv-popup-js">(function(){
var all=[].slice.call(document.querySelectorAll("dialog.otv-popup")),done=false;
function store(d){return +d.dataset.days?localStorage:sessionStorage}
function seen(d){try{var t=+store(d).getItem("otv-"+d.id);return t&&(!+d.dataset.days||Date.now()-t<d.dataset.days*864e5)}catch(e){return false}}
function open(d){if(!d.open&&d.showModal&&!document.querySelector("dialog.otv-popup[open]"))d[d.classList.contains("otv-popup-center")?"showModal":"show"]()}
function busy(){if(document.querySelector(".otv-consent:not([hidden])"))return true;var b=document.querySelector(".cmplz-cookiebanner");return !!(document.getElementById("otv-inapp")||document.querySelector("dialog[open]")||(b&&b.offsetParent!==null&&getComputedStyle(b).visibility!=="hidden"&&!b.classList.contains("cmplz-dismissed")))}
/* One automatic popup per page view, once nothing else asks for attention. */
function auto(d){if(done)return;if(busy()){setTimeout(function(){auto(d)},1000);return}done=true;open(d)}
all.forEach(function(d){
d.addEventListener("close",function(){try{store(d).setItem("otv-"+d.id,Date.now())}catch(e){}});
d.addEventListener("click",function(e){if(e.target===d&&d.classList.contains("otv-popup-center"))d.close()});
if(seen(d))return;
if(d.dataset.trigger==="time")setTimeout(function(){auto(d)},d.dataset.delay*1000);
if(d.dataset.trigger==="scroll"){var on=function(){var h=document.documentElement,m=h.scrollHeight-innerHeight;if(m<=0||scrollY/m*100>=d.dataset.scroll){removeEventListener("scroll",on);auto(d)}};addEventListener("scroll",on,{passive:true})}
});
function link(hash){var d=/^#popup-\d+$/.test(hash)&&document.getElementById(hash.slice(1));if(d)open(d);return d}
document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest('a[href*="#popup-"]');if(a&&a.pathname===location.pathname&&link(a.hash))e.preventDefault()});
link(location.hash);
}());</script>
		<?php
	},
	8
);

function otv_popup_rows(): void {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Popups', 'omniatv-theme' ); ?></th>
		<td>
			<label><input type="checkbox" name="otv_popups" value="1" <?php checked( (bool) get_option( 'otv_popups' ) ); ?>> <?php esc_html_e( 'Popups written in the editor', 'omniatv-theme' ); ?></label>
			<p class="description"><?php esc_html_e( 'Adds “Popups” to the dashboard. Each popup has its own pages, timing and end date.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
