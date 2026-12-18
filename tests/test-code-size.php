<?php
/**
 * The plugin's own PHP stays in small pieces: files of at most 400 lines,
 * functions of at most 60 (the user's rule for every plugin).
 */

class Test_WP_Swiper_Code_Size extends WP_Swiper_TestCase {

	const MAX_FILE     = 400;
	const MAX_FUNCTION = 60;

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
}
