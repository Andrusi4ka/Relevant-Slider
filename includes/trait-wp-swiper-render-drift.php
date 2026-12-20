<?php
/**
 * The Drift effect's markup and config: photos of different sizes drifting
 * across the block, the far ones smaller, darker and slower, placed and
 * moved by drift.js (drift.css). Used by WP_Swiper_Render, so `self::` is
 * that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Drift {

	/**
	 * Drift: the outer block (the slider's classes and style), an empty stage
	 * and every photo in a <template>. drift.js takes as many as the device in
	 * view has in view, the others in turn as those drift out; until then
	 * nothing of them loads.
	 *
	 * @param array  $slides   Slides (images only: render_slider() leaves the videos out).
	 * @param array  $settings Slider settings.
	 * @param string $attrs    The outer block's attributes (id, classes, style...).
	 * @return string
	 */
	private static function drift( $slides, $settings, $attrs ) {
		ob_start();
		?>
		<div<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>>
			<div class="wp-swiper-drift" data-wp-swiper-drift="<?php echo esc_attr( wp_json_encode( self::drift_config( $settings ) ) ); ?>">
				<div class="wp-swiper-drift__stage"></div>
				<template class="wp-swiper-drift__pool">
					<?php
					foreach ( $slides as $index => $slide ) {
						self::render_slide( $slide, $index, $settings, false );
					}
					?>
				</template>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * The Drift's config for drift.js.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	public static function drift_config( $settings ) {
		$per_device = function ( $key, $min, $max ) use ( $settings ) {
			return array_map(
				function ( $value ) use ( $min, $max ) {
					return max( $min, min( $max, (int) $value ) );
				},
				WP_Swiper_Settings::responsive( $settings, $key )
			);
		};
		$background = WP_Swiper_Settings::is_background( $settings );

		return array(
			// Per device: how many photos in view, a middle one's width (px).
			'count'    => $per_device( 'drift_count', 3, 40 ),
			'size'     => $per_device( 'drift_size', 40, 600 ),
			'speed'    => max( 5, min( 300, (int) $settings['drift_speed'] ) ),
			// Right to left unless reversed.
			'reverse'  => 'reverse' === $settings['drift_direction'],
			// 0..1: how far the far photos are from the near ones.
			'depth'    => max( 0, min( 100, (int) $settings['drift_depth'] ) ) / 100,
			// No pointer reaches a background.
			'slow'     => $settings['drift_slow'] && ! $background,
			// Off: the same order and places on every visit.
			'shuffle'  => (bool) $settings['drift_shuffle'],
			// Width / height of every photo; 0: each its own (--wp-swiper-img-ratio).
			'ratio'    => WP_Swiper_Settings::photo_ratio( $settings, 'drift_ratio' ),
			// Height "Auto": the block fills the free height of its column, per
			// device (false: none).
			'fill'     => WP_Swiper_Settings::fill_config( $settings ),
			'lightbox' => $settings['lightbox'] ? array(
				'radius' => WP_Swiper_Settings::lightbox_image_radius( $settings ),
			) : false,
		);
	}

	/**
	 * The Drift effect's own files (drift.js and .css), after frontend's: no
	 * Swiper (the lightbox loads it when it first opens).
	 */
	public static function enqueue_drift() {
		self::enqueue( false );
		self::style( 'wp-swiper-drift' );
		wp_enqueue_script( 'wp-swiper-drift' );
	}
}
