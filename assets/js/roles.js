/**
 * Relevant Slider → Settings (class-wp-swiper-roles.php): a role's "Add and clone",
 * "Delete" and "WPBakery element" only with its "Edit sliders" (greyed and off without it, as
 * the saved settings keep them: WP_Swiper_Roles::sanitize()); a question
 * before leaving with changes not saved.
 */
( function () {
	'use strict';

	function sync( row ) {
		var edit = row.querySelector( 'input[data-action="edit"]' );
		if ( ! edit || edit.disabled ) {
			return;
		}
		[ 'create', 'delete', 'wpbakery' ].forEach( function ( action ) {
			var box = row.querySelector( 'input[data-action="' + action + '"]' );
			if ( ! box ) {
				return;
			}
			box.disabled = ! edit.checked;
			if ( ! edit.checked ) {
				box.checked = false;
			}
		} );
	}

	// The boxes as they are: on or off, one character each.
	function state( form ) {
		return Array.prototype.map.call( form.querySelectorAll( 'input[type="checkbox"]' ), function ( box ) {
			return box.checked ? '1' : '0';
		} ).join( '' );
	}

	// Leaving or reloading with changes not saved asks first (as the editor does).
	function watchUnsaved( form ) {
		if ( ! form ) {
			return;
		}
		var saved = state( form );
		var saving = false;
		form.addEventListener( 'submit', function () {
			saving = true;
		} );
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( saving || state( form ) === saved ) {
				return;
			}
			// Browsers show their own text.
			e.preventDefault();
			e.returnValue = '';
		} );
	}

	document.querySelectorAll( '.wp-swiper-roles__table tbody tr' ).forEach( function ( row ) {
		sync( row );
		row.addEventListener( 'change', function ( e ) {
			if ( e.target.matches( 'input[data-action="edit"]' ) ) {
				sync( row );
			}
		} );
	} );

	watchUnsaved( document.querySelector( '.wp-swiper-roles form' ) );
}() );
