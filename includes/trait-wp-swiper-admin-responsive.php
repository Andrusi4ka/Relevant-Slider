<?php
/**
 * The settings form: a field set per device (a number, a choice, a ratio,
 * the collage's order, an SVG shape, a unit beside it) and a box of four
 * values. Used by WP_Swiper_Admin, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Admin_Responsive {

	/**
	 * Number (or select) field with a desktop / tablet / mobile switcher of its
	 * own (small icons by the label: the fields set per device are the ones with
	 * them). Tablet and mobile inputs may stay empty: the placeholder shows the
	 * inherited value (a select has an "Inherit" choice instead).
	 *
	 * @param string $key    Field name.
	 * @param array  $field  Field definition.
	 * @param array  $values Saved settings.
	 * @param array  $fields All field definitions (for the unit select).
	 */
	private static function render_responsive_field( $key, $field, $values, $fields ) {
		$devices = array_map(
			function ( $meta ) {
				return array( $meta[1], $meta[2] );
			},
			self::devices()
		);
		$keys    = WP_Swiper_Settings::device_keys( $key, $field );
		?>
		<div class="wp-swiper-field wp-swiper-field--responsive<?php echo empty( $field['tiles'] ) ? '' : ' wp-swiper-field--tiles'; ?>" data-field="<?php echo esc_attr( $key ); ?>"<?php self::effects_attr( $field ); ?>>
			<div class="wp-swiper-field__head">
				<label for="wp-swiper-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<?php self::field_tips( $field ); ?>
				<?php self::device_buttons(); ?>
			</div>

			<div class="wp-swiper-field__row<?php echo empty( $field['range'] ) ? '' : ' wp-swiper-field__row--range'; ?>">
			<?php if ( ! empty( $field['range'] ) ) : ?>
				<?php // One slider for the device shown, left of its number (admin.js syncRange(): its value, or the one it inherits). ?>
				<input type="range" class="wp-swiper-range"
					value="<?php echo esc_attr( $values[ $keys['desktop'] ] ); ?>"
					min="<?php echo esc_attr( $field['range'][0] ); ?>"
					max="<?php echo esc_attr( $field['range'][1] ); ?>"
					step="<?php echo esc_attr( $field['step'] ); ?>"
					aria-label="<?php echo esc_attr( $field['label'] ); ?>">
			<?php endif; ?>
			<?php foreach ( $keys as $device => $storage_key ) : ?>
				<?php self::device_input( $field, $values, $device, $storage_key, $devices ); ?>
			<?php endforeach; ?>

			<?php
			// The choices as icons for the device shown; its select (hidden) keeps
			// the value (admin.js). Tablet and mobile: Inherit first, the larger
			// screen's choice marked.
			if ( ! empty( $field['tiles'] ) ) {
				self::tiles( $field, true );
			}
			?>

			<?php self::order_tools( $key, $field, $fields, $values ); ?>

			<?php self::unit_selects( $field, $fields, $values, $devices ); ?>
			</div>


		</div>
		<?php
	}

	/**
	 * A per-device field's choice on one device (tablet and mobile start
	 * with an empty one: inherit).
	 */
	private static function device_select( $field, $values, $device, $storage_key, $devices ) {
		?>
					<?php // Tablet and mobile start with an empty choice: inherit. ?>
					<select
						id="wp-swiper-<?php echo esc_attr( $storage_key ); ?>"
						class="wp-swiper-devices__input"
						data-device="<?php echo esc_attr( $device ); ?>"
						name="wp_swiper_settings[<?php echo esc_attr( $storage_key ); ?>]"
						aria-label="<?php echo esc_attr( $field['label'] . ' — ' . $devices[ $device ][0] ); ?>"
						<?php echo 'desktop' === $device ? '' : 'hidden'; ?>>
						<?php if ( 'desktop' !== $device ) : ?>
							<option value="" <?php selected( $values[ $storage_key ], '' ); ?>><?php esc_html_e( 'Inherit', 'wp-swiper' ); ?></option>
						<?php endif; ?>
						<?php foreach ( $field['choices'] as $choice => $choice_label ) : ?>
							<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $values[ $storage_key ], $choice ); ?>><?php echo esc_html( $choice_label ); ?></option>
						<?php endforeach; ?>
					</select>
		<?php
	}

	/**
	 * A per-device field's input on one device: a choice, an SVG shape, the
	 * collage's order, a ratio or a number.
	 */
	private static function device_input( $field, $values, $device, $storage_key, $devices ) {
		if ( 'select' === $field['type'] ) {
			self::device_select( $field, $values, $device, $storage_key, $devices );
			return;
		}
		?>
				<?php if ( 'svg_shape' === $field['type'] ) : ?>
					<?php // Art's SVG shape: a file per device, the device shown (admin.js shows the box). ?>
					<div class="wp-swiper-devices__input wp-swiper-shape-device" data-device="<?php echo esc_attr( $device ); ?>"<?php echo 'desktop' === $device ? '' : ' hidden'; ?>>
						<?php self::shape_box( 'wp-swiper-' . $storage_key, 'wp_swiper_settings[' . $storage_key . ']', $values[ $storage_key ], $device ); ?>
					</div>
					<?php return; ?>
				<?php endif; ?>
				<?php if ( 'order' === $field['type'] ) : ?>
					<?php // The collage's order: photo IDs, set from the preview or by Shuffle (admin.js). ?>
					<input type="hidden"
						id="wp-swiper-<?php echo esc_attr( $storage_key ); ?>"
						class="wp-swiper-devices__input"
						data-device="<?php echo esc_attr( $device ); ?>"
						name="wp_swiper_settings[<?php echo esc_attr( $storage_key ); ?>]"
						value="<?php echo esc_attr( $values[ $storage_key ] ); ?>">
					<?php return; ?>
				<?php endif; ?>
				<?php if ( 'ratio' === $field['type'] ) : ?>
					<?php // Proportions typed as "4x3"; admin.js shows the inherited one as the placeholder. ?>
					<input type="text"
						id="wp-swiper-<?php echo esc_attr( $storage_key ); ?>"
						class="wp-swiper-devices__input"
						data-device="<?php echo esc_attr( $device ); ?>"
						name="wp_swiper_settings[<?php echo esc_attr( $storage_key ); ?>]"
						value="<?php echo esc_attr( $values[ $storage_key ] ); ?>"
						placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
						inputmode="text" autocomplete="off" spellcheck="false"
						aria-label="<?php echo esc_attr( $field['label'] . ' — ' . $devices[ $device ][0] ); ?>"
						<?php echo 'desktop' === $device ? '' : 'hidden'; ?>>
					<?php return; ?>
				<?php endif; ?>
				<input type="number"
					id="wp-swiper-<?php echo esc_attr( $storage_key ); ?>"
					class="wp-swiper-devices__input"
					data-device="<?php echo esc_attr( $device ); ?>"
					name="wp_swiper_settings[<?php echo esc_attr( $storage_key ); ?>]"
					value="<?php echo esc_attr( $values[ $storage_key ] ); ?>"
					min="<?php echo esc_attr( $field['min'] ); ?>"
					max="<?php echo esc_attr( $field['max'] ); ?>"
					step="<?php echo esc_attr( $field['step'] ); ?>"
					<?php // What an empty desktop value means (`empty` fields); tablet and mobile get theirs from admin.js. ?>
					<?php if ( 'desktop' === $device && ! empty( $field['placeholder'] ) ) : ?>
						placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
					<?php endif; ?>
					aria-label="<?php echo esc_attr( $field['label'] . ' — ' . $devices[ $device ][0] ); ?>"
						<?php echo 'desktop' === $device ? '' : 'hidden'; ?>>
		<?php
	}

	/**
	 * The collage's order: Shuffle, Reset and the fields kept inside it.
	 */
	private static function order_tools( $key, $field, $fields, $values ) {
		?>
			<?php if ( 'order' === $field['type'] ) : ?>
				<?php // For the device shown: a new order at random; back to the larger screen's order and mosaic sizes (desktop: the shuffle, sizes worked out). ?>
				<button type="button" class="button wp-swiper-shuffle">
					<span class="dashicons dashicons-randomize" aria-hidden="true"></span>
					<?php esc_html_e( 'Shuffle', 'wp-swiper' ); ?>
				</button>
				<button type="button" class="button-link wp-swiper-order-reset"><?php esc_html_e( 'Reset', 'wp-swiper' ); ?></button>
				<?php
				// Fields kept inside this one: the shuffle number of the order without
				// one set; the mosaic sizes per device (devices__input: their dot too).
				foreach ( $fields as $inline_key => $inline ) {
					if ( ! isset( $inline['inline_in'] ) || $key !== $inline['inline_in'] ) {
						continue;
					}
					foreach ( WP_Swiper_Settings::device_keys( $inline_key, $inline ) as $inline_device => $inline_storage ) {
						printf(
							'<input type="hidden" id="wp-swiper-%1$s" name="wp_swiper_settings[%1$s]" value="%2$s"%3$s>',
							esc_attr( $inline_storage ),
							esc_attr( $values[ $inline_storage ] ),
							empty( $inline['responsive'] ) ? '' : ' class="wp-swiper-devices__input" data-device="' . esc_attr( $inline_device ) . '"'
						);
					}
				}
				?>
			<?php endif; ?>
		<?php
	}

	/**
	 * The unit select beside a per-device field, one per device.
	 */
	private static function unit_selects( $field, $fields, $values, $devices ) {
		?>
			<?php
			// Unit select on the same row: one per device (shown with its value,
			// tablet and mobile may inherit; every unit is per device: a test checks).
			if ( ! empty( $field['unit'] ) ) :
				$unit = $fields[ $field['unit'] ];
				foreach ( WP_Swiper_Settings::device_keys( $field['unit'], $unit ) as $device => $unit_key ) :
					?>
					<select id="wp-swiper-<?php echo esc_attr( $unit_key ); ?>"
						class="wp-swiper-devices__input wp-swiper-devices__unit"
						data-device="<?php echo esc_attr( $device ); ?>"
						name="wp_swiper_settings[<?php echo esc_attr( $unit_key ); ?>]"
						aria-label="<?php echo esc_attr( $unit['label'] . ' — ' . $devices[ $device ][0] ); ?>"
						<?php echo 'desktop' === $device ? '' : 'hidden'; ?>>
						<?php if ( 'desktop' !== $device ) : ?>
							<option value="" <?php selected( $values[ $unit_key ], '' ); ?>><?php esc_html_e( 'Inherit', 'wp-swiper' ); ?></option>
						<?php endif; ?>
						<?php foreach ( $unit['choices'] as $choice => $choice_label ) : ?>
							<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $values[ $unit_key ], $choice ); ?>><?php echo esc_html( $choice_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php
				endforeach;
			endif;
			?>
		<?php
	}

	/**
	 * A box of four values (a field's `box`, 2026-11-10, as WP Banner's):
	 * Image border's sides, Rounded corners' radii. A frame drawn as they are
	 * (admin-box.js), each side's or corner's number by it, per device as any
	 * field per device (tablet and mobile empty: the larger screen's), the
	 * link in the middle (set together: one number, as before). A slider
	 * (`range`) over it while they are linked.
	 *
	 * @param string $key    The box's first key (the top / top left).
	 * @param array  $field  Its definition.
	 * @param array  $values Saved settings.
	 * @param array  $fields All field definitions.
	 */
	private static function render_box_field( $key, $field, $values, $fields ) {
		$devices = self::devices();
		// Radii at the corners (border_radius, thumbs_radius); widths at the sides.
		$corners = false !== strpos( $key, 'radius' );
		$places  = $corners ? array( 'tl', 'tr', 'br', 'bl' ) : array( 'top', 'right', 'bottom', 'left' );
		$link    = $field['box_link'];
		$linked  = ! empty( $values[ $link ] );
		$titles  = $corners
			? array( __( 'The corners are set together: click to set each on its own', 'wp-swiper' ), __( 'Each corner on its own: click to set them together', 'wp-swiper' ) )
			: array( __( 'The sides are set together: click to set each on its own', 'wp-swiper' ), __( 'Each side on its own: click to set them together', 'wp-swiper' ) );
		$title   = $linked ? $titles[0] : $titles[1];
		?>
		<div class="wp-swiper-field wp-swiper-field--responsive wp-swiper-field--box wp-swiper-field--<?php echo $corners ? 'corners' : 'sides'; ?><?php echo $linked ? ' is-linked' : ''; ?>" data-field="<?php echo esc_attr( $key ); ?>" data-titles="<?php echo esc_attr( wp_json_encode( $titles ) ); ?>"<?php self::effects_attr( $field ); ?>>
			<div class="wp-swiper-field__head">
				<label for="wp-swiper-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<?php self::field_tips( $field ); ?>
				<?php self::device_buttons(); ?>
			</div>
			<div class="wp-swiper-box">
				<span class="wp-swiper-box__frame" aria-hidden="true"></span>
				<?php foreach ( $field['box'] as $i => $part_key ) : ?>
					<?php $part = $fields[ $part_key ]; ?>
					<span class="wp-swiper-box__part wp-swiper-box__part--<?php echo esc_attr( $places[ $i ] ); ?>">
						<?php foreach ( WP_Swiper_Settings::device_keys( $part_key, $part ) as $device => $storage_key ) : ?>
							<input type="number"
								id="wp-swiper-<?php echo esc_attr( $storage_key ); ?>"
								class="wp-swiper-devices__input"
								data-device="<?php echo esc_attr( $device ); ?>"
								data-part="<?php echo (int) $i; ?>"
								name="wp_swiper_settings[<?php echo esc_attr( $storage_key ); ?>]"
								value="<?php echo esc_attr( $values[ $storage_key ] ); ?>"
								min="<?php echo esc_attr( $part['min'] ); ?>"
								max="<?php echo esc_attr( $part['max'] ); ?>"
								step="<?php echo esc_attr( $part['step'] ); ?>"
								aria-label="<?php echo esc_attr( ( 0 === $i ? self::box_first_label( $corners ) : $part['label'] ) . ' — ' . $devices[ $device ][0] ); ?>"
								<?php echo 'desktop' === $device ? '' : 'hidden'; ?>>
						<?php endforeach; ?>
						<span class="wp-swiper-box__unit" aria-hidden="true">px</span>
					</span>
				<?php endforeach; ?>
				<button type="button" class="wp-swiper-box__link" aria-pressed="<?php echo $linked ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $title ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
					<?php echo self::svg_icon( 'border-link.svg', 'wp-swiper-box__link-icon', 'dashicons-admin-links' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG file. ?>
				</button>
				<input type="hidden" class="wp-swiper-box__linked" id="wp-swiper-<?php echo esc_attr( $link ); ?>" name="wp_swiper_settings[<?php echo esc_attr( $link ); ?>]" value="<?php echo $linked ? '1' : '0'; ?>">
			</div>
		</div>
		<?php
	}

	/**
	 * The first value's own name (its field's label says the whole box's).
	 *
	 * @param bool $corners Radii (else border sides).
	 * @return string
	 */
	private static function box_first_label( $corners ) {
		return $corners ? __( 'Top left radius (px)', 'wp-swiper' ) : __( 'Top border width (px)', 'wp-swiper' );
	}
}
