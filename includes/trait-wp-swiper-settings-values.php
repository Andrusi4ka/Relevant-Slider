<?php
/**
 * WP_Swiper_Settings: values worked out per device — the lightbox's
 * corners, heights and Height "Auto" — the effects' own defaults and
 * each effect's Layout values.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Values {

	/**
	 * The lightbox image's corners per device: its own radius while Rounded
	 * corners is on, else none.
	 *
	 * @param array $settings A slider's settings.
	 * @return int[] device => px.
	 */
	public static function lightbox_image_radius( $settings ) {
		$radius = self::responsive( $settings, 'lightbox_radius' );
		foreach ( $radius as $device => $px ) {
			$radius[ $device ] = empty( $settings['lightbox_border_rounded'] ) ? 0 : (int) $px;
		}
		return $radius;
	}

	/**
	 * Per device, whether the slider takes its height from its parent block
	 * there (Height unit "Auto") instead of a set Height.
	 *
	 * @param array $settings Slider settings.
	 * @return array [ 'desktop' => bool, 'tablet' => bool, 'mobile' => bool ]
	 */
	public static function auto_heights( $settings ) {
		return array_map(
			function ( $unit ) {
				return 'auto' === $unit;
			},
			self::responsive( $settings, 'height_unit' )
		);
	}

	/**
	 * Whether the slider takes its height from its parent block on some
	 * device (Height unit "Auto" there).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_auto_height( $settings ) {
		return in_array( true, self::auto_heights( $settings ), true );
	}

	/**
	 * Whether it does so on every device.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_auto_height_everywhere( $settings ) {
		return ! in_array( false, self::auto_heights( $settings ), true );
	}

	/**
	 * CSS height per device: the Height in that device's unit, 0 = 500px;
	 * "auto" where the unit is "Auto" (frontend.js sizes the slider there).
	 *
	 * @param array $settings Slider settings.
	 * @return array [ 'desktop' => string, 'tablet' => string, 'mobile' => string ]
	 */
	public static function css_heights( $settings ) {
		$units = self::responsive( $settings, 'height_unit' );
		$css   = array();
		foreach ( self::responsive( $settings, 'height' ) as $device => $height ) {
			if ( 'auto' === $units[ $device ] ) {
				$css[ $device ] = 'auto';
			} else {
				$css[ $device ] = $height ? (int) $height . $units[ $device ] : '500px';
			}
		}
		return $css;
	}

	/**
	 * Height "Auto" for frontend.js: false where no device has it; else
	 * whether each device does.
	 *
	 * @param array $settings Slider settings.
	 * @return array|false [ 'desktop' => bool, 'tablet' => bool, 'mobile' => bool ]
	 */
	public static function fill_config( $settings ) {
		return self::is_auto_height( $settings ) ? self::auto_heights( $settings ) : false;
	}

	/**
	 * The defaults an effect has of its own (fields' effect_default), as
	 * key => value: the Coverflow's darker Effect shadows color.
	 *
	 * @param string $effect An effect.
	 * @return array
	 */
	public static function effect_defaults( $effect ) {
		$own = array();
		foreach ( self::fields() as $key => $field ) {
			if ( isset( $field['effect_default'][ $effect ] ) ) {
				$own[ $key ] = $field['effect_default'][ $effect ];
			}
		}
		return $own;
	}

	/**
	 * A field's default for an effect: its own there, else the field's.
	 *
	 * @param string $key    A field.
	 * @param string $effect An effect.
	 * @return mixed
	 */
	public static function effect_default( $key, $effect ) {
		$own = self::effect_defaults( $effect );
		return array_key_exists( $key, $own ) ? $own[ $key ] : self::fields()[ $key ]['default'];
	}

	/**
	 * Storage keys of the Layout fields: the values each effect keeps its own.
	 *
	 * @return string[]
	 */
	public static function layout_keys() {
		$keys = array();
		foreach ( self::fields() as $key => $field ) {
			if ( 'layout' === $field['section'] ) {
				$keys = array_merge( $keys, array_values( self::device_keys( $key, $field ) ) );
			}
		}
		return $keys;
	}

	/**
	 * Layout values of every effect, for the editor to swap in when the effect
	 * changes: the chosen effect's are the slider's settings; another one's
	 * are those saved for it, or the defaults if it was never used.
	 *
	 * @param array $settings Slider settings (see get()).
	 * @param array $saved    Saved per-effect layouts (settings' "layouts").
	 * @return array effect => [ storage key => value ]
	 */
	public static function layouts( $settings, $saved ) {
		$keys     = array_flip( self::layout_keys() );
		$defaults = array_intersect_key( self::defaults(), $keys );
		$layouts  = array();

		foreach ( array_keys( self::fields()['effect']['choices'] ) as $effect ) {
			if ( $effect === $settings['effect'] ) {
				$layouts[ $effect ] = array_intersect_key( $settings, $keys );
			} elseif ( isset( $saved[ $effect ] ) && is_array( $saved[ $effect ] ) ) {
				// Fields added since it was saved take their defaults.
				$layouts[ $effect ] = array_intersect_key( $saved[ $effect ], $keys ) + $defaults;
			} else {
				// The effect's own defaults (effect_default) over the others.
				$layouts[ $effect ] = array_intersect_key( self::effect_defaults( $effect ), $keys ) + $defaults;
				// Art: Zoom on hover on by default (its photos always had it).
				if ( 'art' === $effect && isset( $defaults['image_hover_zoom'] ) ) {
					$layouts[ $effect ]['image_hover_zoom'] = true;
				}
			}
		}
		return $layouts;
	}
}
