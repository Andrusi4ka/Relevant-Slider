<?php
/**
 * caption-cut.js: only on a page with a collage whose captions hide the photo
 * behind them (a solid, opaque background).
 */
class Test_WP_Swiper_Caption_Cut extends WP_Swiper_TestCase {

	private function loaded( $settings ) {
		if ( ! wp_script_is( 'wp-swiper-caption-cut', 'registered' ) ) {
			WP_Swiper_Render::register_assets();
		}
		wp_dequeue_script( 'wp-swiper-caption-cut' );
		$this->render( $settings + array( 'effect' => 'collage', 'caption_bg' => 1, 'caption_bg_style' => 'solid', 'caption_bg_color' => '#ffffff' ), $this->slides( 3 ) );
		$loaded = wp_script_is( 'wp-swiper-caption-cut', 'enqueued' );
		wp_dequeue_script( 'wp-swiper-caption-cut' );
		return $loaded;
	}

	public function test_only_for_opaque_captions_of_a_collage() {
		$this->assertTrue( $this->loaded( array() ) );
		$this->assertTrue( $this->loaded( array( 'caption_bg_color' => 'rgba(8,28,42,1)' ) ) );
		$this->assertFalse( $this->loaded( array( 'caption_bg_color' => 'rgba(255,255,255,0.9)' ) ) );
		$this->assertFalse( $this->loaded( array( 'caption_bg_style' => 'gradient' ) ) );
		$this->assertFalse( $this->loaded( array( 'caption_bg' => 0 ) ) );
		$this->assertFalse( $this->loaded( array( 'effect' => 'slide' ) ) );
		$this->assertSame( array( 'wp-swiper-collage' ), wp_scripts()->query( 'wp-swiper-caption-cut' )->deps );
	}
}
