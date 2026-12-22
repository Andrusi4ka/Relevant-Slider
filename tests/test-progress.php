<?php
/**
 * Progress bars pagination: a bar per slide that fills while it is shown,
 * with the slide's Label (or number) under it (slider.js progressBars()).
 */
class Test_WP_Swiper_Progress extends WP_Swiper_TestCase {

	private function progress( $values = array(), $slides = null ) {
		return $this->render( array( 'pagination' => 'progress' ) + $values, $slides );
	}

	public function test_a_pagination_of_its_own() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertArrayHasKey( 'progress', $fields['pagination']['choices'] );
		$this->assertSame( 'title', $fields['pagination_progress_labels']['default'] );
		$this->assertSame( array( 'none', 'number', 'title', 'both' ), array_keys( $fields['pagination_progress_labels']['choices'] ) );
		$this->assertSame( 'progress', WP_Swiper_Settings::sanitize( array( 'pagination' => 'progress' ) )['pagination'] );
		// The old "progressbar" still becomes Bullets: a value of its own.
		$this->assertSame( 'bullets', WP_Swiper_Settings::get( $this->slider( null, array( 'pagination' => 'progressbar' ) ) )['pagination'] );
	}

	public function test_its_fields_in_the_pagination_style_block() {
		$fields = WP_Swiper_Settings::blocks()['controls']['pagination_style']['fields'];
		foreach ( array( 'pagination_progress_labels', 'pagination_progress_height', 'pagination_progress_gap', 'pagination_progress_width', 'pagination_progress_font_size' ) as $name ) {
			$this->assertContains( $name, $fields, $name );
		}
	}

	public function test_config_has_the_labels_of_the_slides() {
		$slides = $this->slides( 3 );
		$slides[0]['label'] = 'RIB-turer';
		$slides[1]['label'] = '<b>Event</b> og grupper';
		$slides[0]['label_color'] = '#0EBAC5';
		$slides[1]['label_color'] = 'red;background:url(x)';
		$slides[2]['label_color'] = 'rgba(255, 255, 255, 0.5)';
		$config = $this->config( $this->progress( array( 'pagination_progress_labels' => 'both' ), $slides ) );

		$this->assertSame( 'progress', $config['pagination'] );
		$this->assertSame( 'both', $config['progress']['labels'] );
		// Plain text; a slide without one: '' (slider.js shows its number).
		$this->assertSame( array( 'RIB-turer', 'Event og grupper', '' ), $config['progress']['titles'] );
		// Each one's own color, checked ('': the pagination's).
		$this->assertSame( array( '#0ebac5', '', 'rgba(255,255,255,0.5)' ), $config['progress']['colors'] );
	}

	public function test_no_labels_for_other_paginations_or_the_marquee() {
		$this->assertFalse( $this->config( $this->render( array( 'pagination' => 'bullets' ) ) )['progress'] );
		$marquee = $this->config( $this->progress( array( 'marquee' => true ) ) );
		$this->assertFalse( $marquee['pagination'] );
		$this->assertFalse( $marquee['progress'] );
	}

	public function test_sizes_per_device() {
		$html = $this->progress(
			array(
				'pagination_progress_height'        => 5,
				'pagination_progress_gap_tablet'    => 4,
				'pagination_progress_width_mobile'  => 90,
				'pagination_progress_font_size'     => 13,
			)
		);
		foreach ( array( '--wp-swiper-progress-height:5px', '--wp-swiper-progress-gap-tablet:4px', '--wp-swiper-progress-width-mobile:90px', '--wp-swiper-progress-font:13px' ) as $property ) {
			$this->assertStringContainsString( $property, $html, $property );
		}
		// None with the bullets.
		$this->assertStringNotContainsString( '--wp-swiper-progress', $this->render( array( 'pagination_progress_height' => 5 ) ) );
	}

	public function test_bar_width_in_px_or_percent() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertSame( 'pagination_progress_width_unit', $fields['pagination_progress_width']['unit'] );
		$this->assertSame( 'px', $fields['pagination_progress_width_unit']['default'] );
		$this->assertSame( array( 'px', '%' ), array_keys( $fields['pagination_progress_width_unit']['choices'] ) );
		$this->assertTrue( $fields['pagination_progress_width_unit']['responsive'] );

		// Old sliders: px. Tablet's own unit, the phone inherits it; % at most 100.
		$html = $this->progress(
			array(
				'pagination_progress_width'             => 200,
				'pagination_progress_width_tablet'      => 30,
				'pagination_progress_width_unit_tablet' => '%',
				'pagination_progress_width_mobile'      => 250,
			)
		);
		foreach ( array( '--wp-swiper-progress-width:200px', '--wp-swiper-progress-width-tablet:30%', '--wp-swiper-progress-width-mobile:100%' ) as $property ) {
			$this->assertStringContainsString( $property, $html, $property );
		}
		// Wider than the old 600px limit: kept.
		$this->assertSame( 1500, (int) WP_Swiper_Settings::sanitize( array( 'pagination_progress_width' => 1500 ) )['pagination_progress_width'] );
		// No width, no property, whatever the unit.
		$this->assertStringNotContainsString( '--wp-swiper-progress-width', $this->progress( array( 'pagination_progress_width_unit' => '%' ) ) );
		// Something else is no unit: px.
		$this->assertSame( 'px', WP_Swiper_Settings::sanitize( array( 'pagination_progress_width_unit' => 'em' ) )['pagination_progress_width_unit'] );
	}
	public function test_the_pagination_block_is_there() {
		$this->assertSame( 1, substr_count( $this->progress(), 'class="swiper-pagination swiper-no-swiping"' ) );
	}

	public function test_posted_slides_keep_their_label() {
		$image = $this->image();
		$_POST = array(
			'wp_swiper_slides' => array(
				'id'      => array( $image, $image ),
				'embed'   => array( '', '' ),
				'caption' => array( '', '' ),
				'link'    => array( '', '' ),
				'new_tab' => array( '0', '0' ),
				'poster'  => array( '', '' ),
				'label'   => array( "  <i>Havrafting</i>\n ", str_repeat( 'a', 80 ) ),
				'label_color' => array( '#FFFFFF', 'expression(alert(1))' ),
			),
		);
		$slides = WP_Swiper_Admin::posted_slides();
		$this->assertSame( 'Havrafting', $slides[0]['label'] );
		$this->assertSame( '#ffffff', $slides[0]['label_color'] );
		$this->assertSame( '', $slides[1]['label_color'] );
		$this->assertSame( WP_Swiper_Settings::LABEL_MAX, strlen( $slides[1]['label'] ) );

		// Forms from before labels: none.
		unset( $_POST['wp_swiper_slides']['label'], $_POST['wp_swiper_slides']['label_color'] );
		$this->assertSame( '', WP_Swiper_Admin::posted_slides()[0]['label'] );
		$this->assertSame( '', WP_Swiper_Admin::posted_slides()[0]['label_color'] );
	}

	public function test_slide_row_and_window_have_the_label() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$slides             = $this->slides( 1 );
		$slides[0]['label'] = 'Yacht "x"';
		$slides[0]['label_color'] = '#0ebac5';
		ob_start();
		WP_Swiper_Admin::render_slides_box( get_post( $this->slider( $slides ) ) );
		$html = ob_get_clean();

		$this->assertStringContainsString( '<input type="hidden" name="wp_swiper_slides[label][]" value="Yacht &quot;x&quot;">', $html );
		$this->assertStringContainsString( 'data-mark="label">', $html );
		$this->assertStringContainsString( '<input type="hidden" name="wp_swiper_slides[label_color][]" value="#0ebac5">', $html );
		// The input as wide as the row, its color in the same row.
		$this->assertStringContainsString( '<input type="text" id="wp-swiper-label-input" class="large-text" maxlength="' . WP_Swiper_Settings::LABEL_MAX . '">', $html );
		$row = substr( $html, strpos( $html, 'class="wp-swiper-modal__label-row"' ) );
		$this->assertLessThan( strpos( $row, 'id="wp-swiper-modal-panel-link"' ), strpos( $row, 'data-prop="label_color"' ) );
		$this->assertLessThan( strpos( $row, 'data-prop="label_color"' ), strpos( $row, 'id="wp-swiper-label-input"' ) );
	}

	public function test_scripts_have_it() {
		$slider = file_get_contents( WP_SWIPER_DIR . 'assets/js/slider.js' );
		$this->assertStringContainsString( 'function progressBars( pager, controller, config, swiper )', $slider );
		// Never Swiper's own pagination for it.
		$this->assertStringContainsString( "config.pagination !== 'progress'", $slider );
		$this->assertStringContainsString( "'pagination_progress_labels'", $this->admin_js() );
		$this->assertStringContainsString( "'--wp-swiper-progress-label-color'", $slider );
		$this->assertStringContainsString( "'caption_color', 'description_color', 'label_color'", file_get_contents( WP_SWIPER_DIR . 'assets/js/admin-colors.js' ) );
		$this->assertStringContainsString( 'color: var(--wp-swiper-progress-label-color, var(--swiper-pagination-color, #fff));', file_get_contents( WP_SWIPER_DIR . 'assets/css/slider.css' ) );
	}
}
