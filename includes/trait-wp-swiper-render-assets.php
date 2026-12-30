<?php
/**
 * Which files a page gets: registering the scripts and styles, enqueuing
 * them for the sliders shown, and the styles printed in <head> for the
 * content (with those shown after it remembered, wp_swiper_late_styles).
 * Used by WP_Swiper_Render, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Assets {

	/**
	 * A stylesheet of the plugin's, enqueued; if <head> is out already,
	 * remembered for this page (remember_late_styles()).
	 *
	 * @param string $handle swiper | wp-swiper | wp-swiper-collage | wp-swiper-art.
	 */
	public static function style( $handle ) {
		// Printed in <head> already (the page's content has the slider): not late.
		$printed = wp_style_is( $handle, 'done' );
		wp_enqueue_style( $handle );
		if ( ! $printed && did_action( 'wp_head' ) ) {
			self::$late[ $handle ] = true;
		}
	}

	/**
	 * The page as remembered for its late stylesheets: a post, the front or
	 * blog page, a term's archive, a post type's; null for the rest (search,
	 * 404, dates...).
	 *
	 * @return string|null
	 */
	public static function late_key() {
		if ( is_singular() ) {
			return 'p' . get_queried_object_id();
		}
		if ( is_front_page() || is_home() ) {
			return 'home';
		}
		$object = get_queried_object();
		if ( $object instanceof WP_Term ) {
			return 't' . $object->term_id;
		}
		if ( is_post_type_archive() ) {
			$type = get_query_var( 'post_type' );
			return 'a' . sanitize_key( is_array( $type ) ? reset( $type ) : $type );
		}
		return null;
	}

	/**
	 * After the page (wp_footer): its late stylesheets kept for its next
	 * visits, written only when there is something new.
	 */
	public static function remember_late_styles() {
		$key  = self::late_key();
		$late = array_keys( self::$late );
		// Taken: the next page (or test) starts with none.
		self::$late = array();
		if ( ! $late || null === $key ) {
			return;
		}
		$map  = get_option( self::LATE_OPTION, array() );
		$map  = is_array( $map ) ? $map : array();
		$all  = isset( $map['*'] ) ? (array) $map['*'] : array();
		$own  = isset( $map[ $key ] ) ? (array) $map[ $key ] : array();
		$new  = array_diff( $late, $all, $own );
		if ( ! $new ) {
			return;
		}
		$map[ $key ] = array_values( array_unique( array_merge( $own, $new ) ) );
		// Many pages: a slider every page shows; then for all of them.
		$pages = array_diff_key( $map, array( '*' => true ) );
		if ( count( $pages ) > self::LATE_PAGES ) {
			$handles = $all;
			foreach ( $pages as $list ) {
				$handles = array_merge( $handles, (array) $list );
			}
			$map = array( '*' => array_values( array_unique( $handles ) ) );
		}
		update_option( self::LATE_OPTION, $map, true );
	}

	/**
	 * The stylesheets remembered for this page (and for every page), for <head>.
	 *
	 * @return string[]
	 */
	public static function late_styles() {
		$map = get_option( self::LATE_OPTION, array() );
		if ( ! is_array( $map ) || ! $map ) {
			return array();
		}
		$key     = self::late_key();
		$handles = isset( $map['*'] ) ? (array) $map['*'] : array();
		if ( null !== $key && isset( $map[ $key ] ) ) {
			$handles = array_merge( $handles, (array) $map[ $key ] );
		}
		return array_values( array_intersect( array_unique( $handles ), array( 'swiper', 'wp-swiper', 'wp-swiper-slider', 'wp-swiper-thumbs', 'wp-swiper-collage', 'wp-swiper-lanes', 'wp-swiper-drift', 'wp-swiper-art', 'wp-swiper-button' ) ) );
	}

	public static function register_assets() {
		// Art's stylesheet first: enqueued below for a page that has Art (one
		// not registered yet would be left out).
		WP_Swiper_Art::register_assets();
		self::register_styles();
		self::register_scripts();

		// Load the CSS in <head> when we already know the page uses a slider,
		// so there is no flash of unstyled images (Swiper's too, unless all of
		// them are Collages or Art). Otherwise the shortcode enqueues it on demand.
		$post = get_post();
		if ( is_singular() && $post && has_shortcode( $post->post_content, self::SHORTCODE ) ) {
			self::enqueue_head_styles( $post->post_content );
		}
		// Those a slider of this page needed after <head> before (remember_late_styles()).
		foreach ( self::late_styles() as $handle ) {
			wp_enqueue_style( $handle );
		}
	}

	/**
	 * The site's stylesheets (registered: what is enqueued depends on the
	 * sliders a page shows).
	 */
	private static function register_styles() {
		// Swiper on its own: only the sliders need it (enqueue()); a Collage or
		// Art loads it for its lightbox, when that first opens (frontend.js).
		wp_register_style( 'swiper', WP_SWIPER_URL . 'assets/vendor/swiper/swiper-bundle.min.css', array(), WP_SWIPER_SWIPER_VERSION );
		wp_register_style( 'wp-swiper', WP_SWIPER_URL . 'assets/css/frontend.css', array(), wp_swiper_asset_version( 'assets/css/frontend.css' ) );
		// The sliders' own rules (all but Collage and Art), after frontend's
		// (enqueue()); the Thumbnails effect's strip after those.
		wp_register_style( 'wp-swiper-slider', WP_SWIPER_URL . 'assets/css/slider.css', array( 'wp-swiper' ), wp_swiper_asset_version( 'assets/css/slider.css' ) );
		wp_register_style( 'wp-swiper-thumbs', WP_SWIPER_URL . 'assets/css/thumbs.css', array( 'wp-swiper-slider' ), wp_swiper_asset_version( 'assets/css/thumbs.css' ) );
		// The Collage effect's own files, after frontend's (enqueue_collage()).
		wp_register_style( 'wp-swiper-collage', WP_SWIPER_URL . 'assets/css/collage.css', array( 'wp-swiper' ), wp_swiper_asset_version( 'assets/css/collage.css' ) );
		// The Lanes effect's, after frontend's too (enqueue_lanes()).
		wp_register_style( 'wp-swiper-lanes', WP_SWIPER_URL . 'assets/css/lanes.css', array( 'wp-swiper' ), wp_swiper_asset_version( 'assets/css/lanes.css' ) );
		// The Drift effect's, after frontend's too (enqueue_drift()).
		wp_register_style( 'wp-swiper-drift', WP_SWIPER_URL . 'assets/css/drift.css', array( 'wp-swiper' ), wp_swiper_asset_version( 'assets/css/drift.css' ) );
		// The slides' buttons, a slider's or Art's (enqueue_buttons()).
		wp_register_style( 'wp-swiper-button', WP_SWIPER_URL . 'assets/css/button.css', array(), wp_swiper_asset_version( 'assets/css/button.css' ) );
	}

	/**
	 * The site's scripts and frontend.js's words.
	 */
	private static function register_scripts() {
		wp_register_script( 'swiper', WP_SWIPER_URL . 'assets/vendor/swiper/swiper-bundle.min.js', array(), WP_SWIPER_SWIPER_VERSION, true );
		wp_register_script( 'wp-swiper', WP_SWIPER_URL . 'assets/js/frontend.js', array(), wp_swiper_asset_version( 'assets/js/frontend.js' ), true );
		self::register_content();
		// The collage's layouts (just the numbers) before the collage itself.
		wp_register_script( 'wp-swiper-collage-layouts', WP_SWIPER_URL . 'assets/js/collage-layouts.js', array(), wp_swiper_asset_version( 'assets/js/collage-layouts.js' ), true );
		wp_register_script( 'wp-swiper-collage', WP_SWIPER_URL . 'assets/js/collage.js', array( 'wp-swiper', 'wp-swiper-content', 'wp-swiper-collage-layouts' ), wp_swiper_asset_version( 'assets/js/collage.js' ), true );
		// Only for a collage with opaque captions (enqueue_caption_cut()).
		wp_register_script( 'wp-swiper-caption-cut', WP_SWIPER_URL . 'assets/js/caption-cut.js', array( 'wp-swiper-collage' ), wp_swiper_asset_version( 'assets/js/caption-cut.js' ), true );
		wp_register_script( 'wp-swiper-lanes', WP_SWIPER_URL . 'assets/js/lanes.js', array( 'wp-swiper' ), wp_swiper_asset_version( 'assets/js/lanes.js' ), true );
		wp_register_script( 'wp-swiper-drift', WP_SWIPER_URL . 'assets/js/drift.js', array( 'wp-swiper' ), wp_swiper_asset_version( 'assets/js/drift.js' ), true );
		// The sliders themselves, after Swiper and frontend.js (enqueue()): a
		// page with only a Collage or Art does without them.
		wp_register_script( 'wp-swiper-slider', WP_SWIPER_URL . 'assets/js/slider.js', array( 'swiper', 'wp-swiper' ), wp_swiper_asset_version( 'assets/js/slider.js' ), true );
		// Only for a slider whose Direction differs between devices (slider_markup()).
		wp_register_script( 'wp-swiper-direction', WP_SWIPER_URL . 'assets/js/direction.js', array( 'wp-swiper-slider' ), wp_swiper_asset_version( 'assets/js/direction.js' ), true );
		wp_localize_script(
			'wp-swiper',
			'wpSwiperI18n',
			array(
				'dialog' => __( 'Image viewer', 'wp-swiper' ),
				'close'  => __( 'Close', 'wp-swiper' ),
				'prev'   => __( 'Previous image', 'wp-swiper' ),
				'next'   => __( 'Next image', 'wp-swiper' ),
				// Swiper's files, for a lightbox opened where no slider loaded them.
				'swiper' => array(
					'js'  => add_query_arg( 'ver', WP_SWIPER_SWIPER_VERSION, WP_SWIPER_URL . 'assets/vendor/swiper/swiper-bundle.min.js' ),
					'css' => add_query_arg( 'ver', WP_SWIPER_SWIPER_VERSION, WP_SWIPER_URL . 'assets/vendor/swiper/swiper-bundle.min.css' ),
				),
			)
		);
	}

	/**
	 * The stylesheets a page's content needs, in <head>.
	 *
	 * @param string $content The page's content (it has the shortcode).
	 */
	private static function enqueue_head_styles( $content ) {
		wp_enqueue_style( 'wp-swiper' );
		if ( self::content_needs_swiper( $content ) ) {
			wp_enqueue_style( 'swiper' );
			wp_enqueue_style( 'wp-swiper-slider' );
		}
		// The Thumbnails effect's, the Collage's and Art's own stylesheets
		// too (Art's registered by WP_Swiper_Art, also on this hook).
		$effects = self::content_effects( $content );
		if ( in_array( 'thumbs', $effects, true ) ) {
			wp_enqueue_style( 'wp-swiper-thumbs' );
		}
		if ( in_array( 'collage', $effects, true ) ) {
			wp_enqueue_style( 'wp-swiper-collage' );
		}
		if ( in_array( 'lanes', $effects, true ) ) {
			wp_enqueue_style( 'wp-swiper-lanes' );
		}
		if ( in_array( 'drift', $effects, true ) ) {
			wp_enqueue_style( 'wp-swiper-drift' );
		}
		if ( array_intersect( WP_Swiper_Art::EFFECTS, $effects ) ) {
			wp_enqueue_style( 'wp-swiper-art' );
		}
		if ( self::content_has_buttons( $content ) ) {
			wp_enqueue_style( 'wp-swiper-button' );
		}
	}

	/**
	 * Whether the sliders of some content need Swiper: one at least that is
	 * no Collage or Art (or one whose ID cannot be told).
	 *
	 * @param string $content Post content.
	 * @return bool
	 */
	public static function content_needs_swiper( $content ) {
		foreach ( self::content_effects( $content ) as $effect ) {
			if ( null === $effect || self::needs_swiper( array( 'effect' => $effect ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The slider IDs of some content's shortcodes; 0 for one that cannot be told.
	 *
	 * @param string $content Post content.
	 * @return int[]
	 */
	private static function content_ids( $content ) {
		preg_match_all( '/\[' . self::SHORTCODE . '\b([^\]]*)\]/', (string) $content, $matches );
		return array_map(
			function ( $attrs ) {
				$atts = shortcode_parse_atts( $attrs );
				return is_array( $atts ) && isset( $atts['id'] ) ? absint( $atts['id'] ) : 0;
			},
			$matches[1]
		);
	}

	/**
	 * The effects of the sliders in some content (its shortcodes), each once;
	 * null for one whose ID cannot be told.
	 *
	 * @param string $content Post content.
	 * @return array
	 */
	public static function content_effects( $content ) {
		$effects = array();
		foreach ( self::content_ids( $content ) as $id ) {
			$effects[] = $id ? WP_Swiper_Settings::get( $id )['effect'] : null;
		}
		return array_values( array_unique( $effects, SORT_REGULAR ) );
	}

	/**
	 * Whether a slider needs Swiper on the page: all but a Collage, Lanes,
	 * Drift and Art (their lightbox loads it when it opens).
	 *
	 * @param array $settings Slider settings.
	 * @return bool
	 */
	public static function needs_swiper( $settings ) {
		return ! in_array( $settings['effect'], array( 'collage', 'lanes', 'drift' ), true ) && ! WP_Swiper_Art::is_art( $settings );
	}

	/**
	 * The front end's files for a slider: frontend.js and .css, and where it
	 * needs Swiper, Swiper's files and slider.js and .css (after Swiper and
	 * frontend's; Swiper's stylesheet before frontend.css), with the
	 * Thumbnails effect's thumbs.css after them.
	 *
	 * @param bool $swiper With Swiper.
	 * @param bool $thumbs With the Thumbnails effect's strip.
	 */
	public static function enqueue( $swiper, $thumbs = false ) {
		if ( $swiper ) {
			$file = wp_styles()->query( 'wp-swiper', 'registered' );
			if ( $file && ! in_array( 'swiper', $file->deps, true ) ) {
				$file->deps[] = 'swiper';
			}
			self::style( 'swiper' );
			wp_enqueue_script( 'wp-swiper-slider' );
		}
		self::style( 'wp-swiper' );
		if ( $swiper ) {
			self::style( 'wp-swiper-slider' );
			if ( $thumbs ) {
				self::style( 'wp-swiper-thumbs' );
			}
		}
		wp_enqueue_script( 'wp-swiper' );
	}

	/**
	 * The Collage effect's own files (collage.js and .css), after
	 * frontend's: a slider page does without them.
	 */
	public static function enqueue_collage() {
		self::enqueue( false );
		self::style( 'wp-swiper-collage' );
		wp_enqueue_script( 'wp-swiper-collage' );
	}

	/**
	 * For a collage whose captions hide the photo behind them (a solid,
	 * opaque background): caption-cut.js, which ends the photo there.
	 *
	 * @param array $settings Slider settings.
	 */
	private static function enqueue_caption_cut( $settings ) {
		if ( $settings['caption_bg'] && 'solid' === $settings['caption_bg_style'] && ',1)' === substr( WP_Swiper_Settings::caption_bg_colors( $settings )[0], -3 ) ) {
			wp_enqueue_script( 'wp-swiper-caption-cut' );
		}
	}

	/**
	 * The slider's Custom CSS (Custom page) as a <style> element to print
	 * before its block, {{slider}} replaced by that block's selector: two of its
	 * classes, so a rule of it outweighs the plugin's own (its stylesheets may
	 * come later in the page, wp_swiper_late_styles). '' when it has none.
	 *
	 * @param int   $post_id  Slider ID.
	 * @param array $settings Its settings.
	 * @return string
	 */
	public static function custom_css( $post_id, $settings ) {
		// Sanitized again: a value saved by other means than the edit screen.
		$css = WP_Swiper_Settings::sanitize_css( isset( $settings['custom_css'] ) ? (string) $settings['custom_css'] : '' );
		if ( '' === $css ) {
			return '';
		}
		$selector = WP_Swiper_Art::is_art( $settings )
			? '.wp-swiper-art.wp-swiper-art--' . (int) $post_id
			: '.wp-swiper.wp-swiper--' . (int) $post_id;
		// No "<" in it (sanitize_css()), so nothing can close the element.
		return '<style data-wp-swiper-css="' . (int) $post_id . '">' . str_replace( '{{slider}}', $selector, $css ) . '</style>';
	}
}
