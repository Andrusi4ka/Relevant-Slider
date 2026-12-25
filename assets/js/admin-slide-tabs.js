/**
 * WP Swiper slider edit screen: the Slide info window's tabs and its text
 * editors. A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.slideTabs = function ( shared ) {
		// From the parts before this one (shared).
		var $modal = shared.$modal;
		var CAPTION_EDITOR = shared.CAPTION_EDITOR;
		var closeColorPickers = shared.closeColorPickers;
		var DESCRIPTION_EDITOR = shared.DESCRIPTION_EDITOR;
		var i18n = shared.i18n;
		// For the other parts.
		shared.hasText = hasText;
		shared.editor = editor;
		shared.startEditor = startEditor;
		shared.editorValue = editorValue;
		shared.showTab = showTab;
		shared.allowLink = allowLink;

		// Some text, not just tags or the editor's empty paragraph ($.trim takes
		// its no-break space too). DOMParser: the HTML is read, nothing of it
		// loads or runs.
		function hasText( html ) {
			var text = new window.DOMParser().parseFromString( html || '', 'text/html' ).body.textContent || '';
			return $.trim( text ) !== '';
		}

		function editor() {
			return window.wp && window.wp.editor && window.wp.editor.initialize ? window.wp.editor : null;
		}

		// The "Text color" button's palette (class-wp-swiper-palette.php): the
		// theme's colors, black, white and greys, as many rows as they take;
		// "Custom..." under them for any other.
		function textColors() {
			var map = $.isArray( i18n.textColors ) ? i18n.textColors : [];
			if ( ! map.length ) {
				return {};
			}
			var cols = 8;
			return {
				forecolor_map: map,
				forecolor_cols: cols,
				// One more place: TinyMCE's "No color".
				forecolor_rows: Math.ceil( ( map.length / 2 + 1 ) / cols )
			};
		}

		// One of the window's editors; without the visual one (the user's
		// profile turns it off) the code one only.
		function startEditor( id, tinymce, buttons ) {
			if ( editor() ) {
				editor().initialize( id, {
					tinymce: window.tinymce ? $.extend( textColors(), tinymce ) : false,
					quicktags: { buttons: buttons },
					mediaButtons: false
				} );
			}
		}

		function editorValue( id ) {
			return editor() ? editor().getContent( id ) : $( '#' + id ).val();
		}

		/*
		 * The window's tabs (Caption, Description, Label, Link, Button): one part in view,
		 * Caption on opening. The description's editor starts the first time
		 * its tab is shown (an editor started out of view is drawn wrong). A
		 * video slide has no Link or Button tab. A dot on a tab: that part has something
		 * in it (checked on opening and on each switch, the link as it is typed).
		 */
		var $modalTabs = $modal.find( '.wp-swiper-modal__tab' );
		shared.descriptionStarted = false;

		function markTabs() {
			var filled = {
				caption: hasText( editorValue( CAPTION_EDITOR ) ),
				description: hasText( editorValue( DESCRIPTION_EDITOR ) ),
				label: $.trim( $( '#wp-swiper-label-input' ).val() ) !== '',
				button: $.trim( $( '#wp-swiper-button-text-input' ).val() ) !== '',
				link: $.trim( $( '#wp-swiper-link-input' ).val() ) !== ''
			};
			$modalTabs.each( function () {
				$( this ).toggleClass( 'has-value', !! filled[ $( this ).data( 'tab' ) ] );
			} );
		}

		function showTab( tab ) {
			$modalTabs.each( function () {
				var on = $( this ).data( 'tab' ) === tab;
				$( this ).attr( { 'aria-selected': on ? 'true' : 'false', tabindex: on ? null : '-1' } );
			} );
			$modal.find( '.wp-swiper-modal__section[role="tabpanel"]' ).each( function () {
				this.hidden = $( this ).data( 'tab' ) !== tab;
			} );
			closeColorPickers();
			// The description: paragraph or heading (aligned), the inline styles (text color too), links and lists.
			if ( tab === 'description' && shared.$editing && ! shared.descriptionStarted ) {
				shared.descriptionStarted = true;
				startEditor( DESCRIPTION_EDITOR, {
					toolbar1: 'formatselect,bold,italic,underline,forecolor,alignleft,aligncenter,alignright,bullist,numlist,link,unlink,removeformat,undo,redo',
					toolbar2: '',
					block_formats: 'Paragraph=p;Heading 1=h1;Heading 2=h2;Heading 3=h3;Heading 4=h4;Heading 5=h5;Heading 6=h6',
					height: 220
				}, 'strong,em,link,ul,ol,li' );
			}
			markTabs();
		}

		// The Link and Button tabs, or none (a video slide): Caption instead if it was in view.
		function allowLink( on ) {
			var $tabs = $modalTabs.filter( '[data-tab="link"], [data-tab="button"]' ).prop( 'hidden', ! on );
			if ( ! on && $tabs.is( '[aria-selected="true"]' ) ) {
				showTab( 'caption' );
			}
		}

		$modal.on( 'click', '.wp-swiper-modal__tab', function () {
			showTab( $( this ).data( 'tab' ) );
		} );
		// The arrows, Home and End move along the tabs shown (as tabs do).
		$modal.on( 'keydown', '.wp-swiper-modal__tab', function ( e ) {
			var steps = { ArrowRight: 1, ArrowLeft: -1 };
			if ( ! ( e.key in steps ) && e.key !== 'Home' && e.key !== 'End' ) {
				return;
			}
			var $shown = $modalTabs.filter( function () {
				return ! this.hidden;
			} );
			var count = $shown.length;
			var at = $shown.index( this );
			var to = e.key === 'Home' ? 0 : ( e.key === 'End' ? count - 1 : ( at + steps[ e.key ] + count ) % count );
			e.preventDefault();
			$shown.eq( to ).trigger( 'focus' );
			showTab( $shown.eq( to ).data( 'tab' ) );
		} );
		$( '#wp-swiper-link-input, #wp-swiper-label-input, #wp-swiper-button-text-input' ).on( 'input', markTabs );
	};
}( jQuery ) );
