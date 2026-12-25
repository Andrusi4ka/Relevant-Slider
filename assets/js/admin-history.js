/**
 * WP Swiper slider edit screen, Undo / Redo: its steps, buttons and keys. A
 * part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.history = function ( shared ) {
		var $preview = $( '.wp-swiper-preview' );
		if ( ! $preview.length ) {
			return;
		}
		// From the parts before this one (shared).
		var $menu = shared.$menu;
		var $modal = shared.$modal;
		var $update = shared.$update;
		var applyDev = shared.applyDev;
		var DEVICE_KEY = shared.DEVICE_KEY;
		var markChanged = shared.markChanged;
		var openPickr = shared.openPickr;
		var PAGE_KEY = shared.PAGE_KEY;
		var previewFrame = shared.previewFrame;
		var previewOnly = shared.previewOnly;
		var restorePreview = shared.restorePreview;
		var restoreState = shared.restoreState;
		var sameState = shared.sameState;
		var setDevice = shared.setDevice;
		var showPage = shared.showPage;
		var snapshot = shared.snapshot;
		var startSettingsEditors = shared.startSettingsEditors;

		/*
		 * Undo / redo (the buttons left of the preview's devices; Ctrl+Z and
		 * Ctrl+Shift+Z or Ctrl+Y, in the preview too, but not while typing in
		 * a box: the browser undoes the typing there). Every setting of the
		 * slider and, for Collage and Art, what was done by hand in the
		 * preview (photos swapped or moved, sizes dragged, the Order field's
		 * Shuffle and Reset); not the slides (their list, captions, links).
		 * One history for the page, up to 50 steps, until the page is left.
		 *
		 * A step keeps the settings as they were before it and where it was
		 * made: its page, and its device for a device's own value or an edit
		 * in the preview. Going back or forth shows them first, puts the
		 * values in (the locks' states with them) and lights up the fields
		 * that changed. The preview is not drawn again (Update says it is
		 * out of date, as after any change); an edit made in it is taken
		 * back there at once.
		 * Changes of one field close together (typing, dragging) are one step.
		 */
		var HISTORY_MAX = 50;

		var $history = $preview.find( '.wp-swiper-preview__history' );
		var $undo = $history.find( '.wp-swiper-preview__undo' );
		var $redo = $history.find( '.wp-swiper-preview__redo' );
		var undoSteps = [];
		var redoSteps = [];
		// The settings as they are: read again shortly after each change.
		var baseline = null;
		var baselineTimer = null;
		// The step still taking changes (its key), until a pause.
		var openKey = null;
		var openTimer = null;
		var redoKept = [];
		var restoring = false;

		var syncHistory = function () {
			$undo.prop( 'disabled', ! undoSteps.length );
			$redo.prop( 'disabled', ! redoSteps.length );
		};

		var currentPage = function () {
			return $menu.filter( '[aria-current="true"]' ).data( 'page' ) || '';
		};

		var readBaseline = function () {
			clearTimeout( baselineTimer );
			baselineTimer = null;
			baseline = snapshot();
		};

		// The open step takes no more changes; if nothing changed after all, it goes.
		var closeStep = function () {
			clearTimeout( openTimer );
			openTimer = null;
			if ( null === openKey ) {
				return;
			}
			openKey = null;
			if ( baselineTimer ) {
				readBaseline();
			}
			var last = undoSteps[ undoSteps.length - 1 ];
			if ( last && sameState( last.state, baseline ) ) {
				undoSteps.pop();
				redoSteps = redoKept;
			}
			redoKept = [];
			syncHistory();
		};

		/*
		 * A change, made already. `at`: { key (the field and its device), page,
		 * device (a device's own value, an edit in the preview; '' for all) }.
		 * The first change of a field starts a step with the settings read
		 * before it; more of the same field, or any while the settings were
		 * not read again yet (one action changing two), go into that step.
		 */
		var noteChange = function ( at ) {
			if ( restoring || null === baseline ) {
				return;
			}
			if ( ! baselineTimer && at.key !== openKey ) {
				closeStep();
				undoSteps.push( { state: baseline, at: at } );
				if ( undoSteps.length > HISTORY_MAX ) {
					undoSteps.shift();
				}
				redoKept = redoSteps;
				redoSteps = [];
				openKey = at.key;
			}
			clearTimeout( baselineTimer );
			baselineTimer = setTimeout( readBaseline, 150 );
			clearTimeout( openTimer );
			openTimer = setTimeout( closeStep, 800 );
			syncHistory();
		};

		// An edit in the preview (and the Order field's buttons), on `device`.
		var record = function ( device, page ) {
			noteChange( { key: 'preview:' + device, page: page || currentPage(), device: device } );
		};
		shared.record = record;

		$( '#wp-swiper-settings' ).on( 'input change', 'input, select, textarea', function () {
			if ( this.type === 'file' || $( this ).closest( '.wp-swiper-preview' ).length ) {
				return;
			}
			var device = $( this ).closest( '[data-device]' ).data( 'device' ) || '';
			noteChange( {
				key: ( $( this ).closest( '.wp-swiper-field' ).data( 'field' ) || this.name || this.id ) + ':' + device,
				page: $( this ).closest( '.wp-swiper-page' ).data( 'page' ) || currentPage(),
				device: device
			} );
		} );

		var stepHistory = function ( back ) {
			closeStep();
			if ( baselineTimer ) {
				readBaseline();
			}
			var from = back ? undoSteps : redoSteps;
			if ( ! from.length || null === baseline ) {
				return;
			}
			var step = from.pop();
			var before = baseline;
			( back ? redoSteps : undoSteps ).push( { state: before, at: step.at } );

			restoring = true;
			// Where it was made: its device first (the preview's size, the fields' values)…
			if ( step.at.device && step.at.device !== shared.currentDevice ) {
				setDevice( step.at.device );
				try {
					window.localStorage.setItem( DEVICE_KEY, shared.currentDevice );
				} catch ( e ) {}
			}
			restoreState( step.state );
			// …its page once the values say which pages there are.
			var $item = $menu.filter( '[data-page="' + step.at.page + '"]' ).filter( function () {
				return this.style.display !== 'none';
			} );
			if ( $item.length ) {
				showPage( step.at.page );
				try {
					window.localStorage.setItem( PAGE_KEY, step.at.page );
				} catch ( e ) {}
			}
			startSettingsEditors();
			// What follows the effect without its "change" event (put back quietly).
			applyDev();
			baseline = snapshot();
			restoring = false;

			markChanged( before, baseline );
			if ( previewOnly( before, baseline ) ) {
				restorePreview( step.at.device || shared.currentDevice, before.values[ 'wp_swiper_settings[art_cells]#1' ] !== baseline.values[ 'wp_swiper_settings[art_cells]#1' ] );
			} else {
				$update.addClass( 'is-stale' );
			}
			syncHistory();
		};

		$undo.on( 'click', function () {
			stepHistory( true );
		} );
		$redo.on( 'click', function () {
			stepHistory( false );
		} );

		// The keys (by the key's place: any keyboard layout), on the page and in the preview.
		var historyKey = function ( e ) {
			if ( ! ( e.ctrlKey || e.metaKey ) || e.altKey || ( e.code !== 'KeyZ' && e.code !== 'KeyY' ) ) {
				return;
			}
			var target = e.target || {};
			// Typing in a box: the browser's own undo.
			if ( target.isContentEditable || /^(TEXTAREA|SELECT)$/.test( target.tagName ) ||
				( target.tagName === 'INPUT' && ! /^(checkbox|radio|button|submit|range|file)$/.test( target.type ) ) ) {
				return;
			}
			// A window over the page (Slide info, the media library, a color picker).
			if ( $modal.is( ':visible' ) || $( '.media-modal:visible' ).length || openPickr() ) {
				return;
			}
			e.preventDefault();
			stepHistory( e.code === 'KeyZ' && ! e.shiftKey );
		};
		document.addEventListener( 'keydown', historyKey );

		$( previewFrame ).on( 'load', function () {
			try {
				previewFrame.contentWindow.document.addEventListener( 'keydown', historyKey );
			} catch ( e ) {}
		} );

		syncHistory();
		readBaseline();
		// Again once the rest of the page has set its fields.
		setTimeout( readBaseline );
	};
}( jQuery ) );
