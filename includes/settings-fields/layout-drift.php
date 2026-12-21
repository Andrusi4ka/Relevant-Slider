<?php
/**
 * Settings schema, part: the Drift effect's own (its Drift block, its Photo
 * size and Image proportions in Size). Photos of different sizes drifting
 * across the block without stopping, the far ones smaller, darker and
 * slower, so that it looks deep. Read inside WP_Swiper_Settings::fields()
 * (through settings-fields.php), so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	// Drift block (its main one).
	'drift_count'     => array(
		'section'    => 'layout',
		'effects'    => array( 'drift' ),
		'label'      => __( 'Photos in view', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 18,
		'min'        => 3,
		'max'        => 40,
		'step'       => 1,
		'range'      => array( 3, 40 ),
		'help'       => __( 'How many photos drift across the block at a time. With more photos than that, the others come in turn.', 'wp-swiper' ),
	),
	// Of a photo of the middle size: the near ones faster, the far ones slower.
	'drift_speed'     => array(
		'section' => 'layout',
		'effects' => array( 'drift' ),
		'label'   => __( 'Speed (px/s)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 30,
		'min'     => 5,
		'max'     => 300,
		'step'    => 5,
		'range'   => array( 5, 120 ),
		'help'    => __( 'Of a photo of the middle size: the near ones go faster, the far ones slower.', 'wp-swiper' ),
	),
	'drift_direction' => array(
		'section' => 'layout',
		'effects' => array( 'drift' ),
		'label'   => __( 'Direction', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'normal',
		'choices' => array(
			'normal'  => __( 'Right to left', 'wp-swiper' ),
			'reverse' => __( 'Left to right', 'wp-swiper' ),
		),
	),
	// 0: all of one size, speed and light; 100: the far ones a third of the near ones.
	'drift_depth'     => array(
		'section' => 'layout',
		'effects' => array( 'drift' ),
		'label'   => __( 'Depth (%)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 60,
		'min'     => 0,
		'max'     => 100,
		'step'    => 5,
		'range'   => array( 0, 100 ),
		'help'    => __( 'How much smaller, darker and slower the far photos are than the near ones. 0: all of them alike.', 'wp-swiper' ),
	),
	'drift_slow'      => array(
		'section' => 'layout',
		'effects' => array( 'drift' ),
		'label'   => __( 'Slow down on hover', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'While the pointer is over a photo, all of them go slower; a touch on a phone does it for two seconds. Not for a background.', 'wp-swiper' ),
	),
	'drift_shuffle'   => array(
		'section' => 'layout',
		'effects' => array( 'drift' ),
		'label'   => __( 'New order on every visit', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'The photos in a new order and new places each time the page opens. Off: always the same.', 'wp-swiper' ),
	),

	// Size block (after Height).
	'drift_size'      => array(
		'section'    => 'layout',
		'effects'    => array( 'drift' ),
		'label'      => __( 'Photo size (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 200,
		'min'        => 40,
		'max'        => 600,
		'step'       => 10,
		'range'      => array( 60, 400 ),
		'help'       => __( 'The width of a photo of the middle size; at most a third of the Height, so that the photos fit.', 'wp-swiper' ),
	),
	'drift_ratio'     => array(
		'section' => 'layout',
		'effects' => array( 'drift' ),
		'label'   => __( 'Image proportions', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'original',
		// Its own list (not Lanes'): one effect's change leaves the other be.
		'choices' => array(
			'original' => __( 'Original', 'wp-swiper' ),
			'1-1'      => '1:1',
			'4-3'      => '4:3',
			'3-2'      => '3:2',
			'16-9'     => '16:9',
			'3-4'      => '3:4',
			'9-16'     => '9:16',
		),
		'help'    => __( 'Width to height of every photo, cropped to fit. Original: each photo as its own proportions make it.', 'wp-swiper' ),
	),
);
