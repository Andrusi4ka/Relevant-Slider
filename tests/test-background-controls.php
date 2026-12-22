<?php
/**
 * "Show arrows and pagination" on a background (Slide, Fade): its arrows,
 * pagination and keyboard kept, in a layer over the block's content
 * (render-prepare.php background_settings(), frontend.js controlsLayer()).
 */
class Test_WP_Swiper_Background_Controls extends WP_Swiper_TestCase {

	private function background( $values = array() ) {
		return $this->render(
			$values + array(
				'effect'           => 'slide',
				'background'       => true,
				'background_class' => 'hero',
				'navigation'       => true,
				'pagination'       => 'bullets',
				'keyboard'         => true,
			)
		);
	}

	public function test_the_field() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertSame( 'checkbox', $fields['background_controls']['type'] );
		$this->assertFalse( $fields['background_controls']['default'] );
		$this->assertSame( array( 'slide', 'fade' ), $fields['background_controls']['effects'] );
		// After Background position, before the overlay.
		$block = WP_Swiper_Settings::blocks()['layout']['background']['fields'];
		$this->assertSame( array_search( 'art_bg_position', $block, true ) + 1, array_search( 'background_controls', $block, true ) );
	}

	public function test_off_a_background_has_no_controls_as_before() {
		$html   = $this->background();
		$config = $this->config( $html );
		$this->assertFalse( $config['navigation'] );
		$this->assertFalse( $config['pagination'] );
		$this->assertFalse( $config['keyboard'] );
		$this->assertStringNotContainsString( 'swiper-button-prev', $html );
		$this->assertNotContains( 'wp-swiper--bg-controls', $this->root_classes( $html ) );
	}

	public function test_on_it_keeps_them_over_the_slides() {
		foreach ( array( 'slide', 'fade' ) as $effect ) {
			$html   = $this->background( array( 'effect' => $effect, 'background_controls' => true, 'pagination_placement' => 'outside', 'pagination_placement_mobile' => 'outside' ) );
			$config = $this->config( $html );
			$this->assertTrue( $config['navigation'], $effect );
			$this->assertSame( 'bullets', $config['pagination'], $effect );
			$this->assertTrue( $config['keyboard'], $effect );
			// Still a background: on its own, nothing to drag.
			$this->assertNotFalse( $config['autoplay'], $effect );
			$this->assertFalse( $config['mouseDrag'], $effect );
			$classes = $this->root_classes( $html );
			$this->assertContains( 'wp-swiper--background', $classes, $effect );
			$this->assertContains( 'wp-swiper--bg-controls', $classes, $effect );
			// Over the slides on every device (a background has no outside).
			$this->assertContains( 'wp-swiper--pag-inside', $classes, $effect );
			$this->assertFalse( $config['paginationPlace'], $effect );
			$this->assertStringContainsString( 'swiper-button-prev', $html, $effect );
		}
	}

	public function test_only_slide_and_fade() {
		$html = $this->render( array( 'effect' => 'drift', 'background' => true, 'background_class' => 'hero', 'background_controls' => true ) );
		$this->assertNotContains( 'wp-swiper--bg-controls', $this->root_classes( $html ) );
		$this->assertFalse( WP_Swiper_Settings::background_controls( $this->settings( array( 'effect' => 'slide', 'background_controls' => true ) ) ), 'Not a background.' );
	}

	public function test_the_layer_in_the_script() {
		$js = file_get_contents( WP_SWIPER_DIR . 'assets/js/frontend.js' );
		$this->assertStringContainsString( 'function controlsLayer( wrapper, block )', $js );
		$this->assertStringContainsString( 'wrapper.wpSwiperControls = layer;', $js );
		$slider = file_get_contents( WP_SWIPER_DIR . 'assets/js/slider.js' );
		$this->assertStringContainsString( "prevEl: arrow( el, 'prev' )", $slider );
		$this->assertStringContainsString( 'el: pagerOf( el ),', $slider );
		$this->assertStringContainsString( '.wp-swiper-bg-host > .wp-swiper.wp-swiper-bg-controls', file_get_contents( WP_SWIPER_DIR . 'assets/css/slider.css' ) );
	}
}
