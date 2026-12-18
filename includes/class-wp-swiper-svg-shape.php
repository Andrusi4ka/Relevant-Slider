<?php
/**
 * Art, Style "SVG shape": the shapes of an SVG file a designer drew, each
 * one a window a photo shows through (class-wp-swiper-art.php, art.js).
 *
 * Only the geometry is kept: the file is read here, in the admin's own
 * request, and what is stored (and shown) are its shapes as plain paths of
 * lines and cubic curves, in numbers from 0 to 1 of the drawing. Nothing of
 * the file itself reaches a page: no scripts, links, styles or images.
 *
 * Which shapes: the drawing's top-level objects (inside a single layer or
 * group that holds everything, the objects in it), each a window; a group
 * is one window of all its shapes. Shapes with no fill (lines, outlines),
 * hidden ones and text are left out. Windows keep the file's stacking order
 * (the later on top). The main window, where the current photo shows, is the
 * one named "main" (its layer's or object's name in the drawing program),
 * else the largest; then those named "2", "3"..., then the others, larger
 * first.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/trait-wp-swiper-svg-shape-windows.php';
require_once __DIR__ . '/trait-wp-swiper-svg-shape-read.php';
require_once __DIR__ . '/trait-wp-swiper-svg-shape-path.php';
require_once __DIR__ . '/trait-wp-swiper-svg-shape-measure.php';

class WP_Swiper_Svg_Shape {

	use WP_Swiper_Svg_Shape_Windows;
	use WP_Swiper_Svg_Shape_Read;
	use WP_Swiper_Svg_Shape_Path;
	use WP_Swiper_Svg_Shape_Measure;

	// The largest file read, bytes.
	const MAX_BYTES = 1048576;
	// The most windows (more in the file: left out, counted in 'over').
	const MAX_SHAPES = 100;
	// The longest path kept for a window, characters.
	const MAX_PATH = 60000;
	// Points per curve when measuring (bounds, area).
	const SAMPLES = 12;

	// Not drawn, or not shapes: their content is left out.
	const SKIP = array( 'defs', 'clippath', 'mask', 'symbol', 'pattern', 'marker', 'metadata', 'title', 'desc', 'style', 'script', 'text', 'image', 'foreignobject', 'use', 'lineargradient', 'radialgradient', 'filter', 'line' );
	// Containers whose content is drawn.
	const GROUPS = array( 'g', 'a', 'switch', 'svg' );
	// Shapes with an inside.
	const SHAPES = array( 'path', 'rect', 'circle', 'ellipse', 'polygon', 'polyline' );

	/**
	 * The value kept for the setting: the shapes as JSON ('' for none). From
	 * the editor: { "name": file name, "svg": the file's text } (read in the
	 * browser) or the file's text; from a slider saved before: the shapes
	 * kept, checked again.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public static function sanitize( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( '<' === $value[0] ) {
			$data = self::parse( $value );
			return $data ? self::encode( $data ) : '';
		}
		$input = json_decode( $value, true );
		if ( ! is_array( $input ) ) {
			return '';
		}
		if ( isset( $input['svg'] ) ) {
			$data = self::parse( (string) $input['svg'], isset( $input['name'] ) ? (string) $input['name'] : '' );
			return $data ? self::encode( $data ) : '';
		}
		$data = self::check( $input );
		return $data ? self::encode( $data ) : '';
	}

	/**
	 * The shapes kept (sanitize()), checked; null for none.
	 *
	 * @param string $value Value kept.
	 * @return array|null { name, w, h, shapes: [ { id, d, box, area, rule, z } ], skipped }
	 */
	public static function decode( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value || '{' !== $value[0] ) {
			return null;
		}
		$input = json_decode( $value, true );
		return is_array( $input ) && ! isset( $input['svg'] ) ? self::check( $input ) : null;
	}

	private static function encode( $data ) {
		return (string) wp_json_encode(
			array(
				'v'       => 1,
				'name'    => $data['name'],
				'w'       => $data['w'],
				'h'       => $data['h'],
				'skipped' => $data['skipped'],
				'over'    => $data['over'],
				'shapes'  => $data['shapes'],
			)
		);
	}

	/**
	 * Shapes kept before, checked as they were made: plain paths (M, L, C, Z
	 * and numbers), boxes of four numbers.
	 *
	 * @param array $input Decoded JSON.
	 * @return array|null
	 */
	private static function check( $input ) {
		if ( empty( $input['shapes'] ) || ! is_array( $input['shapes'] ) ) {
			return null;
		}
		$w = isset( $input['w'] ) ? (float) $input['w'] : 0;
		$h = isset( $input['h'] ) ? (float) $input['h'] : 0;
		if ( $w <= 0 || $h <= 0 ) {
			return null;
		}
		$shapes = array();
		foreach ( array_slice( $input['shapes'], 0, self::MAX_SHAPES ) as $shape ) {
			if ( ! is_array( $shape ) || ! isset( $shape['d'], $shape['box'] ) || ! is_array( $shape['box'] ) || 4 !== count( $shape['box'] ) ) {
				return null;
			}
			$d = (string) $shape['d'];
			if ( strlen( $d ) > self::MAX_PATH || ! preg_match( '/^M(?: (?:[MLCZ]|-?\d+(?:\.\d+)?))+$/', $d ) ) {
				return null;
			}
			$shapes[] = array(
				'id'   => isset( $shape['id'] ) ? self::clean_id( $shape['id'] ) : '',
				'd'    => $d,
				'box'  => array_map( array( __CLASS__, 'round' ), array_map( 'floatval', array_values( $shape['box'] ) ) ),
				'area' => isset( $shape['area'] ) ? self::round( (float) $shape['area'] ) : 0,
				'rule' => isset( $shape['rule'] ) && 'evenodd' === $shape['rule'] ? 'evenodd' : 'nonzero',
				'z'    => isset( $shape['z'] ) ? max( 0, min( 99, (int) $shape['z'] ) ) : count( $shapes ),
			);
		}
		return array(
			'name'    => isset( $input['name'] ) ? self::clean_name( $input['name'] ) : '',
			'w'       => self::round( $w ),
			'h'       => self::round( $h ),
			'skipped' => isset( $input['skipped'] ) ? max( 0, (int) $input['skipped'] ) : 0,
			// Windows over MAX_SHAPES, left out.
			'over'    => ( isset( $input['over'] ) ? max( 0, (int) $input['over'] ) : 0 ) + max( 0, count( $input['shapes'] ) - self::MAX_SHAPES ),
			'shapes'  => $shapes,
		);
	}

	/**
	 * An SVG file's windows (see the class).
	 *
	 * @param string $svg  The file's text.
	 * @param string $name The file's name.
	 * @return array|null As decode(); null when it is no SVG or has no shapes.
	 */
	public static function parse( $svg, $name = '' ) {
		$doc = self::load_svg( (string) $svg );
		if ( ! $doc ) {
			return null;
		}
		$root    = $doc->documentElement;
		$view    = self::view_box( $root );
		$classes = self::stylesheet( $doc );

		list( $windows, $skipped, $over ) = self::read_windows( $root, $classes );
		if ( ! $windows ) {
			return null;
		}
		list( $windows, $all ) = self::measure_windows( $windows, $view[2] && $view[3] );
		if ( ! $windows ) {
			return null;
		}
		// No size of its own: the shapes' bounds.
		if ( ! $view[2] || ! $view[3] ) {
			$view = self::bounds( $all );
			if ( $view[2] <= 0 || $view[3] <= 0 ) {
				return null;
			}
		}
		$shapes = self::window_shapes( $windows, $view );
		if ( ! $shapes ) {
			return null;
		}

		return array(
			'name'    => self::clean_name( $name ),
			'w'       => self::round( $view[2] ),
			'h'       => self::round( $view[3] ),
			'skipped' => $skipped,
			'over'    => $over,
			'shapes'  => self::ordered( $shapes ),
		);
	}

	/**
	 * The file read as XML, safely; null when it is no SVG.
	 *
	 * @param string $svg The file's text.
	 * @return DOMDocument|null
	 */
	private static function load_svg( $svg ) {
		// No entities (they could expand without end); a doctype alone is fine.
		// UTF-8 only (an editor's export): in another encoding (UTF-16) the
		// check for entities could be got round.
		if ( '' === $svg || strlen( $svg ) > self::MAX_BYTES || preg_match( '/<!ENTITY/i', $svg )
			|| false !== strpos( $svg, "\0" ) || ! self::is_utf8( $svg ) ) {
			return null;
		}
		$doc      = new DOMDocument();
		$internal = libxml_use_internal_errors( true );
		// Nothing is fetched from elsewhere (PHP 8 loads no external entities anyway).
		$loader = null;
		if ( PHP_VERSION_ID < 80000 && function_exists( 'libxml_disable_entity_loader' ) ) {
			$loader = libxml_disable_entity_loader( true ); // phpcs:ignore PHPCompatibility.FunctionUse.RemovedFunctions -- PHP 7.
		}
		$loaded = $doc->loadXML( $svg, LIBXML_NONET );
		if ( null !== $loader ) {
			libxml_disable_entity_loader( $loader ); // phpcs:ignore PHPCompatibility.FunctionUse.RemovedFunctions -- PHP 7.
		}
		libxml_clear_errors();
		libxml_use_internal_errors( $internal );
		$root = $loaded ? $doc->documentElement : null;
		if ( ! $root || 'svg' !== strtolower( $root->localName ) ) {
			return null;
		}
		// And once read: no entities declared, whatever the file looked like.
		if ( $doc->doctype && ( $doc->doctype->entities->length || '' !== trim( (string) $doc->doctype->internalSubset ) ) ) {
			return null;
		}
		return $doc;
	}

	/**
	 * The drawing's area: its viewBox, else its width and height.
	 *
	 * @param DOMElement $root The <svg> element.
	 * @return array [ x, y, width, height ]
	 */
	private static function view_box( $root ) {
		$view = self::numbers( $root->getAttribute( 'viewBox' ) );
		if ( 4 === count( $view ) && $view[2] > 0 && $view[3] > 0 ) {
			return $view;
		}
		return array( 0, 0, (float) $root->getAttribute( 'width' ), (float) $root->getAttribute( 'height' ) );
	}

	/**
	 * The windows: the drawing's top-level objects, or inside a single layer
	 * or group that holds everything, its objects.
	 *
	 * @param DOMElement $root    The <svg> element.
	 * @param array      $classes stylesheet().
	 * @return array [ windows: [ { id, parts, rule, z } ], skipped, over ]
	 */
	private static function read_windows( $root, $classes ) {
		$matrix    = array( 1, 0, 0, 1, 0, 0 );
		$inherited = self::style( $root, $classes, array() );
		$container = $root;
		for ( $depth = 0; $depth < 20; $depth++ ) {
			$children = self::drawn_children( $container, $classes, $inherited );
			if ( 1 !== count( $children ) || ! in_array( strtolower( $children[0]->localName ), self::GROUPS, true ) ) {
				break;
			}
			$container = $children[0];
			$matrix    = self::multiply( $matrix, self::transform( $container->getAttribute( 'transform' ) ) );
			$inherited = self::style( $container, $classes, $inherited );
		}

		$windows = array();
		$skipped = 0;
		$over    = 0;
		foreach ( self::drawn_children( $container, $classes, $inherited, $skipped ) as $z => $child ) {
			$parts = array();
			$rule  = null;
			self::collect( $child, $matrix, $inherited, $classes, $parts, $rule, $skipped );
			if ( ! $parts ) {
				continue;
			}
			// More than MAX_SHAPES: left out, and said so (summary()).
			if ( count( $windows ) >= self::MAX_SHAPES ) {
				++$over;
				continue;
			}
			$label     = $child->getAttribute( 'data-name' );
			$label     = '' !== $label ? $label : $child->getAttribute( 'id' );
			$windows[] = array(
				'id'    => self::clean_id( $label ),
				'parts' => $parts,
				'rule'  => $rule ? $rule : 'nonzero',
				'z'     => count( $windows ),
			);
		}
		return array( $windows, $skipped, $over );
	}

	/**
	 * The windows measured (box and area in the drawing's numbers); those
	 * with no size left out.
	 *
	 * @param array $windows read_windows().
	 * @param bool  $sized   Whether the drawing has a size of its own.
	 * @return array [ windows, points of their boxes' corners (only when not sized) ]
	 */
	private static function measure_windows( $windows, $sized ) {
		$all = array();
		foreach ( $windows as $i => $window ) {
			$points = self::sample( $window['parts'] );
			$box    = self::bounds( $points );
			if ( ! $box || ( $box[2] <= 0 && $box[3] <= 0 ) ) {
				unset( $windows[ $i ] );
				continue;
			}
			if ( ! $sized ) {
				$all = array_merge( $all, array( array( $box[0], $box[1] ), array( $box[0] + $box[2], $box[1] + $box[3] ) ) );
			}
			$windows[ $i ]['box']  = $box;
			$windows[ $i ]['area'] = self::area( $window['parts'] );
		}
		return array( $windows, $all );
	}

	/**
	 * The windows written out in numbers of the drawing (0–1); those whose
	 * path is too long left out.
	 *
	 * @param array $windows measure_windows().
	 * @param array $view    The drawing's area [ x, y, width, height ].
	 * @return array
	 */
	private static function window_shapes( $windows, $view ) {
		list( $vx, $vy, $vw, $vh ) = $view;
		$shapes = array();
		foreach ( $windows as $window ) {
			$d = self::path( $window['parts'], $vx, $vy, $vw, $vh );
			if ( strlen( $d ) > self::MAX_PATH ) {
				continue;
			}
			$shapes[] = array(
				'id'   => $window['id'],
				'd'    => $d,
				'box'  => array(
					self::round( ( $window['box'][0] - $vx ) / $vw ),
					self::round( ( $window['box'][1] - $vy ) / $vh ),
					self::round( $window['box'][2] / $vw ),
					self::round( $window['box'][3] / $vh ),
				),
				'area' => self::round( $window['area'] / ( $vw * $vh ) ),
				'rule' => $window['rule'],
				'z'    => $window['z'],
			);
		}
		return $shapes;
	}
}
