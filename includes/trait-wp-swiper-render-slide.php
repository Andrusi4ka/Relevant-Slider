<?php
/**
 * WP_Swiper_Render: a slide's markup (render_slide()), the continuous
 * scroll's separator and the slides' descriptions under the slider.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Slide {

	/**
	 * The slides' descriptions: a block right after the slider's (so under
	 * all of it, whatever sits beside or above its slides), the current
	 * slide's shown. They share one place in it (CSS), so the block is as
	 * tall as the longest and the page under it does not move as they change;
	 * the one going and the one coming move there at once (Text transition).
	 * Slides without one show none there.
	 *
	 * @param int   $post_id  Slider ID.
	 * @param array $slides   Slides.
	 * @param array $settings Slider settings.
	 * @return string '' if the slider shows none.
	 */
	public static function descriptions( $post_id, $slides, $settings ) {
		if ( ! WP_Swiper_Settings::can_describe( $settings ) || WP_Swiper_Settings::description_on_slide( $settings ) ) {
			return '';
		}
		$items = '';
		foreach ( $slides as $index => $slide ) {
			$items .= self::description_item( $slide, $index );
		}
		if ( '' === $items ) {
			return '';
		}

		list( $classes, $style ) = self::descriptions_look( $post_id, $settings );
		return sprintf(
			'<div class="%1$s" style="%2$s">%3$s</div>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( implode( ';', $style ) ),
			$items
		);
	}

	/**
	 * One slide's description in the block; '' if it has none.
	 *
	 * @param array $slide Slide data.
	 * @param int   $index Real slide index.
	 * @return string
	 */
	private static function description_item( $slide, $index ) {
		// Sanitized again: saved before, or posted by the preview.
		$text = empty( $slide['description'] ) ? '' : WP_Swiper_Settings::sanitize_description( $slide['description'] );
		if ( '' === $text ) {
			return '';
		}
		// Its own font size (the Slide info window), per device.
		$size   = WP_Swiper_Settings::font_size_vars( isset( $slide['description_size'] ) ? $slide['description_size'] : '', 'wp-swiper-description-size' );
		// And its own font weight (a class: none keeps the page's).
		$weight = WP_Swiper_Settings::font_weight_vars( isset( $slide['description_weight'] ) ? $slide['description_weight'] : '', 'wp-swiper-description-weight' );
		$size   = array_merge( $size, $weight );
		// And its own color (a class: none keeps the Description page's or the page's).
		$color = isset( $slide['description_color'] ) ? WP_Swiper_Settings::sanitize_slide_color( $slide['description_color'] ) : '';
		if ( '' !== $color ) {
			$size[] = '--wp-swiper-description-color:' . $color;
		}
		return sprintf(
			'<div class="wp-swiper-descriptions__item%1$s" data-wp-swiper-index="%2$d"%4$s>%3$s</div>',
			// The first slide's until frontend.js takes over.
			( 0 === $index ? ' is-active' : '' ) . ( $weight ? ' wp-swiper-descriptions__item--weight' : '' ) . ( '' !== $color ? ' wp-swiper-descriptions__item--color' : '' ),
			(int) $index,
			// Paragraphs for text typed in the editor's code view (only <p> and <br> are added).
			wpautop( $text ),
			$size ? ' style="' . esc_attr( implode( ';', $size ) ) . '"' : ''
		);
	}

	/**
	 * The descriptions block's classes and custom properties.
	 *
	 * @param int   $post_id  Slider ID.
	 * @param array $settings Slider settings.
	 * @return array array( classes, style )
	 */
	private static function descriptions_look( $post_id, $settings ) {
		$style = array(
			'--wp-swiper-speed:' . (int) $settings['speed'] . 'ms',
		);
		// The gap to the slider, per device (each set: a smaller screen inherits).
		foreach ( WP_Swiper_Settings::responsive( $settings, 'description_offset' ) as $device => $offset ) {
			$style[] = '--wp-swiper-description-offset' . self::SUFFIX[ $device ] . ':' . (int) $offset . 'px';
		}
		// Each paragraph has its own alignment; a slider saved with an Alignment
		// field keeps it for the ones without, until it is saved again.
		if ( WP_Swiper_Settings::legacy_description_align( $settings ) ) {
			$style[] = '--wp-swiper-description-align:' . WP_Swiper_Settings::legacy_description_align( $settings );
		}
		// Each description has its own size (on its item, above); a slider saved
		// with one of its own keeps it for the others until saved again.
		$style = array_merge( $style, WP_Swiper_Settings::font_size_vars( WP_Swiper_Settings::legacy_font_sizes( $settings, 'description' ), 'wp-swiper-description-size' ) );
		// "Text transition": the motion's animations (frontend.css).
		$classes = array( 'wp-swiper-descriptions', 'wp-swiper-descriptions--' . $post_id, 'wp-swiper-descriptions--' . WP_Swiper_Settings::description_motion( $settings ) );
		// A weight saved for the whole slider (until 2.8), for the descriptions
		// without their own (each one's is on its item, above).
		$weight = WP_Swiper_Settings::font_weight_vars( WP_Swiper_Settings::legacy_font_weights( $settings, 'description' ), 'wp-swiper-description-weight' );
		if ( $weight ) {
			$classes[] = 'wp-swiper-descriptions--weight';
			$style     = array_merge( $style, $weight );
		}
		// Off: the page's text colour.
		if ( $settings['description_own_color'] ) {
			$classes[] = 'wp-swiper-descriptions--color';
			$style[]   = '--wp-swiper-description-color:' . $settings['description_color'];
		}
		return array( $classes, $style );
	}

	/**
	 * The continuous scroll's separator, put after each slide's image: in the
	 * middle of the gap to the next slide (CSS), copied with the slide by the
	 * loop. Decoration only: hidden from screen readers, not in the lightbox.
	 *
	 * @param array $settings Slider settings.
	 * @return string Markup; '' without a separator.
	 */
	private static function separator( $settings ) {
		$separator = WP_Swiper_Settings::separator( $settings );
		if ( ! $separator ) {
			return '';
		}
		if ( 'dot' === $separator['type'] ) {
			$inner = '<span class="wp-swiper__separator-dot"></span>';
		} else {
			// The file that fits the largest size set (srcset), not the full one.
			$inner = wp_get_attachment_image(
				$separator['image'],
				'full',
				false,
				array(
					'class'    => 'wp-swiper__separator-image',
					'alt'      => '',
					'sizes'    => max( $separator['size'] ) . 'px',
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			);
		}
		return '<span class="wp-swiper__separator" aria-hidden="true">' . $inner . '</span>';
	}

	/**
	 * The slide's own custom properties: its media's proportions (they size
	 * its box with "Contain", and the slide itself with "Width from image"),
	 * and with "Cover" an image's own position, on every device, over the
	 * slider's (all three variables: the slider may set its own per device).
	 *
	 * @param array $slide    Slide data.
	 * @param array $settings Slider settings.
	 * @param float $ratio    Its width / height.
	 * @return string
	 */
	private static function slide_style( $slide, $settings, $ratio ) {
		$style    = '--wp-swiper-img-ratio:' . $ratio;
		$position = empty( $slide['position'] ) || $slide['video'] ? '' : WP_Swiper_Settings::sanitize_position( $slide['position'] );
		if ( '' !== $position && 'cover' === $settings['image_fit'] && ! WP_Swiper_Settings::is_auto_width( $settings ) ) {
			$point = str_replace( ' ', '% ', $position ) . '%';
			foreach ( self::SUFFIX as $suffix ) {
				$style .= ';--wp-swiper-img-position' . $suffix . ':' . $point;
			}
		}
		return $style;
	}

	/**
	 * The slide's media: a YouTube / Vimeo player, a video, or the image.
	 *
	 * @param array      $slide    Slide data.
	 * @param array|null $size     Its width and height (slide_size()).
	 * @param array      $settings Slider settings.
	 * @param bool       $eager    Load the image right away (first slide).
	 * @return string
	 */
	private static function slide_media( $slide, $size, $settings, $eager ) {
		if ( $slide['embed_info'] ) {
			return self::embed( $slide );
		}
		if ( $slide['video'] ) {
			return self::video( $slide, $size, $settings );
		}
		// Full size with its srcset: the browser picks the file that fits the slide.
		$attrs = array(
			'class'    => 'wp-swiper__image',
			'loading'  => $eager ? 'eager' : 'lazy',
			'decoding' => 'async',
		);
		// The first slider's first image, often the page's largest one in view
		// (what Google measures as LCP): fetched before the others. Once a
		// page (WordPress then gives no other image the same, from 6.3).
		if ( $eager && ! self::$priority ) {
			self::$priority        = true;
			$attrs['fetchpriority'] = 'high';
		}
		return wp_get_attachment_image( $slide['id'], 'full', false, $attrs );
	}

	/**
	 * The slide's caption: an outer block for position and background, an
	 * inner one for typography, its lines paragraphs or headings
	 * (caption_markup()); under it the description, if it goes on the slide
	 * (slide_description()), and the button (button_markup()), each on its own
	 * without the others. '' with none of them, and as a background (can_caption()).
	 *
	 * @param array $slide    Slide data.
	 * @param array $settings Slider settings.
	 * @return string
	 */
	private static function slide_caption( $slide, $settings ) {
		// Sanitized again: saved before, or posted by the preview.
		$shown   = WP_Swiper_Settings::can_caption( $settings );
		$caption = empty( $slide['caption'] ) || ! $shown ? '' : WP_Swiper_Settings::sanitize_caption( $slide['caption'] );
		$text    = $shown ? self::slide_description( $slide, $settings ) : '';
		$button  = $shown ? WP_Swiper_Settings::button_markup( $slide, $settings, $caption . $text ) : '';
		$more    = WP_Swiper_Settings::reveal_markup( $text . $button, $settings );
		if ( '' === $caption ) {
			// The button alone: no background behind it (button.css).
			$class = '' === $text ? 'wp-swiper__caption--bare' : 'wp-swiper__caption--described';
			return '' === $more ? '' : '<div class="wp-swiper__caption ' . $class . ' wp-swiper__caption--alone">' . $more . '</div>';
		}
		// Its own font size (the Slide info window), per device.
		$caption_size   = WP_Swiper_Settings::own_font_size_vars( isset( $slide['caption_size'] ) ? $slide['caption_size'] : '', 'wp-swiper-caption-size' );
		// And its own font weight (a class: none keeps the paragraph's or heading's).
		$caption_weight = WP_Swiper_Settings::font_weight_vars( isset( $slide['caption_weight'] ) ? $slide['caption_weight'] : '', 'wp-swiper-caption-weight' );
		$caption_size   = array_merge( $caption_size, $caption_weight );
		// And its own color (none: the Caption page's).
		$caption_color  = isset( $slide['caption_color'] ) ? WP_Swiper_Settings::sanitize_slide_color( $slide['caption_color'] ) : '';
		if ( '' !== $caption_color ) {
			$caption_size[] = '--wp-swiper-caption-color:' . $caption_color;
		}
		return '<div class="wp-swiper__caption' . ( $caption_weight ? ' wp-swiper__caption--weight' : '' ) . ( '' !== $text ? ' wp-swiper__caption--described' : '' ) . '"'
			. ( $caption_size ? ' style="' . esc_attr( implode( ';', $caption_size ) ) . '"' : '' )
			// Sanitized above (caption_tags()), a whitelisted tag around it.
			. '><div class="wp-swiper__caption-text">' . WP_Swiper_Settings::caption_markup( $caption, $settings ) . '</div>' . $more . '</div>';
	}

	/**
	 * The slide's description on the slide itself (Placement), with its own
	 * size, weight and color, else the Description page's, else the caption's
	 * color (slider.css). '' without one, or where it is not on the slide.
	 *
	 * @param array $slide    Slide data.
	 * @param array $settings Slider settings.
	 * @return string
	 */
	private static function slide_description( $slide, $settings ) {
		$text = empty( $slide['description'] ) || ! WP_Swiper_Settings::description_on_slide( $settings ) ? '' : WP_Swiper_Settings::sanitize_description( $slide['description'] );
		if ( '' === $text ) {
			return '';
		}
		// The slide's own, over those saved for the whole slider (until 2.8).
		$size   = empty( $slide['description_size'] ) ? WP_Swiper_Settings::legacy_font_sizes( $settings, 'description' ) : $slide['description_size'];
		$weight = empty( $slide['description_weight'] ) ? WP_Swiper_Settings::legacy_font_weights( $settings, 'description' ) : $slide['description_weight'];
		$weight = WP_Swiper_Settings::font_weight_vars( $weight, 'wp-swiper-description-weight' );
		$style  = array_merge( WP_Swiper_Settings::font_size_vars( $size, 'wp-swiper-description-size' ), $weight );
		$color  = isset( $slide['description_color'] ) ? WP_Swiper_Settings::sanitize_slide_color( $slide['description_color'] ) : '';
		if ( '' === $color && $settings['description_own_color'] ) {
			$color = $settings['description_color'];
		}
		if ( '' !== $color ) {
			$style[] = 'color:' . $color;
		}
		if ( WP_Swiper_Settings::legacy_description_align( $settings ) ) {
			$style[] = 'text-align:' . WP_Swiper_Settings::legacy_description_align( $settings );
		}
		return sprintf(
			'<div class="wp-swiper__description%1$s"%2$s>%3$s</div>',
			$weight ? ' wp-swiper__description--weight' : '',
			$style ? ' style="' . esc_attr( implode( ';', $style ) ) . '"' : '',
			wpautop( $text ) // Sanitized above.
		);
	}

	/**
	 * Prints a slide.
	 *
	 * @param array  $slide     Slide data.
	 * @param int    $index     Real slide index.
	 * @param array  $settings  Slider settings.
	 * @param bool   $eager     Load the image right away (first slide).
	 * @param string $separator The continuous scroll's separator (separator()).
	 */
	private static function render_slide( $slide, $index, $settings, $eager, $separator = '' ) {
		$size    = WP_Swiper_Settings::slide_size( $slide );
		$ratio   = $size ? round( $size[0] / $size[1], 4 ) : 1;
		$style   = self::slide_style( $slide, $settings, $ratio );
		$image   = self::slide_media( $slide, $size, $settings, $eager );
		$caption = self::slide_caption( $slide, $settings );
		// The slide's class odd / even, by its place in the list from 1 (the
		// same in every loop copy): for Custom CSS.
		?>
		<div class="swiper-slide <?php echo $index % 2 ? 'wp-swiper-slide--even' : 'wp-swiper-slide--odd'; ?><?php echo $slide['video'] ? ' wp-swiper-slide--video' : ''; ?>" data-wp-swiper-index="<?php echo (int) $index; ?>" style="<?php echo esc_attr( $style ); ?>"
			<?php self::lightbox_attrs( $slide, $settings, $ratio ); ?>
		>
			<?php // Box of the visible image: the whole slide with "Cover", the letterboxed image with "Contain"; caption and corners follow it. ?>
			<div class="wp-swiper__media">
			<?php
			if ( $slide['link'] ) {
				printf(
					'<a class="wp-swiper__link" href="%s"%s>%s</a>',
					esc_url( $slide['link'] ),
					empty( $slide['new_tab'] ) ? '' : ' target="_blank" rel="noopener"',
					$image // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
				);
			} else {
				echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
			}
			?>
			<?php if ( '' !== $caption ) : ?>
				<?php echo $caption; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built in slide_caption(). ?>
			<?php endif; ?>
			</div>
			<?php echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built in separator(). ?>
		</div>
		<?php
	}
}
