/**
 * WP Swiper slider edit screen, the preview: the size its frame has (the
 * device turned sideways, a screen size of one's own). A part of admin.js,
 * run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.frameSize = function ( shared ) {
		var $preview = $( '.wp-swiper-preview' );
		if ( ! $preview.length ) {
			return;
		}
		var $stage = $preview.find( '.wp-swiper-preview__stage' );
		shared.$stage = $stage;
		var $update = $preview.find( '.wp-swiper-preview__update' );
		shared.$update = $update;
		var previewFrame = $preview.find( '.wp-swiper-preview__frame' )[ 0 ];
		shared.previewFrame = previewFrame;
		var sizes = $preview.data( 'sizes' );
		shared.sizes = sizes;
		var drawings = $preview.data( 'devices' ) || {};
		shared.drawings = drawings;
		var $drawings = $preview.find( '.wp-swiper-preview__device' );
		shared.$drawings = $drawings;

		/*
		 * At the size of the device being edited (setDevice()). Tablet and
		 * Mobile: in the device drawn for it (WP_Swiper_Preview::DEVICES), the
		 * frame in its screen with its rounded corners; the drawing over it
		 * (a camera or bar over the page, as on a real one), letting the
		 * clicks through. Drawing and frame scale as one.
		 *
		 * Turned sideways (Tablet, Mobile; the button by the devices): the
		 * frame's sides swapped, the drawing a quarter turn clockwise round
		 * it. The slider then takes the settings of the device its width
		 * falls in, as on the site (the note under the bar says which). Kept
		 * per device for the next visit (this browser only).
		 */
		var TURN_KEY = 'wpSwiperTurned';
		var turned = {};
		try {
			turned = JSON.parse( window.localStorage.getItem( TURN_KEY ) ) || {};
		} catch ( e ) {}
		var $turn = $preview.find( '.wp-swiper-preview__rotate' );
		shared.$turn = $turn;
		var canTurn = function () {
			return shared.currentDevice !== 'desktop' && !! drawings[ shared.currentDevice ];
		};
		shared.canTurn = canTurn;
		var isTurned = function () {
			return canTurn() && !! turned[ shared.currentDevice ];
		};
		shared.isTurned = isTurned;

		/*
		 * A screen size of one's own per device (the two fields in the bar,
		 * as WP Banner's): what is typed applies with Update, as the other
		 * changes; empty, the device's own size (its placeholder). Kept as
		 * typed, [ width or null, height or null ] of the device held upright,
		 * so a tablet or phone turned shows the two swapped and turned back
		 * as typed. Shown in a plain frame (the drawings have their own
		 * proportions). Kept per device for the next visit (this browser
		 * only, not with the slider).
		 */
		var SCREEN_KEY = 'wpSwiperScreens';
		var screenLimits = $preview.data( 'screen-limits' ) || [ [ 240, 3840 ], [ 240, 2160 ] ];
		var screens = {};
		try {
			screens = JSON.parse( window.localStorage.getItem( SCREEN_KEY ) ) || {};
		} catch ( e ) {}
		var draftScreens = $.extend( true, {}, screens );
		var $screenWidth = $preview.find( '.wp-swiper-preview__size-w' );
		var $screenHeight = $preview.find( '.wp-swiper-preview__size-h' );
		// The device's own size, or its size of one's own (applied), upright.
		var ownScreen = function () {
			var own = screens[ shared.currentDevice ];
			var usual = sizes[ shared.currentDevice ];
			return own && ( own[ 0 ] || own[ 1 ] ) ? [ own[ 0 ] || usual[ 0 ], own[ 1 ] || usual[ 1 ] ] : null;
		};
		shared.ownScreen = ownScreen;
		// The fields: the device's size of one's own as typed, its own size
		// as the placeholder; turned, the two swapped.
		var syncScreenFields = function () {
			var own = draftScreens[ shared.currentDevice ] || [ null, null ];
			var usual = sizes[ shared.currentDevice ];
			var order = isTurned() ? [ 1, 0 ] : [ 0, 1 ];
			[ $screenWidth, $screenHeight ].forEach( function ( $input, i ) {
				var side = order[ i ];
				$input.attr( {
					placeholder: usual[ side ],
					min: screenLimits[ side ][ 0 ],
					max: screenLimits[ side ][ 1 ]
				} ).val( own[ side ] ? own[ side ] : '' );
			} );
		};
		shared.syncScreenFields = syncScreenFields;
		var readScreen = function ( $input, limits ) {
			var value = parseFloat( $input.val() );
			return $input.val() === '' || ! isFinite( value ) ? null : Math.round( Math.min( limits[ 1 ], Math.max( limits[ 0 ], value ) ) );
		};
		var screenInput = function () {
			var turn = isTurned();
			var width = readScreen( turn ? $screenHeight : $screenWidth, screenLimits[ 0 ] );
			var height = readScreen( turn ? $screenWidth : $screenHeight, screenLimits[ 1 ] );
			if ( width === null && height === null ) {
				delete draftScreens[ shared.currentDevice ];
			} else {
				draftScreens[ shared.currentDevice ] = [ width, height ];
			}
			$update.addClass( 'is-stale' );
		};
		$screenWidth.add( $screenHeight ).on( 'input', screenInput ).on( 'change', function () {
			screenInput();
			// Within the limits as they will apply.
			syncScreenFields();
		} ).on( 'keydown', function ( e ) {
			// Enter: Update (not the slider's form sent).
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				screenInput();
				syncScreenFields();
				$update.trigger( 'click' );
			}
		} );
		// Update: the sizes typed apply (and are kept for the next visit).
		var applyScreens = function () {
			screens = $.extend( true, {}, draftScreens );
			try {
				window.localStorage.setItem( SCREEN_KEY, JSON.stringify( screens ) );
			} catch ( e ) {}
			shared.fitPreview();
		};
		shared.applyScreens = applyScreens;

		/*
		 * The turn itself, seen: the device as it was (its box on screen)
		 * turned a quarter round into its new place and size (the stage
		 * drawn turned back, then let go). Not with reduced motion.
		 */
		var shownBox = function () {
			var image = $drawings.filter( function () {
				return ! this.hidden;
			} )[ 0 ];
			return ( image || previewFrame ).getBoundingClientRect();
		};
		$turn.on( 'click', function () {
			if ( ! canTurn() ) {
				return;
			}
			var from = shownBox();
			turned[ shared.currentDevice ] = ! turned[ shared.currentDevice ];
			try {
				window.localStorage.setItem( TURN_KEY, JSON.stringify( turned ) );
			} catch ( e ) {}
			var stage = $stage[ 0 ];
			stage.style.transition = 'none';
			stage.style.transform = '';
			shared.fitPreview();
			// The size fields swapped with it.
			syncScreenFields();
			if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
				return;
			}
			var to = shownBox();
			var origin = stage.getBoundingClientRect();
			// Round the new box's middle: back the other way, its sides as they were, where it was.
			var middle = [ to.left + to.width / 2 - origin.left, to.top + to.height / 2 - origin.top ];
			var shift = [ from.left + from.width / 2 - ( to.left + to.width / 2 ), from.top + from.height / 2 - ( to.top + to.height / 2 ) ];
			var size = to.width ? from.height / to.width : 1;
			$stage.addClass( 'is-turning' );
			stage.style.transformOrigin = middle[ 0 ] + 'px ' + middle[ 1 ] + 'px';
			stage.style.transform = 'translate(' + shift[ 0 ] + 'px, ' + shift[ 1 ] + 'px) rotate(' + ( turned[ shared.currentDevice ] ? -90 : 90 ) + 'deg) scale(' + size + ')';
			// Drawn so, then let go.
			void stage.offsetWidth;
			stage.style.transition = 'transform 0.5s ease';
			stage.style.transform = '';
			var done = function () {
				$stage.removeClass( 'is-turning' );
				stage.style.transition = '';
				stage.style.transformOrigin = '';
			};
			$stage.one( 'transitionend', done );
			setTimeout( done, 700 );
		} );
	};
}( jQuery ) );
