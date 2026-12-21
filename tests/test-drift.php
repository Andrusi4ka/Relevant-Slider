<?php
/**
 * Drift: an effect of its own, not a slider: photos of different sizes
 * drifting across the block, the far ones smaller, darker and slower
 * (drift.js), every photo in turn.
 */
class Test_WP_Swiper_Drift extends WP_Swiper_TestCase {

	public function set_up() {
		parent::set_up();
		WP_Swiper_Render::register_assets();
	}

	public function tear_down() {
		wp_dequeue_script( 'wp-swiper-drift' );
		wp_dequeue_script( 'wp-swiper-slider' );
		wp_dequeue_style( 'wp-swiper-drift' );
		wp_dequeue_style( 'wp-swiper-slider' );
		wp_dequeue_style( 'swiper' );
		parent::tear_down();
	}

	private function drift( $values = array(), $slides = null ) {
		return $this->render( array( 'effect' => 'drift' ) + $values, $slides );
	}

	public function test_an_effect_of_its_own() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertArrayHasKey( 'drift', $fields['effect']['choices'] );
		$this->assertTrue( WP_Swiper_Settings::is_drift( $this->settings( array( 'effect' => 'drift' ) ) ) );
		$this->assertFalse( WP_Swiper_Settings::is_drift( $this->settings( array( 'effect' => 'lanes' ) ) ) );
		// No Swiper (its lightbox loads it), no descriptions under it.
		$this->assertFalse( WP_Swiper_Render::needs_swiper( array( 'effect' => 'drift' ) ) );
		$this->assertFalse( WP_Swiper_Settings::can_describe( $this->settings( array( 'effect' => 'drift' ) ) ) );
		// A background, a shadow (there too), zoom on hover, a gradient; no Ken Burns.
		$this->assertContains( 'drift', WP_Swiper_Settings::BACKGROUND_EFFECTS );
		$this->assertContains( 'drift', WP_Swiper_Settings::SHADOW_EFFECTS );
		$this->assertContains( 'drift', WP_Swiper_Settings::SHADOW_BACKGROUND_EFFECTS );
		$this->assertContains( 'drift', WP_Swiper_Settings::HOVER_ZOOM_EFFECTS );
		$this->assertContains( 'drift', WP_Swiper_Settings::GRADIENT_EFFECTS );
		$this->assertNotContains( 'drift', WP_Swiper_Settings::ZOOM_EFFECTS );
		$this->assertNotContains( 'drift', WP_Swiper_Settings::SINGLE_SLIDE_EFFECTS );
	}

	public function test_its_fields_and_defaults() {
		$fields = WP_Swiper_Settings::fields();
		foreach ( array( 'drift_count', 'drift_speed', 'drift_direction', 'drift_depth', 'drift_slow', 'drift_shuffle', 'drift_size', 'drift_ratio' ) as $key ) {
			$this->assertSame( array( 'drift' ), $fields[ $key ]['effects'], $key );
			$this->assertSame( 'layout', $fields[ $key ]['section'], $key );
		}
		$this->assertSame( 18, $fields['drift_count']['default'] );
		$this->assertSame( 60, $fields['drift_depth']['default'] );
		$this->assertTrue( $fields['drift_slow']['default'] );
		$this->assertTrue( $fields['drift_shuffle']['default'] );
		$this->assertSame( 'original', $fields['drift_ratio']['default'] );
		// The same proportions to choose from as Lanes.
		$this->assertSame( $fields['lanes_ratio']['choices'], $fields['drift_ratio']['choices'] );
		// Per device: the count and the size; no device defaults of their own.
		foreach ( array( 'drift_count', 'drift_size' ) as $key ) {
			$this->assertTrue( $fields[ $key ]['responsive'], $key );
			$this->assertArrayNotHasKey( 'device_defaults', $fields[ $key ], $key );
		}

		// Its main block first, then Size (Height, Photo size, Image proportions), Look, Background.
		$layout = $this->layout_for( 'drift' );
		$this->assertSame( array( 'drift', 'size' ), array_slice( array_keys( $layout ), 0, 2 ) );
		$this->assertSame( array( 'look', 'background' ), array_slice( array_keys( $layout ), -2 ) );
		$this->assertSame( array( 'drift_count', 'drift_speed', 'drift_direction', 'drift_depth', 'drift_slow', 'drift_shuffle' ), $layout['drift'] );
		$this->assertSame( array( 'height', 'drift_size', 'drift_ratio' ), array_slice( $layout['size'], 0, 3 ) );
		$this->assertContains( 'image_shadow', $layout['look'] );
		$this->assertContains( 'background', $layout['background'] );
	}

	public function test_its_proportions() {
		$this->assertSame( 0.0, WP_Swiper_Settings::drift_ratio( $this->settings( array( 'effect' => 'drift' ) ) ) );
		$this->assertSame( round( 16 / 9, 4 ), WP_Swiper_Settings::drift_ratio( $this->settings( array( 'drift_ratio' => '16-9' ) ) ) );
		// Anything else: the field's default (Drift: Original; Lanes: 4:3).
		$this->assertSame( 0.0, WP_Swiper_Settings::drift_ratio( $this->settings( array( 'drift_ratio' => '7x2' ) ) ) );
		$this->assertSame( round( 4 / 3, 4 ), WP_Swiper_Settings::lanes_ratio( $this->settings( array( 'lanes_ratio' => '7x2' ) ) ) );
		// Its own, apart from Lanes': the value of one leaves the other be.
		$both = $this->settings( array( 'drift_ratio' => '9-16', 'lanes_ratio' => '1-1' ) );
		$this->assertSame( round( 9 / 16, 4 ), WP_Swiper_Settings::drift_ratio( $both ) );
		$this->assertSame( 1.0, WP_Swiper_Settings::lanes_ratio( $both ) );
		$this->assertFalse( method_exists( 'WP_Swiper_Settings', 'photo_ratio' ) );
		$this->assertFalse( method_exists( 'WP_Swiper_Settings', 'ratio_choices' ) );
	}

	public function test_its_markup() {
		$html    = $this->drift( array( 'lightbox' => true ) );
		$classes = $this->root_classes( $html );
		$this->assertContains( 'wp-swiper--effect-drift', $classes );
		$this->assertContains( 'wp-swiper--fit-cover', $classes );
		// An empty stage, every photo once in a <template> (drift.js places them); no Swiper.
		$this->assertStringContainsString( '<div class="wp-swiper-drift__stage"></div>', $html );
		$this->assertSame( 1, preg_match( '#<template class="wp-swiper-drift__pool">(.*?)</template>#s', $html, $pool ) );
		$this->assertSame( 3, substr_count( $pool[1], 'class="swiper-slide' ) );
		$this->assertStringNotContainsString( 'data-wp-swiper=', $html );
		$this->assertStringNotContainsString( 'class="swiper"', $html );
		$this->assertStringNotContainsString( 'class="swiper-pagination', $html );
		$this->assertStringNotContainsString( 'class="swiper-button', $html );
		// Their lightbox, and their captions.
		$this->assertContains( 'wp-swiper--lightbox', $classes );
		$this->assertStringContainsString( 'data-wp-swiper-full=', $pool[1] );
		$this->assertStringContainsString( 'On the plate', $this->drift( array(), $this->slides( 2, array( 'caption' => 'On the plate' ) ) ) );
	}

	public function test_its_config() {
		$config = $this->config(
			$this->drift(
				array(
					'drift_count'        => 50,
					'drift_count_mobile' => 6,
					'drift_size'         => 260,
					'drift_size_tablet'  => 10,
					'drift_speed'        => 45,
					'drift_direction'    => 'reverse',
					'drift_depth'        => 140,
					'drift_slow'         => false,
					'drift_shuffle'      => false,
					'drift_ratio'        => '4-3',
					'lightbox'           => true,
				)
			),
			'data-wp-swiper-drift'
		);
		// Per device, a smaller screen inheriting; each held to its limits.
		$this->assertSame( array( 'desktop' => 40, 'tablet' => 40, 'mobile' => 6 ), $config['count'] );
		$this->assertSame( array( 'desktop' => 260, 'tablet' => 40, 'mobile' => 40 ), $config['size'] );
		$this->assertSame( 45, $config['speed'] );
		$this->assertTrue( $config['reverse'] );
		$this->assertSame( 1, $config['depth'] );
		$this->assertFalse( $config['slow'] );
		$this->assertFalse( $config['shuffle'] );
		$this->assertSame( round( 4 / 3, 4 ), $config['ratio'] );
		$this->assertFalse( $config['fill'] );
		$this->assertSame( array( 'radius' ), array_keys( $config['lightbox'] ) );

		// The defaults: right to left, slowed on hover, shuffled, each photo its own proportions.
		$config = $this->config( $this->drift( array( 'height_unit' => 'auto' ) ), 'data-wp-swiper-drift' );
		$this->assertSame( array( 'desktop' => 18, 'tablet' => 18, 'mobile' => 18 ), $config['count'] );
		$this->assertSame( array( 'desktop' => 200, 'tablet' => 200, 'mobile' => 200 ), $config['size'] );
		$this->assertFalse( $config['reverse'] );
		$this->assertSame( 0.6, $config['depth'] );
		$this->assertTrue( $config['slow'] );
		$this->assertTrue( $config['shuffle'] );
		$this->assertSame( 0, $config['ratio'] );
		// Height "Auto": the block fills its column (drift.js).
		$this->assertSame( array( 'desktop' => true, 'tablet' => true, 'mobile' => true ), $config['fill'] );
		// A link on a slide: no lightbox.
		$linked = $this->drift( array( 'lightbox' => true ), $this->slides( 2, array( 'link' => 'https://example.com/' ) ) );
		$this->assertFalse( $this->config( $linked, 'data-wp-swiper-drift' )['lightbox'] );
	}

	public function test_photos_only() {
		$slides   = $this->slides( 2 );
		$slides[] = array(
			'id'      => $this->video(),
			'caption' => '',
			'link'    => '',
			'new_tab' => false,
			'poster'  => 0,
		);
		preg_match( '#<template class="wp-swiper-drift__pool">(.*?)</template>#s', $this->drift( array(), $slides ), $pool );
		$this->assertSame( 2, substr_count( $pool[1], 'class="swiper-slide' ) );
		$this->assertStringNotContainsString( '<video', $pool[1] );

		// Videos only: nothing for a visitor, a word for those who can fix it.
		$videos = array( $slides[2] );
		$this->assertSame( '', $this->drift( array(), $videos ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertStringContainsString( 'Drift shows photos only', $this->drift( array(), $videos ) );
	}

	public function test_its_files() {
		// A page of its own (the other tests' files left out).
		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;
		WP_Swiper_Render::register_assets();
		$this->drift();
		$this->assertTrue( wp_script_is( 'wp-swiper-drift', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'wp-swiper-drift', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'wp-swiper', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'wp-swiper-slider', 'enqueued' ) );
		$this->assertFalse( wp_style_is( 'swiper', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'wp-swiper-lanes', 'enqueued' ) );
		$this->assertContains( 'wp-swiper', wp_scripts()->query( 'wp-swiper-drift', 'registered' )->deps );
		// The editor's preview has them too.
		$this->assertSame( 2, substr_count( $this->preview_php(), "'wp-swiper-drift'" ) );
		// frontend.js sets it up once drift.js is there, and drift.js after a late load.
		$frontend = file_get_contents( WP_SWIPER_DIR . 'assets/js/frontend.js' );
		$this->assertStringContainsString( "querySelectorAll( '[data-wp-swiper-drift]' )", $frontend );
		$drift_js = file_get_contents( WP_SWIPER_DIR . 'assets/js/drift.js' );
		$this->assertStringContainsString( 'window.wpSwiperDrift = drift;', $drift_js );
		$this->assertStringContainsString( 'window.wpSwiperInit();', $drift_js );
		// Independent of Lanes (the user's rule): its own helpers in drift.js,
		// none shared through frontend.js, and lanes.js keeps its own.
		$lanes_js = file_get_contents( WP_SWIPER_DIR . 'assets/js/lanes.js' );
		foreach ( array( 'ownRatio', 'fitStream', 'streamLightbox' ) as $name ) {
			$this->assertStringNotContainsString( $name, $frontend );
			$this->assertStringNotContainsString( 'shared.' . $name, $drift_js );
			$this->assertStringNotContainsString( 'shared.' . $name, $lanes_js );
		}
		foreach ( array( 'function ownRatio(', 'function fitHeight(', 'function lightbox(' ) as $own ) {
			$this->assertStringContainsString( $own, $drift_js );
		}
		$this->assertStringContainsString( 'function fitHeight()', $lanes_js );
		// Its stylesheet in <head> for a page that has it.
		$id = $this->slider( null, array( 'effect' => 'drift' ) );
		$this->assertSame( array( 'drift' ), WP_Swiper_Render::content_effects( '[wp_swiper id="' . $id . '"]' ) );
		$this->assertFalse( WP_Swiper_Render::content_needs_swiper( '[wp_swiper id="' . $id . '"]' ) );
	}

	public function test_as_a_background() {
		$html    = $this->drift(
			array(
				'background'       => true,
				'background_class' => 'hero',
				'drift_slow'       => true,
				'image_shadow'     => true,
				'lightbox'         => true,
			)
		);
		$classes = $this->root_classes( $html );
		$this->assertContains( 'wp-swiper--background', $classes );
		// Its photos stand apart there too: their shadow stays.
		$this->assertContains( 'wp-swiper--shadow', $classes );
		$config = $this->config( $html, 'data-wp-swiper-drift' );
		// No pointer reaches it, nor a click.
		$this->assertFalse( $config['slow'] );
		$this->assertFalse( $config['lightbox'] );
		$this->assertStringContainsString( 'data-wp-swiper-bg="hero"', $html );
	}

	public function test_height_auto_help() {
		// No free height: 500px (fillHeight( root, true, 0 )), not the first image's proportions.
		$help = WP_Swiper_Settings::fields()['height']['help_stream'];
		$this->assertStringContainsString( 'where there is none', $help );
		$this->assertStringContainsString( '500px.', $help );
		$this->assertStringNotContainsString( 'proportions', $help );

		$id = $this->slider( null, array( 'effect' => 'drift' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ob_start();
		WP_Swiper_Admin::render_settings_box( get_post( $id ) );
		$html = ob_get_clean();
		// Rendered hidden: admin.js shows it for Lanes and Drift.
		$this->assertStringContainsString( 'class="wp-swiper-tip wp-swiper-help-stream" tabindex="0" role="img" aria-label="' . esc_attr( $help ) . '"', $html );
		$this->assertSame( 1, substr_count( $html, 'wp-swiper-help-stream' ) );
	}

	public function test_the_editor() {
		$js = $this->admin_js();
		// Not a slider: no Controls (its menu item goes), no Image fit, no Slides per view, no videos.
		$this->assertStringContainsString( "s.drift = s.effect === 'drift';", $js );
		$this->assertStringContainsString( 'if ( s.collage || s.lanes || s.drift ) {', $js );
		$this->assertStringContainsString( "field( 'image_fit' ).toggle( ! s.collage && ! s.lanes && ! s.drift );", $js );
		$this->assertStringContainsString( "field( 'slides_per_view' ).toggle( ! s.autoWidth && ! s.single && ! s.lanes && ! s.drift );", $js );
		// Slow down on hover not for a background.
		$this->assertStringContainsString( "field( 'drift_slow' ).hide();", $js );
		// Height says what it measures.
		$this->assertStringContainsString( 's.lanes || s.drift ? i18n.heightLabels.stream', $js );

		// Height's help for Lanes and Drift (instead of the others).
		$this->assertStringContainsString( "$( '.wp-swiper-help-stream' ).each(", $js );
		$this->assertStringContainsString( "siblings( '.wp-swiper-help, .wp-swiper-help-contain' ).prop( 'hidden', true );", $js );

		// What it can do, under the menu.
		$notes = WP_Swiper_Settings::effect_notes()['effects']['drift'];
		$this->assertNotEmpty( $notes );
		foreach ( $notes as $point ) {
			$this->assertLessThanOrEqual( 120, strlen( $point ) );
		}
	}
}
