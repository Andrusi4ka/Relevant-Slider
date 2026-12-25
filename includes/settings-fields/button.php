<?php
/**
 * Settings schema, part: Button, one look for every slide's button (its
 * text and the link it opens are the slide's, the Slide info window). Read inside
 * WP_Swiper_Settings::fields() (through settings-fields.php), so `self::` is
 * that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	// Styles, shapes and sizes as the WoodMart theme's button (WPBakery).
	'button_style'            => array(
		'section' => 'button',
		'label'   => __( 'Button style', 'wp-swiper' ),
		'type'    => 'select',
		'tiles'   => 'button-style',
		'default' => 'flat',
		'choices' => array(
			'flat'     => __( 'Flat', 'wp-swiper' ),
			'bordered' => __( 'Bordered', 'wp-swiper' ),
			'link'     => __( 'Link button', 'wp-swiper' ),
		),
	),
	// Not for the Link style: it has no box (admin-button.js hides it).
	'button_shape'            => array(
		'section' => 'button',
		'label'   => __( 'Button shape', 'wp-swiper' ),
		'type'    => 'select',
		'tiles'   => 'button-shape',
		'default' => 'rectangle',
		'choices' => array(
			'rectangle' => __( 'Rectangle', 'wp-swiper' ),
			'round'     => __( 'Round', 'wp-swiper' ),
			'rounded'   => __( 'Rounded', 'wp-swiper' ),
		),
	),
	'button_size'             => array(
		'section' => 'button',
		'label'   => __( 'Button size', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'default',
		'choices' => array(
			'extra-small' => __( 'Extra small', 'wp-swiper' ),
			'small'       => __( 'Small', 'wp-swiper' ),
			'default'     => __( 'Default', 'wp-swiper' ),
			'large'       => __( 'Large', 'wp-swiper' ),
			'extra-large' => __( 'Extra large', 'wp-swiper' ),
		),
		'help'    => __( 'Large and Extra large are for desktop: on tablet and mobile the button is the Default size.', 'wp-swiper' ),
	),
	// One for every button: assets/images/button-icon/{choice}.svg, drawn inline
	// (button_label()), so it takes the text's color.
	'button_icon'             => array(
		'section'  => 'button',
		'label'    => __( 'Icon', 'wp-swiper' ),
		'type'     => 'select',
		'tiles'    => 'button-icon',
		// The tiles in a list that opens under a button (tiles_dropdown()).
		'dropdown' => true,
		'default'  => 'none',
		'choices'  => array(
			'none'     => __( 'None', 'wp-swiper' ),
			'arrow'    => __( 'Arrow', 'wp-swiper' ),
			'chevron'  => __( 'Chevron', 'wp-swiper' ),
			'external' => __( 'Arrow up right', 'wp-swiper' ),
			'plus'     => __( 'Plus', 'wp-swiper' ),
			'info'     => __( 'Info', 'wp-swiper' ),
			'play'     => __( 'Play', 'wp-swiper' ),
			'download' => __( 'Download', 'wp-swiper' ),
			'phone'    => __( 'Phone', 'wp-swiper' ),
			'mail'     => __( 'Mail', 'wp-swiper' ),
			'cart'     => __( 'Cart', 'wp-swiper' ),
			'calendar' => __( 'Calendar', 'wp-swiper' ),
			'pin'      => __( 'Map pin', 'wp-swiper' ),
		),
	),
	// Only with an icon (admin-button.js hides it).
	'button_icon_side'        => array(
		'section' => 'button',
		'label'   => __( 'Icon position', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'right',
		'choices' => array(
			'left'  => __( 'Left of the text', 'wp-swiper' ),
			'right' => __( 'Right of the text', 'wp-swiper' ),
		),
	),
	// The description on the slide too (description_on_slide()); see is_reveal().
	'button_reveal'           => array(
		'section' => 'button',
		'label'   => __( 'Show button and description', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'always',
		'choices' => array(
			'always' => __( 'Always', 'wp-swiper' ),
			'hover'  => __( 'On hover', 'wp-swiper' ),
		),
		'help'    => __( 'On hover: they rise from below and fade in while the pointer is on the slide; the caption stays. On phones and tablets, which have no hover, they always show. The description: only one placed on the slide (Description page).', 'wp-swiper' ),
	),
	'button_color'            => array(
		'section' => 'button',
		'group'   => 'button_color',
		'label'   => __( 'Color', 'wp-swiper' ),
		'type'    => 'alpha_color',
		'default' => '#f3f3f3',
		'help'    => __( 'Flat: the background. Bordered: the border. Link button: the line under the text.', 'wp-swiper' ),
	),
	'button_color_hover'      => array(
		'section' => 'button',
		'group'   => 'button_color',
		'label'   => __( 'Color on hover', 'wp-swiper' ),
		'type'    => 'alpha_color',
		'default' => '#e0e0e0',
		'help'    => __( 'Bordered: fills the button.', 'wp-swiper' ),
	),
	// A new Style sets these two to what reads well with it, unless they were
	// changed (admin-button.js).
	'button_text_color'       => array(
		'section' => 'button',
		'group'   => 'button_text_color',
		'label'   => __( 'Text color', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#3e3e3e',
	),
	'button_text_color_hover' => array(
		'section' => 'button',
		'group'   => 'button_text_color',
		'label'   => __( 'Text color on hover', 'wp-swiper' ),
		'type'    => 'color',
		'default' => '#3e3e3e',
	),
);
