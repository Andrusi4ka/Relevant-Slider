<?php
/**
 * A slide's button (its text: the Slide info window; it leads to the slide's link) in the look of
 * the Button page: its data and its markup, for a slider's slide and an Art
 * photo alike (button.css). Used by WP_Swiper_Settings, so `self::` is that
 * class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Button {

	/**
	 * A slide's button; null without one (it takes a text, and the
	 * slide's link to lead to: a video slide has none). Slides saved before
	 * buttons existed have no such key.
	 *
	 * @param array $slide Slide data.
	 * @return array|null [ 'text', 'link', 'new_tab' ]
	 */
	public static function slide_button( $slide ) {
		$text = empty( $slide['button_text'] ) ? '' : self::sanitize_label( $slide['button_text'] );
		$link = empty( $slide['link'] ) ? '' : esc_url( $slide['link'] );
		if ( '' === $text || '' === $link ) {
			return null;
		}
		return array(
			'text'    => $text,
			'link'    => $link,
			'new_tab' => ! empty( $slide['new_tab'] ),
		);
	}

	/**
	 * Whether any of the slides has a button.
	 *
	 * @param array $slides Slides.
	 * @return bool
	 */
	public static function has_buttons( $slides ) {
		return (bool) array_filter( $slides, array( __CLASS__, 'slide_button' ) );
	}

	/**
	 * A slide's button for its caption's block; '' without one.
	 *
	 * @param array  $slide    Slide data.
	 * @param array  $settings Slider settings.
	 * @param string $caption  The slide's texts over it (sanitized): the button is
	 *                         aligned as its last line; '' for none.
	 * @return string
	 */
	public static function button_markup( $slide, $settings, $caption ) {
		$button = self::slide_button( $slide );
		if ( ! $button ) {
			return '';
		}
		$align = preg_match_all( '/<(?:p|h[1-6])\b([^>]*)>/i', $caption, $lines ) ? self::text_align( end( $lines[1] ) ) : '';
		return sprintf(
			'<div class="wp-swiper__button-row"%1$s><a class="%2$s" href="%3$s"%4$s style="%5$s" draggable="false">%6$s</a></div>',
			'' !== $align ? ' style="text-align:' . $align . '"' : '',
			esc_attr( implode( ' ', self::button_classes( $settings ) ) ),
			$button['link'], // Escaped in slide_button().
			$button['new_tab'] ? ' target="_blank" rel="noopener"' : '',
			esc_attr( implode( ';', self::button_vars( $settings ) ) ),
			self::button_label( $button['text'], $settings )
		);
	}

	/**
	 * What is in the button: its text and the slider's icon (Button page),
	 * on the side set.
	 *
	 * @param string $text     The button's text.
	 * @param array  $settings Slider settings.
	 * @return string Escaped.
	 */
	private static function button_label( $text, $settings ) {
		if ( 'none' === $settings['button_icon'] ) {
			return esc_html( $text );
		}
		$icon = WP_Swiper_Admin::svg_icon( 'button-icon/' . $settings['button_icon'] . '.svg', 'wp-swiper__button-icon', 'dashicons-arrow-right-alt2' );
		$text = '<span>' . esc_html( $text ) . '</span>';
		return 'left' === $settings['button_icon_side'] ? $icon . $text : $text . $icon;
	}

	/**
	 * The classes that place the slide's texts and button (Caption page,
	 * Position on the slide; slider.css); none where they are as ever, along
	 * the bottom. Not on the small photos of Continuous scroll, Collage, Lanes
	 * and Drift, in Art (a place of its own), nor with a vertical caption.
	 *
	 * @param array $settings Slider settings.
	 * @return string[]
	 */
	public static function content_classes( $settings ) {
		$at = array_diff( array( $settings['content_align'], $settings['content_valign'] ), array( 'full', 'bottom' ) );
		if ( ! $at || 'horizontal' !== $settings['caption_orientation'] || WP_Swiper_Art::is_art( $settings )
			|| ! self::can_describe( array( 'direction' => 'horizontal' ) + $settings ) ) {
			return array();
		}
		if ( $settings['navigation'] ) {
			$at[] = 'arrows';
		}
		return array_merge( array( 'wp-swiper--content' ), preg_replace( '/^/', 'wp-swiper--content-', array_values( $at ) ) );
	}

	/**
	 * Whether the button and the description on the slide show on hover only
	 * (Button page): not on a Cube, whose turned face gets no hover.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_reveal( $settings ) {
		return 'hover' === $settings['button_reveal'] && 'cube' !== $settings['effect'];
	}

	/**
	 * The caption of the slides that are not current, with a wider active one:
	 * hidden | normal | vertical (hidden: every other slider has none such).
	 *
	 * @param array $settings Slider settings.
	 * @return string
	 */
	public static function narrow_caption( $settings ) {
		return self::is_expand( $settings ) ? $settings['narrow_caption'] : 'hidden';
	}

	/**
	 * Whether what comes under a caption opens and closes: on hover, or as
	 * its slide becomes current, the caption showing on the others too.
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function has_reveal_box( $settings ) {
		return self::is_reveal( $settings ) || 'normal' === self::narrow_caption( $settings );
	}

	/**
	 * Whether the description on the slide shows without hovering, the button
	 * alone on hover (Description page).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_description_always( $settings ) {
		return $settings['description_always'] && self::is_reveal( $settings ) && self::description_on_slide( $settings );
	}

	/**
	 * The description and the button under a caption: in one box that opens
	 * and closes, or each in its own.
	 *
	 * @param string $text     The description; '' for none.
	 * @param string $button   The button; '' for none.
	 * @param array  $settings Slider settings.
	 * @return string
	 */
	public static function under_caption( $text, $button, $settings ) {
		if ( ! self::is_description_always( $settings ) ) {
			return self::reveal_markup( $text . $button, $settings );
		}
		return self::reveal_markup( $text, array( 'button_reveal' => 'always' ) + $settings ) . self::reveal_markup( $button, $settings );
	}

	/**
	 * What comes under a caption, in the box that opens and closes
	 * (button.css), if it does.
	 *
	 * @param string $html     The description and the button; '' for none.
	 * @param array  $settings Slider settings.
	 * @return string
	 */
	public static function reveal_markup( $html, $settings ) {
		if ( '' === $html || ! self::has_reveal_box( $settings ) ) {
			return $html;
		}
		return '<div class="wp-swiper__reveal' . ( self::is_reveal( $settings ) ? ' wp-swiper__reveal--hover' : '' ) . '"><div class="wp-swiper__reveal-inner">' . $html . '</div></div>';
	}

	/**
	 * The button's classes: its Style, Shape (the Link style has none) and Size.
	 *
	 * @param array $settings Slider settings.
	 * @return string[]
	 */
	private static function button_classes( $settings ) {
		$classes = array( 'wp-swiper__button', 'wp-swiper__button--' . $settings['button_style'] );
		if ( 'link' !== $settings['button_style'] && 'rectangle' !== $settings['button_shape'] ) {
			$classes[] = 'wp-swiper__button--' . $settings['button_shape'];
		}
		if ( 'default' !== $settings['button_size'] ) {
			$classes[] = 'wp-swiper__button--' . $settings['button_size'];
		}
		return $classes;
	}

	/**
	 * The button's colors as CSS variables.
	 *
	 * @param array $settings Slider settings.
	 * @return string[] "--name:value" declarations.
	 */
	private static function button_vars( $settings ) {
		return array(
			'--wp-swiper-button-color:' . $settings['button_color'],
			'--wp-swiper-button-color-hover:' . $settings['button_color_hover'],
			'--wp-swiper-button-text:' . $settings['button_text_color'],
			'--wp-swiper-button-text-hover:' . $settings['button_text_color_hover'],
		);
	}
}
