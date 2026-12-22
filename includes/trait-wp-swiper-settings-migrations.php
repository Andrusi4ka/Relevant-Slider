<?php
/**
 * Older saved sliders brought up to date: the merge_*() steps get() runs
 * on the saved values (and on the other effects' saved Layout values), and
 * the legacy_*() readers of fields that are gone (sanitize() drops unknown
 * keys). Used by WP_Swiper_Settings, so `self::` is that class; the
 * constants they read (OLD_ART_WIDTHS, OLD_MOBILE_DEFAULTS) are there.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Migrations {

	/**
	 * Until 3.0 the overlay's opacity was a field of its own (Overlay opacity
	 * (%), 0 = none) beside a plain color: both as one color with its opacity.
	 *
	 * @param array $saved A slider's saved settings.
	 * @return array
	 */
	public static function merge_overlay_opacity( $saved ) {
		return self::merge_opacity( $saved, 'background_overlay_opacity', 'background_overlay_color' );
	}

	/**
	 * Until 3.0 the caption background's opacity was a field of its own
	 * (Background opacity (%)) beside a plain color: one color with it now.
	 *
	 * @param array $saved A slider's saved settings.
	 * @return array
	 */
	public static function merge_caption_bg_opacity( $saved ) {
		return self::merge_opacity( $saved, 'caption_bg_opacity', 'caption_bg_color' );
	}

	/**
	 * Until 3.0 the cube's shadow was black at an Opacity (%) of its own: one
	 * color with its opacity now.
	 *
	 * @param array $saved A slider's saved settings.
	 * @return array
	 */
	public static function merge_cube_shadow_opacity( $saved ) {
		return self::merge_opacity( $saved, 'cube_shadow_opacity', 'cube_shadow_color' );
	}

	/**
	 * 3.15.1 had Bar width in px or %: px only again (the whole row's width
	 * is Pagination width). A device's width in % is none: the bars share
	 * the row, as they did then (a bar's % of the row seldom limited them).
	 *
	 * @param array $saved A slider's saved settings.
	 * @return array
	 */
	public static function merge_bar_width_unit( $saved ) {
		foreach ( array( '', '_tablet', '_mobile' ) as $suffix ) {
			$unit = 'pagination_progress_width_unit' . $suffix;
			if ( isset( $saved[ $unit ] ) && '%' === $saved[ $unit ] ) {
				$saved[ 'pagination_progress_width' . $suffix ] = '';
			}
			unset( $saved[ $unit ] );
		}
		return $saved;
	}

	/**
	 * Until 3.15 the others' pagination color had its Others' opacity (%)
	 * beside it: one color with its opacity now (no color saved: white).
	 *
	 * @param array $saved A slider's saved settings.
	 * @return array
	 */
	public static function merge_pagination_inactive_opacity( $saved ) {
		return self::merge_opacity( $saved, 'pagination_inactive_opacity', 'pagination_inactive_color', '#ffffff' );
	}

	/**
	 * An opacity field (%) and a plain color beside it as one color with its
	 * opacity (no color saved: black, as both had by default, or $none).
	 *
	 * @param array  $saved   A slider's saved settings.
	 * @param string $opacity The opacity's key (dropped).
	 * @param string $color   The color's key.
	 * @param string $none    The color where none was saved.
	 * @return array
	 */
	private static function merge_opacity( $saved, $opacity, $color, $none = '#000000' ) {
		if ( ! isset( $saved[ $opacity ] ) ) {
			return $saved;
		}
		$hex = isset( $saved[ $color ] ) ? sanitize_hex_color( (string) $saved[ $color ] ) : '';
		$hex = $hex ? strtolower( $hex ) : $none;
		if ( 4 === strlen( $hex ) ) {
			$hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
		}
		$percent           = max( 0, min( 100, (int) $saved[ $opacity ] ) );
		list( $r, $g, $b ) = sscanf( $hex, '#%02x%02x%02x' );
		$saved[ $color ]   = self::sanitize_slide_color( sprintf( 'rgba(%d,%d,%d,%s)', $r, $g, $b, $percent >= 100 ? '1' : self::alpha_text( $percent / 100 ) ) );
		unset( $saved[ $opacity ] );
		return $saved;
	}

	/**
	 * Rounded corners got their switch (as Image border): a slider saved
	 * before it with a radius above 0 on any device has it on, so it shows
	 * as it did; one saved without keeps it off. Art's too (art_rounded): it
	 * always had a radius (14px unless set), so on unless it was 0 on every
	 * device; off, its radius the default again, for when it is turned on.
	 *
	 * @param array $saved A slider's (or an effect's layout) saved settings.
	 * @return array
	 */
	public static function merge_rounded( $saved ) {
		if ( ! $saved ) {
			return $saved;
		}
		if ( ! isset( $saved['border_rounded'] ) ) {
			$rounded = false;
			foreach ( array( 'border_radius', 'border_radius_tablet', 'border_radius_mobile' ) as $key ) {
				if ( isset( $saved[ $key ] ) && '' !== (string) $saved[ $key ] && (int) $saved[ $key ] > 0 ) {
					$rounded = true;
				}
			}
			$saved['border_rounded'] = $rounded;
		}
		if ( ! isset( $saved['art_rounded'] ) ) {
			// Never saved: the default radius, above 0.
			$rounded = ! isset( $saved['art_radius'] ) || '' === (string) $saved['art_radius'] || (int) $saved['art_radius'] > 0;
			foreach ( array( 'art_radius_tablet', 'art_radius_mobile' ) as $key ) {
				if ( isset( $saved[ $key ] ) && '' !== (string) $saved[ $key ] && (int) $saved[ $key ] > 0 ) {
					$rounded = true;
				}
			}
			$saved['art_rounded'] = $rounded;
			if ( ! $rounded ) {
				$saved['art_radius']        = WP_Swiper_Art::fields()['art_radius']['default'];
				$saved['art_radius_tablet'] = '';
				$saved['art_radius_mobile'] = '';
			}
		}
		return $saved;
	}

	/**
	 * Art's Ring opening got its switch (Opening, a block of its own): on
	 * where a slider saved before it had an Opening above 0 on any device,
	 * so it shows as it did; else off (the photos evenly all around, as
	 * before), the size the default again, for when it is turned on.
	 *
	 * @param array $saved A slider's (or an effect's layout) saved settings.
	 * @return array
	 */
	public static function merge_art_opening( $saved ) {
		if ( ! $saved || isset( $saved['art_opening'] ) ) {
			return $saved;
		}
		$open = false;
		foreach ( array( 'art_ring_opening', 'art_ring_opening_tablet', 'art_ring_opening_mobile' ) as $key ) {
			if ( isset( $saved[ $key ] ) && '' !== (string) $saved[ $key ] && (int) $saved[ $key ] > 0 ) {
				$open = true;
			}
		}
		$saved['art_opening'] = $open;
		if ( ! $open ) {
			$saved['art_ring_opening']        = WP_Swiper_Art::fields()['art_ring_opening']['default'];
			$saved['art_ring_opening_tablet'] = '';
			$saved['art_ring_opening_mobile'] = '';
		}
		return $saved;
	}

	/**
	 * Until 3.1 the rings and SVG shape had a Size (their width: px, % of the
	 * column, vh or Auto) and the grids a Height (px, or Auto: square photos);
	 * now one Height (px, vh, %, Auto) for every Style. A saved one, as its
	 * Style used it: a ring's Size is its height (it is square), a shape's
	 * its width over its drawing's proportions; % of the column (a ring as
	 * wide as the column) is Auto now. A grid's px stays; its square photos
	 * are the height they made in a column OLD_ART_WIDTHS wide.
	 *
	 * @param array $saved A slider's (or an effect's layout) saved settings.
	 * @return array
	 */
	public static function merge_art_height( $saved ) {
		if ( ! $saved || isset( $saved['art_height'] ) || ! ( isset( $saved['art_size'] ) || isset( $saved['art_size_unit'] ) || isset( $saved['art_grid_height'] ) || isset( $saved['art_grid_height_unit'] ) ) ) {
			return $saved;
		}
		$style = isset( $saved['art_style'] ) ? (string) $saved['art_style'] : 'ring';
		list( $heights, $units ) = 0 === strpos( $style, 'grid-' ) ? self::old_grid_heights( $saved ) : self::old_ring_heights( $saved, $style );
		// Tablet and mobile: empty where the same as the larger screen's (they inherit it).
		$saved['art_height']      = $heights['desktop'];
		$saved['art_height_unit'] = $units['desktop'];
		$saved['art_height_tablet']      = $heights['tablet'] !== $heights['desktop'] ? $heights['tablet'] : '';
		$saved['art_height_unit_tablet'] = $units['tablet'] !== $units['desktop'] ? $units['tablet'] : '';
		$saved['art_height_mobile']      = $heights['mobile'] !== $heights['tablet'] ? $heights['mobile'] : '';
		$saved['art_height_unit_mobile'] = $units['mobile'] !== $units['tablet'] ? $units['mobile'] : '';
		return $saved;
	}

	/**
	 * An old setting per device as it applied (an empty one: the larger
	 * screen's).
	 *
	 * @param array  $saved   Saved settings.
	 * @param string $key     The setting.
	 * @param mixed  $default Its value where none is saved.
	 * @return array device => value
	 */
	private static function old_per_device( $saved, $key, $default ) {
		$values = array();
		$last   = $default;
		foreach ( array( 'desktop' => '', 'tablet' => '_tablet', 'mobile' => '_mobile' ) as $device => $suffix ) {
			if ( isset( $saved[ $key . $suffix ] ) && '' !== (string) $saved[ $key . $suffix ] ) {
				$last = $saved[ $key . $suffix ];
			}
			$values[ $device ] = $last;
		}
		return $values;
	}

	/**
	 * A grid's old Height per device: its px, or (Auto: square photos) the
	 * height they made in a column OLD_ART_WIDTHS wide.
	 *
	 * @param array $saved Saved settings.
	 * @return array array( heights, units ), device => value
	 */
	private static function old_grid_heights( $saved ) {
		$height  = self::old_per_device( $saved, 'art_grid_height', 500 );
		$unit    = self::old_per_device( $saved, 'art_grid_height_unit', 'auto' );
		$count   = self::old_per_device( $saved, 'art_grid_count', 9 );
		$columns = self::old_per_device( $saved, 'art_grid_columns', 3 );
		$gap     = self::old_per_device( $saved, 'art_gap', 8 );
		$heights = array();
		$units   = array();
		foreach ( array_keys( $height ) as $device ) {
			$units[ $device ] = 'px';
			if ( 'px' === $unit[ $device ] ) {
				$heights[ $device ] = max( 120, min( 2000, (int) $height[ $device ] ) );
				continue;
			}
			$cols = max( 2, min( 6, (int) $columns[ $device ] ) );
			$rows = (int) ceil( max( 2, min( 36, (int) $count[ $device ] ) ) / $cols );
			$step = max( 0, min( 40, (int) $gap[ $device ] ) );
			$cell = ( self::OLD_ART_WIDTHS[ $device ] - ( $cols - 1 ) * $step ) / $cols;
			$heights[ $device ] = max( 120, min( 2000, (int) round( $rows * $cell + ( $rows - 1 ) * $step ) ) );
		}
		return array( $heights, $units );
	}

	/**
	 * A ring's or SVG shape's old Size per device as a Height: a ring's is
	 * its height (it is square), a shape's its width over its drawing's
	 * proportions; % of the column (as wide as the column) is Auto now.
	 *
	 * @param array  $saved Saved settings.
	 * @param string $style The Style.
	 * @return array array( heights, units ), device => value
	 */
	private static function old_ring_heights( $saved, $style ) {
		$size  = self::old_per_device( $saved, 'art_size', 560 );
		$unit  = self::old_per_device( $saved, 'art_size_unit', 'px' );
		$ratio = 1;
		if ( 'shape' === $style ) {
			$shape = WP_Swiper_Art::shape( wp_parse_args( $saved, self::defaults() ) );
			$ratio = $shape && $shape['ratio'] > 0 ? (float) $shape['ratio'] : 1;
		}
		$heights = array();
		$units   = array();
		foreach ( array_keys( $size ) as $device ) {
			$fixed              = in_array( $unit[ $device ], array( 'px', 'vh' ), true );
			$units[ $device ]   = $fixed ? $unit[ $device ] : 'auto';
			$heights[ $device ] = $fixed ? max( 1, (int) round( (int) $size[ $device ] / $ratio ) ) : 560;
		}
		return array( $heights, $units );
	}

	/**
	 * Until the Ring's opening took an image and text together, In the
	 * opening (art_opening_content) showed one: Image, Text or Nothing. The
	 * other one, kept from an earlier choice, is cleared, so it shows as it
	 * did (not something left out then).
	 *
	 * @param array $saved A slider's (or an effect's layout) saved settings.
	 * @return array
	 */
	public static function merge_opening_content( $saved ) {
		if ( ! $saved || ! array_key_exists( 'art_opening_content', $saved ) ) {
			return $saved;
		}
		$content = $saved['art_opening_content'];
		unset( $saved['art_opening_content'] );
		if ( 'image' !== $content ) {
			$saved['art_opening_image'] = 0;
		}
		if ( 'text' !== $content ) {
			$saved['art_opening_text'] = '';
		}
		return $saved;
	}

	/**
	 * The thumbnails' Rounded corners and Frame got their switches: on where
	 * a slider saved before them had a radius above 0 on any device / a frame
	 * wider than 0, so it shows as it did. Off, the radius and width are the
	 * defaults, for when they are turned on.
	 *
	 * @param array $saved A slider's (or an effect's layout) saved settings.
	 * @return array
	 */
	public static function merge_thumbs_switches( $saved ) {
		if ( ! $saved ) {
			return $saved;
		}
		if ( ! isset( $saved['thumbs_rounded'] ) ) {
			$rounded = false;
			foreach ( array( 'thumbs_radius', 'thumbs_radius_tablet', 'thumbs_radius_mobile' ) as $key ) {
				if ( isset( $saved[ $key ] ) && '' !== (string) $saved[ $key ] && (int) $saved[ $key ] > 0 ) {
					$rounded = true;
				}
			}
			$saved['thumbs_rounded'] = $rounded;
			if ( ! $rounded ) {
				$saved['thumbs_radius']        = self::fields()['thumbs_radius']['default'];
				$saved['thumbs_radius_tablet'] = '';
				$saved['thumbs_radius_mobile'] = '';
			}
		}
		if ( ! isset( $saved['thumbs_border'] ) ) {
			// Never saved: the default 1px frame it had.
			$framed                 = ! isset( $saved['thumbs_border_width'] ) || (int) $saved['thumbs_border_width'] > 0;
			$saved['thumbs_border'] = $framed;
			if ( ! $framed ) {
				$saved['thumbs_border_width'] = self::fields()['thumbs_border_width']['default'];
			}
		}
		return $saved;
	}
}
