<?php
/**
 * Saving the collage's values: the order of photos, a template's sizes and
 * the places of Scattered, Freeform, Overlap and Random mosaic. Used by
 * WP_Swiper_Settings, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Sanitize_Collage {

	/**
	 * A Collage or Art order as stored: photo IDs, positive whole numbers,
	 * comma separated, at most 500. An ID may repeat: with more places than
	 * photos the order says what each place shows (order_indexes()).
	 *
	 * @param string $value Raw input, e.g. "12, 7,30".
	 * @return string "12,7,30"; '' for none.
	 */
	public static function sanitize_order( $value ) {
		$ids = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY ) ) );
		return implode( ',', array_slice( array_values( $ids ), 0, 500 ) );
	}

	/**
	 * A collage template's sizes as stored: the template (one of
	 * COLLAGE_TEMPLATES), a colon and its cuts as a mosaic's
	 * (sanitize_mosaic()), "feature-left:V0.7[0,H0.5[1,2]]". collage.js uses
	 * them while they have the template's places. Or Scattered's, "scatter:"
	 * and its places (sanitize_scatter()); or Freeform's, "freeform:" and its
	 * places (sanitize_freeform()); or Overlap's, "overlap:" and its places
	 * with their layers.
	 *
	 * @param string $value Raw input.
	 * @return string As above; '' when it is not one.
	 */
	public static function sanitize_template_cuts( $value ) {
		if ( ! preg_match( '/^\s*([a-z-]+):(.+)$/s', (string) $value, $match ) ) {
			return '';
		}
		if ( self::COLLAGE_SCATTER === $match[1] ) {
			$cuts = self::sanitize_scatter( $match[2] );
		} elseif ( self::COLLAGE_FREEFORM === $match[1] ) {
			$cuts = self::sanitize_freeform( $match[2] );
		} elseif ( self::COLLAGE_OVERLAP === $match[1] ) {
			$cuts = self::sanitize_freeform( $match[2], true );
		} elseif ( in_array( $match[1], self::COLLAGE_TEMPLATES, true ) ) {
			$cuts = self::sanitize_mosaic( $match[2] );
		} else {
			return '';
		}
		return '' === $cuts ? '' : $match[1] . ':' . $cuts;
	}

	/**
	 * Scattered places as stored (collage.js scatterLayout()): the middle
	 * photo's width x height, then the arms that have photos, each once and
	 * in this order: T (above it), R (right), B (below), L (left), each its
	 * first photo's size and the next ones', each after the way it steps from
	 * the one before, "a" (along the arm) or "o" (outwards):
	 * "1.2x1.6;T0.9x0.6;R1x0.7,a0.8x0.8;L0.85x0.5". Sizes 0.05–20, in no
	 * unit (the collage is scaled to its block); at most 100 places.
	 *
	 * @param string $value Raw input.
	 * @return string As above, sizes to four decimals; '' when it is not one.
	 */
	public static function sanitize_scatter( $value ) {
		$value = preg_replace( '/\s+/', '', (string) $value );
		if ( '' === $value || strlen( $value ) > 4000 ) {
			return '';
		}
		$number = function ( $text ) {
			$size = (float) $text;
			// A dot whatever the locale; no trailing zeros.
			return $size >= 0.05 && $size <= 20 ? rtrim( rtrim( sprintf( '%.4F', $size ), '0' ), '.' ) : null;
		};
		$size   = function ( $text ) use ( $number ) {
			if ( ! preg_match( '/^(\d*\.?\d+)x(\d*\.?\d+)$/', $text, $match ) ) {
				return null;
			}
			$w = $number( $match[1] );
			$h = $number( $match[2] );
			return null === $w || null === $h ? null : $w . 'x' . $h;
		};

		$groups = explode( ';', $value );
		$middle = $size( array_shift( $groups ) );
		if ( null === $middle ) {
			return '';
		}
		$out    = array( $middle );
		$places = 1;
		$arms   = 'TRBL';
		$last   = -1;
		foreach ( $groups as $group ) {
			$arm = '' === $group ? false : strpos( $arms, $group[0] );
			// Each arm once, in order, with a photo at least.
			if ( false === $arm || $arm <= $last ) {
				return '';
			}
			$last  = $arm;
			$steps = explode( ',', substr( $group, 1 ) );
			$first = $size( array_shift( $steps ) );
			if ( null === $first ) {
				return '';
			}
			$arm_out = $arms[ $arm ] . $first;
			++$places;
			foreach ( $steps as $step ) {
				$way  = substr( $step, 0, 1 );
				$next = $size( substr( $step, 1 ) );
				if ( ( 'a' !== $way && 'o' !== $way ) || null === $next ) {
					return '';
				}
				$arm_out .= ',' . $way . $next;
				++$places;
			}
			$out[] = $arm_out;
		}
		return $places > 100 ? '' : implode( ';', $out );
	}

	/**
	 * Freeform places as stored (collage.js freeLayout(), serializeFree()):
	 * the frame's width / height (0.05–20), then each place's x,y,w,h in the
	 * frame's units (its height is 1): "1.8;0.1,0.05,0.5,0.4;0.65,0,0.3,0.45".
	 * x and y -20–20 (a place may run past the frame), w and h 0.005–20; at
	 * least one place, at most 100. Overlap's (`$layers`): each place's
	 * x,y,w,h,z, z its layer (a whole number 0–99, 0 the lowest; 4 numbers:
	 * as it comes in place order, collage.js parseFree()).
	 *
	 * @param string $value  Raw input.
	 * @param bool   $layers Overlap's: with layers.
	 * @return string As above, numbers to four decimals; '' when it is not one.
	 */
	public static function sanitize_freeform( $value, $layers = false ) {
		$value = preg_replace( '/\s+/', '', (string) $value );
		if ( '' === $value || strlen( $value ) > 4000 ) {
			return '';
		}
		// A dot whatever the locale; no trailing zeros.
		$number = function ( $text, $min, $max ) {
			if ( ! preg_match( '/^-?\d*\.?\d+$/', $text ) ) {
				return null;
			}
			$size = (float) $text;
			if ( $size < $min || $size > $max ) {
				return null;
			}
			$out = rtrim( rtrim( sprintf( '%.4F', $size ), '0' ), '.' );
			return '-0' === $out ? '0' : $out;
		};
		$parts  = explode( ';', $value );
		$aspect = $number( array_shift( $parts ), 0.05, 20 );
		if ( null === $aspect || ! $parts || count( $parts ) > 100 || 0.0 === (float) $aspect ) {
			return '';
		}
		$out = array( $aspect );
		foreach ( $parts as $part ) {
			$numbers = explode( ',', $part );
			$layer   = '';
			if ( $layers && 5 === count( $numbers ) ) {
				$layer = array_pop( $numbers );
				if ( ! preg_match( '/^\d{1,2}$/', $layer ) ) {
					return '';
				}
				$layer = ',' . (int) $layer;
			}
			if ( 4 !== count( $numbers ) ) {
				return '';
			}
			$x = $number( $numbers[0], -20, 20 );
			$y = $number( $numbers[1], -20, 20 );
			$w = $number( $numbers[2], 0.005, 20 );
			$h = $number( $numbers[3], 0.005, 20 );
			if ( null === $x || null === $y || null === $w || null === $h ) {
				return '';
			}
			$out[] = $x . ',' . $y . ',' . $w . ',' . $h . $layer;
		}
		return implode( ';', $out );
	}

	/**
	 * Random mosaic cuts as stored: a place's number (0 for the first place),
	 * or a cut, "V" (side by side) or "H" (one over the other), the share of
	 * the first part (0.05–0.95) and the two parts in brackets:
	 * "V0.6[0,H0.5[1,2]]". Every place once, numbered from 0 with none left
	 * out; at most 100 places.
	 *
	 * @param string $value Raw input.
	 * @return string The cuts as above, shares to four decimals; '' when it is not one.
	 */
	public static function sanitize_mosaic( $value ) {
		$value = preg_replace( '/\s+/', '', (string) $value );
		if ( '' === $value || strlen( $value ) > 4000 ) {
			return '';
		}
		$at     = 0;
		$leaves = array();
		$parse  = function () use ( &$parse, &$at, &$leaves, $value ) {
			if ( preg_match( '/\G(\d{1,3})/', $value, $match, 0, $at ) ) {
				$at      += strlen( $match[1] );
				$leaves[] = (int) $match[1];
				return $match[1] === (string) (int) $match[1] ? (string) (int) $match[1] : null;
			}
			if ( ! preg_match( '/\G([VH])(\d*\.?\d+)\[/', $value, $match, 0, $at ) ) {
				return null;
			}
			$at   += strlen( $match[0] );
			$share = (float) $match[2];
			if ( $share < 0.05 || $share > 0.95 ) {
				return null;
			}
			$a = $parse();
			if ( null === $a || ',' !== substr( $value, $at, 1 ) ) {
				return null;
			}
			++$at;
			$b = $parse();
			if ( null === $b || ']' !== substr( $value, $at, 1 ) ) {
				return null;
			}
			++$at;
			// A dot whatever the locale; no trailing zeros.
			$share = rtrim( rtrim( sprintf( '%.4F', $share ), '0' ), '.' );
			return $match[1] . $share . '[' . $a . ',' . $b . ']';
		};
		$tree = $parse();
		if ( null === $tree || strlen( $value ) !== $at || count( $leaves ) > 100 ) {
			return '';
		}
		$sorted = $leaves;
		sort( $sorted );
		return range( 0, count( $leaves ) - 1 ) === $sorted ? $tree : '';
	}
}
