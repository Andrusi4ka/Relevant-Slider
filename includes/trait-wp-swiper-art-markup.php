<?php
/**
 * WP_Swiper_Art: what render() puts on the page — the config for art.js,
 * the outer block's classes and custom properties, and the markup.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Art_Markup {

	/**
	 * The config every Style has: per device, the photos around the ring,
	 * the gap, the corners, the opening; the order, the height and swapping.
	 *
	 * @param array $settings Slider settings.
	 * @param array $slides   The photos.
	 * @param array $art      context().
	 * @return array
	 */
	private static function art_config( $settings, $slides, $art ) {
		$style = $art['style'];
		return array(
			'style'   => $style,
			'gap'     => self::per_device( $settings, 'art_gap', 0, 40 ),
			'radius'  => self::per_device( WP_Swiper_Settings::apply_rounded( $settings ), 'art_radius', 0, 60 ),
			'count'   => self::per_device( $settings, 'art_ring_count', 3, 16 ),
			// Ring: the middle circle's size per device (% of the whole).
			'center'  => array_map(
				function ( $center ) {
					return round( max( 20, min( 75, (float) $center ) ), 1 );
				},
				WP_Swiper_Settings::responsive( $settings, 'art_ring_center' )
			),
			// Ring only (no ring in a grid): its opening per device, none (0) with Opening off.
			'opening' => 'ring' === $style ? ( empty( $settings['art_opening'] ) ? array_fill_keys( array( 'desktop', 'tablet', 'mobile' ), 0 ) : self::per_device( $settings, 'art_ring_opening', 0, 180 ) ) : 0,
			// The photos' order per device (slide indexes; false: the slides'
			// order), and each slide's photo ID for the preview to tell one by.
			'order'   => self::orders( $settings, $slides ),
			'ids'     => array_map( 'intval', wp_list_pluck( $slides, 'id' ) ),
			// Height's unit per device: with % and Auto art.js sizes it there
			// (a background: the block's height, art.css).
			'height'  => $art['background'] ? array_fill_keys( array( 'desktop', 'tablet', 'mobile' ), 'px' ) : self::height_units( $settings ),
			// Photo swapping (art.js): how often, and whether the pointer over it pauses it.
			'swap'    => $settings['art_swap'] ? array(
				'delay'  => max( 1000, min( 30000, (int) $settings['art_swap_delay'] ) ),
				// Any piece at random, or the middle one through all the photos
				// (art.js: any, where Content in a window is there). SVG shape: its own What changes
				// (a window at random, in turn, or all at once: "advance").
				'target' => $art['windows']
					? ( in_array( $settings['art_shape_target'], array( 'any', 'turn', 'advance', 'one' ), true ) ? $settings['art_shape_target'] : 'any' )
					: ( $art['middle'] && 'middle' === $settings['art_swap_target'] ? 'middle' : 'any' ),
				'pause'  => (bool) $settings['art_pause'],
			) : false,
		);
	}

	/**
	 * The config of the Style's own: the grids, Text mask, Grid shapes, SVG
	 * shape and how its windows change.
	 *
	 * @param array $config   art_config().
	 * @param array $settings Slider settings.
	 * @param array $art      context().
	 * @return array
	 */
	private static function style_config( $config, $settings, $art ) {
		$style = $art['style'];
		// The grids: as wide as the column, their photos and columns per device.
		if ( $art['wide'] ) {
			$config['wide'] = true;
		}
		if ( $art['wide'] && 'grid-shapes' !== $style ) {
			$config['columns'] = self::per_device( $settings, 'art_grid_columns', 2, 6 );
			$config['cells']   = self::per_device( $settings, 'art_grid_count', 2, 36 );
		}
		// Text mask: its word and how it is drawn (art.js text()), its own Gap.
		if ( 'text' === $style ) {
			$config['gap']  = self::per_device( $settings, 'text_mask_gap', 0, 60 );
			$config['text'] = self::text_config( $settings );
		}
		// Grid shapes: its layout (art.js draws each shape at the stage's size).
		if ( 'grid-shapes' === $style ) {
			$grid           = self::cells( $settings );
			$config['grid'] = array(
				'columns' => $grid['columns'],
				'rows'    => $grid['rows'],
				'cells'   => $grid['cells'],
				// Objects, also when there is none.
				'radii'   => (object) $grid['radii'],
				'corners' => (object) $grid['corners'],
			);
		}
		// SVG shape: its windows (paths and boxes in numbers of the stage, the
		// main one first, each with its place in the stacking) and proportions;
		// another file on tablet or mobile: each device's.
		if ( $art['shape'] ) {
			$config['shapes'] = $art['shape']['shapes'];
			$config['ratio']  = $art['shape']['ratio'];
			if ( $art['devices'] ) {
				$config['shapeDevices'] = $art['devices'];
			}
		}
		if ( $art['one'] ) {
			$config['one'] = true;
		}
		// SVG shape, the windows all changing at once: the order they show a new
		// photo in (none: together).
		if ( $art['windows'] && in_array( $settings['art_shape_target'], array( 'one', 'advance' ), true ) && 'all' !== $settings['art_shape_appear'] ) {
			$config['appear'] = $settings['art_shape_appear'];
		}
		return $config;
	}

	/**
	 * The outer block's classes.
	 *
	 * @param array  $settings    Slider settings.
	 * @param array  $art         context().
	 * @param int    $post_id     Slider ID.
	 * @param string $extra_class Classes set where it is placed.
	 * @return array
	 */
	private static function art_classes( $settings, $art, $post_id, $extra_class ) {
		$background = $art['background'];
		return array_filter(
			array_merge(
				array(
					'wp-swiper-art',
					'wp-swiper-art--' . $art['style'],
					'wp-swiper-art--' . (int) $post_id,
				),
				self::caption_classes( $settings ),
				array( $settings['lightbox'] ? 'wp-swiper-art--lightbox' : '' ),
				// Grid + circle (art.css): the stage as wide as the column, its Height.
				array( $art['wide'] ? 'wp-swiper-art--wide' : '' ),
				// Image border: art.js draws it along each shape.
				array( $settings['art_border'] ? 'wp-swiper-art--border' : '' ),
				// Captions on the middle photo only (art.css).
				array( $art['middle'] && $settings['art_caption_middle'] ? 'wp-swiper-art--caption-middle' : '' ),
				// SVG shape, one photo through all the windows (art.css).
				array( $art['one'] ? 'wp-swiper-art--one' : '' ),
				// Image shadow (art.css): along each shape, room kept around the stage for it.
				array( $art['shadow'] ? 'wp-swiper-art--shadow' : '' ),
				// "Zoom on hover" (art.css): the photo under the pointer.
				array( WP_Swiper_Settings::hover_zoom( $settings ) ? 'wp-swiper-art--hover-zoom' : '' ),
				// Gradient (art.css): over the photos, one across the whole shape.
				array( '' !== $art['gradient'] ? 'wp-swiper-art--gradient' : '' ),
				// The block's background (art.js, art.css), with a color over it; a
				// ring or SVG shape placed in the block (its size and position).
				array( $background ? 'wp-swiper-art--background' : '' ),
				array( $background && ! $art['wide'] ? 'wp-swiper-art--bg-fit' : '' ),
				array( $background && '' !== WP_Swiper_Settings::background_overlay( $settings ) ? 'wp-swiper-art--bg-overlay' : '' ),
				array( WP_Swiper_Settings::sanitize_classes( $settings['css_class'] . ' ' . $extra_class ) )
			)
		);
	}

	/**
	 * Alignment per device: the side margins that put it there.
	 *
	 * @param array $settings Slider settings.
	 * @return array device => CSS margin
	 */
	private static function margins( $settings ) {
		return array_map(
			function ( $align ) {
				if ( 'left' === $align ) {
					return '0 auto 0 0';
				}
				return 'right' === $align ? '0 0 0 auto' : '0 auto';
			},
			WP_Swiper_Settings::responsive( $settings, 'art_align' )
		);
	}

	/**
	 * The outer block's custom properties.
	 *
	 * @param array  $settings Slider settings.
	 * @param array  $art      context().
	 * @param string $opening  The Ring's opening (opening(), '' none).
	 * @return array
	 */
	private static function art_css( $settings, $art, $opening ) {
		$sizes      = $art['sizes'];
		$blocks     = $art['blocks'];
		$margins    = self::margins( $settings );
		$shadow     = $art['shadow'];
		$background = $art['background'];
		return array_merge(
			array(
				'--wp-swiper-art-size:' . $sizes['desktop'],
				'--wp-swiper-art-size-tablet:' . $sizes['tablet'],
				'--wp-swiper-art-size-mobile:' . $sizes['mobile'],
				// Height in %: the outer block's, of its parent (art.css).
				'--wp-swiper-art-block-height:' . $blocks['desktop'],
				'--wp-swiper-art-block-height-tablet:' . $blocks['tablet'],
				'--wp-swiper-art-block-height-mobile:' . $blocks['mobile'],
				// Alignment per device (art.css): the stage's side margins.
				'--wp-swiper-art-margin:' . $margins['desktop'],
				'--wp-swiper-art-margin-tablet:' . $margins['tablet'],
				'--wp-swiper-art-margin-mobile:' . $margins['mobile'],
				// Photo swapping: how long a photo fades in.
				'--wp-swiper-art-speed:' . max( 100, min( 3000, (int) $settings['art_swap_speed'] ) ) . 'ms',
			),
			$art['wide'] ? self::height_style( $settings ) : array(),
			// SVG shape: the stage at its drawing's proportions (art.css).
			$art['shape'] ? array( '--wp-swiper-art-ratio:' . $art['shape']['ratio'] ) : array(),
			// Another file on tablet or mobile: its proportions there (art.css).
			$art['devices'] ? array(
				'--wp-swiper-art-ratio-tablet:' . $art['devices']['tablet']['ratio'],
				'--wp-swiper-art-ratio-mobile:' . $art['devices']['mobile']['ratio'],
			) : array(),
			self::opening_style( $opening, $settings ),
			self::caption_style( $settings ),
			self::border_style( $settings ),
			$shadow ? array(
				'--wp-swiper-art-shadow:drop-shadow(' . $shadow['x'] . 'px ' . $shadow['y'] . 'px ' . $shadow['blur'] . 'px ' . $shadow['color'] . ')',
			) : array(),
			'' !== $art['gradient'] ? array( '--wp-swiper-art-gradient:' . $art['gradient'] ) : array(),
			// The background's Overlay color (art.css).
			$background && '' !== WP_Swiper_Settings::background_overlay( $settings ) ? array( '--wp-swiper-bg-overlay:' . WP_Swiper_Settings::background_overlay( $settings ) ) : array(),
			// A ring or SVG shape as a background: its size and place in the block.
			$background && ! $art['wide'] ? self::background_fit( $settings, $art['ratios'] ) : array()
		);
	}

	/**
	 * The outer block: the stage with its empty pieces, Text mask's word,
	 * the opening, Content in a window and the photos waiting in a template.
	 *
	 * @param array  $settings Slider settings.
	 * @param array  $art      context().
	 * @param array  $slides   The photos.
	 * @param array  $classes  art_classes().
	 * @param array  $css      art_css().
	 * @param array  $config   The config for art.js.
	 * @param string $opening  The Ring's opening ('' none).
	 * @param string $content  Content in a window ('' none).
	 * @return string
	 */
	private static function art_markup( $settings, $art, $slides, $classes, $css, $config, $opening, $content ) {
		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"<?php echo '' !== $settings['css_id'] ? ' id="' . esc_attr( $settings['css_id'] ) . '"' : ''; ?> style="<?php echo esc_attr( implode( ';', $css ) ); ?>" data-wp-swiper-art="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"<?php echo $art['background'] ? ' data-wp-swiper-bg="' . esc_attr( $settings['background_class'] ) . '"' : ''; ?>>
			<div class="wp-swiper-art__stage">
				<?php
				// The pieces, empty: art.js puts the photos in them in the device's order.
				for ( $i = 0; $i < $art['count']; $i++ ) {
					printf( '<div class="wp-swiper-art__piece" data-piece="%d"></div>', (int) $i );
				}
				?>
			</div>
			<?php if ( 'text' === $art['style'] ) : ?>
				<?php // Text mask: its word as text (the letters drawn are pictures of it), for screen readers and search. ?>
				<span class="wp-swiper-art__word"><?php echo esc_html( trim( (string) $settings['text_mask_title'] ) ); ?></span>
			<?php endif; ?>
			<?php echo $opening; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
			<?php if ( '' !== $content ) : ?>
				<?php // On the page itself, hidden: art.js moves this very node into its window (a shortcode's scripts find it). ?>
				<div class="wp-swiper-art__content-pool" hidden><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?></div>
			<?php endif; ?>
			<template class="wp-swiper-art__pool">
				<?php
				foreach ( $slides as $index => $slide ) {
					self::photo( $slide, $index, $settings );
				}
				?>
			</template>
		</div>
		<?php
		return ob_get_clean();
	}
}
