<?php
/**
 * Art's SVG shape: reading the file (what is drawn, its style) and its
 * shapes (rect, circle, ellipse, polygon) as parts. Used by
 * WP_Swiper_Svg_Shape, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Svg_Shape_Read {

	/*
	 * Reading the file.
	 */

	/**
	 * The element children of a node that draw something, in order (hidden
	 * ones and those of SKIP left out, the shapes among them counted in
	 * `$skipped`).
	 */
	private static function drawn_children( $node, $classes, $inherited, &$skipped = null ) {
		$list = array();
		foreach ( $node->childNodes as $child ) {
			if ( XML_ELEMENT_NODE !== $child->nodeType ) {
				continue;
			}
			$tag = strtolower( $child->localName );
			if ( in_array( $tag, self::SKIP, true ) ) {
				if ( null !== $skipped && in_array( $tag, array( 'text', 'image', 'use', 'line' ), true ) ) {
					++$skipped;
				}
				continue;
			}
			if ( ! in_array( $tag, self::GROUPS, true ) && ! in_array( $tag, self::SHAPES, true ) ) {
				continue;
			}
			$style = self::style( $child, $classes, $inherited );
			if ( ! self::visible( $style ) ) {
				if ( null !== $skipped ) {
					++$skipped;
				}
				continue;
			}
			$list[] = $child;
		}
		return $list;
	}

	/**
	 * A window's shapes: the element's, or all those in a group, as parts
	 * (subpaths: a start point and segments) in the drawing's numbers.
	 */
	private static function collect( $node, $matrix, $inherited, $classes, &$parts, &$rule, &$skipped ) {
		$style = self::style( $node, $classes, $inherited );
		if ( ! self::visible( $style ) ) {
			++$skipped;
			return;
		}
		$matrix = self::multiply( $matrix, self::transform( $node->getAttribute( 'transform' ) ) );
		$tag    = strtolower( $node->localName );
		if ( in_array( $tag, self::GROUPS, true ) ) {
			foreach ( self::drawn_children( $node, $classes, $style, $skipped ) as $child ) {
				self::collect( $child, $matrix, $style, $classes, $parts, $rule, $skipped );
			}
			return;
		}
		// An outline or a line: no inside to show a photo in.
		if ( 'none' === $style['fill'] ) {
			++$skipped;
			return;
		}
		$shape = self::shape( $node, $tag );
		if ( ! $shape ) {
			return;
		}
		foreach ( $shape as $part ) {
			$parts[] = self::apply( $part, $matrix );
		}
		$rule = 'evenodd' === $style['rule'] ? 'evenodd' : ( $rule ? $rule : 'nonzero' );
	}

	// Whether it is drawn (not hidden, not see-through).
	private static function visible( $style ) {
		return 'none' !== $style['display'] && 'hidden' !== $style['visibility'] && 'collapse' !== $style['visibility'] && $style['opacity'] > 0;
	}

	/**
	 * What of an element's style matters here, as it gets it: its
	 * attributes, then the stylesheet's rules for its classes, then its own
	 * style. Fill, fill-rule and visibility pass on to what it holds.
	 */
	private static function style( $node, $classes, $inherited ) {
		$style = array(
			'fill'       => isset( $inherited['fill'] ) ? $inherited['fill'] : '',
			'rule'       => isset( $inherited['rule'] ) ? $inherited['rule'] : 'nonzero',
			'visibility' => isset( $inherited['visibility'] ) ? $inherited['visibility'] : 'visible',
			'display'    => '',
			'opacity'    => 1,
		);
		$declared = array();
		foreach ( array( 'fill', 'fill-rule', 'clip-rule', 'visibility', 'display', 'opacity', 'fill-opacity' ) as $attribute ) {
			if ( $node->hasAttribute( $attribute ) ) {
				$declared[ $attribute ] = $node->getAttribute( $attribute );
			}
		}
		foreach ( preg_split( '/\s+/', trim( $node->getAttribute( 'class' ) ) ) as $class ) {
			if ( '' !== $class && isset( $classes[ $class ] ) ) {
				$declared = array_merge( $declared, $classes[ $class ] );
			}
		}
		$declared = array_merge( $declared, self::declarations( $node->getAttribute( 'style' ) ) );

		foreach ( $declared as $property => $value ) {
			$value = strtolower( trim( $value ) );
			if ( 'inherit' === $value ) {
				continue;
			}
			if ( 'fill' === $property ) {
				$style['fill'] = 'none' === $value || 'transparent' === $value ? 'none' : 'paint';
			} elseif ( 'fill-rule' === $property ) {
				$style['rule'] = 'evenodd' === $value ? 'evenodd' : 'nonzero';
			} elseif ( 'visibility' === $property || 'display' === $property ) {
				$style[ $property ] = $value;
			} elseif ( 'opacity' === $property || 'fill-opacity' === $property ) {
				$style['opacity'] = min( $style['opacity'], (float) $value );
			}
		}
		return $style;
	}

	/**
	 * The file's stylesheets: for each class, the declarations its rules set
	 * (later rules over earlier ones). Only plain class selectors (".st0"),
	 * as drawing programs write them.
	 */
	private static function stylesheet( $doc ) {
		$classes = array();
		foreach ( $doc->getElementsByTagName( 'style' ) as $node ) {
			$css = preg_replace( '#/\*.*?\*/#s', '', $node->textContent );
			if ( ! preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER ) ) {
				continue;
			}
			foreach ( $rules as $rule ) {
				$declarations = self::declarations( $rule[2] );
				foreach ( explode( ',', $rule[1] ) as $selector ) {
					$selector = trim( $selector );
					if ( preg_match( '/^\.([\w-]+)$/', $selector, $match ) ) {
						$classes[ $match[1] ] = array_merge( isset( $classes[ $match[1] ] ) ? $classes[ $match[1] ] : array(), $declarations );
					}
				}
			}
		}
		return $classes;
	}

	private static function declarations( $css ) {
		$out = array();
		foreach ( explode( ';', (string) $css ) as $declaration ) {
			$pair = explode( ':', $declaration, 2 );
			if ( 2 === count( $pair ) ) {
				$out[ strtolower( trim( $pair[0] ) ) ] = trim( $pair[1] );
			}
		}
		return $out;
	}

	/*
	 * Shapes as parts: [ start x, start y, segments, closed ], each segment
	 * [ 'L', x, y ] or [ 'C', x1, y1, x2, y2, x, y ].
	 */

	private static function shape( $node, $tag ) {
		$num = function ( $name ) use ( $node ) {
			return (float) $node->getAttribute( $name );
		};
		switch ( $tag ) {
			case 'path':
				return self::parse_path( $node->getAttribute( 'd' ) );
			case 'rect':
				return self::rect( $num( 'x' ), $num( 'y' ), $num( 'width' ), $num( 'height' ), $node->hasAttribute( 'rx' ) ? $num( 'rx' ) : null, $node->hasAttribute( 'ry' ) ? $num( 'ry' ) : null );
			case 'circle':
				return self::ellipse( $num( 'cx' ), $num( 'cy' ), $num( 'r' ), $num( 'r' ) );
			case 'ellipse':
				return self::ellipse( $num( 'cx' ), $num( 'cy' ), $num( 'rx' ), $num( 'ry' ) );
			case 'polygon':
			case 'polyline':
				$points = self::numbers( $node->getAttribute( 'points' ) );
				if ( count( $points ) < 6 ) {
					return null;
				}
				$segments = array();
				for ( $i = 2; $i + 1 < count( $points ); $i += 2 ) {
					$segments[] = array( 'L', $points[ $i ], $points[ $i + 1 ] );
				}
				return array( array( $points[0], $points[1], $segments, true ) );
		}
		return null;
	}

	private static function rect( $x, $y, $w, $h, $rx, $ry ) {
		if ( $w <= 0 || $h <= 0 ) {
			return null;
		}
		// One radius set: the other the same; none above half the side.
		$rx = null === $rx ? ( null === $ry ? 0 : $ry ) : $rx;
		$ry = null === $ry ? $rx : $ry;
		$rx = max( 0, min( $rx, $w / 2 ) );
		$ry = max( 0, min( $ry, $h / 2 ) );
		if ( ! $rx || ! $ry ) {
			return array( array( $x, $y, array( array( 'L', $x + $w, $y ), array( 'L', $x + $w, $y + $h ), array( 'L', $x, $y + $h ) ), true ) );
		}
		$k  = 0.5522847498;
		$kx = $rx * $k;
		$ky = $ry * $k;
		$r  = $x + $w;
		$b  = $y + $h;
		return array(
			array(
				$x + $rx,
				$y,
				array(
					array( 'L', $r - $rx, $y ),
					array( 'C', $r - $rx + $kx, $y, $r, $y + $ry - $ky, $r, $y + $ry ),
					array( 'L', $r, $b - $ry ),
					array( 'C', $r, $b - $ry + $ky, $r - $rx + $kx, $b, $r - $rx, $b ),
					array( 'L', $x + $rx, $b ),
					array( 'C', $x + $rx - $kx, $b, $x, $b - $ry + $ky, $x, $b - $ry ),
					array( 'L', $x, $y + $ry ),
					array( 'C', $x, $y + $ry - $ky, $x + $rx - $kx, $y, $x + $rx, $y ),
				),
				true,
			),
		);
	}

	private static function ellipse( $cx, $cy, $rx, $ry ) {
		if ( $rx <= 0 || $ry <= 0 ) {
			return null;
		}
		$kx = $rx * 0.5522847498;
		$ky = $ry * 0.5522847498;
		return array(
			array(
				$cx + $rx,
				$cy,
				array(
					array( 'C', $cx + $rx, $cy + $ky, $cx + $kx, $cy + $ry, $cx, $cy + $ry ),
					array( 'C', $cx - $kx, $cy + $ry, $cx - $rx, $cy + $ky, $cx - $rx, $cy ),
					array( 'C', $cx - $rx, $cy - $ky, $cx - $kx, $cy - $ry, $cx, $cy - $ry ),
					array( 'C', $cx + $kx, $cy - $ry, $cx + $rx, $cy - $ky, $cx + $rx, $cy ),
				),
				true,
			),
		);
	}
}
