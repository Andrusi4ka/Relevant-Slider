<?php
/**
 * Direction and Lanes (Rows / Columns) per device: the fields, what the
 * slider gives direction.js where they differ, and that a slider with one
 * direction is drawn as ever.
 */
class Test_WP_Swiper_Direction_Devices extends WP_Swiper_TestCase {

	const EFFECTS = array( 'slide', 'cube', 'coverflow', 'flip', 'cards', 'creative', 'thumbs' );

	private function turn( $html ) {
		return $this->config( $html, 'data-wp-swiper-turn' );
	}

	public function test_the_fields_are_per_device() {
		$fields   = WP_Swiper_Settings::fields();
		$defaults = WP_Swiper_Settings::defaults();
		foreach ( array( 'direction', 'lanes_orientation' ) as $name ) {
			$this->assertTrue( $fields[ $name ]['responsive'], $name );
			$this->assertSame( 'select', $fields[ $name ]['type'], $name );
			$this->assertArrayNotHasKey( 'segmented', $fields[ $name ], $name );
			$this->assertSame( '', $defaults[ $name . '_tablet' ], $name );
			$this->assertSame( '', $defaults[ $name . '_mobile' ], $name );
			$this->assertContains( $name . '_mobile', WP_Swiper_Settings::layout_keys(), $name );
		}
		$clean = WP_Swiper_Settings::sanitize( array( 'direction_tablet' => 'vertical', 'direction_mobile' => 'sideways' ) );
		$this->assertSame( 'vertical', $clean['direction_tablet'] );
		$this->assertSame( '', $clean['direction_mobile'] );
	}

	public function test_one_direction_is_drawn_as_ever() {
		$slides = $this->slides( 3 );
		// The page's first image alone has fetchpriority: not one of those compared.
		$this->render( array(), $slides );
		foreach ( array( 'horizontal', 'vertical' ) as $direction ) {
			$html = $this->render( array( 'direction' => $direction ), $slides );
			$this->assertStringNotContainsString( 'data-wp-swiper-turn', $html );
			$this->assertSame( $direction, $this->config( $html )['direction'] );
			// The same said on each device: the same slider.
			$this->assertSame( $html, $this->render( array( 'direction' => $direction, 'direction_tablet' => $direction, 'direction_mobile' => $direction ), $slides ) );
		}
	}

	public function test_each_direction_as_a_slider_of_its_own() {
		foreach ( self::EFFECTS as $effect ) {
			$set  = array( 'effect' => $effect, 'image_fit' => 'contain', 'pagination_width' => 50, 'slide_ratio' => '4-3' );
			$html = $this->render( array( 'direction_mobile' => 'vertical' ) + $set );
			$this->assertStringNotContainsString( 'data-wp-swiper=', $html, $effect );
			$turn = $this->turn( $html );
			$this->assertSame( array( 'desktop' => 'horizontal', 'tablet' => 'horizontal', 'mobile' => 'vertical' ), $turn['directions'], $effect );
			// The markup's own block: desktop's.
			$this->assertContains( 'wp-swiper--horizontal', $this->root_classes( $html ), $effect );
			foreach ( array( 'horizontal', 'vertical' ) as $direction ) {
				$alone = $this->render( array( 'direction' => $direction ) + $set );
				$this->assertSame( $this->config( $alone ), $turn[ $direction ]['config'], "$effect $direction" );
				$this->assertSame( $this->root_classes( $alone ), explode( ' ', $turn[ $direction ]['class'] ), "$effect $direction" );
				$this->assertSame( $this->root_style( $alone ), $turn[ $direction ]['style'], "$effect $direction" );
			}
		}
	}

	public function test_the_phone_inherits_the_tablet() {
		$turn = $this->turn( $this->render( array( 'direction_tablet' => 'vertical' ) ) );
		$this->assertSame( array( 'desktop' => 'horizontal', 'tablet' => 'vertical', 'mobile' => 'vertical' ), $turn['directions'] );
	}

	public function test_where_the_slides_do_not_move_there_is_no_direction() {
		foreach ( array( array( 'effect' => 'fade' ), array( 'effect' => 'thumbs', 'thumbs_transition' => 'fade' ) ) as $set ) {
			$html = $this->render( $set + array( 'direction_mobile' => 'vertical' ) );
			$this->assertStringNotContainsString( 'data-wp-swiper-turn', $html );
			$this->assertSame( 'horizontal', $this->config( $html )['direction'] );
		}
	}

	public function test_descriptions_where_it_is_horizontal() {
		$slides = $this->slides( 2, array( 'description' => 'About it' ) );
		foreach ( array( array( 'direction_mobile' => 'vertical' ), array( 'direction' => 'vertical', 'direction_mobile' => 'horizontal' ) ) as $set ) {
			$html = $this->render( $set, $slides );
			$this->assertSame( 1, substr_count( $html, 'class="wp-swiper-descriptions' . ' ' ) + substr_count( $html, 'class="wp-swiper-descriptions"' ) );
			$turn = $this->turn( $html );
			$this->assertTrue( $turn['horizontal']['config']['descriptions'] );
			$this->assertFalse( $turn['vertical']['config']['descriptions'] );
		}
	}

	public function test_its_script_only_where_it_is_needed() {
		WP_Swiper_Render::register_assets();
		wp_scripts()->queue = array();
		$this->render( array( 'direction' => 'vertical' ) );
		$this->assertFalse( wp_script_is( 'wp-swiper-direction' ) );
		$this->render( array( 'direction_mobile' => 'vertical' ) );
		$this->assertTrue( wp_script_is( 'wp-swiper-direction' ) );
		$this->assertSame( array( 'wp-swiper-slider' ), wp_scripts()->registered['wp-swiper-direction']->deps );
	}

	public function test_lanes_per_device() {
		$columns = function ( $set ) {
			return $this->config( $this->render( $set + array( 'effect' => 'lanes' ) ), 'data-wp-swiper-lanes' )['columns'];
		};
		$this->assertFalse( $columns( array() ) );
		$this->assertTrue( $columns( array( 'lanes_orientation' => 'columns' ) ) );
		$this->assertSame( array( 'desktop' => false, 'tablet' => false, 'mobile' => true ), $columns( array( 'lanes_orientation_mobile' => 'columns' ) ) );
	}
}
