<?php
/**
 * Custom CSS (Custom page): cleaning, who may save it, how it is printed
 * ({{slider}} scoped to the slider), and the slides' odd / even classes.
 */

class Test_WP_Swiper_Custom_Css extends WP_Swiper_TestCase {

	public function set_up() {
		parent::set_up();
		WP_Swiper_Render::register_assets();
	}

	public function tear_down() {
		$_POST = array();
		remove_filter( 'map_meta_cap', array( $this, 'no_unfiltered_html' ) );
		parent::tear_down();
	}

	/**
	 * map_meta_cap: nobody may post any HTML (as with DISALLOW_UNFILTERED_HTML).
	 *
	 * @param array  $caps Primitive caps.
	 * @param string $cap  Meta cap.
	 * @return array
	 */
	public function no_unfiltered_html( $caps, $cap ) {
		return 'unfiltered_html' === $cap ? array( 'do_not_allow' ) : $caps;
	}

	private function save_form( $id, $settings ) {
		$_POST = array(
			'wp_swiper_slides'                => array(),
			'wp_swiper_settings'              => $settings,
			WP_Swiper_Admin::NONCE . '_nonce' => wp_create_nonce( WP_Swiper_Admin::NONCE ),
		);
		WP_Swiper_Admin::save( $id );
		return WP_Swiper_Settings::get( $id );
	}

	/* Field and cleaning ---------------------------------------------- */

