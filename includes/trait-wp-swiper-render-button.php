<?php
/**
 * The files of the slides' buttons (their markup: WP_Swiper_Settings::
 * button_markup()), only where a slide has one. Used by WP_Swiper_Render, so
 * `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Button {

	/**
	 * button.css for a slider or Art with a button shown.
	 *
	 * @param array $slides   Slides.
	 * @param array $settings Slider settings.
	 */
	public static function enqueue_buttons( $slides, $settings ) {
		if ( ! WP_Swiper_Settings::can_caption( $settings ) || ! WP_Swiper_Settings::has_buttons( $slides ) ) {
			return;
		}
		self::style( 'wp-swiper-button' );
	}

	/**
	 * Whether a slider of some content has a button (its stylesheet in <head>).
	 *
	 * @param string $content Post content.
	 * @return bool
	 */
	private static function content_has_buttons( $content ) {
		foreach ( self::content_ids( $content ) as $id ) {
			if ( $id && WP_Swiper_Settings::has_buttons( WP_Swiper_Settings::get_slides( $id ) ) ) {
				return true;
			}
		}
		return false;
	}
}
