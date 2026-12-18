<?php
/**
 * Art's settings, part: Style, order, shapes, sizes, Gap, corners, border.
 * Read inside WP_Swiper_Art::fields() (through art-fields.php, which sets
 * $wp_swiper_art and $wp_swiper_art_text), so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'art_style'          => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'label'   => __( 'Style', 'wp-swiper' ),
		'type'    => 'select',
		// Shown as icons, assets/images/art/{style}.svg (as the Collage's Style).
		'tiles'   => 'art',
		'default' => 'ring',
		'choices' => self::styles(),
		// Greyed tiles after them (admin's tiles()), not choices.
		'soon'    => self::soon(),
		'help'    => __( 'The shape the photos make. The slides fill it in their order (they repeat when there are fewer).', 'wp-swiper' ),
	),
	// Which photo is in which piece, per device: the photos' IDs, the first
	// in the first piece ('' on desktop: the slides' order; on tablet and
	// mobile: the larger screen's). Set by dragging a photo onto another
	// piece in the preview (preview-art.js); no field to show.
	'art_order'          => array(
		'section'       => 'layout',
		'effects'       => $wp_swiper_art,
		'label'         => __( 'Order', 'wp-swiper' ),
		'type'          => 'order',
		'responsive'    => true,
		'inline_in'     => 'art_style',
		'inline_hidden' => true,
		'default'       => '',
	),
	// SVG shape: the file's shapes (WP_Swiper_Svg_Shape: their geometry
	// only, read when the slider is saved or the preview updated).
	'art_shape'          => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'shape' ),
		'label'      => __( 'Shape (SVG file)', 'wp-swiper' ),
		'type'       => 'svg_shape',
		// A file of its own on tablet and mobile, else the larger screen's.
		'responsive' => true,
		'default'    => '',
		'help'       => __( 'Each object of the drawing is a window for a photo: the current photo in the main one, the next ones in the others. Tablet and mobile can have a file of their own (empty: the larger screen’s). The main window is the object or layer named "main" in the drawing, else the largest; then those named 2, 3..., then the larger ones. Objects without a fill, hidden ones and text are left out; the later ones lie on top, as in the drawing.', 'wp-swiper' ),
	),
	// SVG shape: the empty space around the shapes in the file kept, or
	// left out (by default: the slider as large as the shapes).
	'art_shape_margins'  => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'shape' ),
		'label'   => __( 'Keep the file\'s empty margins', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'Off: the slider is as large as its shapes. On: the whole drawing, with the space around them.', 'wp-swiper' ),
	),
	// Grid shapes: which cell is in which shape, and the shapes' own corners
	// (WP_Swiper_Art::parse_cells()), one layout for every device. Drawn in
	// the preview (preview-art.js); no field to show.
	'art_cells'          => array(
		'section'       => 'layout',
		'effects'       => $wp_swiper_art,
		'styles'        => array( 'grid-shapes' ),
		'label'         => __( 'Shapes', 'wp-swiper' ),
		'type'          => 'cells',
		'inline_in'     => 'art_style',
		'inline_hidden' => true,
		'default'       => '',
	),
	// Grid shapes: its columns and rows, one for every device (it stretches
	// to the column and the Height).
	'art_cells_columns'  => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'grid-shapes' ),
		'group'   => 'art_cells',
		'label'   => __( 'Columns', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 4,
		'min'     => 2,
		'max'     => 12,
		'step'    => 1,
	),
	'art_cells_rows'     => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'grid-shapes' ),
		'group'   => 'art_cells',
		'label'   => __( 'Rows', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 4,
		'min'     => 2,
		'max'     => 12,
		'step'    => 1,
		'help'    => __( 'The grid the shapes are drawn on. In the preview: drag across cells to join them into one shape, click a shape for its corners. It stretches to the column and the Height.', 'wp-swiper' ),
	),
	// Height for every Style, as a slider's: its number and unit per device
	// (tablet and mobile empty: the larger screen's). A ring is as wide as
	// it is tall, an SVG shape as its drawing; a grid as wide as the column.
	// Until 3.1 the rings' Size (their width) and the grids' Height (px or
	// square photos), merge_art_height().
	'art_height'         => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art_text,
		'label'      => __( 'Height', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'unit'       => 'art_height_unit',
		'default'    => 560,
		'min'        => 1,
		'max'        => 2000,
		'step'       => 1,
		'help'       => __( 'px: its height (a ring as wide, an SVG shape as its drawing, never wider than the column; a grid as wide as the column). vh: of the screen\'s height. %: of the parent block\'s height. Auto: fills the free height of the parent column; where there is none, a ring or shape as wide as the column, a grid 500px.', 'wp-swiper' ),
	),
	'art_height_unit'    => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art_text,
		'label'      => __( 'Height unit', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'inline_in'  => 'art_height',
		'default'    => 'px',
		'choices'    => array(
			'px'   => 'px',
			'vh'   => 'vh',
			'%'    => '%',
			'auto' => __( 'Auto', 'wp-swiper' ),
		),
	),
	// Where the shape sits in its column, per device, when it is narrower.
	'art_align'          => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'shape' ),
		'label'      => __( 'Alignment', 'wp-swiper' ),
		'type'       => 'select',
		'responsive' => true,
		'default'    => 'center',
		'choices'    => array(
			'left'   => __( 'Left', 'wp-swiper' ),
			'center' => __( 'Center', 'wp-swiper' ),
			'right'  => __( 'Right', 'wp-swiper' ),
		),
		'help'       => __( 'Where it sits in its column when it is narrower than the column.', 'wp-swiper' ),
	),
	'art_ring_count'     => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring' ),
		'label'      => __( 'Photos around', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 7,
		'min'        => 3,
		'max'        => 16,
		'step'       => 1,
		'help'       => __( 'The pieces of the ring. Ring: one more photo is in the middle.', 'wp-swiper' ),
	),
	// Grid + circle, as the Collage's Grid: the photos in the grid (the
	// circle's one more) and its columns per device, as many rows as they
	// make (the last one's photos in the middle); as wide as the column.
	'art_grid_count'     => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'grid-circle', 'grid-square' ),
		'label'      => __( 'Photos in the grid', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 9,
		'min'        => 2,
		'max'        => 36,
		'step'       => 1,
		'help'       => __( 'One more is in the circle. A photo the circle covers waits to be swapped in.', 'wp-swiper' ),
	),
	'art_grid_columns'   => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'grid-circle', 'grid-square' ),
		'label'      => __( 'Columns', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 3,
		'min'        => 2,
		'max'        => 6,
		'step'       => 1,
		'help'       => __( 'As many rows as the photos make; the last one\'s photos in the middle.', 'wp-swiper' ),
	),
	// Ring: the middle circle's size in percent of the whole, per device
	// ('' on tablet and mobile: the larger screen's). Set by dragging its
	// edge in the preview (preview-art.js); no field to show.
	'art_ring_center'    => array(
		'section'       => 'layout',
		'effects'       => $wp_swiper_art,
		'styles'        => array( 'ring', 'grid-circle', 'grid-square' ),
		'label'         => __( 'Middle circle (%)', 'wp-swiper' ),
		'type'          => 'float',
		'responsive'    => true,
		'inline_in'     => 'art_style',
		'inline_hidden' => true,
		'default'       => 46,
		'min'           => 20,
		'max'           => 75,
		'step'          => 0.1,
	),
	// Ring: a gap at the bottom of the ring, for an image or text (In the
	// opening), a block of its own: the switch, then its size and content.
	// Off (by default): the photos evenly all around. Saved before the
	// switch: on where an Opening above 0 was (merge_art_opening(), get()).
	'art_opening'        => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring' ),
		'label'   => __( 'Opening', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'A gap at the bottom of the ring, for an image or text. Off: the photos evenly all around the circle.', 'wp-swiper' ),
	),
	'art_ring_opening'   => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring' ),
		'label'      => __( 'Opening (degrees)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 90,
		'min'        => 0,
		'max'        => 180,
		'step'       => 1,
		'help'       => __( 'How wide the gap at the bottom is; 0 on a device: none there.', 'wp-swiper' ),
	),
	// Not for SVG shape: its windows are as drawn.
	'art_gap'            => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes' ),
		'label'      => __( 'Gap (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 8,
		'min'        => 0,
		'max'        => 40,
		'step'       => 1,
		'range'      => array( 0, 40 ),
	),
	// Rounded corners, as a slider's: the radius once it is on (on by
	// default, as Art always had them). Saved before the switch: on
	// where a radius above 0 was (merge_rounded(), get()).
	'art_rounded'        => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'styles'  => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes' ),
		'label'   => __( 'Rounded corners', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
	),
	'art_radius'         => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'styles'     => array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes' ),
		'label'      => __( 'Radius (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 14,
		'min'        => 0,
		'max'        => 60,
		'step'       => 1,
		'range'      => array( 0, 60 ),
	),
	// A border along each photo's shape (art.js draws it), as a slider's
	// Image border: a width per device, one color.
	'art_border'         => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'label'   => __( 'Image border', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
	),
	'art_border_width'   => array(
		'section'    => 'layout',
		'effects'    => $wp_swiper_art,
		'group'      => 'art_border',
		'label'      => __( 'Width (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 2,
		'min'        => 0,
		'max'        => 50,
		'step'       => 1,
	),
	'art_border_color'   => array(
		'section' => 'layout',
		'effects' => $wp_swiper_art,
		'group'   => 'art_border',
		'label'   => __( 'Color', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#ffffff',
	),
);
