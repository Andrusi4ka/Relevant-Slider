<?php
/**
 * Settings schema, part: centered slides, continuous scroll, Image fit and
 * position, Zoom the main image.
 * Read inside WP_Swiper_Settings::fields() (through settings-fields.php),
 * so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The nine points of an image (Image position, Zoom towards).
$points = array(
	'center'       => __( 'Center', 'wp-swiper' ),
	'top-left'     => __( 'Top left', 'wp-swiper' ),
	'top'          => __( 'Top', 'wp-swiper' ),
	'top-right'    => __( 'Top right', 'wp-swiper' ),
	'left'         => __( 'Left', 'wp-swiper' ),
	'right'        => __( 'Right', 'wp-swiper' ),
	'bottom-left'  => __( 'Bottom left', 'wp-swiper' ),
	'bottom'       => __( 'Bottom', 'wp-swiper' ),
	'bottom-right' => __( 'Bottom right', 'wp-swiper' ),
);

return array(
	'centered_slides'       => array(
		'section' => 'layout',
		// Coverflow always centres the active slide.
		'effects' => array( 'slide' ),
		'label'   => __( 'Center active slide', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
	),
	// Slide effect: a strip that keeps moving at an even speed (marquee).
	'marquee'               => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Continuous scroll', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'The slides move on their own without stopping, in a loop. Pause on hover applies; arrows, pagination, keyboard, dragging, autoplay and transition speed do not.', 'wp-swiper' ),
	),
	'marquee_speed'         => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Scroll speed (px/s)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 50,
		'min'     => 5,
		'max'     => 1000,
		'step'    => 5,
	),
	// Continuous scroll: which way the strip moves (Swiper's autoplay
	// reverseDirection). The labels are the horizontal slider's; admin.js
	// names them for a vertical one (bottom to top, top to bottom).
	'marquee_direction'     => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Scroll direction', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'normal',
		'choices' => array(
			'normal'  => __( 'Right to left', 'wp-swiper' ),
			'reverse' => __( 'Left to right', 'wp-swiper' ),
		),
	),
	// Continuous scroll: something between the images that moves with them.
	'marquee_separator'     => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Separator', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'none',
		'choices' => array(
			'none'  => __( 'None', 'wp-swiper' ),
			'dot'   => __( 'Dot', 'wp-swiper' ),
			'image' => __( 'Own image', 'wp-swiper' ),
		),
		'help'    => __( 'Stands in the middle of the space between the slides and moves with them.', 'wp-swiper' ),
	),
	'marquee_separator_image' => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Separator image', 'wp-swiper' ),
		'type'    => 'image',
		'default' => 0,
		'help'    => __( 'From the media library; PNG or SVG with a transparent background suits best.', 'wp-swiper' ),
	),
	'marquee_separator_size' => array(
		'section'    => 'layout',
		'effects'    => array( 'slide' ),
		'label'      => __( 'Separator size (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 10,
		'min'        => 2,
		'max'        => 200,
		'step'       => 1,
		'help'       => __( 'The dot\'s diameter; an image fits in a square of this size. The space between the slides is at least as wide.', 'wp-swiper' ),
	),
	// An own image turns all the time while the strip runs (a dot would not show it).
	'marquee_separator_spin' => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Separator rotation (°/s)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 0,
		'min'     => 0,
		'max'     => 360,
		'step'    => 1,
		'range'   => array( 0, 360 ),
		'help'    => __( '0 = still. 45 = one turn in 8 seconds. It turns the way the strip runs.', 'wp-swiper' ),
	),
	'marquee_separator_color' => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Dot color', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#000000',
	),
	'image_fit'             => array(
		'section' => 'layout',
		'label'   => __( 'Image fit', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'cover',
		'choices' => array(
			'cover'   => __( 'Cover', 'wp-swiper' ),
			'contain' => __( 'Contain', 'wp-swiper' ),
		),
		'help'    => __( 'Cover: the image fills the slide, cropped where its proportions differ. Contain: the whole image is shown, with empty space beside it where its proportions differ.', 'wp-swiper' ),
	),
	// Wider active slide layout: Slide effect with Image fit "Cover" only.
	'expand_active'         => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Make the active slide wider', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'The number of slides comes from “Slides per view”, always rounded to a whole number.', 'wp-swiper' ),
	),
	'active_width'          => array(
		'section'         => 'layout',
		'effects'         => array( 'slide' ),
		'label'           => __( 'Active slide size (%)', 'wp-swiper' ),
		'type'            => 'float',
		'responsive'      => true,
		'default'         => 40,
		'min'             => 5,
		'max'             => 95,
		'step'            => 0.5,
		'range'           => array( 5, 95 ),
		'help'            => __( '% of the slider width (vertical sliders: of its height).', 'wp-swiper' ),
	),
	// What the slides that are not current show of their caption (narrow_caption()).
	'narrow_caption'        => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Caption on narrow slides', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'hidden',
		'choices' => array(
			'hidden'   => __( 'Hidden', 'wp-swiper' ),
			'normal'   => __( 'Default', 'wp-swiper' ),
			'vertical' => __( 'Vertical, one line', 'wp-swiper' ),
		),
		'help'    => __( 'The slides beside the active one. Default: shown as on the active slide, best with wide enough slides or a small font (Caption page). Vertical: bottom to top, cut with “…” where it does not fit. The description and the button show on the active slide only.', 'wp-swiper' ),
	),
	// "Cover": the part of a cropped image kept in view, per device (a
	// narrow phone screen often needs another one). Background and Collage
	// crop too. See WP_Swiper_Render::point().
	'image_position'        => array(
		'section'    => 'layout',
		'label'      => __( 'Image position', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'default'    => 'center',
		'choices'    => $points,
		'help'       => __( 'The part of the image kept in view where it is cropped to fill its slide. Not for YouTube / Vimeo videos.', 'wp-swiper' ),
	),
	// Where a whole ("Contain") image sits in its slide: across a horizontal
	// slider (top...bottom) or a vertical one (left...right).
	'image_align'           => array(
		'section' => 'layout',
		'label'   => __( 'Image alignment', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'center',
		'choices' => array(
			'top'    => __( 'Top', 'wp-swiper' ),
			'center' => __( 'Center', 'wp-swiper' ),
			'bottom' => __( 'Bottom', 'wp-swiper' ),
		),
	),
	'image_align_vertical'  => array(
		'section' => 'layout',
		'label'   => __( 'Image alignment', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'center',
		'choices' => array(
			'left'   => __( 'Left', 'wp-swiper' ),
			'center' => __( 'Center', 'wp-swiper' ),
			'right'  => __( 'Right', 'wp-swiper' ),
		),
	),
	// The image of the slide in view zooms slowly while it is shown (Ken
	// Burns, frontend.js zoom()). Its settings once it is on.
	'zoom'                  => array(
		'section' => 'layout',
		'effects' => self::ZOOM_EFFECTS,
		'label'   => __( 'Zoom the main image', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'The image of the slide in view slowly zooms in or out while it is shown. Slide effect: with one slide in view (Slides per view 1 on every device) or the wider active slide. Not for video slides.', 'wp-swiper' ),
	),
	'zoom_direction'        => array(
		'section'   => 'layout',
		'effects'   => self::ZOOM_EFFECTS,
		'label'     => __( 'Zoom direction', 'wp-swiper' ),
		'type'      => 'select',
		'segmented' => true,
		'default'   => 'in',
		'choices'   => array(
			'in'  => __( 'Zoom in', 'wp-swiper' ),
			'out' => __( 'Zoom out', 'wp-swiper' ),
		),
	),
	'zoom_amount'           => array(
		'section' => 'layout',
		'effects' => self::ZOOM_EFFECTS,
		'label'   => __( 'Zoom (%)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 15,
		'min'     => 2,
		'max'     => 50,
		'step'    => 1,
		'range'   => array( 2, 30 ),
		'help'    => __( 'How much larger the image gets: 15 = 115% of its size.', 'wp-swiper' ),
	),
	'zoom_origin'           => array(
		'section' => 'layout',
		'effects' => self::ZOOM_EFFECTS,
		'label'   => __( 'Zoom towards', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'center',
		'choices' => $points,
		'help'    => __( 'The point of the image that stays in place: the rest grows away from it (zoom in) or towards it (zoom out).', 'wp-swiper' ),
	),
	// Empty: as long as a slide is shown with Autoplay (see zoom_duration()).
	'zoom_duration'         => array(
		'section'     => 'layout',
		'effects'     => self::ZOOM_EFFECTS,
		'label'       => __( 'Zoom duration (ms)', 'wp-swiper' ),
		'type'        => 'number',
		'empty'       => true,
		'default'     => '',
		'min'         => 1000,
		'max'         => 60000,
		'step'        => 100,
		'placeholder' => __( 'Auto', 'wp-swiper' ),
		'help'        => __( 'Auto (empty): as long as a slide is shown with Autoplay (its delay plus the transition speed); without Autoplay, 6000.', 'wp-swiper' ),
	),
);
