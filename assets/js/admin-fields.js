/**
 * WP Swiper slider edit screen: which fields it shows for the values chosen
 * now (syncFields() and its steps for every effect), and the buttons and
 * sliders over a field. A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.fields = function ( shared ) {
		// From the parts before this one (shared).
		var field = shared.field;
		var i18n = shared.i18n;
		var lockCentered = shared.lockCentered;
		var lockCubeFaces = shared.lockCubeFaces;
		var lockShadows = shared.lockShadows;
		var lockStackRotation = shared.lockStackRotation;
		var lockZoom = shared.lockZoom;
		var SHADOW_BACKGROUND_EFFECTS = shared.SHADOW_BACKGROUND_EFFECTS;
		var SHADOW_EFFECTS = shared.SHADOW_EFFECTS;
		var syncArt = shared.syncArt;
		var syncCollageContent = shared.syncCollageContent;
		var syncCollageStyle = shared.syncCollageStyle;
		var syncImage = shared.syncImage;
		var syncModes = shared.syncModes;
		var syncPagination = shared.syncPagination;
		var syncRatios = shared.syncRatios;
		var syncTexts = shared.syncTexts;
		var syncVideo = shared.syncVideo;
		var ZOOM_EFFECTS = shared.ZOOM_EFFECTS;
		// For the other parts.
		shared.syncFields = syncFields;
		shared.syncRange = syncRange;

		// Largest Slides per view across devices (empty tablet/mobile inherit).
		function maxPerView() {
			var max = 0;
			var inherited = 1;
			field( 'slides_per_view' ).find( '.wp-swiper-devices__input' ).each( function () {
				var value = $( this ).val() === '' ? inherited : Number( $( this ).val() );
				inherited = value;
				max = Math.max( max, value );
			} );
			return max;
		}

		/*
		 * Which fields the editor shows, greys or locks for the values chosen now.
		 * The steps run in this order: each may change what the ones before it
		 * did, and reads what they found (`s`).
		 */
		function syncFields() {
			var s = {};
			syncModes( s );
			syncSlides( s );
			syncMarquee( s );
			syncEffect( s );
			syncLook( s );
			syncVideo( s );
			syncImage( s );
			syncTexts( s );
			syncPagination( s );
			syncCollageStyle( s );
			syncRatios( s );
			syncCollageContent( s );
			syncArt( s );
			syncPlaces( s );
			// Last: the locks above may have changed the values and states shown.
			syncWidgets();
		}

		// The chosen effect's fields; Background, Wider active slide, slides
		// in view.
		function syncSlides( s ) {
			// Layout shows the chosen effect's fields only.
			$( '.wp-swiper-field[data-effects]' ).each( function () {
				$( this ).toggle( $( this ).data( 'effects' ).split( ' ' ).indexOf( s.effect ) !== -1 );
			} );
			// Direction: not where the slides only fade (Thumbnails with the Fade
			// transition; its other effects are left out above).
			if ( s.fixedDirection ) {
				field( 'direction' ).hide();
			}

			// Background: its settings once it is on (data-effects above: the effects that can be one).
			[ 'background_class', 'art_bg_size', 'art_bg_position', 'background_overlay_color' ].forEach( function ( name ) {
				field( name ).toggle( s.background );
			} );
			// Slide and Fade only (not toggle( true ): data-effects above hides it for the others).
			if ( ! s.background ) {
				field( 'background_controls' ).hide();
			}

			// Slide effect options (data-effects above) that depend on each other.
			// Wider active slide: it always crops, so only with Image fit "Cover";
			// not with slides sized by their images or a moving strip. Its size once on.
			var canExpand = s.slide && s.cover && ! s.autoWidth && ! s.marquee;
			s.expand = canExpand && $( '#wp-swiper-expand_active' ).is( ':checked' );
			field( 'expand_active' ).toggle( canExpand );
			field( 'active_width' ).toggle( s.expand );
			field( 'narrow_caption' ).toggle( s.expand );
			// Centring one slide that fills the slider changes nothing (the wider
			// active slide and slides sized by their images do use it).
			lockCentered( s.slide && ! s.autoWidth && ! s.expand && maxPerView() <= 1 );
			// "Width from image" replaces the count, and effects that always show one
			// slide have none (render.php ignores it there); it is also the visible
			// slides count of the wider active slide layout. Groups only where steps are slides.
			field( 'slides_per_view' ).toggle( ! s.autoWidth && ! s.single && ! s.lanes && ! s.drift );
			field( 'slides_per_group' ).toggle( s.slide && ! s.marquee && ! s.expand );
		}

		// Continuous scroll and Lanes: their direction's names, the
		// separator.
		function syncMarquee( s ) {
			field( 'marquee_speed' ).toggle( s.marquee );
			field( 'marquee_direction' ).toggle( s.marquee );
			// Its choices named for the Direction: a vertical strip moves up or down.
			if ( i18n.marqueeDirections ) {
				var directionNames = i18n.marqueeDirections[ s.vertical ? 'vertical' : 'horizontal' ];
				$( '#wp-swiper-marquee_direction option' ).each( function () {
					if ( directionNames[ this.value ] ) {
						this.textContent = directionNames[ this.value ];
					}
				} );
			}
			// Lanes: the first lane's way named for rows or columns (up or down);
			// its Pause on hover not for a background (no pointer reaches it).
			if ( i18n.marqueeDirections ) {
				var laneNames = i18n.marqueeDirections[ $( '#wp-swiper-lanes_orientation' ).val() === 'columns' ? 'vertical' : 'horizontal' ];
				$( '#wp-swiper-lanes_direction option' ).each( function () {
					if ( laneNames[ this.value ] ) {
						this.textContent = laneNames[ this.value ];
					}
				} );
			}
			// Drift's Slow down on hover neither.
			if ( s.background ) {
				field( 'lanes_pause' ).hide();
				field( 'drift_slow' ).hide();
			}
			// Its separator: the image to pick, the size, an image's rotation and the dot's color once chosen.
			var separator = s.marquee ? $( '#wp-swiper-marquee_separator' ).val() : 'none';
			field( 'marquee_separator' ).toggle( s.marquee );
			field( 'marquee_separator_image' ).toggle( separator === 'image' );
			field( 'marquee_separator_size' ).toggle( separator !== 'none' );
			field( 'marquee_separator_spin' ).toggle( separator === 'image' );
			field( 'marquee_separator_color' ).toggle( separator === 'dot' );
		}

		// Zoom, effect shadows and the settings of Cards, Creative,
		// Thumbnails and Cube.
		function syncEffect( s ) {
			// Zoom the main image (data-effects above: the effects that have one).
			// Slide: one slide in view on every device, or the wider active slide
			// (render.php checks the same); otherwise greyed. Its settings once on.
			var zoomEffect = ZOOM_EFFECTS.indexOf( s.effect ) !== -1;
			var canZoom = zoomEffect && ( ! s.slide || ( ! s.marquee && ! s.autoWidth && ( s.expand || maxPerView() <= 1 ) ) );
			lockZoom( zoomEffect && ! canZoom );
			var zooming = canZoom && $( '#wp-swiper-zoom' ).is( ':checked' );
			[ 'zoom_direction', 'zoom_amount', 'zoom_origin', 'zoom_duration' ].forEach( function ( name ) {
				field( name ).toggle( zooming );
			} );

			// Effect shadows (Layout, data-effects): not with "Contain", where they
			// would shade the empty band around the image too.
			lockShadows( ! s.cover );
			// Their color, while they are on.
			field( 'effect_shadow_color' ).toggle( [ 'coverflow', 'cards', 'creative' ].indexOf( s.effect ) >= 0 && s.cover && $( '#wp-swiper-effect_shadows' ).is( ':checked' ) );
			// A color's Default of the effect's own (Coverflow's shadow): data-effect-default.
			$( '.wp-swiper-color-pick[data-effect-default]' ).each( function () {
				var own = {};
				try {
					own = JSON.parse( $( this ).attr( 'data-effect-default' ) ) || {};
				} catch ( e ) {}
				$( this ).attr( 'data-default', own[ s.effect ] || $( this ).attr( 'data-base-default' ) );
			} );
			lockStackRotation( s.effect === 'cards' && ! $( '#wp-swiper-cards_tilt' ).is( ':checked' ) );
			// Creative: the neighbour settings belong to the Carousel style.
			s.carousel = s.effect === 'creative' && $( '#wp-swiper-creative_style' ).val() === 'carousel';
			[ 'creative_neighbours', 'creative_offset', 'creative_scale', 'creative_opacity' ].forEach( function ( name ) {
				field( name ).toggle( s.carousel );
			} );
			// Thumbnails: the numbers of "Custom" proportions, while any device has it.
			var customRatio = s.effect === 'thumbs' && field( 'thumbs_ratio' ).find( 'select' ).filter( function () {
				return $( this ).val() === 'custom';
			} ).length > 0;
			field( 'thumbs_ratio_custom' ).toggle( customRatio );
			// Fade: the Sweep's side and edge, while it sweeps.
			var sweep = s.effect === 'fade' && $( '#wp-swiper-fade_transition' ).val() === 'sweep';
			field( 'fade_sweep_from' ).toggle( sweep );
			field( 'fade_sweep_soft' ).toggle( sweep );
			// Cube: the shadow's size and offset with the shadow; face shading
			// not with "Contain" (it would shade the empty band too).
			var cubeShadow = $( '#wp-swiper-cube_shadow' ).is( ':checked' );
			field( 'cube_shadow_offset' ).toggle( s.effect === 'cube' && cubeShadow );
			field( 'cube_shadow_scale' ).toggle( s.effect === 'cube' && cubeShadow );
			field( 'cube_shadow_color' ).toggle( s.effect === 'cube' && cubeShadow );
			lockCubeFaces( s.effect === 'cube' && ! s.cover );
		}

		// Arrows, corners, Gradient, borders, Image shadow: their settings
		// once on.
		function syncLook( s ) {
			// The arrows' color and height, once they are on.
			field( 'navigation_color' ).toggle( $( '#wp-swiper-navigation' ).is( ':checked' ) );
			field( 'navigation_size' ).toggle( $( '#wp-swiper-navigation' ).is( ':checked' ) );
			// Rounded corners: the radius once it is on (as Image border).
			field( 'border_radius' ).toggle( $( '#wp-swiper-border_rounded' ).is( ':checked' ) );
			// Gradient: its colors once it is on.
			field( 'image_gradient' ).toggle( $( '#wp-swiper-image_gradient_on' ).is( ':checked' ) );
			// Image border: its width, line and color once it is on.
			var border = $( '#wp-swiper-image_border' ).is( ':checked' );
			field( 'image_border_width' ).toggle( border );
			field( 'image_border_style' ).toggle( border );
			field( 'image_border_color' ).toggle( border );
			// Thumbnails (their effect only): the same, their radius and their frame once on.
			field( 'thumbs_radius' ).toggle( s.effect === 'thumbs' && $( '#wp-swiper-thumbs_rounded' ).is( ':checked' ) );
			var thumbsFrame = s.effect === 'thumbs' && $( '#wp-swiper-thumbs_border' ).is( ':checked' );
			field( 'thumbs_border_width' ).toggle( thumbsFrame );
			field( 'thumbs_border_color' ).toggle( thumbsFrame );
			field( 'thumbs_active_color' ).toggle( thumbsFrame );
			// Image shadow: where the photos stand apart (WP_Swiper_Settings::shadow()
			// checks the same), and Fade's one photo: not a background (but Collage and Art,
			// whose photos stand apart there too); Creative:
			// the carousel; Slide: more than one slide in view, of their own
			// widths or a continuous scroll. Its settings once on; Art has no
			// spread (drop-shadow).
			var canShadow = SHADOW_EFFECTS.indexOf( s.effect ) !== -1 && ( ! s.background || SHADOW_BACKGROUND_EFFECTS.indexOf( s.effect ) !== -1 )
				&& ( s.effect !== 'creative' || s.carousel )
				&& ( ! s.slide || s.marquee || s.autoWidth || s.expand || maxPerView() > 1 );
			var shadowOn = canShadow && $( '#wp-swiper-image_shadow' ).is( ':checked' );
			field( 'image_shadow' ).toggle( canShadow );
			[ 'image_shadow_x', 'image_shadow_y', 'image_shadow_blur', 'image_shadow_color' ].forEach( function ( name ) {
				field( name ).toggle( shadowOn );
			} );
			field( 'image_shadow_spread' ).toggle( shadowOn && s.effect !== 'art' && s.effect !== 'text-mask' );
		}

		// Rows, blocks and menu items with nothing left in them go too.
		function syncPlaces( s ) {
			// A block titled otherwise for some effects (render_blocks(): Art's for Text mask).
			$( '.wp-swiper-subheading[data-titles]' ).each( function () {
				var titles = $( this ).data( 'titles' ) || {};
				$( this ).text( titles[ s.effect ] || $( this ).attr( 'data-title' ) );
			} );

			// Shown: not hidden by a toggle, nor as not applicable (above).
			var shown = function () {
				return this.style.display !== 'none' && ! $( this ).hasClass( 'is-not-applicable' );
			};
			// A row of fields goes too once all of them are hidden (its spacing would stay).
			$( '.wp-swiper-field-group' ).each( function () {
				$( this ).toggle( $( this ).children( '.wp-swiper-field' ).filter( shown ).length > 0 );
			} );
			// A block (its title) goes with its last field; the first one left on
			// a page has no line over it (CSS).
			$( '.wp-swiper-block' ).each( function () {
				$( this ).toggle( $( this ).find( '.wp-swiper-field' ).filter( shown ).length > 0 );
			} );
			$( '.wp-swiper-page' ).each( function () {
				$( this ).find( '.wp-swiper-block' ).removeClass( 'is-first' ).filter( function () {
					return this.style.display !== 'none';
				} ).first().addClass( 'is-first' );
			} );
			// So does the menu item of a page with nothing left in it.
			$( '.wp-swiper-page' ).each( function () {
				var empty = $( this ).find( '.wp-swiper-field' ).filter( shown ).length === 0;
				$( '.wp-swiper-menu__item[data-page="' + $( this ).data( 'page' ) + '"]' ).toggle( ! empty );
			} );
			// The page in view lost its item (Thumbnails, another effect chosen):
			// Layout, the nearest one, instead.
			if ( shared.$menu ) {
				var $shown = shared.$menu.filter( function () {
					return this.style.display !== 'none';
				} );
				if ( ! $shown.filter( '[aria-current="true"]' ).length ) {
					shared.showPage( ( $shown.filter( '[data-page="layout"]' ).length ? $shown.filter( '[data-page="layout"]' ) : $shown.first() ).data( 'page' ) );
				}
			}
		}

		/*
		 * A slider beside a number (a field's "range": speed, delay, radii):
		 * at the number shown — a field per device: the device shown's, or
		 * (empty) the value it inherits (its placeholder) — greyed with it.
		 */
		function syncRange( $field ) {
			$field.find( '.wp-swiper-range' ).each( function () {
				var $number = rangeNumber( this );
				var value = $number.val();
				$( this )
					.val( '' !== value ? value : ( $number.attr( 'placeholder' ) || 0 ) )
					.prop( 'disabled', $number.prop( 'readOnly' ) || $number.prop( 'disabled' ) );
			} );
		}
		// A slider's number: the one shown (a field per device has one each).
		function rangeNumber( range ) {
			return $( range ).siblings( 'input[type="number"]' ).filter( function () {
				return ! this.hidden;
			} ).first();
		}

		/*
		 * Buttons over a select (Direction) and sliders beside a number (speed,
		 * delay, radii). The select and the number stay the fields: the locks set
		 * them (without events), so these follow them after every sync.
		 */
		function syncWidgets() {
			$( '.wp-swiper-field--segmented .wp-swiper-segmented' ).each( function () {
				var $select = $( this ).siblings( 'select' );
				$( this ).find( '.wp-swiper-segmented__btn' ).each( function () {
					$( this )
						.attr( 'aria-pressed', $( this ).data( 'value' ) === $select.val() ? 'true' : 'false' )
						.prop( 'disabled', $select.prop( 'disabled' ) );
				} );
			} );
			syncRange( $( '#wp-swiper-settings' ) );
		}

		$( '#wp-swiper-settings' )
			.on( 'click', '.wp-swiper-field--segmented .wp-swiper-segmented__btn', function () {
				var $select = $( this ).closest( '.wp-swiper-field' ).find( 'select' );
				if ( ! $select.prop( 'disabled' ) && $select.val() !== $( this ).data( 'value' ) ) {
					// syncFields (bound to "change") updates the buttons.
					$select.val( $( this ).data( 'value' ) ).trigger( 'change' );
				}
			} )
			.on( 'input', '.wp-swiper-range', function () {
				rangeNumber( this ).val( this.value );
				// Per device: the devices inheriting it show the new value.
				var $field = $( this ).closest( '.wp-swiper-field--responsive' );
				if ( $field.length && shared.syncResponsive ) {
					shared.syncResponsive( $field );
				}
			} )
			// A number typed: its slider follows.
			.on( 'input', '.wp-swiper-field__row--range input[type="number"]', function () {
				syncRange( $( this ).closest( '.wp-swiper-field' ) );
			} );
	};
}( jQuery ) );
