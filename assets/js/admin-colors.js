/**
 * WP Swiper slider edit screen: the color fields (a color read, written and
 * shown on its swatch) and the picker opened from them (admin-pickr.js). A
 * part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.colors = function ( shared ) {
		// From the parts before this one (shared).
		var $modal = shared.$modal;
		var showFontDevice = shared.showFontDevice;
		var syncFontInherits = shared.syncFontInherits;
		// For the other parts.
		shared.parseColor = parseColor;
		shared.colorValue = colorValue;
		shared.pickDefault = pickDefault;
		shared.setColor = setColor;
		shared.openPickr = openPickr;
		shared.closeColorPickers = closeColorPickers;
		shared.showColor = showColor;
		shared.readColor = readColor;
		shared.syncColorPicks = syncColorPicks;

		/*
		 * Every color field (color_pick() in class-wp-swiper-admin.php): a
		 * swatch that opens Pickr (the color, hue, opacity where the field has
		 * it, the palette: the theme's colors, black, white and greys; HEX /
		 * RGB / HSL; Cancel: back to the color it had when opened; Default).
		 * Each field (.wp-swiper-color-pick) keeps what is chosen as its data:
		 * hex and alpha (0–100). A setting's field writes it into its hidden
		 * input too: "#rrggbb", or "rgba(r,g,b,a)" below full opacity.
		 *
		 * A slide's own text color, for its caption and its description
		 * (.wp-swiper-modal__color): Default (the Caption page's color; the
		 * Description page's or the page's text) or Custom, which shows the
		 * field; its Default goes back to that page's color.
		 */
		// And its Label's (Progress bars): Default is the pagination's colors.
		var COLOR_PROPS = [ 'caption_color', 'description_color', 'label_color' ];
		shared.COLOR_PROPS = COLOR_PROPS;
		var COLOR_PICK = '.wp-swiper-color-pick';
		shared.COLOR_PICK = COLOR_PICK;

		function colorControl( prop ) {
			return $( '.wp-swiper-modal__color[data-prop="' + prop + '"]' );
		}

		// Where Custom starts: the Caption / Description page's color.
		function defaultColor( prop ) {
			var value = String( $( '[name="wp_swiper_settings[' + ( prop === 'label_color' ? 'pagination_color' : prop ) + ']"]' ).val() || '' ).toLowerCase();
			return /^#[0-9a-f]{6}$/.test( value ) ? value : ( prop === 'description_color' ? '#333333' : '#ffffff' );
		}

		// "#rrggbb" / "rgba(r,g,b,a)" as { hex, alpha }; null for anything else.
		function parseColor( value ) {
			value = String( value || '' ).replace( /\s+/g, '' ).toLowerCase();
			var m = /^rgba\((\d{1,3}),(\d{1,3}),(\d{1,3}),(\d*\.?\d+)\)$/.exec( value );
			if ( m ) {
				return {
					hex: '#' + [ m[ 1 ], m[ 2 ], m[ 3 ] ].map( function ( channel ) {
						return ( '0' + Math.min( 255, parseInt( channel, 10 ) ).toString( 16 ) ).slice( -2 );
					} ).join( '' ),
					alpha: Math.round( Math.min( 1, parseFloat( m[ 4 ] ) ) * 100 )
				};
			}
			if ( /^#[0-9a-f]{3}$/.test( value ) ) {
				value = '#' + value[ 1 ] + value[ 1 ] + value[ 2 ] + value[ 2 ] + value[ 3 ] + value[ 3 ];
			}
			return /^#[0-9a-f]{6}$/.test( value ) ? { hex: value, alpha: 100 } : null;
		}

		function colorValue( hex, alpha ) {
			if ( alpha >= 100 ) {
				return hex;
			}
			return 'rgba(' + [ 1, 3, 5 ].map( function ( i ) {
				return parseInt( hex.substr( i, 2 ), 16 );
			} ).join( ',' ) + ',' + ( alpha / 100 ) + ')';
		}

		// What Default goes back to.
		function pickDefault( $pick ) {
			var $row = $pick.closest( '.wp-swiper-modal__color' );
			if ( $row.length ) {
				return { hex: defaultColor( $row.attr( 'data-prop' ) ), alpha: 100 };
			}
			return parseColor( $pick.attr( 'data-default' ) ) || { hex: '#000000', alpha: 100 };
		}

		// The swatch says what is chosen (over its checkerboard, admin.css).
		function paintColor( $pick ) {
			$pick.find( '.wp-swiper-color-pick__chip' ).css( 'box-shadow', 'inset 0 0 0 60px ' + colorValue( $pick.data( 'hex' ), $pick.data( 'alpha' ) ) );
		}

		function setColor( $pick, hex, alpha ) {
			$pick.data( { hex: hex, alpha: alpha } );
			paintColor( $pick );
		}

		function openPickr() {
			var open = null;
			$( COLOR_PICK ).each( function () {
				var pickr = $( this ).data( 'pickr' );
				if ( pickr && pickr.isOpen() ) {
					open = pickr;
				}
			} );
			return open;
		}

		function closeColorPickers() {
			$( COLOR_PICK ).each( function () {
				var pickr = $( this ).data( 'pickr' );
				if ( pickr ) {
					pickr.hide();
				}
			} );
		}

		function showColor( prop, value ) {
			var $control = colorControl( prop );
			var color = parseColor( value );
			$control.find( '.wp-swiper-modal__color-mode' ).val( color ? 'custom' : '' );
			$control.find( COLOR_PICK ).prop( 'hidden', ! color );
			color = color || { hex: defaultColor( prop ), alpha: 100 };
			setColor( $control.find( COLOR_PICK ), color.hex, color.alpha );
			closeColorPickers();
		}

		// What the row says, as stored ("" for Default); render.php checks it again.
		function readColor( prop ) {
			var $control = colorControl( prop );
			var $pick = $control.find( COLOR_PICK );
			if ( $control.find( '.wp-swiper-modal__color-mode' ).val() !== 'custom' ) {
				return '';
			}
			return colorValue( $pick.data( 'hex' ), $pick.data( 'alpha' ) );
		}

		$modal.on( 'change', '.wp-swiper-modal__color-mode', function () {
			$( this ).closest( '.wp-swiper-modal__color' ).find( COLOR_PICK ).prop( 'hidden', $( this ).val() !== 'custom' );
			closeColorPickers();
		} );

		// The fields show their saved color.
		$( COLOR_PICK ).each( function () {
			var $pick = $( this );
			var color = parseColor( $pick.find( '.wp-swiper-color-pick__value' ).val() ) || pickDefault( $pick );
			$pick.find( '.wp-swiper-color-pick__swatch' ).attr( 'aria-expanded', 'false' );
			setColor( $pick, color.hex, color.alpha );
		} );

		// The settings' swatches show their inputs' colors again, after these
		// were set without the picker (another effect's Layout, Undo / Redo).
		function syncColorPicks() {
			$( '#wp-swiper-settings ' + COLOR_PICK ).each( function () {
				var $pick = $( this );
				var $input = $pick.find( '.wp-swiper-color-pick__value' );
				if ( $input.length ) {
					var color = parseColor( $input.val() ) || pickDefault( $pick );
					setColor( $pick, color.hex, color.alpha );
				}
			} );
			shared.syncGradients();
		}

		// A size's device icons: which device's value the field shows; then the
		// other fields and the preview follow (shareDevice()).
		$modal.on( 'click', '.wp-swiper-modal__size .wp-swiper-devices__btn', function () {
			var $control = $( this ).closest( '.wp-swiper-modal__size' );
			shared.shareDevice( $( this ).data( 'device' ) );
			showFontDevice( $control, $( this ).data( 'device' ) );
			$control.find( '.wp-swiper-modal__size-input:not([hidden])' ).trigger( 'focus' );
		} );
		$modal.on( 'input change', '.wp-swiper-modal__size-input', function () {
			syncFontInherits( $( this ).closest( '.wp-swiper-modal__size' ) );
		} );
	};
}( jQuery ) );
