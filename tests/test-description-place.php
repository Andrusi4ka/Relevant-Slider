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

	public function test_captions_on_narrow_slides() {
		$button = array( 'button_text' => 'Go', 'link' => 'https://example.com/go' );
		$expand = array( 'expand_active' => '1', 'slides_per_view' => '4' );
		$this->assertStringNotContainsString( 'wp-swiper--narrow-', $this->html( $expand, $button ) );
		// The description and the button in a box that opens with the slide.
		$html = $this->html( $expand + array( 'narrow_caption' => 'normal' ), $button );
		$this->assertStringContainsString( ' wp-swiper--narrow-normal', $html );
		$this->assertStringContainsString( '<div class="wp-swiper__reveal"><div class="wp-swiper__reveal-inner"><div class="wp-swiper__description">', $html );
		$html = $this->html( $expand + array( 'narrow_caption' => 'vertical' ), $button );
		$this->assertStringContainsString( ' wp-swiper--narrow-vertical', $html );
		$this->assertStringNotContainsString( 'wp-swiper__reveal', $html );
		// Only with a wider active slide.
		$html = $this->html( array( 'narrow_caption' => 'normal' ), $button );
		$this->assertStringNotContainsString( 'wp-swiper--narrow-', $html );
		$this->assertStringNotContainsString( 'wp-swiper__reveal', $html );
	}

	public function test_always_shown_apart_from_the_button() {
		$button = array( 'button_text' => 'Go', 'link' => 'https://example.com/go' );
		$hover  = array( 'button_reveal' => 'hover' );
		$box    = '<div class="wp-swiper__reveal wp-swiper__reveal--hover"><div class="wp-swiper__reveal-inner">';
		$this->assertStringContainsString( $box . '<div class="wp-swiper__description">', $this->html( $hover, $button ) );
		$html = $this->html( $hover + array( 'description_always' => '1' ), $button );
		$this->assertStringContainsString( $box . '<div class="wp-swiper__button-row"', $html );
		$this->assertMatchesRegularExpression( '#Title.*</div><div class="wp-swiper__description">.*</div>' . $box . '#s', $html );
		// Beside a wider active slide: in a box of its own, opened by its slide.
		$html = $this->html( $hover + array( 'description_always' => '1', 'expand_active' => '1', 'slides_per_view' => '4', 'narrow_caption' => 'normal' ), $button );
		$this->assertStringContainsString( '<div class="wp-swiper__reveal"><div class="wp-swiper__reveal-inner"><div class="wp-swiper__description">', $html );
		$this->assertStringContainsString( $box . '<div class="wp-swiper__button-row"', $html );
		// Nothing to change without a hover.
		$this->assertStringNotContainsString( 'wp-swiper__reveal', $this->html( array( 'description_always' => '1' ), $button ) );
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

	public function test_position_on_the_slide() {
		$this->assertStringNotContainsString( 'wp-swiper--content', $this->html() );
		$this->assertStringContainsString( ' wp-swiper--content wp-swiper--content-right"', $this->html( array( 'content_align' => 'right', 'navigation' => '' ) ) );
		$place = array( 'content_align' => 'left', 'content_valign' => 'middle', 'navigation' => '1' );
		$this->assertStringContainsString( ' wp-swiper--content wp-swiper--content-left wp-swiper--content-middle wp-swiper--content-arrows', $this->html( $place ) );
		foreach ( array( array( 'caption_orientation' => 'up' ), array( 'marquee' => '1' ), array( 'effect' => 'collage' ), array( 'effect' => 'lanes' ), array( 'effect' => 'drift' ), array( 'effect' => 'art' ) ) as $settings ) {
			$this->assertStringNotContainsString( 'wp-swiper--content-left', $this->html( $place + $settings ), wp_json_encode( $settings ) );
		}
		// The menu in the order they show in.
		$this->assertStringContainsString( 'caption,description,button', implode( ',', array_keys( WP_Swiper_Settings::pages() ) ) );
	}
}
