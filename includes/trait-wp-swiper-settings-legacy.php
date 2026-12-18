<?php
/**
 * WP_Swiper_Settings: the readers of fields that are gone (legacy_*()),
 * read until a slider is saved again (sanitize() drops unknown keys), and
 * the later merge_*() steps of get() (trait-wp-swiper-settings-upgrade.php).
 * The constants they read (OLD_MOBILE_DEFAULTS) are the class's.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Legacy {

	/**
	 * The font weight of the whole slider's captions or descriptions, from a
	 * slider saved while it had one (until 2.8): as stored per slide
	 * (sanitize_font_weights()), for the slides without their own until it is
	 * saved again (the editor moves it into them, admin.js); '' for none.
	 *
	 * @param array  $settings Slider settings.
	 * @param string $text     caption | description.
	 * @return string
	 */
	public static function legacy_font_weights( $settings, $text ) {
		return isset( $settings[ $text . '_weight' ] ) ? self::sanitize_font_weights( (string) $settings[ $text . '_weight' ] ) : '';
	}

	/**
	 * The font size of the whole slider's captions or descriptions, from a
	 * slider saved while it had one (until 2.8): its sizes as stored per
	 * slide (sanitize_font_sizes()), for the slides without their own until
	 * it is saved again (the editor moves it into them, admin.js); '' for none.
	 *
	 * @param array  $settings Slider settings.
	 * @param string $text     caption | description.
	 * @return string
	 */
	public static function legacy_font_sizes( $settings, $text ) {
		if ( ! isset( $settings[ $text . '_font' ] ) || 'custom' !== $settings[ $text . '_font' ] ) {
			return '';
		}
		$sizes = array();
		foreach ( array( '', '_tablet', '_mobile' ) as $suffix ) {
			$sizes[] = isset( $settings[ $text . '_font_size' . $suffix ] ) ? (string) $settings[ $text . '_font_size' . $suffix ] : '';
		}
		if ( '' === $sizes[0] ) {
			$sizes[0] = '16';
		}
		return self::sanitize_font_sizes( $sizes );
	}

	/**
	 * The descriptions' alignment of a slider saved while it had an Alignment
	 * field (until 2.8): center or right still apply to the paragraphs without
	 * their own until it is saved again (the editor moves it into them, admin.js).
	 *
	 * @param array $settings Slider settings.
	 * @return string center | right, or '' (left: none needed)
	 */
	public static function legacy_description_align( $settings ) {
		$align = isset( $settings['description_align'] ) ? $settings['description_align'] : '';
		return in_array( $align, array( 'center', 'right' ), true ) ? $align : '';
	}

	/**
	 * The tag a slider's captions were in while it had one for all (until
	 * 2.8, the Caption page's Tag): for the captions saved then, without
	 * paragraphs or headings of their own. "div" for none.
	 *
	 * @param array $settings Slider settings.
	 * @return string div | p | h1–h6
	 */
	public static function legacy_caption_tag( $settings ) {
		$tag = isset( $settings['caption_tag'] ) ? (string) $settings['caption_tag'] : '';
		return in_array( $tag, array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $tag : 'div';
	}

	/**
	 * Custom thumbnail proportions were two fields (1.2.0), now one ("4x3"):
	 * values saved the old way are put together.
	 *
	 * @param array $values Saved settings, or one effect's saved Layout values.
	 * @return array
	 */
	private static function merge_ratio_fields( $values ) {
		if ( isset( $values['thumbs_ratio_custom'] ) || ! isset( $values['thumbs_ratio_width'], $values['thumbs_ratio_height'] ) ) {
			return $values;
		}
		$ratio = self::normalize_ratio( number_format( (float) $values['thumbs_ratio_width'], 2, '.', '' ) . 'x' . number_format( (float) $values['thumbs_ratio_height'], 2, '.', '' ) );
		if ( '' !== $ratio ) {
			$values['thumbs_ratio_custom'] = $ratio;
		}
		return $values;
	}

	/**
	 * A phone value still at its old default (OLD_MOBILE_DEFAULTS) made empty:
	 * the phone then inherits the larger screen's.
	 *
	 * @param array $values Saved settings, or an effect's Layout values.
	 * @return array
	 */
	public static function inherit_old_mobile_defaults( $values ) {
		foreach ( self::OLD_MOBILE_DEFAULTS as $key => $old ) {
			if ( isset( $values[ $key . '_mobile' ] ) && (string) $old === (string) $values[ $key . '_mobile' ] ) {
				$values[ $key . '_mobile' ] = '';
			}
		}
		return $values;
	}

	/**
	 * Until 3.0 the lightbox image's radius was a number per device, empty
	 * for the slider's own there (Art's Rounded corners for Art). Now a
	 * switch and a radius of its own: the corners it showed, as its own
	 * radius (a smaller screen with the same as the larger one inherits),
	 * the switch on where any is above 0.
	 *
	 * @param array $settings A slider's settings (over the defaults).
	 * @return array
	 */
	public static function merge_lightbox_rounded( $settings ) {
		$fallback = 'art' === $settings['effect'] ? 'art_radius' : 'border_radius';
		$own      = self::responsive( $settings, 'lightbox_radius' );
		$slider   = self::responsive( self::apply_rounded( $settings ), $fallback );
		$shown    = array();
		foreach ( $own as $device => $radius ) {
			$shown[ $device ] = (int) ( '' === $radius ? $slider[ $device ] : $radius );
		}
		$settings['lightbox_border_rounded'] = max( $shown ) > 0;
		if ( $settings['lightbox_border_rounded'] ) {
			$settings['lightbox_radius']        = $shown['desktop'];
			$settings['lightbox_radius_tablet'] = $shown['tablet'] !== $shown['desktop'] ? $shown['tablet'] : '';
			$settings['lightbox_radius_mobile'] = $shown['mobile'] !== $shown['tablet'] ? $shown['mobile'] : '';
		} else {
			$settings['lightbox_radius']        = self::fields()['lightbox_radius']['default'];
			$settings['lightbox_radius_tablet'] = '';
			$settings['lightbox_radius_mobile'] = '';
		}
		return $settings;
	}

	/**
	 * Until Zoom on hover was a setting, Art's photos always zoomed under the
	 * pointer: an Art slider saved before keeps it (and so do its saved
	 * Layout values, layouts['art']).
	 *
	 * @param array $saved A slider's saved settings.
	 * @return array
	 */
	public static function merge_hover_zoom( $saved ) {
		if ( ! is_array( $saved ) || ! $saved ) {
			return $saved;
		}
		if ( ! array_key_exists( 'image_hover_zoom', $saved ) && isset( $saved['effect'] ) && 'art' === $saved['effect'] ) {
			$saved['image_hover_zoom'] = true;
		}
		if ( isset( $saved['layouts']['art'] ) && is_array( $saved['layouts']['art'] ) && ! array_key_exists( 'image_hover_zoom', $saved['layouts']['art'] ) ) {
			$saved['layouts']['art']['image_hover_zoom'] = true;
		}
		return $saved;
	}

	/**
	 * Art's "+ text" Styles (Ring + text, Grid + circle + text, Grid + square
	 * + text; until 3.4): the Style without it and Content in a window in the
	 * middle one (window 1), with what the middle had (art_center_*: on, the
	 * image, its size, the text, its font size, the padding, the background;
	 * their defaults then where none was saved). Ring + text went all around:
	 * no Opening. Also in a saved Layout (layouts[ effect ]).
	 *
	 * @param array $saved A slider's saved settings (or saved Layout values).
	 * @return array
	 */
	public static function merge_art_center( $saved ) {
		if ( ! is_array( $saved ) || ! $saved ) {
			return $saved;
		}
		$texts = array(
			'ring-text'        => 'ring',
			'grid-circle-text' => 'grid-circle',
			'grid-square-text' => 'grid-square',
		);
		if ( isset( $saved['art_style'] ) && is_string( $saved['art_style'] ) && isset( $texts[ $saved['art_style'] ] ) ) {
			if ( 'ring-text' === $saved['art_style'] ) {
				$saved['art_opening'] = false;
			}
			$saved['art_style'] = $texts[ $saved['art_style'] ];
			// The middle's values, else its defaults then (on, 60%, 18px, 12px, none).
			$was = array(
				''            => true,
				'_image'      => 0,
				'_image_size' => 60,
				'_text'       => '',
				'_font_size'  => 18,
				'_padding'    => 12,
				'_bg'         => 'rgba(255,255,255,0)',
			);
			foreach ( $was as $suffix => $default ) {
				$saved[ 'art_content' . $suffix ] = array_key_exists( 'art_center' . $suffix, $saved ) ? $saved[ 'art_center' . $suffix ] : $default;
			}
			foreach ( array( '_image_size', '_font_size', '_padding' ) as $suffix ) {
				foreach ( array( '_tablet', '_mobile' ) as $device ) {
					$saved[ 'art_content' . $suffix . $device ] = isset( $saved[ 'art_center' . $suffix . $device ] ) ? $saved[ 'art_center' . $suffix . $device ] : '';
				}
			}
			$saved['art_content_window']        = 1;
			$saved['art_content_window_tablet'] = '';
			$saved['art_content_window_mobile'] = '';
			$saved['art_content_valign']        = 'center';
		}
		foreach ( array_keys( $saved ) as $key ) {
			if ( 0 === strpos( $key, 'art_center' ) ) {
				unset( $saved[ $key ] );
			}
		}
		return $saved;
	}

	/**
	 * Fields added with a default of their own for some effect (a field's
	 * effect_default): a slider saved before takes that effect's, for its
	 * effect and in its saved Layout values of that effect (layouts[ effect ]).
	 * So Effect shadows' color keeps Coverflow's darker shading (50%, the
	 * others' 15%), as Swiper drew it before it was a setting (3.3).
	 *
	 * @param array $saved A slider's saved settings.
	 * @return array
	 */
	public static function merge_effect_defaults( $saved ) {
		if ( ! is_array( $saved ) || ! $saved ) {
			return $saved;
		}
		if ( isset( $saved['effect'] ) && is_string( $saved['effect'] ) ) {
			$saved += self::effect_defaults( $saved['effect'] );
		}
		if ( isset( $saved['layouts'] ) && is_array( $saved['layouts'] ) ) {
			foreach ( $saved['layouts'] as $effect => $layout ) {
				if ( is_array( $layout ) ) {
					$saved['layouts'][ $effect ] = $layout + self::effect_defaults( (string) $effect );
				}
			}
		}
		return $saved;
	}

	/**
	 * Text mask's Gradient (its own fields for a while, text_mask_gradient_on
	 * and text_mask_gradient) is every effect's now (image_gradient_on,
	 * image_gradient): the slider's, and Text mask's layout.
	 *
	 * @param array $saved Saved settings.
	 * @return array
	 */
	public static function merge_text_mask_gradient( $saved ) {
		if ( ! is_array( $saved ) || ! $saved ) {
			return $saved;
		}
		$move = function ( $values ) {
			foreach ( array( 'text_mask_gradient_on' => 'image_gradient_on', 'text_mask_gradient' => 'image_gradient' ) as $old => $new ) {
				if ( array_key_exists( $old, $values ) && ! array_key_exists( $new, $values ) ) {
					$values[ $new ] = $values[ $old ];
				}
				unset( $values[ $old ] );
			}
			return $values;
		};
		$saved = $move( $saved );
		if ( isset( $saved['layouts']['text-mask'] ) && is_array( $saved['layouts']['text-mask'] ) ) {
			$saved['layouts']['text-mask'] = $move( $saved['layouts']['text-mask'] );
		}
		return $saved;
	}
}
