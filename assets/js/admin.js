/**
 * WP Swiper slider edit screen: its core (the slides' list and the form,
 * leaving with changes not saved) and the runner of its parts.
 *
 * Its parts are in files of their own (admin-*.js, each one's first comment
 * says what it holds), each a function of `shared` in
 * window.wpSwiperEditor.parts. They run here once the page is there, in the
 * order they had when they were one function, so each finds what the ones
 * before it set up.
 * What one takes from another is on `shared`: a function or value set
 * before it is read once at its start (var x = shared.x), one set after
 * it or one that changes (currentDevice, layouts…) is read as shared.x
 * each time. A new name another part needs: shared.x = x where it is set.
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	var i18n = window.wpSwiperAdmin || {};
	// Effects that show exactly one slide (WP_Swiper_Settings::SINGLE_SLIDE_EFFECTS).
	var SINGLE_SLIDE_EFFECTS = i18n.singleSlide || [];
	// Effects that can be their block's background (WP_Swiper_Settings::BACKGROUND_EFFECTS).
	var BACKGROUND_EFFECTS = i18n.backgroundEffects || [];
	// The collage's template Styles (resized by the lines between their photos).
	var TEMPLATES = i18n.collageTemplates || [];
	// Effects with a main image that can zoom (WP_Swiper_Settings::ZOOM_EFFECTS).
	var ZOOM_EFFECTS = i18n.zoomEffects || [];
	// Effects whose photos can have a shadow (Image shadow).
	var SHADOW_EFFECTS = i18n.shadowEffects || [];
	// Of those, the ones that keep it as a background (Collage, Art).
	var SHADOW_BACKGROUND_EFFECTS = i18n.shadowBackgroundEffects || [];

	/*
	 * The slides' list and the form: what every part needs first.
	 */
	parts.head = function ( shared ) {
		// For the parts after it.
		shared.beforeSend = beforeSend;
		shared.prepareForm = prepareForm;

		var $list = $( '#wp-swiper-slide-list' );
		shared.$list = $list;
		var $empty = $( '.wp-swiper-empty' );
		shared.$empty = $empty;
		var $hint = $( '.wp-swiper-hint' );
		shared.$hint = $hint;
		var template = $( '#tmpl-wp-swiper-slide' ).html() || '';
		shared.template = template;
		// shared.frame: no value until one is set.

		/*
		 * A slider saved with the old Description Alignment (center or right,
		 * WP_Swiper_Settings::legacy_description_align()): each description's
		 * paragraphs, headings and list items without an alignment of their own
		 * take it, so that it stays once the slider is saved (each one now has
		 * its own, the editor's buttons). Text outside any of them (typed in
		 * the code view) becomes paragraphs first, as it is shown.
		 */
		function alignDescription( html, align ) {
			var box = document.createElement( 'template' );
			box.innerHTML = String( html || '' );
			[].slice.call( box.content.childNodes ).forEach( function ( node ) {
				if ( node.nodeType !== 3 || ! node.textContent.trim() ) {
					return;
				}
				node.textContent.trim().split( /\n\s*\n/ ).forEach( function ( text ) {
					var p = document.createElement( 'p' );
					text.split( '\n' ).forEach( function ( line, i ) {
						if ( i ) {
							p.appendChild( document.createElement( 'br' ) );
						}
						p.appendChild( document.createTextNode( line ) );
					} );
					node.parentNode.insertBefore( p, node );
				} );
				node.parentNode.removeChild( node );
			} );
			var blocks = [];
			[].forEach.call( box.content.children, function ( node ) {
				if ( /^(P|H[1-6])$/.test( node.tagName ) ) {
					blocks.push( node );
				} else if ( /^(UL|OL)$/.test( node.tagName ) ) {
					[].push.apply( blocks, [].filter.call( node.children, function ( item ) {
						return item.tagName === 'LI';
					} ) );
				}
			} );
			blocks.forEach( function ( node ) {
				if ( ! node.style.textAlign ) {
					node.style.textAlign = align;
				}
			} );
			return box.innerHTML;
		}
		if ( [ 'center', 'right' ].indexOf( i18n.legacyDescriptionAlign ) !== -1 ) {
			$list.find( '[name="wp_swiper_slides[description][]"]' ).each( function () {
				if ( this.value.trim() ) {
					this.value = alignDescription( this.value, i18n.legacyDescriptionAlign );
				}
			} );
		}

		/*
		 * What must happen before the form's values are read: locked fields put
		 * their own values back and are enabled, the Layout values of every
		 * effect are written out. Run on submit, and before the preview reads
		 * the form (each step locks again on its own right after).
		 */
		var preparers = [];

		function beforeSend( fn ) {
			preparers.push( fn );
		}

		function prepareForm() {
			preparers.forEach( function ( fn ) {
				fn();
			} );
		}

		$( '#post' ).on( 'submit', prepareForm );
	};

	/*
	 * The shortcode copied; leaving with changes not saved.
	 */
	parts.tail = function ( shared ) {
		// From the parts before this one (shared).
		var prepareForm = shared.prepareForm;

		// Shortcode: click to copy.
		$( document ).on( 'click', '.wp-swiper-shortcode', function () {
			var input = this;
			input.select();

			if ( navigator.clipboard && input.value !== i18n.copied ) {
				navigator.clipboard.writeText( input.value ).then( function () {
					var original = input.value;
					input.value = i18n.copied;
					setTimeout( function () {
						input.value = original;
					}, 900 );
				} );
			}
		} );

		/*
		 * Unsaved changes: leaving the page (closing it, reloading, a link) asks
		 * first. WordPress's own check only knows the title and the content. What
		 * would be saved (prepareForm(), as for the preview: the locked fields and
		 * the Layout values of every effect as they are sent) is compared with
		 * what it was when the page opened or was last saved.
		 */
		var $post = $( '#post' );
		if ( $post.length && $( '#wp-swiper-settings' ).length ) {
			var formState = function () {
				prepareForm();
				return $post.serializeArray().filter( function ( item ) {
					return item.name === 'post_title' || /^wp_swiper_(settings|slides)\[/.test( item.name );
				} ).map( function ( item ) {
					return item.name + '=' + item.value;
				} ).join( '&' );
			};
			var savedState = formState();
			var saving = false;

			$post.on( 'submit', function () {
				saving = true;
				// The submit stopped (a check of WordPress's own): asked again on leaving.
				setTimeout( function () {
					saving = false;
				}, 3000 );
			} );

			$( window ).on( 'beforeunload.wp-swiper', function ( e ) {
				if ( saving || formState() === savedState ) {
					return;
				}
				// Browsers show their own text; this one is for the older ones.
				e.preventDefault();
				e.originalEvent.returnValue = i18n.unsaved || '';
				return i18n.unsaved || '';
			} );
		}
	};

	// The parts in their order, once the page is there; what they share.
	$( function () {
		var shared = {
			i18n: i18n,
			SINGLE_SLIDE_EFFECTS: SINGLE_SLIDE_EFFECTS,
			BACKGROUND_EFFECTS: BACKGROUND_EFFECTS,
			TEMPLATES: TEMPLATES,
			ZOOM_EFFECTS: ZOOM_EFFECTS,
			SHADOW_EFFECTS: SHADOW_EFFECTS,
			SHADOW_BACKGROUND_EFFECTS: SHADOW_BACKGROUND_EFFECTS
		};
		[
			'head', 'slides', 'posters', 'slideFonts', 'colors', 'pickr', 'gradient',
			'slideTabs', 'slideInfo', 'focus', 'locks', 'contentFields', 'modes', 'layouts',
			'artFields', 'fields', 'responsive', 'pages', 'button', 'devices', 'box', 'frameSize',
			'frame', 'frameView', 'order', 'historyState', 'history', 'preview', 'tail'
		].forEach( function ( name ) {
			parts[ name ]( shared );
		} );
	} );
}( jQuery ) );
