<?php
/**
 * Settings schema, part: Controls (arrows, pagination, keyboard).
 * Read inside WP_Swiper_Settings::fields() (through settings-fields.php),
 * so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'navigation'            => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'group'   => 'arrows',
		'label'   => __( 'Arrows', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
	),
	// Compact: a swatch right after the Arrows checkbox, its label as a tooltip.
	'navigation_color'      => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'group'   => 'arrows',
		'compact' => true,
		'label'   => __( 'Arrow color', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#ffffff',
	),
	// Swiper's navigation size: the arrows' height (their width and offset
	// follow). Per device; empty (desktop too) = the plugin's own sizes.
	'navigation_size'       => array(
		'section'     => 'advanced',
		'panel'       => 'controls',
		'label'       => __( 'Arrow height (px)', 'wp-swiper' ),
		'type'        => 'number',
		'responsive'  => true,
		'empty'       => true,
		'default'     => '',
		'min'         => 10,
		'max'         => 120,
		'step'        => 1,
		'placeholder' => __( 'Auto', 'wp-swiper' ),
		'help'        => __( 'Auto (empty): 32px on the slider, 20px on the strip of thumbnails (Thumbnails effect). Their width follows.', 'wp-swiper' ),
	),
	'pagination'            => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Pagination', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'bullets',
		'choices' => array(
			'none'     => __( 'None', 'wp-swiper' ),
			'bullets'  => __( 'Bullets', 'wp-swiper' ),
			'fraction' => __( 'Fraction (1 / 5)', 'wp-swiper' ),
		),
	),
	'pagination_position'   => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Pagination position', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'bottom-center',
		'choices' => array(
			'bottom-left'   => __( 'Bottom left', 'wp-swiper' ),
			'bottom-center' => __( 'Bottom center', 'wp-swiper' ),
			'bottom-right'  => __( 'Bottom right', 'wp-swiper' ),
			'top-left'      => __( 'Top left', 'wp-swiper' ),
			'top-center'    => __( 'Top center', 'wp-swiper' ),
			'top-right'     => __( 'Top right', 'wp-swiper' ),
		),
	),
	// Shown instead of pagination_position for vertical sliders.
	'pagination_position_vertical' => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Pagination position', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'right-center',
		'choices' => array(
			'left-top'     => __( 'Left top', 'wp-swiper' ),
			'left-center'  => __( 'Left center', 'wp-swiper' ),
			'left-bottom'  => __( 'Left bottom', 'wp-swiper' ),
			'right-top'    => __( 'Right top', 'wp-swiper' ),
			'right-center' => __( 'Right center', 'wp-swiper' ),
			'right-bottom' => __( 'Right bottom', 'wp-swiper' ),
		),
	),
	'pagination_placement'  => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Pagination placement', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'inside',
		'choices' => array(
			'inside'  => __( 'Over the slider', 'wp-swiper' ),
			'outside' => __( 'Outside the slider', 'wp-swiper' ),
		),
	),
	'pagination_offset'     => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Pagination offset (px)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 16,
		'min'     => 0,
		'max'     => 200,
		'step'    => 1,
		'help'    => __( 'Distance from the slider edge (over the slider) or gap to the slider (outside).', 'wp-swiper' ),
	),
	// Bullets: their size and shape per device (the CSS custom properties
	// Swiper reads, see WP_Swiper_Render::markup()). The defaults are the
	// look the bullets always had.
	'pagination_bullet_width' => array(
		'section'    => 'advanced',
		'panel'      => 'controls',
		'label'      => __( 'Bullet width (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 8,
		'min'        => 2,
		'max'        => 60,
		'step'       => 1,
	),
	'pagination_bullet_height' => array(
		'section'    => 'advanced',
		'panel'      => 'controls',
		'label'      => __( 'Bullet height (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 8,
		'min'        => 2,
		'max'        => 60,
		'step'       => 1,
	),
	// Empty: fully rounded (a circle, or a pill when wider than tall).
	'pagination_bullet_radius' => array(
		'section'     => 'advanced',
		'panel'       => 'controls',
		'label'       => __( 'Bullet border radius (px)', 'wp-swiper' ),
		'type'        => 'number',
		'empty'       => true,
		'default'     => '',
		'min'         => 0,
		'max'         => 30,
		'step'        => 1,
		'range'       => array( 0, 30 ),
		'placeholder' => __( 'Round', 'wp-swiper' ),
		'help'        => __( 'Empty: fully rounded, a circle or, when wider than tall, a pill. 0 = square corners.', 'wp-swiper' ),
	),
	// Empty: Swiper's own spacing (8px in a row, 12px in a column).
	'pagination_bullet_gap' => array(
		'section'     => 'advanced',
		'panel'       => 'controls',
		'label'       => __( 'Space between bullets (px)', 'wp-swiper' ),
		'type'        => 'number',
		'responsive'  => true,
		'empty'       => true,
		'default'     => '',
		'min'         => 0,
		'max'         => 40,
		'step'        => 1,
		'placeholder' => __( 'Auto', 'wp-swiper' ),
	),
	// The "pill": the current bullet longer than the others (frontend.css).
	'pagination_bullet_active' => array(
		'section'     => 'advanced',
		'panel'       => 'controls',
		'label'       => __( 'Current bullet length (px)', 'wp-swiper' ),
		'type'        => 'number',
		'responsive'  => true,
		'empty'       => true,
		'default'     => '',
		'min'         => 2,
		'max'         => 120,
		'step'        => 1,
		'placeholder' => __( 'As the others', 'wp-swiper' ),
		'help'        => __( 'Makes the current bullet longer than the others, e.g. 24 for a pill: wider in a row, taller in a column (vertical sliders). It grows and shrinks smoothly. Empty: as the others.', 'wp-swiper' ),
	),
	'pagination_fraction_size' => array(
		'section'     => 'advanced',
		'panel'       => 'controls',
		'label'       => __( 'Fraction font size (px)', 'wp-swiper' ),
		'type'        => 'number',
		'responsive'  => true,
		'empty'       => true,
		'default'     => '',
		'min'         => 8,
		'max'         => 60,
		'step'        => 1,
		'placeholder' => __( 'Auto', 'wp-swiper' ),
	),
	// Off: white over the slider, the page's text colour outside it.
	'pagination_colors'     => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Own pagination colors', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'Off: white over the slider; outside it, the colour of the page’s text.', 'wp-swiper' ),
	),
	// One row: the current one, the others and how see-through they are.
	'pagination_color'      => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'group'   => 'pagination_colors',
		'label'   => __( 'Current', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#ffffff',
	),
	'pagination_inactive_color' => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'group'   => 'pagination_colors',
		'label'   => __( 'Others', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#ffffff',
	),
	'pagination_inactive_opacity' => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'group'   => 'pagination_colors',
		'label'   => __( 'Others’ opacity (%)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 50,
		'min'     => 0,
		'max'     => 100,
		'step'    => 5,
	),
	'keyboard'              => array(
		'section' => 'advanced',
		'panel'   => 'controls',
		'label'   => __( 'Keyboard control', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
	),
);
