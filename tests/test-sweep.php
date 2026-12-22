<?php
/**
 * Fade's Sweep transition: the next slide comes in over the one before with
 * a soft edge moving across from a side (slider.js sweep(), slider.css).
 * Fade's own: no other effect has it.
 */
class Test_WP_Swiper_Sweep extends WP_Swiper_TestCase {

	private function fade( $values = array() ) {
		return $this->render( array( 'effect' => 'fade' ) + $values );
	}

	public function test_fade_fields() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertSame( 'dissolve', $fields['fade_transition']['default'] );
		$this->assertSame( array( 'dissolve', 'sweep' ), array_keys( $fields['fade_transition']['choices'] ) );
		foreach ( array( 'fade_transition', 'fade_sweep_from', 'fade_sweep_soft' ) as $name ) {
			$this->assertSame( array( 'fade' ), $fields[ $name ]['effects'], $name );
			$this->assertContains( $name, WP_Swiper_Settings::blocks()['layout']['effect']['fields'], $name );
		}
	}

	public function test_dissolve_as_before() {
		$html = $this->fade();
		$this->assertNotContains( 'wp-swiper--sweep', $this->root_classes( $html ) );
		$this->assertFalse( $this->config( $html )['fade'] );
		$this->assertStringNotContainsString( '--wp-swiper-sweep-soft', $html );
	}

	public function test_sweep_from_a_side() {
		$html = $this->fade(
			array(
				'fade_transition' => 'sweep',
				'fade_sweep_from' => 'right',
				'fade_sweep_soft' => 40,
			)
		);
		$classes = $this->root_classes( $html );
		$this->assertContains( 'wp-swiper--sweep', $classes );
		$this->assertContains( 'wp-swiper--sweep-from-right', $classes );
		$this->assertStringContainsString( '--wp-swiper-sweep-soft:40%', $html );
		$this->assertSame(
			array(
				'sweep' => true,
				'from'  => 'right',
			),
			$this->config( $html )['fade']
		);
	}

	public function test_only_fade_sweeps() {
		$html = $this->render(
			array(
				'effect'          => 'slide',
				'fade_transition' => 'sweep',
			)
		);
		$this->assertNotContains( 'wp-swiper--sweep', $this->root_classes( $html ) );
		$this->assertFalse( $this->config( $html )['fade'] );
	}

	public function test_saved_values_are_checked() {
		$clean = WP_Swiper_Settings::sanitize(
			array(
				'effect'          => 'fade',
				'fade_transition' => 'wipe',
				'fade_sweep_from' => 'left;}',
			)
		);
		$this->assertSame( 'dissolve', $clean['fade_transition'] );
		$this->assertSame( 'left', $clean['fade_sweep_from'] );
		$this->assertStringContainsString( '--wp-swiper-sweep-soft:100%', $this->fade( array( 'fade_transition' => 'sweep', 'fade_sweep_soft' => 500 ) ) );
	}

	public function test_scripts_have_it() {
		$this->assertStringContainsString( 'function sweep( swiper, el )', file_get_contents( WP_SWIPER_DIR . 'assets/js/slider.js' ) );
		$this->assertStringContainsString( '.wp-swiper--sweep-from-left .swiper-slide.wp-swiper-sweep-in', file_get_contents( WP_SWIPER_DIR . 'assets/css/slider.css' ) );
		$this->assertStringContainsString( "field( 'fade_sweep_from' )", $this->admin_js() );
	}
}
