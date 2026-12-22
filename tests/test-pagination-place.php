<?php
/**
 * The pagination's place per device: Pagination position, placement and
 * offset for tablet and mobile (render-pagination.php, slider.js
 * paginationPlace(), slider.css --wp-swiper-pag-offset). Every pagination.
 */
class Test_WP_Swiper_Pagination_Place extends WP_Swiper_TestCase {

	const FIELDS = array( 'pagination_position', 'pagination_position_vertical', 'pagination_placement', 'pagination_offset' );

	public function test_the_fields_are_per_device() {
		$fields   = WP_Swiper_Settings::fields();
		$defaults = WP_Swiper_Settings::defaults();
		foreach ( self::FIELDS as $name ) {
			$this->assertTrue( $fields[ $name ]['responsive'], $name );
			// Tablet and mobile inherit the larger screen's.
			$this->assertSame( '', $defaults[ $name . '_tablet' ], $name );
			$this->assertSame( '', $defaults[ $name . '_mobile' ], $name );
		}
	}

	public function test_pagination_width_in_px_or_percent_per_device() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertSame( 'pagination_width_unit', $fields['pagination_width']['unit'] );
		$this->assertSame( array( 'px', '%' ), array_keys( $fields['pagination_width_unit']['choices'] ) );
		$this->assertTrue( $fields['pagination_width_unit']['responsive'] );
		$this->assertContains( 'pagination_width', WP_Swiper_Settings::blocks()['controls']['pagination']['fields'] );

