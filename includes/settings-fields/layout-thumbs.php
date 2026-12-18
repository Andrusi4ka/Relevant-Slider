<?php
/**
 * Settings schema, part: the Thumbnails effect's strip (place, size,
 * proportions, corners, border, opacity).
 * Read inside WP_Swiper_Settings::fields() (through settings-fields.php),
 * so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	// Thumbnails effect: the strip of small images that picks the slide, on
	// a page of its own ("panel"); still Layout values, kept per effect.
	// Per device: tablet and mobile may stay empty (inherit), as the numbers do.
	// Its blocks (Placement, Size, Look): blocks().
	'thumbs_position'       => array(
		'section'    => 'layout',
		'panel'      => 'thumbs',
		'effects'    => array( 'thumbs' ),
		'label'      => __( 'Thumbnails position', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'default'    => 'bottom',
		'choices'    => array(
			'bottom' => __( 'Below the slider', 'wp-swiper' ),
			'top'    => __( 'Above the slider', 'wp-swiper' ),
			'left'   => __( 'Left of the slider', 'wp-swiper' ),
			'right'  => __( 'Right of the slider', 'wp-swiper' ),
		),
		'help'       => __( 'Left or right: a column as tall as the slider; its width follows from the thumbnail size.', 'wp-swiper' ),
	),
	'thumbs_align'          => array(
		'section' => 'layout',
		'panel'   => 'thumbs',
		'effects' => array( 'thumbs' ),
		'label'   => __( 'Thumbnails alignment', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'center',
		'choices' => array(
			'center' => __( 'Center', 'wp-swiper' ),
			'start'  => __( 'Start (left; top in a column)', 'wp-swiper' ),
		),
		'help'    => __( 'Where the thumbnails sit while there are too few to fill the strip.', 'wp-swiper' ),
	),
	'thumbs_spacing'        => array(
		'section'    => 'layout',
		'panel'      => 'thumbs',
		'effects'    => array( 'thumbs' ),
		'label'      => __( 'Gap to the slider (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 10,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
		'range'      => array( 0, 100 ),
	),
	'thumbs_per_view'       => array(
		'section'         => 'layout',
		'panel'           => 'thumbs',
		'effects'         => array( 'thumbs' ),
		'label'           => __( 'Thumbnails per view', 'wp-swiper' ),
		'type'            => 'number',
		'responsive'      => true,
		'default'         => 6,
		'min'             => 2,
		'max'             => 20,
		'step'            => 1,
		'help'            => __( 'Sets the thumbnail size: this many fill the strip. With more slides the strip scrolls.', 'wp-swiper' ),
	),
	// Per device; empty (desktop too) or 0 = from Thumbnails per view and the
	// proportions. Set, it replaces Thumbnails per view on that device.
	'thumbs_height'         => array(
		'section'     => 'layout',
		'panel'       => 'thumbs',
		'effects'     => array( 'thumbs' ),
		'label'       => __( 'Thumbnail height (px)', 'wp-swiper' ),
		'type'        => 'number',
		'responsive'  => true,
		'empty'       => true,
		'default'     => '',
		'min'         => 0,
		'max'         => 600,
		'step'        => 1,
		'placeholder' => __( 'Auto', 'wp-swiper' ),
		'help'        => __( 'Auto (empty or 0): the size comes from Thumbnails per view and the proportions. Set: thumbnails this tall, frame included; their width follows from the proportions and as many show as fit, the rest scroll.', 'wp-swiper' ),
	),
	'thumbs_gap'            => array(
		'section'    => 'layout',
		'panel'      => 'thumbs',
		'effects'    => array( 'thumbs' ),
		'label'      => __( 'Space between thumbnails (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 10,
		'min'        => 0,
		'max'        => 100,
		'step'       => 1,
	),
	// Per device, like the position.
	'thumbs_ratio'          => array(
		'section'    => 'layout',
		'panel'      => 'thumbs',
		'effects'    => array( 'thumbs' ),
		'label'      => __( 'Thumbnail proportions', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'default'    => '4-3',
		'choices'    => array(
			'1-1'  => __( 'Square (1:1)', 'wp-swiper' ),
			'4-3'  => '4:3',
			'3-2'  => '3:2',
			'16-9' => '16:9',
			// Its two numbers: the fields below.
			'custom' => __( 'Custom', 'wp-swiper' ),
		),
		'help'       => __( 'The images are cropped or shown whole per “Image fit”.', 'wp-swiper' ),
	),
	// Shown while a device has "Custom": width x height in one field ("4x3",
	// see normalize_ratio()); per device too (those with "Custom" use theirs).
	'thumbs_ratio_custom'   => array(
		'section'     => 'layout',
		'panel'       => 'thumbs',
		'effects'     => array( 'thumbs' ),
		'label'       => __( 'Custom proportions', 'wp-swiper' ),
		'type'        => 'ratio',
		'responsive'  => true,
		'default'     => '4x3',
		'placeholder' => '4x3',
		'help'        => __( 'Width x height, for example 4x3 or 2.35x1.', 'wp-swiper' ),
	),
	// Rounded corners of the thumbnails, as the slides': the radius once it is
	// on; off, none on any screen (apply_rounded()). A slider saved before
	// with a radius keeps it on (merge_thumbs_switches(), get()).
	'thumbs_rounded'        => array(
		'section' => 'layout',
		'panel'   => 'thumbs',
		'effects' => array( 'thumbs' ),
		'label'   => __( 'Rounded corners', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
	),
	// Also that of the thumbnails in the lightbox, unless it has its own.
	// Each corner its own (2026-11-10, the user's choice, as the slides'
	// Radius): a box (admin-box.js), linked by default; this is the top
	// left's, and every corner's while linked. No slider (as the slides').
	'thumbs_radius'         => array(
		'section'    => 'layout',
		'panel'      => 'thumbs',
		'effects'    => array( 'thumbs' ),
		'label'      => __( 'Radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 6,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
		'box'        => array( 'thumbs_radius', 'thumbs_radius_tr', 'thumbs_radius_br', 'thumbs_radius_bl' ),
		'box_link'   => 'thumbs_radius_linked',
	),
	'thumbs_radius_tr'      => array(
		'section'    => 'layout',
		'panel'      => 'thumbs',
		'effects'    => array( 'thumbs' ),
		'inline_in'  => 'thumbs_radius',
		'label'      => __( 'Top right radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 6,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
	),
	'thumbs_radius_br'      => array(
		'section'    => 'layout',
		'panel'      => 'thumbs',
		'effects'    => array( 'thumbs' ),
		'inline_in'  => 'thumbs_radius',
		'label'      => __( 'Bottom right radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 6,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
	),
	'thumbs_radius_bl'      => array(
		'section'    => 'layout',
		'panel'      => 'thumbs',
		'effects'    => array( 'thumbs' ),
		'inline_in'  => 'thumbs_radius',
		'label'      => __( 'Bottom left radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 6,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
	),
	'thumbs_radius_linked'  => array(
		'section'   => 'layout',
		'panel'     => 'thumbs',
		'effects'   => array( 'thumbs' ),
		'inline_in' => 'thumbs_radius',
		'label'     => __( 'Corners set together', 'wp-swiper' ),
		'type'      => 'checkbox',
		'default'   => true,
	),
	// The frame, as Image border: its width and two colors once it is on;
	// off, none (apply_rounded()). On by default, as the thumbnails always
	// had one; a slider saved with a width of 0 has it off.
	'thumbs_border'         => array(
		'section' => 'layout',
		'panel'   => 'thumbs',
		'effects' => array( 'thumbs' ),
		'label'   => __( 'Frame', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
	),
	// One row: the frame's width and its two colors.
	'thumbs_border_width'   => array(
		'section' => 'layout',
		'panel'   => 'thumbs',
		'effects' => array( 'thumbs' ),
		'group'   => 'thumbs_border',
		'label'   => __( 'Width (px)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 1,
		'min'     => 1,
		'max'     => 20,
		'step'    => 1,
	),
	'thumbs_border_color'   => array(
		'section' => 'layout',
		'panel'   => 'thumbs',
		'effects' => array( 'thumbs' ),
		'group'   => 'thumbs_border',
		'label'   => __( 'Color', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#dddddd',
	),
	'thumbs_active_color'   => array(
		'section' => 'layout',
		'panel'   => 'thumbs',
		'effects' => array( 'thumbs' ),
		'group'   => 'thumbs_border',
		'label'   => __( 'Active color', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#333333',
	),
	'thumbs_opacity'        => array(
		'section' => 'layout',
		'panel'   => 'thumbs',
		'effects' => array( 'thumbs' ),
		'label'   => __( 'Inactive thumbnail opacity (%)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 60,
		'min'     => 10,
		'max'     => 100,
		'step'    => 5,
		'range'   => array( 10, 100 ),
	),
);
