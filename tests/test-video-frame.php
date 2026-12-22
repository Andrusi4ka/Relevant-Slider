<?php
/**
 * The edit screen's video slides: a frame of the video itself as their
 * thumbnail where they have no poster (render_slide_item(), slide_frame(),
 * admin-slides.js frames()). No image file is made for it.
 */
class Test_WP_Swiper_Video_Frame extends WP_Swiper_TestCase {

	private function row( $slide ) {
		$method = new ReflectionMethod( 'WP_Swiper_Admin', 'render_slide_item' );
		$method->setAccessible( true );
		ob_start();
		$method->invoke( null, $slide + array( 'caption' => '', 'link' => '', 'poster' => 0 ) );
		return ob_get_clean();
	}

	public function test_a_video_has_a_frame_of_itself() {
		$video = $this->video();
		$html  = $this->row( array( 'id' => $video ) );
		$url   = wp_get_attachment_url( $video );

		$this->assertStringContainsString( '<video class="wp-swiper-slide__frame" src="' . esc_url( $url . '#t=1' ) . '" muted playsinline preload="metadata" tabindex="-1" aria-hidden="true"></video>', $html );
		// Under the poster image (hidden without one), before the icon.
		$this->assertLessThan( strpos( $html, 'wp-swiper-slide__frame' ), strpos( $html, '<img' ) );
		$this->assertLessThan( strpos( $html, 'wp-swiper-slide__video-icon' ), strpos( $html, 'wp-swiper-slide__frame' ) );
	}

	public function test_a_poster_keeps_the_frame_for_when_it_is_removed() {
		$video  = $this->video();
		$poster = $this->image();
		$html   = $this->row( array( 'id' => $video, 'poster' => $poster ) );
		// The poster shown (admin.css hides the frame under it).
		$this->assertStringContainsString( 'src="' . esc_attr( wp_get_attachment_image_url( $poster, 'medium' ) ) . '" alt="">', $html );
		$this->assertStringContainsString( 'wp-swiper-slide__frame', $html );
		$css = file_get_contents( WP_SWIPER_DIR . 'assets/css/admin.css' );
		$this->assertStringContainsString( '.wp-swiper-slide__thumb img:not([hidden]) ~ .wp-swiper-slide__frame', $css );
	}

	public function test_images_and_linked_videos_have_none() {
		$this->assertStringNotContainsString( '<video', $this->row( array( 'id' => $this->image() ) ) );
		$this->assertStringNotContainsString( '<video', $this->row( array( 'id' => 0, 'embed' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ) ) );
	}

	public function test_new_and_cloned_slides_get_theirs_in_the_script() {
		$js = $this->admin_js();
		$this->assertStringContainsString( "newFrame( data.url + '#t=1' )", $js );
		$this->assertStringContainsString( "\$copy.find( '.wp-swiper-slide__frame' ).removeClass( 'is-loaded' )", $js );
		$this->assertStringContainsString( 'shared.frameOf( $row )', $js );
	}
}
