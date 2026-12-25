<?php
/**
 * Slider settings schema: single source of truth for the admin form,
 * sanitization and the front-end config.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/trait-wp-swiper-settings-migrations.php';
require_once __DIR__ . '/trait-wp-swiper-settings-legacy.php';
require_once __DIR__ . '/trait-wp-swiper-settings-sanitize.php';
require_once __DIR__ . '/trait-wp-swiper-settings-sanitize-collage.php';
require_once __DIR__ . '/trait-wp-swiper-settings-sanitize-text.php';
require_once __DIR__ . '/trait-wp-swiper-settings-text.php';
require_once __DIR__ . '/trait-wp-swiper-settings-button.php';
require_once __DIR__ . '/trait-wp-swiper-settings-media.php';
require_once __DIR__ . '/trait-wp-swiper-settings-box.php';
require_once __DIR__ . '/trait-wp-swiper-settings-effects.php';
require_once __DIR__ . '/trait-wp-swiper-settings-layout.php';
require_once __DIR__ . '/trait-wp-swiper-settings-values.php';
require_once __DIR__ . '/trait-wp-swiper-settings-upgrade.php';

class WP_Swiper_Settings {

	use WP_Swiper_Settings_Migrations;
	use WP_Swiper_Settings_Legacy;
	use WP_Swiper_Settings_Sanitize;
	use WP_Swiper_Settings_Sanitize_Collage;
	use WP_Swiper_Settings_Sanitize_Text;
	use WP_Swiper_Settings_Text;
	use WP_Swiper_Settings_Button;
	use WP_Swiper_Settings_Media;
	use WP_Swiper_Settings_Box;
	use WP_Swiper_Settings_Effects;
	use WP_Swiper_Settings_Layout;
	use WP_Swiper_Settings_Values;
	use WP_Swiper_Settings_Upgrade;

	const POST_TYPE     = 'wp_swiper';

	/**
	 * Who always may do everything with WP Swiper and alone sets what the
	 * other roles may (Relevant Slider → Settings, WP_Swiper_Roles): those who
	 * manage the site. A check of what a role was given is one of
	 * WP_Swiper_Roles' capabilities (EDIT, CREATE, DELETE, WPBAKERY), or the
	 * post type's own. Visitors see the sliders on the pages as ever.
	 */
	const CAPABILITY = 'manage_options';
	const META_SLIDES   = '_wp_swiper_slides';
	const META_SETTINGS = '_wp_swiper_settings';

	/**
	 * The longest Custom CSS kept, in characters (sanitize_css()).
	 */
	const CUSTOM_CSS_MAX = 20000;

	/**
	 * The longest slide Label (characters): a word or two under its bar.
	 */
	const LABEL_MAX = 60;

	/**
	 * Effects that always show exactly one slide.
	 */
	const SINGLE_SLIDE_EFFECTS = array( 'fade', 'cube', 'flip', 'cards', 'creative', 'thumbs', 'collage' );

	/**
	 * Effects that can be the background of their parent block ("Use as
	 * background"); Art: a grid stretches to the block, a ring or SVG shape is
	 * placed in it (Background size and position, WP_Swiper_Art::render()).
	 */
	const BACKGROUND_EFFECTS = array( 'slide', 'fade', 'lanes', 'drift', 'collage', 'art' );

	/**
	 * Effects with a main image that can zoom ("Zoom the main image"); Slide
	 * only with one slide in view or the wider active slide (is_zoom()).
	 */
	const ZOOM_EFFECTS = array( 'slide', 'fade', 'cube', 'flip', 'creative', 'cards', 'thumbs' );

	/**
	 * The collage's template Styles: places of fixed proportions (collage.js
	 * COLLAGE_TEMPLATES), resized in the preview by dragging the lines between
	 * them (collage_cuts).
	 */
	const COLLAGE_TEMPLATES = array( 'feature-left', 'feature-center', 'mosaic', 'banner' );

	/**
	 * The collage's Scattered Style: a photo in the middle and arms of photos
	 * around it (collage.js scatterLayout()), resized in the preview by
	 * dragging the photos' outer edges; its sizes kept in collage_cuts too.
	 */
	const COLLAGE_SCATTER = 'scatter';

	/**
	 * The collage's Freeform Style: each photo where it was put, as large as
	 * it was made (collage.js freeLayout(): at random until set in the
	 * preview), never over another; kept in collage_cuts too.
	 */
	const COLLAGE_FREEFORM = 'freeform';

	/**
	 * The collage's Overlap Style: Freeform's photos over one another, each
	 * place on a layer of its own (collage.js freeLayout(), then by hand in
	 * the preview); kept in collage_cuts too, "overlap:" and its places with
	 * their layers (sanitize_freeform()).
	 */
	const COLLAGE_OVERLAP = 'overlap';

	/**
	 * Effects whose photos can have a shadow (Image shadow): those where they
	 * stand apart, Fade and Thumbnails, one photo framed by it, and Flip, its
	 * card turning with it (see shadow() for the rest of the conditions).
	 */
	const SHADOW_EFFECTS = array( 'slide', 'fade', 'coverflow', 'flip', 'cards', 'creative', 'thumbs', 'lanes', 'drift', 'collage', 'art', 'text-mask' );

	/**
	 * Of those, the ones that keep it as a background (Use as background): their
	 * photos stand apart there too (a sliders' photo fills the block).
	 */
	const SHADOW_BACKGROUND_EFFECTS = array( 'lanes', 'drift', 'collage', 'art' );

	/**
	 * Effects whose photos can zoom under the pointer (Zoom on hover): not
	 * those that turn in 3D (Cube, Flip, Coverflow, Cards).
	 */
	const HOVER_ZOOM_EFFECTS = array( 'slide', 'fade', 'creative', 'thumbs', 'lanes', 'drift', 'collage', 'art', 'text-mask' );

	/**
	 * Effects whose photos can have a Gradient over them: all of them (a
	 * slider's and collage's each photo, Art's and Text mask's whole shape).
	 */
	const GRADIENT_EFFECTS = array( 'slide', 'fade', 'cube', 'coverflow', 'flip', 'cards', 'creative', 'thumbs', 'lanes', 'drift', 'collage', 'art', 'text-mask' );

	/**
	 * The CSS a caption's or description's markup may keep (its editor's: a
	 * color, underline, alignment): sanitize_rich_text().
	 */
	const TEXT_STYLES = array( 'color', 'text-decoration', 'text-decoration-line', 'text-align' );

	/**
	 * The column widths a saved grid's square photos are measured for
	 * (merge_art_height()): a typical desktop, tablet and phone.
	 */
	const OLD_ART_WIDTHS = array(
		'desktop' => 1200,
		'tablet'  => 768,
		'mobile'  => 390,
	);

	/**
	 * The phone's own defaults until version 7 (the field's mobile value then
	 * started as this, not inheriting): field => value.
	 */
	const OLD_MOBILE_DEFAULTS = array(
		'description_lightbox_width' => 100,
		'collage_layout'             => 'masonry',
		'collage_count'              => 4,
		'collage_columns'            => 2,
		'collage_row_height'         => 140,
		'collage_gap'                => 6,
		'active_width'               => 70,
		'thumbs_per_view'            => 4,
	);

	/**
	 * Field definitions grouped into sections (includes/settings-fields.php),
	 * Art's own after them.
	 *
	 * @return array
	 */
	public static function fields() {
		$fields = require __DIR__ . '/settings-fields.php';
		// Art: its own settings, kept apart (class-wp-swiper-art.php).
		return $fields + WP_Swiper_Art::fields();
	}

	/**
	 * What each effect can do, a few points each, and a line for every
	 * effect (includes/effect-notes.php), for the box under the settings menu.
	 *
	 * @return array { effects: effect => string[], all: string }
	 */
	public static function effect_notes() {
		return require __DIR__ . '/effect-notes.php';
	}

	/**
	 * Pages of the settings menu, in its order. Advanced's own fields are
	 * always in view beside the menu; a page shows the fields of its section
	 * (Layout, Caption, Button) or those of Advanced given its name as `panel`.
	 *
	 * @return array page => [ title, dashicon ].
	 */
	public static function pages() {
		return array(
			'lightbox'    => array( __( 'Lightbox', 'wp-swiper' ), 'dashicons-format-gallery' ),
			'controls'    => array( __( 'Controls', 'wp-swiper' ), 'dashicons-leftright' ),
			'layout'      => array( __( 'Layout', 'wp-swiper' ), 'dashicons-layout' ),
			// The Thumbnails effect's strip (its menu item shows for that effect only).
			'thumbs'      => array( __( 'Thumbnails', 'wp-swiper' ), 'dashicons-images-alt2' ),
			'caption'     => array( __( 'Caption', 'wp-swiper' ), 'dashicons-editor-textcolor' ),
			// The slides' descriptions, under the slider or on them.
			'description' => array( __( 'Description', 'wp-swiper' ), 'dashicons-text-page' ),
			// The slides' buttons, under both: the menu in the order they show in.
			'button'      => array( __( 'Button', 'wp-swiper' ), 'dashicons-button' ),
			// Video slides (its menu item shows while the slider has one).
			'video'       => array( __( 'Video', 'wp-swiper' ), 'dashicons-video-alt3' ),
			// The outer block's class and id.
			'attributes'  => array( __( 'Custom', 'wp-swiper' ), 'dashicons-editor-code' ),
		);
	}

	/**
	 * The blocks some pages of the menu are in: a title over each and its
	 * fields in this order (admin.js hides a block with none of them shown).
	 * A field of such a page in no block would come after them.
	 *
	 * @return array page => [ block => [ 'title' => string, 'fields' => string[] ] ]
	 */
	public static function blocks() {
		$blocks = require __DIR__ . '/settings-blocks.php';
		// Art: its blocks first on its pages (class-wp-swiper-art.php).
		foreach ( WP_Swiper_Art::blocks() as $page => $art_blocks ) {
			$blocks[ $page ] = $art_blocks + $blocks[ $page ];
		}
		// Layout: one order for every effect (each sees only the blocks with
		// its fields): its main block (Effect, Lanes, Drift, Arrangement, Art /
		// Text mask), Size, its own blocks, then Look, Zoom and Background.
		$layout = array();
		foreach ( array( 'effect', 'lanes', 'drift', 'arrangement', 'art', 'size', 'collage_content', 'slides' ) as $name ) {
			$layout[ $name ] = $blocks['layout'][ $name ];
		}
		$blocks['layout'] = $layout + $blocks['layout'];
		return $blocks;
	}

	/**
	 * Storage keys of a field per device. Responsive fields keep tablet and
	 * mobile values under suffixed keys; '' there means "inherit".
	 *
	 * @param string $key   Field name.
	 * @param array  $field Field definition.
	 * @return array device => storage key.
	 */
	public static function device_keys( $key, $field ) {
		if ( empty( $field['responsive'] ) ) {
			return array( 'desktop' => $key );
		}
		return array(
			'desktop' => $key,
			'tablet'  => $key . '_tablet',
			'mobile'  => $key . '_mobile',
		);
	}

	/**
	 * @return array Default values keyed by storage key.
	 */
	public static function defaults() {
		$defaults = array();
		foreach ( self::fields() as $key => $field ) {
			foreach ( self::device_keys( $key, $field ) as $device => $storage_key ) {
				if ( 'desktop' === $device ) {
					$defaults[ $storage_key ] = $field['default'];
				} else {
					$defaults[ $storage_key ] = isset( $field['device_defaults'][ $device ] ) ? $field['device_defaults'][ $device ] : '';
				}
			}
		}
		return $defaults;
	}

	/**
	 * Value of a responsive field on each device, with inheritance resolved
	 * (an empty tablet value takes desktop's, an empty mobile one tablet's).
	 *
	 * @param array  $settings Slider settings.
	 * @param string $key      Field name.
	 * @return array [ 'desktop' => v, 'tablet' => v, 'mobile' => v ]
	 */
	public static function responsive( $settings, $key ) {
		$desktop = $settings[ $key ];
		$tablet  = '' === $settings[ $key . '_tablet' ] ? $desktop : $settings[ $key . '_tablet' ];
		$mobile  = '' === $settings[ $key . '_mobile' ] ? $tablet : $settings[ $key . '_mobile' ];

		return array(
			'desktop' => $desktop,
			'tablet'  => $tablet,
			'mobile'  => $mobile,
		);
	}

	/**
	 * Saved settings merged over defaults.
	 *
	 * @param int $post_id Slider ID.
	 * @return array
	 */
	public static function get( $post_id ) {
		$saved = get_post_meta( $post_id, self::META_SETTINGS, true );
		$saved = is_array( $saved ) ? $saved : array();

		// A slider saved by an older version: its settings as they are now
		// (trait-wp-swiper-settings-upgrade.php, in this order).
		$saved = self::upgrade_oldest( $saved );
		$saved = self::upgrade_fields( $saved );
		$saved = self::upgrade_versions( $saved );
		$saved = self::upgrade_font_sizes( $saved );

		return self::upgrade_settings( wp_parse_args( $saved, self::defaults() ), $saved );
	}

}
