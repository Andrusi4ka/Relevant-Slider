<?php
/**
 * Art's settings, part: the Text mask effect.
 * Read inside WP_Swiper_Art::fields() (through art-fields.php, which sets
 * $wp_swiper_art and $wp_swiper_art_text), so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	/*
	 * Text mask: a word whose letters are windows onto the photo, each with a
	 * strip under it (art.js text()). As wide as the column (Height as a
	 * grid's); the letters as large as fit, no taller than Letter height.
	 */
	'text_mask_title'    => array(
		'section'   => 'layout',
		'effects'   => array( self::TEXT_EFFECT ),
		'label'     => __( 'Word', 'wp-swiper' ),
		'type'      => 'line',
		'default'   => 'TEXT',
		'maxlength' => self::TEXT_MAX,
		'help'      => __( 'Each letter is a window onto the photo, with a strip under it. Spaces leave a wider gap.', 'wp-swiper' ),
	),
	// One photo through all the letters (the word a stencil over it), or a
	// photo in each, in the slides' order (or the order set by dragging in
	// the preview, per device), repeated when there are fewer.
	'text_mask_photos'   => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Photos', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'one',
		'choices' => array(
			'one'  => __( 'One photo through all letters', 'wp-swiper' ),
			'each' => __( 'A photo in each letter', 'wp-swiper' ),
		),
		'help'    => __( 'A photo in each letter: in the slides\' order, repeated when there are fewer; drag a photo onto another letter in the preview to swap them.', 'wp-swiper' ),
	),
	// Where the word is, as its icon shows (until 3.5 named after where the
	// strips go; the values stay): Top (down) — the word across on top, the
	// strips under its letters; Bottom (up) — at the bottom, the strips going
	// up; Left (right) / Right (left) — the letters one under another,
	// upright, at that side, the strips going out to the other. Without
	// strips the word is at that side too; Letter alignment (below) places
	// its letters against one another.
	// Shown as icons, assets/images/text-mask/{value}.svg (as Art's Style),
	// first in the block.
	'text_mask_direction' => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Text position', 'wp-swiper' ),
		'tiles'   => 'text-mask',
		'type'    => 'select',
		'default' => 'down',
		'choices' => array(
			'down'  => __( 'Top', 'wp-swiper' ),
			'up'    => __( 'Bottom', 'wp-swiper' ),
			'right' => __( 'Left', 'wp-swiper' ),
			'left'  => __( 'Right', 'wp-swiper' ),
		),
		'help'    => __( 'Where the word is. Top or Bottom: across, the strips going down or up from it. Left or Right: the letters one under another (read from the top), the strips going out to the other side.', 'wp-swiper' ),
	),
	// The letters against one another across the word (art.js textLayout()),
	// per device, with strips or without (each strip starts where its letter
	// ends): Top / Bottom — their tops, middles or the baseline (as always);
	// Left / Right — their left edges, middle line or right edges, in a
	// column as wide as the widest letter (Auto: the edge the word stands at).
	'text_mask_align_v'   => array(
		'section'    => 'layout',
		'effects'    => array( self::TEXT_EFFECT ),
		'label'      => __( 'Letter alignment', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'default'    => 'bottom',
		'choices'    => array(
			'top'    => __( 'Top', 'wp-swiper' ),
			'center' => __( 'Center', 'wp-swiper' ),
			'bottom' => __( 'Bottom (baseline)', 'wp-swiper' ),
		),
		'help'       => __( 'The letters against one another: their tops, middles or bottoms on one line.', 'wp-swiper' ),
	),
	'text_mask_align_h'   => array(
		'section'    => 'layout',
		'effects'    => array( self::TEXT_EFFECT ),
		'label'      => __( 'Letter alignment', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'default'    => 'auto',
		'choices'    => array(
			'auto'   => __( 'As Text position', 'wp-swiper' ),
			'left'   => __( 'Left', 'wp-swiper' ),
			'center' => __( 'Center', 'wp-swiper' ),
			'right'  => __( 'Right', 'wp-swiper' ),
		),
		'help'       => __( 'The letters one under another: their left edges, middles or right edges on one line. As Text position: the edge the word stands at.', 'wp-swiper' ),
	),
	// The theme's heading font (a heading's, as the page has it), or a plain one.
	'text_mask_font'     => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Font', 'wp-swiper' ),
		'type'    => 'select',
		'group'   => 'text_mask_font',
		'default' => 'heading',
		'choices' => array(
			'heading' => __( 'The theme\'s headings', 'wp-swiper' ),
			'serif'   => __( 'Serif', 'wp-swiper' ),
			'sans'    => __( 'Sans-serif', 'wp-swiper' ),
			'name'    => __( 'By name', 'wp-swiper' ),
		),
	),
	'text_mask_weight'   => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Weight', 'wp-swiper' ),
		'type'    => 'select',
		'group'   => 'text_mask_font',
		'default' => '700',
		'choices' => array(
			'400' => __( 'Normal', 'wp-swiper' ),
			'700' => __( 'Bold', 'wp-swiper' ),
			'900' => __( 'Black', 'wp-swiper' ),
		),
		'help'    => __( 'Bold letters make wider windows: thin ones show little of the photo.', 'wp-swiper' ),
	),
	// Font "By name": a font the site already loads (nothing is fetched for
	// it), typed or picked from those the theme and WordPress name
	// (WP_Swiper_Fonts::suggestions()).
	'text_mask_font_name' => array(
		'section'     => 'layout',
		'effects'     => array( self::TEXT_EFFECT ),
		'label'       => __( 'Font name', 'wp-swiper' ),
		'type'        => 'font',
		'default'     => '',
		'placeholder' => 'Playfair Display',
		'help'        => __( 'A font the site already loads (the theme\'s are in the list), or any on every computer. One the page does not load shows in a plain font instead: nothing is fetched for it. Another font: have the theme load it first (WoodMart: Theme settings > Typography > Advanced typography, a rule with that font; Local Google fonts keeps it on your server). It is then in the list.', 'wp-swiper' ),
	),
	// The letters' height at most (% of the Height); narrower columns make them smaller.
	'text_mask_size'     => array(
		'section'    => 'layout',
		'effects'    => array( self::TEXT_EFFECT ),
		'label'      => __( 'Letter size', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'unit'       => 'text_mask_size_unit',
		'default'    => 30,
		'min'        => 10,
		'max'        => 70,
		'step'       => 1,
		'help'       => __( 'Auto: the word as wide as it can be (the letters at most 70% of the Height). %: of the Height, the letters no taller than this. With strips right or left there is no Letter size: the word fills the Height.', 'wp-swiper' ),
	),
	// Auto: no Letter size of its own, the letters as large as fill the width.
	'text_mask_size_unit' => array(
		'section'    => 'layout',
		'effects'    => array( self::TEXT_EFFECT ),
		'label'      => __( 'Letter size unit', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'inline_in'  => 'text_mask_size',
		'default'    => 'auto',
		'choices'    => array(
			'auto' => __( 'Auto', 'wp-swiper' ),
			'%'    => '%',
		),
	),
	// Each letter stretched along the word (up to twice its width), to fill its
	// strip (or the word the width): its height as Letter size has it.
	'text_mask_stretch'  => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Stretch letters', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'Each letter wider (up to twice), to fill its strip, or with strips as the letter the word the width; their height stays. Good with narrow fonts; it changes the font\'s look.', 'wp-swiper' ),
	),
	'text_mask_gap'      => array(
		'section'    => 'layout',
		'effects'    => array( self::TEXT_EFFECT ),
		'label'      => __( 'Gap (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 12,
		'min'        => 0,
		'max'        => 60,
		'step'       => 1,
		'range'      => array( 0, 60 ),
	),
	// Strips on or off (on by default, as they always were). Off: the letters
	// alone, Letter size Auto as large as the block (not TEXT_AUTO), Gap
	// between them as a word's, at their Text position, in the middle along
	// the word;
	// the strips' own settings hidden (admin.js), kept for when they are on.
	'text_mask_strips_on' => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Strips', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'Off: the letters alone, as large as the block allows, at their Text position.', 'wp-swiper' ),
	),
	// The strips all as wide (a column per letter, Gap between them, each
	// letter in the middle of its own), or each as its letter.
	'text_mask_strip_width' => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Strip width', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'same',
		'choices' => array(
			'same'   => __( 'Same for all', 'wp-swiper' ),
			'letter' => __( 'As the letter', 'wp-swiper' ),
		),
		'help'    => __( 'Same for all: the strips as wide as each other, Gap apart, each letter in the middle of its strip (the widest letter sets the size). As the letter: each strip as wide as its letter, the letters and their strips Gap apart.', 'wp-swiper' ),
	),
	// How long each letter's strip is, between Shortest and Longest (% of the
	// height under the letters).
	'text_mask_strips'   => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Lengths', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'random',
		'choices' => array(
			'random' => __( 'Different lengths', 'wp-swiper' ),
			'equal'  => __( 'All the same', 'wp-swiper' ),
			'middle' => __( 'Longer in the middle', 'wp-swiper' ),
			'sides'  => __( 'Longer at the sides', 'wp-swiper' ),
		),
	),
	// How far the strips go into their letters: a share of each letter's
	// depth (down: its height; right / left: its width), one for every screen
	// (the same look at any size). 0: the letters whole (STRIP_JOIN only).
	'text_mask_join'     => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Strips into letters (%)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 0,
		'min'     => 0,
		'max'     => 30,
		'step'    => 1,
		'range'   => array( 0, 30 ),
		'help'    => __( 'How far each strip goes into its letter, of the letter\'s size: the letter\'s end merges into the strip. 0: the letters whole.', 'wp-swiper' ),
	),
	'text_mask_strip_min' => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Shortest (%)', 'wp-swiper' ),
		'type'    => 'number',
		'group'   => 'text_mask_strip',
		'default' => 40,
		'min'     => 0,
		'max'     => 100,
		'step'    => 1,
	),
	'text_mask_strip_max' => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Longest (%)', 'wp-swiper' ),
		'type'    => 'number',
		'group'   => 'text_mask_strip',
		'default' => 100,
		'min'     => 0,
		'max'     => 100,
		'step'    => 1,
		'help'    => __( 'Of the height under the letters. All the same: Longest.', 'wp-swiper' ),
	),
	// The strips' corners (in Look, as a slider's Rounded corners): the switch, the
	// radius per device under it (no larger than half a strip's width, nor
	// than its length), and which end (Corners).
	'text_mask_rounded'  => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Rounded corners', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
	),
	'text_mask_radius'   => array(
		'section'    => 'layout',
		'effects'    => array( self::TEXT_EFFECT ),
		'label'      => __( 'Radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 12,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
		'range'      => array( 0, 100 ),
		'help'       => __( 'At most half the strip\'s width: a larger one rounds its end in a half circle.', 'wp-swiper' ),
	),
	'text_mask_corners'  => array(
		'section' => 'layout',
		'effects' => array( self::TEXT_EFFECT ),
		'label'   => __( 'Corners', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'end',
		'choices' => array(
			'end'  => __( 'At the strip\'s end', 'wp-swiper' ),
			'both' => __( 'At both ends', 'wp-swiper' ),
		),
		'help'    => __( 'At both ends: by the letter too (where the strip is wider than the letter\'s foot).', 'wp-swiper' ),
	),
);
