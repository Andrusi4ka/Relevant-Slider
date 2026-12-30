<?php
/**
 * The sliders of the browser tests (fixture.php?case=<name>): settings as
 * the edit screen would post them (a checkbox left out is off), over the
 * defaults. No autoplay and no swaps, so that a page looks the same each
 * time it is opened.
 *
 * Keys: settings; photos (how many images, 8); video (the first video as
 * the first slide); captions (a caption on each slide); block (the slider
 * inside a block, for Use as background).
 */

$slider = array(
	'navigation' => '1',
	'pagination' => 'bullets',
	'lightbox'   => '1',
	'keyboard'   => '1',
	'mouse_drag' => '1',
	'height'     => '400',
);

$shadow = array(
	'image_shadow'        => '1',
	'image_shadow_x'      => '0',
	'image_shadow_y'      => '12',
	'image_shadow_blur'   => '24',
	'image_shadow_spread' => '0',
	'image_shadow_color'  => 'rgba(0,0,0,0.5)',
);

return array(
	'slide'            => array( 'settings' => $slider + array( 'effect' => 'slide' ) ),
	// Another direction on the phone (direction.spec.js, no snapshots).
	'turn-slide'       => array( 'settings' => $slider + array( 'effect' => 'slide', 'direction_mobile' => 'vertical', 'pagination_position' => 'bottom-left' ), 'descriptions' => true ),
	'turn-back'        => array( 'settings' => $slider + array( 'effect' => 'slide', 'direction' => 'vertical', 'direction_mobile' => 'horizontal', 'loop' => '1' ), 'descriptions' => true ),
	'turn-expand'      => array( 'settings' => $slider + array( 'effect' => 'slide', 'direction_mobile' => 'vertical', 'expand_active' => '1', 'active_width' => '40', 'slides_per_view' => '3', 'loop' => '1', 'space_between' => '12' ), 'captions' => true ),
	'turn-cube'        => array( 'settings' => $slider + array( 'effect' => 'cube', 'direction_mobile' => 'vertical' ) ),
	'turn-coverflow'   => array( 'settings' => $slider + array( 'effect' => 'coverflow', 'direction_mobile' => 'vertical' ) ),
	'turn-flip'        => array( 'settings' => $slider + array( 'effect' => 'flip', 'direction_mobile' => 'vertical' ) ),
	'turn-cards'       => array( 'settings' => $slider + array( 'effect' => 'cards', 'direction_mobile' => 'vertical' ) ),
	'turn-creative'    => array( 'settings' => $slider + array( 'effect' => 'creative', 'creative_style' => 'carousel', 'direction_mobile' => 'vertical' ) ),
	'turn-thumbs'      => array( 'settings' => $slider + array( 'effect' => 'thumbs', 'direction_mobile' => 'vertical' ) ),
	'turn-marquee'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'marquee' => '1', 'slides_per_view' => '3', 'direction_mobile' => 'vertical' ) ),
	'turn-auto-height' => array( 'settings' => array( 'height' => '', 'height_unit' => 'auto' ) + $slider + array( 'effect' => 'slide', 'direction_mobile' => 'vertical' ) ),
	'turn-background'  => array( 'settings' => $slider + array( 'effect' => 'slide', 'background' => '1', 'background_class' => 'fixture-bg', 'background_controls' => '1', 'direction_mobile' => 'vertical' ), 'block' => true ),
	'turn-lanes'       => array( 'settings' => $slider + array( 'effect' => 'lanes', 'lanes_orientation_mobile' => 'columns' ) ),
	// Drag with the mouse off (mouse-drag.spec.js, no snapshots).
	'slide-no-mouse-drag' => array( 'settings' => array_diff_key( $slider, array( 'mouse_drag' => 1 ) ) + array( 'effect' => 'slide' ) ),
	// Continuous scroll with an own image as the separator that turns (separator-spin.spec.js, no snapshots).
	'marquee-spin'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'marquee' => '1', 'slides_per_view' => '3', 'space_between' => '40', 'marquee_separator' => 'image', 'marquee_separator_image' => '{image}', 'marquee_separator_size' => '24', 'marquee_separator_spin' => '45' ) ),
	'marquee-spin-reverse' => array( 'settings' => $slider + array( 'effect' => 'slide', 'marquee' => '1', 'marquee_direction' => 'reverse', 'slides_per_view' => '3', 'space_between' => '40', 'marquee_separator' => 'image', 'marquee_separator_image' => '{image}', 'marquee_separator_size' => '24', 'marquee_separator_spin' => '90' ) ),
	'slide-loop'       => array( 'settings' => $slider + array( 'effect' => 'slide', 'loop' => '1', 'slides_per_view' => '3', 'space_between' => '12' ) ),
	'slide-captions'   => array(
		'settings' => $slider + array( 'effect' => 'slide' ),
		'captions' => true,
	),
	// The descriptions on the slides (description-place.spec.js, no snapshots).
	'described-slide'  => array( 'settings' => $slider + array( 'effect' => 'slide', 'lightbox' => '1', 'description_lightbox' => '1', 'description_place' => 'slide' ), 'captions' => true, 'descriptions' => true ),
	'described-button' => array( 'settings' => $slider + array( 'effect' => 'fade', 'description_place' => 'slide' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	'described-vertical' => array( 'settings' => $slider + array( 'effect' => 'slide', 'direction' => 'vertical', 'description_place' => 'slide' ), 'descriptions' => true ),
	'described-up'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'caption_orientation' => 'up', 'description_place' => 'slide' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	// Captions on the narrow slides of a wider active one (narrow-caption.spec.js, no snapshots).
	'narrow-normal'    => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '3', 'space_between' => '12', 'narrow_caption' => 'normal', 'description_place' => 'slide' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	'narrow-vertical'  => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5', 'space_between' => '12', 'narrow_caption' => 'vertical', 'description_place' => 'slide' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	'narrow-solid'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5', 'narrow_caption' => 'vertical', 'caption_bg' => '1', 'caption_bg_style' => 'solid', 'caption_size' => '22' ), 'captions' => true ),
	'narrow-rows'      => array( 'settings' => $slider + array( 'effect' => 'slide', 'direction' => 'vertical', 'expand_active' => '1', 'slides_per_view' => '4', 'narrow_caption' => 'vertical' ), 'captions' => true, 'buttons' => true ),
	// Position on the slide (content-place.spec.js, no snapshots).
	'placed-left-middle' => array( 'settings' => $slider + array( 'effect' => 'slide', 'content_align' => 'left', 'content_valign' => 'middle', 'description_place' => 'slide', 'caption_bg' => '1', 'caption_size' => '30' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	'placed-right-top' => array( 'settings' => $slider + array( 'effect' => 'fade', 'content_align' => 'right', 'content_valign' => 'top', 'caption_bg' => '1', 'pagination_position' => 'top-center' ), 'captions' => true, 'buttons' => true ),
	'placed-center-middle' => array( 'settings' => $slider + array( 'effect' => 'cards', 'content_align' => 'center', 'content_valign' => 'middle', 'description_place' => 'slide', 'caption_bg' => '1', 'caption_bg_style' => 'solid' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	'placed-right-bottom' => array( 'settings' => $slider + array( 'effect' => 'slide', 'content_align' => 'right', 'button_reveal' => 'hover' ), 'buttons' => true ),
	'placed-center-top' => array( 'settings' => $slider + array( 'effect' => 'slide', 'direction' => 'vertical', 'content_align' => 'center', 'content_valign' => 'top', 'caption_bg' => '1', 'button_reveal' => 'hover' ), 'captions' => true, 'buttons' => true ),
	'placed-narrow'    => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5', 'space_between' => '12', 'narrow_caption' => 'vertical', 'content_align' => 'right', 'content_valign' => 'middle', 'caption_bg' => '1' ), 'captions' => true, 'buttons' => true ),
	'placed-promo'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '3', 'space_between' => '12', 'narrow_caption' => 'normal', 'content_align' => 'left', 'content_valign' => 'top', 'caption_bg' => '1' ), 'captions' => true, 'buttons' => true ),
	// Shown on hover (reveal.spec.js, no snapshots).
	'reveal-slide'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'description_place' => 'slide', 'button_reveal' => 'hover' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	'reveal-alone'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'button_reveal' => 'hover' ), 'buttons' => true ),
	'reveal-flip'      => array( 'settings' => $slider + array( 'effect' => 'flip', 'button_reveal' => 'hover' ), 'captions' => true, 'buttons' => true ),
	'reveal-expand'    => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5', 'description_place' => 'slide', 'button_reveal' => 'hover' ), 'descriptions' => true, 'buttons' => true ),
	// The description always, the button on hover (description-always.spec.js, no snapshots).
	'always-slide'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'description_place' => 'slide', 'description_always' => '1', 'button_reveal' => 'hover' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	'always-alone'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'description_place' => 'slide', 'description_always' => '1', 'button_reveal' => 'hover' ), 'descriptions' => true, 'buttons' => true ),
	'always-narrow'    => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '3', 'space_between' => '12', 'narrow_caption' => 'normal', 'description_place' => 'slide', 'description_always' => '1', 'button_reveal' => 'hover' ), 'captions' => true, 'descriptions' => true, 'buttons' => true ),
	'reveal-turned'    => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'collage_rotate' => '20', 'button_reveal' => 'hover' ), 'captions' => true, 'buttons' => true ),
	'reveal-lanes'     => array( 'settings' => array( 'effect' => 'lanes', 'button_reveal' => 'hover' ), 'captions' => true, 'buttons' => true ),
	'reveal-art'       => array( 'settings' => array( 'effect' => 'art', 'art_style' => 'ring', 'button_reveal' => 'hover' ), 'captions' => true, 'buttons' => true ),
	// The slides' buttons (button.spec.js, no snapshots).
	'button-slide'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'lightbox' => '1', 'button_shape' => 'round' ), 'captions' => true, 'buttons' => true ),
	'button-alone'     => array( 'settings' => $slider + array( 'effect' => 'slide', 'button_style' => 'bordered', 'button_size' => 'large', 'button_text_color' => '#ffffff' ), 'buttons' => true ),
	'button-vertical'  => array( 'settings' => $slider + array( 'effect' => 'slide', 'caption_orientation' => 'up', 'button_style' => 'link', 'button_text_color' => '#ffffff' ), 'captions' => true, 'buttons' => true ),
	// Icons (no snapshots).
	'button-icon'      => array( 'settings' => $slider + array( 'effect' => 'slide', 'button_icon' => 'arrow', 'button_shape' => 'round' ), 'captions' => true, 'buttons' => true ),
	'button-icon-left' => array( 'settings' => $slider + array( 'effect' => 'slide', 'button_icon' => 'phone', 'button_icon_side' => 'left', 'button_style' => 'link', 'button_text_color' => '#ffffff' ), 'captions' => true, 'buttons' => true ),
	'button-fade'      => array( 'settings' => $slider + array( 'effect' => 'fade', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'button-cube'      => array( 'settings' => $slider + array( 'effect' => 'cube', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'button-cards'     => array( 'settings' => $slider + array( 'effect' => 'cards', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'button-expand'    => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'button-collage'   => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'button-turned'    => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'collage_rotate' => '20', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'button-lanes'     => array( 'settings' => array( 'effect' => 'lanes', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'button-drift'     => array( 'settings' => array( 'effect' => 'drift', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'button-art'       => array( 'settings' => array( 'effect' => 'art', 'art_style' => 'ring', 'lightbox' => '1' ), 'captions' => true, 'buttons' => true ),
	'expand'           => array( 'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5' ) ),
	// Its loop, another number of slides on a phone (expand.spec.js, no snapshots).
	'expand-loop'      => array(
		'settings' => $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5', 'slides_per_view_mobile' => '3', 'space_between' => '20', 'space_between_mobile' => '8', 'active_width' => '40', 'active_width_mobile' => '60', 'loop' => '1' ),
	),
	// Image shadow on a strip: its room shows no neighbour (slider.js hideOutside()).
	'expand-shadow'    => array(
		'settings' => $slider + $shadow + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5', 'space_between' => '6', 'active_width' => '50', 'active_width_mobile' => '70', 'loop' => '1', 'border_radius' => '10' ),
		'photos'   => 10,
	),
	'slide-loop-shadow' => array( 'settings' => $slider + $shadow + array( 'effect' => 'slide', 'loop' => '1', 'slides_per_view' => '3', 'space_between' => '12' ) ),
	'marquee-shadow'   => array( 'settings' => $slider + $shadow + array( 'effect' => 'slide', 'marquee' => '1', 'slides_per_view' => '3', 'space_between' => '12' ) ),
	'auto-width'       => array( 'settings' => $slider + array( 'effect' => 'slide', 'auto_width' => '1', 'space_between' => '12' ) ),
	'marquee'          => array( 'settings' => $slider + array( 'effect' => 'slide', 'marquee' => '1', 'slides_per_view' => '3' ) ),
	'fade'             => array( 'settings' => $slider + array( 'effect' => 'fade' ) ),
	// Progress bars and the Sweep transition (progress.spec.js, no snapshots).
	'progress'         => array(
		'settings' => array( 'pagination' => 'progress' ) + $slider + array( 'effect' => 'slide', 'pagination_progress_labels' => 'both' ),
		'photos'   => 4,
		'labels'   => true,
	),
	'progress-title'   => array(
		'settings' => array( 'pagination' => 'progress', 'autoplay' => '1', 'autoplay_delay' => '2000', 'loop' => '1' ) + $slider + array( 'effect' => 'fade' ),
		'photos'   => 4,
		'labels'   => true,
	),
	// Pagination width: 50% in the center over the slides; on a phone 200px at the left, below them.
	'pagination-width' => array(
		'settings' => array( 'pagination' => 'progress' ) + $slider + array(
			'effect'                       => 'slide',
			'pagination_position'          => 'bottom-center',
			'pagination_width'             => '50',
			'pagination_width_unit'        => '%',
			'pagination_position_mobile'   => 'bottom-left',
			'pagination_placement_mobile'  => 'outside',
			'pagination_width_mobile'      => '200',
			'pagination_width_unit_mobile' => 'px',
		),
		'photos'   => 4,
		'labels'   => true,
	),
	// Bar width beside a vertical slider: the column's width.
	'progress-width-vertical' => array(
		'settings' => array( 'pagination' => 'progress' ) + $slider + array( 'effect' => 'slide', 'direction' => 'vertical', 'pagination_progress_width' => '90' ),
		'photos'   => 4,
		'labels'   => true,
	),
	// Own colors: the others' one with its opacity (the bars' track at it, the labels solid).
	'progress-colors'  => array(
		'settings' => array( 'pagination' => 'progress' ) + $slider + array( 'effect' => 'slide', 'pagination_colors' => '1', 'pagination_color' => '#112233', 'pagination_inactive_color' => 'rgba(245,118,98,0.3)' ),
		'photos'   => 4,
		'labels'   => true,
	),
	// The pagination's place per device (pagination-place.spec.js, no snapshots):
	// desktop over the bottom right, tablet over the top, mobile below the slides.
	'pagination-place' => array(
		'settings' => $slider + array(
			'effect'                      => 'slide',
			'pagination_position'         => 'bottom-right',
			'pagination_position_tablet'  => 'top-center',
			'pagination_position_mobile'  => 'bottom-center',
			'pagination_placement_mobile' => 'outside',
			'pagination_offset'           => '30',
			'pagination_offset_mobile'    => '6',
		),
		'photos'   => 4,
	),
	'pagination-place-progress' => array(
		'settings' => array( 'pagination' => 'progress' ) + $slider + array(
			'effect'                      => 'slide',
			'pagination_placement'        => 'outside',
			'pagination_position'         => 'top-left',
			'pagination_placement_mobile' => 'inside',
			'pagination_position_mobile'  => 'bottom-center',
		),
		'photos'   => 4,
		'labels'   => true,
	),
	'fade-sweep'       => array( 'settings' => $slider + array( 'effect' => 'fade', 'fade_transition' => 'sweep', 'fade_sweep_from' => 'right', 'fade_sweep_soft' => '40', 'speed' => '1200' ) ),
	// Sweep with Infinite loop: Swiper takes the next move only once the last is over.
	'fade-sweep-loop'  => array( 'settings' => $slider + array( 'effect' => 'fade', 'fade_transition' => 'sweep', 'loop' => '1', 'speed' => '400' ), 'photos' => 3 ),
	// Each corner and side its own (box.spec.js, no snapshots).
	'thumbs-box'       => array( 'settings' => $slider + array( 'effect' => 'thumbs', 'thumbs_border' => '1', 'thumbs_rounded' => '1', 'thumbs_radius_linked' => '0', 'thumbs_radius' => '12', 'thumbs_radius_tr' => '0', 'thumbs_radius_br' => '12', 'thumbs_radius_bl' => '0', 'lightbox_thumbs' => '1' ) ),
	'slide-box'        => array( 'settings' => $slider + array( 'effect' => 'fade', 'border_rounded' => '1', 'border_radius_linked' => '0', 'border_radius' => '20', 'border_radius_tr' => '0', 'border_radius_br' => '20', 'border_radius_bl' => '0', 'border_radius_tr_mobile' => '10', 'image_border' => '1', 'image_border_linked' => '0', 'image_border_width' => '0', 'image_border_right' => '0', 'image_border_bottom' => '6', 'image_border_left' => '0', 'image_border_style' => 'dashed' ) ),
	'fade-shadow'      => array( 'settings' => $slider + $shadow + array( 'effect' => 'fade', 'border_rounded' => '1', 'border_radius' => '16' ) ),
	'fade-shadow-contain' => array( 'settings' => $slider + $shadow + array( 'effect' => 'fade', 'image_fit' => 'contain' ) ),
	'cube'             => array( 'settings' => $slider + array( 'effect' => 'cube' ) ),
	'coverflow'        => array( 'settings' => $slider + array( 'effect' => 'coverflow', 'slides_per_view' => '3' ) ),
	'flip'             => array( 'settings' => $slider + array( 'effect' => 'flip' ) ),
	'cards'            => array( 'settings' => $slider + array( 'effect' => 'cards' ) ),
	'creative'         => array( 'settings' => $slider + array( 'effect' => 'creative' ) ),
	'creative-carousel' => array( 'settings' => $slider + array( 'effect' => 'creative', 'creative_style' => 'carousel' ) ),
	// Effect shadows in a color of their own (effect-shadows.spec.js; Coverflow's without one: its default).
	'coverflow-effect-shadow' => array( 'settings' => $slider + array( 'effect' => 'coverflow', 'slides_per_view' => '3', 'effect_shadows' => '1', 'effect_shadow_color' => '' ) ),
	'cards-effect-shadow'     => array( 'settings' => $slider + array( 'effect' => 'cards', 'effect_shadows' => '1', 'effect_shadow_color' => 'rgba(0,0,255,0.4)' ) ),
	'creative-effect-shadow'  => array( 'settings' => $slider + array( 'effect' => 'creative', 'effect_shadows' => '1', 'effect_shadow_color' => 'rgba(255,0,0,0.6)' ) ),
	// The frame as the thumbnails always had it (a missing checkbox is off, as in a form).
	'thumbs'           => array( 'settings' => $slider + array( 'effect' => 'thumbs', 'thumbs_border' => '1' ) ),
	// Image shadow on Flip and Thumbnails (shadow-more.spec.js): Thumbnails sliding, and fading.
	'flip-shadow'      => array( 'settings' => $slider + $shadow + array( 'effect' => 'flip' ) ),
	'thumbs-shadow'    => array( 'settings' => $slider + $shadow + array( 'effect' => 'thumbs', 'thumbs_border' => '1', 'space_between' => '24' ) ),
	'thumbs-fade-shadow' => array( 'settings' => $slider + $shadow + array( 'effect' => 'thumbs', 'thumbs_border' => '1', 'thumbs_transition' => 'fade' ) ),
	'video'            => array(
		'settings' => $slider + array( 'effect' => 'slide' ),
		'video'    => true,
		'photos'   => 3,
	),
	'background'       => array(
		'settings' => array(
			'effect'           => 'fade',
			'background'       => '1',
			'background_class' => 'fixture-bg',
		),
		'block'    => true,
	),
	// A background with its arrows and pagination (background-controls.spec.js, no snapshots).
	'background-controls' => array(
		'settings' => $slider + array(
			'effect'              => 'fade',
			'background'          => '1',
			'background_class'    => 'fixture-bg',
			'background_controls' => '1',
			'pagination_position' => 'bottom-right',
			'pagination_offset'   => '24',
		),
		'photos'   => 4,
		'block'    => true,
	),
	// Scrollbar pagination (scrollbar.spec.js, no snapshots).
	'scrollbar'        => array( 'settings' => array( 'pagination' => 'scrollbar', 'lightbox' => '' ) + $slider + array( 'effect' => 'slide', 'loop' => '1', 'slides_per_view' => '3.3', 'slides_per_view_mobile' => '1.3', 'space_between' => '12', 'pagination_placement' => 'outside', 'pagination_offset' => '40', 'pagination_width' => '80', 'pagination_progress_height' => '6', 'pagination_colors' => '1', 'pagination_color' => '#112233', 'pagination_inactive_color' => 'rgba(245,118,98,0.3)' ) ),
	'scrollbar-inside' => array( 'settings' => array( 'pagination' => 'scrollbar' ) + $slider + array( 'effect' => 'slide' ) ),
	'scrollbar-vertical' => array( 'settings' => array( 'pagination' => 'scrollbar' ) + $slider + array( 'effect' => 'slide', 'direction' => 'vertical', 'slides_per_view' => '2', 'pagination_placement' => 'outside' ) ),
	'scrollbar-vertical-inside' => array( 'settings' => array( 'pagination' => 'scrollbar' ) + $slider + array( 'effect' => 'slide', 'direction' => 'vertical', 'slides_per_view' => '2' ) ),
	'scrollbar-devices' => array( 'settings' => array( 'pagination' => 'bullets', 'pagination_mobile' => 'scrollbar' ) + $slider + array( 'effect' => 'slide' ) ),
	'scrollbar-expand' => array( 'settings' => array( 'pagination' => 'scrollbar' ) + $slider + array( 'effect' => 'slide', 'expand_active' => '1', 'slides_per_view' => '5', 'loop' => '1' ) ),
	// Pagination per device (pagination-devices.spec.js, no snapshots): bullets,
	// Progress bars on tablet, none on mobile.
	'pagination-devices' => array(
		'settings' => $slider + array(
			'effect'            => 'slide',
			'pagination_tablet' => 'progress',
			'pagination_mobile' => 'none',
		),
		'photos'   => 4,
		'labels'   => true,
	),
	// Gradient: over each photo of a slider and a collage, one across Art's ring.
	'slide-gradient'   => array( 'settings' => $slider + array( 'effect' => 'slide', 'slides_per_view' => '3', 'space_between' => '12', 'image_gradient_on' => '1', 'image_gradient' => 'linear;left;rgba(255,0,128,0.6)@0;rgba(0,96,255,0.6)@100' ) ),
	'collage-gradient' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'lightbox' => '1', 'image_gradient_on' => '1', 'image_gradient' => 'linear;left;rgba(255,0,128,0.6)@0;rgba(0,96,255,0.6)@100' ) ),
	// Captions on a Custom gradient (Caption, Background style).
	'slide-caption-gradient' => array( 'settings' => $slider + array( 'effect' => 'slide', 'caption_bg' => '1', 'caption_bg_style' => 'custom', 'caption_bg_gradient' => 'linear;bottom;rgba(255,0,128,0.7)@0;rgba(0,96,255,0)@100' ), 'captions' => true ),
	'collage-caption-gradient' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'collage_rotate' => '20', 'caption_bg' => '1', 'caption_bg_style' => 'custom', 'caption_bg_gradient' => 'linear;bottom;rgba(255,0,128,0.7)@0;rgba(0,96,255,0)@100' ), 'captions' => true ),
	'art-caption-gradient' => array( 'settings' => array( 'effect' => 'art', 'art_style' => 'ring', 'caption_bg' => '1', 'caption_bg_style' => 'custom', 'caption_bg_gradient' => 'linear;bottom;rgba(255,0,128,0.7)@0;rgba(0,96,255,0)@100' ), 'captions' => true ),
	'art-ring-gradient' => array( 'settings' => array( 'effect' => 'art', 'art_style' => 'ring', 'lightbox' => '1', 'image_gradient_on' => '1', 'image_gradient' => 'linear;left;rgba(255,0,128,0.6)@0;rgba(0,96,255,0.6)@100' ) ),
	// Rotation: a grid turned 30° on desktop (filling its block, edges cut), not on mobile; a template turned -20° all of it shown (Fit).
	'collage-rotate'   => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'collage_columns' => '3', 'collage_count' => '9', 'collage_rotate' => '30', 'collage_rotate_mobile' => '0', 'height' => '420', 'lightbox' => '1' ) ),
	'collage-rotate-fit' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'feature-left', 'collage_rotate' => '-20', 'collage_rotate_fit' => 'fit', 'height' => '420', 'image_border' => '1', 'image_border_width' => '3', 'lightbox' => '1' ), 'captions' => true ),
	// Rotation of Scattered and Freeform: turned where they are, all of it in the block.
	'collage-rotate-scatter' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'scatter', 'collage_count' => '6', 'collage_rotate' => '25', 'lightbox' => '1' ) ),
	'collage-rotate-free' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'freeform', 'collage_count' => '7', 'collage_rotate' => '-30', 'lightbox' => '1' ) ),
	// Height "Auto": the block from the photos' top-most point to their bottom-most.
	'collage-rotate-scatter-auto' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'scatter', 'collage_count' => '9', 'collage_rotate' => '14', 'height_unit' => 'auto', 'lightbox' => '1' ) ),
	'collage-rotate-free-auto' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'freeform', 'collage_count' => '7', 'collage_rotate' => '20', 'height_unit' => 'auto', 'lightbox' => '1' ) ),
	'collage-scatter'  => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'scatter', 'collage_count' => '6', 'lightbox' => '1' ) ),
	'collage-freeform' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'freeform', 'collage_count' => '7', 'lightbox' => '1' ) ),
	// Overlap: Freeform's photos over one another, each on its layer; with a shadow (it shows which lies on top).
	'collage-overlap'  => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '7', 'lightbox' => '1', 'image_shadow' => '1', 'image_shadow_y' => '8', 'image_shadow_blur' => '16', 'image_shadow_color' => 'rgba(0,0,0,0.45)' ) ),
	// Overlap set by hand: two photos, the first one's right part over the second (its layer higher); and the other way round.
	'collage-overlap-set' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'lightbox' => '1', 'collage_cuts' => 'overlap:1.6;0.1,0.1,0.8,0.8,1;0.6,0.1,0.8,0.8,0' ), 'photos' => 2 ),
	'collage-overlap-set-under' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'lightbox' => '1', 'collage_cuts' => 'overlap:1.6;0.1,0.1,0.8,0.8,0;0.6,0.1,0.8,0.8,1' ), 'photos' => 2 ),
	// Overlap set by hand in the middle of a wide frame (empty margins round the photos): Height "Auto"
	// fits the photos to the block, a Height in px the frame (its margins kept).
	'collage-overlap-auto' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'height_unit' => 'auto', 'collage_cuts' => 'overlap:1.8;0.4,0.3,0.6,0.4,1;0.7,0.05,0.7,0.85,0' ), 'photos' => 2 ),
	'collage-overlap-px' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'height' => '500', 'height_unit' => 'px', 'collage_cuts' => 'overlap:1.8;0.4,0.3,0.6,0.4,1;0.7,0.05,0.7,0.85,0' ), 'photos' => 2 ),
	// Overlap with a thick white border and large uneven corners, apart (collage-border.spec.js): no photo past the border.
	'collage-border' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'collage_cuts' => 'overlap:2.2;0.05,0.1,0.9,0.8,0;1.15,0.1,0.9,0.8,1', 'border_rounded' => '1', 'border_radius_linked' => '0', 'border_radius' => '12', 'border_radius_tr' => '100', 'border_radius_br' => '12', 'border_radius_bl' => '100', 'image_border' => '1', 'image_border_width' => '10', 'image_border_color' => '#ffffff' ), 'photos' => 2 ),
	// Tilted by Custom CSS, white captions on white borders (caption-cut.spec.js, no snapshots): no photo between the two.
	'caption-cut' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'collage_cuts' => 'overlap:2.2;0.05,0.1,0.9,0.8,0;1.15,0.1,0.9,0.8,1', 'border_rounded' => '1', 'border_radius' => '20', 'image_border' => '1', 'image_border_width' => '10', 'image_border_color' => '#ffffff', 'caption_bg' => '1', 'caption_bg_style' => 'solid', 'caption_bg_color' => '#ffffff', 'custom_css' => '{{slider}} .wp-swiper-collage__cell { transform: rotate(3deg); }' ), 'photos' => 2, 'captions' => true ),
	'caption-cut-swap' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'collage_cuts' => 'overlap:2.2;0.05,0.1,0.9,0.8,0;1.15,0.1,0.9,0.8,1', 'border_rounded' => '1', 'border_radius' => '20', 'image_border' => '1', 'image_border_width' => '10', 'image_border_color' => '#ffffff', 'caption_bg' => '1', 'caption_bg_style' => 'solid', 'caption_bg_color' => '#ffffff', 'collage_swap' => '1', 'collage_swap_delay' => '1000', 'collage_swap_speed' => '300' ), 'photos' => 4, 'captions' => true ),
	'caption-cut-down' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'collage_cuts' => 'overlap:2.2;0.05,0.1,0.9,0.8,0;1.15,0.1,0.9,0.8,1', 'border_rounded' => '1', 'border_radius' => '20', 'image_border' => '1', 'image_border_width' => '10', 'image_border_color' => '#ffffff', 'caption_bg' => '1', 'caption_bg_style' => 'solid', 'caption_bg_color' => '#ffffff', 'caption_orientation' => 'down' ), 'photos' => 2, 'captions' => true ),
	'caption-cut-turned' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'collage_cuts' => 'overlap:2.2;0.05,0.1,0.9,0.8,0;1.15,0.1,0.9,0.8,1', 'border_rounded' => '1', 'border_radius' => '20', 'image_border' => '1', 'image_border_width' => '10', 'image_border_color' => '#ffffff', 'caption_bg' => '1', 'caption_bg_style' => 'solid', 'caption_bg_color' => '#ffffff', 'collage_rotate' => '12' ), 'photos' => 2, 'captions' => true ),
	'caption-see-through' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '2', 'collage_cuts' => 'overlap:2.2;0.05,0.1,0.9,0.8,0;1.15,0.1,0.9,0.8,1', 'border_rounded' => '1', 'border_radius' => '20', 'image_border' => '1', 'image_border_width' => '10', 'image_border_color' => '#ffffff', 'caption_bg' => '1', 'caption_bg_style' => 'solid', 'caption_bg_color' => 'rgba(255,255,255,0.7)', 'custom_css' => '{{slider}} .wp-swiper-collage__cell { transform: rotate(3deg); }' ), 'photos' => 2, 'captions' => true ),
	// Overlap turned (Rotation): where it is, as large as fits.
	'collage-overlap-rotate' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'overlap', 'collage_count' => '6', 'collage_rotate' => '-15', 'lightbox' => '1' ) ),
	'collage-grid'     => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'lightbox' => '1' ) ),
	'collage-masonry'  => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'masonry', 'lightbox' => '1' ) ),
	'collage-justified' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'justified', 'lightbox' => '1' ) ),
	'collage-random'   => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'random', 'lightbox' => '1' ) ),
	'collage-feature'  => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'feature-left', 'lightbox' => '1' ) ),
	// More places than photos (order-repeats.spec.js, no snapshots): 5 places, 2 photos.
	'collage-few' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'feature-center', 'height' => '480' ), 'photos' => 2 ),
	// Content in a place: an image over text in one place instead of a photo.
	// A template of 5 places with 2 photos (repeated): Content in a place dragged past them in the preview.
	'collage-content-few' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'feature-center', 'collage_content' => '1', 'collage_content_place' => '1', 'collage_content_text' => '<p>Hi</p>', 'collage_content_bg' => 'rgba(30,60,90,1)', 'height' => '480' ), 'photos' => 2 ),
	'collage-content'  => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'collage_count' => '6', 'collage_content' => '1', 'collage_content_place' => '2', 'collage_content_place_mobile' => '1', 'collage_content_image' => '{image}', 'collage_content_text' => '<p><strong>Our work</strong></p><p>Photos from the last season.</p>', 'height' => '480', 'image_border' => '1', 'lightbox' => '1' ) ),
	// Turned, the text too long for the place: upright, cut at a word.
	'collage-content-scatter' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'scatter', 'collage_count' => '6', 'collage_rotate' => '14', 'collage_content' => '1', 'collage_content_place' => '1', 'collage_content_text' => '<p>' . str_repeat( 'A long text that does not fit in its place. ', 30 ) . '</p>', 'collage_content_bg' => 'rgba(30,60,90,1)', 'lightbox' => '1' ) ),
	// Turned, "Turn with the collage": tilted with it, filling its place.
	'collage-content-turn' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'collage_count' => '6', 'collage_rotate' => '12', 'collage_content' => '1', 'collage_content_place' => '2', 'collage_content_turn' => '1', 'collage_content_text' => '<p><strong>Our work</strong></p>', 'collage_content_bg' => 'rgba(30,60,90,1)', 'height' => '480' ) ),
	// A shortcode in it (fixture.php: a form whose script marks it once the page is there).
	'collage-content-shortcode' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'collage_count' => '6', 'collage_content' => '1', 'collage_content_place' => '3', 'collage_content_text' => '<p>' . str_repeat( 'Write to us. ', 40 ) . '</p>[wp_swiper_fixture_form]', 'height' => '420', 'lightbox' => '1' ) ),
	// Masonry on desktop (no content there), Grid on mobile: each photo once on both.
	'collage-content-masonry' => array(
		'settings' => array( 'effect' => 'collage', 'collage_layout' => 'masonry', 'collage_layout_mobile' => 'grid', 'collage_count' => '10', 'collage_content' => '1', 'collage_content_text' => '<p>Hello</p>' ),
		'photos'   => 4,
	),
	'collage-content-feature' => array( 'settings' => array( 'effect' => 'collage', 'collage_layout' => 'feature-left', 'collage_content' => '1', 'collage_content_place' => '1', 'collage_content_text' => '<p>The big place</p>', 'collage_content_valign' => 'bottom', 'lightbox' => '1' ) ),
	'art-ring'         => array( 'settings' => array( 'effect' => 'art', 'art_style' => 'ring', 'lightbox' => '1' ) ),
	// Content in a window in the middle circle (the "+ text" Styles until 3.4).
	'art-ring-content' => array( 'settings' => array( 'effect' => 'art', 'art_style' => 'ring', 'art_content' => '1', 'art_content_text' => '<p>Hello</p>', 'lightbox' => '1' ) ),
	// The same, swapping "the middle photo": with the content there, any photo swaps.
	'art-ring-content-swap' => array( 'settings' => array( 'effect' => 'art', 'art_style' => 'ring', 'art_ring_count' => '4', 'art_content' => '1', 'art_content_text' => '<p>Hello</p>', 'art_swap' => '1', 'art_swap_target' => 'middle', 'art_swap_delay' => '1000', 'art_swap_speed' => '100' ) ),
	'art-grid-circle'  => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'grid-circle', 'lightbox' => '1' ),
		'photos'   => 10,
	),
	// Content in a window in the circle: its text cut with an ellipsis where it does not fit.
	'art-grid-circle-content' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'grid-circle', 'art_content' => '1', 'art_content_text' => '<h3>Hello</h3><p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris.</p>', 'lightbox' => '1' ),
		'photos'   => 10,
	),
	// A square over the grid's middle: the cells cut by it (an L at a corner, a notch at a side).
	'art-grid-square' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'grid-square', 'lightbox' => '1' ),
		'photos'   => 10,
	),
	// In the square, in the third window on mobile (a cell of the grid).
	'art-grid-square-content' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'grid-square', 'art_content' => '1', 'art_content_window_mobile' => '3', 'art_content_text' => '<h3>Hello</h3><p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>', 'lightbox' => '1' ),
		'photos'   => 10,
	),
	// SVG shape (tests/data/ex-3.svg), Content in a window: an image over text in
	// its second window instead of a photo, its first on mobile.
	'art-shape-content' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'shape', 'art_shape' => file_get_contents( dirname( __DIR__ ) . '/data/ex-3.svg' ), 'art_height' => '420', 'art_content' => '1', 'art_content_window' => '2', 'art_content_window_mobile' => '1', 'art_content_image' => '{image}', 'art_content_text' => '<p><strong>Hello</strong> from a window of the shape. ' . str_repeat( 'More text than it can hold in it, so that it is cut at a word. ', 24 ) . '</p>', 'art_content_bg' => 'rgba(30,60,90,1)', 'image_gradient_on' => '1', 'lightbox' => '1' ),
	),
	// More windows than photos (order-repeats.spec.js, no snapshots): 16 windows, 4 photos.
	'art-shape-many' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'shape', 'art_shape' => file_get_contents( dirname( __DIR__ ) . '/data/grid-16.svg' ), 'art_height' => '480' ),
		'photos'   => 4,
	),
	// SVG shape of 16 windows (tests/data/grid-16.svg) and 4 photos: Content in a
	// window dragged past them in the preview (art-content.spec.js).
	'art-shape-content-many' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'shape', 'art_shape' => file_get_contents( dirname( __DIR__ ) . '/data/grid-16.svg' ), 'art_height' => '480', 'art_content' => '1', 'art_content_window' => '1', 'art_content_text' => '<p>Hi</p>', 'art_content_bg' => 'rgba(30,60,90,1)' ),
		'photos'   => 4,
	),
	// Grid shapes, the default layout (4 x 4, two of its shapes circles).
	'art-grid-shapes' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'grid-shapes', 'art_rounded' => '1', 'lightbox' => '1' ),
		'photos'   => 10,
	),
	// Grid shapes, Content in a window: the second shape (the first on mobile).
	'art-grid-shapes-content' => array( 'settings' => array( 'effect' => 'art', 'art_style' => 'grid-shapes', 'art_rounded' => '1', 'art_content' => '1', 'art_content_window' => '2', 'art_content_window_mobile' => '1', 'art_content_text' => '<p>Hello shapes</p>', 'art_content_bg' => 'rgba(30,60,90,1)', 'lightbox' => '1' ) ),
	// Grid shapes as its block's background: it fills the block behind its content.
	'art-grid-shapes-background' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'grid-shapes', 'art_rounded' => '1', 'background' => '1', 'background_class' => 'fixture-bg', 'background_overlay_color' => 'rgba(0,0,0,0.3)' ),
		'photos'   => 10,
		'block'    => true,
	),
	// Text mask (drawn by Art): one photo through the letters, a strip under each.
	// Plain fonts (Georgia, Arial Black): the same on any theme.
	'art-text-mask'      => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'LAHORE', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'art_height' => '520', 'lightbox' => '1' ) + $shadow,
		'photos'   => 3,
	),
	// Strips off (text-mask.spec.js): the letters alone, as large as the block
	// allows (Letter size Auto), at their Text position (right: Left, left:
	// Right); -center, -middle: Letter alignment Center.
	'art-text-mask-bare' => array( 'settings' => array( 'effect' => 'text-mask', 'text_mask_title' => 'LAHORE', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'text_mask_gap' => '12', 'art_height' => '300', 'lightbox' => '1' ), 'photos' => 1 ),
	'art-text-mask-bare-right' => array( 'settings' => array( 'effect' => 'text-mask', 'text_mask_title' => 'LAHORE', 'text_mask_direction' => 'right', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'art_height' => '640', 'lightbox' => '1' ), 'photos' => 1 ),
	'art-text-mask-bare-left' => array( 'settings' => array( 'effect' => 'text-mask', 'text_mask_title' => 'LAHORE', 'text_mask_direction' => 'left', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'art_height' => '640', 'lightbox' => '1' ), 'photos' => 1 ),
	'art-text-mask-bare-center' => array( 'settings' => array( 'effect' => 'text-mask', 'text_mask_title' => 'LAHORE', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'text_mask_align_v' => 'center', 'art_height' => '500', 'lightbox' => '1' ), 'photos' => 1 ),
	'art-text-mask-bare-up' => array( 'settings' => array( 'effect' => 'text-mask', 'text_mask_title' => 'LAHORE', 'text_mask_direction' => 'up', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'art_height' => '500', 'lightbox' => '1' ), 'photos' => 1 ),
	// Letter alignment Center with strips (Text position Left): the letters on one middle line, each strip from where its letter ends.
	'art-text-mask-right-center' => array( 'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_title' => 'Text', 'text_mask_direction' => 'right', 'text_mask_align_h' => 'center', 'text_mask_font' => 'sans', 'text_mask_weight' => '700', 'art_height' => '640', 'lightbox' => '1' ), 'photos' => 1 ),
	'art-text-mask-bare-middle' => array( 'settings' => array( 'effect' => 'text-mask', 'text_mask_title' => 'LAHORE', 'text_mask_direction' => 'right', 'text_mask_align_h' => 'center', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'art_height' => '640', 'lightbox' => '1' ), 'photos' => 1 ),
	// Text position Bottom: the word across at the bottom, the strips going up.
	'art-text-mask-up' => array( 'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'LAHORE', 'text_mask_direction' => 'up', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'text_mask_rounded' => '1', 'art_height' => '520', 'lightbox' => '1' ), 'photos' => 1 ),
	'art-text-mask-sans' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'WP SWIPER', 'text_mask_font' => 'sans', 'text_mask_strip_width' => 'letter', 'text_mask_strips' => 'middle', 'text_mask_gap' => '6', 'text_mask_size' => '45', 'art_height' => '360', 'lightbox' => '1' ),
		'photos'   => 1,
	),
	// A photo in each letter (as many photos as letters).
	'art-text-mask-each' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'LAHORE', 'text_mask_photos' => 'each', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'art_height' => '520', 'lightbox' => '1' ),
		'photos'   => 6,
	),
	// The letters one under another, the strips going out to the right (all as
	// wide), or to the left (each as its letter).
	'art-text-mask-right' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'LAHORE', 'text_mask_direction' => 'right', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'art_height' => '640', 'lightbox' => '1' ),
		'photos'   => 3,
	),
	'art-text-mask-left' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'WP SWIPER', 'text_mask_direction' => 'left', 'text_mask_font' => 'sans', 'text_mask_strip_width' => 'letter', 'text_mask_strips' => 'sides', 'art_height' => '640', 'lightbox' => '1' ),
		'photos'   => 1,
	),
	// A font by name (Impact: on every Windows computer).
	'art-text-mask-name' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'LAHORE', 'text_mask_font' => 'name', 'text_mask_font_name' => 'Impact', 'text_mask_weight' => '400', 'art_height' => '520', 'lightbox' => '1' ),
		'photos'   => 1,
	),
	// Letter size Auto (the default): the word as wide as the stage.
	'art-text-mask-auto' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_title' => 'LAHORE', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'art_height' => '520', 'lightbox' => '1' ),
		'photos'   => 1,
	),
	// Stretch letters: held low by Letter size, widened to fill their columns.
	'art-text-mask-stretch' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_size' => '25', 'text_mask_stretch' => '1', 'text_mask_title' => 'WIDE', 'text_mask_font' => 'sans', 'art_height' => '420', 'lightbox' => '1' ),
		'photos'   => 1,
	),
	// Strips into letters: as art-text-mask, the strips 20% into their letters.
	'art-text-mask-join' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'LAHORE', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'text_mask_join' => '20', 'art_height' => '520', 'lightbox' => '1' ) + $shadow,
		'photos'   => 1,
	),
	// Rounded corners: the strips' far ends, 30px (on mobile: half the strip at most).
	'art-text-mask-rounded' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'LAHORE', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'text_mask_strips' => 'equal', 'text_mask_rounded' => '1', 'text_mask_radius' => '30', 'art_height' => '520', 'lightbox' => '1' ),
		'photos'   => 1,
	),
	// Gradient: over the photo in the letters and strips, one across the word.
	'art-text-mask-gradient' => array(
		'settings' => array( 'effect' => 'text-mask', 'text_mask_strips_on' => '1', 'text_mask_size_unit' => '%', 'text_mask_title' => 'LAHORE', 'text_mask_font' => 'serif', 'text_mask_weight' => '900', 'image_gradient_on' => '1', 'image_gradient' => 'linear;left;rgba(255,0,128,0.6)@0;rgba(0,96,255,0.6)@100', 'art_height' => '520', 'lightbox' => '1' ),
		'photos'   => 1,
	),
	// A ring as its block's background, its proportions kept: filling the
	// block (Cover) at the right on desktop, all of it (Contain) at the top on mobile.
	// A background with Image shadow (Collage and Art keep it there).
	'collage-background-shadow' => array(
		'settings' => array( 'effect' => 'collage', 'collage_layout' => 'grid', 'collage_gap' => '20', 'background' => '1', 'background_class' => 'fixture-bg', 'height_unit' => 'auto', 'image_shadow' => '1', 'image_shadow_y' => '8', 'image_shadow_blur' => '16', 'image_shadow_color' => 'rgba(0,0,0,0.6)' ),
		'block'    => true,
	),
	'art-grid-background-shadow' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'grid-shapes', 'background' => '1', 'background_class' => 'fixture-bg', 'image_shadow' => '1', 'image_shadow_y' => '8', 'image_shadow_blur' => '16', 'image_shadow_color' => 'rgba(0,0,0,0.6)' ),
		'block'    => true,
	),
	'art-ring-background' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'ring', 'art_rounded' => '1', 'background' => '1', 'background_class' => 'fixture-bg', 'art_bg_size' => 'cover', 'art_bg_position' => 'right center', 'art_bg_size_mobile' => 'contain', 'art_bg_position_mobile' => 'center top' ),
		'photos'   => 8,
		'block'    => true,
	),
	// Shapes that turn in (L shapes) and one round a hole (with a shape in
	// it), one photo through all of them, stretched to a wide stage.
	'art-grid-shapes-one' => array(
		'settings' => array( 'effect' => 'art', 'art_style' => 'grid-shapes', 'art_cells_columns' => '5', 'art_cells_rows' => '4', 'art_cells' => '5x4:0,0,0,0,1,0,2,2,0,1,0,2,2,0,3,0,0,0,0,3;2=40', 'art_height' => '420', 'art_gap' => '10', 'art_rounded' => '1', 'art_radius' => '30', 'art_shape_target' => 'one', 'lightbox' => '1' ),
		'photos'   => 4,
	),
	// Lanes (2026-12-01, the audit): rows of photos moving in a loop, each the other way to its
	// neighbours, the stage tilted; columns upright. No snapshots: they move (lanes.spec.js).
	'lanes' => array(
		'settings' => array( 'effect' => 'lanes', 'lanes_count' => '3', 'lanes_tilt' => '-8', 'lanes_speed' => '120', 'lanes_alternate' => '1', 'lanes_pause' => '1', 'height' => '420', 'lightbox' => '1' ),
		'photos'   => 6,
	),
	'lanes-columns' => array(
		'settings' => array( 'effect' => 'lanes', 'lanes_orientation' => 'columns', 'lanes_count' => '3', 'lanes_count_mobile' => '2', 'lanes_tilt' => '0', 'lanes_ratio' => '3-4', 'lanes_direction' => 'reverse', 'height' => '480' ),
		'photos'   => 6,
	),
	// Drift: photos of different sizes drifting across, the far ones smaller,
	// darker and slower; more photos than in view (each in turn). No snapshots:
	// they move (drift.spec.js). The same places on every visit (not shuffled).
	'drift' => array(
		'settings' => array( 'effect' => 'drift', 'drift_count' => '6', 'drift_speed' => '120', 'drift_depth' => '80', 'drift_size' => '160', 'drift_slow' => '1', 'drift_shuffle' => '0', 'height' => '420', 'lightbox' => '1' ),
		'photos'   => 10,
	),
	'drift-reverse' => array(
		'settings' => array( 'effect' => 'drift', 'drift_count' => '8', 'drift_count_mobile' => '4', 'drift_direction' => 'reverse', 'drift_speed' => '90', 'drift_ratio' => '1-1', 'drift_depth' => '0', 'drift_slow' => '0', 'height' => '360' ),
		'photos'   => 6,
	),
);
