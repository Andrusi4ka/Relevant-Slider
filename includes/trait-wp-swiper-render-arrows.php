<?php
/**
 * WP_Swiper_Render: the arrows of a slider and of the Thumbnails strip.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Arrows {

	/**
	 * Prints the two arrows, their icon in them: Swiper (12 on) draws one only
	 * in those it moves itself; Expand active's and the strip's are moved by
	 * slider.js. Its viewBox: as large in the button as Swiper
	 * 11's icon font drew it. Turned by slider.css.
	 */
	private static function arrows() {
		$icon = '<svg class="wp-swiper__arrow" viewBox="-0.8 0.045 12.56 20.47" aria-hidden="true" focusable="false"><path fill="currentColor" d="M0.38296 20.0762C0.111788 19.805 0.111788 19.3654 0.38296 19.0942L9.19758 10.2796L0.38296 1.46497C0.111788 1.19379 0.111788 0.754138 0.38296 0.482966C0.654131 0.211794 1.09379 0.211794 1.36496 0.482966L10.4341 9.55214C10.8359 9.9539 10.8359 10.6053 10.4341 11.007L1.36496 20.0762C1.09379 20.3474 0.654131 20.3474 0.38296 20.0762Z"/></svg>';
		?>
					<button type="button" class="swiper-button-prev" aria-label="<?php esc_attr_e( 'Previous slide', 'wp-swiper' ); ?>"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG. ?></button>
					<button type="button" class="swiper-button-next" aria-label="<?php esc_attr_e( 'Next slide', 'wp-swiper' ); ?>"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG. ?></button>
		<?php
	}
}
