<?php
/**
 * The numbers a slider's config for slider.js needs (js_config() itself is
 * in trait-wp-swiper-render-js.php): zoom, the lightbox's, slides per view,
 * loop copies, the thumbnails' ratio. Used by WP_Swiper_Render, so
 * `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Config {

	/**
	 * One of the nine points of an image ("Zoom towards", "Image position")
	 * as a CSS position.
	 *
	 * @param string $name center, top-left, top... bottom-right.
	 * @return string "x% y%"; the middle for an unknown one.
	 */
	private static function point( $name ) {
		$points = array(
			'center'       => '50% 50%',
			'top-left'     => '0% 0%',
			'top'          => '50% 0%',
			'top-right'    => '100% 0%',
			'left'         => '0% 50%',
			'right'        => '100% 50%',
			'bottom-left'  => '0% 100%',
			'bottom'       => '50% 100%',
			'bottom-right' => '100% 100%',
		);
		return isset( $points[ $name ] ) ? $points[ $name ] : '50% 50%';
	}

	/**
	 * "Zoom the main image": the image's scale when its slide comes up and
	 * when the zoom ends (zoom in: 1 to larger; zoom out: back to 1).
	 *
	 * @param array $settings Slider settings.
	 * @return float[] [ from, to ]
	 */
	private static function zoom_scales( $settings ) {
		$large = round( 1 + max( 2, min( 50, (int) $settings['zoom_amount'] ) ) / 100, 2 );
		return 'out' === $settings['zoom_direction'] ? array( $large, 1 ) : array( 1, $large );
	}

	/**
	 * A lightbox radius per device: its own where set, else (empty, after
	 * the inheritance from the larger screens) the slider's on that device.
	 * A box of four as the fallback (the thumbnails' corners): one number when
	 * they are the same, else the four as CSS ("6px 0px 6px 0px").
	 *
	 * @param array  $settings Slider settings.
	 * @param string $key      The lightbox's field.
	 * @param string $fallback The slider's field (Layout).
	 * @return array [ 'desktop' => int|string, 'tablet' => …, 'mobile' => … ]
	 */
	public static function lightbox_radius( $settings, $key, $fallback ) {
		$own   = WP_Swiper_Settings::responsive( $settings, $key );
		$boxes = WP_Swiper_Settings::boxes();
		// The fallback's corners (a box: the thumbnails' radius, each corner its own).
		$slider = isset( $boxes[ $fallback ] ) ? WP_Swiper_Settings::box_values( $settings, $fallback ) : WP_Swiper_Settings::responsive( $settings, $fallback );

		foreach ( $own as $device => $radius ) {
			if ( '' !== $radius ) {
				$own[ $device ] = (int) $radius;
			} elseif ( is_array( $slider[ $device ] ) ) {
				// One number when the corners are the same (as before); else the
				// four as CSS (frontend.js takes either).
				$own[ $device ] = count( array_unique( $slider[ $device ] ) ) === 1 ? (int) $slider[ $device ][0] : WP_Swiper_Settings::box_css( $slider[ $device ] );
			} else {
				$own[ $device ] = (int) $slider[ $device ];
			}
		}
		return $own;
	}

	/**
	 * What the lightbox shows for a slide (frontend.js lightboxTrigger()): an
	 * image's full size; with "Videos in the lightbox", a video's file or a
	 * YouTube / Vimeo video, with its poster and proportions. Nothing: the
	 * slide does not open it.
	 *
	 * @param array $slide    Slide data.
	 * @param array $settings Slider settings.
	 * @param float $ratio    The slide's width / height.
	 */
	private static function lightbox_attrs( $slide, $settings, $ratio ) {
		if ( ! $settings['lightbox'] ) {
			return;
		}
		if ( ! $slide['video'] ) {
			echo ' data-wp-swiper-full="' . esc_url( wp_get_attachment_image_url( $slide['id'], 'full' ) ) . '"';
			return;
		}
		if ( empty( $settings['lightbox_videos'] ) ) {
			return;
		}
		if ( $slide['embed_info'] ) {
			echo ' data-wp-swiper-embed="' . esc_attr( wp_json_encode( self::embed_data( $slide ) ) ) . '"';
		} else {
			echo ' data-wp-swiper-video="' . esc_url( wp_get_attachment_url( $slide['id'] ) ) . '"';
		}
		echo ' data-wp-swiper-poster="' . esc_url( self::poster_url( $slide ) ) . '" data-wp-swiper-ratio="' . esc_attr( $ratio ) . '"';
	}

	/**
	 * Thumbnail proportions on each device as width / height.
	 *
	 * @param array $settings Slider settings.
	 * @return array [ 'desktop' => float, 'tablet' => float, 'mobile' => float ]
	 */
	private static function thumbs_ratio( $settings ) {
		return array_map(
			function ( $ratio ) {
				return round( $ratio[0] / $ratio[1], 4 );
			},
			WP_Swiper_Settings::thumbs_ratio( $settings )
		);
	}

	/**
	 * Image proportions and Distribution for frontend.js.
	 *
	 * @param array $settings Slider settings.
	 * @return array|false [ 'ratio' => [ device => float|false ], 'mode' => 'between'|'around' ]
	 */
	private static function distribute( $settings ) {
		$ratios = WP_Swiper_Settings::slide_ratios( $settings );
		if ( ! $ratios ) {
			return false;
		}
		return array(
			'ratio' => array_map(
				function ( $ratio ) {
					return $ratio ? round( $ratio[0] / $ratio[1], 4 ) : false;
				},
				$ratios
			),
			'mode'  => 'around' === $settings['slide_distribution'] ? 'around' : 'between',
		);
	}

	/**
	 * "Center active slide": a Slide effect setting (a value saved for another
	 * effect before each effect kept its own Layout values is ignored).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	private static function centered( $settings ) {
		return 'slide' === $settings['effect'] && ! empty( $settings['centered_slides'] );
	}

	/**
	 * @param array $settings Slider settings.
	 * @param int   $count    Number of real slides.
	 * @return bool
	 */
	private static function loops( $settings, $count ) {
		// The marquee always loops.
		return ( $settings['loop'] || WP_Swiper_Settings::is_marquee( $settings ) ) && $count > 1;
	}

	/**
	 * Largest number of slides visible at once across breakpoints.
	 *
	 * @param array $settings Slider settings.
	 * @return float
	 */
	private static function max_per_view( $settings ) {
		if ( WP_Swiper_Settings::is_expand( $settings ) ) {
			// Narrow slides define the grid (the active one is widened in CSS):
			// they share what the active slide leaves, so 100% holds this many.
			$active  = WP_Swiper_Settings::responsive( $settings, 'active_width' );
			$visible = WP_Swiper_Settings::expand_visible( $settings );
			$max     = 1;
			foreach ( $active as $device => $width ) {
				$max = max( $max, 100 * ( $visible[ $device ] - 1 ) / ( 100 - $width ) );
			}
			return $max;
		}
		if ( in_array( $settings['effect'], WP_Swiper_Settings::SINGLE_SLIDE_EFFECTS, true ) ) {
			return 1;
		}
		if ( WP_Swiper_Settings::is_auto_width( $settings ) ) {
			return self::AUTO_WIDTH_VISIBLE;
		}
		return max( WP_Swiper_Settings::responsive( $settings, 'slides_per_view' ) );
	}

	/**
	 * Slides Swiper needs for loop mode: its own minimum (visible + looped
	 * slides) plus one spare, since at the bare minimum it misplaces slides.
	 *
	 * @param array $settings Slider settings.
	 * @return int
	 */
	private static function loop_min_slides( $settings ) {
		$centered = ! WP_Swiper_Settings::is_expand( $settings )
			&& ( self::centered( $settings ) || 'coverflow' === $settings['effect'] );
		$visible  = (int) ceil( self::max_per_view( $settings ) );

		if ( $centered && 0 === $visible % 2 ) {
			++$visible;
		}

		// Swiper loops a whole group at a time.
		$groups = WP_Swiper_Settings::groups( $settings );
		$group  = $groups ? max( $groups ) : 1;
		$looped = $centered ? max( $group, (int) ceil( $visible / 2 ) ) : $group;

		// Cards: Swiper keeps extra slides on both sides of the stack in loop
		// mode (loopAdditionalSlides: 3 with the moving tilt, else 2) and, with
		// fewer, shuffles them and skips one (measured: 7 / 5 slides needed).
		if ( 'cards' === $settings['effect'] ) {
			return $visible + 2 * ( $settings['cards_tilt'] ? 3 : 2 ) + 1;
		}

		// Creative "Carousel": the neighbours in view on both sides, kept by
		// Swiper as loopAdditionalSlides (frontend.js), plus one spare each side.
		$carousel = WP_Swiper_Settings::carousel( $settings );
		if ( $carousel ) {
			return 1 + 2 * ( $carousel['neighbours'] + 1 ) + 1;
		}

		return $visible + $looped + 1;
	}

	/**
	 * How many times to repeat the slides so loop mode has enough of them.
	 *
	 * @param array $settings Slider settings.
	 * @param int   $count    Number of real slides.
	 * @return int
	 */
	private static function copies( $settings, $count ) {
		if ( ! self::loops( $settings, $count ) ) {
			return 1;
		}
		return (int) min( 20, max( 1, ceil( self::loop_min_slides( $settings ) / $count ) ) );
	}
}
