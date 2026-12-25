<?php
/**
 * The Slides box's windows: a slide's info (caption, description, label, link, button) and
 * its image's position. Used by WP_Swiper_Admin, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Admin_Modals {

	/**
	 * A slide's caption, description, label, link and button: one window for all slides,
	 * a tab each (admin.js fills it from the slide and starts its editors
	 * as their tabs show, removes them on closing, so the slides stay plain
	 * fields that can be dragged). Its fields have no name: what is applied
	 * goes to the slide's own hidden ones.
	 */
	private static function slide_modal() {
		?>
		<div class="wp-swiper-modal" id="wp-swiper-slide-modal" role="dialog" aria-modal="true" aria-labelledby="wp-swiper-slide-modal-title" hidden>
			<div class="wp-swiper-modal__backdrop"></div>
			<div class="wp-swiper-modal__box">
				<div class="wp-swiper-modal__head">
					<?php // The slide's thumbnail (admin.js puts it in: its image or poster, else a video icon). ?>
					<span class="wp-swiper-modal__thumb" aria-hidden="true"><span class="wp-swiper-modal__thumb-media"></span></span>
					<div class="wp-swiper-modal__heading">
						<h2 class="wp-swiper-modal__title" id="wp-swiper-slide-modal-title"><?php esc_html_e( 'Slide info', 'wp-swiper' ); ?> <span class="wp-swiper-modal__slide"></span></h2>
						<?php // Another image or video for the slide (admin.js). ?>
						<button type="button" class="button button-small wp-swiper-modal__replace">
							<span class="dashicons dashicons-update" aria-hidden="true"></span>
							<?php esc_html_e( 'Replace photo', 'wp-swiper' ); ?>
						</button>
					</div>
					<button type="button" class="wp-swiper-modal__close" aria-label="<?php esc_attr_e( 'Close', 'wp-swiper' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
				</div>
				<?php
				// Its parts, one tab each (admin.js switches them; Caption on
				// opening). A dot on a tab: that part has something in it.
				$tabs = array(
					'caption'     => __( 'Caption', 'wp-swiper' ),
					'description' => __( 'Description', 'wp-swiper' ),
					'label'       => __( 'Label', 'wp-swiper' ),
					'link'        => __( 'Link', 'wp-swiper' ),
					'button'      => __( 'Button', 'wp-swiper' ),
				);
				?>
				<div class="wp-swiper-modal__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Slide info', 'wp-swiper' ); ?>">
					<?php foreach ( $tabs as $tab => $tab_label ) : ?>
						<button type="button" class="wp-swiper-modal__tab" id="wp-swiper-modal-tab-<?php echo esc_attr( $tab ); ?>" role="tab" data-tab="<?php echo esc_attr( $tab ); ?>" aria-controls="wp-swiper-modal-panel-<?php echo esc_attr( $tab ); ?>" aria-selected="<?php echo 'caption' === $tab ? 'true' : 'false'; ?>"<?php echo 'caption' === $tab ? '' : ' tabindex="-1"'; ?>>
							<?php echo esc_html( $tab_label ); ?><span class="wp-swiper-modal__tab-dot" aria-hidden="true"></span>
						</button>
					<?php endforeach; ?>
				</div>
				<?php self::slide_modal_body(); ?>
				<div class="wp-swiper-modal__foot">
					<button type="button" class="button wp-swiper-modal__cancel"><?php esc_html_e( 'Cancel', 'wp-swiper' ); ?></button>
					<button type="button" class="button button-primary wp-swiper-modal__apply"><?php esc_html_e( 'Apply', 'wp-swiper' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * The slide window's tabs: caption, description, label, link, button.
	 */
	private static function slide_modal_body() {
		?>
				<div class="wp-swiper-modal__body">
					<div class="wp-swiper-modal__section" id="wp-swiper-modal-panel-caption" role="tabpanel" data-tab="caption" aria-labelledby="wp-swiper-modal-tab-caption">
						<h3 class="wp-swiper-modal__label screen-reader-text"><label for="wp-swiper-caption-editor"><?php esc_html_e( 'Caption', 'wp-swiper' ); ?></label></h3>
						<textarea id="wp-swiper-caption-editor" rows="3"></textarea>
						<?php // Its font size, weight and color side by side. ?>
						<div class="wp-swiper-modal__text-style">
							<?php self::font_control( 'caption_size' ); ?>
							<?php self::font_control( 'caption_weight' ); ?>
							<?php self::color_control( 'caption_color' ); ?>
						</div>
					</div>
					<div class="wp-swiper-modal__section" id="wp-swiper-modal-panel-description" role="tabpanel" data-tab="description" aria-labelledby="wp-swiper-modal-tab-description" hidden>
						<h3 class="wp-swiper-modal__label screen-reader-text"><label for="wp-swiper-description-editor"><?php esc_html_e( 'Description', 'wp-swiper' ); ?></label></h3>
						<textarea id="wp-swiper-description-editor" rows="10"></textarea>
						<div class="wp-swiper-modal__text-style">
							<?php self::font_control( 'description_size' ); ?>
							<?php self::font_control( 'description_weight' ); ?>
							<?php self::color_control( 'description_color' ); ?>
						</div>
					</div>
					<?php // Under the slide's bar with the Progress bars pagination (Controls). ?>
					<div class="wp-swiper-modal__section wp-swiper-modal__label-tab" id="wp-swiper-modal-panel-label" role="tabpanel" data-tab="label" aria-labelledby="wp-swiper-modal-tab-label" hidden>
						<h3 class="wp-swiper-modal__label screen-reader-text"><label for="wp-swiper-label-input"><?php esc_html_e( 'Label', 'wp-swiper' ); ?></label></h3>
						<p class="description"><?php esc_html_e( 'A word or two under the slide\'s bar, when Pagination is Progress bars (Controls).', 'wp-swiper' ); ?></p>
						<?php // The label as wide as the row, its color beside it. ?>
						<div class="wp-swiper-modal__label-row">
							<input type="text" id="wp-swiper-label-input" class="large-text" maxlength="<?php echo (int) WP_Swiper_Settings::LABEL_MAX; ?>">
							<?php self::color_control( 'label_color' ); ?>
						</div>
					</div>
					<?php // Not for video slides (a click on one is the player's): admin.js hides its tab. ?>
					<div class="wp-swiper-modal__section wp-swiper-modal__link" id="wp-swiper-modal-panel-link" role="tabpanel" data-tab="link" aria-labelledby="wp-swiper-modal-tab-link" hidden>
						<h3 class="wp-swiper-modal__label screen-reader-text"><label for="wp-swiper-link-input"><?php esc_html_e( 'Link', 'wp-swiper' ); ?></label></h3>
						<p class="description"><?php esc_html_e( 'A click on the image opens it. A slider with links has no lightbox.', 'wp-swiper' ); ?></p>
						<input type="url" id="wp-swiper-link-input" class="large-text" placeholder="https://…" spellcheck="false">
						<label class="wp-swiper-modal__new-tab">
							<input type="checkbox" id="wp-swiper-new-tab-input">
							<?php esc_html_e( 'Open in a new tab', 'wp-swiper' ); ?>
						</label>
					</div>
					<?php self::button_panel(); ?>
				</div>
		<?php
	}

	/**
	 * The slide window's Button tab: its text (it leads to the slide's link,
	 * so not for video slides either).
	 */
	private static function button_panel() {
		?>
					<div class="wp-swiper-modal__section wp-swiper-modal__button" id="wp-swiper-modal-panel-button" role="tabpanel" data-tab="button" aria-labelledby="wp-swiper-modal-tab-button" hidden>
						<h3 class="wp-swiper-modal__label screen-reader-text"><?php esc_html_e( 'Button', 'wp-swiper' ); ?></h3>
						<p class="description"><?php esc_html_e( 'Under the caption, or in its place without one. It opens the slide\'s link (the Link tab) and shows once the slide has one; its look is set on the Button page of the settings.', 'wp-swiper' ); ?></p>
						<label class="wp-swiper-modal__button-field" for="wp-swiper-button-text-input"><?php esc_html_e( 'Button text', 'wp-swiper' ); ?></label>
						<input type="text" id="wp-swiper-button-text-input" class="large-text" maxlength="<?php echo (int) WP_Swiper_Settings::LABEL_MAX; ?>">
					</div>
		<?php
	}

	/**
	 * An image's own position ("Cover"): a click (or drag, or the arrow keys)
	 * on the image sets the point kept in view; the frames show the crops.
	 */
	private static function position_modal() {
		?>
		<div class="wp-swiper-modal wp-swiper-modal--position" id="wp-swiper-position-modal" role="dialog" aria-modal="true" aria-labelledby="wp-swiper-position-modal-title" hidden>
			<div class="wp-swiper-modal__backdrop"></div>
			<div class="wp-swiper-modal__box">
				<div class="wp-swiper-modal__head">
					<h2 class="wp-swiper-modal__title" id="wp-swiper-position-modal-title"><?php esc_html_e( 'Image position', 'wp-swiper' ); ?> <span class="wp-swiper-modal__slide"></span></h2>
					<button type="button" class="wp-swiper-modal__close" aria-label="<?php esc_attr_e( 'Close', 'wp-swiper' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
				</div>
				<div class="wp-swiper-modal__body">
					<p class="description"><?php esc_html_e( 'Click the part of the image to keep in view when the slider crops it (Image fit "Cover"). It applies on every device, over the slider\'s Image position.', 'wp-swiper' ); ?></p>
					<div class="wp-swiper-focus">
						<div class="wp-swiper-focus__stage" tabindex="0" role="slider" aria-label="<?php esc_attr_e( 'Point kept in view', 'wp-swiper' ); ?>" aria-valuemin="0" aria-valuemax="100">
							<img class="wp-swiper-focus__image" alt="" draggable="false">
							<span class="wp-swiper-focus__point" aria-hidden="true"></span>
						</div>
						<?php // The crops of a wide, a square and a tall slide (admin.js sets their object-position). ?>
						<div class="wp-swiper-focus__frames" aria-hidden="true">
							<span class="wp-swiper-focus__frame wp-swiper-focus__frame--wide"><img alt=""></span>
							<span class="wp-swiper-focus__frame wp-swiper-focus__frame--square"><img alt=""></span>
							<span class="wp-swiper-focus__frame wp-swiper-focus__frame--tall"><img alt=""></span>
						</div>
					</div>
					<p class="wp-swiper-focus__value"></p>
				</div>
				<div class="wp-swiper-modal__foot">
					<button type="button" class="button-link wp-swiper-focus__reset"><?php esc_html_e( 'Use the slider\'s position', 'wp-swiper' ); ?></button>
					<button type="button" class="button wp-swiper-modal__cancel"><?php esc_html_e( 'Cancel', 'wp-swiper' ); ?></button>
					<button type="button" class="button button-primary wp-swiper-modal__apply"><?php esc_html_e( 'Apply', 'wp-swiper' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}
}
