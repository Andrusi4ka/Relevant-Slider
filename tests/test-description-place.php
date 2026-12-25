<?php
/**
 * The slides' descriptions on the slides (Description page, Placement).
 */

class Test_Description_Place extends WP_Swiper_TestCase {

	private function html( $settings = array(), $first = array() ) {
		$slides    = $this->slides( 2 );
		$slides[0] = array_merge( $slides[0], array( 'caption' => 'Title', 'description' => '<p style="text-align: right">About <a href="https://example.com">it</a></p>', 'link' => '' ), $first );
		$slides[1] = array_merge( $slides[1], array( 'caption' => '', 'link' => '' ) );
		$settings  = array_merge( array( 'effect' => 'slide', 'description_place' => 'slide' ), $settings );
		return WP_Swiper_Render::render_slider( 1, $slides, wp_parse_args( WP_Swiper_Settings::sanitize( $settings ), WP_Swiper_Settings::defaults() ) );
	}

	public function test_under_the_slider_by_default() {
		$this->assertSame( 'under', WP_Swiper_Settings::defaults()['description_place'] );
		$html = $this->html( array( 'description_place' => 'under' ) );
		$this->assertStringContainsString( 'wp-swiper-descriptions__item', $html );
		$this->assertStringNotContainsString( 'wp-swiper__description', $html );
	}

	public function test_caption_then_description_then_button() {
		$html = $this->html( array(), array( 'button_text' => 'Go', 'link' => 'https://example.com/go' ) );
		$this->assertMatchesRegularExpression( '#wp-swiper__caption--described">\s*<div class="wp-swiper__caption-text">.*Title.*</div><div class="wp-swiper__description"><p style="text-align: ?right;?">About <a [^>]*>it</a></p>\s*</div><div class="wp-swiper__button-row" style="text-align:right">#s', $html );
		$this->assertStringNotContainsString( 'wp-swiper-descriptions', $html );
	}

	public function test_without_a_caption_and_its_own_look() {
		$html = $this->html( array(), array( 'caption' => '', 'description_size' => '20,,14', 'description_weight' => '700', 'description_color' => '#ff0000' ) );
		$this->assertStringContainsString( '<div class="wp-swiper__caption wp-swiper__caption--described wp-swiper__caption--alone"><div class="wp-swiper__description wp-swiper__description--weight" style="--wp-swiper-description-size:20px;', $html );
		$this->assertStringContainsString( 'color:#ff0000"', $html );
		// The Description page's color for one without its own.
		$this->assertStringContainsString( 'color:#123456"', $this->html( array( 'description_own_color' => '1', 'description_color' => '#123456' ) ) );
	}

	public function test_where_it_goes() {
		// A vertical slider has them this way only.
		$this->assertStringContainsString( 'wp-swiper__description', $this->html( array( 'direction' => 'vertical' ) ) );
		foreach ( array( array( 'marquee' => '1' ), array( 'effect' => 'collage' ), array( 'effect' => 'lanes' ), array( 'effect' => 'drift' ), array( 'background' => '1', 'background_class' => 'hero' ) ) as $settings ) {
			$this->assertStringNotContainsString( 'About', $this->html( $settings ), wp_json_encode( $settings ) );
		}
		// Art: under it, as ever.
		$html = $this->html( array( 'effect' => 'art', 'art_style' => 'ring' ) );
		$this->assertStringContainsString( 'wp-swiper-descriptions__item', $html );
		$this->assertStringNotContainsString( 'wp-swiper__description', $html );
	}
}
