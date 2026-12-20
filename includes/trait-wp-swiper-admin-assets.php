<?php
/**
 * The edit screen's styles and scripts, and the words and data admin.js
 * gets (wpSwiperAdmin). Used by WP_Swiper_Admin, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Admin_Assets {

	public static function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || WP_Swiper_Settings::POST_TYPE !== $screen->post_type ) {
			return;
		}

		// admin.css, then its parts in their order: the cascade as one file's.
		$deps = array();
		foreach ( self::STYLES as $handle => $file ) {
			wp_enqueue_style( $handle, WP_SWIPER_URL . 'assets/css/' . $file, $deps, wp_swiper_asset_version( 'assets/css/' . $file ) );
			$deps = array( $handle );
		}

		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			// The slide descriptions' editor (admin.js starts it in its window, wp.editor).
			wp_enqueue_editor();
			// Pickr 1.9.1 (MIT): every color field's picker (color_pick(), admin.js).
			wp_enqueue_style( 'wp-swiper-pickr', WP_SWIPER_URL . 'assets/vendor/pickr/classic.min.css', array(), '1.9.1' );
			wp_enqueue_script( 'wp-swiper-pickr', WP_SWIPER_URL . 'assets/vendor/pickr/pickr.min.js', array(), '1.9.1', true );
			foreach ( self::SCRIPTS as $handle => $file ) {
				wp_register_script( $handle, WP_SWIPER_URL . 'assets/js/' . $file, array( 'jquery', 'jquery-ui-sortable', 'wp-swiper-pickr' ), wp_swiper_asset_version( 'assets/js/' . $file ), true );
			}
			wp_enqueue_script( 'wp-swiper-admin', WP_SWIPER_URL . 'assets/js/admin.js', array_merge( array( 'jquery', 'jquery-ui-sortable', 'wp-swiper-pickr' ), array_keys( self::SCRIPTS ) ), wp_swiper_asset_version( 'assets/js/admin.js' ), true );
			// A font name's list (Text mask's Font name), on its own: nothing of admin.js in it.
			wp_enqueue_script( 'wp-swiper-font-picker', WP_SWIPER_URL . 'assets/js/font-picker.js', array(), wp_swiper_asset_version( 'assets/js/font-picker.js' ), true );
			wp_localize_script( 'wp-swiper-admin', 'wpSwiperAdmin', array_merge( self::admin_words(), self::admin_effects(), self::admin_labels() ) );
		}
	}

	/**
	 * wpSwiperAdmin: the words of the windows, buttons and messages.
	 *
	 * @return array
	 */
	private static function admin_words() {
		return array(
			'frameTitle'  => __( 'Select slide images or videos', 'wp-swiper' ),
			'frameButton' => __( 'Add to slider', 'wp-swiper' ),
			// A video slide's poster (the image shown before it plays).
			'posterTitle'  => __( 'Choose the poster image', 'wp-swiper' ),
			'posterButton' => __( 'Use as poster', 'wp-swiper' ),
			'videoBadge'   => __( 'Video', 'wp-swiper' ),
			'posterChoose' => __( 'Choose', 'wp-swiper' ),
			'posterChange' => __( 'Change', 'wp-swiper' ),
			// The Slide info window's thumbnail: another image or video for the slide.
			'replaceTitle'  => __( 'Replace the slide\'s image or video', 'wp-swiper' ),
			'replaceButton' => __( 'Replace', 'wp-swiper' ),
			'posterRemove' => __( 'Remove', 'wp-swiper' ),
			// An image setting (the continuous scroll's separator).
			'imageTitle'   => __( 'Choose an image', 'wp-swiper' ),
			'imageButton'  => __( 'Use this image', 'wp-swiper' ),
			/* translators: %d: slide number. */
			'slideNumber'  => __( 'Slide %d', 'wp-swiper' ),
			'copied'      => __( 'Copied!', 'wp-swiper' ),
			'unsaved'     => __( 'The changes you made will be lost if you leave this page.', 'wp-swiper' ),
			// Collage Order: Shuffle while the photos were arranged by hand.
			'shuffleLocked' => __( 'The photos were arranged by hand on this device: Reset first to shuffle them.', 'wp-swiper' ),
			'resetNothing'  => __( 'Nothing to reset: this device has no order or sizes of its own.', 'wp-swiper' ),
			/* translators: 1: percent across the image, 2: percent down it. */
			'positionPoint' => __( 'Kept in view: %1$s%% across, %2$s%% down.', 'wp-swiper' ),
			'positionNone'  => __( 'Not set: the slider\'s Image position applies.', 'wp-swiper' ),
			// Art's SVG shape (admin.js reads the file into the field).
			/* translators: %s: file name. */
			'shapeRead'     => __( '%s: read when the preview updates or the slider is saved.', 'wp-swiper' ),
			'shapeNone'     => __( 'No shape yet: upload an SVG file.', 'wp-swiper' ),
			'shapeInherit'  => __( 'As on the larger screen: upload a file for this one to change it.', 'wp-swiper' ),
			'shapeTooBig'   => __( 'This file is too large (1 MB at most).', 'wp-swiper' ),
			'shapeNotSvg'   => __( 'This is no SVG file.', 'wp-swiper' ),
			'shapeUpload'   => __( 'Upload SVG', 'wp-swiper' ),
			'shapeReplace'  => __( 'Replace SVG', 'wp-swiper' ),
		);
	}

	/**
	 * wpSwiperAdmin: an old slider's values, the color picker and what each
	 * effect can do.
	 *
	 * @return array
	 */
	private static function admin_effects() {
		return array(
			// A slider saved with the old Description Alignment (center, right):
			// admin.js moves it into each description's paragraphs.
			'legacyDescriptionAlign' => get_post() ? WP_Swiper_Settings::legacy_description_align( WP_Swiper_Settings::get( get_post()->ID ) ) : '',
			// The slide text editors' "Text color" palette (TinyMCE's forecolor_map);
			// the color fields' palette too.
			'textColors'  => WP_Swiper_Palette::tinymce_map(),
			// The color fields' picker (Pickr).
			'colorPicker' => array(
				'ui:dialog'       => __( 'Color picker', 'wp-swiper' ),
				'btn:toggle'      => __( 'Choose a color', 'wp-swiper' ),
				'btn:swatch'      => __( 'Color', 'wp-swiper' ),
				'btn:cancel'      => __( 'Cancel', 'wp-swiper' ),
				'aria:btn:cancel' => __( 'Back to the color it had when opened', 'wp-swiper' ),
				'aria:input'      => __( 'Color value', 'wp-swiper' ),
				'aria:palette'    => __( 'Color and brightness', 'wp-swiper' ),
				'aria:hue'        => __( 'Hue', 'wp-swiper' ),
				'aria:opacity'    => __( 'Opacity', 'wp-swiper' ),
				'default'         => __( 'Default', 'wp-swiper' ),
				'defaultLabel'    => __( 'Back to the default color', 'wp-swiper' ),
				// The eyedropper, where the browser has one (admin-colors.js).
				'eyedropper'      => __( 'Pick a color from the screen', 'wp-swiper' ),
			),
			'singleSlide' => WP_Swiper_Settings::SINGLE_SLIDE_EFFECTS,
			// Effects that can be their block's background ("Use as background").
			'backgroundEffects' => WP_Swiper_Settings::BACKGROUND_EFFECTS,
			// Effects with a main image that can zoom ("Zoom the main image").
			'zoomEffects' => WP_Swiper_Settings::ZOOM_EFFECTS,
			// Effects whose photos can have a shadow ("Image shadow").
			'shadowEffects' => WP_Swiper_Settings::SHADOW_EFFECTS,
			'shadowBackgroundEffects' => WP_Swiper_Settings::SHADOW_BACKGROUND_EFFECTS,
			// The collage's template Styles: their sizes kept apart (collage_cuts).
			'collageTemplates' => WP_Swiper_Settings::COLLAGE_TEMPLATES,
		);
	}

	/**
	 * wpSwiperAdmin: labels that depend on the effect, the device or the
	 * direction.
	 *
	 * @return array
	 */
	private static function admin_labels() {
		return array(
			// What Height measures (admin.js): each slide across a horizontal
			// slider; the whole slider, which its slides share, when vertical.
			'heightLabels' => array(
				'horizontal' => __( 'Image height', 'wp-swiper' ),
				'thumbs'     => __( 'Main image height', 'wp-swiper' ),
				'vertical'   => __( 'Slider height', 'wp-swiper' ),
				// The whole collage (templates, Grid, Random mosaic).
				'collage'    => __( 'Collage height', 'wp-swiper' ),
				// The whole block the lanes share, or Drift's photos drift across.
				'stream'     => __( 'Height', 'wp-swiper' ),
			),
			// The preview at a screen size of one's own whose width takes
			// another device's settings (admin.js; WP_Swiper_Preview::device_at()).
			/* translators: 1: screen width in px, 2: a device's name (Tablet, Desktop). */
			'screenNote'  => __( 'The screen is %1$spx wide: the slider takes the %2$s settings, as it does on the site.', 'wp-swiper' ),
			'deviceNames' => array_map(
				function ( $device ) {
					return $device[0];
				},
				self::devices()
			),
			// Continuous scroll's Scroll direction, named for the slider's Direction.
			'marqueeDirections' => array(
				'horizontal' => array(
					'normal'  => __( 'Right to left', 'wp-swiper' ),
					'reverse' => __( 'Left to right', 'wp-swiper' ),
				),
				'vertical'   => array(
					'normal'  => __( 'Bottom to top', 'wp-swiper' ),
					'reverse' => __( 'Top to bottom', 'wp-swiper' ),
				),
			),
		);
	}
}
