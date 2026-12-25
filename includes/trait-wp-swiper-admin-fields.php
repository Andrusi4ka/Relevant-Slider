<?php
/**
 * The settings form: its blocks and fields from the schema
 * (settings-fields.php), the device switch, the Style tiles and every field
 * type, per device or not. Used by WP_Swiper_Admin, so `self::` is that
 * class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Admin_Fields {

	/**
	 * The devices of the per-device values: label, title and icon.
	 *
	 * @return array device => [ label, title, dashicon ].
	 */
	public static function devices() {
		return array(
			'desktop' => array( __( 'Desktop', 'wp-swiper' ), __( 'Desktop (1025px and wider)', 'wp-swiper' ), 'dashicons-desktop' ),
			'tablet'  => array( __( 'Tablet', 'wp-swiper' ), __( 'Tablet (768–1024px)', 'wp-swiper' ), 'dashicons-tablet' ),
			'mobile'  => array( __( 'Mobile', 'wp-swiper' ), __( 'Mobile (below 768px)', 'wp-swiper' ), 'dashicons-smartphone' ),
		);
	}

	/**
	 * Desktop / tablet / mobile buttons (the preview's): icons only, so the
	 * bar keeps Update on its row (the user's choice); the name for screen
	 * readers, with its widths on hover (title).
	 *
	 * @param string $class Extra class.
	 */
	public static function render_device_switch( $class ) {
		echo '<div class="wp-swiper-segmented wp-swiper-device-switch ' . esc_attr( $class ) . '" role="group" aria-label="' . esc_attr__( 'Device', 'wp-swiper' ) . '">';
		foreach ( self::devices() as $device => $meta ) {
			printf(
				'<button type="button" class="wp-swiper-segmented__btn" data-device="%1$s" title="%2$s" aria-pressed="%3$s"><span class="dashicons %4$s" aria-hidden="true"></span><span class="screen-reader-text">%5$s</span></button>',
				esc_attr( $device ),
				esc_attr( $meta[1] ),
				'desktop' === $device ? 'true' : 'false',
				esc_attr( $meta[2] ),
				esc_html( $meta[0] )
			);
		}
		echo '</div>';
	}

	/**
	 * A field's help text as an "i" icon that shows it on hover and focus.
	 *
	 * @param string $text  Help text.
	 * @param string $class Extra class (the "Contain" variant, admin.js).
	 * @param bool   $hide  Hidden at first.
	 */
	private static function help_tip( $text, $class = '', $hide = false ) {
		printf(
			'<span class="wp-swiper-tip%1$s" tabindex="0" role="img" aria-label="%2$s" data-tip="%2$s"%3$s><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>',
			$class ? ' ' . esc_attr( $class ) : '',
			esc_attr( $text ),
			$hide ? ' hidden' : ''
		);
	}

	/**
	 * A page's fields in its blocks (WP_Swiper_Settings::blocks()): each with
	 * its title, in the block's order; admin.js hides a block once none of its
	 * fields is shown. Fields in no block come after them.
	 *
	 * @param array    $blocks The page's blocks.
	 * @param string[] $keys   The page's fields.
	 * @param array    $fields All field definitions.
	 * @param array    $values Saved settings.
	 */
	private static function render_blocks( $blocks, $keys, $fields, $values ) {
		foreach ( $blocks as $name => $block ) {
			$in = array_values( array_intersect( $block['fields'], $keys ) );
			if ( ! $in ) {
				continue;
			}
			// Another title for some effects (`titles`: effect => title, admin.js).
			printf(
				'<div class="wp-swiper-block" data-block="%s"><h4 class="wp-swiper-subheading"%s>%s</h4>',
				esc_attr( $name ),
				empty( $block['titles'] ) ? '' : ' data-title="' . esc_attr( $block['title'] ) . '" data-titles="' . esc_attr( wp_json_encode( $block['titles'] ) ) . '"',
				esc_html( $block['title'] )
			);
			self::render_fields( $in, $fields, $values );
			echo '</div>';
			$keys = array_diff( $keys, $in );
		}
		self::render_fields( array_values( $keys ), $fields, $values );
	}

	/**
	 * Fields one after another; consecutive ones sharing a "group" sit side
	 * by side in one row.
	 *
	 * @param string[] $keys   Field names, in order.
	 * @param array    $fields All field definitions.
	 * @param array    $values Saved settings.
	 */
	private static function render_fields( $keys, $fields, $values ) {
		$group = null;
		foreach ( $keys as $key ) {
			$field       = $fields[ $key ];
			$field_group = isset( $field['group'] ) ? $field['group'] : null;
			if ( $field_group !== $group ) {
				echo $group ? '</div>' : '';
				echo $field_group ? '<div class="wp-swiper-field-group" data-group="' . esc_attr( $field_group ) . '">' : '';
				$group = $field_group;
			}
			if ( ! empty( $field['box'] ) ) {
				self::render_box_field( $key, $field, $values, $fields );
			} elseif ( ! empty( $field['responsive'] ) ) {
				self::render_responsive_field( $key, $field, $values, $fields );
			} else {
				self::render_field( $key, $field, $values[ $key ] );
			}
			// Values kept with this field and set by script only (inline_hidden):
			// hidden inputs, one per device, after it.
			foreach ( $fields as $inline_key => $inline ) {
				if ( empty( $inline['inline_hidden'] ) || ! isset( $inline['inline_in'] ) || $key !== $inline['inline_in'] ) {
					continue;
				}
				foreach ( WP_Swiper_Settings::device_keys( $inline_key, $inline ) as $storage_key ) {
					printf( '<input type="hidden" id="wp-swiper-%1$s" name="wp_swiper_settings[%1$s]" value="%2$s">', esc_attr( $storage_key ), esc_attr( $values[ $storage_key ] ) );
				}
			}
		}
		echo $group ? '</div>' : '';
	}

	/**
	 * data-effects attribute of a field that applies to some effects only
	 * (admin.js hides it for the others).
	 *
	 * @param array $field Field definition.
	 */
	private static function effects_attr( $field ) {
		if ( ! empty( $field['effects'] ) ) {
			echo ' data-effects="' . esc_attr( implode( ' ', $field['effects'] ) ) . '"';
		}
		// Art: the Styles a field belongs to (admin.js hides it for the others).
		if ( ! empty( $field['styles'] ) ) {
			echo ' data-styles="' . esc_attr( implode( ' ', $field['styles'] ) ) . '"';
		}
	}

	/**
	 * A select's choices as icons (a field's "tiles": assets/images/{tiles}/{choice}.svg),
	 * the select behind them (hidden) keeping the value (admin.js).
	 *
	 * @param array $field   The field.
	 * @param bool  $inherit With an Inherit tile (a responsive field's tablet and mobile).
	 */
	private static function tiles( $field, $inherit ) {
		?>
		<div class="wp-swiper-tiles" role="radiogroup" aria-label="<?php echo esc_attr( $field['label'] ); ?>">
			<?php if ( $inherit ) : ?>
				<button type="button" class="wp-swiper-tiles__tile wp-swiper-tiles__tile--inherit" data-value="" role="radio" aria-checked="false" hidden><?php esc_html_e( 'Inherit', 'wp-swiper' ); ?></button>
			<?php endif; ?>
			<?php foreach ( $field['choices'] as $choice => $choice_label ) : ?>
				<button type="button" class="wp-swiper-tiles__tile" data-value="<?php echo esc_attr( $choice ); ?>" role="radio" aria-checked="false" title="<?php echo esc_attr( $choice_label ); ?>" aria-label="<?php echo esc_attr( $choice_label ); ?>">
					<?php echo self::svg_icon( $field['tiles'] . '/' . $choice . '.svg', 'wp-swiper-tiles__icon', 'dashicons-format-gallery' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG file. ?>
				</button>
			<?php endforeach; ?>
			<?php // Choices to come ("soon"): greyed, not to be picked (no data-value). ?>
			<?php foreach ( isset( $field['soon'] ) ? $field['soon'] : array() as $choice => $choice_label ) : ?>
				<?php /* translators: %s: a Style's name. */ $soon_label = sprintf( __( '%s (coming soon)', 'wp-swiper' ), $choice_label ); ?>
				<span class="wp-swiper-tiles__tile wp-swiper-tiles__tile--soon" title="<?php echo esc_attr( $soon_label ); ?>" aria-label="<?php echo esc_attr( $soon_label ); ?>" aria-disabled="true">
					<?php echo self::svg_icon( $field['tiles'] . '/' . $choice . '.svg', 'wp-swiper-tiles__icon', 'dashicons-format-gallery' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG file. ?>
				</span>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * The tiles in a list that opens under a button, which shows the one
	 * chosen, its icon and name (admin-responsive.js, admin-devices.js).
	 *
	 * @param array $field The field.
	 */
	private static function tiles_dropdown( $field ) {
		?>
		<div class="wp-swiper-tiles-drop">
			<button type="button" class="wp-swiper-tiles-drop__button" aria-haspopup="true" aria-expanded="false" title="<?php echo esc_attr( $field['label'] ); ?>">
				<span class="wp-swiper-tiles-drop__chosen"></span>
				<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
			</button>
			<div class="wp-swiper-tiles-drop__list" hidden>
				<?php self::tiles( $field, false ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Art's SVG shape in small: its windows as drawn (the file's margins left
	 * out), the main one, where the current photo shows, darker.
	 *
	 * @param array $data WP_Swiper_Svg_Shape::decode().
	 * @return string SVG markup.
	 */
	public static function shape_thumb( $data ) {
		$frame  = WP_Swiper_Svg_Shape::frame( $data, true );
		$ratio  = max( 0.1, (float) $frame['ratio'] );
		$shapes = $frame['shapes'];
		// Drawn in the file's stacking order: the later on top.
		$order = array_keys( $shapes );
		usort(
			$order,
			function ( $a, $b ) use ( $shapes ) {
				return $shapes[ $a ]['z'] - $shapes[ $b ]['z'];
			}
		);
		$paths = '';
		foreach ( $order as $index ) {
			$paths .= sprintf(
				'<path d="%s" fill-rule="%s" class="%s"/>',
				esc_attr( $shapes[ $index ]['d'] ),
				esc_attr( $shapes[ $index ]['rule'] ),
				0 === $index ? 'wp-swiper-shape__main' : 'wp-swiper-shape__window'
			);
		}
		// Numbers of the stage (0–1 each way), drawn at its proportions.
		return sprintf(
			'<svg viewBox="0 0 1 1" preserveAspectRatio="none" style="aspect-ratio:%s" aria-hidden="true" focusable="false">%s</svg>',
			esc_attr( (string) $ratio ),
			$paths
		);
	}

	/**
	 * Art's SVG shape field for a device: the shapes kept (their geometry
	 * only); the button reads a file into the value (admin.js), read on the
	 * server when the preview updates or the slider is saved. Tablet and
	 * mobile without a file of their own take the larger screen's.
	 *
	 * @param string $id     The hidden input's id.
	 * @param string $name   Its name.
	 * @param string $value  The shapes kept.
	 * @param string $device Device.
	 */
	private static function shape_box( $id, $name, $value, $device ) {
		$shape   = WP_Swiper_Svg_Shape::decode( $value );
		$summary = ! $shape && 'desktop' !== $device
			? __( 'As on the larger screen: upload a file for this one to change it.', 'wp-swiper' )
			: WP_Swiper_Svg_Shape::summary( $shape );
		?>
		<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<div class="wp-swiper-shape">
			<span class="wp-swiper-shape__thumb"<?php echo $shape ? '' : ' hidden'; ?>><?php echo $shape ? self::shape_thumb( $shape ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from checked numbers. ?></span>
			<span class="wp-swiper-shape__summary"><?php echo esc_html( $summary ); ?></span>
			<span class="wp-swiper-shape__actions">
				<label class="button wp-swiper-shape__choose">
					<?php echo $shape ? esc_html__( 'Replace SVG', 'wp-swiper' ) : esc_html__( 'Upload SVG', 'wp-swiper' ); ?>
					<input type="file" accept=".svg,image/svg+xml" class="screen-reader-text">
				</label>
				<button type="button" class="button-link wp-swiper-shape__remove"<?php echo $shape ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'wp-swiper' ); ?></button>
			</span>
		</div>
		<?php
	}

	/**
	 * A field's help icon, its "Contain" variant and its Lanes / Drift one
	 * (admin.js shows one of them by the effect and Image fit).
	 *
	 * @param array $field Field definition.
	 */
	private static function field_tips( $field ) {
		if ( ! empty( $field['help'] ) ) {
			self::help_tip( $field['help'], 'wp-swiper-help' );
		}
		if ( ! empty( $field['help_contain'] ) ) {
			self::help_tip( $field['help_contain'], 'wp-swiper-help-contain', true );
		}
		if ( ! empty( $field['help_stream'] ) ) {
			self::help_tip( $field['help_stream'], 'wp-swiper-help-stream', true );
		}
	}

	/**
	 * The desktop / tablet / mobile buttons by a per-device field's label
	 * (admin-pages.js: the field, and every other one, shows that device).
	 */
	private static function device_buttons() {
		?>
		<span class="wp-swiper-devices" role="group" aria-label="<?php esc_attr_e( 'Device', 'wp-swiper' ); ?>">
			<?php foreach ( self::devices() as $device => $meta ) : ?>
				<button type="button" class="wp-swiper-devices__btn<?php echo 'desktop' === $device ? ' is-active' : ''; ?>"
					data-device="<?php echo esc_attr( $device ); ?>"
					aria-pressed="<?php echo 'desktop' === $device ? 'true' : 'false'; ?>"
					title="<?php echo esc_attr( $meta[1] ); ?>">
					<span class="dashicons <?php echo esc_attr( $meta[2] ); ?>" aria-hidden="true"></span>
				</button>
			<?php endforeach; ?>
		</span>
		<?php
	}
}
