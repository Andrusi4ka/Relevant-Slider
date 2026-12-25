<?php
/**
 * Slider edit screen: slides manager, settings and shortcode boxes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/trait-wp-swiper-admin-assets.php';
require_once __DIR__ . '/trait-wp-swiper-admin-settings.php';
require_once __DIR__ . '/trait-wp-swiper-admin-slides.php';
require_once __DIR__ . '/trait-wp-swiper-admin-modals.php';
require_once __DIR__ . '/trait-wp-swiper-admin-controls.php';
require_once __DIR__ . '/trait-wp-swiper-admin-fields.php';
require_once __DIR__ . '/trait-wp-swiper-admin-field.php';
require_once __DIR__ . '/trait-wp-swiper-admin-responsive.php';
require_once __DIR__ . '/trait-wp-swiper-admin-list.php';

class WP_Swiper_Admin {

	use WP_Swiper_Admin_Assets;
	use WP_Swiper_Admin_Settings;
	use WP_Swiper_Admin_Slides;
	use WP_Swiper_Admin_Modals;
	use WP_Swiper_Admin_Controls;
	use WP_Swiper_Admin_Fields;
	use WP_Swiper_Admin_Field;
	use WP_Swiper_Admin_Responsive;
	use WP_Swiper_Admin_List;

	const NONCE = 'wp_swiper_save';

	// admin-post.php action of the "Clone" link in the sliders list.
	const CLONE_ACTION = 'wp_swiper_clone';

	// The admin's styles, handle => file, loaded in this order (each after the
	// one before): admin.css cut into parts, the rules in the same order.
	const STYLES = array(
		'wp-swiper-admin'            => 'admin.css',
		'wp-swiper-admin-settings'   => 'admin-settings.css',
		'wp-swiper-admin-fields'     => 'admin-fields.css',
		'wp-swiper-admin-slide-info' => 'admin-slide-info.css',
		'wp-swiper-admin-color'      => 'admin-color.css',
		'wp-swiper-admin-position'   => 'admin-position.css',
		'wp-swiper-admin-controls'   => 'admin-controls.css',
	);

	// admin.js's parts, handle => file, its dependencies (admin.js runs them
	// in their order, window.wpSwiperEditor.parts; each file's first comment
	// says what it holds).
	const SCRIPTS = array(
		'wp-swiper-admin-slides'         => 'admin-slides.js',
		'wp-swiper-admin-posters'        => 'admin-posters.js',
		'wp-swiper-admin-slide-fonts'    => 'admin-slide-fonts.js',
		'wp-swiper-admin-slide-tabs'     => 'admin-slide-tabs.js',
		'wp-swiper-admin-slide-info'     => 'admin-slide-info.js',
		'wp-swiper-admin-focus'          => 'admin-focus.js',
		'wp-swiper-admin-colors'         => 'admin-colors.js',
		'wp-swiper-admin-pickr'          => 'admin-pickr.js',
		'wp-swiper-admin-gradient'       => 'admin-gradient.js',
		'wp-swiper-admin-locks'          => 'admin-locks.js',
		'wp-swiper-admin-fields-content' => 'admin-fields-content.js',
		'wp-swiper-admin-modes'          => 'admin-modes.js',
		'wp-swiper-admin-layouts'        => 'admin-layouts.js',
		'wp-swiper-admin-fields-art'     => 'admin-fields-art.js',
		'wp-swiper-admin-fields'         => 'admin-fields.js',
		'wp-swiper-admin-responsive'     => 'admin-responsive.js',
		'wp-swiper-admin-pages'          => 'admin-pages.js',
		'wp-swiper-admin-button'         => 'admin-button.js',
		'wp-swiper-admin-devices'        => 'admin-devices.js',
		'wp-swiper-admin-box'            => 'admin-box.js',
		'wp-swiper-admin-frame-size'     => 'admin-frame-size.js',
		'wp-swiper-admin-frame'          => 'admin-frame.js',
		'wp-swiper-admin-frame-view'     => 'admin-frame-view.js',
		'wp-swiper-admin-order'          => 'admin-order.js',
		'wp-swiper-admin-history-state'  => 'admin-history-state.js',
		'wp-swiper-admin-history'        => 'admin-history.js',
		'wp-swiper-admin-preview'        => 'admin-preview.js',
	);

	public static function init() {
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_' . self::CLONE_ACTION, array( __CLASS__, 'handle_clone' ) );
		add_action( 'admin_notices', array( __CLASS__, 'clone_notice' ) );

		add_action( 'add_meta_boxes_' . WP_Swiper_Settings::POST_TYPE, array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . WP_Swiper_Settings::POST_TYPE, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		add_filter( 'manage_' . WP_Swiper_Settings::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . WP_Swiper_Settings::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
	}

	public static function add_meta_boxes() {
		add_meta_box( 'wp-swiper-slides', __( 'Slides', 'wp-swiper' ), array( __CLASS__, 'render_slides_box' ), null, 'normal', 'high' );
		add_meta_box( 'wp-swiper-settings', __( 'Slider settings', 'wp-swiper' ), array( __CLASS__, 'render_settings_box' ), null, 'normal', 'default' );
		add_meta_box( 'wp-swiper-shortcode', __( 'Shortcode', 'wp-swiper' ), array( __CLASS__, 'render_shortcode_box' ), null, 'side', 'high' );
	}

	public static function render_shortcode_box( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save the slider to get its shortcode.', 'wp-swiper' ) . '</p>';
			return;
		}
		self::render_shortcode_input( $post->ID );
		echo '<p class="description">' . esc_html__( 'Paste it into any page, or use the “Relevant Slider” element in WPBakery.', 'wp-swiper' ) . '</p>';
	}

	private static function render_shortcode_input( $post_id ) {
		printf(
			'<input type="text" class="wp-swiper-shortcode" readonly value="%s" onclick="this.select()">',
			esc_attr( sprintf( '[wp_swiper id="%d"]', $post_id ) )
		);
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE . '_nonce' ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// wp_slash(): update_post_meta() unslashes, so backslashes in captions,
		// descriptions and JSON (SVG shapes) would be lost.
		update_post_meta( $post_id, WP_Swiper_Settings::META_SLIDES, wp_slash( self::posted_slides() ) );

		// Settings.
		$settings = isset( $_POST['wp_swiper_settings'] ) ? (array) wp_unslash( $_POST['wp_swiper_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized against the schema.
		// Custom CSS: changed only by those who may post any HTML (as WordPress's
		// Additional CSS); anyone else's save keeps the slider's own.
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$saved                  = WP_Swiper_Settings::get( $post_id );
			$settings['custom_css'] = $saved['custom_css'];
		}
		update_post_meta( $post_id, WP_Swiper_Settings::META_SETTINGS, wp_slash( WP_Swiper_Settings::sanitize( $settings ) ) );
	}

}
