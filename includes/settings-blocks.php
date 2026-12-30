<?php
/**
 * The blocks some pages of the settings menu are in (WP_Swiper_Settings::blocks(),
 * which orders Layout's and puts Art's first): a title over each and its
 * fields in this order.
 *
 * @package WP_Swiper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'controls' => array(
		// Collage: the only block of this page it uses (admin.js).
		'swapping'         => array(
			'title'  => __( 'Photo swapping', 'wp-swiper' ),
			'fields' => array( 'collage_swap', 'collage_swap_delay', 'collage_swap_speed', 'collage_pause' ),
		),
		'movement'         => array(
			'title'  => __( 'Movement', 'wp-swiper' ),
			'fields' => array( 'speed', 'loop', 'mouse_drag', 'autoplay', 'autoplay_delay', 'pause_on_hover' ),
		),
		'navigation'       => array(
			'title'  => __( 'Arrows and keyboard', 'wp-swiper' ),
			'fields' => array( 'navigation', 'navigation_color', 'navigation_size', 'keyboard' ),
		),
		'pagination'       => array(
			'title'  => __( 'Pagination', 'wp-swiper' ),
			'fields' => array( 'pagination', 'pagination_position', 'pagination_position_vertical', 'pagination_placement', 'pagination_offset', 'pagination_width' ),
		),
		'pagination_style' => array(
			'title'  => __( 'Pagination style', 'wp-swiper' ),
			'fields' => array(
				'pagination_bullet_width',
				'pagination_bullet_height',
				'pagination_bullet_radius',
				'pagination_bullet_gap',
				'pagination_bullet_active',
				'pagination_fraction_size',
				'pagination_progress_labels',
				'pagination_progress_height',
				'pagination_progress_width',
				'pagination_progress_gap',
				'pagination_progress_font_size',
				'pagination_colors',
				'pagination_color',
				'pagination_inactive_color',
			),
		),
	),
	'layout'   => array(
		// The chosen effect's own settings (the others are hidden), its
		// style first: what follows depends on it.
		'effect'      => array(
			'title'  => __( 'Effect', 'wp-swiper' ),
			'fields' => array(
				'creative_style',
				'direction',
				'creative_neighbours',
				'creative_offset',
				'creative_scale',
				'creative_opacity',
				'thumbs_transition',
				'fade_transition',
				'fade_sweep_from',
				'fade_sweep_soft',
				'coverflow_rotate',
				'coverflow_depth',
				'coverflow_stretch',
				'coverflow_scale',
				'cube_shadow',
				'cube_shadow_offset',
				'cube_shadow_scale',
				'cube_shadow_color',
				'cube_slide_shadows',
				'cards_offset',
				'cards_tilt',
				'cards_rotate',
				'effect_shadows',
				'effect_shadow_color',
			),
		),
		// The Lanes effect's main block: how they run.
		'lanes'       => array(
			'title'  => __( 'Lanes', 'wp-swiper' ),
			'fields' => array( 'lanes_orientation', 'lanes_count', 'lanes_speed', 'lanes_direction', 'lanes_alternate', 'lanes_tilt', 'lanes_pause' ),
		),
		// The Drift effect's main block: how its photos drift.
		'drift'       => array(
			'title'  => __( 'Drift', 'wp-swiper' ),
			'fields' => array( 'drift_count', 'drift_speed', 'drift_direction', 'drift_depth', 'drift_slow', 'drift_shuffle' ),
		),
		'arrangement' => array(
			'title'  => __( 'Arrangement', 'wp-swiper' ),
			'fields' => array( 'collage_layout', 'collage_order', 'collage_count', 'collage_columns', 'collage_row_height', 'collage_row_exact', 'collage_rotate', 'collage_rotate_fit' ),
		),
		// Every effect's Height, Gap and Alignment, in this block and this
		// order (each effect sees its own fields: a slider's, the
		// Collage's, Art's, Text mask's), then the slider's image fit.
		'size'        => array(
			'title'  => __( 'Size', 'wp-swiper' ),
			'fields' => array( 'height', 'art_height', 'space_between', 'collage_gap', 'lanes_gap', 'art_gap', 'text_mask_gap', 'lanes_ratio', 'drift_size', 'drift_ratio', 'art_align', 'text_mask_align_v', 'text_mask_align_h', 'slide_ratio', 'slide_ratio_custom', 'slide_distribution', 'image_fit', 'image_position', 'image_align', 'image_align_vertical' ),
		),
		'slides'      => array(
			'title'  => __( 'Slides', 'wp-swiper' ),
			'fields' => array( 'slides_per_view', 'slides_per_group', 'auto_width', 'centered_slides', 'expand_active', 'active_width', 'marquee', 'marquee_speed', 'marquee_direction', 'marquee_separator', 'marquee_separator_image', 'marquee_separator_size', 'marquee_separator_spin', 'marquee_separator_color' ),
		),
		// Collage: a place with an image and text instead of a photo.
		'collage_content' => array(
			'title'  => __( 'Content in a place', 'wp-swiper' ),
			'fields' => array( 'collage_content', 'collage_content_place', 'collage_content_image', 'collage_content_image_size', 'collage_content_text', 'collage_content_font_size', 'collage_content_padding', 'collage_content_valign', 'collage_content_bg', 'collage_content_turn' ),
		),
		// Art's Rounded corners and Image border here too (its own fields,
		// where a slider's are), and Text mask's Rounded corners (its
		// strips'): the shadow under them on both.
		'look'        => array(
			'title'  => __( 'Look', 'wp-swiper' ),
			'fields' => array( 'border_rounded', 'border_radius', 'art_rounded', 'art_radius', 'text_mask_rounded', 'text_mask_radius', 'text_mask_corners', 'image_border', 'image_border_width', 'image_border_style', 'image_border_color', 'art_border', 'art_border_width', 'art_border_color', 'image_gradient_on', 'image_gradient', 'image_hover_zoom', 'image_shadow', 'image_shadow_x', 'image_shadow_y', 'image_shadow_blur', 'image_shadow_spread', 'image_shadow_color' ),
		),
		'zoom'        => array(
			'title'  => __( 'Zoom', 'wp-swiper' ),
			'fields' => array( 'zoom', 'zoom_direction', 'zoom_amount', 'zoom_origin', 'zoom_duration' ),
		),
		// Last: the slider behind its block's content, for the effects that
		// can be one (the block shows for them only); its settings under
		// the checkbox while it is on (admin.js).
		'background'  => array(
			'title'  => __( 'Background', 'wp-swiper' ),
			'fields' => array( 'background', 'background_class', 'art_bg_size', 'art_bg_position', 'background_controls', 'background_overlay_color' ),
		),
	),
	'thumbs'   => array(
		'placement' => array(
			'title'  => __( 'Placement', 'wp-swiper' ),
			'fields' => array( 'thumbs_position', 'thumbs_align', 'thumbs_spacing' ),
		),
		'size'      => array(
			'title'  => __( 'Size', 'wp-swiper' ),
			'fields' => array( 'thumbs_per_view', 'thumbs_height', 'thumbs_gap', 'thumbs_ratio', 'thumbs_ratio_custom' ),
		),
		'look'      => array(
			'title'  => __( 'Look', 'wp-swiper' ),
			'fields' => array( 'thumbs_opacity', 'thumbs_rounded', 'thumbs_radius', 'thumbs_border', 'thumbs_border_width', 'thumbs_border_color', 'thumbs_active_color' ),
		),
	),
	// Block names stay apart from the other pages' (data-block).
	'lightbox'    => array(
		'lightbox_main'         => array(
			'title'  => __( 'Lightbox', 'wp-swiper' ),
			'fields' => array( 'lightbox', 'lightbox_videos', 'lightbox_border_rounded', 'lightbox_radius' ),
		),
		// The Thumbnails effect's strip in it (the block shows for that effect only).
		'lightbox_thumbs'       => array(
			'title'  => __( 'Thumbnails', 'wp-swiper' ),
			'fields' => array( 'lightbox_thumbs', 'lightbox_thumbs_radius' ),
		),
		'lightbox_descriptions' => array(
			'title'  => __( 'Descriptions', 'wp-swiper' ),
			'fields' => array( 'description_lightbox', 'description_lightbox_place', 'description_lightbox_width', 'description_lightbox_max' ),
		),
	),
	'caption'     => array(
		'caption_text'       => array(
			'title'  => __( 'Text', 'wp-swiper' ),
			'fields' => array( 'caption_size', 'caption_color', 'art_caption_middle', 'caption_orientation', 'narrow_caption', 'caption_shadow' ),
		),
		'content_place'      => array(
			'title'  => __( 'Position on the slide', 'wp-swiper' ),
			'fields' => array( 'content_align', 'content_valign' ),
		),
		'caption_background' => array(
			'title'  => __( 'Background', 'wp-swiper' ),
			'fields' => array( 'caption_bg', 'caption_bg_style', 'caption_bg_color', 'caption_bg_gradient' ),
		),
	),
	'button'      => array(
		'button_look'   => array(
			'title'  => __( 'Style', 'wp-swiper' ),
			'fields' => array( 'button_style', 'button_shape', 'button_size' ),
		),
		'button_icons'  => array(
			'title'  => __( 'Icon', 'wp-swiper' ),
			'fields' => array( 'button_icon', 'button_icon_side' ),
		),
		'button_show'   => array(
			'title'  => __( 'Appearance', 'wp-swiper' ),
			'fields' => array( 'button_reveal' ),
		),
		'button_colors' => array(
			'title'  => __( 'Colors', 'wp-swiper' ),
			'fields' => array( 'button_color', 'button_color_hover', 'button_text_color', 'button_text_color_hover' ),
		),
	),
	'description' => array(
		'description_text'  => array(
			'title'  => __( 'Text', 'wp-swiper' ),
			'fields' => array( 'description_own_color', 'description_color' ),
		),
		'description_place' => array(
			'title'  => __( 'Placement and transition', 'wp-swiper' ),
			'fields' => array( 'description_place', 'description_always', 'description_offset', 'description_transition' ),
		),
	),
	// After the Posters block (the video slides' list, class-wp-swiper-admin.php).
	'video'       => array(
		'video_playback' => array(
			'title'  => __( 'Playback', 'wp-swiper' ),
			'fields' => array( 'video_autoplay', 'video_muted', 'video_loop', 'video_pause', 'video_wait' ),
		),
		'video_player'   => array(
			'title'  => __( 'Player', 'wp-swiper' ),
			'fields' => array( 'video_controls', 'video_preload' ),
		),
	),
	'attributes'  => array(
		'attributes' => array(
			'title'  => __( 'HTML attributes', 'wp-swiper' ),
			'fields' => array( 'css_class', 'css_id' ),
		),
		'custom_css' => array(
			'title'  => __( 'Code', 'wp-swiper' ),
			'fields' => array( 'custom_css' ),
		),
	),
);
