/**
 * WP Swiper slider edit screen: the settings' pages and menu, the effect's
 * notes, the settings' own text editors, the Caption and Description pages
 * without any. A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.pages = function ( shared ) {
		// From the parts before this one (shared).
		var beforeSend = shared.beforeSend;
		var slidesWith = shared.slidesWith;
		var startEditor = shared.startEditor;
		var syncFields = shared.syncFields;
		// For the other parts.
		shared.showPage = showPage;
		shared.startSettingsEditors = startSettingsEditors;
		shared.saveSettingsEditors = saveSettingsEditors;
		shared.syncCaptions = syncCaptions;
		shared.syncDescriptions = syncDescriptions;

		// The settings menu: one page in view beside it, the one chosen last kept
		// for the next visit (this browser only).
		var PAGE_KEY = 'wpSwiperPage';
		shared.PAGE_KEY = PAGE_KEY;
		var $menu = $( '.wp-swiper-menu__item' );
		shared.$menu = $menu;
		function showPage( page ) {
			if ( ! page ) {
				return;
			}
			$menu.each( function () {
				$( this ).attr( 'aria-current', $( this ).data( 'page' ) === page ? 'true' : 'false' );
			} );
			$( '.wp-swiper-page' ).each( function () {
				this.hidden = $( this ).data( 'page' ) !== page;
			} );
		}

		$menu.on( 'click', function () {
			var page = $( this ).data( 'page' );
			showPage( page );
			try {
				window.localStorage.setItem( PAGE_KEY, page );
			} catch ( e ) {}
		} );

		try {
			if ( $menu.filter( '[data-page="' + window.localStorage.getItem( PAGE_KEY ) + '"]' ).length ) {
				showPage( window.localStorage.getItem( PAGE_KEY ) );
			}
		} catch ( e ) {}

		/*
		 * Under the menu: what the chosen effect can do (WP_Swiper_Admin::
		 * effect_notes()), its list shown on a new Effect; open or folded as
		 * it was left (for this browser).
		 */
		var NOTES_KEY = 'wpSwiperNotes';
		var $notes = $( '.wp-swiper-notes' );
		var showNotes = function () {
			var effect = $( '#wp-swiper-effect' ).val();
			$notes.find( '[data-effect]' ).each( function () {
				this.hidden = $( this ).data( 'effect' ) !== effect;
			} );
		};
		$( '#wp-swiper-effect' ).on( 'change', showNotes );
		showNotes();
		try {
			if ( window.localStorage.getItem( NOTES_KEY ) === 'closed' ) {
				$notes.prop( 'open', false );
			}
		} catch ( e ) {}
		$notes.on( 'toggle', function () {
			try {
				window.localStorage.setItem( NOTES_KEY, this.open ? 'open' : 'closed' );
			} catch ( e ) {}
		} );

		/*
		 * A setting edited in WordPress's editor (type "editor": Art's text in the
		 * opening): started the first time it is in view (an editor started out of
		 * view is drawn wrong), as a slide description's (links, lists...). Its
		 * text goes into its textarea before the form is read.
		 */
		function startSettingsEditors() {
			$( '.wp-swiper-settings-editor' ).each( function () {
				if ( this.wpSwiperStarted || ! $( this ).is( ':visible' ) ) {
					return;
				}
				this.wpSwiperStarted = true;
				startEditor( this.id, {
					toolbar1: 'formatselect,bold,italic,underline,forecolor,alignleft,aligncenter,alignright,bullist,numlist,link,unlink,removeformat,undo,redo',
					toolbar2: '',
					block_formats: 'Paragraph=p;Heading 1=h1;Heading 2=h2;Heading 3=h3;Heading 4=h4;Heading 5=h5;Heading 6=h6',
					height: 160,
					// A change marks the form changed, as any other setting.
					setup: function ( instance ) {
						instance.on( 'change keyup', function () {
							instance.save();
							$( '#' + instance.id ).trigger( 'change' );
						} );
					}
				}, 'strong,em,link,ul,ol,li' );
			} );
		}

		function saveSettingsEditors() {
			if ( window.tinymce ) {
				$( '.wp-swiper-settings-editor' ).each( function () {
					var instance = window.tinymce.get( this.id );
					if ( instance ) {
						instance.save();
					}
				} );
			}
		}
		beforeSend( saveSettingsEditors );

		$( '#wp-swiper-settings' ).on( 'change input', 'select, input', syncFields );
		syncFields();
		startSettingsEditors();
		$( '#wp-swiper-settings' ).on( 'change', 'select, input', startSettingsEditors );
		$menu.on( 'click', startSettingsEditors );

		// Caption settings only apply once a slide has a caption, and while the
		// slider shows captions (not as a background, syncFields): the whole box
		// is greyed otherwise, with the note that says which (a disabled fieldset
		// is not sent, so it is enabled again for the submit and saving keeps its
		// values). The slide's window runs it again on Apply, as does a change of
		// the slides. syncFields has run before this point: captionsShown is
		// declared without a value (one would undo that run's).
		var $captionBox = $( 'fieldset[data-section="caption"]' );
		shared.$captionBox = $captionBox;
		var captionsLocked = false;
		// shared.captionsShown: no value until one is set.

		function syncCaptions() {
			// Descriptions on the slides use its background and color too, and
			// a button alone its Position on the slide.
			var used = slidesWith( 'caption' ) || shared.descriptionsOnSlides || ( shared.contentPlaceable && shared.anyButton && shared.anyButton() );
			var why = ! used ? 'empty' : ( shared.captionsShown === false ? 'unavailable' : '' );
			captionsLocked = !! why;
			$captionBox.prop( 'disabled', captionsLocked ).find( '.wp-swiper-field' ).toggleClass( 'is-disabled', captionsLocked );
			$captionBox.find( '.wp-swiper-section-note' ).each( function () {
				this.hidden = $( this ).data( 'note' ) !== why;
			} );
		}

		beforeSend( function () {
			if ( captionsLocked ) {
				$captionBox.prop( 'disabled', false );
				setTimeout( function () {
					$captionBox.prop( 'disabled', captionsLocked );
				} );
			}
		} );
		syncCaptions();

		/*
		 * Description settings: greyed like Caption's (see above) while no slide
		 * has a description, or while the slider shows none (syncFields), with
		 * the note that says which. syncFields has run it before this point, so
		 * the state is declared without a value (one would undo that run's).
		 */
		var descriptionsLocked;

		function syncDescriptions( why ) {
			var $box = $( 'fieldset[data-section="description"]' );
			descriptionsLocked = !! why && why !== 'vertical';
			$box.prop( 'disabled', descriptionsLocked ).find( '.wp-swiper-field' ).toggleClass( 'is-disabled', descriptionsLocked );
			$box.find( '.wp-swiper-section-note' ).each( function () {
				this.hidden = $( this ).data( 'note' ) !== why;
			} );
		}

		beforeSend( function () {
			if ( descriptionsLocked ) {
				var $box = $( 'fieldset[data-section="description"]' ).prop( 'disabled', false );
				setTimeout( function () {
					$box.prop( 'disabled', descriptionsLocked );
				} );
			}
		} );
	};
}( jQuery ) );
