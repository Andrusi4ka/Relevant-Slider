<?php
/**
 * Saving texts: a slide's description and caption, their allowed markup and
 * styles, links opened in a new tab. Used by WP_Swiper_Settings, so `self::`
 * is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Sanitize_Text {

	/**
	 * A slide description from the editor: its allowed markup only; '' when
	 * no text is left.
	 *
	 * @param string $html Raw input.
	 * @return string
	 */
	public static function sanitize_description( $html ) {
		// Paragraphs, headings and list items keep their alignment (the editor's
		// buttons), and no other attribute.
		$html = preg_replace_callback(
			'#<(p|h[1-6]|li)\b([^>]*)>#i',
			function ( $match ) {
				$align = self::text_align( $match[2] );
				return '<' . $match[1] . ( '' !== $align ? ' style="text-align: ' . $align . '"' : '' ) . '>';
			},
			(string) $html
		);
		return self::noopener( self::sanitize_rich_text( $html, self::description_tags() ) );
	}

	/**
	 * A link opening in another tab (target) with "noopener" in its rel, so
	 * the page it opens cannot reach this one (as browsers now do anyway;
	 * wp_targeted_link_rel() is deprecated since WordPress 6.7).
	 *
	 * @param string $html Sanitized markup (wp_kses(): attributes in double quotes).
	 * @return string
	 */
	private static function noopener( $html ) {
		return preg_replace_callback(
			'#<a\s[^>]*\btarget="[^"]*"[^>]*>#i',
			function ( $match ) {
				$tag = $match[0];
				if ( preg_match( '#\brel="([^"]*)"#i', $tag, $rel ) ) {
					return preg_match( '#(^|\s)noopener(\s|$)#i', $rel[1] ) ? $tag : str_replace( $rel[0], 'rel="' . trim( $rel[1] . ' noopener' ) . '"', $tag );
				}
				return substr( $tag, 0, -1 ) . ' rel="noopener">';
			},
			$html
		);
	}

	/**
	 * The alignment set in a tag's attributes (its style's text-align).
	 *
	 * @param string $attrs The tag's attributes.
	 * @return string left | center | right, or ''
	 */
	private static function text_align( $attrs ) {
		return preg_match( '/text-align\s*:\s*(left|center|right)\b/i', (string) $attrs, $match ) ? strtolower( $match[1] ) : '';
	}

	/**
	 * A slide's Label (under its bar, Progress bars pagination): plain text,
	 * one line, at most LABEL_MAX characters.
	 *
	 * @param string $value Raw input.
	 * @return string
	 */
	public static function sanitize_label( $value ) {
		$value = sanitize_text_field( (string) $value );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, self::LABEL_MAX ) : substr( $value, 0, self::LABEL_MAX );
	}

	/**
	 * A caption from the editor (or a plain one saved before it had one): its
	 * allowed markup only; '' when no text is left.
	 *
	 * @param string $html Raw input.
	 * @return string
	 */
	public static function sanitize_caption( $html ) {
		// Paragraphs and headings (the editor's Format) keep their alignment,
		// and no other attribute.
		$html = preg_replace_callback(
			'#<(p|h[1-6])\b([^>]*)>#i',
			function ( $match ) {
				$align = self::text_align( $match[2] );
				return '<' . $match[1] . ( '' !== $align ? ' style="text-align: ' . $align . '"' : '' ) . '>';
			},
			(string) $html
		);
		// Other blocks (the editor before it had a Format, text pasted in): an
		// aligned one a span shown as a block, with that alignment only (as
		// saved until 2.8), the others lines, so their words do not run together.
		$html = preg_replace_callback(
			'#<(div|li|blockquote)\b([^>]*)>(.*?)</\1>#is',
			function ( $match ) {
				$align = self::text_align( $match[2] );
				return '' !== $align ? '<span style="display: block; text-align: ' . $align . '">' . $match[3] . '</span>' : $match[0];
			},
			$html
		);
		$html = preg_replace( '#\s*</(?:div|li|blockquote)>\s*#i', '<br>', $html );
		// Those spans keep their display (WordPress allows it in a style from
		// 6.1 only): with the text's own styles, for a caption only.
		$html = self::sanitize_rich_text( $html, self::caption_tags(), array( 'display' ) );
		return preg_replace( '#^(?:\s*<br\s*/?>)+|(?:<br\s*/?>\s*)+$#i', '', $html );
	}

	/**
	 * Editor HTML with the given tags only, trimmed; '' when no text is left.
	 * Their styles keep what the editor makes only (TEXT_STYLES: a color,
	 * underline, alignment), not every property WordPress allows, so a text
	 * cannot be laid out over the page.
	 *
	 * @param string $html   Raw input.
	 * @param array  $tags   wp_kses() allowed tags.
	 * @param array  $styles CSS properties allowed besides TEXT_STYLES.
	 * @return string
	 */
	private static function sanitize_rich_text( $html, $tags, $styles = array() ) {
		$only = function () use ( $styles ) {
			return array_merge( self::TEXT_STYLES, $styles );
		};
		add_filter( 'safe_style_css', $only, 999 );
		$html = trim( wp_kses( (string) $html, $tags ) );
		remove_filter( 'safe_style_css', $only, 999 );
		// The editor's empty paragraph is "<p>&nbsp;</p>": no-break spaces count as none.
		$text = preg_replace( '/[\s\x{00A0}]+/u', '', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
		return '' === (string) $text ? '' : $html;
	}
}
