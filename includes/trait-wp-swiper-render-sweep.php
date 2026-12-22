<?php
/**
 * WP_Swiper_Render: Fade's Sweep transition (slider.js sweep(),
 * slider.css): the next slide comes in over the one before with a soft
 * edge. Fade's own, nothing of another effect.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Sweep {

	/**
	 * Whether the slider fades with the Sweep transition.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	private static function sweeps( $settings ) {
		return 'fade' === $settings['effect'] && 'sweep' === $settings['fade_transition'];
	}

	/**
	 * Its classes: on, and the side it comes in from.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function sweep_classes( $settings ) {
		return self::sweeps( $settings ) ? array( 'wp-swiper--sweep', 'wp-swiper--sweep-from-' . $settings['fade_sweep_from'] ) : array();
	}

	/**
	 * The soft edge's width, % of the slider.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	private static function sweep_style( $settings ) {
		return self::sweeps( $settings ) ? array( '--wp-swiper-sweep-soft:' . max( 0, min( 100, (int) $settings['fade_sweep_soft'] ) ) . '%' ) : array();
	}
}
