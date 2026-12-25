/**
 * WP Swiper slider edit screen, the preview: its frame fitted into the
 * column, and the form posted into it (Update). A part of admin.js, run by it
 * (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.frame = function ( shared ) {
		var $preview = $( '.wp-swiper-preview' );
		if ( ! $preview.length ) {
			return;
		}
		// From the parts before this one (shared).
		var $drawings = shared.$drawings;
		var $stage = shared.$stage;
		var $turn = shared.$turn;
		var $update = shared.$update;
		var applyScreens = shared.applyScreens;
		var canTurn = shared.canTurn;
		var drawings = shared.drawings;
		var i18n = shared.i18n;
		var isTurned = shared.isTurned;
		var ownScreen = shared.ownScreen;
		var prepareForm = shared.prepareForm;
		var previewFrame = shared.previewFrame;
		var sizes = shared.sizes;

		var $screenNote = $preview.find( '.wp-swiper-preview__size-note' );
		// Which device's settings a screen this wide takes (WP_Swiper_Preview::device_at()).
		var deviceAt = function ( width ) {
			return width <= 767 ? 'mobile' : ( width <= 1024 ? 'tablet' : 'desktop' );
		};

		var fitPreview = function () {
			var turn = isTurned();
			var own = ownScreen();
			var base = own || sizes[ shared.currentDevice ];
			var size = turn ? [ base[ 1 ], base[ 0 ] ] : base;
			var device = drawings[ shared.currentDevice ];
			var image = $drawings.filter( '[data-device="' + shared.currentDevice + '"]' )[ 0 ];
			// A size of one's own: a plain frame, no drawing.
			var inDevice = ! own && !! ( device && image );
			// px of the frame per unit of the drawing (its screen as wide as the
			// upright frame); the whole device's size, and the screen's place in it.
			var unit = inDevice ? sizes[ shared.currentDevice ][ 0 ] / device.screen[ 2 ] : 1;
			var upright = inDevice ? [ device.width * unit, device.height * unit ] : size;
			var outer = turn ? [ upright[ 1 ], upright[ 0 ] ] : upright;
			var offset = [ 0, 0 ];
			if ( inDevice ) {
				// A quarter turn clockwise takes a point ( x, y ) of the drawing to ( height - y, x ).
				offset = turn ?
					[ ( device.height - device.screen[ 1 ] - device.screen[ 3 ] ) * unit, device.screen[ 0 ] * unit ] :
					[ device.screen[ 0 ] * unit, device.screen[ 1 ] * unit ];
			}
			var width = $stage.width();
			// The whole frame in view: no taller than the window leaves room for.
			var height = Math.max( 300, window.innerHeight - 180 );
			var scale = Math.min( 1, width / outer[ 0 ], height / outer[ 1 ] );
			var left = Math.max( 0, ( width - outer[ 0 ] * scale ) / 2 );

			previewFrame.style.width = size[ 0 ] + 'px';
			previewFrame.style.height = size[ 1 ] + 'px';
			previewFrame.style.transform = 'scale(' + scale + ')';
			previewFrame.style.left = ( left + offset[ 0 ] * scale ) + 'px';
			previewFrame.style.top = ( offset[ 1 ] * scale ) + 'px';
			previewFrame.style.borderRadius = inDevice ? ( device.radius * unit ) + 'px' : '';
			$preview.toggleClass( 'wp-swiper-preview--device', inDevice );
			$drawings.each( function () {
				this.hidden = this !== image || ! inDevice;
			} );
			if ( inDevice ) {
				// Turned: drawn upright, then turned round its top left corner,
				// which goes to the right of its box.
				image.style.left = ( left + ( turn ? outer[ 0 ] * scale : 0 ) ) + 'px';
				image.style.width = ( upright[ 0 ] * scale ) + 'px';
				image.style.height = ( upright[ 1 ] * scale ) + 'px';
				image.style.transform = turn ? 'rotate(90deg)' : '';
			}
			$stage.css( 'height', Math.ceil( outer[ 1 ] * scale ) + 'px' );
			// The button (Tablet, Mobile) and the note of the device turned.
			$turn.prop( 'disabled', ! canTurn() ).attr( 'aria-pressed', turn ? 'true' : 'false' );
			// A size of one's own has a note of its own (below).
			$preview.find( '.wp-swiper-preview__turned' ).each( function () {
				this.hidden = ! turn || !! own || $( this ).data( 'device' ) !== shared.currentDevice;
			} );
			// A size of one's own whose width takes another device's settings.
			var takes = own ? deviceAt( size[ 0 ] ) : shared.currentDevice;
			var names = i18n.deviceNames || {};
			$screenNote.prop( 'hidden', takes === shared.currentDevice || ! i18n.screenNote );
			if ( takes !== shared.currentDevice && i18n.screenNote ) {
				$screenNote.find( '.wp-swiper-preview__size-text' ).text( i18n.screenNote.replace( '%1$s', size[ 0 ] ).replace( '%2$s', names[ takes ] || takes ) );
			}
		};
		shared.fitPreview = fitPreview;

		var updatePreview = function () {
			// The screen sizes typed apply now (the frame takes its size).
			applyScreens();
			prepareForm();
			var $form = $( '<form method="post" hidden></form>' ).attr( {
				action: $preview.data( 'url' ),
				target: previewFrame.name
			} );
			var add = function ( name, value ) {
				$( '<input type="hidden">' ).attr( 'name', name ).val( value ).appendTo( $form );
			};
			add( 'action', $preview.data( 'action' ) );
			add( 'post_id', $preview.data( 'post' ) );
			add( '_wpnonce', $preview.data( 'nonce' ) );
			// Read now: the locked fields lock again right after (prepareForm).
			$( '#post' ).serializeArray().forEach( function ( item ) {
				if ( /^wp_swiper_(settings|slides)\[/.test( item.name ) ) {
					add( item.name, item.value );
				}
			} );
			$form.appendTo( document.body );
			$form[ 0 ].submit();
			$form.remove();
			$update.removeClass( 'is-stale' );
			markShown();
		};
		shared.updatePreview = updatePreview;

		// The Styles (fields shown as icons) the preview shows now.
		var markShown = function () {
			$( '#wp-swiper-settings .wp-swiper-field--tiles select' ).each( function () {
				$( this ).data( 'shown', $( this ).val() );
			} );
		};

		$update.on( 'click', updatePreview );

		// Another Effect, or a Style picked from its icons (the Collage's,
		// Art's, Text mask's Strips go): the preview follows at once (each
		// new post into the frame replaces the one before). Only the choices
		// made here: Undo / Redo set the values without "change" (the
		// preview stays, Update says it is out of date); the other settings
		// wait for Update.
		var autoUpdate = function () {
			updatePreview();
		};
		$( '#wp-swiper-effect' ).on( 'change', autoUpdate );
		$( '#wp-swiper-settings' ).on( 'change', '.wp-swiper-field--tiles select', function () {
			// The Style the preview shows clicked again: nothing new to show.
			if ( $( this ).data( 'shown' ) !== $( this ).val() ) {
				autoUpdate();
			}
		} );
		markShown();
	};
}( jQuery ) );
