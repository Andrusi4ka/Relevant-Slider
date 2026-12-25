/**
 * WP Swiper slider edit screen: each effect's own Layout values, put aside
 * and filled in as the effect changes, and the Controls that Thumbnails does
 * not use. A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.layouts = function ( shared ) {
		// From the parts before this one (shared).
		var beforeSend = shared.beforeSend;
		var closeColorPickers = shared.closeColorPickers;
		var lockCentered = shared.lockCentered;
		var lockCollagePause = shared.lockCollagePause;
		var lockCubeFaces = shared.lockCubeFaces;
		var lockDirection = shared.lockDirection;
		var lockFit = shared.lockFit;
		var lockHeight = shared.lockHeight;
		var lockShadows = shared.lockShadows;
		var lockStackRotation = shared.lockStackRotation;
		var lockThumbsPerView = shared.lockThumbsPerView;
		var lockZoom = shared.lockZoom;
		var syncColorPicks = shared.syncColorPicks;
		var syncPicker = shared.syncPicker;
		// For the other parts.
		shared.syncControls = syncControls;

		/*
		 * Each effect keeps its own Layout values (WP_Swiper_Settings::layouts()):
		 * on an effect change the fields' values are put aside for the old effect
		 * and the new one's are filled in; all of them are sent back on save.
		 */
		var $layouts = $( '#wp-swiper-layouts' );
		shared.$layouts = $layouts;
		shared.layouts = {};
		try {
			shared.layouts = JSON.parse( $layouts.val() ) || {};
		} catch ( e ) {}
		shared.layoutEffect = $( '#wp-swiper-effect' ).val();

		function layoutInputs() {
			return $( 'fieldset[data-section="layout"]' ).find( 'input[name^="wp_swiper_settings["], select[name^="wp_swiper_settings["], textarea[name^="wp_swiper_settings["]' );
		}

		// "wp_swiper_settings[height_tablet]" -> "height_tablet".
		function storageKey( input ) {
			return input.name.slice( 'wp_swiper_settings['.length, -1 );
		}

		function readLayout() {
			var values = {};
			shared.saveSettingsEditors();
			layoutInputs().each( function () {
				values[ storageKey( this ) ] = this.type === 'checkbox' ? this.checked : $( this ).val();
			} );
			return values;
		}

		function writeLayout( values ) {
			layoutInputs().each( function () {
				var key = storageKey( this );
				if ( ! ( key in values ) ) {
					return;
				}
				if ( this.type === 'checkbox' ) {
					this.checked = !! values[ key ];
					// A lockable box (unlocked for the swap) takes this as the
					// choice it remembers; triggerHandler: not syncFields yet.
					$( this ).triggerHandler( 'input' );
				} else if ( typeof values[ key ] === 'boolean' ) {
					// A switch kept in a hidden input (a box's link, admin-box.js): "1" / "0",
					// as the screen sends it ("false" would be on when saved).
					$( this ).val( values[ key ] ? '1' : '0' );
				} else {
					$( this ).val( null === values[ key ] ? '' : String( values[ key ] ) );
					// A settings editor already started shows it too.
					var instance = this.tagName === 'TEXTAREA' && window.tinymce ? window.tinymce.get( this.id ) : null;
					if ( instance ) {
						instance.setContent( $( this ).val() );
					}
				}
			} );
			$( '.wp-swiper-field--responsive' ).each( function () {
				shared.syncResponsive( $( this ) );
			} );
			// An image setting's thumbnail (the one picked stays in its data-url).
			$( '.wp-swiper-field--image input[type="hidden"]' ).each( function () {
				syncPicker( $( this ) );
			} );
			// The fields shown as icons (a Style) mark the value they got.
			$( '.wp-swiper-field--tiles' ).each( function () {
				shared.syncTiles( $( this ) );
			} );
			// The color swatches show it too.
			closeColorPickers();
			syncColorPicks();
		}

		// Bound on the select itself: runs before syncFields, which then shows,
		// hides and locks the fields for the new effect.
		$( '#wp-swiper-effect' ).on( 'change', function () {
			var effect = $( this ).val();
			if ( effect === shared.layoutEffect ) {
				return;
			}
			// The own values, not the fixed ones locked Layout fields show.
			lockDirection( false );
			lockFit( false );
			lockCentered( false );
			lockCubeFaces( false );
			lockShadows( false );
			lockStackRotation( false );
			lockThumbsPerView( false );
			lockHeight( false );
			lockCollagePause( false );
			lockZoom( false );
			shared.layouts[ shared.layoutEffect ] = readLayout();
			if ( shared.layouts[ effect ] ) {
				writeLayout( shared.layouts[ effect ] );
			}
			shared.layoutEffect = effect;
		} );

		// After the locked fields have put their own values back (their submit
		// handlers were bound first).
		beforeSend( function () {
			shared.layouts[ shared.layoutEffect ] = readLayout();
			$layouts.val( JSON.stringify( shared.layouts ) );
		} );

		// Thumbnails: the strip switches the slides, so of Controls the pagination
		// and the keyboard are not used (the arrows sit on the strip; speed, loop
		// and autoplay apply). Those are greyed (disabled controls are not sent,
		// so they are enabled again for the submit and saving keeps their values).
		// Their own class, .is-unused: .is-disabled belongs to the locks above,
		// which run first (syncFields) and may enable a control this then disables again.
		var $controlsBox = $( '#wp-swiper-page-controls' );
		var $controlsUnused = $controlsBox.find( [ 'pagination', 'pagination_position', 'pagination_position_vertical', 'pagination_placement', 'pagination_offset', 'pagination_width', 'pagination_bullet_width', 'pagination_bullet_height', 'pagination_bullet_radius', 'pagination_bullet_gap', 'pagination_bullet_active', 'pagination_fraction_size', 'pagination_progress_labels', 'pagination_progress_height', 'pagination_progress_gap', 'pagination_progress_width', 'pagination_progress_font_size', 'pagination_colors', 'pagination_color', 'pagination_inactive_color', 'keyboard' ].map( function ( name ) {
			return '.wp-swiper-field[data-field="' + name + '"]';
		} ).join( ', ' ) );
		var controlsLocked = false;

		function syncControls( effect ) {
			controlsLocked = effect === 'thumbs';
			$controlsUnused.toggleClass( 'is-unused', controlsLocked );
			if ( controlsLocked ) {
				$controlsUnused.find( 'input, select' ).prop( 'disabled', true );
			} else {
				// Not those a lock keeps disabled.
				$controlsUnused.not( '.is-disabled' ).find( 'input, select' ).prop( 'disabled', false );
			}
			$controlsBox.find( '.wp-swiper-section-note' ).prop( 'hidden', ! controlsLocked );
		}

		// Bound after the locks' own submit handlers, which put their values back.
		beforeSend( function () {
			if ( controlsLocked ) {
				$controlsUnused.find( 'input, select' ).prop( 'disabled', false );
				setTimeout( function () {
					$controlsUnused.find( 'input, select' ).prop( 'disabled', controlsLocked );
				} );
			}
		} );
	};
}( jQuery ) );
