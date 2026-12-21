<?php
/**
 * The beacon (beacon/) in this plugin: that it is on, knows the plugin and
 * finds all that the centre shows. How it works is tested in Success Screens.
 */

class Test_WP_Swiper_Beacon extends WP_Swiper_TestCase {

	public function set_up() {
		parent::set_up();
		// Never the real centre.
		add_filter(
			'pre_http_request',
			function () {
				return new WP_Error( 'test', 'No requests in the tests.' );
			}
		);
		Relevant_Beacon_Loader::boot();
	}

	/**
	 * What the beacon's signal takes from a text.
	 *
	 * @param string $method Of Relevant_Beacon_Signal.
	 * @param string $file   The plugin's file.
	 * @return array
	 */
	private function read( $method, $file ) {
		$reader = new ReflectionMethod( 'Relevant_Beacon_Signal', $method );
		if ( PHP_VERSION_ID < 80100 ) {
			$reader->setAccessible( true );
		}
		return $reader->invoke( null, (string) file_get_contents( WP_SWIPER_DIR . $file ) );
	}

	public function test_the_plugin_is_reported_with_its_centre() {
		$plugin = Relevant_Beacon_Loader::plugins()['wp-swiper'];
		$this->assertSame( array( 'Relevant Slider', WP_Swiper_Roles::EDIT, 'Andrusi4ka/Relevant-Slider' ), array( $plugin['name'], $plugin['capability'], $plugin['repository'] ) );
		$this->assertSame( WP_SWIPER_VERSION, Relevant_Beacon_Hooks::version( $plugin['file'] ) );
		$config = require WP_SWIPER_DIR . 'beacon/config.php';
		$this->assertSame( 32, strlen( base64_decode( $config['public_key'], true ) ) );
		$this->assertStringStartsWith( 'https://raw.githubusercontent.com/Andrusi4ka/', $config['address_file'] );
	}

	public function test_the_plugin_tells_all_the_centre_shows() {
		$header = get_file_data( WP_SWIPER_FILE, array( 'description' => 'Description', 'author' => 'Author' ) );
		$this->assertSame( 'Relevant AS', $header['author'] );
		$this->assertNotSame( '', $header['description'] );
		foreach ( get_file_data( WP_SWIPER_DIR . 'readme.txt', array( 'Requires at least', 'Requires PHP', 'Tested up to' ) ) as $value ) {
			$this->assertMatchesRegularExpression( '/^\d+\.\d+/', $value );
		}
		$changelog = $this->read( 'changelog', 'readme.txt' );
		$this->assertSame( WP_SWIPER_VERSION, $changelog[0]['version'] );
		$this->assertNotEmpty( $changelog[0]['notes'] );
	}

	public function test_its_pictures_and_icon_are_there() {
		$shots = $this->read( 'screenshots', 'README.md' );
		$this->assertNotEmpty( $shots );
		foreach ( $shots as $shot ) {
			$this->assertFileExists( WP_SWIPER_DIR . $shot['path'] );
		}
		// The centre's icon is animated (the pictures slide); still with reduced
		// motion, and no script. The WPBakery icon stays a still copy.
		$icon = (string) file_get_contents( WP_SWIPER_DIR . 'docs/icon.svg' );
		$this->assertStringContainsString( '@keyframes', $icon );
		$this->assertStringContainsString( 'prefers-reduced-motion: reduce', $icon );
		$this->assertStringNotContainsString( '<script', $icon );
		$this->assertStringNotContainsString( '@keyframes', (string) file_get_contents( WP_SWIPER_DIR . 'assets/images/wpbakery-icon.svg' ) );
		// The beacon reads README.md on the site, so it has to be in the zip.
		$this->assertDoesNotMatchRegularExpression( '#^/?README\.md\s+export-ignore#m', (string) file_get_contents( WP_SWIPER_DIR . '.gitattributes' ) );
	}
}
