<?php
/**
 * WP_Swiper_Settings: get()'s steps from a slider saved by an older
 * version to today's settings, in the order they always ran. The merge_*()
 * and legacy_*() they call are in trait-wp-swiper-settings-migrations.php.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Settings_Upgrade {

	/**
	 * Whether the saved settings are older than a version mark.
	 *
	 * @param array $saved   Saved settings.
	 * @param int   $version The version mark.
	 * @return bool
	 */
	private static function saved_before( $saved, $version ) {
		return empty( $saved['_version'] ) || $saved['_version'] < $version;
	}

	/**
	 * The oldest changes: a mobile height of 0, "Visible slides", the
	 * progress bar, the cube's shadows.
	 *
	 * @param array $saved Saved settings.
	 * @return array
	 */
	private static function upgrade_oldest( $saved ) {
		// Before responsive fields (no version mark), a mobile height of 0
		// meant "same as desktop"; now that is an empty value.
		if ( empty( $saved['_version'] ) && isset( $saved['height_mobile'] ) && 0 === (int) $saved['height_mobile'] ) {
			$saved['height_mobile'] = '';
		}

		// Version 3 merged "Visible slides" into "Slides per view": a slider in
		// the wider active slide layout keeps the counts it showed before
		// (Slides per view was hidden, so unused, in that layout).
		if ( self::saved_before( $saved, 3 ) && ! empty( $saved['expand_active'] ) ) {
			$saved['slides_per_view']        = isset( $saved['visible_slides'] ) ? $saved['visible_slides'] : 5;
			$saved['slides_per_view_tablet'] = isset( $saved['visible_slides_tablet'] ) ? $saved['visible_slides_tablet'] : '';
			$saved['slides_per_view_mobile'] = isset( $saved['visible_slides_mobile'] ) ? $saved['visible_slides_mobile'] : 3;
		}

		// The progress bar pagination was removed.
		if ( isset( $saved['pagination'] ) && 'progressbar' === $saved['pagination'] ) {
			$saved['pagination'] = 'bullets';
		}

		// Cube shadows were the one Effect shadows checkbox before they got their
		// own: a cube that had it on keeps both.
		if ( $saved && ! isset( $saved['cube_shadow'] ) && ! empty( $saved['effect_shadows'] ) ) {
			$saved['cube_shadow']        = true;
			$saved['cube_slide_shadows'] = true;
		}
		return $saved;
	}

	/**
	 * Fields merged, split or renamed since (the merge_*() steps), in the
	 * slider's settings and in each effect's Layout values.
	 *
	 * @param array $saved Saved settings.
	 * @return array
	 */
	private static function upgrade_fields( $saved ) {
		// Custom thumbnail proportions: one field instead of two.
		$saved = self::merge_ratio_fields( $saved );
		// The background's overlay: its opacity in its color.
		$saved = self::merge_overlay_opacity( $saved );
		// The caption background's: its opacity in its color too.
		$saved = self::merge_caption_bg_opacity( $saved );
		// The cube's shadow: its opacity in a color of its own.
		$saved = self::merge_cube_shadow_opacity( $saved );
		// The others' pagination color: its opacity in it (Others' opacity until 3.15).
		$saved = self::merge_pagination_inactive_opacity( $saved );
		// Bar width in % (3.15.1): none, px only again.
		$saved = self::merge_bar_width_unit( $saved );
		// Rounded corners: on where a radius was saved.
		$saved = self::merge_rounded( $saved );
		// The thumbnails' Rounded corners and Frame: on where they had them.
		$saved = self::merge_thumbs_switches( $saved );
		// Art's Ring opening: on where it had one; what was in it, image or text.
		$saved = self::merge_art_opening( $saved );
		$saved = self::merge_opening_content( $saved );
		// Art: one Height for every Style (the rings' Size, the grids' Height until 3.1).
		$saved = self::merge_art_height( $saved );
		// Art's photos always zoomed under the pointer: Zoom on hover on there.
		$saved = self::merge_hover_zoom( $saved );
		$saved = self::merge_text_mask_gradient( $saved );
		// Art's "+ text" Styles: the Style without it, Content in a window in the middle.
		$saved = self::merge_art_center( $saved );
		// Fields with a default of their own for an effect (Coverflow's shadow color).
		$saved = self::merge_effect_defaults( $saved );
		if ( ! empty( $saved['layouts'] ) && is_array( $saved['layouts'] ) ) {
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_ratio_fields' ), array_filter( $saved['layouts'], 'is_array' ) );
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_overlay_opacity' ), $saved['layouts'] );
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_cube_shadow_opacity' ), $saved['layouts'] );
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_rounded' ), $saved['layouts'] );
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_thumbs_switches' ), $saved['layouts'] );
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_art_opening' ), $saved['layouts'] );
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_opening_content' ), $saved['layouts'] );
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_art_height' ), $saved['layouts'] );
			$saved['layouts'] = array_map( array( __CLASS__, 'merge_art_center' ), $saved['layouts'] );
		}
		return $saved;
	}

	/**
	 * Versions 6 and 7: the lightbox radii, the phone's old defaults.
	 *
	 * @param array $saved Saved settings.
	 * @return array
	 */
	private static function upgrade_versions( $saved ) {
		// Version 6: the lightbox radii are numbers of their own, empty = the
		// slider's. "Rounded corners in the lightbox" took the slider's; without
		// it the corners were square: 0 then (tablet and mobile inherit it).
		// Set in full: 1.2.0 had a "lightbox_radius" of its own, which may still
		// be saved, and would otherwise override the slider's.
		if ( $saved && self::saved_before( $saved, 6 ) ) {
			$radius = empty( $saved['lightbox_rounded'] ) ? 0 : '';
			foreach ( array( 'lightbox_radius', 'lightbox_thumbs_radius' ) as $key ) {
				$saved[ $key ]             = $radius;
				$saved[ $key . '_tablet' ] = '';
				$saved[ $key . '_mobile' ] = '';
			}
		}

		// Version 7: the phone inherits these from the larger screen (it had a
		// value of its own by default). One saved still at that old default
		// inherits now, in the other effects' Layout values too.
		if ( $saved && self::saved_before( $saved, 7 ) ) {
			$saved = self::inherit_old_mobile_defaults( $saved );
			if ( ! empty( $saved['layouts'] ) && is_array( $saved['layouts'] ) ) {
				$saved['layouts'] = array_map( array( __CLASS__, 'inherit_old_mobile_defaults' ), array_filter( $saved['layouts'], 'is_array' ) );
			}
		}
		return $saved;
	}

	/**
	 * The font size of the whole slider (until 2.8): kept as Custom where it
	 * was one of its own, and as the captions' size.
	 *
	 * @param array $saved Saved settings.
	 * @return array
	 */
	private static function upgrade_font_sizes( $saved ) {
		// Font size of the whole slider (until 2.8 just a size, then "Default" or
		// "Custom"; now each slide's own): a slider saved with a size of its own
		// (not 16px, or one on tablet or mobile) keeps it as Custom, read by
		// legacy_font_sizes() until it is saved again.
		foreach ( array( 'caption', 'description' ) as $text ) {
			// Only for a slider saved with a size (one saved since has none).
			$sized = isset( $saved[ $text . '_font_size' ] ) || isset( $saved[ $text . '_font_size_tablet' ] ) || isset( $saved[ $text . '_font_size_mobile' ] );
			if ( $saved && $sized && ! isset( $saved[ $text . '_font' ] ) ) {
				$own = ( isset( $saved[ $text . '_font_size' ] ) && 16 !== (int) $saved[ $text . '_font_size' ] )
					|| ( isset( $saved[ $text . '_font_size_tablet' ] ) && '' !== (string) $saved[ $text . '_font_size_tablet' ] )
					|| ( isset( $saved[ $text . '_font_size_mobile' ] ) && '' !== (string) $saved[ $text . '_font_size_mobile' ] );
				$saved[ $text . '_font' ] = $own ? 'custom' : 'default';
			}
		}

		// The captions' old Font size of the whole slider (legacy_font_sizes()):
		// now the Caption page's Font size, until it has one of its own.
		if ( $saved && ! isset( $saved['caption_size'] ) ) {
			$legacy = self::legacy_font_sizes( $saved, 'caption' );
			if ( '' !== $legacy ) {
				list( $saved['caption_size'], $saved['caption_size_tablet'], $saved['caption_size_mobile'] ) = explode( ',', $legacy );
			}
		}
		return $saved;
	}

	/**
	 * The changes that need the settings over the defaults: versions 4 and
	 * 5, the lightbox image's Rounded corners.
	 *
	 * @param array $settings The saved settings over the defaults.
	 * @param array $saved    The saved ones (upgraded).
	 * @return array
	 */
	private static function upgrade_settings( $settings, $saved ) {
		// Version 4: a Height of 0 means 500px and "Auto" fills the parent block.
		// Before, every slider but the wider active slide one filled its parent
		// unless it had Image fit "Cover" and a height on every device; those
		// that did keep doing so. (Only saved sliders: new ones start at 500px.)
		if ( $saved && self::saved_before( $saved, 4 ) && ! self::is_expand( $settings ) ) {
			if ( 'contain' === $settings['image_fit'] || ! min( self::responsive( $settings, 'height' ) ) ) {
				$settings['height_unit'] = 'auto';
			}
		}

		// Version 5: Stack offset (Cards) is a % of the card width; its old
		// default, 16, spread the stack far outside the block: 8 as in Swiper.
		if ( $saved && self::saved_before( $saved, 5 ) ) {
			if ( 16 === (int) $settings['cards_offset'] ) {
				$settings['cards_offset'] = 8;
			}
			if ( ! empty( $settings['layouts'] ) && is_array( $settings['layouts'] ) ) {
				foreach ( $settings['layouts'] as $effect => $layout ) {
					if ( isset( $layout['cards_offset'] ) && 16 === (int) $layout['cards_offset'] ) {
						$settings['layouts'][ $effect ]['cards_offset'] = 8;
					}
				}
			}
		}

		// The lightbox image's Rounded corners got their switch, its radius no
		// "As the slides" (merge_lightbox_rounded()).
		if ( $saved && ! isset( $saved['lightbox_border_rounded'] ) ) {
			$settings = self::merge_lightbox_rounded( $settings );
		}
		return $settings;
	}
}
