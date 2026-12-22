<?php
/**
 * WP_Swiper_Render: the custom properties on a slider's outer block
 * (markup()), in the order they always had.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Style {

	/**
	 * Every custom property of the outer block ("--wp-swiper-speed:600ms"...).
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   Slides.
	 * @param array $percent  percent_heights().
	 * @return array
	 */
	private static function root_style( $settings, $slides, $percent ) {
		return array_merge(
			self::motion_style( $settings, $slides ),
			self::thumbs_style( $settings ),
			self::controls_style( $settings ),
			self::separator_style( $settings ),
			self::size_style( $settings, $slides, $percent ),
			// Caption typography: the Caption page's for every slide; one with its
			// own size sets it on its caption (render_slide()).
			WP_Swiper_Settings::caption_vars( $settings ),
			self::frame_style( $settings ),
			self::extras_style( $settings )
		);
	}

	/**
	 * Speed, the pagination's offset, the arrows' colour, Creative
	 * "Carousel" and the effects' shadows.
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   Slides.
	 * @return array
	 */
	private static function motion_style( $settings, $slides ) {
		$style = array_merge(
			array(
				'--wp-swiper-speed:' . (int) $settings['speed'] . 'ms',
				'--swiper-navigation-color:' . $settings['navigation_color'],
			),
			self::pagination_offset_style( $settings ),
			self::pagination_width_style( $settings ),
			self::carousel_style( $settings, $slides ),
			self::sweep_style( $settings )
		);
		// Effect shadows (Coverflow, Cards, Creative): their color, with its
		// opacity (slider.css; as js_config()'s "shadows": not with Contain).
		if ( $settings['effect_shadows'] && 'contain' !== $settings['image_fit'] && in_array( $settings['effect'], WP_Swiper_Settings::fields()['effect_shadow_color']['effects'], true ) ) {
			$shadow_color = WP_Swiper_Settings::sanitize_slide_color( $settings['effect_shadow_color'] );
			$style[]      = '--wp-swiper-effect-shadow:' . ( '' === $shadow_color ? WP_Swiper_Settings::effect_default( 'effect_shadow_color', $settings['effect'] ) : $shadow_color );
		}
		// Cube: its shadow's color (with its opacity), and room under the slider
		// for it (it falls `offset` below the cube and is blurred some 20px further).
		if ( 'cube' === $settings['effect'] && $settings['cube_shadow'] ) {
			$cube_color = WP_Swiper_Settings::sanitize_slide_color( $settings['cube_shadow_color'] );
			$style[]    = '--wp-swiper-cube-shadow-color:' . ( '' === $cube_color ? WP_Swiper_Settings::fields()['cube_shadow_color']['default'] : $cube_color );
			$style[]    = '--wp-swiper-cube-shadow-room:' . ( (int) $settings['cube_shadow_offset'] + 20 ) . 'px';
		}
		return $style;
	}

	/**
	 * Creative "Carousel": the share of the slider the middle image takes.
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   Slides.
	 * @return array
	 */
	private static function carousel_style( $settings, $slides ) {
		$style    = array();
		$carousel = WP_Swiper_Settings::carousel( $settings );
		if ( ! $carousel ) {
			return $style;
		}
		$style[] = '--wp-swiper-carousel-width:' . $carousel['width'];
		// "Contain": the proportions of the image that sets the shared size
		// (CSS): the widest one, across a vertical slider the tallest.
		if ( 'contain' === $settings['image_fit'] ) {
			$ratios = array();
			foreach ( $slides as $slide ) {
				$size = WP_Swiper_Settings::slide_size( $slide );
				if ( $size ) {
					$ratios[] = $size[0] / $size[1];
				}
			}
			if ( $ratios ) {
				$ratio   = 'horizontal' === $settings['direction'] ? max( $ratios ) : min( $ratios );
				$style[] = '--wp-swiper-carousel-ratio:' . round( $ratio, 4 );
			}
		}
		return $style;
	}

	/**
	 * Thumbnails: the look of the strip (its sizes come from frontend.js).
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function thumbs_style( $settings ) {
		$style = array();
		if ( ! WP_Swiper_Settings::is_thumbs( $settings ) ) {
			return $style;
		}
		foreach ( WP_Swiper_Settings::responsive( $settings, 'thumbs_spacing' ) as $device => $spacing ) {
			$style[] = '--wp-swiper-thumbs-spacing' . self::SUFFIX[ $device ] . ':' . (int) $spacing . 'px';
		}
		foreach ( WP_Swiper_Settings::thumbs_ratio( $settings ) as $device => $ratio ) {
			$style[] = '--wp-swiper-thumb-ratio' . self::SUFFIX[ $device ] . ':' . implode( ' / ', $ratio );
		}
		// Each corner its own (a box, as the slides' radius; linked: one number).
		foreach ( WP_Swiper_Settings::box_values( $settings, 'thumbs_radius' ) as $device => $radius ) {
			$style[] = '--wp-swiper-thumb-radius' . self::SUFFIX[ $device ] . ':' . WP_Swiper_Settings::box_css( $radius );
		}
		$style[] = '--wp-swiper-thumb-border-width:' . (int) $settings['thumbs_border_width'] . 'px';
		$style[] = '--wp-swiper-thumb-border-color:' . $settings['thumbs_border_color'];
		$style[] = '--wp-swiper-thumb-active-color:' . $settings['thumbs_active_color'];
		$style[] = '--wp-swiper-thumb-opacity:' . max( 10, min( 100, (int) $settings['thumbs_opacity'] ) ) / 100;
		return $style;
	}

	/**
	 * Arrow height per device, where set (the CSS has the default sizes), and
	 * the pagination's look.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function controls_style( $settings ) {
		$style = array();
		if ( $settings['navigation'] ) {
			foreach ( WP_Swiper_Settings::responsive( $settings, 'navigation_size' ) as $device => $size ) {
				if ( '' !== $size ) {
					$style[] = '--wp-swiper-arrow-size' . self::SUFFIX[ $device ] . ':' . (int) $size . 'px';
				}
			}
		}
		return array_merge( $style, self::pagination_style( $settings ), self::progress_style( $settings ) );
	}

	/**
	 * Pagination look (frontend.css hands these to Swiper's own properties):
	 * bullet size, shape, spacing and the current one's length per device,
	 * where set; the fraction's size; its own colours.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function pagination_style( $settings ) {
		$style = array();
		if ( ! WP_Swiper_Settings::has_pagination( $settings ) ) {
			return $style;
		}
		$pagination = array(
			'bullet-width'  => 'pagination_bullet_width',
			'bullet-height' => 'pagination_bullet_height',
			'bullet-gap'    => 'pagination_bullet_gap',
			'bullet-active' => 'pagination_bullet_active',
			'fraction-size' => 'pagination_fraction_size',
		);
		foreach ( $pagination as $name => $key ) {
			foreach ( WP_Swiper_Settings::responsive( $settings, $key ) as $device => $value ) {
				if ( '' !== $value ) {
					$style[] = '--wp-swiper-' . $name . self::SUFFIX[ $device ] . ':' . (int) $value . 'px';
				}
			}
		}
		if ( '' !== $settings['pagination_bullet_radius'] ) {
			$style[] = '--wp-swiper-bullet-radius:' . (int) $settings['pagination_bullet_radius'] . 'px';
		}
		if ( $settings['pagination_colors'] ) {
			$style[] = '--wp-swiper-pag-color:' . $settings['pagination_color'];
			// The others' color in two, as the CSS uses them: solid (the labels'
			// own opacity is on top) and its opacity (the bullets', the bars').
			list( $solid, $alpha ) = WP_Swiper_Settings::solid_and_alpha( $settings['pagination_inactive_color'] );
			$style[]                = '--wp-swiper-pag-inactive-color:' . $solid;
			$style[]                = '--wp-swiper-pag-inactive-opacity:' . $alpha;
		}
		return $style;
	}

	/**
	 * Continuous scroll separator: its size and the gap it stands in the
	 * middle of, per device; the dot's color.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function separator_style( $settings ) {
		$style     = array();
		$separator = WP_Swiper_Settings::separator( $settings );
		if ( ! $separator ) {
			return $style;
		}
		$gaps = WP_Swiper_Settings::gaps( $settings );
		foreach ( $separator['size'] as $device => $size ) {
			$style[] = '--wp-swiper-separator-size' . self::SUFFIX[ $device ] . ':' . $size . 'px';
			$style[] = '--wp-swiper-gap' . self::SUFFIX[ $device ] . ':' . $gaps[ $device ] . 'px';
		}
		if ( 'dot' === $separator['type'] ) {
			$style[] = '--wp-swiper-separator-color:' . $settings['marquee_separator_color'];
		}
		// An own image that turns: one turn's time (360° / °/s; %F, so no locale's comma),
		// the other way round when the strip runs left to right (or down).
		if ( $separator['spin'] > 0 ) {
			$style[] = '--wp-swiper-separator-spin:' . rtrim( rtrim( sprintf( '%.3F', 360 / $separator['spin'] ), '0' ), '.' ) . 's';
			if ( 'reverse' === $settings['marquee_direction'] ) {
				$style[] = '--wp-swiper-separator-spin-direction:reverse';
			}
		}
		return $style;
	}

	/**
	 * Heights, the photos' proportions and where they sit.
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   Slides.
	 * @param array $percent  percent_heights().
	 * @return array
	 */
	private static function size_style( $settings, $slides, $percent ) {
		$style = array();
		// Height of the slides per device (0 = 500px; "auto" where the unit is
		// "Auto"), unless "Auto" everywhere. With a % on some device: the
		// block's own height there, 100% (else auto).
		if ( ! WP_Swiper_Settings::is_auto_height_everywhere( $settings ) ) {
			foreach ( WP_Swiper_Settings::css_heights( $settings ) as $device => $height ) {
				$style[] = '--wp-swiper-height' . self::SUFFIX[ $device ] . ':' . $height;
			}
		}
		if ( in_array( true, $percent, true ) ) {
			foreach ( $percent as $device => $on ) {
				$style[] = '--wp-swiper-block-height' . self::SUFFIX[ $device ] . ':' . ( $on ? '100%' : 'auto' );
			}
		}

		// When a horizontal slider sizes itself (no free height to fill), every
		// slide takes the first image's proportions (the others are cropped or
		// fitted per "Image fit"); otherwise the tallest image would set the
		// height and leave gaps under the rest.
		$first = WP_Swiper_Settings::slide_size( $slides[0] );
		if ( $first ) {
			$style[] = '--wp-swiper-ratio:' . (int) $first[0] . ' / ' . (int) $first[1];
		}
		return array_merge( $style, self::fit_style( $settings ) );
	}

	/**
	 * "Cover": the part of a cropped image kept in view; "Contain": where the
	 * image sits in its slide.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function fit_style( $settings ) {
		$style = array();
		// "Cover": the part of a cropped image kept in view per device, unless it
		// is the middle everywhere (the CSS default).
		$positions = WP_Swiper_Settings::responsive( $settings, 'image_position' );
		if ( 'cover' === $settings['image_fit'] && array( 'center' ) !== array_values( array_unique( $positions ) ) ) {
			foreach ( $positions as $device => $position ) {
				$style[] = '--wp-swiper-img-position' . self::SUFFIX[ $device ] . ':' . self::point( $position );
			}
		}
		// "Contain": where the image sits in its slide (slides are flex rows).
		if ( 'contain' === $settings['image_fit'] ) {
			$edge = array(
				'top'    => 'flex-start',
				'left'   => 'flex-start',
				'center' => 'center',
				'bottom' => 'flex-end',
				'right'  => 'flex-end',
			);
			if ( 'horizontal' === $settings['direction'] ) {
				$style[] = '--wp-swiper-align:' . $edge[ $settings['image_align'] ];
			} else {
				$style[] = '--wp-swiper-justify:' . $edge[ $settings['image_align_vertical'] ];
			}
		}
		return $style;
	}

	/**
	 * Corners, Image border, Gradient and Image shadow.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function frame_style( $settings ) {
		$style = array();
		// Desktop 0 needs no variable (the CSS falls back to 0); tablet/mobile
		// are set whenever given (0 included), empty inherits.
		// Each corner its own (WP_Swiper_Settings::box_values(); linked: one
		// number, as before): "12px", or four, "12px 0px 12px 0px".
		$radius = WP_Swiper_Settings::box_values( $settings, 'border_radius' );
		if ( array_sum( $radius['desktop'] ) ) {
			$style[] = '--wp-swiper-radius:' . WP_Swiper_Settings::box_css( $radius['desktop'] );
		}
		foreach ( array( 'tablet', 'mobile' ) as $device ) {
			if ( WP_Swiper_Settings::box_own( $settings, 'border_radius', $device ) ) {
				$style[] = '--wp-swiper-radius-' . $device . ':' . WP_Swiper_Settings::box_css( $radius[ $device ] );
			}
		}
		// Image border: width per device (0 = none there), each side its own
		// (linked: one number, as before), one color.
		if ( $settings['image_border'] ) {
			foreach ( WP_Swiper_Settings::box_values( $settings, 'image_border_width' ) as $device => $widths ) {
				$style[] = '--wp-swiper-border-width' . self::SUFFIX[ $device ] . ':' . WP_Swiper_Settings::box_css( $widths );
			}
			$style[] = '--wp-swiper-border-color:' . $settings['image_border_color'];
			// Its line: solid needs no variable (the CSS falls back to it).
			if ( in_array( $settings['image_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
				$style[] = '--wp-swiper-border-style:' . $settings['image_border_style'];
			}
		}
		// Gradient over each photo.
		$gradient = WP_Swiper_Settings::gradient( $settings );
		if ( '' !== $gradient ) {
			$style[] = '--wp-swiper-gradient:' . $gradient;
		}
		// Image shadow: as CSS box-shadow, out of the slider's box (no room
		// taken from the photos): how far the slider shows past its sides for
		// it (the farthest it reaches, frontend.css: overflow-clip-margin);
		// where a browser cannot, the room kept inside (top right bottom left).
		$shadow = WP_Swiper_Settings::shadow( $settings );
		if ( $shadow ) {
			$style[] = '--wp-swiper-shadow:' . $shadow['x'] . 'px ' . $shadow['y'] . 'px ' . $shadow['blur'] . 'px ' . $shadow['spread'] . 'px ' . $shadow['color'];
			$style[] = '--wp-swiper-shadow-reach:' . max( $shadow['room'] ) . 'px';
			$style[] = '--wp-swiper-shadow-room:' . implode( 'px ', $shadow['room'] ) . 'px';
		}
		return $style;
	}

	/**
	 * The wider active slide, Zoom, the background's overlay, the collage's
	 * speed and the lanes' proportions.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function extras_style( $settings ) {
		$style = array();
		if ( WP_Swiper_Settings::is_expand( $settings ) ) {
			foreach ( WP_Swiper_Settings::responsive( $settings, 'active_width' ) as $device => $width ) {
				$style[] = '--wp-swiper-active-width' . self::SUFFIX[ $device ] . ':' . (float) $width . '%';
			}
		}
		// Zoom: the point it zooms towards, and the scale of the images waiting
		// their turn (zoom out: they come up large).
		if ( WP_Swiper_Settings::is_zoom( $settings ) ) {
			$style[] = '--wp-swiper-zoom-origin:' . self::point( $settings['zoom_origin'] );
			$style[] = '--wp-swiper-zoom-from:' . self::zoom_scales( $settings )[0];
		}

		// Background: the overlay (the block's height is the page builder's).
		if ( WP_Swiper_Settings::is_background( $settings ) ) {
			$overlay = WP_Swiper_Settings::background_overlay( $settings );
			if ( '' !== $overlay ) {
				$style[] = '--wp-swiper-bg-overlay:' . $overlay;
			}
		}

		if ( WP_Swiper_Settings::is_collage( $settings ) ) {
			$style[] = '--wp-swiper-collage-speed:' . (int) $settings['collage_swap_speed'] . 'ms';
		}
		// Lanes: every photo's proportions (none: each its own,
		// --wp-swiper-img-ratio on it).
		if ( WP_Swiper_Settings::is_lanes( $settings ) ) {
			$lane_ratio = WP_Swiper_Settings::lanes_ratio( $settings );
			if ( $lane_ratio > 0 ) {
				$style[] = '--wp-swiper-lanes-ratio:' . $lane_ratio;
			}
		}
		return $style;
	}
}
