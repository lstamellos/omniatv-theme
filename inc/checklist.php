<?php
/**
 * Checks before publishing: what an article needs, each rule off, a warning
 * or required. Checked in the block editor (assets/js/editor-checklist.js).
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/** The rules that take a number, with the one offered in the empty field. */
const OTV_CHECK_NUMBERS = array(
	'title'      => 120,
	'image_size' => 1200,
	'categories' => 1,
	'tags'       => 1,
);

const OTV_CHECK_RULES = array( 'title', 'image', 'image_size', 'caption', 'categories', 'banned', 'tags' );

/**
 * The saved option, cleaned: rule => "warn" or "block" (rules that are off are
 * left out), numbers as "<rule>_value", "banned_ids" as term ids.
 */
function otv_checks_sanitize( $value ): array {
	$value = is_array( $value ) ? $value : array();
	$clean = array();
	foreach ( OTV_CHECK_RULES as $rule ) {
		if ( in_array( $value[ $rule ] ?? '', array( 'warn', 'block' ), true ) ) {
			$clean[ $rule ] = $value[ $rule ];
		}
	}
	foreach ( OTV_CHECK_NUMBERS as $rule => $default ) {
		$number = absint( $value[ $rule . '_value' ] ?? 0 );
		if ( $number ) {
			$clean[ $rule . '_value' ] = $number;
		}
	}
	$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $value['banned_ids'] ?? array() ) ) ) ) );
	if ( $ids ) {
		$clean['banned_ids'] = $ids;
	}
	return $clean;
}

/**
 * The rules that are on, as the editor script takes them.
 */
function otv_checks(): array {
	$saved = otv_checks_sanitize( get_option( 'otv_checks', array() ) );
	$rules = array();
	foreach ( OTV_CHECK_RULES as $rule ) {
		if ( empty( $saved[ $rule ] ) || ( 'banned' === $rule && empty( $saved['banned_ids'] ) ) ) {
			continue;
		}
		$rules[ $rule ] = array( 'level' => $saved[ $rule ] );
		if ( isset( OTV_CHECK_NUMBERS[ $rule ] ) ) {
			$rules[ $rule ]['value'] = $saved[ $rule . '_value' ] ?? OTV_CHECK_NUMBERS[ $rule ];
		}
		if ( 'banned' === $rule ) {
			$terms                 = get_terms(
				array(
					'taxonomy'   => 'category',
					'include'    => $saved['banned_ids'],
					'hide_empty' => false,
				)
			);
			$rules[ $rule ]['terms'] = array();
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$rules[ $rule ]['terms'][ $term->term_id ] = html_entity_decode( $term->name, ENT_QUOTES );
			}
		}
	}
	return $rules;
}

add_action(
	'enqueue_block_editor_assets',
	static function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->post_type, (array) apply_filters( 'otv_checklist_post_types', array( 'post' ) ), true ) ) {
			return;
		}
		$rules = otv_checks();
		if ( ! $rules ) {
			return;
		}
		wp_enqueue_script(
			'omniatv-editor-checklist',
			OTV_URI . '/assets/js/editor-checklist.js',
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-data', 'wp-core-data', 'wp-hooks', 'wp-notices', 'wp-i18n' ),
			otv_asset_version( 'assets/js/editor-checklist.js' ),
			true
		);
		wp_localize_script( 'omniatv-editor-checklist', 'otvChecks', array( 'rules' => $rules ) );
		wp_set_script_translations( 'omniatv-editor-checklist', 'omniatv-theme', OTV_DIR . '/languages' );
	}
);

/* Rows of Appearance → Theme settings, under Articles. */
function otv_checklist_rows(): void {
	$saved  = otv_checks_sanitize( get_option( 'otv_checks', array() ) );
	$labels = array(
		'title'      => __( 'Title no longer than (characters)', 'omniatv-theme' ),
		'image'      => __( 'Featured image', 'omniatv-theme' ),
		'image_size' => __( 'Featured image at least this wide (pixels)', 'omniatv-theme' ),
		'caption'    => __( 'Caption on the featured image', 'omniatv-theme' ),
		'categories' => __( 'Number of categories, at least', 'omniatv-theme' ),
		'banned'     => __( 'None of the categories ticked below', 'omniatv-theme' ),
		'tags'       => __( 'Number of tags, at least', 'omniatv-theme' ),
	);
	$levels = array(
		''      => __( 'Off', 'omniatv-theme' ),
		'warn'  => __( 'Warning', 'omniatv-theme' ),
		'block' => __( 'Required', 'omniatv-theme' ),
	);
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Checks before publishing', 'omniatv-theme' ); ?></th>
		<td>
			<fieldset>
				<?php foreach ( $labels as $rule => $label ) : ?>
					<p>
						<select id="otv-check-<?php echo esc_attr( $rule ); ?>" name="otv_checks[<?php echo esc_attr( $rule ); ?>]">
							<?php foreach ( $levels as $level => $name ) : ?>
								<option value="<?php echo esc_attr( $level ); ?>" <?php selected( $saved[ $rule ] ?? '', $level ); ?>><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
						<label for="otv-check-<?php echo esc_attr( $rule ); ?>"><?php echo esc_html( $label ); ?></label>
						<?php if ( isset( OTV_CHECK_NUMBERS[ $rule ] ) ) : ?>
							<input type="number" min="1" class="small-text" name="otv_checks[<?php echo esc_attr( $rule ); ?>_value]" aria-label="<?php echo esc_attr( $label ); ?>" placeholder="<?php echo esc_attr( (string) OTV_CHECK_NUMBERS[ $rule ] ); ?>" value="<?php echo esc_attr( (string) ( $saved[ $rule . '_value' ] ?? '' ) ); ?>">
						<?php endif; ?>
					</p>
				<?php endforeach; ?>
				<div style="max-height:12em;overflow:auto;border:1px solid #c3c4c7;padding:4px 10px;max-width:25em">
					<?php foreach ( get_categories( array( 'hide_empty' => false ) ) as $category ) : ?>
						<label style="display:block"><input type="checkbox" name="otv_checks[banned_ids][]" value="<?php echo (int) $category->term_id; ?>" <?php checked( in_array( $category->term_id, $saved['banned_ids'] ?? array(), true ) ); ?>> <?php echo esc_html( html_entity_decode( $category->name, ENT_QUOTES ) ); ?></label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<p class="description"><?php esc_html_e( 'Shown to the writer in the block editor. A warning only reminds; while something required is missing, the article cannot be published or updated. Drafts can always be saved.', 'omniatv-theme' ); ?></p>
		</td>
	</tr>
	<?php
}
