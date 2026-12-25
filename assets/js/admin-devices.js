/**
 * WP Swiper slider edit screen: the device shown (every field per device and
 * the preview together), the per-device fields' and icons' buttons. A part of
 * admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	// Tiles in a list that opens under a button (tiles_dropdown()): closed by a
	// choice, Escape, a click elsewhere or the focus going elsewhere.
	function bindDropdowns() {
		function open( $drop, on ) {
			$drop.find( '.wp-swiper-tiles-drop__button' ).attr( 'aria-expanded', on ? 'true' : 'false' );
			$drop.find( '.wp-swiper-tiles-drop__list' ).prop( 'hidden', ! on );
		}
		$( '#wp-swiper-settings' )
			.on( 'click', '.wp-swiper-tiles-drop__button', function () {
				var on = $( this ).attr( 'aria-expanded' ) !== 'true';
				var $drop = $( this ).closest( '.wp-swiper-tiles-drop' );
				open( $drop, on );
				if ( on ) {
					$drop.find( '.is-selected' ).trigger( 'focus' );
				}
			} )
			.on( 'click', '.wp-swiper-tiles-drop .wp-swiper-tiles__tile', function () {
				var $drop = $( this ).closest( '.wp-swiper-tiles-drop' );
				$drop.find( '.wp-swiper-tiles-drop__button' ).trigger( 'focus' );
				open( $drop, false );
			} )
			.on( 'keydown', '.wp-swiper-tiles-drop', function ( event ) {
				if ( event.key === 'Escape' && ! $( this ).find( '.wp-swiper-tiles-drop__list' ).prop( 'hidden' ) ) {
					event.stopPropagation();
					$( this ).find( '.wp-swiper-tiles-drop__button' ).trigger( 'focus' );
					open( $( this ), false );
				}
			} )
			.on( 'focusout', '.wp-swiper-tiles-drop', function ( event ) {
				if ( event.relatedTarget && ! this.contains( event.relatedTarget ) ) {
					open( $( this ), false );
				}
			} );
		$( document ).on( 'mousedown', function ( event ) {
			$( '.wp-swiper-tiles-drop' ).each( function () {
				if ( ! this.contains( event.target ) ) {
					open( $( this ), false );
				}
			} );
		} );
	}

	parts.devices = function ( shared ) {
		// From the parts before this one (shared).
		var $modal = shared.$modal;
		var showFieldDevice = shared.showFieldDevice;
		var showFontDevice = shared.showFontDevice;
		var syncFields = shared.syncFields;
		var syncResponsive = shared.syncResponsive;
		var syncTiles = shared.syncTiles;
		// For the other parts.
		shared.setDevice = setDevice;
		shared.shareDevice = shareDevice;

		$( '.wp-swiper-field--responsive' ).each( function () {
			syncResponsive( $( this ) );
		} );

		$( '#wp-swiper-settings' )
			// A field's own device icons: which device's value it shows.
			// Every field and the preview follow (shareDevice()); then its value takes the focus.
			.on( 'click', '.wp-swiper-devices__btn', function () {
				var device = $( this ).data( 'device' );
				shareDevice( device );
				showFieldDevice( $( this ).closest( '.wp-swiper-field--responsive' ), device, true );
			} )
			.on( 'input change', '.wp-swiper-devices__input', function () {
				syncResponsive( $( this ).closest( '.wp-swiper-field--responsive' ) );
			} );

		/*
		 * A select shown as icons (a field's "tiles": the Collage's and Art's
		 * Style, Text mask's Strips go): the choice of the device shown is marked; on tablet and mobile
		 * the Inherit tile too, and while it inherits, the larger screen's choice
		 * (dashed). A click puts the tile's value into that device's select,
		 * hidden; a field with one value for every screen (Art's) has one select.
		 */
		function tilesSelect( $field, device ) {
			var $one = $field.find( 'select.wp-swiper-tiles__select' );
			return $one.length ? $one : $field.find( '.wp-swiper-devices__input[data-device="' + device + '"]' );
		}

		$( '.wp-swiper-field--tiles' ).each( function () {
			syncTiles( $( this ) );
		} );
		bindDropdowns();

		$( '#wp-swiper-settings' )
			// Not a Style to come (greyed, no value).
			.on( 'click', '.wp-swiper-tiles__tile:not(.wp-swiper-tiles__tile--soon)', function () {
				var $field = $( this ).closest( '.wp-swiper-field' );
				var device = $field.find( '.wp-swiper-devices__btn.is-active' ).data( 'device' ) || 'desktop';
				tilesSelect( $field, device ).val( $( this ).attr( 'data-value' ) ).trigger( 'change' );
			} )
			// After the field's own handlers (bound above): its device, its value.
			.on( 'click', '.wp-swiper-field--tiles .wp-swiper-devices__btn', function () {
				syncTiles( $( this ).closest( '.wp-swiper-field' ) );
			} )
			.on( 'change', '.wp-swiper-field--tiles .wp-swiper-devices__input, .wp-swiper-field--tiles select.wp-swiper-tiles__select', function () {
				syncTiles( $( this ).closest( '.wp-swiper-field' ) );
			} );

		/*
		 * The preview's device: the frame takes its size. Kept for the next visit
		 * (this browser only).
		 */
		var DEVICE_KEY = 'wpSwiperDevice';
		shared.DEVICE_KEY = DEVICE_KEY;
		var DEVICES = [ 'desktop', 'tablet', 'mobile' ];
		shared.DEVICES = DEVICES;
		shared.currentDevice = 'desktop';
		// Another device: its values in the fields, and (Collage) the fields of its Style.
		var deviceListeners = [ syncFields ];
		shared.deviceListeners = deviceListeners;
		try {
			if ( DEVICES.indexOf( window.localStorage.getItem( DEVICE_KEY ) ) !== -1 ) {
				shared.currentDevice = window.localStorage.getItem( DEVICE_KEY );
			}
		} catch ( e ) {}

		function setDevice( device ) {
			shared.currentDevice = device;
			$( '.wp-swiper-device-switch .wp-swiper-segmented__btn' ).each( function () {
				$( this ).attr( 'aria-pressed', $( this ).data( 'device' ) === device ? 'true' : 'false' );
			} );
			deviceListeners.forEach( function ( fn ) {
				fn( device );
			} );
		}

		/*
		 * One device for the whole editor: a device chosen anywhere (a field's
		 * icons, a size side by side, a font size in Slide info, the preview's
		 * Desktop / Tablet / Mobile) is the preview's (its frame only: the
		 * values as Update last drew them) and every field shows its value
		 * there. Kept for the next visit (this browser only).
		 */
		function shareDevice( device ) {
			if ( DEVICES.indexOf( device ) === -1 || device === shared.currentDevice ) {
				return;
			}
			setDevice( device );
			try {
				window.localStorage.setItem( DEVICE_KEY, shared.currentDevice );
			} catch ( e ) {}
		}

		deviceListeners.push( function ( device ) {
			$( '#wp-swiper-settings .wp-swiper-field--responsive' ).each( function () {
				showFieldDevice( $( this ), device, false );
			} );
			$modal.find( '.wp-swiper-modal__size' ).each( function () {
				showFontDevice( $( this ), device );
			} );
		} );

		$( '#wp-swiper-settings' ).on( 'click', '.wp-swiper-device-switch .wp-swiper-segmented__btn', function () {
			shareDevice( $( this ).data( 'device' ) );
		} );
		setDevice( shared.currentDevice );
	};
}( jQuery ) );
