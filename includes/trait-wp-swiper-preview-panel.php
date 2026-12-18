<?php
/**
 * The preview column of the editor: its bar (device, screen size, Undo /
 * Redo, Update), the hints for dragging in the preview and the frame. Used
 * by WP_Swiper_Preview, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Preview_Panel {

	/**
	 * The preview column: device switcher, "Update" and the frame.
	 *
	 * @param WP_Post $post Slider.
	 */
	public static function render_panel( $post ) {
		?>
		<div class="wp-swiper-settings__preview">
			<div class="wp-swiper-preview"
				data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
				data-action="<?php echo esc_attr( self::ACTION ); ?>"
				data-post="<?php echo (int) $post->ID; ?>"
				data-nonce="<?php echo esc_attr( wp_create_nonce( self::ACTION . '_' . $post->ID ) ); ?>"
				data-sizes="<?php echo esc_attr( wp_json_encode( self::SIZES ) ); ?>"
				data-screen-limits="<?php echo esc_attr( wp_json_encode( self::SCREEN_LIMITS ) ); ?>"
				data-devices="<?php echo esc_attr( wp_json_encode( self::device_frames() ) ); ?>">
				<?php self::render_bar(); ?>
				<?php self::render_notes(); ?>
				<?php self::render_hints(); ?>
				<?php self::render_place_hints(); ?>
				<div class="wp-swiper-preview__stage">
					<iframe class="wp-swiper-preview__frame" name="wp-swiper-preview-<?php echo (int) $post->ID; ?>" title="<?php esc_attr_e( 'Slider preview', 'wp-swiper' ); ?>" src="about:blank"></iframe>
					<?php // Tablet and Mobile: the frame in the device's screen (admin.js fitPreview()); over it, it takes no clicks. ?>
					<?php foreach ( self::DEVICES as $device => $drawing ) : ?>
						<img class="wp-swiper-preview__device" data-device="<?php echo esc_attr( $device ); ?>" src="<?php echo esc_url( WP_SWIPER_URL . $drawing['src'] ); ?>" alt="" hidden>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * The preview's bar: turn, dark screen, screen size, Developer mode,
	 * Undo / Redo, the device and Update.
	 */
	private static function render_bar() {
		?>
				<div class="wp-swiper-preview__bar">
					<span class="wp-swiper-preview__title"><?php esc_html_e( 'Preview', 'wp-swiper' ); ?></span>
					<?php // Turn the device sideways and back: always here (the bar stays as it is), greyed for Desktop (admin.js). ?>
					<button type="button" class="button wp-swiper-preview__rotate" aria-pressed="false" title="<?php esc_attr_e( 'Turn the tablet or phone sideways', 'wp-swiper' ); ?>" aria-label="<?php esc_attr_e( 'Turn the tablet or phone sideways', 'wp-swiper' ); ?>" disabled>
						<?php echo WP_Swiper_Admin::svg_icon( 'rotate.svg', 'wp-swiper-preview__rotate-icon', 'dashicons-image-rotate' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG file. ?>
					</button>
					<?php // The devices' screen light (white) or dark (almost black): the preview page's own background (admin.js). ?>
					<button type="button" class="button wp-swiper-preview__screen" aria-pressed="false" title="<?php esc_attr_e( 'Dark screen', 'wp-swiper' ); ?>" aria-label="<?php esc_attr_e( 'Dark screen', 'wp-swiper' ); ?>">
						<?php echo WP_Swiper_Admin::svg_icon( 'light-dark.svg', 'wp-swiper-preview__screen-icon', 'dashicons-visibility' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG file. ?>
					</button>
					<?php // A screen size of one's own for the device shown (admin.js), applied with Update; empty: the device's own, in its drawing. Turned: the two swap. No names: not sent with the slider. ?>
					<span class="wp-swiper-preview__size" role="group" aria-labelledby="wp-swiper-preview-size-label">
						<span class="wp-swiper-preview__size-label" id="wp-swiper-preview-size-label"><?php esc_html_e( 'Screen', 'wp-swiper' ); ?></span>
						<input type="number" class="wp-swiper-preview__size-w" min="<?php echo (int) self::SCREEN_LIMITS[0][0]; ?>" max="<?php echo (int) self::SCREEN_LIMITS[0][1]; ?>" step="1" aria-label="<?php esc_attr_e( 'Screen width (px)', 'wp-swiper' ); ?>">
						<span aria-hidden="true">×</span>
						<input type="number" class="wp-swiper-preview__size-h" min="<?php echo (int) self::SCREEN_LIMITS[1][0]; ?>" max="<?php echo (int) self::SCREEN_LIMITS[1][1]; ?>" step="1" aria-label="<?php esc_attr_e( 'Screen height (px)', 'wp-swiper' ); ?>">
						<span aria-hidden="true">px</span>
					</span>
					<?php // Developer mode: the slides', images' and empty spaces' boxes over the preview (assets/js/preview-dev.js). ?>
					<?php // An icon only (WP Banner's, the user's choice), its name on hover and for screen readers. ?>
					<button type="button" class="button wp-swiper-preview__dev" aria-pressed="false" title="<?php esc_attr_e( 'Developer mode: the boxes of the slides and images and the empty space around them, with their sizes', 'wp-swiper' ); ?>" aria-label="<?php esc_attr_e( 'Developer mode', 'wp-swiper' ); ?>">
						<?php echo WP_Swiper_Admin::svg_icon( 'developer-mode.svg', 'wp-swiper-preview__dev-icon', 'dashicons-editor-code' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG file. ?>
					</button>
					<?php // Every effect (admin.js): undo / redo the settings' changes and what was done in the preview. ?>
					<span class="wp-swiper-preview__history" role="group" aria-label="<?php esc_attr_e( 'Undo and redo changes', 'wp-swiper' ); ?>">
						<button type="button" class="button wp-swiper-preview__undo" disabled title="<?php esc_attr_e( 'Undo (Ctrl+Z)', 'wp-swiper' ); ?>" aria-label="<?php esc_attr_e( 'Undo', 'wp-swiper' ); ?>">
							<span class="dashicons dashicons-undo" aria-hidden="true"></span>
						</button>
						<button type="button" class="button wp-swiper-preview__redo" disabled title="<?php esc_attr_e( 'Redo (Ctrl+Shift+Z)', 'wp-swiper' ); ?>" aria-label="<?php esc_attr_e( 'Redo', 'wp-swiper' ); ?>">
							<span class="dashicons dashicons-redo" aria-hidden="true"></span>
						</button>
					</span>
					<?php // The same device as the settings' values (admin.js). ?>
					<?php WP_Swiper_Admin::render_device_switch( 'wp-swiper-preview__devices' ); ?>
					<button type="button" class="button wp-swiper-preview__update">
						<span class="dashicons dashicons-update" aria-hidden="true"></span>
						<?php esc_html_e( 'Update', 'wp-swiper' ); ?>
					</button>
				</div>
		<?php
	}

	/**
	 * Notes when the screen shown takes another device's settings (a size of
	 * one's own, a device turned).
	 */
	private static function render_notes() {
		?>
				<?php // A screen size of one's own whose width takes another device's settings (admin.js writes and shows it). ?>
				<p class="description wp-swiper-preview__hint wp-swiper-preview__size-note" hidden>
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<span class="wp-swiper-preview__size-text"></span>
				</p>
				<?php // A device turned sideways whose screen then takes another device's settings (admin.js shows it). ?>
				<?php foreach ( self::turned_notes() as $device => $note ) : ?>
					<p class="description wp-swiper-preview__hint wp-swiper-preview__turned" data-device="<?php echo esc_attr( $device ); ?>" hidden>
						<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
						<?php echo esc_html( $note ); ?>
					</p>
				<?php endforeach; ?>
		<?php
	}

	/**
	 * Hints for dragging in the preview: Collage, Content in a place, Art.
	 */
	private static function render_hints() {
		?>
				<?php // Collage only (admin.js): its photos swap places by dragging here (preview-collage.js). ?>
				<p class="description wp-swiper-preview__hint" data-effect="collage" hidden>
					<span class="dashicons dashicons-move" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag a photo onto another to swap them.', 'wp-swiper' ); ?>
				</p>
				<?php // Collage, Content in a place on (admin.js): it moves as a photo does. ?>
				<p class="description wp-swiper-preview__hint" data-effect="collage-content" hidden>
					<span class="dashicons dashicons-move" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag the content onto a photo to move it there.', 'wp-swiper' ); ?>
				</p>
				<?php // Art only (admin.js): its photos swap places by dragging here (preview-art.js). ?>
				<p class="description wp-swiper-preview__hint" data-effect="art" hidden>
					<span class="dashicons dashicons-move" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag a photo onto another to swap them.', 'wp-swiper' ); ?>
				</p>
				<?php // Art only too: the middle circle's edge resizes it (preview-art.js). ?>
				<p class="description wp-swiper-preview__hint" data-effect="art" hidden>
					<span class="dashicons dashicons-image-filter" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag the edge of the middle circle or square to resize it.', 'wp-swiper' ); ?>
				</p>
				<?php // Art's Grid shapes only (admin.js): its shapes are drawn here (preview-art.js). ?>
				<p class="description wp-swiper-preview__hint" data-effect="art-cells" hidden>
					<span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>
					<?php esc_html_e( 'Shapes: drag across cells to join them, click a shape for its corners: drag a dot to round them all, or click a dot (red) and drag it for that corner alone. Photos: drag a photo onto another to swap them.', 'wp-swiper' ); ?>
				</p>
		<?php
	}

	/**
	 * Hints for the collage's own places: Random mosaic, Scattered, Freeform,
	 * Overlap.
	 */
	private static function render_place_hints() {
		?>
				<?php // Random mosaic only (admin.js): the lines between its photos resize them. ?>
				<p class="description wp-swiper-preview__hint" data-effect="mosaic" hidden>
					<span class="dashicons dashicons-leftright" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag a line between photos to resize them.', 'wp-swiper' ); ?>
				</p>
				<?php // Scattered only (admin.js): a photo's outer edges resize it. ?>
				<p class="description wp-swiper-preview__hint" data-effect="scatter" hidden>
					<span class="dashicons dashicons-editor-expand" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag the outer edge of a photo to resize it.', 'wp-swiper' ); ?>
				</p>
				<?php // Scattered only too: a photo dropped on a dashed frame moves there (preview-collage.js). ?>
				<p class="description wp-swiper-preview__hint" data-effect="scatter" hidden>
					<span class="dashicons dashicons-move" aria-hidden="true"></span>
					<?php esc_html_e( 'Drop a photo on a dashed frame to move it to the end of that arm.', 'wp-swiper' ); ?>
				</p>
				<?php // Scattered only too: a photo's × takes its place out of the collage (preview-collage.js). ?>
				<p class="description wp-swiper-preview__hint" data-effect="scatter" hidden>
					<span class="dashicons dashicons-dismiss" aria-hidden="true"></span>
					<?php esc_html_e( 'Click × on a photo to take its place out of the collage on this device; the slide stays.', 'wp-swiper' ); ?>
				</p>
				<?php // Freeform only (admin.js): photos moved anywhere, a Gap from the others (preview-collage.js). ?>
				<p class="description wp-swiper-preview__hint" data-effect="freeform" hidden>
					<span class="dashicons dashicons-move" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag a photo anywhere: it stops a Gap away from the others and snaps to their edges. Drop it on another photo to swap the two.', 'wp-swiper' ); ?>
				</p>
				<?php // Freeform only too: a photo's corners and edges resize it. ?>
				<p class="description wp-swiper-preview__hint" data-effect="freeform" hidden>
					<span class="dashicons dashicons-editor-expand" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag a corner or an edge of a photo to resize it.', 'wp-swiper' ); ?>
				</p>
				<?php // Freeform only too: a photo's × takes its place out (preview-collage.js); the others stay where they are. ?>
				<p class="description wp-swiper-preview__hint" data-effect="freeform" hidden>
					<span class="dashicons dashicons-dismiss" aria-hidden="true"></span>
					<?php esc_html_e( 'Click × on a photo to take its place out of the collage on this device; the slide stays.', 'wp-swiper' ); ?>
				</p>
				<?php // Overlap only (admin.js): photos moved over one another, the one moved on top (preview-collage.js). ?>
				<p class="description wp-swiper-preview__hint" data-effect="overlap" hidden>
					<span class="dashicons dashicons-move" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag a photo anywhere, over the others too: the photo moved goes on top. It snaps to their edges.', 'wp-swiper' ); ?>
				</p>
				<?php // Overlap only too: a photo's corners and edges resize it. ?>
				<p class="description wp-swiper-preview__hint" data-effect="overlap" hidden>
					<span class="dashicons dashicons-editor-expand" aria-hidden="true"></span>
					<?php esc_html_e( 'Drag a corner or an edge of a photo to resize it.', 'wp-swiper' ); ?>
				</p>
				<?php // Overlap only too: a photo's buttons send it to the back or take its place out. ?>
				<p class="description wp-swiper-preview__hint" data-effect="overlap" hidden>
					<span class="dashicons dashicons-arrow-down-alt" aria-hidden="true"></span>
					<?php esc_html_e( 'Click the arrow on a photo to send it under the others, × to take its place out of the collage on this device; the slide stays.', 'wp-swiper' ); ?>
				</p>
		<?php
	}
}
