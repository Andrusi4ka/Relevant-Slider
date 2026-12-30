<?php
/**
 * Settings schema, part: Effect, Direction, Movement, Lightbox. Read inside WP_Swiper_Settings::fields() (through
 * settings-fields.php), so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	'effect'                => array(
		'section' => 'advanced',
		'label'   => __( 'Effect', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'slide',
		'choices' => array(
			'slide'     => __( 'Slide', 'wp-swiper' ),
			'fade'      => __( 'Fade', 'wp-swiper' ),
			'cube'      => __( 'Cube', 'wp-swiper' ),
			'coverflow' => __( 'Coverflow', 'wp-swiper' ),
			'flip'      => __( 'Flip', 'wp-swiper' ),
			'cards'     => __( 'Cards', 'wp-swiper' ),
			'creative'  => __( 'Creative', 'wp-swiper' ),
			// One slide at a time, picked from a strip of thumbnails.
			'thumbs'    => __( 'Thumbnails', 'wp-swiper' ),
			// Not a slider either: rows or columns of photos, each moving on its
			// own in a loop (lanes.js, lanes.css; render: trait-wp-swiper-render-lanes.php).
			'lanes'     => __( 'Lanes', 'wp-swiper' ),
			// Not a slider either: photos of different sizes drifting across, the
			// far ones smaller and slower (drift.js, drift.css; render:
			// trait-wp-swiper-render-drift.php).
			'drift'     => __( 'Drift', 'wp-swiper' ),
			// Not a slider: the photos placed together, the others swapped in.
			'collage'   => __( 'Collage', 'wp-swiper' ),
			// Not a slider either: photos in a shape of its own (its Style),
			// all of it in class-wp-swiper-art.php, art.js and art.css.
			'art'       => __( 'Art', 'wp-swiper' ),
			// A word whose letters are windows onto a photo, a strip under each:
			// drawn by Art too (WP_Swiper_Art, style "text").
			'text-mask' => __( 'Text mask', 'wp-swiper' ),
		),
	),
	// Layout (its Effect block, first): for the effects that can move up and
	// down only. Fade, Collage and Art (and Thumbnails with the Fade
	// transition, admin.js) are always horizontal (render_slider()). Kept per
	// effect, as every Layout field.
	'direction'             => array(
		'section'   => 'layout',
		'effects'   => array( 'slide', 'cube', 'coverflow', 'flip', 'cards', 'creative', 'thumbs' ),
		'label'     => __( 'Direction', 'wp-swiper' ),
		'type'      => 'select',
		// Shown as a row of buttons (admin.js keeps the select behind them).
		'segmented' => true,
		'default'   => 'horizontal',
		'choices' => array(
			'horizontal' => __( 'Horizontal', 'wp-swiper' ),
			'vertical'   => __( 'Vertical', 'wp-swiper' ),
		),
	),
	// Controls, at the top: how the slider moves, then (below, after the
	// Lightbox fields) the arrows, pagination and keyboard.
	'speed'                 => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Transition speed (ms)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 600,
		'min'     => 100,
		'max'     => 10000,
		'step'    => 50,
		// A slider next to the number over the usual values; the number takes any up to max.
		'range'   => array( 100, 3000 ),
	),
	'loop'                  => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Infinite loop', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'Off with the Scrollbar pagination, which has a start and an end.', 'wp-swiper' ),
	),
	// Swiper's simulateTouch (slider.js): the mouse drags the slides as a
	// finger does. Off: a finger still swipes them on a touch screen.
	'mouse_drag'            => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Drag with the mouse', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'Off: on a computer the slides move only with the arrows, the pagination, the keyboard or autoplay. On phones and tablets a finger still swipes them.', 'wp-swiper' ),
	),

	'autoplay'              => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Autoplay', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
	),
	// Right under Autoplay, both shown while it (or Continuous scroll) is on.
	'autoplay_delay'        => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Delay between slides (ms)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 4000,
		'min'     => 500,
		'max'     => 60000,
		'step'    => 100,
		'range'   => array( 500, 15000 ),
	),
	'pause_on_hover'        => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Pause on hover', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
	),
	'lightbox'              => array(
		'section' => 'advanced',
		'panel'   => 'lightbox',
		'label'   => __( 'Open images in a lightbox', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'Available only when the images have no links.', 'wp-swiper' ),
	),
	// Shown while some slide is a video (admin.js).
	'lightbox_videos'       => array(
		'section' => 'advanced',
		'panel'   => 'lightbox',
		'label'   => __( 'Videos in the lightbox', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'A click on a video slide opens it in the lightbox, with sound and controls. Off: the lightbox shows the images only.', 'wp-swiper' ),
	),
	// The lightbox image's rounded corners, as the slider's (Look): its own
	// radius per device once on; off, none. Until 3.0 an empty radius took
	// the slider's (merge_lightbox_rounded(), get()).
	'lightbox_border_rounded' => array(
		'section' => 'advanced',
		'panel'   => 'lightbox',
		'label'   => __( 'Rounded corners', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
	),
	'lightbox_radius'       => array(
		'section'    => 'advanced',
		'panel'      => 'lightbox',
		'label'      => __( 'Radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 12,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
		'range'      => array( 0, 100 ),
	),
	// Thumbnails effect: its strip in the lightbox too, always under the
	// image, as many in view as in the slider.
	'lightbox_thumbs'       => array(
		'section' => 'advanced',
		'panel'   => 'lightbox',
		'effects' => array( 'thumbs' ),
		'label'   => __( 'Thumbnails in the lightbox', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'Under the image, as many in view as in the slider.', 'wp-swiper' ),
	),
	// Like the image's: per device, empty takes the slider's thumbnail radius.
	'lightbox_thumbs_radius' => array(
		'section'     => 'advanced',
		'panel'       => 'lightbox',
		'effects'     => array( 'thumbs' ),
		'label'       => __( 'Thumbnail border radius (px)', 'wp-swiper' ),
		'type'        => 'number',
		'responsive'  => true,
		'empty'       => true,
		'default'     => '',
		'min'         => 0,
		'max'         => 200,
		'step'        => 1,
		'range'       => array( 0, 50 ),
		'placeholder' => __( 'As the slider’s', 'wp-swiper' ),
		'help'        => __( 'Empty: the thumbnail border radius (Layout).', 'wp-swiper' ),
	),
	// Shown while some slide has a description that the slider shows (admin.js).
	'description_lightbox'  => array(
		'section' => 'advanced',
		'panel'   => 'lightbox',
		'label'   => __( 'Descriptions in the lightbox', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'The slide’s description under its image, with the caption.', 'wp-swiper' ),
	),
	// Where: a panel over the bottom of the image, or below the image
	// (frontend.js fitLightboxText()), its width set below.
	'description_lightbox_place' => array(
		'section'   => 'advanced',
		'panel'     => 'lightbox',
		'label'     => __( 'Description place', 'wp-swiper' ),
		'type'      => 'select',
		'segmented' => true,
		'default'   => 'over',
		'choices'   => array(
			'over'  => __( 'Over the image', 'wp-swiper' ),
			'under' => __( 'Under the image', 'wp-swiper' ),
		),
		'help'      => __( 'Under the image: the image gets smaller to leave room for the text (at most 40% of the window; longer text scrolls).', 'wp-swiper' ),
	),
	// The text's width under the image, per device; its limit on its own row under it.
	'description_lightbox_width' => array(
		'section'         => 'advanced',
		'panel'           => 'lightbox',
		'label'           => __( 'Text width (% of the window)', 'wp-swiper' ),
		'type'            => 'number',
		'responsive'      => true,
		'default'         => 75,
		'min'             => 30,
		'max'             => 100,
		'step'            => 5,
		'range'           => array( 30, 100 ),
		'help'            => __( 'As wide as the image above it, within this width and the maximum; not narrower than 500px where the window allows.', 'wp-swiper' ),
	),
	'description_lightbox_max' => array(
		'section' => 'advanced',
		'panel'   => 'lightbox',
		'label'   => __( 'At most (px)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 800,
		'min'     => 300,
		'max'     => 2000,
		'step'    => 10,
	),
);
