<?php
/**
 * WP_Swiper_Render: the Progress bars pagination (slider.js pagination(),
 * slider.css): its sizes per device and the slides' labels.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Progress {

	/**
	 * The bars' height, gap, width and label size per device, where set
	 * ("--wp-swiper-progress-height-tablet:4px"...); none without the bars.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function progress_style( $settings ) {
		$style = array();
		if ( ! WP_Swiper_Settings::has_pagination( $settings, 'progress' ) ) {
			return $style;
		}
		$sizes = array(
			'progress-height' => 'pagination_progress_height',
			'progress-gap'    => 'pagination_progress_gap',
			'progress-font'   => 'pagination_progress_font_size',
		);
		foreach ( $sizes as $name => $key ) {
			foreach ( WP_Swiper_Settings::responsive( $settings, $key ) as $device => $value ) {
				if ( '' !== $value ) {
					$style[] = '--wp-swiper-' . $name . self::SUFFIX[ $device ] . ':' . (int) $value . 'px';
				}
			}
		}
		// Bar width: px or % (of the slider's width, up to 100), each device its own unit.
		$units = WP_Swiper_Settings::responsive( $settings, 'pagination_progress_width_unit' );
		foreach ( WP_Swiper_Settings::responsive( $settings, 'pagination_progress_width' ) as $device => $value ) {
			if ( '' !== $value ) {
				$percent = '%' === $units[ $device ];
				$style[] = '--wp-swiper-progress-width' . self::SUFFIX[ $device ] . ':' . ( $percent ? min( 100, (int) $value ) . '%' : (int) $value . 'px' );
			}
		}
		return $style;
	}

	/**
	 * What the bars say: the kind of label, each real slide's own Label
	 * (plain text; '' for none) and its color ('' for the pagination's).
	 * False without the bars.
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   Slides.
	 * @return array|false [ 'labels' => none|number|title|both, 'titles' => string[], 'colors' => string[] ]
	 */
	private static function progress_config( $settings, $slides ) {
		if ( ! WP_Swiper_Settings::has_pagination( $settings, 'progress' ) ) {
			return false;
		}
		$titles = array();
		$colors = array();
		foreach ( $slides as $slide ) {
			$titles[] = isset( $slide['label'] ) ? WP_Swiper_Settings::sanitize_label( $slide['label'] ) : '';
			$colors[] = isset( $slide['label_color'] ) ? WP_Swiper_Settings::sanitize_slide_color( $slide['label_color'] ) : '';
		}
		return array(
			'labels' => $settings['pagination_progress_labels'],
			'titles' => $titles,
			'colors' => $colors,
		);
	}
}
