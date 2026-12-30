/**
 * WP Swiper slider edit screen: which fields the Video, Image, Caption,
 * Description and Pagination settings show or lock (steps of admin-fields.js
 * syncFields()). A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.contentFields = function ( shared ) {
		// From the parts before this one (shared).
		var $list = shared.$list;
		var field = shared.field;
		var hasDescriptions = shared.hasDescriptions;
		var lockable = shared.lockable;
		// For the other parts.
		shared.syncVideo = syncVideo;
		shared.syncImage = syncImage;
		shared.syncTexts = syncTexts;
		shared.syncPagination = syncPagination;

		// Video: the controls show (on) without autoplay, or nobody could start it;
		// waiting for the end needs the slider's autoplay and the video's own;
		// a video that is waited for plays once (no loop).
		var lockVideoControls = lockable( 'video_controls', true );
		var lockVideoWait = lockable( 'video_wait' );
		var lockVideoLoop = lockable( 'video_loop' );
		// Background: its videos play by themselves, muted (nobody can reach controls under the content).
		var lockVideoAutoplay = lockable( 'video_autoplay', true );
		var lockVideoMuted = lockable( 'video_muted', true );

		var VIDEO_FIELDS = [ 'video_posters', 'video_autoplay', 'video_muted', 'video_loop', 'video_controls', 'video_pause', 'video_wait', 'video_preload' ];

		// Autoplay's fields and the Video page.
		function syncVideo( s ) {
			// Continuous scroll: the delay shown greyed (locked above), the pause
			// applies (frontend.js stops the strip where it is).
			field( 'autoplay_delay' ).toggle( s.autoplay || s.marquee );
			field( 'pause_on_hover' ).toggle( s.autoplay || s.marquee );

			// Video: its page (menu item) only while some slide is a video.
			var hasVideo = $list.find( '.wp-swiper-slide--video' ).length > 0;
			// Not for Lanes and Drift, which leave the videos out (photos only).
			var videos = hasVideo && ! s.lanes && ! s.drift;
			VIDEO_FIELDS.forEach( function ( name ) {
				field( name ).toggle( videos );
			} );
			// Lightbox: video slides in it, while there are some.
			field( 'lightbox_videos' ).toggle( videos && $( '#wp-swiper-lightbox' ).is( ':checked' ) );
			lockVideoAutoplay( s.background );
			lockVideoMuted( s.background );
			var videoAutoplay = $( '#wp-swiper-video_autoplay' ).is( ':checked' );
			// Shown on without autoplay; a background has none (off).
			lockVideoControls( ! videoAutoplay || s.background, ! s.background );
			lockVideoWait( ! s.autoplay || s.marquee || ! videoAutoplay );
			lockVideoLoop( ! $( '#wp-swiper-video_wait' ).prop( 'disabled' ) && $( '#wp-swiper-video_wait' ).is( ':checked' ) );
		}

		// Height Auto, Image fit's help, the image's place, the caption's
		// background.
		function syncImage( s ) {
			// Height "Auto" on a device (its unit, else the larger screen's): its
			// number does not apply there (greyed, kept), as Art's Size. Still
			// read-only everywhere while a background locks it (lockHeight).
			var heightUnit = 'px';
			[ 'desktop', 'tablet', 'mobile' ].forEach( function ( device ) {
				var suffix = device === 'desktop' ? '' : '_' + device;
				heightUnit = $( '#wp-swiper-height_unit' + suffix ).val() || heightUnit;
				$( '#wp-swiper-height' + suffix ).prop( 'readOnly', heightUnit === 'auto' || s.background ).toggleClass( 'is-unused', heightUnit === 'auto' && ! s.background );
			} );
			// Fields with their own help text for "Contain".
			$( '.wp-swiper-help-contain' ).each( function () {
				$( this ).prop( 'hidden', s.cover ).siblings( '.wp-swiper-help' ).prop( 'hidden', ! s.cover );
			} );
			// And for Lanes and Drift (instead of both of those).
			$( '.wp-swiper-help-stream' ).each( function () {
				var stream = s.lanes || s.drift;
				$( this ).prop( 'hidden', ! stream );
				if ( stream ) {
					$( this ).siblings( '.wp-swiper-help, .wp-swiper-help-contain' ).prop( 'hidden', true );
				}
			} );
			// Alignment of a whole ("Contain") image, across the slider axis.
			field( 'image_align' ).toggle( ! s.cover && ! s.vertical );
			field( 'image_align_vertical' ).toggle( ! s.cover && s.vertical );
			// The part kept of a cropped ("Cover") image; a background and a collage
			// always crop (Image fit locked above); slides sized by their images do not.
			field( 'image_position' ).toggle( s.cover && ! s.autoWidth );
			// Each image's own position too (render.php uses it on the same terms).
			$list.toggleClass( 'wp-swiper-slides--positions', s.cover && ! s.autoWidth );
			// Caption background options, only with a background.
			var captionBg = $( '#wp-swiper-caption_bg' ).is( ':checked' );
			field( 'caption_bg_style' ).toggle( captionBg );
			// One color (fading or solid), or a Custom gradient's own colors.
			var captionCustom = $( '#wp-swiper-caption_bg_style' ).val() === 'custom';
			field( 'caption_bg_color' ).toggle( captionBg && ! captionCustom );
			field( 'caption_bg_gradient' ).toggle( captionBg && captionCustom );
		}

		// Lightbox, captions and descriptions.
		function syncTexts( s ) {
			var lightbox = $( '#wp-swiper-lightbox' ).is( ':checked' );
			// Rounded corners of the image: the radius once on (as the slider's).
			field( 'lightbox_border_rounded' ).toggle( lightbox );
			field( 'lightbox_radius' ).toggle( lightbox && $( '#wp-swiper-lightbox_border_rounded' ).is( ':checked' ) );
			field( 'lightbox_thumbs' ).toggle( lightbox && s.effect === 'thumbs' );
			field( 'lightbox_thumbs_radius' ).toggle( lightbox && s.effect === 'thumbs' && $( '#wp-swiper-lightbox_thumbs' ).is( ':checked' ) );

			// Descriptions: under a horizontal slider with a current slide, not as a
			// background (WP_Swiper_Settings::can_describe()); the page is greyed
			// otherwise, and while no slide has one.
			// Art: always under it (Direction does not apply).
			var art = s.effect === 'art' || s.effect === 'text-mask';
			// On the slide (description_on_slide()): a vertical slider's too.
			var placeable = ! art && ! s.background && ! s.marquee && ! s.collage && ! s.lanes && ! s.drift;
			var onSlide = placeable && $( '#wp-swiper-description_place' ).val() === 'slide';
			var describable = art || onSlide || ( placeable && ! s.verticalEverywhere );
			var described = hasDescriptions();
			shared.descriptionsOnSlides = onSlide && described;
			field( 'description_place' ).toggle( placeable );
			// The texts' and the button's place (content_classes()).
			shared.contentPlaceable = placeable;
			var movable = placeable && $( '#wp-swiper-caption_orientation' ).val() === 'horizontal';
			field( 'content_align' ).toggle( movable );
			field( 'content_valign' ).toggle( movable );
			// With what shows on hover (is_reveal()): not a Cube.
			field( 'description_always' ).toggle( onSlide && s.effect !== 'cube' && $( '#wp-swiper-button_reveal' ).val() === 'hover' );
			field( 'description_offset' ).toggle( ! onSlide );
			field( 'description_transition' ).toggle( ! onSlide );
			// Captions: none as a background either (WP_Swiper_Settings::can_caption());
			// the Caption page is greyed then, as while no slide has one.
			shared.captionsShown = ! s.background;
			if ( shared.$captionBox ) {
				shared.syncCaptions();
			}
			if ( shared.syncButtons ) {
				shared.syncButtons();
			}
			shared.syncDescriptions( ! described ? 'empty' : ( describable ? '' : ( placeable ? 'vertical' : 'unavailable' ) ) );
			field( 'description_lightbox' ).toggle( lightbox && describable && described );
			// Where they go, and (under the image) how wide the text is.
			var lightboxText = lightbox && describable && described && $( '#wp-swiper-description_lightbox' ).is( ':checked' );
			field( 'description_lightbox_place' ).toggle( lightboxText );
			var textUnder = lightboxText && $( '#wp-swiper-description_lightbox_place' ).val() === 'under';
			field( 'description_lightbox_width' ).toggle( textUnder );
			field( 'description_lightbox_max' ).toggle( textUnder );
			field( 'description_color' ).toggle( $( '#wp-swiper-description_own_color' ).is( ':checked' ) );
		}

		// Pagination.
		function syncPagination( s ) {
			// Pagination layout: one position field per direction.
			// Its type on each device (an empty tablet or mobile one: the larger screen's).
			var desktopType = $( '#wp-swiper-pagination' ).val();
			var tabletType = $( '#wp-swiper-pagination_tablet' ).val() || desktopType;
			var types = [ desktopType, tabletType, $( '#wp-swiper-pagination_mobile' ).val() || tabletType ];
			// Scrollbar (WP_Swiper_Settings::can_scrollbar()): offered where it can be,
			// bullets in its place elsewhere; no loop with it.
			var canScroll = s.slide && ! s.background && ! s.expand && ! s.marquee;
			field( 'pagination' ).find( 'option[value="scrollbar"]' ).each( function () {
				this.hidden = ! canScroll && ! this.selected;
			} );
			if ( ! canScroll ) {
				types = types.map( function ( type ) {
					return 'scrollbar' === type ? 'bullets' : type;
				} );
			}
			var uses = function ( type ) {
				return types.indexOf( type ) !== -1;
			};
			var scrolls = uses( 'scrollbar' );
			if ( scrolls ) {
				shared.lockLoop( true, false );
			}
			var paginated = uses( 'bullets' ) || uses( 'fraction' ) || uses( 'progress' ) || scrolls;
			field( 'pagination_position' ).toggle( paginated && ! s.vertical );
			field( 'pagination_position_vertical' ).toggle( paginated && s.vertical );
			field( 'pagination_placement' ).toggle( paginated );
			field( 'pagination_offset' ).toggle( paginated );
			field( 'pagination_width' ).toggle( paginated && ! s.vertical );
			// Its look: the bullets' or the fraction's, and its own colours once on
			// (the fraction has one colour: the current one's).
			var bullets = uses( 'bullets' );
			var progress = uses( 'progress' );
			[ 'pagination_bullet_width', 'pagination_bullet_height', 'pagination_bullet_radius', 'pagination_bullet_gap', 'pagination_bullet_active' ].forEach( function ( name ) {
				field( name ).toggle( bullets );
			} );
			field( 'pagination_fraction_size' ).toggle( uses( 'fraction' ) );
			// Progress bars: their sizes and labels.
			[ 'pagination_progress_labels', 'pagination_progress_gap', 'pagination_progress_width' ].forEach( function ( name ) {
				field( name ).toggle( progress );
			} );
			field( 'pagination_progress_height' ).toggle( progress || scrolls );
			field( 'pagination_progress_font_size' ).toggle( progress && $( '#wp-swiper-pagination_progress_labels' ).val() !== 'none' );
			field( 'pagination_colors' ).toggle( paginated );
			var ownColors = paginated && $( '#wp-swiper-pagination_colors' ).is( ':checked' );
			field( 'pagination_color' ).toggle( ownColors );
			// The others' colour: the bullets' and the bars' (their track and labels).
			field( 'pagination_inactive_color' ).toggle( ownColors && ( bullets || progress || scrolls ) );
		}
	};
}( jQuery ) );
