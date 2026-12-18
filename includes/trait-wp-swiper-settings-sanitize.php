<?php
/**
 * Saving: sanitize() and the cleaning of each kind of value (font sizes and
 * weights, colors, a position, classes, id and Custom CSS). Texts: the
 * Sanitize_Text trait; the collage's orders and sizes: Sanitize_Collage.
 * Used by WP_Swiper_Settings, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Sanitize {

	/**
	 * Sanitize raw form input against the schema.
	 *
	 * @param array $input Raw $_POST values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		// The effect first: some fields default to its own value (effect_default).
		$chosen = isset( $input['effect'] ) && is_string( $input['effect'] ) && isset( self::fields()['effect']['choices'][ $input['effect'] ] ) ? $input['effect'] : self::fields()['effect']['default'];
		$clean  = array( '_version' => 7 ) + self::sanitize_fields( $input, null, $chosen );

		// Layout values of every effect (see layouts()), sent by the editor as
		// JSON; the chosen effect's are the ones posted as fields.
		// Anything else (a nested array from a forged request): none.
		$layouts = isset( $input['layouts'] ) ? $input['layouts'] : null;
		$layouts = is_string( $layouts ) ? json_decode( $layouts, true ) : $layouts;
		$layouts = is_array( $layouts ) ? $layouts : array();

		$clean['layouts'] = array();
		foreach ( array_keys( self::fields()['effect']['choices'] ) as $effect ) {
			if ( $effect === $clean['effect'] ) {
				$clean['layouts'][ $effect ] = array_intersect_key( $clean, array_flip( self::layout_keys() ) );
			} elseif ( isset( $layouts[ $effect ] ) && is_array( $layouts[ $effect ] ) ) {
				$clean['layouts'][ $effect ] = self::sanitize_fields( $layouts[ $effect ], 'layout', $effect );
			}
		}

		return $clean;
	}

	/**
	 * Sanitize raw values against the schema.
	 *
	 * @param array       $input   Raw values keyed by storage key.
	 * @param string|null $section Only this section's fields (null: all).
	 * @param string|null $effect  The effect they are for: its own defaults (effect_default).
	 * @return array
	 */
	private static function sanitize_fields( $input, $section = null, $effect = null ) {
		$clean = array();
		$own   = null !== $effect ? self::effect_defaults( $effect ) : array();

		foreach ( self::fields() as $key => $field ) {
			if ( null !== $section && $field['section'] !== $section ) {
				continue;
			}
			if ( array_key_exists( $key, $own ) ) {
				$field['default'] = $own[ $key ];
			}
			// Tablet/mobile values of responsive fields: empty inherits.
			foreach ( array_slice( self::device_keys( $key, $field ), 1 ) as $storage_key ) {
				// One value each (a list, from a form made by hand, is none).
				$value                 = isset( $input[ $storage_key ] ) && is_scalar( $input[ $storage_key ] ) ? trim( (string) $input[ $storage_key ] ) : '';
				$clean[ $storage_key ] = self::sanitize_device_value( $value, $field );
			}

			$value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? $input[ $key ] : null;
			// Each type is cleaned by one of the two (an unknown type: not saved).
			self::sanitize_plain_value( $key, $field, $value, $clean );
			self::sanitize_coded_value( $key, $field, $value, $clean );
		}

		return $clean;
	}

	/**
	 * A responsive field's tablet or mobile value as stored: '' inherits the
	 * larger screen's.
	 *
	 * @param string $value Raw input, trimmed.
	 * @param array  $field Its schema.
	 * @return mixed
	 */
	private static function sanitize_device_value( $value, $field ) {
		if ( 'select' === $field['type'] ) {
			$value = array_key_exists( $value, $field['choices'] ) ? $value : '';
		} elseif ( 'ratio' === $field['type'] ) {
			$value = self::normalize_ratio( $value );
		} elseif ( 'order' === $field['type'] ) {
			$value = self::sanitize_order( $value );
		} elseif ( 'mosaic' === $field['type'] ) {
			$value = self::sanitize_mosaic( $value );
		} elseif ( 'cuts' === $field['type'] ) {
			$value = self::sanitize_template_cuts( $value );
		} elseif ( 'svg_shape' === $field['type'] ) {
			// Art's SVG shape of its own on this device ('' : the larger screen's).
			$value = WP_Swiper_Svg_Shape::sanitize( $value );
		} elseif ( '' !== $value ) {
			$value = 'float' === $field['type'] ? round( (float) $value, 2 ) : (int) $value;
			$value = max( $field['min'], min( $field['max'], $value ) );
		}
		return $value;
	}

	/**
	 * A field's value as stored, for the plain types: a box, numbers, a
	 * choice, colors, proportions, classes, a line of text.
	 * Other types: nothing (sanitize_coded_value()).
	 *
	 * @param string     $key   Storage key.
	 * @param array      $field Its schema (default: the effect's own).
	 * @param mixed|null $value Raw input; null when not sent.
	 * @param array      $clean Values so far: this one is added.
	 */
	private static function sanitize_plain_value( $key, $field, $value, &$clean ) {
		switch ( $field['type'] ) {
			case 'checkbox':
				// A box's link (its hidden input always sent, "1" or "0"):
				// not sent at all (a form from before it), as by default.
				if ( null === $value && ! empty( $field['inline_in'] ) && self::is_box_link( $key ) ) {
					$clean[ $key ] = (bool) $field['default'];
					break;
				}
				$clean[ $key ] = ! empty( $value );
				break;

			case 'number':
				// A field that may stay empty on desktop too (`empty`): '' is kept.
				if ( ! empty( $field['empty'] ) && ( null === $value || '' === trim( (string) $value ) ) ) {
					$clean[ $key ] = '';
					break;
				}
				$value         = null === $value ? $field['default'] : (int) $value;
				$clean[ $key ] = max( $field['min'], min( $field['max'], $value ) );
				break;

			case 'float':
				$value         = null === $value ? $field['default'] : round( (float) $value, 2 );
				$clean[ $key ] = max( $field['min'], min( $field['max'], $value ) );
				break;

			case 'select':
				$value         = sanitize_text_field( (string) $value );
				$clean[ $key ] = array_key_exists( $value, $field['choices'] ) ? $value : $field['default'];
				break;

			case 'color':
				$color         = sanitize_hex_color( (string) $value );
				$clean[ $key ] = $color ? $color : $field['default'];
				break;

			case 'alpha_color': // A color with its opacity: "#rrggbb" or "rgba(r,g,b,a)".
				$color         = self::sanitize_slide_color( (string) $value );
				$clean[ $key ] = '' !== $color ? $color : $field['default'];
				break;

			case 'ratio': // Proportions, "4x3".
				$ratio         = self::normalize_ratio( (string) $value );
				$clean[ $key ] = '' !== $ratio ? $ratio : $field['default'];
				break;

			case 'text': // CSS class names: anything else is dropped.
				$clean[ $key ] = self::sanitize_classes( (string) $value );
				break;

			case 'line': // A line of plain text (Text mask's word), no longer than `maxlength`.
				$value         = sanitize_text_field( null === $value ? $field['default'] : (string) $value );
				$clean[ $key ] = isset( $field['maxlength'] ) ? mb_substr( $value, 0, (int) $field['maxlength'] ) : $value;
				break;
		}
	}

	/**
	 * A field's value as stored, for the types with their own format: a
	 * description, a font, an id, Custom CSS, the shuffle, orders and sizes
	 * of the collage, an image, Art's shapes and the gradient. Other types:
	 * nothing
	 * (sanitize_plain_value()).
	 *
	 * @param string     $key   Storage key.
	 * @param array      $field Its schema (default: the effect's own).
	 * @param mixed|null $value Raw input; null when not sent.
	 * @param array      $clean Values so far: this one is added.
	 */
	private static function sanitize_coded_value( $key, $field, $value, &$clean ) {
		switch ( $field['type'] ) {
			case 'editor': // Text from WordPress's editor: a description's markup (links too).
				$clean[ $key ] = self::sanitize_description( (string) $value );
				break;

			case 'font': // A font family as typed (it goes into CSS: WP_Swiper_Fonts::sanitize()).
				$clean[ $key ] = WP_Swiper_Fonts::sanitize( null === $value ? $field['default'] : (string) $value );
				break;

			case 'id': // An HTML id.
				$clean[ $key ] = self::sanitize_id( (string) $value );
				break;

			case 'css': // The slider's Custom CSS (who may save it: WP_Swiper_Admin::save()).
				$clean[ $key ] = self::sanitize_css( null === $value ? '' : (string) $value );
				break;

			case 'seed': // The Collage's shuffle: a whole number from 1.
				$clean[ $key ] = null === $value ? $field['default'] : max( 1, min( 999999, absint( $value ) ) );
				break;

			case 'order': // Photo IDs in their order, "12,7,30"; '' = none.
				$clean[ $key ] = self::sanitize_order( null === $value ? '' : (string) $value );
				break;

			case 'mosaic': // Random mosaic cuts, "V0.6[0,H0.5[1,2]]"; '' = none.
				$clean[ $key ] = self::sanitize_mosaic( null === $value ? '' : (string) $value );
				break;

			case 'cuts': // A template's sizes, "feature-left:V0.7[0,H0.5[1,2]]"; '' = none.
				$clean[ $key ] = self::sanitize_template_cuts( null === $value ? '' : (string) $value );
				break;

			case 'image': // An image of the media library (its ID); 0 = none.
				$clean[ $key ] = self::is_image( absint( $value ) ) ? absint( $value ) : 0;
				break;

			case 'svg_shape': // Art's SVG shape: its shapes' geometry only, as JSON; '' = none.
				$clean[ $key ] = WP_Swiper_Svg_Shape::sanitize( null === $value ? '' : (string) $value );
				break;

			case 'cells': // Art's Grid shapes layout, "4x4:0,0,1,…;1=100"; '' = the default one.
				$clean[ $key ] = WP_Swiper_Art::sanitize_cells( null === $value ? '' : (string) $value );
				break;

			case 'gradient': // The photos' Gradient, "linear;left;#ff0080@0;…" (WP_Swiper_Art::parse_gradient()).
				$gradient      = WP_Swiper_Art::parse_gradient( null === $value ? '' : (string) $value );
				$clean[ $key ] = $gradient ? WP_Swiper_Art::gradient_value( $gradient ) : $field['default'];
				break;
		}
	}

	/**
	 * A slide's own font size (caption or description) as stored: the sizes
	 * on desktop, tablet and mobile, "20,16," (8–200 px; an empty tablet or
	 * mobile one takes the larger screen's, an empty desktop one the plugin's
	 * 16px: ",,14" is a size on mobile only). '' for none (the plugin's size).
	 *
	 * @param mixed $value Raw input: "20,16," or [ desktop, tablet, mobile ].
	 * @return string
	 */
	public static function sanitize_font_sizes( $value ) {
		$parts = is_array( $value ) ? array_values( $value ) : explode( ',', (string) $value );
		$sizes = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$size    = isset( $parts[ $i ] ) ? trim( (string) $parts[ $i ] ) : '';
			$sizes[] = '' === $size || ! is_numeric( $size ) ? '' : (string) max( 8, min( 200, (int) $size ) );
		}
		return '' === implode( '', $sizes ) ? '' : implode( ',', $sizes );
	}

	/**
	 * A slide's own font weight (caption or description) as stored: one for
	 * every screen, "700" (100–900 in hundreds). '' for none (the tag's or the
	 * page's own). A value saved per device ("700,,400", until 2.9) keeps its
	 * desktop weight.
	 *
	 * @param mixed $value Raw input: "700", or the old "700,,400".
	 * @return string
	 */
	public static function sanitize_font_weights( $value ) {
		$parts  = is_array( $value ) ? array_values( $value ) : explode( ',', (string) $value );
		$weight = isset( $parts[0] ) ? trim( (string) $parts[0] ) : '';
		return in_array( $weight, array( '100', '200', '300', '400', '500', '600', '700', '800', '900' ), true ) ? $weight : '';
	}

	/**
	 * A slide's own text color (caption or description) as stored: "#rrggbb"
	 * (or "#rgb"), or "rgba(r,g,b,a)" below full opacity (a full one is kept
	 * as its hex). '' for none or anything else (the Caption / Description
	 * page's color).
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public static function sanitize_slide_color( $value ) {
		$value = strtolower( preg_replace( '/\s+/', '', (string) $value ) );
		$hex   = sanitize_hex_color( $value );
		if ( $hex ) {
			return $hex;
		}
		if ( ! preg_match( '/^rgba\((\d{1,3}),(\d{1,3}),(\d{1,3}),(0|1|0?\.\d+|1\.0+)\)$/', $value, $m ) ) {
			return '';
		}
		$rgb = array_map(
			function ( $channel ) {
				return min( 255, (int) $channel );
			},
			array_slice( $m, 1, 3 )
		);
		$alpha = round( (float) $m[4], 2 );
		if ( $alpha >= 1 ) {
			return vsprintf( '#%02x%02x%02x', $rgb );
		}
		// A dot whatever the locale (PHP 7 prints floats with the locale's).
		return sprintf( 'rgba(%d,%d,%d,%s)', $rgb[0], $rgb[1], $rgb[2], rtrim( rtrim( number_format( $alpha, 2, '.', '' ), '0' ), '.' ) );
	}

	/**
	 * A slide's own image position ("Cover": the point kept in view, on every
	 * device): "x y", percent of its width and height, 0–100 to one decimal.
	 * '' for none (the slider's Image position) or anything else.
	 *
	 * @param string $value Raw input, e.g. "30 72.5".
	 * @return string
	 */
	public static function sanitize_position( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^\s*(\d+(?:\.\d+)?)\s+(\d+(?:\.\d+)?)\s*$/', $value, $match ) ) {
			return '';
		}
		// %F: a dot whatever the locale (PHP 7.4); "30.0" as "30".
		$point = array_map(
			function ( $number ) {
				return rtrim( rtrim( sprintf( '%.1F', min( 100, max( 0, (float) $number ) ) ), '0' ), '.' );
			},
			array( $match[1], $match[2] )
		);
		return $point[0] . ' ' . $point[1];
	}

	/**
	 * Space-separated CSS class names, each run through sanitize_html_class().
	 *
	 * @param string $classes Raw input.
	 * @return string
	 */
	public static function sanitize_classes( $classes ) {
		return implode( ' ', array_unique( array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( $classes ) ) ) ) ) );
	}

	/**
	 * An HTML id: letters, digits, "-" and "_" only, so it also works as a CSS
	 * selector and a link target (#id). Spaces become "-" ("hero slider").
	 *
	 * @param string $id Raw input.
	 * @return string
	 */
	public static function sanitize_id( $id ) {
		return preg_replace( '/[^A-Za-z0-9_-]/', '', preg_replace( '/\s+/', '-', trim( $id ) ) );
	}

	/**
	 * The slider's Custom CSS as typed, safe to print inside a <style> element:
	 * no "<" at all (nothing can close the element or open a tag; CSS needs
	 * it only inside strings), no control characters but tabs and line
	 * breaks, at most CUSTOM_CSS_MAX characters. Not a CSS parser: what the
	 * rules do is up to the one who may write them (unfiltered_html).
	 *
	 * @param string $css Raw input.
	 * @return string
	 */
	public static function sanitize_css( $css ) {
		$css = wp_check_invalid_utf8( str_replace( array( "\r\n", "\r" ), "\n", $css ) );
		$css = preg_replace( '/[\x00-\x08\x0B-\x1F\x7F<]/', '', $css );
		return trim( mb_substr( $css, 0, self::CUSTOM_CSS_MAX ) );
	}
}
