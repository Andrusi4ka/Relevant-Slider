<?php
/**
 * Art's SVG shape: a path's data and arcs as lines and cubic curves. Used
 * by WP_Swiper_Svg_Shape, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Svg_Shape_Path {

	/**
	 * A path's data as parts: every command (relative ones too, H, V, S, Q, T
	 * and arcs) turned into lines and cubic curves. Data that stops making
	 * sense ends the path there, as browsers do.
	 *
	 * @param string $d Path data.
	 * @return array|null
	 */
	public static function parse_path( $d ) {
		$d   = (string) $d;
		$len = strlen( $d );
		// Where the reading is, the parts so far, the current point, the
		// subpath's start, the last curve's second control point (S) and
		// quadratic one (T), the command.
		$s = array(
			'pos'   => 0,
			'parts' => array(),
			'part'  => null,
			'x'     => 0,
			'y'     => 0,
			'sx'    => 0,
			'sy'    => 0,
			'cx'    => null,
			'cy'    => null,
			'qx'    => null,
			'qy'    => null,
			'cmd'   => null,
		);
		while ( $s['pos'] < $len ) {
			if ( ! self::path_command( $d, $s ) ) {
				break;
			}
			$upper    = strtoupper( $s['cmd'] );
			$relative = $s['cmd'] !== $upper;
			if ( 'Z' === $upper ) {
				self::path_close( $s );
				continue;
			}
			$values = self::path_values( $d, $s['pos'], $upper );
			if ( null === $values ) {
				break;
			}
			$ox = $relative ? $s['x'] : 0;
			$oy = $relative ? $s['y'] : 0;
			if ( 'M' === $upper ) {
				self::path_move( $s, $ox + $values[0], $oy + $values[1], $relative );
			} elseif ( 'A' === $upper ) {
				self::path_arc( $s, $values, $ox, $oy );
			} else {
				self::path_segment( $s, $upper, $values, $ox, $oy );
			}
		}
		self::path_finish( $s );
		return $s['parts'] ? $s['parts'] : null;
	}

	/**
	 * The next command letter, if there is one (numbers with none: the last
	 * one again). False where the path stops: nothing more, numbers before
	 * any command or after a Z.
	 */
	private static function path_command( $d, &$s ) {
		if ( preg_match( '/\G[\s,]*([MmLlHhVvCcSsQqTtAaZz])/', $d, $match, 0, $s['pos'] ) ) {
			$s['pos'] += strlen( $match[0] );
			$s['cmd']  = $match[1];
			return true;
		}
		if ( null === $s['cmd'] || preg_match( '/\G[\s,]*$/', $d, $match, 0, $s['pos'] ) ) {
			return false;
		}
		// Numbers after a Z: not a path any more.
		return 'Z' !== strtoupper( $s['cmd'] );
	}

	/**
	 * The command's numbers (an arc's flags are single digits); null when
	 * they run out.
	 */
	private static function path_values( $d, &$pos, $upper ) {
		$args   = array( 'M' => 2, 'L' => 2, 'H' => 1, 'V' => 1, 'C' => 6, 'S' => 4, 'Q' => 4, 'T' => 2, 'A' => 7, 'Z' => 0 );
		$values = array();
		for ( $i = 0; $i < $args[ $upper ]; $i++ ) {
			$pattern = ( 'A' === $upper && ( 3 === $i || 4 === $i ) ) ? '/\G[\s,]*([01])/' : '/\G[\s,]*([+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?)/';
			if ( ! preg_match( $pattern, $d, $match, 0, $pos ) ) {
				return null;
			}
			$pos     += strlen( $match[0] );
			$values[] = ( 'A' === $upper && ( 3 === $i || 4 === $i ) ) ? (int) $match[1] : (float) $match[1];
		}
		return $values;
	}

	// The current part, kept if it draws something.
	private static function path_finish( &$s ) {
		if ( $s['part'] && $s['part'][2] ) {
			$s['parts'][] = $s['part'];
		}
		$s['part'] = null;
	}

	// Z: the part closed, back to its start.
	private static function path_close( &$s ) {
		if ( $s['part'] ) {
			$s['part'][3] = true;
			self::path_finish( $s );
		}
		$s['x']  = $s['sx'];
		$s['y']  = $s['sy'];
		$s['cx'] = null;
		$s['qx'] = null;
	}

	// M: a new part; pairs after it are lines.
	private static function path_move( &$s, $x, $y, $relative ) {
		self::path_finish( $s );
		$s['x']    = $x;
		$s['y']    = $y;
		$s['sx']   = $x;
		$s['sy']   = $y;
		$s['part'] = array( $x, $y, array(), false );
		$s['cmd']  = $relative ? 'l' : 'L';
		$s['cx']   = null;
		$s['qx']   = null;
	}

	// Drawing on after a Z: from where it closed.
	private static function path_start( &$s ) {
		if ( ! $s['part'] ) {
			$s['part'] = array( $s['x'], $s['y'], array(), false );
		}
	}

	// A: the arc as cubic curves.
	private static function path_arc( &$s, $values, $ox, $oy ) {
		$curves = self::arc( $s['x'], $s['y'], $values[0], $values[1], $values[2], $values[3], $values[4], $ox + $values[5], $oy + $values[6] );
		self::path_start( $s );
		foreach ( $curves as $curve ) {
			$s['part'][2][] = $curve;
		}
		$s['x']  = $ox + $values[5];
		$s['y']  = $oy + $values[6];
		$s['cx'] = null;
		$s['qx'] = null;
	}

	// L, H, V as lines; C, S, Q, T as cubic curves.
	private static function path_segment( &$s, $upper, $values, $ox, $oy ) {
		$x = $s['x'];
		$y = $s['y'];
		switch ( $upper ) {
			case 'L':
				$x       = $ox + $values[0];
				$y       = $oy + $values[1];
				$segment = array( 'L', $x, $y );
				break;
			case 'H':
				$x       = $ox + $values[0];
				$segment = array( 'L', $x, $y );
				break;
			case 'V':
				$y       = $oy + $values[0];
				$segment = array( 'L', $x, $y );
				break;
			case 'C':
				$segment = array( 'C', $ox + $values[0], $oy + $values[1], $ox + $values[2], $oy + $values[3], $ox + $values[4], $oy + $values[5] );
				break;
			case 'S':
				$x1      = null === $s['cx'] ? $x : 2 * $x - $s['cx'];
				$y1      = null === $s['cx'] ? $y : 2 * $y - $s['cy'];
				$segment = array( 'C', $x1, $y1, $ox + $values[0], $oy + $values[1], $ox + $values[2], $oy + $values[3] );
				break;
			default: // Q, T.
				list( $segment, $px, $py ) = self::path_quadratic( $s, $upper, $values, $ox, $oy );
		}
		$s['x'] = $x;
		$s['y'] = $y;
		self::path_start( $s );
		$s['part'][2][] = $segment;
		if ( 'C' === $segment[0] ) {
			$s['x'] = $segment[5];
			$s['y'] = $segment[6];
		}
		$s['cx'] = in_array( $upper, array( 'C', 'S' ), true ) ? $segment[3] : null;
		$s['cy'] = in_array( $upper, array( 'C', 'S' ), true ) ? $segment[4] : null;
		$s['qx'] = in_array( $upper, array( 'Q', 'T' ), true ) ? $px : null;
		$s['qy'] = in_array( $upper, array( 'Q', 'T' ), true ) ? $py : null;
	}

	/**
	 * Q or T as a cubic curve.
	 *
	 * @return array [ segment, control x, control y ]
	 */
	private static function path_quadratic( $s, $upper, $values, $ox, $oy ) {
		$x = $s['x'];
		$y = $s['y'];
		if ( 'Q' === $upper ) {
			$px = $ox + $values[0];
			$py = $oy + $values[1];
			$ex = $ox + $values[2];
			$ey = $oy + $values[3];
		} else {
			$px = null === $s['qx'] ? $x : 2 * $x - $s['qx'];
			$py = null === $s['qx'] ? $y : 2 * $y - $s['qy'];
			$ex = $ox + $values[0];
			$ey = $oy + $values[1];
		}
		return array(
			array( 'C', $x + 2 / 3 * ( $px - $x ), $y + 2 / 3 * ( $py - $y ), $ex + 2 / 3 * ( $px - $ex ), $ey + 2 / 3 * ( $py - $ey ), $ex, $ey ),
			$px,
			$py,
		);
	}

	/**
	 * An elliptical arc as cubic curves (SVG's arc rules: radii too small
	 * grow, zero radii are a line), a quarter turn at most each.
	 */
	private static function arc( $x1, $y1, $rx, $ry, $angle, $large, $sweep, $x2, $y2 ) {
		if ( $x1 === $x2 && $y1 === $y2 ) {
			return array();
		}
		$rx = abs( $rx );
		$ry = abs( $ry );
		if ( ! $rx || ! $ry ) {
			return array( array( 'L', $x2, $y2 ) );
		}
		$e = self::arc_ellipse( $x1, $y1, $rx, $ry, $angle, $large, $sweep, $x2, $y2 );

		$count  = max( 1, (int) ceil( abs( $e['delta'] ) / ( M_PI / 2 ) - 1e-9 ) );
		$step   = $e['delta'] / $count;
		$k      = 4 / 3 * tan( $step / 4 );
		$curves = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$t1  = $e['theta'] + $i * $step;
			$t2  = $t1 + $step;
			$p1  = self::arc_point( $e, $t1 );
			$p2  = self::arc_point( $e, $t2 );
			$d1  = self::arc_tangent( $e, $t1 );
			$d2  = self::arc_tangent( $e, $t2 );
			$end = $i === $count - 1 ? array( $x2, $y2 ) : $p2;
			$curves[] = array( 'C', $p1[0] + $k * $d1[0], $p1[1] + $k * $d1[1], $p2[0] - $k * $d2[0], $p2[1] - $k * $d2[1], $end[0], $end[1] );
		}
		return $curves;
	}

	/**
	 * The arc's ellipse (SVG's endpoint to center conversion): its center,
	 * radii (grown if too small), rotation, start angle and the angle it
	 * turns.
	 *
	 * @return array { cx, cy, rx, ry, cos, sin, theta, delta }
	 */
	private static function arc_ellipse( $x1, $y1, $rx, $ry, $angle, $large, $sweep, $x2, $y2 ) {
		$phi = deg2rad( fmod( $angle, 360 ) );
		$cos = cos( $phi );
		$sin = sin( $phi );
		$dx  = ( $x1 - $x2 ) / 2;
		$dy  = ( $y1 - $y2 ) / 2;
		$px  = $cos * $dx + $sin * $dy;
		$py  = -$sin * $dx + $cos * $dy;
		$l   = ( $px * $px ) / ( $rx * $rx ) + ( $py * $py ) / ( $ry * $ry );
		if ( $l > 1 ) {
			$rx *= sqrt( $l );
			$ry *= sqrt( $l );
		}
		$num  = $rx * $rx * $ry * $ry - $rx * $rx * $py * $py - $ry * $ry * $px * $px;
		$den  = $rx * $rx * $py * $py + $ry * $ry * $px * $px;
		$root = $den ? sqrt( max( 0, $num / $den ) ) : 0;
		if ( (bool) $large === (bool) $sweep ) {
			$root = -$root;
		}
		$cxp = $root * $rx * $py / $ry;
		$cyp = -$root * $ry * $px / $rx;

		$theta = self::arc_angle( 1, 0, ( $px - $cxp ) / $rx, ( $py - $cyp ) / $ry );
		$delta = self::arc_angle( ( $px - $cxp ) / $rx, ( $py - $cyp ) / $ry, ( -$px - $cxp ) / $rx, ( -$py - $cyp ) / $ry );
		$delta = fmod( $delta, 2 * M_PI );
		if ( $sweep && $delta < 0 ) {
			$delta += 2 * M_PI;
		} elseif ( ! $sweep && $delta > 0 ) {
			$delta -= 2 * M_PI;
		}
		return array(
			'cx'    => $cos * $cxp - $sin * $cyp + ( $x1 + $x2 ) / 2,
			'cy'    => $sin * $cxp + $cos * $cyp + ( $y1 + $y2 ) / 2,
			'rx'    => $rx,
			'ry'    => $ry,
			'cos'   => $cos,
			'sin'   => $sin,
			'theta' => $theta,
			'delta' => $delta,
		);
	}

	// The angle from one vector to another.
	private static function arc_angle( $ux, $uy, $vx, $vy ) {
		$a = atan2( $uy, $ux );
		$b = atan2( $vy, $vx );
		return $b - $a;
	}

	// The arc's ellipse's point at angle $t.
	private static function arc_point( $e, $t ) {
		$ex = $e['rx'] * cos( $t );
		$ey = $e['ry'] * sin( $t );
		return array( $e['cx'] + $e['cos'] * $ex - $e['sin'] * $ey, $e['cy'] + $e['sin'] * $ex + $e['cos'] * $ey );
	}

	// The arc's ellipse's tangent at angle $t.
	private static function arc_tangent( $e, $t ) {
		$ex = -$e['rx'] * sin( $t );
		$ey = $e['ry'] * cos( $t );
		return array( $e['cos'] * $ex - $e['sin'] * $ey, $e['sin'] * $ex + $e['cos'] * $ey );
	}
}
