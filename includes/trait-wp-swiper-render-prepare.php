<?php
/**
 * WP_Swiper_Render: what render_slider() does before the markup — the
 * slides it shows, the files it needs and the settings each effect and
 * mode turns off or fixes.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Prepare {

	/**
	 * A notice for those who can fix the slider; nothing for visitors.
	 *
	 * @param string $text The notice (translated).
	 * @return string
	 */
	public static function editor_notice( $text ) {
		return current_user_can( WP_Swiper_Roles::EDIT )
			? '<p class="wp-swiper-notice">' . esc_html( $text ) . '</p>'
			: '';
	}

	/**
	 * Images and videos from the media library (ones deleted since are
	 * skipped) and YouTube / Vimeo links ("embed": the parsed link). A video
	 * slide has no link: a click on it is the player's.
	 *
	 * @param array $slides Slides (see WP_Swiper_Settings::get_slides()).
	 * @return array
	 */
	private static function shown_slides( $slides ) {
		return array_map(
			function ( $slide ) {
				$slide['embed_info'] = empty( $slide['embed'] ) ? false : WP_Swiper_Settings::parse_embed( $slide['embed'] );
				$slide['video']      = $slide['embed_info'] || WP_Swiper_Settings::is_video( $slide['id'] );
				if ( $slide['video'] ) {
					$slide['link'] = '';
				}
				return $slide;
			},
			array_filter( $slides, array( 'WP_Swiper_Settings', 'is_slide' ) )
		);
	}

	/**
	 * Lanes and Drift: photos only (a video would have to play in every copy
	 * of it they repeat).
	 *
	 * @param array $slides shown_slides().
	 * @return array
	 */
	private static function photos_only( $slides ) {
		return array_filter(
			$slides,
			function ( $slide ) {
				return ! $slide['video'];
			}
		);
	}

	/**
	 * Enqueues the files the slider needs.
	 *
	 * @param array $settings Slider settings.
	 */
	private static function enqueue_for( $settings ) {
		if ( WP_Swiper_Settings::is_collage( $settings ) ) {
			self::enqueue_collage();
		} elseif ( WP_Swiper_Settings::is_lanes( $settings ) ) {
			self::enqueue_lanes();
		} elseif ( WP_Swiper_Settings::is_drift( $settings ) ) {
			self::enqueue_drift();
		} else {
			self::enqueue( self::needs_swiper( $settings ), WP_Swiper_Settings::is_thumbs( $settings ) );
		}
	}

	/**
	 * The settings as the effect uses them: what it has no use for, fixed.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function settings_in_use( $settings ) {
		// Fading slides (the Fade effect, Thumbnails with the Fade transition) have no
		// direction of their own: always horizontal (Direction is locked in the editor).
		if ( WP_Swiper_Settings::is_fade( $settings ) ) {
			$settings['direction'] = 'horizontal';
		}

		// Thumbnails: the strip switches the slides. Of Controls only the arrows
		// are used, on the strip (js_config()); the rest is locked in the editor.
		if ( WP_Swiper_Settings::is_thumbs( $settings ) ) {
			$settings['pagination'] = 'none';
			$settings['keyboard']   = false;
		}

		// Continuous scroll runs on its own: no pagination (nor its classes and look).
		if ( WP_Swiper_Settings::is_marquee( $settings ) ) {
			$settings['pagination'] = 'none';
		}

		// Collage: not a slider. Its places crop their photos (they keep their
		// size whatever photo comes in) and it has no controls of its own.
		// Lanes: not a slider either; every photo cropped to its lane's
		// proportions, no controls (lanes.js moves them on its own). Drift the
		// same (drift.js).
		if ( WP_Swiper_Settings::is_collage( $settings ) || WP_Swiper_Settings::is_lanes( $settings ) || WP_Swiper_Settings::is_drift( $settings ) ) {
			$settings['direction']  = 'horizontal';
			$settings['image_fit']  = 'cover';
			$settings['navigation'] = false;
			$settings['pagination'] = 'none';
			$settings['keyboard']   = false;
		}
		return $settings;
	}

	/**
	 * The block's background (frontend.js background()): behind its content,
	 * where no click or hover reaches it, so it plays on its own and has
	 * nothing to click; it fills the block, so its images are cropped to fill
	 * and Height is not used (the CSS takes the block's).
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function background_settings( $settings ) {
		$settings['image_fit'] = 'cover';
		// On every device (tablet and mobile inherit it).
		$settings['height_unit']        = 'px';
		$settings['height_unit_tablet'] = '';
		$settings['height_unit_mobile'] = '';
		$settings['autoplay']       = true;
		$settings['loop']           = true;
		$settings['pause_on_hover'] = false;
		$settings['collage_pause']  = false;
		$settings['navigation']     = false;
		$settings['pagination']     = 'none';
		$settings['keyboard']       = false;
		$settings['mouse_drag']     = false;
		$settings['lightbox']       = false;
		$settings['video_autoplay'] = true;
		$settings['video_muted']    = true;
		$settings['video_controls'] = false;
		return $settings;
	}

	/**
	 * No block with the class around it: frontend.js (art.js for Art) leaves
	 * it as it is and shows this to those who can fix it.
	 *
	 * @param array $settings Slider settings.
	 * @return string
	 */
	public static function background_notice( $settings ) {
		return '<p class="wp-swiper-notice" data-wp-swiper-bg-missing hidden>' . esc_html(
			'' === $settings['background_class']
				? __( 'Relevant Slider: this slider is set to be a background, but has no parent block class (Background).', 'wp-swiper' )
				/* translators: %s: CSS class name(s). */
				: sprintf( __( 'Relevant Slider: no block with the class “%s” around this slider, so it is not a background. Give that class to its row or column.', 'wp-swiper' ), $settings['background_class'] )
		) . '</p>';
	}
}
