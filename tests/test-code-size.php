<?php
/**
 * The plugin's own PHP and scripts stay in small pieces: files of at most
 * 400 lines, functions of at most 60 (the user's rule for every plugin).
 */

class Test_WP_Swiper_Code_Size extends WP_Swiper_TestCase {

	const MAX_FILE     = 400;
	const MAX_FUNCTION = 60;

	// A wrapper of functions, its own lines only what it declares and binds: a
	// script's ( function () { and an editor part's parts.x = function ( shared ) {.
	const MAX_PART = 80;

	// The site's scripts, not split (the user's decision), file => its lines,
	// its longest function, its longest wrapper. Only ever smaller.
	const LARGE_SCRIPTS = array(
		'art-cells.js'       => array( 476, 145, 50 ),
		'art-text.js'        => array( 447, 138, 80 ),
		'art.js'             => array( 1794, 186, 252 ),
		'collage-layouts.js' => array( 1023, 58, 366 ),
		'collage.js'         => array( 1349, 350, 59 ),
		'drift.js'           => array( 428, 104, 97 ),
		'frontend.js'        => array( 1025, 92, 260 ),
		'lanes.js'           => array( 366, 104, 27 ),
		'preview-art.js'     => array( 980, 62, 180 ),
		'slider.js'          => array( 2293, 108, 388 ),
	);

	/**
	 * The plugin's PHP files, without vendor/ and tests/.
	 *
	 * @return string[]
	 */
	private function files() {
		$files = glob( WP_SWIPER_DIR . '*.php' );
		$all   = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( WP_SWIPER_DIR . 'includes', FilesystemIterator::SKIP_DOTS ) );
		foreach ( $all as $file ) {
			if ( 'php' === $file->getExtension() ) {
				$files[] = $file->getPathname();
			}
		}
		return $files;
	}

	/**
	 * The functions of a file that are too long (closures count as a part of
	 * the function they are in).
	 *
	 * @param string $path File.
	 * @return string[] "name(): lines".
	 */
	private function long_functions( $path ) {
		$tokens = token_get_all( file_get_contents( $path ) );
		$long   = array();
		$line   = 1;
		$open   = null; // The function being read: [ name, its line, braces open ].
		foreach ( $tokens as $i => $token ) {
			$text = is_array( $token ) ? $token[1] : $token;
			if ( ! $open && is_array( $token ) && T_FUNCTION === $token[0] && is_array( $tokens[ $i + 2 ] ) && T_STRING === $tokens[ $i + 2 ][0] ) {
				$open = array( $tokens[ $i + 2 ][1], $line, 0 );
			} elseif ( $open && ( '{' === $text || ( is_array( $token ) && in_array( $token[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) ) {
				++$open[2];
			} elseif ( $open && '}' === $token && 0 === --$open[2] ) {
				$lines = $line - $open[1] + 1;
				if ( $lines > self::MAX_FUNCTION ) {
					$long[] = $open[0] . '(): ' . $lines;
				}
				$open = null;
			}
			$line += substr_count( $text, "\n" );
		}
		return $long;
	}

	public function test_files_and_functions_are_small() {
		$files = $this->files();
		$this->assertGreaterThan( 50, count( $files ) );
		foreach ( $files as $path ) {
			$this->assertLessThanOrEqual( self::MAX_FILE, count( file( $path ) ), $path );
			$this->assertSame( array(), $this->long_functions( $path ), $path );
		}
	}

	/**
	 * A script's lines and its longest function: each one's own lines, those
	 * of the functions inside it aside, and an editor part's lists of shared
	 * names (var x = shared.x; shared.x = x;, the preview's kit.x the same). By the indentation: a function
	 * ends at the first line that closes as its first one is indented.
	 *
	 * @param string $path File.
	 * @return array [ lines, the longest function's own lines, where it starts, the same of the longest wrapper ].
	 */
	private function js_size( $path ) {
		$lines   = file( $path, FILE_IGNORE_NEW_LINES );
		$open    = array(); // The functions being read: [ indentation, line, own lines ].
		$longest = array( 0, 0 );
		$parts   = array( 0, 0 );
		foreach ( $lines as $i => $line ) {
			$indent = strspn( $line, "\t" );
			$last   = count( $open ) - 1;
			if ( $last >= 0 && $open[ $last ][0] === $indent && isset( $line[ $indent ] ) && '}' === $line[ $indent ] ) {
				$done = array_pop( $open );
				$size = array( $done[2] + 1, $done[1] );
				if ( preg_match( '/^(\( function \(|\tparts\.\w+ = )/', $lines[ $done[1] - 1 ] ) ) {
					$parts = max( $parts, $size );
				} else {
					$longest = max( $longest, $size );
				}
			}
			if ( preg_match( '/\bfunction\b[^{}]*\{$/', $line ) ) {
				$open[] = array( $indent, $i + 1, 1 );
			} elseif ( $open && ! preg_match( '/^\s*(var \S+ = (shared|kit)\.[\w$]+;|(shared|kit)\.([\w$]+) = \4;)$/', $line ) ) {
				++$open[ count( $open ) - 1 ][2];
			}
		}
		$this->assertSame( array(), $open, $path );
		return array_merge( array( count( $lines ) ), $longest, $parts );
	}

	public function test_scripts_are_small() {
		$files = glob( WP_SWIPER_DIR . 'assets/js/*.js' );
		$this->assertGreaterThan( 30, count( $files ) );
		foreach ( $files as $path ) {
			$name = basename( $path );
			$max  = self::LARGE_SCRIPTS[ $name ] ?? array( self::MAX_FILE, self::MAX_FUNCTION, self::MAX_PART );
			$size = $this->js_size( $path );
			$this->assertLessThanOrEqual( $max[0], $size[0], "$name: its lines" );
			$this->assertLessThanOrEqual( $max[1], $size[1], "$name: the function at line {$size[2]}" );
			$this->assertLessThanOrEqual( $max[2], $size[3], "$name: the wrapper at line {$size[4]}" );
		}
		// One made small leaves the list.
		foreach ( array_keys( self::LARGE_SCRIPTS ) as $name ) {
			$size = $this->js_size( WP_SWIPER_DIR . 'assets/js/' . $name );
			$this->assertTrue( $size[0] > self::MAX_FILE || $size[1] > self::MAX_FUNCTION || $size[3] > self::MAX_PART, "$name is small now: out of LARGE_SCRIPTS" );
		}
	}
}
