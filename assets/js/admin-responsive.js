/**
 * WP Swiper slider edit screen: a field with a value per device (what it
 * inherits, the device it shows) and a select shown as icons. A part of
 * admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.responsive = function ( shared ) {
		// For the other parts.
		shared.syncResponsive = syncResponsive;
		shared.showFieldDevice = showFieldDevice;
		shared.syncTiles = syncTiles;

		shared.valueOn = valueOn;

		// A select's value on a device (the one shown unless given): its own or
		// the larger screen's.
		function valueOn( name, device ) {
			var own = '#wp-swiper-' + name;
			var shown = device || shared.currentDevice || 'desktop';
			return ( shown === 'mobile' && $( own + '_mobile' ).val() ) || ( shown !== 'desktop' && $( own + '_tablet' ).val() ) || $( own ).val();
		}

		// Responsive fields: desktop / tablet / mobile switcher.
		function syncResponsive( $field ) {
			var $inputs = $field.find( '.wp-swiper-devices__input' );
			var inherited = '';
			// Devices with a value of their own (a field may keep more than one
			// value per device: the collage Order its order and mosaic sizes).
			var owns = {};

			// Empty tablet/mobile inputs show the value they inherit.
			$inputs.each( function () {
				var $input = $( this );
				var device = $input.data( 'device' );
				// Art's SVG shape: a box per device, its value in the input inside.
				var value = $input.is( '.wp-swiper-shape-device' ) ? $input.find( 'input[type="hidden"]' ).val() : $input.val();
				var own = value !== '';

				if ( device !== 'desktop' ) {
					// Numbers only: a select's empty choice just says "Inherit".
					if ( ! $input.is( 'select, .wp-swiper-shape-device' ) ) {
						$input.attr( 'placeholder', inherited );
					}
					owns[ device ] = owns[ device ] || own;
				}
				if ( own ) {
					inherited = value;
				} else if ( device === 'desktop' ) {
					// An empty desktop value says what it means ("As the slides").
					inherited = $input.attr( 'placeholder' ) || '';
				}
			} );
			// A dot on the icon: this device has a value of its own.
			$field.find( '.wp-swiper-devices__btn' ).each( function () {
				var device = $( this ).data( 'device' );
				if ( device !== 'desktop' ) {
					$( this ).toggleClass( 'has-value', !! owns[ device ] );
				}
			} );
			// Its slider at the value now inherited (admin.js).
			shared.syncRange( $field );
			// A box of four: its frame drawn as they are (admin-box.js).
			if ( shared.syncBox ) {
				shared.syncBox( $field );
			}
		}

		/*
		 * Which device's value a field with device icons shows: its icon marked,
		 * its value (and its unit, where it has one of its own) in view, its
		 * value focused if asked. A field without icons (sizes side by side,
		 * all in view) is left as it is.
		 */
		function showFieldDevice( $field, device, focus ) {
			var $btn = $field.find( '.wp-swiper-devices__btn[data-device="' + device + '"]' );
			if ( ! $btn.length ) {
				return;
			}
			$field.find( '.wp-swiper-devices__btn' ).removeClass( 'is-active' ).attr( 'aria-pressed', 'false' );
			$btn.addClass( 'is-active' ).attr( 'aria-pressed', 'true' );
			var $value = $field.find( '.wp-swiper-devices__input' ).prop( 'hidden', true )
				.filter( '[data-device="' + device + '"]' ).prop( 'hidden', false );
			if ( focus ) {
				$value.first().trigger( 'focus' );
			}
			// A Style shown as icons (tiles): the choice of that device marked.
			if ( $field.hasClass( 'wp-swiper-field--tiles' ) && typeof syncTiles === 'function' ) {
				syncTiles( $field );
			}
			// A slider beside the number: at that device's value (admin.js).
			shared.syncRange( $field );
		}

		function syncTiles( $field ) {
			var device = $field.find( '.wp-swiper-devices__btn.is-active' ).data( 'device' ) || 'desktop';
			var value = $field.find( 'select.wp-swiper-tiles__select' ).val() || '';
			var inherited = '';
			$field.find( '.wp-swiper-devices__input' ).each( function () {
				if ( $( this ).data( 'device' ) === device ) {
					value = $( this ).val() || '';
					return false;
				}
				inherited = $( this ).val() || inherited;
			} );
			$field.find( '.wp-swiper-tiles__tile' ).each( function () {
				var tile = $( this ).attr( 'data-value' );
				var chosen = tile === value;
				$( this ).toggleClass( 'is-selected', chosen ).attr( 'aria-checked', chosen ? 'true' : 'false' )
					.toggleClass( 'is-inherited', value === '' && tile !== '' && tile === inherited );
			} );
			$field.find( '.wp-swiper-tiles__tile--inherit' ).prop( 'hidden', device === 'desktop' );
			// In a list that opens (tiles_dropdown()): its button shows the one chosen.
			var $tile = $field.find( '.wp-swiper-tiles__tile.is-selected' );
			$field.find( '.wp-swiper-tiles-drop__chosen' ).empty()
				.append( $tile.children( 'svg' ).clone(), $( '<span>' ).text( $tile.attr( 'aria-label' ) || '' ) );
		}
	};
}( jQuery ) );
