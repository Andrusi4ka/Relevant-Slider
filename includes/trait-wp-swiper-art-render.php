<?php
/**
 * WP_Swiper_Art: render() and what it works out on the way — the photos,
 * the settings in use, its context (Style, shape, sizes), its config for
 * art.js and its lightbox.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Art_Render {

	/**
	 * The Art slider: an outer block (with the slider's own class and id), a
	 * square stage with a piece per photo (art.js gives each its shape and
	 * place), each photo with its caption, and the slides' descriptions under
	 * it. Images only: video slides are left out.
	 *
	 * @param int    $post_id     Slider ID.
	 * @param array  $slides      Slides (from the media library, checked).
	 * @param array  $settings    Slider settings.
	 * @param string $extra_class Classes set where it is placed.
	 * @return string
	 */
	public static function render( $post_id, $slides, $settings, $extra_class = '' ) {
		$slides = self::photo_slides( $slides );
		if ( ! $slides ) {
			return WP_Swiper_Render::editor_notice( __( 'Relevant Slider: the Art effect shows images only; this slider has none.', 'wp-swiper' ) );
		}

		self::enqueue_files( $settings );
		list( $settings, $slides ) = self::art_in_use( $settings, $slides );
		WP_Swiper_Render::enqueue_buttons( $slides, $settings );

		$art = self::context( $settings );
		// SVG shape: no file yet (or no shapes in it), nothing to show.
		if ( 'shape' === $art['style'] && ! $art['shape'] ) {
			return WP_Swiper_Render::editor_notice( __( 'Relevant Slider: upload an SVG file for the SVG shape style (Layout, Art).', 'wp-swiper' ) );
		}

		$config = self::style_config( self::art_config( $settings, $slides, $art ), $settings, $art );
		// Ring: an image or text in its opening (art.js places it, a gap from the photos).
		$opening = 'ring' === $art['style'] && ! empty( $settings['art_opening'] ) ? self::opening( $settings ) : '';
		if ( '' !== $opening ) {
			$config['openingGap'] = self::per_device( $settings, 'art_opening_gap', 0, 200 );
		}
		// Content in a window: an image and text instead of a photo (art.js
		// fill() moves it there), its window per device; not as a background.
		$content = self::has_content( $art['style'] ) && ! empty( $settings['art_content'] ) && ! $art['background'] && ( 'shape' !== $art['style'] || $art['shape'] ) ? WP_Swiper_Render::content_box( $settings, 'art_content' ) : '';
		if ( '' !== $content ) {
			$config['content'] = array( 'window' => self::per_device( $settings, 'art_content_window', 1, 100 ) );
			// Its look is frontend.css's (as a Collage's place's).
			WP_Swiper_Render::style( 'wp-swiper' );
		}

		$classes = self::art_classes( $settings, $art, $post_id, $extra_class );
		$css     = self::art_css( $settings, $art, $opening );

		// The slides' descriptions under it, as under a slider (the same block,
		// look and Text transition; frontend.css): art.js shows the one of the
		// photo under the pointer, else the middle one's. Direction does not
		// apply to Art (an older one may be saved).
		$settings['direction'] = 'horizontal';
		$descriptions          = $art['background'] ? '' : WP_Swiper_Render::descriptions( $post_id, $slides, $settings );
		if ( '' !== $descriptions ) {
			WP_Swiper_Render::style( 'wp-swiper' );
		}
		$config['lightbox'] = self::lightbox_config( $settings, $descriptions );

		return self::art_markup( $settings, $art, $slides, $classes, $css, $config, $opening, $content ) . $descriptions . ( $art['background'] && current_user_can( WP_Swiper_Roles::EDIT ) ? WP_Swiper_Render::background_notice( $settings ) : '' );
	}

	/**
	 * Images only: video slides and links are left out.
	 *
	 * @param array $slides Slides.
	 * @return array
	 */
	private static function photo_slides( $slides ) {
		return array_values(
			array_filter(
				$slides,
				function ( $slide ) {
					return empty( $slide['embed'] ) && ! empty( $slide['id'] ) && ! WP_Swiper_Settings::is_video( $slide['id'] );
				}
			)
		);
	}

	/**
	 * Enqueues Art's stylesheet and script, and its Style's part.
	 *
	 * @param array $settings Slider settings.
	 */
	private static function enqueue_files( $settings ) {
		WP_Swiper_Render::style( 'wp-swiper-art' );
		wp_enqueue_script( 'wp-swiper-art' );
		// Grid shapes and Text mask draw from a file of their own (art.js's part).
		if ( isset( self::SCRIPTS[ self::style_of( $settings ) ] ) ) {
			wp_enqueue_script( 'wp-swiper-art-' . self::SCRIPTS[ self::style_of( $settings ) ] );
		}
	}

	/**
	 * The settings and slides as Art uses them: as a background, with links,
	 * as Text mask.
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   photo_slides().
	 * @return array array( settings, slides )
	 */
	private static function art_in_use( $settings, $slides ) {
		// "Use as background" (a Style that stretches: the grids): it fills the
		// block with the class given (art.js puts it there), behind its content,
		// as a slider does: no captions, links, descriptions or lightbox (no
		// click reaches it), the block's height, not its own.
		if ( WP_Swiper_Settings::is_background( $settings ) ) {
			$settings['lightbox'] = false;
			$slides               = array_map(
				function ( $slide ) {
					$slide['caption']     = '';
					$slide['link']        = '';
					$slide['button_text'] = '';
					return $slide;
				},
				$slides
			);
		}

		// A click opens either links or the lightbox, never a mix (as in a
		// slider): any link turns the lightbox off.
		if ( array_filter( wp_list_pluck( $slides, 'link' ) ) ) {
			$settings['lightbox'] = false;
		}

		// Text mask: one photo through all its letters (the word is the
		// stencil), or a photo in each letter, changing as What changes says
		// (its "one" is Photos' to say: there a window at random instead). No
		// captions on it (each letter would cut one up).
		if ( 'text' === self::style_of( $settings ) ) {
			if ( 'each' !== $settings['text_mask_photos'] ) {
				$settings['art_shape_target'] = 'one';
			} elseif ( ! in_array( $settings['art_shape_target'], array( 'any', 'turn', 'advance' ), true ) ) {
				$settings['art_shape_target'] = 'any';
			}
			$slides = array_map(
				function ( $slide ) {
					$slide['caption']     = '';
					$slide['button_text'] = '';
					return $slide;
				},
				$slides
			);
		}
		return array( $settings, $slides );
	}

	/**
	 * What render() works with: the Style, the background, the SVG shape
	 * (per device), the pieces, the sizes and the look.
	 *
	 * @param array $settings Slider settings (art_in_use()).
	 * @return array
	 */
	private static function context( $settings ) {
		$style  = self::style_of( $settings );
		$shapes = 'shape' === $style ? self::shapes( $settings ) : null;
		$shape  = $shapes ? $shapes['desktop'] : null;
		// SVG shape and Grid shapes: windows, changing as What changes says.
		$windows = self::has_windows( $style ) && ( 'shape' !== $style || $shape );
		$art     = array(
			'style'      => $style,
			'background' => WP_Swiper_Settings::is_background( $settings ),
			'shape'      => $shape,
			'devices'    => $shape ? self::shape_devices( $shapes, $shape ) : null,
			'middle'     => self::has_middle_photo( $style ),
			'count'      => self::count( $settings ),
			'windows'    => $windows,
			// The grids: as wide as the column.
			'wide'       => self::is_wide( $settings ),
			// SVG shape, "One photo through all windows": every window shows its
			// part of the same photo (with swapping off too).
			'one'        => $windows && 'one' === $settings['art_shape_target'],
			'shadow'     => WP_Swiper_Settings::shadow( $settings ),
			// The Gradient, while it is on: its CSS ('' none), one across the whole shape (art.js, art.css).
			'gradient'   => WP_Swiper_Settings::gradient( $settings ),
			'blocks'     => self::block_heights( $settings ),
		);
		// A ring's or shape's width per device: its Height times its proportions.
		$art['ratios'] = array();
		if ( $shape ) {
			foreach ( $art['devices'] ? $art['devices'] : array_fill_keys( array( 'desktop', 'tablet', 'mobile' ), $shape ) as $device => $drawing ) {
				$art['ratios'][ $device ] = $drawing['ratio'];
			}
		}
		$art['sizes'] = self::sizes( $settings, $art['ratios'] );
		return $art;
	}

	/**
	 * Another SVG file on tablet or mobile: each device's (art.js takes the
	 * one of the device shown; one that cannot be read: the desktop's). Null
	 * when they all show the desktop's.
	 *
	 * @param array $shapes shapes().
	 * @param array $shape  The desktop's.
	 * @return array|null
	 */
	private static function shape_devices( $shapes, $shape ) {
		$own = array_map(
			function ( $one ) use ( $shape ) {
				return $one ? $one : $shape;
			},
			$shapes
		);
		return $own['tablet'] !== $shape || $own['mobile'] !== $shape ? $own : null;
	}

	/**
	 * The lightbox: a slider's own (frontend.js openLightbox(), with its
	 * Swiper and stylesheet), opened by art.js on a click on a photo. Its
	 * image corners: its own radius, else Art's Rounded corners; the
	 * descriptions over or under the image, as set. Enqueues frontend.js.
	 *
	 * @param array  $settings     Slider settings.
	 * @param string $descriptions The descriptions' block ('' none).
	 * @return array|false
	 */
	private static function lightbox_config( $settings, $descriptions ) {
		if ( ! $settings['lightbox'] ) {
			return false;
		}
		// frontend.js, without Swiper: the lightbox loads it when it first opens.
		WP_Swiper_Render::enqueue( false );
		$texts = '' !== $descriptions && $settings['description_lightbox'];
		return array(
			'radius'       => WP_Swiper_Settings::lightbox_image_radius( $settings ),
			'descriptions' => $texts,
			'text'         => $texts && 'under' === $settings['description_lightbox_place'] ? array(
				'width' => array_map( 'intval', WP_Swiper_Settings::responsive( $settings, 'description_lightbox_width' ) ),
				'max'   => (int) $settings['description_lightbox_max'],
				'align' => WP_Swiper_Settings::legacy_description_align( $settings ) ? WP_Swiper_Settings::legacy_description_align( $settings ) : 'left',
			) : false,
		);
	}
}
