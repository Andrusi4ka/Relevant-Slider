/**
 * WP Swiper slider edit screen: a field by its name, and the locks (a field
 * some other setting makes unavailable, the visitor's own value kept). A part
 * of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.locks = function ( shared ) {
		// From the parts before this one (shared).
		var $list = shared.$list;
		var beforeSend = shared.beforeSend;
		// For the other parts.
		shared.field = field;
		shared.lockable = lockable;
		shared.lockableValue = lockableValue;

		// Sortable treats items as a row only when they float or are inline;
		// CSS grid items are neither, so it would only react to vertical moves.
		$list.sortable( 'instance' )._isFloating = function () {
			return true;
		};

		// Settings: hide fields that do not apply.
		function field( name ) {
			return $( '.wp-swiper-field[data-field="' + name + '"]' );
		}

		// Every lock below, its state as Undo / Redo keeps it with the values
		// (get(): the state; set( state ): back to it, the fields' values aside).
		var lockStates = [];
		shared.lockStates = lockStates;
		/**
		 * A checkbox that some other setting can make unavailable: disabled (not
		 * hidden) and shown as `shown` (unchecked unless given) while locked,
		 * with the visitor's choice remembered and restored once it is unlocked.
		 * A disabled box is not sent, so before the form is: enabled again with
		 * the visitor's choice, so saving keeps it. Returns lock( bool, shown ):
		 * a lock may show another state than `shown` (two settings that lock the
		 * same box, each its own way).
		 */
		function lockable( name, shown ) {
			var $box = $( '#wp-swiper-' + name );
			var wanted = $box.is( ':checked' );
			var locked = false;
			var showing = !! shown;

			// Bound on the checkbox itself so it runs before the delegated syncFields,
			// and on "input" too: a click fires "input" first, and syncFields (which
			// also listens to it) would otherwise restore the old state.
			$box.on( 'input change', function () {
				if ( ! locked ) {
					wanted = this.checked;
				}
			} );

			beforeSend( function () {
				if ( locked ) {
					$box.prop( { disabled: false, checked: wanted } );
					// Locked again should the submit be cancelled.
					setTimeout( function () {
						if ( locked ) {
							$box.prop( { disabled: true, checked: showing } );
						}
					} );
				}
			} );

			lockStates.push( {
				get: function () {
					return [ locked, wanted, showing ];
				},
				set: function ( state ) {
					locked = state[ 0 ];
					wanted = state[ 1 ];
					showing = state[ 2 ];
					$box.prop( 'disabled', locked );
					field( name ).toggleClass( 'is-disabled', locked );
				}
			} );

			return function ( lock, shownNow ) {
				locked = lock;
				showing = undefined === shownNow ? !! shown : !! shownNow;
				$box.prop( { disabled: lock, checked: lock ? showing : wanted } );
				field( name ).toggleClass( 'is-disabled', lock );
			};
		}

		/**
		 * A number or select field some other setting fixes at `value`: shown
		 * greyed with that value and not editable (number inputs read-only,
		 * selects disabled), the visitor's own values kept and restored once it
		 * is unlocked. They are also put back, and the selects enabled, before
		 * the form is sent, so saving keeps them. Without a `value` the field
		 * keeps showing its own (greyed: not used). Returns lock( bool ).
		 */
		function lockableValue( name, value ) {
			var $field = field( name );
			var $inputs = $field.find( 'input[type="number"], select' );
			var locked = false;

			function restore() {
				$inputs.each( function () {
					$( this ).val( $( this ).data( 'wanted' ) );
				} );
			}

			// Responsive fields: desktop shows the value; tablet and mobile inherit it.
			function showFixed() {
				if ( undefined === value ) {
					return;
				}
				$inputs.each( function () {
					var device = $( this ).data( 'device' );
					$( this ).val( ! device || device === 'desktop' ? value : '' );
				} );
			}

			function setEditable( editable ) {
				$inputs.filter( 'input' ).prop( 'readOnly', ! editable );
				$inputs.filter( 'select' ).prop( 'disabled', ! editable );
			}

			beforeSend( function () {
				if ( locked ) {
					restore();
					setEditable( true );
					// Locked again should the submit be cancelled.
					setTimeout( function () {
						if ( locked ) {
							showFixed();
							setEditable( false );
						}
					} );
				}
			} );

			lockStates.push( {
				get: function () {
					// A plain array: jQuery's map() would drop the nulls.
					var wanted = [];
					$inputs.each( function () {
						var value = $( this ).data( 'wanted' );
						wanted.push( undefined === value || null === value ? null : String( value ) );
					} );
					return [ locked, wanted ];
				},
				set: function ( state ) {
					locked = state[ 0 ];
					$inputs.each( function ( i ) {
						$( this ).data( 'wanted', null === state[ 1 ][ i ] ? undefined : state[ 1 ][ i ] );
					} );
					setEditable( ! locked );
					$field.toggleClass( 'is-disabled', locked );
				}
			} );

			return function ( lock ) {
				if ( lock === locked ) {
					return;
				}
				locked = lock;
				if ( lock ) {
					$inputs.each( function () {
						$( this ).data( 'wanted', $( this ).val() );
					} );
					showFixed();
				} else {
					restore();
				}
				setEditable( ! lock );
				$field.toggleClass( 'is-disabled', lock );
				if ( $field.hasClass( 'wp-swiper-field--responsive' ) ) {
					shared.syncResponsive( $field );
				}
			};
		}
	};
}( jQuery ) );
