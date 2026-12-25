<?php
/**
 * The slides' buttons: their fields, saving, markup and files.
 */

class Test_Button extends WP_Swiper_TestCase {

	public function tear_down() {
		wp_dequeue_style( 'wp-swiper-button' );
		parent::tear_down();
	}

	/**
	 * Two slides: the first with a button, the second with a text only.
	 *
	 * @param array $more More of the first slide's values.
	 * @return array
	 */
	private function with_button( $more = array() ) {
		$slides    = $this->slides( 2 );
		$slides[0] = array_merge( $slides[0], array( 'caption' => '', 'button_text' => 'Read "more"', 'link' => 'https://example.com/a?b=1&c=2', 'new_tab' => true ), $more );
		$slides[1] = array_merge( $slides[1], array( 'button_text' => 'No link', 'link' => '' ) );
		return $slides;
	}

	private function html( $slides, $settings = array() ) {
		return WP_Swiper_Render::render_slider( 1, $slides, wp_parse_args( WP_Swiper_Settings::sanitize( $settings ), WP_Swiper_Settings::defaults() ) );
	}

	public function test_a_button_needs_a_text_and_a_link() {
		$html = $this->html( $this->with_button() );
		$this->assertSame( 1, substr_count( $html, 'wp-swiper__button-row' ) );
		$this->assertStringNotContainsString( 'No link', $html );
		// Alone: the caption's block without its background or a text.
		$this->assertStringContainsString( '<div class="wp-swiper__caption wp-swiper__caption--bare wp-swiper__caption--alone"><div class="wp-swiper__button-row"><a class="wp-swiper__button wp-swiper__button--flat" href="https://example.com/a?b=1&#038;c=2" target="_blank" rel="noopener" style="', $html );
		$this->assertStringContainsString( 'draggable="false">Read &quot;more&quot;</a>', $html );
		$this->assertTrue( wp_style_is( 'wp-swiper-button', 'enqueued' ) );
		// The photo opens the same link.
		$this->assertStringContainsString( '<a class="wp-swiper__link" href="https://example.com/a?b=1&#038;c=2" target="_blank" rel="noopener">', $html );
	}

	public function test_no_button_no_files() {
		$html = $this->html( $this->slides( 2 ) );
		$this->assertStringNotContainsString( 'wp-swiper__button', $html );
		$this->assertFalse( wp_style_is( 'wp-swiper-button', 'enqueued' ) );
	}

	public function test_under_the_caption_aligned_as_its_last_line() {
		$html = $this->html( $this->with_button( array( 'caption' => '<p style="text-align: right">One</p><p style="text-align: center">Two</p>' ) ) );
		$this->assertMatchesRegularExpression( '#Two</p>\s*</div><div class="wp-swiper__button-row" style="text-align:center">#', $html );
		$this->assertStringNotContainsString( '--bare', $html );
	}

	public function test_the_look() {
		$html = $this->html(
			$this->with_button(),
			array( 'button_style' => 'bordered', 'button_shape' => 'round', 'button_size' => 'large', 'button_color' => 'rgba(1,2,3,0.5)', 'button_text_color' => '#ABCDEF' )
		);
		$this->assertStringContainsString( 'class="wp-swiper__button wp-swiper__button--bordered wp-swiper__button--round wp-swiper__button--large"', $html );
		$this->assertStringContainsString( '--wp-swiper-button-color:rgba(1,2,3,0.5);--wp-swiper-button-color-hover:#e0e0e0;--wp-swiper-button-text:#', $html );
		// The Link style has no shape; unknown values fall back.
		$html = $this->html( $this->with_button(), array( 'button_style' => 'link', 'button_shape' => 'round', 'button_size' => 'huge' ) );
		$this->assertStringContainsString( 'class="wp-swiper__button wp-swiper__button--link"', $html );
	}

	public function test_an_icon_left_or_right_of_the_text() {
		$icon = '<svg class="wp-swiper__button-icon" aria-hidden="true" focusable="false"[^>]*>.*</svg>';
		$text = '<span>Read &quot;more&quot;</span>';
		$this->assertStringNotContainsString( 'wp-swiper__button-icon', $this->html( $this->with_button() ) );
		$this->assertMatchesRegularExpression( '#draggable="false">' . $text . $icon . '\s*</a>#s', $this->html( $this->with_button(), array( 'button_icon' => 'arrow' ) ) );
		foreach ( array( array(), array( 'effect' => 'art', 'art_style' => 'ring' ) ) as $effect ) {
			$html = $this->html( $this->with_button(), $effect + array( 'button_icon' => 'mail', 'button_icon_side' => 'left' ) );
			$this->assertMatchesRegularExpression( '#draggable="false">' . $icon . $text . '</a>#s', $html );
		}
		// Only the plugin's own files.
		$this->assertStringNotContainsString( 'wp-swiper__button-icon', $this->html( $this->with_button(), array( 'button_icon' => '../menu-icon' ) ) );
	}

	public function test_an_unsafe_link_has_no_button() {
		$html = $this->html( $this->with_button( array( 'link' => 'javascript:alert(1)' ) ) );
		$this->assertStringNotContainsString( 'wp-swiper__button', $html );
	}

