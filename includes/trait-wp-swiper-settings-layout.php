<?php
/**
 * WP_Swiper_Settings: the slides' layout values — the Thumbnails strip,
 * proportions, the collage's order, the separator, gaps and groups.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Layout {

	/**
	 * Thumbnails effect: on which devices the strip is a column left or right
	 * of the slider (Thumbnails position is set per device).
	 *
	 * @param array $settings Slider settings.
	 * @return array [ 'desktop' => bool, 'tablet' => bool, 'mobile' => bool ]
	 */
	public static function thumbs_side( $settings ) {
		return array_map(
			function ( $position ) {
				return in_array( $position, array( 'left', 'right' ), true );
			},
			self::responsive( $settings, 'thumbs_position' )
		);
	}

	/**
	 * Thumbnail proportions on each device: a preset ("4-3") or, with
	 * "Custom", the two numbers of its own fields (per device as well).
	 *
	 * @param array $settings Slider settings.
	 * @return array device => [ width, height ], both above 0.
	 */
	public static function thumbs_ratio( $settings ) {
		$custom = self::responsive( $settings, 'thumbs_ratio_custom' );
		$ratios = array();

		foreach ( self::responsive( $settings, 'thumbs_ratio' ) as $device => $choice ) {
			$ratios[ $device ] = self::ratio_sides( 'custom' === $choice ? $custom[ $device ] : $choice );
		}
		return $ratios;
	}

	/**
	 * Image proportions on each device (Slide effect): [ width, height ], or
	 * false where they are "Off" (the images fill the row there); false
	 * altogether without any. Only for a horizontal row of slides of one
	 * width: not with "Width from image", the wider active slide or as a
	 * background (it fills its block).
	 *
	 * @param array $settings Slider settings.
	 * @return array|false device => [ width, height ] | false
	 */
	public static function slide_ratios( $settings ) {
		if ( 'slide' !== $settings['effect'] || 'horizontal' !== $settings['direction']
			|| self::is_auto_width( $settings ) || self::is_expand( $settings ) || self::is_background( $settings ) ) {
			return false;
		}
		$custom = self::responsive( $settings, 'slide_ratio_custom' );
		$ratios = array();
		foreach ( self::responsive( $settings, 'slide_ratio' ) as $device => $choice ) {
			$ratios[ $device ] = 'off' === $choice ? false : self::ratio_sides( 'custom' === $choice ? $custom[ $device ] : $choice );
		}
		return array_filter( $ratios ) ? $ratios : false;
	}

	/**
	 * The Image proportions a photo stream offers (Lanes, Drift): the photos'
	 * own, or one for all of them.
	 *
	 * @return array choice => label.
	 */
	public static function ratio_choices() {
		return array(
			'original' => __( 'Original', 'wp-swiper' ),
			'1-1'      => '1:1',
			'4-3'      => '4:3',
			'3-2'      => '3:2',
			'16-9'     => '16:9',
			'3-4'      => '3:4',
			'9-16'     => '9:16',
		);
	}

	/**
	 * One of those as width / height; 0 for Original (each photo its own).
	 * Anything else: the field's default.
	 *
	 * @param array  $settings Slider settings.
	 * @param string $key      The field (lanes_ratio, drift_ratio).
	 * @return float
	 */
	public static function photo_ratio( $settings, $key ) {
		$field  = self::fields()[ $key ];
		$choice = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
		if ( ! isset( $field['choices'][ $choice ] ) ) {
			$choice = $field['default'];
		}
		if ( 'original' === $choice ) {
			return 0.0;
		}
		$sides = self::ratio_sides( $choice );
		return round( $sides[0] / $sides[1], 4 );
	}

	/**
	 * The two sides of proportions stored as "4x3" (Custom) or "4-3" (a preset).
	 *
	 * @param string $value Two numbers and a separator.
	 * @return array [ width, height ], both above 0 (4:3 for anything else).
	 */
	private static function ratio_sides( $value ) {
		$ratio = array_map( 'floatval', preg_split( '/[x-]/', (string) $value ) ) + array( 1, 1 );
		return $ratio[0] > 0 && $ratio[1] > 0 ? array( $ratio[0], $ratio[1] ) : array( 4.0, 3.0 );
	}

	/**
	 * Proportions as typed ("4x3", "16 : 9", "2,35×1") in the stored form
	 * "4x3": two numbers from 0.1 to 100, at most two decimals.
	 *
	 * @param string $value Raw input.
	 * @return string '' if it is not two numbers.
	 */
	public static function normalize_ratio( $value ) {
		if ( ! preg_match( '/^\s*(\d+(?:[.,]\d+)?)\s*[x×х:\/*]\s*(\d+(?:[.,]\d+)?)\s*$/iu', (string) $value, $parts ) ) {
			return '';
		}
		$sides = array();
		foreach ( array( $parts[1], $parts[2] ) as $number ) {
			$side = max( 0.1, min( 100, (float) str_replace( ',', '.', $number ) ) );
			// With a point whatever the locale, and no trailing zeros: "2.35", "4".
			$sides[] = rtrim( rtrim( number_format( $side, 2, '.', '' ), '0' ), '.' );
		}
		return implode( 'x', $sides );
	}

	/**
	 * The collage's order on each device as slide indexes: the photos of the
	 * order set, by ID, in its order (a photo twice in the slides: its first
	 * slide); false where none is set (the shuffle). Photos not in it come
	 * after them (frontend.js), so do new ones.
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   The slides shown.
	 * @return array device => int[] | false
	 */
	public static function collage_orders( $settings, $slides ) {
		$orders = array();
		foreach ( self::responsive( $settings, 'collage_order' ) as $device => $value ) {
			$indexes           = self::order_indexes( $value, $slides );
			$orders[ $device ] = $indexes ? $indexes : false;
		}
		return $orders;
	}

	/**
	 * An order as stored (photo IDs) as slide indexes, in its order: each ID
	 * to a slide with it not taken yet; once all of them are (a photo in more
	 * places than it has slides: a template, Art with more windows than
	 * photos, where the order says what each place shows), to its first one
	 * again. IDs no slide has are left out. content.js reals() the same.
	 *
	 * @param string $value  The order (sanitize_order()).
	 * @param array  $slides The slides shown.
	 * @return int[]
	 */
	public static function order_indexes( $value, $slides ) {
		$value = self::sanitize_order( $value );
		if ( '' === $value ) {
			return array();
		}
		$used    = array();
		$indexes = array();
		foreach ( explode( ',', $value ) as $id ) {
			$first = null;
			foreach ( $slides as $index => $slide ) {
				if ( (int) $slide['id'] !== (int) $id ) {
					continue;
				}
				$first = null === $first ? $index : $first;
				if ( ! isset( $used[ $index ] ) ) {
					$used[ $index ] = true;
					$indexes[]      = $index;
					$first          = null;
					break;
				}
			}
			if ( null !== $first ) {
				$indexes[] = $first;
			}
		}
		return $indexes;
	}

	/**
	 * Slide effect with "Continuous scroll".
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_marquee( $settings ) {
		return ! empty( $settings['marquee'] ) && 'slide' === $settings['effect'];
	}

	/**
	 * Whether an attachment is an image (an SVG too, which WordPress itself
	 * does not count as one).
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	public static function is_image( $attachment_id ) {
		return $attachment_id > 0 && 'attachment' === get_post_type( $attachment_id )
			&& 0 === strpos( (string) get_post_mime_type( $attachment_id ), 'image/' );
	}

	/**
	 * The continuous scroll's separator: what it is and its size per device;
	 * false without one (or with "Own image" and no image chosen).
	 *
	 * @param array $settings Slider settings.
	 * @return array|false [ 'type' => 'dot'|'image', 'image' => int, 'size' => [ device => int ], 'spin' => int ]
	 *                     ('spin': an own image's turn in degrees per second; 0 still, always 0 for a dot).
	 */
	public static function separator( $settings ) {
		if ( ! self::is_marquee( $settings ) || empty( $settings['marquee_separator'] ) || 'none' === $settings['marquee_separator'] ) {
			return false;
		}
		$image = (int) $settings['marquee_separator_image'];
		if ( 'image' === $settings['marquee_separator'] && ! self::is_image( $image ) ) {
			return false;
		}
		return array(
			'type'  => $settings['marquee_separator'],
			'image' => 'image' === $settings['marquee_separator'] ? $image : 0,
			'size'  => array_map( 'intval', self::responsive( $settings, 'marquee_separator_size' ) ),
			'spin'  => 'image' === $settings['marquee_separator'] ? max( 0, min( 360, (int) ( $settings['marquee_separator_spin'] ?? 0 ) ) ) : 0,
		);
	}

	/**
	 * Space between the slides per device: the one set, and with a separator
	 * at least its size (so it never covers the images).
	 *
	 * @param array $settings Slider settings.
	 * @return array [ 'desktop' => int, 'tablet' => int, 'mobile' => int ]
	 */
	public static function gaps( $settings ) {
		$gaps      = array_map( 'intval', self::responsive( $settings, 'space_between' ) );
		$separator = self::separator( $settings );
		if ( $separator ) {
			foreach ( $gaps as $device => $gap ) {
				$gaps[ $device ] = max( $gap, $separator['size'][ $device ] );
			}
		}
		return $gaps;
	}

	/**
	 * Slides per group for each device: Slide effect only, and not where the
	 * slider moves one slide at a time anyway (wider active slide, marquee).
	 *
	 * @param array $settings Slider settings.
	 * @return array|false [ 'desktop' => int, 'tablet' => int, 'mobile' => int ]
	 */
	public static function groups( $settings ) {
		if ( 'slide' !== $settings['effect'] || self::is_expand( $settings ) || self::is_marquee( $settings ) ) {
			return false;
		}
		return array_map( 'intval', self::responsive( $settings, 'slides_per_group' ) );
	}

	/**
	 * Visible slides per device in the wider active slide layout: Slides per
	 * view as a whole number, at least 2 (the active one plus a narrow one).
	 *
	 * @param array $settings Slider settings.
	 * @return array [ 'desktop' => int, 'tablet' => int, 'mobile' => int ]
	 */
	public static function expand_visible( $settings ) {
		return array_map(
			function ( $per_view ) {
				return max( 2, (int) round( $per_view ) );
			},
			self::responsive( $settings, 'slides_per_view' )
		);
	}
}
