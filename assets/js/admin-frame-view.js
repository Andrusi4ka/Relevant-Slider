/**
 * WP Swiper slider edit screen, the preview: Developer mode and the dark
 * screen. A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.frameView = function ( shared ) {
		var $preview = $( '.wp-swiper-preview' );
		if ( ! $preview.length ) {
			return;
		}
		// From the parts before this one (shared).
		var $list = shared.$list;
		var previewFrame = shared.previewFrame;

		// Developer mode: the boxes and empty spaces drawn over the preview
		// (preview-dev.js in the frame), again after every update; kept for
		// the next visit (this browser only).
		var DEV_KEY = 'wpSwiperDev';
		var $dev = $preview.find( '.wp-swiper-preview__dev' );
		var devOn = false;
		try {
			devOn = window.localStorage.getItem( DEV_KEY ) === '1';
		} catch ( e ) {}
		// It draws a slider's slides, a collage's places and an SVG shape's
		// windows (preview-dev.js): hidden where there are none to draw (Text
		// mask, Art's other Styles; no slides yet), its place kept (the bar
		// stays as it is); the choice is kept for when it is back.
		var devAvailable = function () {
			var effect = $( '#wp-swiper-effect' ).val();
			var art = effect === 'art' && $( '#wp-swiper-art_style' ).val() === 'shape';
			return ( art || [ 'art', 'text-mask' ].indexOf( effect ) === -1 ) && $list.children().length > 0;
		};
		var applyDev = function () {
			var available = devAvailable();
			$dev.prop( 'hidden', ! available ).attr( 'aria-pressed', devOn && available ? 'true' : 'false' );
			var win = previewFrame.contentWindow;
			try {
				if ( win && win.wpSwiperDev ) {
					win.wpSwiperDev( devOn && available );
				}
			} catch ( e ) {}
		};
		shared.applyDev = applyDev;
		$( '#wp-swiper-effect, #wp-swiper-art_style' ).on( 'change', applyDev );
		// A slide added or removed (toggleEmpty()).
		$list.on( 'wpswiperslides', applyDev );
		$dev.on( 'click', function () {
			if ( ! devAvailable() ) {
				return;
			}
			devOn = ! devOn;
			try {
				window.localStorage.setItem( DEV_KEY, devOn ? '1' : '0' );
			} catch ( e ) {}
			applyDev();
		} );
		$( previewFrame ).on( 'load', applyDev );
		applyDev();

		// Dark screen: the preview page's background almost black (its own
		// CSS, class-wp-swiper-preview.php, which reads the same key before
		// it is drawn), at once, without an update; kept for the next visit.
		var DARK_KEY = 'wpSwiperDark';
		var $screen = $preview.find( '.wp-swiper-preview__screen' );
		var darkOn = false;
		try {
			darkOn = window.localStorage.getItem( DARK_KEY ) === '1';
		} catch ( e ) {}
		var applyDark = function () {
			$screen.attr( 'aria-pressed', darkOn ? 'true' : 'false' );
			$preview.toggleClass( 'wp-swiper-preview--dark', darkOn );
			try {
				var doc = previewFrame.contentDocument;
				if ( doc && doc.documentElement ) {
					doc.documentElement.classList.toggle( 'wp-swiper-preview-dark', darkOn );
				}
			} catch ( e ) {}
		};
		$screen.on( 'click', function () {
			darkOn = ! darkOn;
			try {
				window.localStorage.setItem( DARK_KEY, darkOn ? '1' : '0' );
			} catch ( e ) {}
			applyDark();
		} );
		$( previewFrame ).on( 'load', applyDark );
		applyDark();
	};
}( jQuery ) );
