<?php
/**
 * Pagination per device: its type on tablet and mobile, None among them
 * (WP_Swiper_Settings::pagination_types(), render-pagination.php,
 * slider.js paginate()).
 */
class Test_WP_Swiper_Pagination_Devices extends WP_Swiper_TestCase {

	public function test_the_field_is_per_device() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertTrue( $fields['pagination']['responsive'] );
		$defaults = WP_Swiper_Settings::defaults();
		$this->assertSame( '', $defaults['pagination_tablet'] );
		$this->assertSame( '', $defaults['pagination_mobile'] );
		$clean = WP_Swiper_Settings::sanitize( array( 'pagination_tablet' => 'none', 'pagination_mobile' => 'dots' ) );
		$this->assertSame( 'none', $clean['pagination_tablet'] );
		$this->assertSame( '', $clean['pagination_mobile'] );
	}

	public function test_one_type_everywhere_is_as_before() {
		$config = $this->config( $this->render( array( 'pagination' => 'fraction' ) ) );
		$this->assertSame( 'fraction', $config['pagination'] );
		$this->assertFalse( $config['paginationTypes'] );
		// The same type set on mobile: still one.
		$config = $this->config( $this->render( array( 'pagination' => 'bullets', 'pagination_mobile' => 'bullets' ) ) );
		$this->assertFalse( $config['paginationTypes'] );
	}

	public function test_each_device_its_type() {
		$html   = $this->render( array( 'pagination' => 'bullets', 'pagination_tablet' => 'progress', 'pagination_mobile' => 'none' ) );
		$config = $this->config( $html );
		$this->assertSame( 'bullets', $config['pagination'] );
		$this->assertSame( array( 'desktop' => 'bullets', 'tablet' => 'progress', 'mobile' => 'none' ), $config['paginationTypes'] );
		// The bars' labels for the tablet, the pagination's classes and look.
		$this->assertNotFalse( $config['progress'] );
		$this->assertStringContainsString( 'class="swiper-pagination', $html );
		$this->assertContains( 'wp-swiper--pag-inside', $this->root_classes( $html ) );
		$this->assertStringContainsString( '--wp-swiper-pagination-offset:16px', $this->root_style( $html ) );
	}

	public function test_none_on_desktop_only() {
		$html   = $this->render( array( 'pagination' => 'none', 'pagination_mobile' => 'fraction' ) );
		$config = $this->config( $html );
		// The markup has one: mobile's.
		$this->assertSame( 'fraction', $config['pagination'] );
		$this->assertSame( array( 'desktop' => 'none', 'tablet' => 'none', 'mobile' => 'fraction' ), $config['paginationTypes'] );
		$this->assertSame( 1, substr_count( $html, 'class="swiper-pagination swiper-no-swiping"' ) );
		$this->assertFalse( $config['progress'] );
	}

	public function test_a_scrollbar_has_no_loop() {
		$scroll = array( 'effect' => 'slide', 'loop' => '1', 'pagination' => 'scrollbar', 'pagination_progress_height' => '6' );
		$html   = $this->render( $scroll );
		$config = $this->config( $html );
		$this->assertSame( 'scrollbar', $config['pagination'] );
		$this->assertFalse( $config['loop'] );
		$this->assertStringContainsString( '--wp-swiper-progress-height:6px', $this->root_style( $html ) );
		$this->assertStringNotContainsString( '--wp-swiper-progress-gap', $this->root_style( $html ) );
		// On one device: no loop there either (one slider for them all).
		$this->assertFalse( $this->config( $this->render( array( 'effect' => 'slide', 'loop' => '1', 'pagination_mobile' => 'scrollbar' ) ) )['loop'] );
	}

	public function test_bullets_where_a_scrollbar_cannot_be() {
		foreach ( array( array( 'effect' => 'fade' ), array( 'effect' => 'cube' ), array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '4' ) ) as $settings ) {
			$config = $this->config( $this->render( array( 'pagination' => 'scrollbar', 'loop' => '1' ) + $settings ) );
			$this->assertSame( 'bullets', $config['pagination'], wp_json_encode( $settings ) );
			$this->assertTrue( $config['loop'], wp_json_encode( $settings ) );
		}
	}

	public function test_none_anywhere_is_none() {
		$html = $this->render( array( 'pagination' => 'none' ) );
		$this->assertFalse( $this->config( $html )['pagination'] );
		$this->assertStringNotContainsString( 'class="swiper-pagination', $html );
		$this->assertNotContains( 'wp-swiper--pag-inside', $this->root_classes( $html ) );
	}

	public function test_where_there_is_no_pagination_no_device_has_one() {
		$values = array( 'pagination' => 'bullets', 'pagination_tablet' => 'fraction', 'pagination_mobile' => 'progress' );
		// Continuous scroll, Thumbnails, Collage, a background without controls.
		foreach ( array(
			array( 'effect' => 'slide', 'marquee' => true ),
			array( 'effect' => 'thumbs' ),
			array( 'effect' => 'collage' ),
		) as $case ) {
			$html = $this->render( $case + $values );
			$this->assertStringNotContainsString( 'class="swiper-pagination', $html, wp_json_encode( $case ) );
		}
		$config = $this->config( $this->render( array( 'effect' => 'fade', 'background' => true, 'background_class' => 'hero' ) + $values ) );
		$this->assertFalse( $config['pagination'] );
		$this->assertFalse( $config['paginationTypes'] );
	}

	public function test_the_script_builds_the_device_one() {
		$js = file_get_contents( WP_SWIPER_DIR . 'assets/js/slider.js' );
		$this->assertStringContainsString( 'function paginate( pager, controller, config, swiper )', $js );
		// Swiper's own pagination only with one type everywhere.
		$this->assertStringContainsString( "[ 'bullets', 'fraction' ].indexOf( config.pagination ) !== -1 && config.copies === 1 && ! config.paginationTypes", $js );
		$this->assertStringContainsString( '.wp-swiper .swiper-pagination[hidden]', file_get_contents( WP_SWIPER_DIR . 'assets/css/slider.css' ) );
		// The editor: the fields of every type some device uses.
		$this->assertStringContainsString( "$( '#wp-swiper-pagination_mobile' ).val() || tabletType", $this->admin_js() );
	}
}
