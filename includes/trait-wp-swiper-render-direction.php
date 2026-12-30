<?php
/**
 * WP_Swiper_Render: Direction per device. A slider that is horizontal on
 * one device and vertical on another is drawn as desktop's; direction.js
 * gives it the other direction's classes, style and config where they apply.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Direction {

	/**
	 * One direction on every device (an effect without one of its own).
	 *
	 * @param array  $settings  Slider settings.
	 * @param string $direction horizontal | vertical.
	 * @return array
	 */
	public static function one_direction( $settings, $direction ) {
		$settings['direction']        = $direction;
		$settings['direction_tablet'] = '';
		$settings['direction_mobile'] = '';
		return $settings;
	}

	/**
	 * The outer block's classes and style.
	 *
	 * @param int    $post_id     Slider ID.
	 * @param array  $slides      Slides.
	 * @param array  $settings    Slider settings.
	 * @param string $extra_class Classes set where it is placed.
	 * @return array array( class, style ), not escaped.
	 */
	private static function root_look( $post_id, $slides, $settings, $extra_class ) {
		$percent = self::percent_heights( $settings );
		$classes = self::root_classes( $settings, $post_id, $slides, $percent, $extra_class );
		return array(
			implode( ' ', array_filter( $classes ) ),
			implode( ';', self::root_style( $settings, $slides, $percent ) ),
		);
	}

	/**
	 * For direction.js, when the direction differs between devices (else
	 * false): each device's, and for each direction what a slider with it
	 * alone would have: its block's class and style and its config.
	 *
	 * @param int    $post_id     Slider ID.
	 * @param array  $slides      Slides.
	 * @param array  $settings    Slider settings.
	 * @param int    $copies      copies().
	 * @param string $extra_class Classes set where it is placed.
	 * @return array|false array( data, the horizontal one's descriptions markup )
	 */
	private static function direction_data( $post_id, $slides, $settings, $copies, $extra_class ) {
		$directions = WP_Swiper_Settings::responsive( $settings, 'direction' );
		if ( 1 === count( array_unique( $directions ) ) ) {
			return false;
		}
		$data         = array( 'directions' => $directions );
		$descriptions = '';
		foreach ( array( 'horizontal', 'vertical' ) as $direction ) {
			$own                    = self::one_direction( $settings, $direction );
			list( $class, $style )  = self::root_look( $post_id, $slides, $own, $extra_class );
			list( $config, $under ) = self::slider_config( $post_id, $slides, $own, $copies );
			$data[ $direction ]     = array(
				'class'  => $class,
				'style'  => $style,
				'config' => $config,
			);
			// Under a horizontal slider only: direction.js hides them where it is vertical.
			$descriptions .= $under;
		}
		return array( $data, $descriptions );
	}
}