	public function test_the_field_is_on_the_custom_page() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertSame( 'css', $fields['custom_css']['type'] );
		$this->assertSame( 'attributes', $fields['custom_css']['panel'] );
		$this->assertSame( '', WP_Swiper_Settings::defaults()['custom_css'] );
		$this->assertSame( array( 'custom_css' ), WP_Swiper_Settings::blocks()['attributes']['custom_css']['fields'] );
	}

	public function test_sanitize_keeps_css_and_drops_what_could_leave_the_style_element() {
		$css = "{{slider}} .a > .b::after {\r\n\tcontent: \"x\";\r\n}";
		$this->assertSame( "{{slider}} .a > .b::after {\n\tcontent: \"x\";\n}", WP_Swiper_Settings::sanitize_css( $css ) );

		$this->assertSame( '/style>script>alert(1)/script>a{}', WP_Swiper_Settings::sanitize_css( '</style><script>alert(1)</script>a{}' ) );
		$this->assertSame( 'a{}', WP_Swiper_Settings::sanitize_css( "a\x00\x1B{}" ) );
		$this->assertSame( WP_Swiper_Settings::CUSTOM_CSS_MAX, mb_strlen( WP_Swiper_Settings::sanitize_css( str_repeat( 'й', WP_Swiper_Settings::CUSTOM_CSS_MAX + 50 ) ) ) );
	}

	public function test_sanitize_through_the_schema() {
		$clean = WP_Swiper_Settings::sanitize( array( 'custom_css' => ' a{color:red}<b ' ) );
		$this->assertSame( 'a{color:red}b', $clean['custom_css'] );
		// A list instead of one value: none.
		$clean = WP_Swiper_Settings::sanitize( array( 'custom_css' => array( 'a{}' ) ) );
		$this->assertSame( '', $clean['custom_css'] );
	}

	/* Who may save it -------------------------------------------------- */

	public function test_an_administrator_saves_it() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$id = $this->slider( array() );
		$this->assertSame( '{{slider}} img{opacity:.5}', $this->save_form( $id, array( 'custom_css' => '{{slider}} img{opacity:.5}' ) )['custom_css'] );
	}

	public function test_without_unfiltered_html_the_saved_one_stays() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'map_meta_cap', array( $this, 'no_unfiltered_html' ), 10, 2 );
		$id = $this->slider( array(), array( 'custom_css' => 'a{color:red}' ) );

		$saved = $this->save_form(
			$id,
			array(
				'height'     => '300',
				'custom_css' => 'body{display:none}',
			)
		);
		// The rest is saved, the CSS is not.
		$this->assertSame( 300, $saved['height'] );
		$this->assertSame( 'a{color:red}', $saved['custom_css'] );

		// Nor can it be added to a slider that had none.
		$id = $this->slider( array() );
		$this->assertSame( '', $this->save_form( $id, array( 'custom_css' => 'body{display:none}' ) )['custom_css'] );
	}

	public function test_the_field_is_read_only_without_unfiltered_html() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$id = $this->slider( array() );
		$this->assertStringNotContainsString( ' readonly', $this->settings_box( $id ) );

		add_filter( 'map_meta_cap', array( $this, 'no_unfiltered_html' ), 10, 2 );
		$this->assertMatchesRegularExpression( '/<textarea class="wp-swiper-code"[^>]* readonly>/', $this->settings_box( $id ) );
	}

	private function settings_box( $id ) {
		ob_start();
		WP_Swiper_Admin::render_settings_box( get_post( $id ) );
		$html = ob_get_clean();
		$this->assertSame( 1, preg_match( '/<textarea class="wp-swiper-code"[^>]*>/', $html, $match ) );
		return $match[0];
	}

	/* On the page ------------------------------------------------------ */

	public function test_none_no_style() {
		$this->assertStringNotContainsString( '<style', $this->render() );
	}

	public function test_printed_before_the_slider_scoped_to_it() {
		$id   = $this->slider( null, array( 'custom_css' => '{{slider}} .wp-swiper-slide--even img{transform:translateY(30px)}' ) );
		$html = do_shortcode( '[wp_swiper id="' . $id . '"]' );

		$this->assertStringStartsWith(
			'<style data-wp-swiper-css="' . $id . '">.wp-swiper.wp-swiper--' . $id . ' .wp-swiper-slide--even img{transform:translateY(30px)}</style>',
			$html
		);
		$this->assertContains( 'wp-swiper--' . $id, $this->root_classes( substr( $html, strpos( $html, '</style>' ) + 8 ) ) );
	}

	public function test_without_the_placeholder_it_is_as_typed() {
		$html = $this->render( array( 'custom_css' => '.hero h2{color:red}' ) );
		$this->assertStringStartsWith( '<style data-wp-swiper-css="1">.hero h2{color:red}</style>', $html );
	}

	public function test_sanitized_again_when_printed() {
		// Saved by other means than the edit screen.
		$html = $this->render( array( 'custom_css' => 'a{}</style><script>alert(1)</script>' ) );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertSame( 1, substr_count( $html, '</style>' ) );
	}

	public function test_art_scoped_to_its_block() {
		$html = $this->render(
			array(
				'effect'     => 'art',
				'custom_css' => '{{slider}}{outline:1px solid}',
			)
		);
		$this->assertStringStartsWith( '<style data-wp-swiper-css="1">.wp-swiper-art.wp-swiper-art--1{outline:1px solid}</style>', $html );
		$this->assertStringContainsString( 'wp-swiper-art--1', $html );
	}

	public function test_collage_lanes_and_drift_get_it_too() {
		foreach ( array( 'collage', 'lanes', 'drift' ) as $effect ) {
			$html = $this->render(
				array(
					'effect'     => $effect,
					'custom_css' => '{{slider}}{opacity:1}',
				)
			);
			$this->assertStringStartsWith( '<style data-wp-swiper-css="1">.wp-swiper.wp-swiper--1{opacity:1}</style>', $html, $effect );
		}
	}

	public function test_no_slides_no_style() {
		$this->assertStringNotContainsString( '<style', $this->render( array( 'custom_css' => 'a{}' ), array() ) );
	}

	/* Odd / even slides ----------------------------------------------- */

	public function test_slides_odd_and_even_from_one() {
		preg_match_all( '/class="swiper-slide ([^"]*)" data-wp-swiper-index="(\d+)"/', $this->render( array(), $this->slides( 5 ) ), $matches, PREG_SET_ORDER );
		$this->assertCount( 5, $matches );
		foreach ( $matches as $match ) {
			$this->assertStringContainsString( 0 === (int) $match[2] % 2 ? 'wp-swiper-slide--odd' : 'wp-swiper-slide--even', $match[1] );
		}
	}

	public function test_loop_copies_keep_their_slides_parity() {
		// Loop with few slides: the markup repeats them (WP_Swiper_Render::copies()).
		$html = $this->render(
			array(
				'loop'            => true,
				'slides_per_view' => 3,
			),
			$this->slides( 3 )
		);
		preg_match_all( '/class="swiper-slide ([^"]*)" data-wp-swiper-index="(\d+)"/', $html, $matches, PREG_SET_ORDER );
		$this->assertGreaterThan( 3, count( $matches ), 'The loop repeats the slides.' );
		foreach ( $matches as $match ) {
			$this->assertStringContainsString( 1 === (int) $match[2] ? 'wp-swiper-slide--even' : 'wp-swiper-slide--odd', $match[1] );
		}
	}

	public function test_video_slide_keeps_its_class() {
		$html = $this->render( array(), array( array( 'id' => $this->video() ) + $this->slides( 1 )[0] ) );
		$this->assertStringContainsString( 'class="swiper-slide wp-swiper-slide--odd wp-swiper-slide--video"', $html );
	}
}
