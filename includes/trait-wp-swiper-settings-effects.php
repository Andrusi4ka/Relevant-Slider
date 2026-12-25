<?php
/**
 * WP_Swiper_Settings: what an effect and its settings show — background,
 * captions, descriptions, corners, shadows, zoom, gradient — and which
 * effect a slider is (is_*()).
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Effects {

	/**
	 * A background with its controls ("Show controls"): Slide or Fade.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function background_controls( $settings ) {
		return self::is_background( $settings ) && ! empty( $settings['background_controls'] ) && in_array( $settings['effect'], self::fields()['background_controls']['effects'], true );
	}

	/**
	 * "Use as background": on, with an effect that can be one.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_background( $settings ) {
		return ! empty( $settings['background'] ) && in_array( $settings['effect'], self::BACKGROUND_EFFECTS, true );
	}

	/**
	 * Whether the slider shows its slides' captions: not as a background
	 * (behind a block's content, where they would get in its way).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function can_caption( $settings ) {
		return ! self::is_background( $settings );
	}

	/**
	 * Whether the slider shows its slides' descriptions (under it, the current
	 * slide's): not as a background (behind a block's content), nor without a
	 * current slide (Continuous scroll, Collage), nor beside a vertical slider.
	 *
	 * @param array $settings Slider settings (Direction as shown: render.php
	 *                        makes fading sliders horizontal).
	 * @return bool
	 */
	public static function can_describe( $settings ) {
		return 'horizontal' === $settings['direction']
			&& ! self::is_background( $settings )
			&& ! self::is_marquee( $settings )
			&& ! self::is_collage( $settings )
			&& ! self::is_lanes( $settings )
			&& ! self::is_drift( $settings );
	}

	/**
	 * Whether each description is on its slide, between the caption and the
	 * button (Placement): a slider's, a vertical one's too; not on the photos of
	 * Continuous scroll, Collage, Lanes and Drift (too small for it), nor in
	 * Art (always under it) or a background.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function description_on_slide( $settings ) {
		return 'slide' === $settings['description_place'] && ! WP_Swiper_Art::is_art( $settings )
			&& self::can_describe( array( 'direction' => 'horizontal' ) + $settings );
	}

	/**
	 * The settings as drawn: with Rounded corners off, no radius anywhere
	 * on the slides (the lightbox has its own, lightbox_image_radius()); the
	 * same for the thumbnails' (and so the lightbox's, which take theirs
	 * unless they have their own), and with their Frame off, none.
	 *
	 * @param array $settings The slider's settings.
	 * @return array
	 */
	public static function apply_rounded( $settings ) {
		if ( empty( $settings['border_rounded'] ) ) {
			// Every corner (the box: border_radius and its _tr, _br, _bl).
			foreach ( array( 'border_radius', 'border_radius_tr', 'border_radius_br', 'border_radius_bl' ) as $corner ) {
				$settings[ $corner ]             = 0;
				$settings[ $corner . '_tablet' ] = '';
				$settings[ $corner . '_mobile' ] = '';
			}
		}
		// Art's photos (and so the lightbox's that take theirs).
		if ( isset( $settings['art_rounded'] ) && ! $settings['art_rounded'] ) {
			$settings['art_radius']        = 0;
			$settings['art_radius_tablet'] = '';
			$settings['art_radius_mobile'] = '';
		}
		if ( empty( $settings['thumbs_rounded'] ) ) {
			// Every corner (the box: thumbs_radius and its _tr, _br, _bl).
			foreach ( array( 'thumbs_radius', 'thumbs_radius_tr', 'thumbs_radius_br', 'thumbs_radius_bl' ) as $corner ) {
				$settings[ $corner ]             = 0;
				$settings[ $corner . '_tablet' ] = '';
				$settings[ $corner . '_mobile' ] = '';
			}
		}
		if ( isset( $settings['thumbs_border'] ) && ! $settings['thumbs_border'] ) {
			$settings['thumbs_border_width'] = 0;
		}
		return $settings;
	}

	/**
	 * Image shadow, where it applies: on, with an effect whose photos stand
	 * apart (SHADOW_EFFECTS; Creative: the carousel; Slide: more than one
	 * slide in view, a continuous scroll, Width from image or the wider active
	 * slide), not as a background. Art has no spread (its shadow follows each
	 * shape: CSS drop-shadow).
	 *
	 * @param array $settings Slider settings.
	 * @return array|false { x, y, blur, spread, color, room: { top, right, bottom, left } } (px).
	 */
	public static function shadow( $settings ) {
		$effect = $settings['effect'];
		if ( empty( $settings['image_shadow'] ) || ! in_array( $effect, self::SHADOW_EFFECTS, true )
			|| ( self::is_background( $settings ) && ! in_array( $effect, self::SHADOW_BACKGROUND_EFFECTS, true ) ) ) {
			return false;
		}
		// Creative: only the carousel has photos side by side.
		if ( 'creative' === $effect && ! self::is_carousel( $settings ) ) {
			return false;
		}
		// Slide: only with more than one slide in view (or of their own widths).
		if ( 'slide' === $effect && ! self::is_marquee( $settings ) && ! self::is_auto_width( $settings ) && ! self::is_expand( $settings )
			&& max( self::responsive( $settings, 'slides_per_view' ) ) <= 1 ) {
			return false;
		}

		$x      = (int) $settings['image_shadow_x'];
		$y      = (int) $settings['image_shadow_y'];
		$blur   = max( 0, (int) $settings['image_shadow_blur'] );
		$spread = in_array( $effect, WP_Swiper_Art::EFFECTS, true ) ? 0 : (int) $settings['image_shadow_spread'];
		$color  = self::sanitize_slide_color( $settings['image_shadow_color'] );
		$color  = '' === $color ? 'rgba(0,0,0,0.3)' : $color;
		$reach  = $blur + $spread;

		return array(
			'x'      => $x,
			'y'      => $y,
			'blur'   => $blur,
			'spread' => $spread,
			'color'  => $color,
			// Room on each side for it to show (not cut off at the block's edges).
			'room'   => array(
				'top'    => max( 0, $reach - $y ),
				'right'  => max( 0, $reach + $x ),
				'bottom' => max( 0, $reach + $y ),
				'left'   => max( 0, $reach - $x ),
			),
		);
	}

	/**
	 * "Zoom on hover": on, with an effect whose photos can (not those turning
	 * in 3D), where the pointer reaches them (not a background) and the main
	 * image does not zoom already.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function hover_zoom( $settings ) {
		return ! empty( $settings['image_hover_zoom'] )
			&& in_array( $settings['effect'], self::HOVER_ZOOM_EFFECTS, true )
			// No pointer reaches a background; the main image already zooms.
			&& ! self::is_background( $settings )
			&& ! self::is_zoom( $settings );
	}

	/**
	 * The Gradient over the photos, as CSS: '' while it is off (or the
	 * effect has none, or it is not one).
	 *
	 * @param array $settings Slider settings.
	 * @return string
	 */
	public static function gradient( $settings ) {
		if ( empty( $settings['image_gradient_on'] ) || ! in_array( $settings['effect'], self::GRADIENT_EFFECTS, true ) || ! isset( $settings['image_gradient'] ) ) {
			return '';
		}
		return WP_Swiper_Art::gradient_css( $settings['image_gradient'] );
	}

	/**
	 * "Zoom the main image": on, with an effect that shows one main image
	 * (Slide: one slide in view on every device, or the wider active slide).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_zoom( $settings ) {
		if ( empty( $settings['zoom'] ) || ! in_array( $settings['effect'], self::ZOOM_EFFECTS, true ) ) {
			return false;
		}
		if ( 'slide' !== $settings['effect'] ) {
			return true;
		}
		if ( self::is_marquee( $settings ) || self::is_auto_width( $settings ) ) {
			return false;
		}
		return self::is_expand( $settings ) || max( self::responsive( $settings, 'slides_per_view' ) ) <= 1;
	}

	/**
	 * How long the zoom lasts (ms): the one set, else as long as a slide is
	 * shown with Autoplay (its delay plus the transition), else 6000.
	 *
	 * @param array $settings Slider settings.
	 * @return int
	 */
	public static function zoom_duration( $settings ) {
		if ( '' !== $settings['zoom_duration'] ) {
			return (int) $settings['zoom_duration'];
		}
		return $settings['autoplay'] ? (int) $settings['autoplay_delay'] + (int) $settings['speed'] : 6000;
	}

	/**
	 * Whether the "wider active slide" layout applies to these settings
	 * (horizontal: the active slide is wider; vertical: it is taller). It needs
	 * the Slide effect and cropped images (Image fit "Cover").
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_expand( $settings ) {
		return $settings['expand_active'] && 'slide' === $settings['effect'] && 'contain' !== $settings['image_fit']
			&& ! self::is_auto_width( $settings ) && ! self::is_marquee( $settings );
	}

	/**
	 * Slide effect with "Width from image": slides as wide as their images.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_auto_width( $settings ) {
		return ! empty( $settings['auto_width'] ) && 'slide' === $settings['effect'];
	}

	/**
	 * Creative effect with the "Carousel" style.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_carousel( $settings ) {
		return 'creative' === $settings['effect'] && 'carousel' === $settings['creative_style'];
	}

	/**
	 * Creative "Carousel" style. Swiper's creative slides always span the
	 * slider; the visible image (.wp-swiper__media) takes the `width` share of
	 * it so that the middle slide and `neighbours` slides on each side fit:
	 * each neighbour `offset` (share of the image width) from the one before,
	 * shrinking by (1 - scale) per step.
	 *
	 * @param array $settings Slider settings.
	 * @return array|false [ neighbours, offset, scale, opacity, width ] (shares, not %).
	 */
	public static function carousel( $settings ) {
		if ( ! self::is_carousel( $settings ) ) {
			return false;
		}
		$neighbours = max( 1, min( 3, (int) $settings['creative_neighbours'] ) );
		$offset     = max( 0.2, min( 1, $settings['creative_offset'] / 100 ) );
		$scale      = max( 0.5, min( 1, (float) $settings['creative_scale'] ) );
		$last       = max( 0.05, 1 - ( 1 - $scale ) * $neighbours ); // Scale of the outermost one.

		return array(
			'neighbours' => $neighbours,
			'offset'     => $offset,
			'scale'      => $scale,
			'opacity'    => max( 0, min( 100, (int) $settings['creative_opacity'] ) ) / 100,
			// The middle image plus the outermost neighbours' far halves.
			'width'      => round( min( 1, 1 / ( 2 * $neighbours * $offset + $last ) ), 4 ),
		);
	}

	/**
	 * Thumbnails effect: one slide at a time and a strip of thumbnails that
	 * picks it. The strip is its only control for now (Controls is not used).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_thumbs( $settings ) {
		return 'thumbs' === $settings['effect'];
	}

	/**
	 * Collage effect: the photos placed together, not a slider.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_collage( $settings ) {
		return 'collage' === $settings['effect'];
	}

	/**
	 * Lanes effect: rows or columns of photos, each moving on its own in a
	 * loop (lanes.js), not a slider.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_lanes( $settings ) {
		return 'lanes' === $settings['effect'];
	}

	/**
	 * The Lanes' Image proportions as width / height; 0 for Original (each
	 * photo its own).
	 *
	 * @param array $settings Slider settings.
	 * @return float
	 */
	public static function lanes_ratio( $settings ) {
		$choice = isset( $settings['lanes_ratio'] ) ? (string) $settings['lanes_ratio'] : '';
		if ( 'original' === $choice || ! isset( self::fields()['lanes_ratio']['choices'][ $choice ] ) ) {
			return 'original' === $choice ? 0.0 : round( 4 / 3, 4 );
		}
		$sides = self::ratio_sides( $choice );
		return round( $sides[0] / $sides[1], 4 );
	}

	/**
	 * Drift effect: photos of different sizes drifting across the block, the
	 * far ones smaller, darker and slower (drift.js), not a slider.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_drift( $settings ) {
		return 'drift' === $settings['effect'];
	}

	/**
	 * The Drift's Image proportions as width / height; 0 for Original (each
	 * photo its own), also for anything unknown (the field's default). Its
	 * own, apart from lanes_ratio(): one effect's change leaves the other be.
	 *
	 * @param array $settings Slider settings.
	 * @return float
	 */
	public static function drift_ratio( $settings ) {
		$choice = isset( $settings['drift_ratio'] ) ? (string) $settings['drift_ratio'] : '';
		if ( 'original' === $choice || ! isset( self::fields()['drift_ratio']['choices'][ $choice ] ) ) {
			return 0.0;
		}
		$sides = self::ratio_sides( $choice );
		return round( $sides[0] / $sides[1], 4 );
	}

	/**
	 * Slides that fade into one another: the Fade effect, or Thumbnails with
	 * the Fade transition. Neither has a direction (always horizontal).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_fade( $settings ) {
		return 'fade' === $settings['effect'] || ( self::is_thumbs( $settings ) && 'fade' === $settings['thumbs_transition'] );
	}
}
