<?php
/**
 * WP_Swiper_Render: the classes of a slider's outer block (markup()).
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Classes {

	/**
	 * Per device: whether Height is in % of the parent block (the whole
	 * chain must stretch).
	 *
	 * @param array $settings Slider settings.
	 * @return array device => bool
	 */
	private static function percent_heights( $settings ) {
		return array_map(
			function ( $height ) {
				return '%' === substr( $height, -1 );
			},
			WP_Swiper_Settings::css_heights( $settings )
		);
	}

	/**
	 * The outer block's classes, in their order (empty ones left in: the
	 * caller filters them).
	 *
	 * @param array  $settings    Slider settings.
	 * @param int    $post_id     Slider ID.
	 * @param array  $slides      Slides.
	 * @param array  $percent     percent_heights().
	 * @param string $extra_class Classes set where it is placed.
	 * @return array
	 */
	private static function root_classes( $settings, $post_id, $slides, $percent, $extra_class ) {
		$classes = array_merge(
			self::layout_classes( $settings, $post_id, $percent ),
			self::look_classes( $settings, $slides )
		);
		// Thumbnails: where the strip sits on each device ("--thumbs-left",
		// "--thumbs-tablet-top", "--thumbs-mobile-bottom"; one set of CSS rules per device).
		if ( WP_Swiper_Settings::is_thumbs( $settings ) ) {
			foreach ( WP_Swiper_Settings::responsive( $settings, 'thumbs_position' ) as $device => $position ) {
				$classes[] = 'wp-swiper--thumbs-' . ( 'desktop' === $device ? '' : $device . '-' ) . $position;
			}
		}
		$classes = array_merge( $classes, self::pagination_classes( $settings ), self::sweep_classes( $settings ), WP_Swiper_Settings::content_classes( $settings ) );
		// The slider's own CSS class (Advanced) plus any set where it is placed.
		$classes[] = WP_Swiper_Settings::sanitize_classes( $settings['css_class'] . ' ' . $extra_class );
		// Lanes: rows or columns (lanes.css).
		if ( WP_Swiper_Settings::is_lanes( $settings ) ) {
			$classes[] = 'wp-swiper--lanes-' . ( 'columns' === $settings['lanes_orientation'] ? 'columns' : 'rows' );
		}
		return $classes;
	}

	/**
	 * The classes of the effect, direction, fit, sizes and the separator.
	 *
	 * @param array $settings Slider settings.
	 * @param int   $post_id  Slider ID.
	 * @param array $percent  percent_heights().
	 * @return array
	 */
	private static function layout_classes( $settings, $post_id, $percent ) {
		$separator = WP_Swiper_Settings::separator( $settings );
		return array(
			'wp-swiper',
			'wp-swiper--' . $post_id,
			'wp-swiper--effect-' . $settings['effect'],
			// Thumbnails fading (its Transition): the Image shadow as Fade's (slider.css).
			WP_Swiper_Settings::is_thumbs( $settings ) && WP_Swiper_Settings::is_fade( $settings ) ? 'wp-swiper--thumbs-fade' : '',
			'wp-swiper--' . $settings['direction'],
			'wp-swiper--fit-' . $settings['image_fit'],
			in_array( true, $percent, true ) ? 'wp-swiper--height-percent' : '',
			WP_Swiper_Settings::is_expand( $settings ) ? 'wp-swiper--expand' : '',
			// Captions on its narrow slides (slider.css); hidden: no class.
			'hidden' !== WP_Swiper_Settings::narrow_caption( $settings ) ? 'wp-swiper--narrow-' . WP_Swiper_Settings::narrow_caption( $settings ) : '',
			// Height "Auto": frontend.js sizes the slider to its parent block. On
			// every device: from the start; on some: frontend.js sets the class
			// on those (the CSS heights are "auto" there until it does).
			WP_Swiper_Settings::is_auto_height_everywhere( $settings ) ? 'wp-swiper--fill' : '',
			WP_Swiper_Settings::is_auto_width( $settings ) ? 'wp-swiper--auto-width' : '',
			WP_Swiper_Settings::is_marquee( $settings ) ? 'wp-swiper--marquee' : '',
			$separator ? 'wp-swiper--separator' : '',
			$separator && $separator['spin'] > 0 ? 'wp-swiper--separator-spin' : '',
			WP_Swiper_Settings::is_carousel( $settings ) ? 'wp-swiper--carousel' : '',
			$settings['lightbox'] ? 'wp-swiper--lightbox' : '',
		);
	}

	/**
	 * The classes of videos, the photos' look, captions, background and zoom.
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   Slides.
	 * @return array
	 */
	private static function look_classes( $settings, $slides ) {
		$videos     = in_array( true, wp_list_pluck( $slides, 'video' ), true );
		$background = WP_Swiper_Settings::is_background( $settings );
		return array(
			// Video slides the visitor starts: the YouTube / Vimeo play button shows.
			$videos && ! $settings['video_autoplay'] ? 'wp-swiper--video-manual' : '',
			// With controls a YouTube / Vimeo player takes clicks; without, the slider does.
			$videos && ( $settings['video_controls'] || ! $settings['video_autoplay'] ) ? 'wp-swiper--video-controls' : '',
			// A click on a video slide opens the lightbox (its play button says so).
			$videos && $settings['lightbox'] && ! empty( $settings['lightbox_videos'] ) ? 'wp-swiper--lightbox-videos' : '',
			$settings['image_border'] ? 'wp-swiper--border' : '',
			// Gradient over each photo (frontend.css).
			'' !== WP_Swiper_Settings::gradient( $settings ) ? 'wp-swiper--gradient' : '',
			// Image shadow (frontend.css), with room kept around the photos for it.
			WP_Swiper_Settings::shadow( $settings ) ? 'wp-swiper--shadow' : '',
			// Caption: a weight saved for the whole slider (until 2.8) overrides the
			// tag's own (each slide's is on its caption, render_slide()); vertical text.
			'' !== WP_Swiper_Settings::legacy_font_weights( $settings, 'caption' ) ? 'wp-swiper--caption-weight' : '',
			'horizontal' !== $settings['caption_orientation'] ? 'wp-swiper--caption-' . $settings['caption_orientation'] : '',
			// Caption background: none, or solid instead of the default gradient; text shadow.
			! $settings['caption_bg'] ? 'wp-swiper--caption-nobg' : ( 'solid' === $settings['caption_bg_style'] ? 'wp-swiper--caption-solid' : ( '' !== WP_Swiper_Settings::caption_gradient( $settings ) ? 'wp-swiper--caption-custom' : '' ) ),
			$settings['caption_shadow'] ? 'wp-swiper--caption-shadow' : '',
			// The block's background (frontend.js background()), with a color over it.
			$background ? 'wp-swiper--background' : '',
			// Its arrows and pagination over the block's content (frontend.js background()).
			WP_Swiper_Settings::background_controls( $settings ) ? 'wp-swiper--bg-controls' : '',
			$background && '' !== WP_Swiper_Settings::background_overlay( $settings ) ? 'wp-swiper--bg-overlay' : '',
			// "Zoom the main image" (frontend.js zoom()).
			WP_Swiper_Settings::is_zoom( $settings ) ? 'wp-swiper--zoom' : '',
			// "Zoom on hover" (frontend.css): the photo under the pointer.
			WP_Swiper_Settings::hover_zoom( $settings ) ? 'wp-swiper--hover-zoom' : '',
		);
	}

	/**
	 * The pagination's place, colours and fraction size.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function pagination_classes( $settings ) {
		if ( ! WP_Swiper_Settings::has_pagination( $settings ) ) {
			return array();
		}
		// Its place: desktop's in the markup; slider.js sets tablet's and
		// mobile's own (pagination_place_config()).
		$classes = self::pagination_places( $settings )['desktop'];
		// Its own colours, over the white / text colour ones.
		if ( $settings['pagination_colors'] ) {
			$classes[] = 'wp-swiper--pag-colors';
		}
		// A fraction size on some device.
		if ( array_filter( WP_Swiper_Settings::responsive( $settings, 'pagination_fraction_size' ), 'strlen' ) ) {
			$classes[] = 'wp-swiper--fraction-size';
		}
		return $classes;
	}
}