	public function test_none_in_a_background_or_text_mask() {
		$html = $this->html( $this->with_button(), array( 'background' => '1', 'background_class' => 'hero' ) );
		$this->assertStringNotContainsString( 'wp-swiper__button', $html );
		foreach ( array( array( 'effect' => 'text-mask' ), array( 'effect' => 'art', 'art_style' => 'grid-shapes', 'background' => '1', 'background_class' => 'hero' ) ) as $settings ) {
			$this->assertStringNotContainsString( 'wp-swiper__button', $this->html( $this->with_button( array( 'caption' => 'Text' ) ), $settings ), $settings['effect'] );
		}
		$this->assertFalse( wp_style_is( 'wp-swiper-button', 'enqueued' ) );
	}

	public function test_art_has_the_text_and_the_button_in_one_box() {
		$html = $this->html( $this->with_button( array( 'caption' => 'Text' ) ), array( 'effect' => 'art', 'art_style' => 'ring' ) );
		$this->assertMatchesRegularExpression( '#<div class="wp-swiper-art__caption"><div class="wp-swiper-art__caption-box"><div class="wp-swiper-art__caption-text">.*Text.*</div><div class="wp-swiper__button-row">#s', $html );
		$html = $this->html( $this->with_button(), array( 'effect' => 'art', 'art_style' => 'ring' ) );
		$this->assertStringContainsString( '<div class="wp-swiper-art__caption wp-swiper-art__caption--bare"><div class="wp-swiper-art__caption-box"><div class="wp-swiper__button-row">', $html );
		$this->assertTrue( wp_style_is( 'wp-swiper-button', 'enqueued' ) );
	}

	public function test_posted_buttons_are_sanitized_none_on_a_video() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST['wp_swiper_slides'] = array(
			'id'          => array( $this->image(), $this->video() ),
			'button_text' => array( ' <b>Go</b> ', 'Watch' ),
			'link'        => array( '#contact', 'https://example.com' ),
			'new_tab'     => array( '1', '1' ),
		);
		$slides = WP_Swiper_Admin::posted_slides();
		$this->assertSame( array( 'text' => 'Go', 'link' => '#contact', 'new_tab' => true ), WP_Swiper_Settings::slide_button( $slides[0] ) );
		$this->assertNull( WP_Swiper_Settings::slide_button( $slides[1] ) );
		unset( $_POST['wp_swiper_slides']['button_text'] );
		$this->assertSame( '', WP_Swiper_Admin::posted_slides()[0]['button_text'] );
		unset( $_POST['wp_swiper_slides'] );
	}

	public function test_the_editor_shows_it() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$id = $this->slider( $this->with_button() );
		ob_start();
		WP_Swiper_Admin::render_slides_box( get_post( $id ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'name="wp_swiper_slides[button_text][]" value="Read &quot;more&quot;"', $html );
		$this->assertSame( 1, substr_count( $html, 'data-mark="button">' ) );
		// The second slide's and the template's.
		$this->assertSame( 2, substr_count( $html, 'data-mark="button" hidden>' ) );
		ob_start();
		WP_Swiper_Admin::render_settings_box( get_post( $id ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'data-page="button" data-section="button" hidden>', $html );
		foreach ( array( 'button_style', 'button_shape', 'button_icon' ) as $field ) {
			foreach ( array_keys( WP_Swiper_Settings::fields()[ $field ]['choices'] ) as $choice ) {
				$this->assertFileExists( WP_SWIPER_DIR . 'assets/images/' . str_replace( '_', '-', $field ) . '/' . $choice . '.svg' );
			}
		}
	}

	public function test_shown_on_hover() {
		$reveal = '<div class="wp-swiper__reveal wp-swiper__reveal--hover"><div class="wp-swiper__reveal-inner"><div class="wp-swiper__button-row">';
		$this->assertStringNotContainsString( 'wp-swiper__reveal', $this->html( $this->with_button() ) );
		$this->assertStringContainsString( $reveal, $this->html( $this->with_button(), array( 'button_reveal' => 'hover' ) ) );
		$this->assertStringContainsString( $reveal, $this->html( $this->with_button(), array( 'button_reveal' => 'hover', 'effect' => 'art', 'art_style' => 'ring' ) ) );
		// A Cube's turned face gets no hover.
		$this->assertStringNotContainsString( 'wp-swiper__reveal', $this->html( $this->with_button(), array( 'button_reveal' => 'hover', 'effect' => 'cube' ) ) );
	}

	public function test_a_description_shown_on_hover_loads_the_styles() {
		$slides                   = $this->slides( 1 );
		$slides[0]['description'] = '<p>About</p>';
		$this->html( $slides, array( 'description_place' => 'slide' ) );
		$this->assertFalse( wp_style_is( 'wp-swiper-button', 'enqueued' ) );
		$html = $this->html( $slides, array( 'description_place' => 'slide', 'button_reveal' => 'hover' ) );
		$this->assertStringContainsString( '<div class="wp-swiper__reveal-inner"><div class="wp-swiper__description">', $html );
		$this->assertTrue( wp_style_is( 'wp-swiper-button', 'enqueued' ) );
	}

	public function test_its_stylesheet_is_in_head_for_a_page_with_one() {
		$id   = $this->slider( $this->with_button() );
		$page = self::factory()->post->create( array( 'post_type' => 'page', 'post_content' => '[wp_swiper id="' . $id . '"]' ) );
		$this->go_to( get_permalink( $page ) );
		WP_Swiper_Render::register_assets();
		$this->assertTrue( wp_style_is( 'wp-swiper-button', 'enqueued' ) );
	}
}
