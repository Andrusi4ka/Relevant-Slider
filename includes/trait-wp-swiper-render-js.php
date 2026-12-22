<?php
/**
 * WP_Swiper_Render: a slider's config for slider.js (data-wp-swiper),
 * built in four groups whose keys follow one another in the same order as
 * always (the JSON reads the same).
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Js {

	/**
	 * Swiper config passed to JS through a data attribute.
	 *
	 * @param array $settings Slider settings.
	 * @param int   $count    Number of real slides.
	 * @param int   $copies   How many times the markup repeats them (loop mode).
	 * @param bool  $videos   Some slides are videos.
	 * @return array
	 */
	private static function js_config( $settings, $count, $copies, $videos ) {
		return array_merge(
			self::play_config( $settings, $count, $copies, $videos ),
			self::effects_config( $settings ),
			self::controls_config( $settings, $videos ),
			self::layout_config( $settings )
		);
	}

	/**
	 * Videos, the effect, direction, speed, loop and the slides' count.
	 *
	 * @param array $settings Slider settings.
	 * @param int   $count    Number of real slides.
	 * @param int   $copies   How many times the markup repeats them (loop mode).
	 * @param bool  $videos   Some slides are videos.
	 * @return array
	 */
	private static function play_config( $settings, $count, $copies, $videos ) {
		return array(
			// Video slides: how they play (frontend.js videos()).
			'video'      => $videos ? array(
				'autoplay' => (bool) $settings['video_autoplay'],
				'muted'    => (bool) $settings['video_muted'],
				'loop'     => (bool) $settings['video_loop'],
				// Without autoplay the visitor starts it: the controls then always show.
				'controls' => $settings['video_controls'] || ! $settings['video_autoplay'],
				'pause'    => (bool) $settings['video_pause'],
				// Waits for the end of a video: the slider's autoplay (not the marquee)
				// and the video's own; it then plays once.
				'wait'     => $settings['video_wait'] && $settings['video_autoplay'] && $settings['autoplay'] && ! WP_Swiper_Settings::is_marquee( $settings ),
				'preload'  => $settings['video_preload'],
			) : false,
			'effect'     => $settings['effect'],
			// The effect shows exactly one slide (fade, cube...): no slides per view.
			'single'     => in_array( $settings['effect'], WP_Swiper_Settings::SINGLE_SLIDE_EFFECTS, true ),
			'direction'  => $settings['direction'],
			'speed'      => $settings['speed'],
			'loop'       => self::loops( $settings, $count ),
			// Real number of slides; the markup holds $copies copies of them.
			'slideCount' => $count,
			'copies'     => $copies,
			// Effect depth shading; never with "Contain", where it would cover the
			// empty band around the image too.
			'shadows'    => $settings['effect_shadows'] && 'contain' !== $settings['image_fit'] && 'flip' !== $settings['effect'],
		);
	}

	/**
	 * Each effect's own options (false for the others) and the thumbnails
	 * strip.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function effects_config( $settings ) {
		return array(
			// Depth and stretch per device ({ mobile, tablet, desktop }).
			'coverflow' => 'coverflow' === $settings['effect'] ? array(
				'rotate'  => $settings['coverflow_rotate'],
				'depth'   => array_map( 'intval', WP_Swiper_Settings::responsive( $settings, 'coverflow_depth' ) ),
				'stretch' => array_map( 'intval', WP_Swiper_Settings::responsive( $settings, 'coverflow_stretch' ) ),
				'scale'   => $settings['coverflow_scale'],
			) : false,
			'cube'      => 'cube' === $settings['effect'] ? array(
				'shadow'       => $settings['cube_shadow'],
				'offset'       => $settings['cube_shadow_offset'],
				'scale'        => $settings['cube_shadow_scale'],
				// Not with "Contain": it would shade the empty band around the image too.
				'slideShadows' => $settings['cube_slide_shadows'] && 'contain' !== $settings['image_fit'],
			) : false,
			// Fade's Transition: Sweep, from a side (slider.js sweep()); Dissolve: false.
			'fade'      => self::sweeps( $settings ) ? array(
				'sweep' => true,
				'from'  => $settings['fade_sweep_from'],
			) : false,
			'creative'  => 'creative' === $settings['effect'] ? array(
				'style'    => $settings['creative_style'],
				'carousel' => WP_Swiper_Settings::carousel( $settings ),
			) : false,
			'cards'     => 'cards' === $settings['effect'] ? array(
				// 5..15 (wider ranges were allowed before): below, the far cards fly
				// off the page; above, even three cards spread past the block.
				'offset' => max( 5, min( 15, (int) $settings['cards_offset'] ) ),
				'rotate' => $settings['cards_rotate'],
				'tilt'   => $settings['cards_tilt'],
			) : false,
			// The thumbnails strip, a Swiper of its own (frontend.js thumbs()).
			'thumbs'    => WP_Swiper_Settings::is_thumbs( $settings ) ? array(
				'perView' => WP_Swiper_Settings::responsive( $settings, 'thumbs_per_view' ),
				// "Thumbnail height" per device, px; 0 = from perView (frontend.js).
				'height'  => array_map( 'intval', WP_Swiper_Settings::responsive( $settings, 'thumbs_height' ) ),
				'gap'     => WP_Swiper_Settings::responsive( $settings, 'thumbs_gap' ),
				'center'  => 'center' === $settings['thumbs_align'],
				// Per device, a column beside the slider: frontend.js works out its width
				// from the thumbnails' proportions and frame (its width, one side).
				'side'    => WP_Swiper_Settings::thumbs_side( $settings ),
				'ratio'   => self::thumbs_ratio( $settings ),
				'frame'   => (int) $settings['thumbs_border_width'],
				// "Arrows" (Controls): on the strip, to the previous / next slide.
				'arrows'  => (bool) $settings['navigation'],
				// "Transition": the slides fade instead of sliding.
				'fade'    => 'fade' === $settings['thumbs_transition'],
			) : false,
		);
	}

	/**
	 * Autoplay, arrows, pagination, keyboard, the mouse, the marquee and the
	 * lightbox.
	 *
	 * @param array $settings Slider settings.
	 * @param bool  $videos   Some slides are videos.
	 * @return array
	 */
	private static function controls_config( $settings, $videos ) {
		$marquee = WP_Swiper_Settings::is_marquee( $settings );
		return array(
			'autoplay'        => $settings['autoplay'] ? array(
				'delay'             => $settings['autoplay_delay'],
				'pauseOnMouseEnter' => $settings['pause_on_hover'],
			) : false,
			// The marquee runs on its own: no controls (its own autoplay, frontend.js).
			// Thumbnails: the arrows are the strip's (`thumbs` above), not the slider's.
			'navigation'      => $settings['navigation'] && ! $marquee && ! WP_Swiper_Settings::is_thumbs( $settings ),
			// The pagination: desktop's, else the first device's that has one;
			// its type on each device when they differ (slider.js paginationByDevice()).
			'pagination'      => $marquee ? false : self::pagination_type( $settings ),
			'paginationTypes' => $marquee ? false : self::pagination_types_config( $settings ),
			'keyboard'        => $settings['keyboard'] && ! $marquee,
			// The mouse drags the slides (Swiper's simulateTouch; a finger always
			// swipes). The marquee has no dragging at all (slider.js).
			'mouseDrag'       => $settings['mouse_drag'] && ! $marquee,
			'marquee'         => $marquee ? array(
				'speed'   => $settings['marquee_speed'],
				'pause'   => $settings['pause_on_hover'],
				// Left to right (a vertical slider: top to bottom).
				'reverse' => 'reverse' === $settings['marquee_direction'],
			) : false,
			'lightbox'        => $settings['lightbox'] ? array(
				// Corners of the image and of the strip's thumbnails, per device.
				'radius'      => WP_Swiper_Settings::lightbox_image_radius( $settings ),
				'thumbRadius' => self::lightbox_radius( $settings, 'lightbox_thumbs_radius', 'thumbs_radius' ),
				// The strip again under the lightbox image (sized like `thumbs` above).
				'thumbs' => WP_Swiper_Settings::is_thumbs( $settings ) && ! empty( $settings['lightbox_thumbs'] ),
				// Video slides open in it too ("Videos in the lightbox").
				'videos' => $videos && ! empty( $settings['lightbox_videos'] ),
			) : false,
		);
	}

	/**
	 * Slides per view, gaps, widths, Height "Auto", Zoom and the wider
	 * active slide.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function layout_config( $settings ) {
		$zoom = self::zoom_scales( $settings );
		return array(
			// Slides as wide as their images ("Width from image"): Swiper's "auto".
			'autoWidth'     => WP_Swiper_Settings::is_auto_width( $settings ),
			'slidesPerView' => WP_Swiper_Settings::responsive( $settings, 'slides_per_view' ),
			'group'         => WP_Swiper_Settings::groups( $settings ),
			// With a separator, at least its size (WP_Swiper_Settings::gaps()).
			'spaceBetween'  => WP_Swiper_Settings::gaps( $settings ),
			// Image proportions (frontend.js distribute()): width / height per
			// device (false: the images fill the row) and where the free width
			// goes; spaceBetween is then the least space between the images.
			'distribute'    => self::distribute( $settings ),
			// Slide effect only (the editor offers it there; coverflow, cards and
			// the creative carousel centre on their own).
			'centered'      => self::centered( $settings ),
			// Height "Auto": frontend.js sizes the slider to its parent block, on
			// the devices that have it (false: none).
			'fill'          => WP_Swiper_Settings::fill_config( $settings ),
			// "Zoom the main image" (frontend.js zoom()): from one scale to the other.
			'zoom'          => WP_Swiper_Settings::is_zoom( $settings ) ? array(
				'duration' => WP_Swiper_Settings::zoom_duration( $settings ),
				'from'     => $zoom[0],
				'to'       => $zoom[1],
			) : false,
			'expand'        => WP_Swiper_Settings::is_expand( $settings ) ? array(
				'active'   => WP_Swiper_Settings::responsive( $settings, 'active_width' ),
				'visible'  => WP_Swiper_Settings::expand_visible( $settings ),
				// The current slide stays in the middle (frontend.js; Swiper itself
				// keeps left-aligned slides in this layout).
				'centered' => self::centered( $settings ),
			) : false,
		);
	}
}
