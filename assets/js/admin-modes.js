/**
 * WP Swiper slider edit screen: what an effect or a mode (Background,
 * Thumbnails, a continuous scroll) locks (a step of admin-fields.js
 * syncFields()). A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.modes = function ( shared ) {
		// From the parts before this one (shared).
		var $list = shared.$list;
		var BACKGROUND_EFFECTS = shared.BACKGROUND_EFFECTS;
		var field = shared.field;
		var i18n = shared.i18n;
		var lockable = shared.lockable;
		var lockableValue = shared.lockableValue;
		var SINGLE_SLIDE_EFFECTS = shared.SINGLE_SLIDE_EFFECTS;
		// For the other parts.
		shared.syncModes = syncModes;

		// Fade only slides horizontally (render.php does the same).
		var lockDirection = lockableValue( 'direction', 'horizontal' );
		shared.lockDirection = lockDirection;
		// "Width from image": the slide has the image's proportions, nothing to crop or fit.
		var lockFit = lockableValue( 'image_fit', 'cover' );
		shared.lockFit = lockFit;
		var lockCentered = lockable( 'centered_slides' );
		shared.lockCentered = lockCentered;
		var lockCubeFaces = lockable( 'cube_slide_shadows' );
		shared.lockCubeFaces = lockCubeFaces;
		var lockShadows = lockable( 'effect_shadows' );
		shared.lockShadows = lockShadows;
		// Cards: no rotation at all without "Rotate cards".
		var lockStackRotation = lockableValue( 'cards_rotate' );
		shared.lockStackRotation = lockStackRotation;
		// Thumbnails: per view sizes nothing where "Thumbnail height" is set on every device.
		var lockThumbsPerView = lockableValue( 'thumbs_per_view' );
		shared.lockThumbsPerView = lockThumbsPerView;

		// A click opens either links or the lightbox: unavailable while any slide
		// has a link, or behind a block's content (Background).
		var lockLightbox = lockable( 'lightbox' );
		// Background: as tall as its block (the values kept, greyed); no hover reaches it.
		var lockHeight = lockableValue( 'height' );
		shared.lockHeight = lockHeight;
		var lockPause = lockable( 'pause_on_hover' );
		var lockCollagePause = lockable( 'collage_pause' );
		shared.lockCollagePause = lockCollagePause;
		// Zoom: the Slide effect has a main image only with one slide in view or the wider active slide.
		var lockZoom = lockable( 'zoom' );
		shared.lockZoom = lockZoom;

		// Vertical on the device shown (the fields that depend on it follow the
		// device); on every device: no descriptions under the slider.
		function syncDirection( s ) {
			s.vertical = shared.valueOn( 'direction' ) === 'vertical';
			s.verticalEverywhere = [ 'desktop', 'tablet', 'mobile' ].every( function ( device ) {
				return shared.valueOn( 'direction', device ) === 'vertical';
			} );
		}

		// "Thumbnail height" on every device (empty tablet/mobile inherit; 0 = none).
		function thumbsHeightEverywhere() {
			var all = true;
			var inherited = '';
			field( 'thumbs_height' ).find( '.wp-swiper-devices__input' ).each( function () {
				var value = $( this ).val() === '' ? inherited : $( this ).val();
				inherited = value;
				all = all && Number( value ) > 0;
			} );
			return all;
		}

		// Continuous scroll runs on its own (render.php ignores these for it); so
		// does a background, with the slider's autoplay (render.php forces it).
		var lockSpeed = lockableValue( 'speed' );
		var lockDelay = lockableValue( 'autoplay_delay' );
		var lockLoop = lockable( 'loop', true ); // Both always loop.
		shared.lockLoop = lockLoop;
		var lockAutoplay = lockable( 'autoplay' );
		var lockNavigation = lockable( 'navigation' );
		var lockPagination = lockableValue( 'pagination', 'none' );
		var lockKeyboard = lockable( 'keyboard' );
		// A background's pagination is over its slides (render.php background_settings()).
		var lockPlacement = lockableValue( 'pagination_placement', 'inside' );
		var lockMouseDrag = lockable( 'mouse_drag' );

		// Any slide with a link (a video slide's is not used).
		function hasLinks() {
			return $list.find( '.wp-swiper-slide:not(.wp-swiper-slide--video) input[name="wp_swiper_slides[link][]"]' ).filter( function () {
				return $.trim( this.value ) !== '';
			} ).length > 0;
		}

		// The effect and the modes that make other settings unused: locked
		// first, so the values read after are the ones that apply.
		function syncModes( s ) {
			s.effect = $( '#wp-swiper-effect' ).val();
			// The fields Art hid (below) back first: another effect has its say on them.
			$( '.wp-swiper-field.is-art-hidden' ).removeClass( 'is-art-hidden' ).show();
			s.single = SINGLE_SLIDE_EFFECTS.indexOf( s.effect ) !== -1;

			// Slide effect modes (Layout) that make other settings unused: locked
			// first, so the values read below are the ones that apply.
			s.slide = s.effect === 'slide';
			s.autoWidth = s.slide && $( '#wp-swiper-auto_width' ).is( ':checked' );
			s.marquee = s.slide && $( '#wp-swiper-marquee' ).is( ':checked' );
			// Collage: not a slider; its places crop their photos (render.php does the same).
			s.collage = s.effect === 'collage';
			// Lanes: not a slider either; photos cropped to the lanes' proportions,
			// moving on their own (render.php does the same).
			s.lanes = s.effect === 'lanes';
			// Drift: the same (render.php too); photos drifting at different depths.
			s.drift = s.effect === 'drift';
			// The block's background: behind its content, it plays on its own.
			s.background = BACKGROUND_EFFECTS.indexOf( s.effect ) !== -1 && $( '#wp-swiper-background' ).is( ':checked' );
			var still = s.marquee || s.background;
			// "Show arrows and pagination": a Slide or Fade background keeps those and the keyboard.
			s.bgControls = s.background && ( s.effect === 'slide' || s.effect === 'fade' ) && $( '#wp-swiper-background_controls' ).is( ':checked' );
			var noControls = still && ! ( s.bgControls && ! s.marquee );
			lockSpeed( s.marquee );
			lockDelay( s.marquee );
			lockLoop( still );
			// The marquee has its own (off); a background the slider's (on).
			lockAutoplay( still, s.background && ! s.marquee );
			lockNavigation( noControls );
			lockPagination( noControls );
			lockKeyboard( noControls );
			lockPlacement( s.bgControls && ! s.marquee );
			lockMouseDrag( still );
			lockPause( s.background );
			lockCollagePause( s.background );
			lockHeight( s.background );
			lockLightbox( hasLinks() || s.background );
			// A background crops its images to fill the block.
			lockFit( s.autoWidth || s.collage || s.lanes || s.drift || s.background );
			// After the locks on the Controls fields (see syncControls).
			shared.syncControls( s.effect );

			s.autoplay = $( '#wp-swiper-autoplay' ).is( ':checked' );

			// Before reading Direction: locked, it shows the fixed value.
			// Fading slides: the Fade effect, or Thumbnails with the Fade transition.
			s.fixedDirection = s.effect === 'fade' || s.collage || s.lanes || s.drift || s.effect === 'art' || s.effect === 'text-mask' || ( s.effect === 'thumbs' && $( '#wp-swiper-thumbs_transition' ).val() === 'fade' );
			lockDirection( s.fixedDirection );
			syncDirection( s );
			s.cover = $( '#wp-swiper-image_fit' ).val() === 'cover';

			// Height says what it measures: the slides, or the whole vertical slider.
			if ( i18n.heightLabels ) {
				field( 'height' ).find( '.wp-swiper-field__head label' ).text(
					s.collage ? i18n.heightLabels.collage : s.lanes || s.drift ? i18n.heightLabels.stream : ( s.vertical ? i18n.heightLabels.vertical : ( s.effect === 'thumbs' ? i18n.heightLabels.thumbs : i18n.heightLabels.horizontal ) )
				);
			}
			lockThumbsPerView( s.effect === 'thumbs' && thumbsHeightEverywhere() );
		}
	};
}( jQuery ) );