		$html = $this->render(
			array(
				'pagination_width'             => 80,
				'pagination_width_tablet'      => 600,
				'pagination_width_unit_tablet' => 'px',
				'pagination_width_mobile'      => 140,
			)
		);
		// The phone inherits the tablet's px.
		foreach ( array( '--wp-swiper-pagination-width:80%', '--wp-swiper-pagination-width-tablet:600px', '--wp-swiper-pagination-width-mobile:140px' ) as $property ) {
			$this->assertStringContainsString( $property, $html, $property );
		}
		// % at most 100; none set, none in the style; a vertical slider or no pagination: none.
		$this->assertStringContainsString( '--wp-swiper-pagination-width:100%', $this->render( array( 'pagination_width' => 140 ) ) );
		$this->assertStringNotContainsString( '--wp-swiper-pagination-width', $this->render() );
		$this->assertStringNotContainsString( '--wp-swiper-pagination-width', $this->render( array( 'pagination_width' => 50, 'direction' => 'vertical' ) ) );
		$this->assertStringNotContainsString( '--wp-swiper-pagination-width', $this->render( array( 'pagination_width' => 50, 'pagination' => 'none' ) ) );
	}

	public function test_a_device_value_is_sanitized() {
		$clean = WP_Swiper_Settings::sanitize(
			array(
				'pagination_position_tablet'  => 'top-left',
				'pagination_position_mobile'  => 'middle;x',
				'pagination_placement_mobile' => 'outside',
				'pagination_offset_tablet'    => '8',
				'pagination_offset_mobile'    => '',
			)
		);
		$this->assertSame( 'top-left', $clean['pagination_position_tablet'] );
		$this->assertSame( '', $clean['pagination_position_mobile'] );
		$this->assertSame( 'outside', $clean['pagination_placement_mobile'] );
		$this->assertEquals( 8, $clean['pagination_offset_tablet'] );
		$this->assertSame( '', $clean['pagination_offset_mobile'] );
	}

	public function test_one_place_everywhere_needs_no_script() {
		foreach ( array( 'bullets', 'fraction', 'progress' ) as $type ) {
			$this->assertFalse( $this->config( $this->render( array( 'pagination' => $type ) ) )['paginationPlace'], $type );
			// The same value as desktop set on tablet: still one place.
			$this->assertFalse( $this->config( $this->render( array( 'pagination' => $type, 'pagination_placement_tablet' => 'inside' ) ) )['paginationPlace'], $type );
		}
		$this->assertFalse( $this->config( $this->render( array( 'pagination' => 'none', 'pagination_placement_mobile' => 'outside' ) ) )['paginationPlace'] );
	}

	public function test_each_device_has_its_place() {
		foreach ( array( 'bullets', 'fraction', 'progress' ) as $type ) {
			$html = $this->render(
				array(
					'pagination'                  => $type,
					'pagination_position'         => 'bottom-right',
					'pagination_position_tablet'  => 'top-center',
					'pagination_placement_mobile' => 'outside',
				)
			);
			$this->assertSame(
				array(
					'desktop' => array( 'wp-swiper--pag-bottom', 'wp-swiper--pag-right', 'wp-swiper--pag-inside' ),
					'tablet'  => array( 'wp-swiper--pag-top', 'wp-swiper--pag-center', 'wp-swiper--pag-inside' ),
					// Mobile: tablet's position, its own placement.
					'mobile'  => array( 'wp-swiper--pag-top', 'wp-swiper--pag-center', 'wp-swiper--pag-outside' ),
				),
				$this->config( $html )['paginationPlace'],
				$type
			);
			// The markup is desktop's: its classes, the pagination inside .swiper.
			$classes = $this->root_classes( $html );
			foreach ( array( 'wp-swiper--pag-bottom', 'wp-swiper--pag-right', 'wp-swiper--pag-inside' ) as $class ) {
				$this->assertContains( $class, $classes, $type );
			}
			$this->assertNotContains( 'wp-swiper--pag-top', $classes, $type );
		}
	}

	public function test_a_vertical_slider_uses_its_own_position() {
		$html = $this->render(
			array(
				'direction'                           => 'vertical',
				'pagination_position_vertical_mobile' => 'left-top',
				'pagination_placement_tablet'         => 'outside',
			)
		);
		$this->assertSame(
			array(
				'desktop' => array( 'wp-swiper--pagv-right', 'wp-swiper--pagv-center', 'wp-swiper--pag-inside' ),
				'tablet'  => array( 'wp-swiper--pagv-right', 'wp-swiper--pagv-center', 'wp-swiper--pag-outside' ),
				'mobile'  => array( 'wp-swiper--pagv-left', 'wp-swiper--pagv-top', 'wp-swiper--pag-outside' ),
			),
			$this->config( $html )['paginationPlace']
		);
	}

	public function test_the_offset_per_device() {
		$style = $this->root_style( $this->render( array( 'pagination_offset' => 20 ) ) );
		$this->assertStringContainsString( '--wp-swiper-pagination-offset:20px', $style );
		$this->assertStringNotContainsString( '--wp-swiper-pagination-offset-tablet', $style );
		$this->assertStringNotContainsString( '--wp-swiper-pagination-offset-mobile', $style );

		$style = $this->root_style( $this->render( array( 'pagination_offset_tablet' => 8, 'pagination_offset_mobile' => 0 ) ) );
		$this->assertStringContainsString( '--wp-swiper-pagination-offset:16px', $style );
		$this->assertStringContainsString( '--wp-swiper-pagination-offset-tablet:8px', $style );
		$this->assertStringContainsString( '--wp-swiper-pagination-offset-mobile:0px', $style );
	}

	public function test_the_css_takes_the_offset_of_the_device() {
		$css = file_get_contents( WP_SWIPER_DIR . 'assets/css/slider.css' );
		// The rules read the device's offset only, never desktop's directly.
		$this->assertSame( 1, substr_count( $css, '--wp-swiper-pag-offset: var(--wp-swiper-pagination-offset, 16px)' ) );
		$this->assertStringContainsString( '--wp-swiper-pag-offset: var(--wp-swiper-pagination-offset-tablet, var(--wp-swiper-pagination-offset, 16px))', $css );
		$this->assertStringContainsString( '--wp-swiper-pag-offset: var(--wp-swiper-pagination-offset-mobile, var(--wp-swiper-pagination-offset-tablet, var(--wp-swiper-pagination-offset, 16px)))', $css );
		$this->assertSame( 3, substr_count( $css, 'var(--wp-swiper-pagination-offset, 16px)' ) );
		$this->assertGreaterThan( 5, substr_count( $css, 'var(--wp-swiper-pag-offset, 16px)' ) );
	}
}
