<?php
/**
 * The "Slider settings" box: the menu with Advanced, the pages of fields, the
 * preview. Used by WP_Swiper_Admin, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Admin_Settings {

	public static function render_settings_box( $post ) {
		$values = WP_Swiper_Settings::get( $post->ID );
		$fields = WP_Swiper_Settings::fields();
		$pages  = WP_Swiper_Settings::pages();
		$blocks = WP_Swiper_Settings::blocks();

		// Fields per place: Advanced's own, then each menu page's.
		$keys = array_fill_keys( array_merge( array( 'advanced' ), array_keys( $pages ) ), array() );
		foreach ( $fields as $key => $field ) {
			// Fields drawn inside another one (a unit select) are skipped here.
			if ( empty( $field['inline_in'] ) ) {
				$keys[ isset( $field['panel'] ) ? $field['panel'] : $field['section'] ][] = $key;
			}
		}

		echo '<div class="wp-swiper-settings wp-swiper-switches">';
		self::settings_menu( $keys['advanced'], $pages, $fields, $values );

		echo '<div class="wp-swiper-settings__pane">';
		foreach ( $pages as $page => $meta ) {
			self::settings_page( $page, $meta[0], $keys[ $page ], isset( $blocks[ $page ] ) ? $blocks[ $page ] : null, $fields, $values );
		}
		echo '</div>';

		// The free half: the slider as these settings draw it.
		WP_Swiper_Preview::render_panel( $post );
		echo '</div>';

		// Each effect keeps its own Layout values: admin.js swaps them into the
		// fields when the effect changes and sends them all back on save.
		$layouts = WP_Swiper_Settings::layouts( $values, isset( $values['layouts'] ) ? $values['layouts'] : array() );
		printf(
			'<input type="hidden" id="wp-swiper-layouts" name="wp_swiper_settings[layouts]" value="%s">',
			esc_attr( wp_json_encode( $layouts ) )
		);
	}

	/**
	 * Left: Advanced and the menu; next to it the chosen page (admin.js).
	 * The fieldsets with a data-section are the ones admin.js looks for.
	 *
	 * @param array $advanced Field names of Advanced.
	 * @param array $pages    The menu's pages.
	 * @param array $fields   All field definitions.
	 * @param array $values   Saved settings.
	 */
	private static function settings_menu( $advanced, $pages, $fields, $values ) {
		echo '<div class="wp-swiper-settings__main">';
		self::showcase_link();
		echo '<fieldset class="wp-swiper-settings__section" data-section="advanced"><legend>' . esc_html__( 'Advanced', 'wp-swiper' ) . '</legend>';
		self::render_fields( $advanced, $fields, $values );
		echo '</fieldset>';

		echo '<nav class="wp-swiper-menu" aria-label="' . esc_attr__( 'Slider settings', 'wp-swiper' ) . '">';
		foreach ( $pages as $page => $meta ) {
			printf(
				'<button type="button" class="wp-swiper-menu__item" data-page="%1$s" aria-controls="wp-swiper-page-%1$s" aria-current="%2$s"><span class="dashicons %3$s" aria-hidden="true"></span><span class="wp-swiper-menu__title">%4$s</span></button>',
				esc_attr( $page ),
				'lightbox' === $page ? 'true' : 'false',
				esc_attr( $meta[1] ),
				esc_html( $meta[0] )
			);
		}
		echo '</nav>';

		self::effect_notes( $values['effect'] );

		// At the foot of the column (admin.css), the box's bottom left corner.
		printf(
			'<p class="wp-swiper-demos">%1$s <a href="https://swiperjs.com/demos" target="_blank" rel="noopener noreferrer">%2$s<span class="screen-reader-text"> %3$s</span><span class="dashicons dashicons-external" aria-hidden="true"></span></a></p>',
			esc_html__( 'Want to see more effects?', 'wp-swiper' ),
			esc_html__( 'Swiper demos', 'wp-swiper' ),
			esc_html__( '(opens in a new tab)', 'wp-swiper' )
		);
		echo '</div>';
	}

	/**
	 * Explore All Effects: the showcase of every effect with live examples,
	 * in a new tab, at the top of the left column, over Advanced.
	 */
	private static function showcase_link() {
		printf(
			'<a class="wp-swiper-showcase" href="%1$s" target="_blank" rel="noopener noreferrer"><span class="wp-swiper-showcase__play" aria-hidden="true"></span><span class="wp-swiper-showcase__text"><strong>%2$s</strong><span>%3$s</span></span><span class="screen-reader-text"> %4$s</span></a>',
			esc_url( 'https://andrusi4ka.github.io/Relevant-Slider-Showcase/' ),
			esc_html__( 'Explore All Effects', 'wp-swiper' ),
			esc_html__( 'View slider effects with live examples', 'wp-swiper' ),
			esc_html__( '(opens in a new tab)', 'wp-swiper' )
		);
	}

	/**
	 * A page of the settings: its notes, then its fields, in blocks if it has
	 * them.
	 *
	 * @param string     $page   Page name.
	 * @param string     $title  Its title.
	 * @param array      $keys   Its field names.
	 * @param array|null $blocks Its blocks; null for none.
	 * @param array      $fields All field definitions.
	 * @param array      $values Saved settings.
	 */
	private static function settings_page( $page, $title, $keys, $blocks, $fields, $values ) {
		// The section of its fields: Layout's per-effect values are found by it
		// (the Thumbnails page holds Layout fields too); none for Advanced's.
		$section = $fields[ $keys[0] ]['section'];
		printf(
			'<fieldset class="wp-swiper-settings__section wp-swiper-page" id="wp-swiper-page-%1$s" data-page="%1$s"%2$s%3$s><legend>%4$s</legend>',
			esc_attr( $page ),
			'advanced' === $section ? '' : ' data-section="' . esc_attr( $section ) . '"',
			// The first page until admin.js shows the one chosen last.
			'lightbox' === $page ? '' : ' hidden',
			esc_html( $title )
		);
		self::page_notes( $page );
		if ( null !== $blocks ) {
			self::render_blocks( $blocks, $keys, $fields, $values );
		} else {
			self::render_fields( $keys, $fields, $values );
		}
		echo '</fieldset>';
	}

	/**
	 * What stands over a page's fields: notes admin.js shows when they do not
	 * apply, and the Video page's posters.
	 *
	 * @param string $page Page name.
	 */
	private static function page_notes( $page ) {
		if ( 'controls' === $page ) {
			// admin.js shows it (and greys the pagination and keyboard) for the Thumbnails effect.
			echo '<p class="description wp-swiper-section-note" hidden>' . esc_html__( 'With the Thumbnails effect the thumbnails switch the slides: pagination and keyboard control are not used, and the arrows sit on the strip of thumbnails.', 'wp-swiper' ) . '</p>';
		}
		if ( 'caption' === $page ) {
			// admin.js shows one of them (and greys the box): no slide has a
			// caption yet, or this slider shows none (can_caption()).
			echo '<p class="description wp-swiper-section-note" data-note="empty" hidden>' . esc_html__( 'Add a caption to a slide to use these settings.', 'wp-swiper' ) . '</p>';
			echo '<p class="description wp-swiper-section-note" data-note="unavailable" hidden>' . esc_html__( 'Captions are not shown when the slider is used as a background.', 'wp-swiper' ) . '</p>';
		}
		if ( 'button' === $page ) {
			// admin-button.js shows one of them (and greys the box).
			echo '<p class="description wp-swiper-section-note" data-note="empty" hidden>' . esc_html__( 'Give a slide a link and a button text (“Edit”: Link, Button) to use these settings.', 'wp-swiper' ) . '</p>';
			echo '<p class="description wp-swiper-section-note" data-note="unavailable" hidden>' . esc_html__( 'Buttons are not shown with Text mask or when the slider is used as a background.', 'wp-swiper' ) . '</p>';
		}
		if ( 'description' === $page ) {
			// admin.js shows one of them (and greys the box): no slide has a
			// description yet, or this slider shows none (can_describe()).
			echo '<p class="description wp-swiper-section-note" data-note="empty" hidden>' . esc_html__( 'Add a description to a slide (“Edit”) to use these settings.', 'wp-swiper' ) . '</p>';
			echo '<p class="description wp-swiper-section-note" data-note="unavailable" hidden>' . esc_html__( 'Descriptions are not shown with Continuous scroll, Lanes, Drift, the Collage effect or when the slider is used as a background.', 'wp-swiper' ) . '</p>';
			// Not greyed: Placement is here.
			echo '<p class="description wp-swiper-section-note" data-note="vertical" hidden>' . esc_html__( 'A vertical slider shows descriptions only with Placement “On the slide”.', 'wp-swiper' ) . '</p>';
		}
		if ( 'video' === $page ) {
			// The poster of each video slide, in a block (a grey card) of its own
			// before the settings' blocks: admin.js lists the video slides of the
			// Slides box here; the poster itself stays in its slide's row.
			echo '<div class="wp-swiper-block" data-block="video_posters"><h4 class="wp-swiper-subheading">' . esc_html__( 'Posters', 'wp-swiper' ) . '</h4>';
			echo '<div class="wp-swiper-field wp-swiper-posters" data-field="video_posters"><div class="wp-swiper-field__head"><span class="wp-swiper-field__label">' . esc_html__( 'Poster images', 'wp-swiper' ) . '</span>';
			self::help_tip( __( 'Shown before a video plays and as its thumbnail. Without one: the video’s featured image in the media library, else its first frame.', 'wp-swiper' ) );
			echo '</div><ul class="wp-swiper-posters__list"></ul></div></div>';
		}
	}

	/**
	 * Under the settings menu: what the chosen effect can do, a few points
	 * (WP_Swiper_Settings::effect_notes()), and a line for every effect. A box
	 * that folds (admin.js keeps it as it was left); every effect's list is
	 * there, the chosen one shown (admin.js on a new Effect).
	 *
	 * @param string $effect The effect chosen now.
	 */
	public static function effect_notes( $effect ) {
		$notes   = WP_Swiper_Settings::effect_notes();
		$choices = WP_Swiper_Settings::fields()['effect']['choices'];
		echo '<details class="wp-swiper-notes" open>';
		echo '<summary class="wp-swiper-notes__summary">';
		foreach ( $notes['effects'] as $name => $points ) {
			printf(
				'<span class="wp-swiper-notes__title" data-effect="%1$s"%2$s>%3$s</span>',
				esc_attr( $name ),
				$name === $effect ? '' : ' hidden',
				/* translators: %s: effect name, as in the Effect list (Slide, Collage…). */
				esc_html( sprintf( __( 'What %s can do', 'wp-swiper' ), isset( $choices[ $name ] ) ? $choices[ $name ] : $name ) )
			);
		}
		echo '</summary>';
		foreach ( $notes['effects'] as $name => $points ) {
			printf( '<ul class="wp-swiper-notes__list" data-effect="%1$s"%2$s>', esc_attr( $name ), $name === $effect ? '' : ' hidden' );
			foreach ( $points as $point ) {
				echo '<li>' . esc_html( $point ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<p class="wp-swiper-notes__all">' . esc_html( $notes['all'] ) . '</p>';
		echo '</details>';
	}
}
