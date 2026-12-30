<?php
/**
 * Front end: [wp_swiper id="123"] shortcode and assets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/trait-wp-swiper-render-assets.php';
require_once __DIR__ . '/trait-wp-swiper-render-button.php';
require_once __DIR__ . '/trait-wp-swiper-render-config.php';
require_once __DIR__ . '/trait-wp-swiper-render-js.php';
require_once __DIR__ . '/trait-wp-swiper-render-media.php';
require_once __DIR__ . '/trait-wp-swiper-render-collage.php';
require_once __DIR__ . '/trait-wp-swiper-render-lanes.php';
require_once __DIR__ . '/trait-wp-swiper-render-drift.php';
require_once __DIR__ . '/trait-wp-swiper-render-classes.php';
require_once __DIR__ . '/trait-wp-swiper-render-style.php';
require_once __DIR__ . '/trait-wp-swiper-render-prepare.php';
require_once __DIR__ . '/trait-wp-swiper-render-slide.php';
require_once __DIR__ . '/trait-wp-swiper-render-progress.php';
require_once __DIR__ . '/trait-wp-swiper-render-pagination.php';
require_once __DIR__ . '/trait-wp-swiper-render-sweep.php';
require_once __DIR__ . '/trait-wp-swiper-render-arrows.php';
require_once __DIR__ . '/trait-wp-swiper-render-direction.php';

class WP_Swiper_Render {

	use WP_Swiper_Render_Assets;
	use WP_Swiper_Render_Button;
	use WP_Swiper_Render_Config;
	use WP_Swiper_Render_Js;
	use WP_Swiper_Render_Media;
	use WP_Swiper_Render_Collage;
	use WP_Swiper_Render_Lanes;
	use WP_Swiper_Render_Drift;
	use WP_Swiper_Render_Classes;
	use WP_Swiper_Render_Style;
	use WP_Swiper_Render_Prepare;
	use WP_Swiper_Render_Slide;
	use WP_Swiper_Render_Progress;
	use WP_Swiper_Render_Pagination;
	use WP_Swiper_Render_Sweep;
	use WP_Swiper_Render_Arrows;
	use WP_Swiper_Render_Direction;

	const SHORTCODE = 'wp_swiper';

	/**
	 * "Width from image": how many slides may be in view is not known before
	 * the page lays them out, so loop mode plans for this many.
	 */
	const AUTO_WIDTH_VISIBLE = 8;

	/**
	 * What a per-device custom property's name ends with on each device
	 * ("--wp-swiper-height", "--wp-swiper-height-tablet"...).
	 */
	const SUFFIX = array(
		'desktop' => '',
		'tablet'  => '-tablet',
		'mobile'  => '-mobile',
	);

	/**
	 * How deep in Content in a place's shortcodes (collage_content()): inside
	 * one, a content's shortcodes do not run again.
	 *
	 * @var int
	 */
	private static $content_depth = 0;

	/**
	 * Whether the page's first image got fetchpriority="high" (render_slide()).
	 *
	 * @var bool
	 */
	private static $priority = false;

	/*
	 * Stylesheets a slider needed once <head> was out (a Woodmart HTML block,
	 * the header or footer, a widget): printed in the footer, the images show
	 * unstyled for a moment. Remembered per page (late_key()) in this option,
	 * the next visit has them in <head>; once more pages than LATE_PAGES need
	 * them, every page has them ('*': a slider shown site-wide).
	 */
	const LATE_OPTION = 'wp_swiper_late_styles';
	const LATE_PAGES  = 12;

	/**
	 * This page's stylesheets enqueued late (style()): handle => true.
	 *
	 * @var array
	 */
	private static $late = array();

	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'remember_late_styles' ), 99 );
	}

	/**
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'class' => '',
			),
			$atts,
			self::SHORTCODE
		);

		return self::render( absint( $atts['id'] ), $atts['class'] );
	}

	/**
	 * A published slider's markup (and its assets enqueued).
	 *
	 * @param int    $post_id Slider ID.
	 * @param string $class   Extra CSS classes.
	 * @return string
	 */
	public static function render( $post_id, $class = '' ) {
		$post = $post_id ? get_post( $post_id ) : null;

		if ( ! $post || WP_Swiper_Settings::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return current_user_can( WP_Swiper_Roles::EDIT )
				? '<p class="wp-swiper-notice">' . esc_html__( 'Relevant Slider: slider not found or not published.', 'wp-swiper' ) . '</p>'
				: '';
		}

		return self::render_slider( $post_id, WP_Swiper_Settings::get_slides( $post_id ), WP_Swiper_Settings::get( $post_id ), $class );
	}

	/**
	 * Markup of a slider from given slides and settings (the saved ones, or
	 * those of the edit screen for its preview).
	 *
	 * @param int    $post_id  Slider ID.
	 * @param array  $slides   Slides (see WP_Swiper_Settings::get_slides()).
	 * @param array  $settings Settings over the defaults (see WP_Swiper_Settings::get()).
	 * @param string $class    Extra CSS classes.
	 * @return string
	 */
	public static function render_slider( $post_id, $slides, $settings, $class = '' ) {
		// Rounded corners off: no radius on the slides (the lightbox has its own switch).
		$settings = WP_Swiper_Settings::apply_rounded( $settings );
		$slides   = self::shown_slides( $slides );

		if ( ! $slides ) {
			return self::editor_notice( __( 'Relevant Slider: this slider has no slides yet.', 'wp-swiper' ) );
		}

		// Art: drawn by its own class, with its own settings and assets only.
		if ( WP_Swiper_Art::is_art( $settings ) ) {
			return self::custom_css( $post_id, $settings ) . WP_Swiper_Art::render( $post_id, $slides, $settings, $class );
		}

		// Lanes and Drift: photos only; none left, nothing to show.
		if ( WP_Swiper_Settings::is_lanes( $settings ) || WP_Swiper_Settings::is_drift( $settings ) ) {
			$slides = self::photos_only( $slides );
			if ( ! $slides ) {
				return self::editor_notice(
					WP_Swiper_Settings::is_lanes( $settings )
						? __( 'Relevant Slider: Lanes show photos only, and this slider has none.', 'wp-swiper' )
						: __( 'Relevant Slider: Drift shows photos only, and this slider has none.', 'wp-swiper' )
				);
			}
		}

		self::enqueue_for( $settings );
		$settings = self::settings_in_use( $settings );

		$background = WP_Swiper_Settings::is_background( $settings );
		if ( $background ) {
			$settings = self::background_settings( $settings );
			$slides   = array_map(
				function ( $slide ) {
					$slide['link'] = '';
					return $slide;
				},
				$slides
			);
		}

		self::enqueue_buttons( $slides, $settings );

		// A click opens either links or the lightbox, never a mix: any link turns the lightbox off.
		if ( array_filter( wp_list_pluck( $slides, 'link' ) ) ) {
			$settings['lightbox'] = false;
		}

		// Its Custom CSS (if any) right before it.
		$html = self::custom_css( $post_id, $settings ) . self::markup( $post_id, array_values( $slides ), $settings, $class );

		if ( $background && current_user_can( WP_Swiper_Roles::EDIT ) ) {
			$html .= self::background_notice( $settings );
		}

		return $html;
	}

	private static function markup( $post_id, $slides, $settings, $extra_class ) {
		$background = WP_Swiper_Settings::is_background( $settings );

		list( $class, $style ) = self::root_look( $post_id, $slides, $settings, $extra_class );

		// The outer block's own attributes (both markups): its id, if any (Custom),
		// and with Background the class of the block it fills.
		$attrs = sprintf(
			'%1$s class="%2$s"%3$s%4$s',
			'' !== $settings['css_id'] ? ' id="' . esc_attr( $settings['css_id'] ) . '"' : '',
			esc_attr( $class ),
			$style ? ' style="' . esc_attr( $style ) . '"' : '',
			$background ? ' data-wp-swiper-bg="' . esc_attr( $settings['background_class'] ) . '"' : ''
		);

		if ( WP_Swiper_Settings::is_collage( $settings ) ) {
			return self::collage( $slides, $settings, $attrs );
		}
		if ( WP_Swiper_Settings::is_lanes( $settings ) ) {
			return self::lanes( $slides, $settings, $attrs );
		}
		if ( WP_Swiper_Settings::is_drift( $settings ) ) {
			return self::drift( $slides, $settings, $attrs );
		}
		return self::slider_markup( $post_id, $slides, $settings, $attrs, $extra_class );
	}

	/**
	 * The config of a slider (not a collage, lanes or drift) for slider.js, and
	 * its descriptions' block.
	 *
	 * @param int   $post_id  Slider ID.
	 * @param array $slides   Slides.
	 * @param array $settings Slider settings.
	 * @param int   $copies   copies().
	 * @return array array( config, descriptions markup )
	 */
	private static function slider_config( $post_id, $slides, $settings, $copies ) {
		$videos = in_array( true, wp_list_pluck( $slides, 'video' ), true );
		$config = self::js_config( $settings, count( $slides ), $copies, $videos );

		// Slide descriptions, under the slider (frontend.js descriptions()).
		$descriptions           = self::descriptions( $post_id, $slides, $settings );
		$config['descriptions'] = '' !== $descriptions;
		$described              = $config['descriptions'] || ( WP_Swiper_Settings::description_on_slide( $settings ) && array_filter( array_column( $slides, 'description' ) ) );
		// Progress bars: the kind of label and each slide's own (slider.js pagination()).
		$config['progress'] = $config['pagination'] ? self::progress_config( $settings, $slides ) : false;
		// Its place on tablet or mobile, where not desktop's (slider.js paginationPlace()).
		$config['paginationPlace'] = self::pagination_place_config( $settings );
		if ( $config['lightbox'] ) {
			$config['lightbox']['descriptions'] = $described && $settings['description_lightbox'];
			// Under the image (frontend.js fitLightboxText()): the text's width per
			// device (% of the window), its limit (px) and its alignment.
			$config['lightbox']['text'] = $config['lightbox']['descriptions'] && 'under' === $settings['description_lightbox_place'] ? array(
				'width' => array_map( 'intval', WP_Swiper_Settings::responsive( $settings, 'description_lightbox_width' ) ),
				'max'   => (int) $settings['description_lightbox_max'],
				// A slider saved with an Alignment field: its own (else left).
				'align' => WP_Swiper_Settings::legacy_description_align( $settings ) ? WP_Swiper_Settings::legacy_description_align( $settings ) : 'left',
			) : false;
		}
		return array( $config, $descriptions );
	}

	/**
	 * A slider's markup (Swiper): its slides, arrows, pagination, the
	 * Thumbnails strip and the descriptions under it.
	 *
	 * @param int    $post_id  Slider ID.
	 * @param array  $slides   Slides.
	 * @param array  $settings Slider settings.
	 * @param string $attrs    The outer block's attributes.
	 * @param string $class    Classes set where it is placed.
	 * @return string
	 */
	private static function slider_markup( $post_id, $slides, $settings, $attrs, $class ) {
		$copies                        = self::copies( $settings, count( $slides ) );
		list( $config, $descriptions ) = self::slider_config( $post_id, $slides, $settings, $copies );
		// Another direction on some device: both, for direction.js to choose from.
		$turn = self::direction_data( $post_id, $slides, $settings, $copies, $class );
		if ( $turn ) {
			$descriptions = $turn[1];
			wp_enqueue_script( 'wp-swiper-direction' );
		}
		$pagination_inside             = 'inside' === $settings['pagination_placement'];
		$separator                     = self::separator( $settings );

		ob_start();
		?>
		<div<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>>
			<div class="swiper" <?php echo $turn ? 'data-wp-swiper-turn' : 'data-wp-swiper'; ?>="<?php echo esc_attr( wp_json_encode( $turn ? $turn[0] : $config ) ); ?>">
				<div class="swiper-wrapper">
					<?php
					// With few slides, loop mode needs the set repeated; data-wp-swiper-index
					// keeps the real index so pagination counts real slides only.
					for ( $copy = 0; $copy < $copies; $copy++ ) {
						foreach ( $slides as $index => $slide ) {
							self::render_slide( $slide, $index, $settings, 0 === $copy && 0 === $index, $separator );
						}
					}
					?>
				</div>

				<?php if ( $config['navigation'] ) : ?>
					<?php self::arrows(); ?>
				<?php endif; ?>
				<?php
				// Over the slides: inside .swiper, so its position and offset are
				// measured from the slides themselves (whatever room an effect
				// keeps around them, e.g. under a cube or beside a card).
				if ( $config['pagination'] && $pagination_inside ) :
					?>
					<div class="swiper-pagination swiper-no-swiping"></div>
				<?php endif; ?>
			</div>

			<?php
			// Thumbnails: one per real slide (the slider's own markup may repeat
			// them). After the slider in the markup wherever it shows (CSS order).
			if ( WP_Swiper_Settings::is_thumbs( $settings ) ) :
				self::thumbs_markup( $slides, $config );
			endif;
			?>

			<?php // Above, below or beside the slides: outside .swiper, which clips. ?>
			<?php if ( $config['pagination'] && ! $pagination_inside ) : ?>
				<div class="swiper-pagination swiper-no-swiping"></div>
			<?php endif; ?>
		</div>
		<?php
		echo $descriptions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
		return ob_get_clean();
	}

	/**
	 * Prints the Thumbnails strip: one per real slide.
	 *
	 * @param array $slides Slides.
	 * @param array $config js_config() (its "thumbs").
	 */
	private static function thumbs_markup( $slides, $config ) {
		?>
				<div class="swiper wp-swiper__thumbs">
					<div class="swiper-wrapper">
						<?php foreach ( $slides as $index => $slide ) : ?>
							<?php /* translators: %d: slide number. */ ?>
							<div class="swiper-slide<?php echo $slide['video'] ? ' wp-swiper__thumb--video' : ''; ?>" data-wp-swiper-index="<?php echo (int) $index; ?>" role="button" tabindex="0" aria-label="<?php echo esc_attr( sprintf( __( 'Go to slide %d', 'wp-swiper' ), $index + 1 ) ); ?>">
								<?php self::thumb_image( $slide ); ?>
							</div>
						<?php endforeach; ?>
					</div>
					<?php if ( $config['thumbs']['arrows'] ) : ?>
						<?php self::arrows(); ?>
					<?php endif; ?>
				</div>
			<?php
	}

	/**
	 * Prints a thumbnail's image: a video's poster (CSS adds a play mark), a
	 * YouTube / Vimeo video's own thumbnail without one, or a dark box.
	 *
	 * @param array $slide Slide data.
	 */
	private static function thumb_image( $slide ) {
		$thumb_id  = $slide['video'] ? WP_Swiper_Settings::poster( $slide ) : $slide['id'];
		$thumb_url = ! $thumb_id && $slide['embed_info'] ? WP_Swiper_Settings::embed_thumb( $slide['embed'] ) : null;
		if ( $thumb_url && $thumb_url['small'] ) {
			printf(
				'<img class="wp-swiper__thumb-image" src="%s" alt="" loading="lazy" decoding="async">',
				esc_url( $thumb_url['small'] )
			);
		} elseif ( $thumb_id ) {
			echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
				$thumb_id,
				'medium',
				false,
				array(
					'class'    => 'wp-swiper__thumb-image',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'alt'      => '',
				)
			);
		} else {
			echo '<span class="wp-swiper__thumb-image wp-swiper__thumb-blank"></span>';
		}
	}
}
