<?php
/**
 * Updates from GitHub releases (wp_swiper_updates()): never for a git working
 * copy, because an update replaces the whole plugin folder and would wipe the
 * work in progress (wp_swiper_is_working_copy()).
 */

class Test_WP_Swiper_Updates extends WP_Swiper_TestCase {

	const FACTORY = 'YahnisElsts\PluginUpdateChecker\v5\PucFactory';

	public function tear_down() {
		remove_all_filters( 'wp_swiper_is_working_copy' );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	public function test_a_folder_with_git_is_a_working_copy() {
		$this->assertSame( file_exists( WP_SWIPER_DIR . '.git' ), wp_swiper_is_working_copy() );

		add_filter( 'wp_swiper_is_working_copy', '__return_true' );
		$this->assertTrue( wp_swiper_is_working_copy() );
		remove_all_filters( 'wp_swiper_is_working_copy' );

		add_filter( 'wp_swiper_is_working_copy', '__return_false' );
		$this->assertFalse( wp_swiper_is_working_copy() );
	}

	public function test_a_working_copy_gets_no_update_checker() {
		if ( class_exists( self::FACTORY, false ) ) {
			$this->markTestSkipped( 'The update checker was loaded before this test.' );
		}
		set_current_screen( 'dashboard' );
		add_filter( 'wp_swiper_is_working_copy', '__return_true' );

		wp_swiper_updates();

		$this->assertFalse( class_exists( self::FACTORY, false ) );
	}

	public function test_an_installed_copy_reads_the_file_of_the_latest_release() {
		$asked = array();
		$file  = array( 'version' => '99.0.0' ) + $this->update_json();
		add_filter(
			'pre_http_request',
			function ( $response, $args, $url ) use ( &$asked, $file ) {
				$asked[] = $url;
				return array( 'response' => array( 'code' => 200, 'message' => 'OK' ), 'body' => wp_json_encode( $file ), 'headers' => array(), 'cookies' => array(), 'filename' => null );
			},
			10,
			3
		);
		set_current_screen( 'dashboard' );
		add_filter( 'wp_swiper_is_working_copy', '__return_false' );

		wp_swiper_updates();

		$this->assertTrue( class_exists( self::FACTORY, false ) );
		$info = apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'wp-swiper' ) );
		$this->assertSame( array( 'https://github.com/Andrusi4ka/Relevant-Slider/releases/latest/download/update.json' ), $asked, 'not the API, and nothing about the site' );
		$this->assertSame( array( 'Relevant Slider', '99.0.0', $file['download_url'] ), array( $info->name, $info->version, $info->download_link ) );
	}

	/**
	 * @return array update.json as release.yml makes it.
	 */
	private function update_json() {
		ob_start();
		include WP_SWIPER_DIR . '.github/update-json.php';
		return json_decode( ob_get_clean(), true );
	}

	public function test_the_file_tells_what_wordpress_needs() {
		$file = $this->update_json();
		$this->assertSame( array( 'Relevant Slider', WP_SWIPER_VERSION, 'Relevant AS' ), array( $file['name'], $file['version'], $file['author'] ) );
		$this->assertSame( 'https://github.com/Andrusi4ka/Relevant-Slider/releases/download/v' . WP_SWIPER_VERSION . '/wp-swiper.zip', $file['download_url'] );
		$readme = get_file_data( WP_SWIPER_DIR . 'readme.txt', array( 'requires' => 'Requires at least', 'tested' => 'Tested up to', 'requires_php' => 'Requires PHP' ) );
		$this->assertSame( $readme, array_intersect_key( $file, $readme ) );
		$this->assertStringContainsString( WP_SWIPER_VERSION, $file['sections']['changelog'] );
		$this->assertNotEmpty( $file['sections']['description'] );
	}
}
