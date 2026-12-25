/**
 * WP Swiper slider edit screen: a color field's picker (Pickr), with the
 * theme's colors, the eyedropper and Default. A part of admin.js, run by it
 * (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.pickr = function ( shared ) {
		// From the parts before this one (shared).
		var COLOR_PICK = shared.COLOR_PICK;
		var colorValue = shared.colorValue;
		var i18n = shared.i18n;
		var parseColor = shared.parseColor;
		var pickDefault = shared.pickDefault;
		var setColor = shared.setColor;

		// The eyedropper's icon: WP Banner's pipette, in the button's color
		// (the viewBox cropped to the drawing).
		var EYEDROPPER = '<svg viewBox="314 314 380 380" aria-hidden="true" focusable="false" fill="currentColor">' +
			'<rect x="480.78" y="406.64" width="177.31" height="63.87" rx="31.93" ry="31.93" transform="translate(476.9 -274.19) rotate(45)"/>' +
			'<path fill="none" stroke="currentColor" stroke-linecap="round" stroke-miterlimit="10" stroke-width="20" d="M621.5,373.23c7.35-7.35,19.25-7.35,26.6,0"/>' +
			'<path d="M653.93,354.08c13.82,13.82,13.82,36.32,0,50.15l-194.31,194.31c-8.98,8.98-22.19,12.47-34.48,9.11l-11.21-3.06-57.7,57.7c-2.72,2.72-7.13,2.72-9.84,0-3.08-3.08-3.08-8.1,0-11.17l57.04-57.04-3.06-11.21c-3.37-12.29.13-25.5,9.11-34.48l194.31-194.31c13.82-13.82,36.32-13.82,50.15,0M668.07,339.94h0c-21.66-21.66-56.77-21.66-78.43,0l-194.31,194.31c-14.6,14.6-19.35,35.31-14.26,53.9l-48.82,48.82c-10.9,10.9-10.9,28.56,0,39.46h0c10.53,10.53,27.6,10.53,38.13,0l49.48-49.48c18.59,5.08,39.3.34,53.9-14.26l194.31-194.31c21.66-21.66,21.66-56.77,0-78.43h0Z"/>' +
			'</svg>';
		var colorI18n = $.extend( {}, i18n.colorPicker || {} );
		// The palette's colors and names (TinyMCE's map: "RRGGBB", name, …).
		var colorSwatches = [];
		var colorNames = [];
		( $.isArray( i18n.textColors ) ? i18n.textColors : [] ).forEach( function ( item, i, map ) {
			if ( i % 2 === 0 && /^[0-9a-f]{6}$/i.test( item ) ) {
				colorSwatches.push( '#' + item.toLowerCase() );
				colorNames.push( String( map[ i + 1 ] || '' ) );
			}
		} );

		// Into Pickr (no event of its own), in the format it shows.
		function pickrShow( $pick ) {
			var pickr = $pick.data( 'pickr' );
			if ( ! pickr || ! $pick.data( 'pickrReady' ) ) {
				return;
			}
			var shown = pickr.getColorRepresentation() || 'HEXA';
			// Its format buttons say "change" too: not a new color.
			$pick.data( 'pickrSync', true );
			pickr.setColor( colorValue( $pick.data( 'hex' ), $pick.data( 'alpha' ) ), true );
			pickr.setColorRepresentation( shown );
			$pick.data( 'pickrSync', false );
			// What Cancel goes back to.
			pickr.applyColor( true );
		}

		// A setting's field: what is chosen into its input (the preview and
		// the "unsaved" warning take it as any other change).
		function colorPicked( $pick ) {
			var $input = $pick.find( '.wp-swiper-color-pick__value' );
			var value = colorValue( $pick.data( 'hex' ), $pick.data( 'alpha' ) );
			if ( $input.length && $input.val() !== value ) {
				$input.val( value ).trigger( 'change' );
			}
			// A swatch without an input of its own (a gradient's point) says so.
			$pick.trigger( 'wpSwiperColor' );
		}

		// From Pickr: the color it shows, as the field keeps it. Only a new
		// one counts (Pickr says "change" for a format button too).
		function fromPickr( $pick, color ) {
			if ( ! color || $pick.data( 'pickrSync' ) ) {
				return;
			}
			var rgba = color.toRGBA();
			var hex = '#' + [ 0, 1, 2 ].map( function ( i ) {
				return ( '0' + Math.max( 0, Math.min( 255, Math.round( rgba[ i ] ) ) ).toString( 16 ) ).slice( -2 );
			} ).join( '' );
			var alpha = $pick.attr( 'data-alpha' ) === '1' ? Math.max( 0, Math.min( 100, Math.round( rgba[ 3 ] * 100 ) ) ) : 100;
			if ( hex === $pick.data( 'hex' ) && alpha === $pick.data( 'alpha' ) ) {
				return;
			}
			setColor( $pick, hex, alpha );
			colorPicked( $pick );
		}

		// Pickr the first time a field opens (one app each, in the body).
		function makePickr( $pick ) {
			var button = $pick.find( '.wp-swiper-color-pick__swatch' )[ 0 ];
			var alpha = $pick.attr( 'data-alpha' ) === '1';
			var pickr = window.Pickr.create( {
				el: button,
				useAsButton: true,
				theme: 'classic',
				appClass: 'wp-swiper-pcr',
				position: 'bottom-start',
				default: colorValue( $pick.data( 'hex' ), $pick.data( 'alpha' ) ),
				defaultRepresentation: 'HEXA',
				lockOpacity: ! alpha,
				swatches: colorSwatches,
				i18n: $.extend( {}, colorI18n, { 'btn:toggle': button.getAttribute( 'aria-label' ) } ),
				components: {
					preview: false,
					opacity: alpha,
					hue: true,
					interaction: {
						hex: true,
						rgba: true,
						hsla: true,
						input: true,
						cancel: true
					}
				}
			} );
			$pick.data( 'pickr', pickr );
			pickr.on( 'init', function ( instance ) {
				var $app = $( instance.getRoot().app );
				// The palette's names on hover.
				$app.find( '.pcr-swatches > button' ).each( function ( i ) {
					if ( colorNames[ i ] ) {
						this.setAttribute( 'title', colorNames[ i ] );
						this.setAttribute( 'aria-label', colorNames[ i ] );
					}
				} );
				// Default, after Cancel: red, as Pickr's own Clear (classic theme).
				$( '<input type="button" class="pcr-clear wp-swiper-pcr__default">' )
					.val( colorI18n[ 'default' ] || 'Default' )
					.attr( 'aria-label', colorI18n.defaultLabel || '' )
					.appendTo( $app.find( '.pcr-interaction' ) )
					.on( 'click', function () {
						var color = pickDefault( $pick );
						setColor( $pick, color.hex, color.alpha );
						colorPicked( $pick );
						pickrShow( $pick );
					} );
				// The eyedropper (as WP Banner's): beside the color's value, where
				// the browser has one (Chrome, Edge, Opera; not Firefox or Safari):
				// a color from anywhere on the screen, e.g. a photo in the preview;
				// the field's opacity kept; Escape: no change.
				if ( window.EyeDropper ) {
					var label = colorI18n.eyedropper || 'Pick a color from the screen';
					var $result = $app.find( '.pcr-result' );
					var $drop = $( '<button type="button" class="wp-swiper-pcr__dropper"></button>' )
						.attr( { title: label, 'aria-label': label } )
						.html( EYEDROPPER )
						.on( 'click', function () {
							new window.EyeDropper().open().then( function ( picked ) {
								var value = String( picked && picked.sRGBHex || '' );
								var m = /^rgba?\((\d+),\s*(\d+),\s*(\d+)/.exec( value );
								var color = m ? { hex: '#' + [ m[ 1 ], m[ 2 ], m[ 3 ] ].map( function ( channel ) {
									return ( '0' + Math.min( 255, Number( channel ) ).toString( 16 ) ).slice( -2 );
								} ).join( '' ) } : parseColor( value );
								if ( ! color ) {
									return;
								}
								setColor( $pick, color.hex, $pick.attr( 'data-alpha' ) === '1' ? $pick.data( 'alpha' ) : 100 );
								colorPicked( $pick );
								pickrShow( $pick );
							} ).catch( function () {
								// Escape, or the page left: nothing changes.
							} );
						} );
					$result.after( $drop, '<span class="wp-swiper-pcr__break"></span>' );
				}
				$pick.data( 'pickrReady', true );
				instance.show();
			} );
			pickr.on( 'show', function () {
				pickrShow( $pick );
				button.setAttribute( 'aria-expanded', 'true' );
			} );
			pickr.on( 'hide', function () {
				button.setAttribute( 'aria-expanded', 'false' );
			} );
			pickr.on( 'change', function ( color ) {
				fromPickr( $pick, color );
			} );
			pickr.on( 'cancel', function ( instance ) {
				fromPickr( $pick, instance.getColor() );
				instance.hide();
			} );
		}

		// Pickr made on the first click; it opens and closes the picker after
		// that (its own click on the swatch).
		$( document ).on( 'click', '.wp-swiper-color-pick__swatch', function () {
			var $pick = $( this ).closest( COLOR_PICK );
			if ( ! $pick.data( 'pickr' ) && window.Pickr ) {
				makePickr( $pick );
			}
		} );
	};
}( jQuery ) );
