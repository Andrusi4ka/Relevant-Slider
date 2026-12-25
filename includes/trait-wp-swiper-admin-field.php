<?php
/**
 * The settings form: a field set once for every screen, its input by its
 * type. Used by WP_Swiper_Admin, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Admin_Field {

	/**
	 * A field set once for every screen: its label, help and input.
	 *
	 * @param string $key   Field name.
	 * @param array  $field Field definition.
	 * @param mixed  $value Its value.
	 */
	private static function render_field( $key, $field, $value ) {
		$id   = 'wp-swiper-' . $key;
		$name = 'wp_swiper_settings[' . $key . ']';
		?>
		<div class="wp-swiper-field wp-swiper-field--<?php echo esc_attr( $field['type'] ); ?><?php echo empty( $field['compact'] ) ? '' : ' wp-swiper-field--compact'; ?><?php echo empty( $field['segmented'] ) ? '' : ' wp-swiper-field--segmented'; ?><?php echo empty( $field['tiles'] ) ? '' : ' wp-swiper-field--tiles'; ?>" data-field="<?php echo esc_attr( $key ); ?>"<?php self::effects_attr( $field ); ?>>
			<?php if ( ! empty( $field['segmented'] ) && 'select' === $field['type'] ) : ?>
				<?php // The select stays the field (locks, saving); the buttons only set it (admin.js). ?>
				<div class="wp-swiper-field__head">
					<span class="wp-swiper-field__label" id="<?php echo esc_attr( $id ); ?>-label"><?php echo esc_html( $field['label'] ); ?></span>
					<?php self::field_tips( $field ); ?>
				</div>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" hidden>
					<?php foreach ( $field['choices'] as $choice => $choice_label ) : ?>
						<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $value, $choice ); ?>><?php echo esc_html( $choice_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<div class="wp-swiper-segmented" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-label">
					<?php foreach ( $field['choices'] as $choice => $choice_label ) : ?>
						<button type="button" class="wp-swiper-segmented__btn" data-value="<?php echo esc_attr( $choice ); ?>" aria-pressed="<?php echo $value === $choice ? 'true' : 'false'; ?>"><?php echo esc_html( $choice_label ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php elseif ( ! empty( $field['compact'] ) && 'color' === $field['type'] ) : ?>
				<?php self::color_field( $field, $id, $name, $value, true ); ?>
			<?php elseif ( 'checkbox' === $field['type'] ) : ?>
				<label for="<?php echo esc_attr( $id ); ?>">
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value ); ?>>
					<?php echo esc_html( $field['label'] ); ?>
				</label>
				<?php // Beside the label, not in it: a click on the icon must not toggle the box. ?>
				<?php self::field_tips( $field ); ?>
			<?php else : ?>
				<div class="wp-swiper-field__head">
					<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
					<?php self::field_tips( $field ); ?>
				</div>
				<?php self::field_input( $field, $id, $name, $value ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The input of a field with a label above it: text, Custom CSS, a font,
	 * an image; the other types: value_input().
	 */
	private static function field_input( $field, $id, $name, $value ) {
		?>
				<?php // Class names or an id: a plain text input. ?>
				<?php // A line of text too (`line`: Text mask's word). ?>
				<?php if ( in_array( $field['type'], array( 'text', 'id', 'line' ), true ) ) : ?>
					<input type="text" class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"
						value="<?php echo esc_attr( $value ); ?>"
						placeholder="<?php echo esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ); ?>"
						<?php echo isset( $field['maxlength'] ) ? ' maxlength="' . (int) $field['maxlength'] . '"' : ''; ?>
						spellcheck="false">
				<?php elseif ( 'css' === $field['type'] ) : ?>
					<?php // Custom CSS: read-only for those who may not save it (WP_Swiper_Admin::save()). ?>
					<?php $can_css = current_user_can( 'unfiltered_html' ); ?>
					<textarea class="wp-swiper-code" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="10"
						placeholder="<?php echo esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ); ?>"
						maxlength="<?php echo (int) WP_Swiper_Settings::CUSTOM_CSS_MAX; ?>"
						spellcheck="false" autocomplete="off" autocapitalize="off"<?php echo $can_css ? '' : ' readonly'; ?>><?php echo esc_textarea( $value ); ?></textarea>
					<?php if ( ! $can_css ) : ?>
						<p class="description"><?php esc_html_e( 'Only users who may post any HTML can change it.', 'wp-swiper' ); ?></p>
					<?php endif; ?>
				<?php elseif ( 'font' === $field['type'] ) : ?>
					<?php // A font name: typed, or picked from those the site names, in groups (WP_Swiper_Fonts; font-picker.js draws the list). ?>
					<div class="wp-swiper-font" data-fonts="<?php echo esc_attr( wp_json_encode( WP_Swiper_Fonts::suggestions() ) ); ?>">
						<input type="text" class="regular-text wp-swiper-font__input" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"
							value="<?php echo esc_attr( $value ); ?>" maxlength="100" autocomplete="off"
							role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>-list"
							placeholder="<?php echo esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ); ?>"
							spellcheck="false">
						<button type="button" class="wp-swiper-font__toggle" tabindex="-1" aria-label="<?php esc_attr_e( 'Fonts', 'wp-swiper' ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
						<ul class="wp-swiper-font__list" id="<?php echo esc_attr( $id ); ?>-list" role="listbox" aria-label="<?php esc_attr_e( 'Fonts', 'wp-swiper' ); ?>" hidden></ul>
					</div>
				<?php elseif ( 'image' === $field['type'] ) : ?>
					<?php
					// The ID is the value kept; the buttons pick it from the media library (admin.js).
					$thumb = $value ? wp_get_attachment_image_url( $value, 'thumbnail' ) : '';
					?>
					<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo $value ? (int) $value : ''; ?>" data-url="<?php echo esc_url( (string) $thumb ); ?>">
					<div class="wp-swiper-picker">
						<span class="wp-swiper-picker__thumb"><?php echo $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="">' : ''; ?></span>
						<button type="button" class="button wp-swiper-picker__choose"><?php echo $thumb ? esc_html__( 'Change', 'wp-swiper' ) : esc_html__( 'Choose', 'wp-swiper' ); ?></button>
						<button type="button" class="button-link wp-swiper-picker__remove"<?php echo $thumb ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'wp-swiper' ); ?></button>
					</div>
				<?php else : ?>
					<?php self::value_input( $field, $id, $name, $value ); ?>
				<?php endif; ?>
		<?php
	}

	/**
	 * The input of a field with a label above it: an SVG shape, a color, a
	 * gradient, the editor, the shuffle, a choice, a number.
	 */
	private static function value_input( $field, $id, $name, $value ) {
		?>
				<?php if ( 'svg_shape' === $field['type'] ) : ?>
					<?php self::shape_box( $id, $name, $value, 'desktop' ); ?>
				<?php elseif ( in_array( $field['type'], array( 'color', 'alpha_color' ), true ) ) : ?>
					<?php self::color_field( $field, $id, $name, $value, false ); ?>
				<?php elseif ( 'gradient' === $field['type'] ) : ?>
					<?php self::gradient_field( $field, $id, $name, $value ); ?>
				<?php elseif ( 'editor' === $field['type'] ) : ?>
					<?php // WordPress's editor (admin.js starts it once the field is in view), as a slide's description's. ?>
					<textarea class="wp-swiper-settings-editor" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="6"><?php echo esc_textarea( $value ); ?></textarea>
				<?php elseif ( 'seed' === $field['type'] ) : ?>
					<?php // The number is the value kept; the button draws a new one (admin.js). ?>
					<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
					<button type="button" class="button wp-swiper-shuffle">
						<span class="dashicons dashicons-randomize" aria-hidden="true"></span>
						<?php esc_html_e( 'Shuffle', 'wp-swiper' ); ?>
					</button>
				<?php elseif ( 'select' === $field['type'] ) : ?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php echo empty( $field['tiles'] ) ? '' : ' class="wp-swiper-tiles__select" hidden'; ?>>
						<?php foreach ( $field['choices'] as $choice => $choice_label ) : ?>
							<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $value, $choice ); ?>><?php echo esc_html( $choice_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php
					// One value for every screen: its choices as icons (no Inherit).
					if ( ! empty( $field['tiles'] ) ) {
						empty( $field['dropdown'] ) ? self::tiles( $field, false ) : self::tiles_dropdown( $field );
					}
					?>
				<?php elseif ( ! empty( $field['range'] ) ) : ?>
					<?php // The slider has no name: the number is the value sent; admin.js keeps the two in step. ?>
					<div class="wp-swiper-field__row wp-swiper-field__row--range">
						<input type="range" class="wp-swiper-range"
							value="<?php echo esc_attr( $value ); ?>"
							min="<?php echo esc_attr( $field['range'][0] ); ?>"
							max="<?php echo esc_attr( $field['range'][1] ); ?>"
							step="<?php echo esc_attr( $field['step'] ); ?>"
							aria-label="<?php echo esc_attr( $field['label'] ); ?>">
						<input type="number" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"
							value="<?php echo esc_attr( $value ); ?>"
							min="<?php echo esc_attr( $field['min'] ); ?>"
							max="<?php echo esc_attr( $field['max'] ); ?>"
							step="<?php echo esc_attr( $field['step'] ); ?>"<?php echo empty( $field['placeholder'] ) ? '' : ' placeholder="' . esc_attr( $field['placeholder'] ) . '"'; ?>>
					</div>
				<?php else : ?>
					<input type="number" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"
						value="<?php echo esc_attr( $value ); ?>"
						min="<?php echo esc_attr( $field['min'] ); ?>"
						max="<?php echo esc_attr( $field['max'] ); ?>"
						step="<?php echo esc_attr( $field['step'] ); ?>"<?php echo empty( $field['placeholder'] ) ? '' : ' placeholder="' . esc_attr( $field['placeholder'] ) . '"'; ?>>
				<?php endif; ?>
		<?php
	}
}
