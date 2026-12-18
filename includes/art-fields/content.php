<?php
/**
 * Art's settings, part: Content in a window, the middle, captions and how
 * the photos change.
 * Read inside WP_Swiper_Art::fields() (through art-fields.php, which sets
 * $wp_swiper_art and $wp_swiper_art_text), so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	// Ring, the grids (Grid shapes too), SVG shape: a window with an
	// image over text instead of a photo (art.js fill()), which stays there
	// while the photos change, as the Collage's Content in a place
	// (WP_Swiper_Render::content_box()). Its window per device (in their
	// order: the middle one, or the drawing's main one, first), or dragged
	// onto another window in the preview. Not as a background. Until 3.4 the
	// "+ text" Styles had theirs in the middle (art_center_*,
	// merge_art_center()).
	'art_content'        => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'label'   => __( 'Content in a window', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'An image and/or text in one window instead of a photo; it stays there while the photos change.', 'wp-swiper' ),
	),
	'art_content_window' => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'label'      => __( 'Window', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 1,
		'min'        => 1,
		'max'        => 100,
		'step'       => 1,
		'help'       => __( 'Which window has it: 1 is the one in the middle (Grid shapes: the first shape; SVG shape: the drawing\'s main one), then the others in order. Or drag it onto a window in the preview.', 'wp-swiper' ),
	),
	'art_content_image'  => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'label'   => __( 'Image', 'wp-swiper' ),
		'type'    => 'image',
		'default' => 0,
	),
	'art_content_image_size' => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'label'      => __( 'Image size (%)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 50,
		'min'        => 10,
		'max'        => 100,
		'step'       => 5,
		'range'      => array( 10, 100 ),
		'help'       => __( 'Of the width inside the window\'s box; the image keeps its proportions. With text under it: at most half the height.', 'wp-swiper' ),
	),
	'art_content_text'   => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'label'   => __( 'Text', 'wp-swiper' ),
		'type'    => 'editor',
		'default' => '',
		'help'    => __( 'Shortcodes work here too: a form, a theme\'s HTML block with buttons… With one, nothing is cut: the window scrolls where it is too tall.', 'wp-swiper' ),
	),
	'art_content_font_size' => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		// In one row with Padding; Vertical alignment with Background (admin-controls.css).
		'group'      => 'art_content_text',
		'label'      => __( 'Font size (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 18,
		'min'        => 8,
		'max'        => 120,
		'step'       => 1,
		'help'       => __( 'Text that does not fit in the window\'s box is cut at a word, with "…". A round window keeps it in the square inside it; another shape cuts it off at its edge: keep a Padding.', 'wp-swiper' ),
	),
	'art_content_padding' => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'group'      => 'art_content_text',
		'label'      => __( 'Padding (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 16,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
		'help'       => __( 'Between the window\'s box and the image and text.', 'wp-swiper' ),
	),
	'art_content_valign' => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'group'   => 'art_content_look',
		'label'   => __( 'Vertical alignment', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'center',
		'choices' => array(
			'top'    => __( 'Top', 'wp-swiper' ),
			'center' => __( 'Center', 'wp-swiper' ),
			'bottom' => __( 'Bottom', 'wp-swiper' ),
		),
	),
	'art_content_bg'     => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'group'   => 'art_content_look',
		'label'   => __( 'Background', 'wp-swiper' ),
		'type'    => 'alpha_color',
		'default' => 'rgba(0,0,0,0)',
		'help'    => __( 'The window\'s color under the image and text, along its shape; at Opacity 0 (as by default) there is none.', 'wp-swiper' ),
	),
	// Ring: what sits in the opening at the bottom (art.js places it in
	// the free space there, a gap from the photos): an image over text from
	// the editor (with links), either or both, as Content in a window. Until
	// then one or the other (art_opening_content, merge_opening_content()).
	'art_opening_image'  => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring' ),
		'label'   => __( 'Image in the opening', 'wp-swiper' ),
		'type'    => 'image',
		'default' => 0,
	),
	'art_opening_image_size' => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring' ),
		'label'      => __( 'Image size (%)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 100,
		'min'        => 10,
		'max'        => 100,
		'step'       => 5,
		'range'      => array( 10, 100 ),
		'help'       => __( 'Of the free space in the opening; the image keeps its proportions. With text under it: at most half the height.', 'wp-swiper' ),
	),
	'art_opening_text'   => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring' ),
		'label'   => __( 'Text in the opening', 'wp-swiper' ),
		'type'    => 'editor',
		'default' => '',
	),
	'art_opening_font_size' => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring' ),
		'label'      => __( 'Font size (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 16,
		'min'        => 8,
		'max'        => 120,
		'step'       => 1,
	),
	'art_opening_gap'    => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring' ),
		'label'      => __( 'Gap from the photos (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 12,
		'min'        => 0,
		'max'        => 200,
		'step'       => 1,
	),
	// As a background, the Styles of their own proportions (a ring, an SVG
	// shape; a grid stretches to the block): the whole shape in the block
	// (Contain) or the block filled, the rest cut off (Cover), and where it
	// sits, per device (the block's proportions differ). Shown while Use as
	// background is on (admin.js).
	'art_bg_size'        => array(
		'section'    => 'advanced',
		'panel'      => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'shape' ),
		'label'      => __( 'Background size', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'default'    => 'contain',
		'choices'    => array(
			'contain' => __( 'Contain', 'wp-swiper' ),
			'cover'   => __( 'Cover', 'wp-swiper' ),
		),
		'help'       => __( 'Contain: the whole shape, as large as fits in the block. Cover: it fills the block, what does not fit cut off at its edges.', 'wp-swiper' ),
	),
	'art_bg_position'    => array(
		'section'    => 'advanced',
		'panel'      => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'shape' ),
		'label'      => __( 'Background position', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'default'    => 'center center',
		'choices'    => array(
			'left top'      => __( 'Left top', 'wp-swiper' ),
			'left center'   => __( 'Left center', 'wp-swiper' ),
			'left bottom'   => __( 'Left bottom', 'wp-swiper' ),
			'right top'     => __( 'Right top', 'wp-swiper' ),
			'right center'  => __( 'Right center', 'wp-swiper' ),
			'right bottom'  => __( 'Right bottom', 'wp-swiper' ),
			'center top'    => __( 'Center top', 'wp-swiper' ),
			'center center' => __( 'Center center', 'wp-swiper' ),
			'center bottom' => __( 'Center bottom', 'wp-swiper' ),
		),
		'help'       => __( 'Contain: where the shape sits in the block. Cover: which part of it stays in view.', 'wp-swiper' ),
	),
	// Captions on the middle photo only (the Caption page): the ring's
	// photos without, the middle one's showing as it changes.
	'art_caption_middle' => array(
		'section' => 'caption',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ),
		'label'   => __( 'Only on the middle photo', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'Art: the photos around it show none.', 'wp-swiper' ),
	),
	// Photo swapping, as the Collage's: with more photos than pieces, the
	// ones not shown fade in now and then (art.js). On the Controls page,
	// with the other settings of how it moves.
	'art_swap'           => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'effects' => $wp_swiper_art_text,
		'label'   => __( 'Swap in the other photos', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'Every so often a photo fades to another one (What changes). The shape does not change.', 'wp-swiper' ),
	),
	// Which piece gets a new photo: one at random (with more photos than
	// pieces: those not shown), or the middle one, in turn through all
	// the photos (the ring stays as it is).
	'art_swap_target'    => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring', 'grid-circle', 'grid-square' ),
		'label'   => __( 'What changes', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'any',
		'choices' => array(
			'any'    => __( 'Any piece at random', 'wp-swiper' ),
			'middle' => __( 'The middle photo', 'wp-swiper' ),
		),
		'help'    => __( 'Any piece at random: only with more photos than pieces, those not shown come in. The middle photo: it goes through all the photos in turn, the ring stays as it is.', 'wp-swiper' ),
	),
	// SVG shape: which window gets a new photo — one at random (with more
	// photos than windows: those not shown), the windows in turn, or all
	// of them at once, each taking the next one's photo (as a slider).
	'art_shape_target'   => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'effects' => $wp_swiper_art_text,
		'styles'  => array( 'grid-shapes', 'shape', 'text' ),
		'label'   => __( 'What changes', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'any',
		'choices' => array(
			'any'     => __( 'One window at random', 'wp-swiper' ),
			'turn'    => __( 'The windows in turn', 'wp-swiper' ),
			'advance' => __( 'All windows at once', 'wp-swiper' ),
			'one'     => __( 'One photo through all windows', 'wp-swiper' ),
		),
		'help'    => __( 'One window at random, or in turn (the main one, then the next): only with more photos than windows, those not shown come in. All windows at once: as a slider, each takes the photo of the next one, the main one the next photo. One photo through all windows: the shape is a stencil over one photo, its caption in the middle of the shape; the next photo comes into all windows at once (with Photo swapping on).', 'wp-swiper' ),
	),
	// SVG shape, the windows all changing at once (one photo through all,
	// or all at once): together, or one after another — at random, from
	// the left, from the top, along the diagonal or from the middle out —
	// over the Fade speed; on the first show too (art.js).
	'art_shape_appear'   => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'effects' => $wp_swiper_art_text,
		'styles'  => array( 'grid-shapes', 'shape', 'text' ),
		'label'   => __( 'Appearance', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'all',
		'choices' => array(
			'all'      => __( 'All together', 'wp-swiper' ),
			'random'   => __( 'At random', 'wp-swiper' ),
			'ltr'      => __( 'Left to right', 'wp-swiper' ),
			'ttb'      => __( 'Top to bottom', 'wp-swiper' ),
			'diagonal' => __( 'Diagonally', 'wp-swiper' ),
			'center'   => __( 'From the middle out', 'wp-swiper' ),
		),
		'help'    => __( 'The order the windows show a new photo in, one after another over the Fade speed; also when the shape first shows. With One photo through all windows or All windows at once.', 'wp-swiper' ),
	),
	'art_swap_delay'     => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'effects' => $wp_swiper_art_text,
		'label'   => __( 'A new photo every (ms)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 3000,
		'min'     => 1000,
		'max'     => 30000,
		'step'    => 500,
		'range'   => array( 1000, 10000 ),
	),
	'art_swap_speed'     => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'effects' => $wp_swiper_art_text,
		'label'   => __( 'Fade (ms)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 800,
		'min'     => 100,
		'max'     => 3000,
		'step'    => 50,
		'range'   => array( 100, 2000 ),
	),
	'art_pause'          => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'effects' => $wp_swiper_art_text,
		'label'   => __( 'Pause on hover', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
	),
);
