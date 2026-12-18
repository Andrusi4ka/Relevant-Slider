<?php
/**
 * Settings schema, part: Thumbnails transition, slides per view and Gap,
 * Look (rounded corners, Image border, Gradient, Zoom on hover, Image
 * shadow).
 * Read inside WP_Swiper_Settings::fields() (through settings-fields.php),
 * so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	// Thumbnails effect: how one slide gives way to the next. First in its
	// Layout; a select, so that other transitions can join.
	'thumbs_transition'     => array(
		'section'   => 'layout',
		'effects'   => array( 'thumbs' ),
		'label'     => __( 'Transition', 'wp-swiper' ),
		'type'      => 'select',
		// Shown as a row of buttons, like Direction (admin.js keeps the select behind them).
		'segmented' => true,
		'default'   => 'slide',
		'choices'   => array(
			'slide' => __( 'Slide', 'wp-swiper' ),
			'fade'  => __( 'Fade', 'wp-swiper' ),
		),
	),
	'slides_per_view'       => array(
		'section'    => 'layout',
		'label'      => __( 'Slides per view', 'wp-swiper' ),
		'type'       => 'float',
		'responsive' => true,
		'default'    => 1,
		'min'        => 1,
		'max'        => 10,
		'step'       => 0.1,
	),
	// Slide effect: each slide as wide as its image allows at the slider
	// height (replaces Slides per view).
	'auto_width'            => array(
		'section' => 'layout',
		'effects' => array( 'slide' ),
		'label'   => __( 'Width from image', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'All slides share the slider height; each one is as wide as its image’s proportions make it.', 'wp-swiper' ),
	),
	'slides_per_group'      => array(
		'section'    => 'layout',
		'effects'    => array( 'slide' ),
		'label'      => __( 'Slides per group', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 1,
		'min'        => 1,
		'max'        => 10,
		'step'       => 1,
		'help'       => __( 'How many slides one step moves (arrows, swipe, autoplay); the pagination counts the steps.', 'wp-swiper' ),
	),
	'space_between'         => array(
		'section'    => 'layout',
		'effects'    => array( 'slide', 'coverflow' ),
		'label'      => __( 'Gap (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 0,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
		'range'      => array( 0, 100 ),
	),
	// Rounded corners, as Image border: the radius once it is on. A slider
	// saved before with a radius keeps it on (merge_rounded(), get()).
	'border_rounded'        => array(
		'section' => 'layout',
		'label'   => __( 'Rounded corners', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
	),
	// Each corner its own (2026-11-10, as WP Banner's, the user's choice): a
	// box with the four corners' radii (admin-box.js), set together while
	// linked (as before: one number). This is the top left's, and every
	// corner's while linked; the others are drawn in it (inline_in). No slider
	// (it held the number to 100; the user's choice, 2026-11-10).
	'border_radius'         => array(
		'section'    => 'layout',
		'label'      => __( 'Radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 12,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
		'box'        => array( 'border_radius', 'border_radius_tr', 'border_radius_br', 'border_radius_bl' ),
		'box_link'   => 'border_radius_linked',
	),
	'border_radius_tr'      => array(
		'section'    => 'layout',
		'inline_in'  => 'border_radius',
		'label'      => __( 'Top right radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 12,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
	),
	'border_radius_br'      => array(
		'section'    => 'layout',
		'inline_in'  => 'border_radius',
		'label'      => __( 'Bottom right radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 12,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
	),
	'border_radius_bl'      => array(
		'section'    => 'layout',
		'inline_in'  => 'border_radius',
		'label'      => __( 'Bottom left radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 12,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
	),
	// The corners set together (one number, as before the box; a slider saved
	// before has none: linked).
	'border_radius_linked'  => array(
		'section'   => 'layout',
		'inline_in' => 'border_radius',
		'label'     => __( 'Corners set together', 'wp-swiper' ),
		'type'      => 'checkbox',
		'default'   => true,
	),
	// A frame drawn over the image (follows its corners; with "Contain"
	// the image, not the empty band). Width and color once it is on.
	'image_border'          => array(
		'section' => 'layout',
		'label'   => __( 'Image border', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
	),
	// Each side its own (2026-11-10, as WP Banner's): a box with the four
	// sides' widths, set together while linked. This is the top's, and
	// every side's while linked; the others are drawn in it (inline_in).
	'image_border_width'    => array(
		'section'    => 'layout',
		'label'      => __( 'Width (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 2,
		'min'        => 0,
		'max'        => 50,
		'step'       => 1,
		'box'        => array( 'image_border_width', 'image_border_right', 'image_border_bottom', 'image_border_left' ),
		'box_link'   => 'image_border_linked',
	),
	'image_border_right'    => array(
		'section'    => 'layout',
		'inline_in'  => 'image_border_width',
		'label'      => __( 'Right border width (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 2,
		'min'        => 0,
		'max'        => 50,
		'step'       => 1,
	),
	'image_border_bottom'   => array(
		'section'    => 'layout',
		'inline_in'  => 'image_border_width',
		'label'      => __( 'Bottom border width (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 2,
		'min'        => 0,
		'max'        => 50,
		'step'       => 1,
	),
	'image_border_left'     => array(
		'section'    => 'layout',
		'inline_in'  => 'image_border_width',
		'label'      => __( 'Left border width (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 2,
		'min'        => 0,
		'max'        => 50,
		'step'       => 1,
	),
	'image_border_linked'   => array(
		'section'   => 'layout',
		'inline_in' => 'image_border_width',
		'label'     => __( 'Sides set together', 'wp-swiper' ),
		'type'      => 'checkbox',
		'default'   => true,
	),
	// Its line (2026-11-10, as WP Banner's, the user's choice): one for every
	// screen, left of the color and as wide as the row lets it.
	'image_border_style'    => array(
		'section' => 'layout',
		'group'   => 'image_border',
		'label'   => __( 'Line', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'solid',
		'choices' => array(
			'solid'  => __( 'Solid', 'wp-swiper' ),
			'dashed' => __( 'Dashed', 'wp-swiper' ),
			'dotted' => __( 'Dotted', 'wp-swiper' ),
			'double' => __( 'Double', 'wp-swiper' ),
		),
	),
	'image_border_color'    => array(
		'section' => 'layout',
		'group'   => 'image_border',
		'label'   => __( 'Color', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#ffffff',
	),
	// Image shadow: one for every screen, where the photos stand apart
	// (see shadow() for when it applies). Its offsets, blur and spread
	// in one row, its color (with opacity) under them.
	// A gradient over the photos (WP_Swiper_Art::parse_gradient()), edited as
	// WoodMart's (admin.js): over each photo of a slider or collage (not a
	// video's); one across the whole shape of Art and Text mask (its gaps
	// stay empty). The switch, its colors under it.
	'image_gradient_on'     => array(
		'section' => 'layout',
		'effects' => self::GRADIENT_EFFECTS,
		'label'   => __( 'Gradient', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'A gradient over the photos: over each photo of a slider or collage (not over videos); one across the whole shape of Art and Text mask, the gaps staying empty. See-through colors let the photo show.', 'wp-swiper' ),
	),
	'image_gradient'        => array(
		'section' => 'layout',
		'effects' => self::GRADIENT_EFFECTS,
		'label'   => __( 'Gradient colors', 'wp-swiper' ),
		'type'    => 'gradient',
		'default' => WP_Swiper_Art::GRADIENT_DEFAULT,
		'help'    => __( 'Click the bar to add a color, drag a color along it, pick one to change or delete it.', 'wp-swiper' ),
	),
	// The photo under the pointer zooms a little in its box (its frame and
	// corners stay). Off by default; on for Art, which always had it
	// (merge_hover_zoom(), layouts()).
	'image_hover_zoom'      => array(
		'section' => 'layout',
		'effects' => self::HOVER_ZOOM_EFFECTS,
		'label'   => __( 'Zoom on hover', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'The photo under the pointer zooms in a little. Not on touch screens, not for a background, nor with Zoom the main image.', 'wp-swiper' ),
	),
	'image_shadow'          => array(
		'section' => 'layout',
		'effects' => self::SHADOW_EFFECTS,
		'label'   => __( 'Image shadow', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'A shadow under each photo where they stand apart: several slides in view, Coverflow, Cards, the Creative carousel, Collage and Art (where it follows each shape, with no spread); with Fade, around the photo in view. Not for a background. Room is kept around the photos for it, so they get a little smaller.', 'wp-swiper' ),
	),
	'image_shadow_x'        => array(
		'section' => 'layout',
		'effects' => self::SHADOW_EFFECTS,
		'group'   => 'image_shadow',
		'label'   => __( 'Horizontal (px)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 0,
		'min'     => -100,
		'max'     => 100,
		'step'    => 1,
	),
	'image_shadow_y'        => array(
		'section' => 'layout',
		'effects' => self::SHADOW_EFFECTS,
		'group'   => 'image_shadow',
		'label'   => __( 'Vertical (px)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 8,
		'min'     => -100,
		'max'     => 100,
		'step'    => 1,
	),
	'image_shadow_blur'     => array(
		'section' => 'layout',
		'effects' => self::SHADOW_EFFECTS,
		'group'   => 'image_shadow',
		'label'   => __( 'Blur radius (px)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 20,
		'min'     => 0,
		'max'     => 100,
		'step'    => 1,
	),
	'image_shadow_spread'   => array(
		'section' => 'layout',
		'effects' => self::SHADOW_EFFECTS,
		'group'   => 'image_shadow',
		'label'   => __( 'Spread radius (px)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 0,
		'min'     => -50,
		'max'     => 50,
		'step'    => 1,
	),
	// "#rrggbb" or "rgba(r,g,b,a)" (sanitize_slide_color()).
	'image_shadow_color'    => array(
		'section' => 'layout',
		'effects' => self::SHADOW_EFFECTS,
		'label'   => __( 'Color', 'wp-swiper' ),
		'type'    => 'alpha_color',
		'default' => 'rgba(0,0,0,0.3)',
	),
);
