<?php
/**
 * Art's SVG shape: the windows in the order photos fill them, the editor's
 * line about the file and the windows for a page. Used by
 * WP_Swiper_Svg_Shape, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Svg_Shape_Windows {

	/**
	 * The windows in the order photos fill them: "main" (else the largest),
	 * then those named with a number, by it, then the others, larger first.
	 * Their stacking ("z") stays the file's.
	 *
	 * @param array $shapes Shapes.
	 * @return array
	 */
	public static function ordered( $shapes ) {
		$main = null;
		foreach ( $shapes as $i => $shape ) {
			if ( 'main' === strtolower( $shape['id'] ) ) {
				$main = $i;
				break;
			}
		}
		if ( null === $main ) {
			$largest = -1;
			foreach ( $shapes as $i => $shape ) {
				if ( $shape['area'] > $largest ) {
					$largest = $shape['area'];
					$main    = $i;
				}
			}
		}
		$first = $shapes[ $main ];
		unset( $shapes[ $main ] );
		$rest = array_values( $shapes );
		usort(
			$rest,
			function ( $a, $b ) {
				$na = preg_match( '/^\d+$/', $a['id'] ) ? (int) $a['id'] : null;
				$nb = preg_match( '/^\d+$/', $b['id'] ) ? (int) $b['id'] : null;
				if ( null !== $na || null !== $nb ) {
					if ( null === $na ) {
						return 1;
					}
					if ( null === $nb ) {
						return -1;
					}
					if ( $na !== $nb ) {
						return $na < $nb ? -1 : 1;
					}
				}
				if ( $a['area'] !== $b['area'] ) {
					return $a['area'] > $b['area'] ? -1 : 1;
				}
				return $a['z'] - $b['z'];
			}
		);
		return array_merge( array( $first ), $rest );
	}

	/**
	 * A line for the editor: the file and how many windows it gave.
	 *
	 * @param array|null $data decode().
	 * @return string
	 */
	public static function summary( $data ) {
		if ( ! $data ) {
			return __( 'No shape yet: upload an SVG file.', 'wp-swiper' );
		}
		$count = count( $data['shapes'] );
		/* translators: %d: number of shapes. */
		$text = sprintf( _n( '%d shape', '%d shapes', $count, 'wp-swiper' ), $count );
		if ( $data['skipped'] ) {
			/* translators: %d: number of objects left out. */
			$text .= ', ' . sprintf( _n( '%d object left out (no fill, hidden or text)', '%d objects left out (no fill, hidden or text)', $data['skipped'], 'wp-swiper' ), $data['skipped'] );
		}
		if ( ! empty( $data['over'] ) ) {
			/* translators: 1: number of shapes left out, 2: the most shapes kept. */
			$text .= ', ' . sprintf( _n( '%1$d more left out: at most %2$d shapes', '%1$d more left out: at most %2$d shapes', $data['over'], 'wp-swiper' ), $data['over'], self::MAX_SHAPES );
		}
		return '' !== $data['name'] ? $data['name'] . ': ' . $text : $text;
	}

	/**
	 * The windows for a page: in numbers (0–1) of the drawing's area, or with
	 * `$crop` of the shapes' bounds (the empty margins of the file left out),
	 * and the area's proportions (width / height).
	 *
	 * @param array $data decode().
	 * @param bool  $crop The shapes' bounds only.
	 * @return array { ratio, shapes: [ { d, box, rule, z } ] }
	 */
	public static function frame( $data, $crop ) {
		$x0 = 0;
		$y0 = 0;
		$fw = 1;
		$fh = 1;
		if ( $crop ) {
			$x1 = INF;
			$y1 = INF;
			$x2 = -INF;
			$y2 = -INF;
			foreach ( $data['shapes'] as $shape ) {
				$x1 = min( $x1, $shape['box'][0] );
				$y1 = min( $y1, $shape['box'][1] );
				$x2 = max( $x2, $shape['box'][0] + $shape['box'][2] );
				$y2 = max( $y2, $shape['box'][1] + $shape['box'][3] );
			}
			if ( $x2 > $x1 && $y2 > $y1 ) {
				$x0 = $x1;
				$y0 = $y1;
				$fw = $x2 - $x1;
				$fh = $y2 - $y1;
			}
		}
		$shapes = array();
		foreach ( $data['shapes'] as $shape ) {
			$xy       = 0;
			$d        = preg_replace_callback(
				'/-?\d+(?:\.\d+)?/',
				function ( $match ) use ( &$xy, $x0, $y0, $fw, $fh ) {
					$value = (float) $match[0];
					$value = 0 === $xy++ % 2 ? ( $value - $x0 ) / $fw : ( $value - $y0 ) / $fh;
					return self::number( $value );
				},
				$shape['d']
			);
			$shapes[] = array(
				'd'    => $d,
				'box'  => array(
					self::round( ( $shape['box'][0] - $x0 ) / $fw ),
					self::round( ( $shape['box'][1] - $y0 ) / $fh ),
					self::round( $shape['box'][2] / $fw ),
					self::round( $shape['box'][3] / $fh ),
				),
				'rule' => $shape['rule'],
				'z'    => $shape['z'],
			);
		}
		return array(
			'ratio'  => self::round( ( $fw * $data['w'] ) / ( $fh * $data['h'] ) ),
			'shapes' => $shapes,
		);
	}
}
