/**
 * WP Swiper slider edit screen, Undo / Redo: the settings read as one state,
 * put back from it, the changed fields lit up, the preview brought to it
 * without drawing it again. A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.historyState = function ( shared ) {
		if ( ! $( '.wp-swiper-preview' ).length ) {
			return;
		}
		// From the parts before this one (shared).
		var $layouts = shared.$layouts;
		var $update = shared.$update;
		var closeColorPickers = shared.closeColorPickers;
		var DEVICES = shared.DEVICES;
		var input = shared.input;
		var lockStates = shared.lockStates;
		var previewFrame = shared.previewFrame;
		var saveSettingsEditors = shared.saveSettingsEditors;
		var showFieldDevice = shared.showFieldDevice;
		var syncColorPicks = shared.syncColorPicks;
		var syncFields = shared.syncFields;
		var syncOrderButtons = shared.syncOrderButtons;
		var syncPicker = shared.syncPicker;
		var syncResponsive = shared.syncResponsive;
		var syncTiles = shared.syncTiles;

		// Taken by the preview without drawing it again (wpSwiperRestoreCollage / -Art).
		var PREVIEW_FIELDS = [ 'collage_order', 'collage_mosaic', 'collage_cuts', 'collage_manual', 'collage_count', 'art_order', 'art_ring_center', 'art_cells' ];

		var markTimer = null;

		var settingInputs = function () {
			return $( '#wp-swiper-settings' ).find( 'input[name^="wp_swiper_settings["], select[name^="wp_swiper_settings["], textarea[name^="wp_swiper_settings["]' ).not( $layouts );
		};
		// Each setting's input with its key: its name, and which one of that name.
		var eachSetting = function ( fn ) {
			var seen = {};
			settingInputs().each( function () {
				seen[ this.name ] = ( seen[ this.name ] || 0 ) + 1;
				fn( this, this.name + '#' + seen[ this.name ] );
			} );
		};
		var isBox = function ( el ) {
			return el.type === 'checkbox' || el.type === 'radio';
		};

		var snapshot = function () {
			saveSettingsEditors();
			var values = {};
			eachSetting( function ( el, key ) {
				var value = $( el ).val();
				values[ key ] = isBox( el ) ? el.checked : ( null === value ? '' : String( value ) );
				// An image setting's thumbnail.
				if ( el.hasAttribute( 'data-url' ) ) {
					values[ key + '@url' ] = el.getAttribute( 'data-url' );
				}
			} );
			// The other effects' Layout values (the chosen one's are the fields').
			var others = $.extend( {}, shared.layouts );
			delete others[ shared.layoutEffect ];
			return {
				values: values,
				locks: lockStates.map( function ( lock ) {
					return lock.get();
				} ),
				layouts: JSON.stringify( others ),
				effect: shared.layoutEffect,
				// Art's SVG shape boxes: which file they say is in.
				shapes: $( '#wp-swiper-settings .wp-swiper-shape' ).map( function () {
					return this.innerHTML;
				} ).get()
			};
		};
		shared.snapshot = snapshot;
		var sameState = function ( a, b ) {
			return JSON.stringify( [ a.values, a.locks, a.layouts, a.effect ] ) === JSON.stringify( [ b.values, b.locks, b.layouts, b.effect ] );
		};
		shared.sameState = sameState;

		// The values of `state` into the fields, and all that shows them.
		var restoreState = function ( state ) {
			closeColorPickers();
			eachSetting( function ( el, key ) {
				if ( ! ( key in state.values ) ) {
					return;
				}
				if ( isBox( el ) ) {
					el.checked = !! state.values[ key ];
				} else {
					$( el ).val( state.values[ key ] );
					var editor = el.tagName === 'TEXTAREA' && window.tinymce ? window.tinymce.get( el.id ) : null;
					if ( editor ) {
						editor.setContent( el.value );
					}
				}
				if ( ( key + '@url' ) in state.values ) {
					el.setAttribute( 'data-url', state.values[ key + '@url' ] );
				}
			} );
			state.locks.forEach( function ( lock, i ) {
				if ( lockStates[ i ] ) {
					lockStates[ i ].set( lock );
				}
			} );
			shared.layouts = JSON.parse( state.layouts );
			shared.layoutEffect = state.effect;
			$( '#wp-swiper-settings .wp-swiper-shape' ).each( function ( i ) {
				if ( undefined !== state.shapes[ i ] ) {
					this.innerHTML = state.shapes[ i ];
				}
			} );
			$( '.wp-swiper-field--responsive' ).each( function () {
				syncResponsive( $( this ) );
			} );
			$( '.wp-swiper-field--image input[type="hidden"]' ).each( function () {
				syncPicker( $( this ) );
			} );
			$( '.wp-swiper-field--tiles' ).each( function () {
				syncTiles( $( this ) );
			} );
			syncColorPicks();
			syncFields();
			syncOrderButtons();
		};
		shared.restoreState = restoreState;

		// The fields whose values went back or forth: shown, lit for a moment, in view.
		var markChanged = function ( before, after ) {
			var $fields = $();
			eachSetting( function ( el, key ) {
				if ( before.values[ key ] === after.values[ key ] && before.values[ key + '@url' ] === after.values[ key + '@url' ] ) {
					return;
				}
				var $field = $( el ).closest( '.wp-swiper-field' );
				var device = $( el ).closest( '[data-device]' ).data( 'device' );
				if ( device ) {
					showFieldDevice( $field, device );
				}
				$fields = $fields.add( $field );
			} );
			syncOrderButtons();
			$fields = $fields.filter( ':visible' );
			clearTimeout( markTimer );
			$( '.wp-swiper-field.is-restored' ).removeClass( 'is-restored' );
			if ( ! $fields.length ) {
				return;
			}
			// Reflow: the light starts again on a field lit already.
			void $fields[ 0 ].offsetWidth;
			$fields.addClass( 'is-restored' );
			markTimer = setTimeout( function () {
				$fields.removeClass( 'is-restored' );
			}, 1600 );
			var box = $fields[ 0 ].getBoundingClientRect();
			if ( box.top < 40 || box.bottom > window.innerHeight ) {
				$fields[ 0 ].scrollIntoView( { block: 'center', behavior: 'smooth' } );
			}
		};
		shared.markChanged = markChanged;

		// Only values the preview takes at once changed (an edit made in it).
		var previewOnly = function ( before, after ) {
			if ( before.layouts !== after.layouts || before.effect !== after.effect ) {
				return false;
			}
			return Object.keys( after.values ).every( function ( key ) {
				if ( before.values[ key ] === after.values[ key ] ) {
					return true;
				}
				var name = /^wp_swiper_settings\[(.+)\]#\d+$/.exec( key );
				return !! name && PREVIEW_FIELDS.indexOf( name[ 1 ].replace( /_(tablet|mobile)$/, '' ) ) !== -1;
			} );
		};
		shared.previewOnly = previewOnly;

		// A device's value as the slider takes it: its own, else the larger screen's.
		var resolved = function ( name, device ) {
			for ( var i = DEVICES.indexOf( device ); i >= 0; i-- ) {
				var value = input( name, DEVICES[ i ] ).val() || '';
				if ( value !== '' ) {
					return value;
				}
			}
			return '';
		};
		shared.resolved = resolved;
		var idsOf = function ( text ) {
			return text.split( ',' ).map( Number ).filter( function ( id ) {
				return id > 0;
			} );
		};
		// The preview takes the device's values at once; else Update says it is out of date.
		var restorePreview = function ( device, cellsChanged ) {
			var win = previewFrame.contentWindow;
			var center = parseFloat( resolved( 'art_ring_center', device ) );
			var done = false;
			try {
				if ( win && win.wpSwiperRestoreCollage ) {
					done = win.wpSwiperRestoreCollage( {
						device: device,
						order: idsOf( resolved( 'collage_order', device ) ),
						mosaic: resolved( 'collage_mosaic', device ),
						cuts: resolved( 'collage_cuts', device ),
						count: Number( resolved( 'collage_count', device ) ) || 0,
						// Content in a place: where it is (moved with the photos there).
						contentPlace: Number( resolved( 'collage_content_place', device ) ) || 0
					} ) || done;
				}
				if ( win && win.wpSwiperRestoreArt ) {
					done = win.wpSwiperRestoreArt( {
						device: device,
						order: idsOf( resolved( 'art_order', device ) ),
						center: isFinite( center ) ? center : null,
						// SVG shape: the window with Content in a window.
						contentWindow: Number( resolved( 'art_content_window', device ) ) || 0,
						// Grid shapes: its layout (one for every device), only where
						// it changed (none kept, the default one: the preview cannot).
						cells: cellsChanged ? String( $( '#wp-swiper-art_cells' ).val() || '' ) : undefined
					} ) || done;
				}
			} catch ( e ) {}
			if ( ! done ) {
				$update.addClass( 'is-stale' );
			}
		};
		shared.restorePreview = restorePreview;
	};
}( jQuery ) );
