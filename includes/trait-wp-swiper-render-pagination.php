<?php
/**
 * WP_Swiper_Render: the pagination's place per device (Pagination
 * position, placement and offset; slider.js paginationPlace(), slider.css).
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Pagination {

	/**
	 * The classes of the pagination's place on each device: its edge and
	 * alignment ("--pag-bottom", "--pag-center"; vertical sliders
	 * "--pagv-right", "--pagv-center") and over or outside the slider
	 * ("--pag-inside"). An empty tablet or mobile value takes the larger
	 * screen's (WP_Swiper_Settings::responsive()).
	 *
	 * @param array $settings Slider settings.
	 * @return array device => classes.
	 */
	private static function pagination_places( $settings ) {
		$vertical   = 'horizontal' !== $settings['direction'];
		$positions  = WP_Swiper_Settings::responsive( $settings, $vertical ? 'pagination_position_vertical' : 'pagination_position' );
		$placements = WP_Swiper_Settings::responsive( $settings, 'pagination_placement' );
		$prefix     = $vertical ? 'wp-swiper--pagv-' : 'wp-swiper--pag-';
		$places     = array();
		foreach ( $positions as $device => $position ) {
			list( $edge, $align ) = explode( '-', $position );

			$places[ $device ] = array( $prefix . $edge, $prefix . $align, 'wp-swiper--pag-' . $placements[ $device ] );
		}
		return $places;
	}

	/**
	 * For slider.js: the place's classes on each device, when tablet or
	 * mobile has a place of its own (else false: the markup's, desktop's,
	 * fits every device).
	 *
	 * @param array $settings Slider settings.
	 * @return array|false
	 */
	private static function pagination_place_config( $settings ) {
		if ( ! WP_Swiper_Settings::has_pagination( $settings ) ) {
			return false;
		}
		$places = self::pagination_places( $settings );
		return $places['tablet'] === $places['desktop'] && $places['mobile'] === $places['desktop'] ? false : $places;
	}

	/**
	 * The pagination for slider.js and the markup: desktop's type, else the
	 * first device's that has one (tablet's, then mobile's); false: none on
	 * any device.
	 *
	 * @param array $settings Slider settings.
	 * @return string|false
	 */
	private static function pagination_type( $settings ) {
		$shown = array_values( array_diff( WP_Swiper_Settings::pagination_types( $settings ), array( 'none' ) ) );
		return $shown ? $shown[0] : false;
	}

	/**
	 * Its type on each device ('none': none there) when they differ
	 * (slider.js paginationByDevice() builds each and shows the device's);
	 * false when one fits every device.
	 *
	 * @param array $settings Slider settings.
	 * @return array|false
	 */
	private static function pagination_types_config( $settings ) {
		$types = WP_Swiper_Settings::pagination_types( $settings );
		return self::pagination_type( $settings ) && count( array_unique( $types ) ) > 1 ? $types : false;
	}

	/**
	 * The offset on each device where set (slider.css picks the device's:
	 * --wp-swiper-pag-offset). Desktop always: it has a value.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function pagination_offset_style( $settings ) {
		$style = array( '--wp-swiper-pagination-offset:' . (int) $settings['pagination_offset'] . 'px' );
		foreach ( array( 'tablet', 'mobile' ) as $device ) {
			$value = $settings[ 'pagination_offset_' . $device ];
			if ( '' !== $value ) {
				$style[] = '--wp-swiper-pagination-offset' . self::SUFFIX[ $device ] . ':' . (int) $value . 'px';
			}
		}
		return $style;
	}

	/**
	 * Pagination width per device: px, or % of the slider's width (at most
	 * 100); none set: nothing (the full width). Horizontal sliders only.
	 *
	 * @param array $settings Slider settings.
	 * @return string[]
	 */
	private static function pagination_width_style( $settings ) {
		$style = array();
		if ( 'vertical' === $settings['direction'] || ! WP_Swiper_Settings::has_pagination( $settings ) ) {
			return $style;
		}
		$units = WP_Swiper_Settings::responsive( $settings, 'pagination_width_unit' );
		foreach ( WP_Swiper_Settings::responsive( $settings, 'pagination_width' ) as $device => $value ) {
			if ( '' !== $value ) {
				$style[] = '--wp-swiper-pagination-width' . self::SUFFIX[ $device ] . ':' . ( '%' === $units[ $device ] ? min( 100, (int) $value ) . '%' : (int) $value . 'px' );
			}
		}
		return $style;
	}
}
