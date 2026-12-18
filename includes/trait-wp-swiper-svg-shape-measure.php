<?php
/**
 * Art's SVG shape: transforms, measuring the parts (bounds, area), writing
 * them out and cleaning numbers and names. Used by WP_Swiper_Svg_Shape, so
 * `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Svg_Shape_Measure {

	/*
	 * Transforms: [ a, b, c, d, e, f ] as SVG's matrix().
	 */

	public static function transform( $text ) {
		$matrix = array( 1, 0, 0, 1, 0, 0 );
		if ( ! preg_match_all( '/(matrix|translate|scale|rotate|skewX|skewY)\s*\(([^)]*)\)/i', (string) $text, $items, PREG_SET_ORDER ) ) {
			return $matrix;
		}
		foreach ( $items as $item ) {
			$n = self::numbers( $item[2] );
			switch ( strtolower( $item[1] ) ) {
				case 'matrix':
					$next = 6 === count( $n ) ? $n : array( 1, 0, 0, 1, 0, 0 );
					break;
				case 'translate':
					$next = array( 1, 0, 0, 1, isset( $n[0] ) ? $n[0] : 0, isset( $n[1] ) ? $n[1] : 0 );
					break;
				case 'scale':
					$sx   = isset( $n[0] ) ? $n[0] : 1;
					$next = array( $sx, 0, 0, isset( $n[1] ) ? $n[1] : $sx, 0, 0 );
					break;
				case 'rotate':
					$a    = deg2rad( isset( $n[0] ) ? $n[0] : 0 );
					$next = array( cos( $a ), sin( $a ), -sin( $a ), cos( $a ), 0, 0 );
					if ( 3 === count( $n ) ) {
						$next = self::multiply( self::multiply( array( 1, 0, 0, 1, $n[1], $n[2] ), $next ), array( 1, 0, 0, 1, -$n[1], -$n[2] ) );
					}
					break;
				case 'skewx':
					$next = array( 1, 0, tan( deg2rad( isset( $n[0] ) ? $n[0] : 0 ) ), 1, 0, 0 );
					break;
				default:
					$next = array( 1, tan( deg2rad( isset( $n[0] ) ? $n[0] : 0 ) ), 0, 1, 0, 0 );
			}
			$matrix = self::multiply( $matrix, $next );
		}
		return $matrix;
	}

	private static function multiply( $m, $n ) {
		return array(
			$m[0] * $n[0] + $m[2] * $n[1],
			$m[1] * $n[0] + $m[3] * $n[1],
			$m[0] * $n[2] + $m[2] * $n[3],
			$m[1] * $n[2] + $m[3] * $n[3],
			$m[0] * $n[4] + $m[2] * $n[5] + $m[4],
			$m[1] * $n[4] + $m[3] * $n[5] + $m[5],
		);
	}

	private static function apply( $part, $m ) {
		$point = function ( $x, $y ) use ( $m ) {
			return array( $m[0] * $x + $m[2] * $y + $m[4], $m[1] * $x + $m[3] * $y + $m[5] );
		};
		$start    = $point( $part[0], $part[1] );
		$segments = array();
		foreach ( $part[2] as $segment ) {
			if ( 'L' === $segment[0] ) {
				$p          = $point( $segment[1], $segment[2] );
				$segments[] = array( 'L', $p[0], $p[1] );
			} else {
				$a          = $point( $segment[1], $segment[2] );
				$b          = $point( $segment[3], $segment[4] );
				$c          = $point( $segment[5], $segment[6] );
				$segments[] = array( 'C', $a[0], $a[1], $b[0], $b[1], $c[0], $c[1] );
			}
		}
		return array( $start[0], $start[1], $segments, $part[3] );
	}

	/*
	 * Measuring and writing out.
	 */

	// Points along the parts (each closed one as a polygon), for bounds and area.
	private static function sample( $parts ) {
		$points = array();
		foreach ( $parts as $part ) {
			foreach ( self::polygon( $part ) as $point ) {
				$points[] = $point;
			}
		}
		return $points;
	}

	private static function polygon( $part ) {
		$x      = $part[0];
		$y      = $part[1];
		$points = array( array( $x, $y ) );
		foreach ( $part[2] as $s ) {
			if ( 'L' === $s[0] ) {
				$points[] = array( $s[1], $s[2] );
			} else {
				for ( $i = 1; $i <= self::SAMPLES; $i++ ) {
					$t        = $i / self::SAMPLES;
					$u        = 1 - $t;
					$points[] = array(
						$u * $u * $u * $x + 3 * $u * $u * $t * $s[1] + 3 * $u * $t * $t * $s[3] + $t * $t * $t * $s[5],
						$u * $u * $u * $y + 3 * $u * $u * $t * $s[2] + 3 * $u * $t * $t * $s[4] + $t * $t * $t * $s[6],
					);
				}
			}
			$last = end( $points );
			$x    = $last[0];
			$y    = $last[1];
		}
		return $points;
	}

	private static function bounds( $points ) {
		if ( ! $points ) {
			return null;
		}
		$xs = array_column( $points, 0 );
		$ys = array_column( $points, 1 );
		return array( min( $xs ), min( $ys ), max( $xs ) - min( $xs ), max( $ys ) - min( $ys ) );
	}

	// The area inside, about (subpaths turning the other way, holes, take theirs off).
	private static function area( $parts ) {
		$sum = 0;
		foreach ( $parts as $part ) {
			$points = self::polygon( $part );
			$count  = count( $points );
			for ( $i = 0; $i < $count; $i++ ) {
				$a    = $points[ $i ];
				$b    = $points[ ( $i + 1 ) % $count ];
				$sum += $a[0] * $b[1] - $b[0] * $a[1];
			}
		}
		return abs( $sum ) / 2;
	}

	// The parts as path data in numbers of the drawing's area (0–1).
	private static function path( $parts, $vx, $vy, $vw, $vh ) {
		$p   = function ( $x, $y ) use ( $vx, $vy, $vw, $vh ) {
			return self::number( ( $x - $vx ) / $vw ) . ' ' . self::number( ( $y - $vy ) / $vh );
		};
		$out = array();
		foreach ( $parts as $part ) {
			$out[] = 'M ' . $p( $part[0], $part[1] );
			foreach ( $part[2] as $s ) {
				$out[] = 'L' === $s[0] ? 'L ' . $p( $s[1], $s[2] ) : 'C ' . $p( $s[1], $s[2] ) . ' ' . $p( $s[3], $s[4] ) . ' ' . $p( $s[5], $s[6] );
			}
			// Filled either way: each part closed.
			$out[] = 'Z';
		}
		return implode( ' ', $out );
	}

	public static function numbers( $text ) {
		preg_match_all( '/[+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?/', (string) $text, $match );
		return array_map( 'floatval', $match[0] );
	}

	// Five decimals: a hundred-thousandth of the drawing, no trailing zeros.
	private static function number( $value ) {
		$text = rtrim( rtrim( sprintf( '%.5F', $value ), '0' ), '.' );
		return '-0' === $text || '' === $text ? '0' : $text;
	}

	private static function round( $value ) {
		return round( (float) $value, 5 );
	}

	// A layer's or object's name: plain text, short.
	// Whether text is valid UTF-8 (without mbstring too).
	private static function is_utf8( $text ) {
		return function_exists( 'mb_check_encoding' ) ? mb_check_encoding( $text, 'UTF-8' ) : (bool) preg_match( '//u', $text );
	}

	private static function clean_id( $id ) {
		return substr( sanitize_text_field( (string) $id ), 0, 64 );
	}

	private static function clean_name( $name ) {
		return substr( sanitize_file_name( wp_basename( (string) $name ) ), 0, 120 );
	}
}
