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
	 * button.css for a slider or Art that needs it.
	 *
	 * @param array $slides   Slides.
	 * @param array $settings Slider settings.
	 */
	public static function enqueue_buttons( $slides, $settings ) {
		if ( self::needs_button_css( $slides, $settings ) ) {
			self::style( 'wp-swiper-button' );
		}
	}

	/**
	 * Whether a button shows, or a description that opens and closes.
	 *
	 * @param array $slides   Slides.
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	private static function needs_button_css( $slides, $settings ) {
		return WP_Swiper_Settings::can_caption( $settings ) && (
			WP_Swiper_Settings::has_buttons( $slides )
			|| ( WP_Swiper_Settings::has_reveal_box( $settings ) && WP_Swiper_Settings::description_on_slide( $settings ) && array_filter( array_column( $slides, 'description' ) ) )
		);
	}

	/**
	 * Whether a slider of some content needs button.css (in <head>).
	 *
	 * @param string $content Post content.
	 * @return bool
	 */
	private static function content_has_buttons( $content ) {
		foreach ( self::content_ids( $content ) as $id ) {
			if ( $id && self::needs_button_css( WP_Swiper_Settings::get_slides( $id ), WP_Swiper_Settings::get( $id ) ) ) {
				return true;
			}
		}
		return false;
	}
}
