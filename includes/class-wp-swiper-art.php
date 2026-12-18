<?php
/**
 * The Art effect: photos in a shape of their own, picked from its Style
 * (Ring, more to come). Not a slider and kept apart from the others: its
 * settings are its own (art_*, Layout only), it has its own markup, script
 * (assets/js/art.js) and stylesheet (assets/css/art.css), loaded only where
 * an Art slider is shown. The rest of the plugin only lists it as an effect
 * and hands its rendering over here (WP_Swiper_Render::render_slider()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/trait-wp-swiper-art-cells.php';
require_once __DIR__ . '/trait-wp-swiper-art-sizes.php';
require_once __DIR__ . '/trait-wp-swiper-art-gradient.php';
require_once __DIR__ . '/trait-wp-swiper-art-parts.php';
require_once __DIR__ . '/trait-wp-swiper-art-render.php';
require_once __DIR__ . '/trait-wp-swiper-art-markup.php';

class WP_Swiper_Art {

	use WP_Swiper_Art_Cells;
	use WP_Swiper_Art_Sizes;
	use WP_Swiper_Art_Gradient;
	use WP_Swiper_Art_Parts;
	use WP_Swiper_Art_Render;
	use WP_Swiper_Art_Markup;

	const EFFECT = 'art';

	// Text mask: an effect of its own in the list, drawn here as a Style of
	// Art would be ('text', style_of()): its letters are its windows.
	const TEXT_EFFECT = 'text-mask';

	// The effects this class draws.
	const EFFECTS = array( self::EFFECT, self::TEXT_EFFECT );

	// art.js's parts, Style => file (assets/js/art-{file}.js): loaded after it
	// only where a slider has that Style (Text mask: Art's "text").
	const SCRIPTS = array(
		'grid-shapes' => 'cells',
		'text'        => 'text',
	);

	// Text mask: the most characters of its word.
	const TEXT_MAX = 24;

	// The photos' Gradient (as WoodMart's): "type;where;color@position;…",
	// see parse_gradient(). By default from pink to blue, half see-through.
	const GRADIENT_DEFAULT = 'linear;left;rgba(255,0,128,0.55)@0;rgba(0,96,255,0.55)@100';

	// The most color points of a gradient.
	const GRADIENT_STOPS = 10;

	/**
	 * Whether this class draws the slider (Art or Text mask).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_art( $settings ) {
		return isset( $settings['effect'] ) && in_array( $settings['effect'], self::EFFECTS, true );
	}

	/**
	 * Text mask: the letters of its word (its windows, in order), spaces left
	 * out; at least one.
	 *
	 * @param array $settings Slider settings.
	 * @return string[]
	 */
	public static function letters( $settings ) {
		$word    = isset( $settings['text_mask_title'] ) ? (string) $settings['text_mask_title'] : '';
		$letters = preg_split( '//u', $word, -1, PREG_SPLIT_NO_EMPTY );
		$letters = array_values(
			array_filter(
				is_array( $letters ) ? $letters : array(),
				function ( $letter ) {
					return '' !== trim( $letter );
				}
			)
		);
		return $letters ? $letters : array( 'T' );
	}


	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style( 'wp-swiper-art', WP_SWIPER_URL . 'assets/css/art.css', array(), wp_swiper_asset_version( 'assets/css/art.css' ) );
		WP_Swiper_Render::register_content();
		wp_register_script( 'wp-swiper-art', WP_SWIPER_URL . 'assets/js/art.js', array( 'wp-swiper-content' ), wp_swiper_asset_version( 'assets/js/art.js' ), true );
		// Its parts in files of their own, after it, only where a slider needs
		// them (render()): Grid shapes, Text mask (window.wpSwiperArtKit).
		foreach ( self::SCRIPTS as $style => $file ) {
			wp_register_script( 'wp-swiper-art-' . $file, WP_SWIPER_URL . 'assets/js/art-' . $file . '.js', array( 'wp-swiper-art' ), wp_swiper_asset_version( 'assets/js/art-' . $file . '.js' ), true );
		}
	}

	/**
	 * The styles of Art: the Style list (each with its own fields below).
	 *
	 * @return array value => label
	 */
	public static function styles() {
		return array(
			// A circle in the middle, the others around it in a ring (with an
			// opening at the bottom, if set). Content in a window: an image and/or
			// text in one of them (the middle one too) instead of a photo, as in
			// the grids and SVG shape (the "+ text" Styles until 3.4).
			'ring'      => __( 'Ring', 'wp-swiper' ),
			// A square grid (its Columns per device) with a circle over its
			// middle: the cells around it cut by it (those it covers left out).
			'grid-circle' => __( 'Grid + circle', 'wp-swiper' ),
			// The grid with a square over its middle instead: the cells around it
			// cut by it (an L at a corner, a notch at a side), its photo in it.
			'grid-square'      => __( 'Grid + square', 'wp-swiper' ),
			// A grid whose cells are joined into shapes in the preview (cells()):
			// each shape a window for a photo, its corners rounded outwards and,
			// where it turns in, inwards; drawn anew at any size (art.js), so it
			// stretches to the column and the Height.
			'grid-shapes'      => __( 'Grid shapes', 'wp-swiper' ),
			// The shapes of an SVG file, each a window for a photo
			// (WP_Swiper_Svg_Shape): the current one in the main window, the next
			// ones in the others, moving on window by window.
			'shape'       => __( 'SVG shape', 'wp-swiper' ),
		);
	}

	/**
	 * SVG shape: its windows for a page (WP_Swiper_Svg_Shape::frame()); null
	 * when no file was uploaded (or it had no shapes).
	 *
	 * @param array $settings Slider settings.
	 * @return array|null
	 */
	public static function shape( $settings ) {
		return self::shapes( $settings )['desktop'];
	}

	/**
	 * SVG shape per device: a file of its own on tablet and mobile, else the
	 * larger screen's (as a responsive setting); each as shape() gives it,
	 * null for none.
	 *
	 * @param array $settings Slider settings.
	 * @return array device => array|null
	 */
	public static function shapes( $settings ) {
		$values = array();
		$last   = '';
		foreach ( array( 'desktop' => 'art_shape', 'tablet' => 'art_shape_tablet', 'mobile' => 'art_shape_mobile' ) as $device => $key ) {
			$value             = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
			$last              = '' !== $value ? $value : $last;
			$values[ $device ] = $last;
		}
		$crop = empty( $settings['art_shape_margins'] );
		return array_map(
			function ( $value ) use ( $crop ) {
				$data = WP_Swiper_Svg_Shape::decode( $value );
				return $data ? WP_Swiper_Svg_Shape::frame( $data, $crop ) : null;
			},
			$values
		);
	}

	/**
	 * Styles to come: shown as greyed tiles, not to be chosen (nor saved: the
	 * Style keeps to styles()).
	 *
	 * @return array value => label
	 */
	public static function soon() {
		return array();
	}

	/**
	 * Whether a Style's first window is its middle one (Ring, Grid + circle,
	 * Grid + square), its main one (SVG shape) or first shape (Grid shapes):
	 * not Text mask's letters.
	 *
	 * @param string $style Style.
	 * @return bool
	 */
	public static function has_middle_photo( $style ) {
		// SVG shape: its main window; Grid shapes: its first shape.
		return in_array( $style, array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ), true );
	}

	/**
	 * Whether it is as wide as the column (the grids), not a square of its
	 * Size (the rings).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function is_wide( $settings ) {
		return in_array( self::style_of( $settings ), array( 'grid-circle', 'grid-square', 'grid-shapes', 'text' ), true );
	}

	/**
	 * Whether a Style's pieces are windows that change as the SVG shape's do
	 * (What changes, Appearance, One photo through all windows): SVG shape
	 * and Grid shapes; Text mask's letters too.
	 *
	 * @param string $style Style.
	 * @return bool
	 */
	public static function has_windows( $style ) {
		return in_array( $style, array( 'grid-shapes', 'shape', 'text' ), true );
	}

	/**
	 * Whether a Style can have Content in a window: Ring, Grid + circle,
	 * Grid + square, Grid shapes, SVG shape (not Text mask: its letters).
	 *
	 * @param string $style Style.
	 * @return bool
	 */
	public static function has_content( $style ) {
		return in_array( $style, array( 'ring', 'grid-circle', 'grid-square', 'grid-shapes', 'shape' ), true );
	}

	// Grid shapes: the most columns and rows.
	const CELLS_MAX = 12;

	/**
	 * The Style as drawn: a known one, else Ring.
	 *
	 * @param array $settings Slider settings.
	 * @return string
	 */
	public static function style_of( $settings ) {
		if ( isset( $settings['effect'] ) && self::TEXT_EFFECT === $settings['effect'] ) {
			return 'text';
		}
		$style = isset( $settings['art_style'] ) ? (string) $settings['art_style'] : '';
		return array_key_exists( $style, self::styles() ) ? $style : 'ring';
	}

	/**
	 * Art's settings, merged into WP_Swiper_Settings::fields(): for this
	 * effect only, named art_*; on the Layout page, but for Photo swapping on
	 * the Controls page. "styles": the Styles that use a field (admin.js
	 * shows it for those).
	 *
	 * @return array
	 */
	public static function fields() {
		return require __DIR__ . '/art-fields.php';
	}

	/**
	 * Art's blocks, per page (before the other effects' blocks there): its
	 * shape on the Layout page, the Ring's Opening and Content in a window
	 * blocks after it (its Rounded corners and Image border are in the Look block,
	 * where a slider's are, over the Image shadow: WP_Swiper_Settings::blocks()),
	 * Photo swapping on the Controls page.
	 *
	 * @return array page => [ block => [ 'title' => string, 'fields' => string[] ] ]
	 */
	public static function blocks() {
		return array(
			'layout'   => array(
				// Text mask's word here too (Strips go, Word, Photos): the block's
				// title says which (admin.js, `titles`). Height, Gap and Alignment
				// are in the Size block, as every effect's (WP_Swiper_Settings::blocks()).
				'art'        => array(
					'title'  => __( 'Art', 'wp-swiper' ),
					'titles' => array( self::TEXT_EFFECT => __( 'Text mask', 'wp-swiper' ) ),
					'fields' => array( 'art_style', 'text_mask_direction', 'text_mask_title', 'text_mask_photos', 'art_shape', 'art_shape_margins', 'art_cells_columns', 'art_cells_rows', 'art_ring_count', 'art_grid_count', 'art_grid_columns' ),
				),
				// Ring: its opening at the bottom and what is in it, a block of its own too.
				'art_opening' => array(
					'title'  => __( 'Opening', 'wp-swiper' ),
					'fields' => array( 'art_opening', 'art_ring_opening', 'art_opening_image', 'art_opening_image_size', 'art_opening_text', 'art_opening_font_size', 'art_opening_gap' ),
				),
				// A window with content instead of a photo (Ring, the grids, SVG
				// shape: has_content()), a block of its own.
				'art_content' => array(
					'title'  => __( 'Content in a window', 'wp-swiper' ),
					'fields' => array( 'art_content', 'art_content_window', 'art_content_image', 'art_content_image_size', 'art_content_text', 'art_content_font_size', 'art_content_padding', 'art_content_valign', 'art_content_bg' ),
				),
				// Text mask: its letters and its strips, blocks of their own (after
				// Art's own blocks, hidden there as these are for Art: right after
				// the word's block on screen).
				'text_letters' => array(
					'title'  => __( 'Letters', 'wp-swiper' ),
					'fields' => array( 'text_mask_font', 'text_mask_weight', 'text_mask_font_name', 'text_mask_size', 'text_mask_stretch' ),
				),
				'text_strips'  => array(
					'title'  => __( 'Strips', 'wp-swiper' ),
					'fields' => array( 'text_mask_strips_on', 'text_mask_strip_width', 'text_mask_join', 'text_mask_strips', 'text_mask_strip_min', 'text_mask_strip_max' ),
				),
			),
			// As the Collage's own (the same block and fields).
			'controls' => array(
				'art_swap' => array(
					'title'  => __( 'Photo swapping', 'wp-swiper' ),
					'fields' => array( 'art_swap', 'art_swap_target', 'art_shape_target', 'art_shape_appear', 'art_swap_delay', 'art_swap_speed', 'art_pause' ),
				),
			),
		);
	}
}
