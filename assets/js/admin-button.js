/**
 * WP Swiper slider edit screen: the slides' buttons, the Slide info window's
 * Button tab and the Button page. A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	// Text colors that read well over a photo with each Style (at rest, on
	// hover); Flat's are the fields' defaults (settings-fields/button.php).
	var TEXT = {
		flat: [ '#3e3e3e', '#3e3e3e' ],
		bordered: [ '#ffffff', '#3e3e3e' ],
		link: [ '#ffffff', '#ffffff' ]
	};

	parts.button = function ( shared ) {
		// From the parts before this one (shared).
		var $list = shared.$list;
		var beforeSend = shared.beforeSend;
		var field = shared.field;
		var slideInput = shared.slideInput;
		var syncColorPicks = shared.syncColorPicks;
		// For the other parts.
		shared.openButton = openButton;
		shared.applyButton = applyButton;
		shared.slideHasButton = slideHasButton;
		shared.anyButton = anyButton;
		shared.syncButtons = syncButtons;

		var $box = $( 'fieldset[data-section="button"]' );
		var $style = $( '#wp-swiper-button_style' );
		var $text = $( '#wp-swiper-button-text-input' );
		var locked = false;

		// The window's tab, from the slide and back to it.
		function openButton( $slide ) {
			$text.val( slideInput( $slide, 'button_text' ).val() );
		}

		function applyButton( $slide ) {
			slideInput( $slide, 'button_text' ).val( $.trim( $text.val() ) );
		}

		// Shown only with the slide's link too, so not on a video (WP_Swiper_Settings::slide_button()).
		function slideHasButton( $slide ) {
			return ! $slide.hasClass( 'wp-swiper-slide--video' ) && $.trim( slideInput( $slide, 'button_text' ).val() ) !== '' && $.trim( slideInput( $slide, 'link' ).val() ) !== '';
		}

		function anyButton() {
			return $list.children().filter( function () {
				return slideHasButton( $( this ) );
			} ).length > 0;
		}

		// The page: greyed like Caption's (admin-pages.js) while no slide has a
		// button or the slider shows none, with the note that says which.
		function syncButtons() {
			var any = anyButton();
			var shown = shared.captionsShown !== false && $( '#wp-swiper-effect' ).val() !== 'text-mask';
			// The descriptions on the slides show as set here too.
			any = any || !! shared.descriptionsOnSlides;
			var why = ! any ? 'empty' : ( shown ? '' : 'unavailable' );
			locked = !! why;
			$box.prop( 'disabled', locked ).find( '.wp-swiper-field' ).toggleClass( 'is-disabled', locked );
			$box.find( '.wp-swiper-section-note' ).each( function () {
				this.hidden = $( this ).data( 'note' ) !== why;
			} );
			// The Link style has no box to shape.
			field( 'button_shape' ).toggle( $style.val() !== 'link' );
			field( 'button_icon_side' ).toggle( $( '#wp-swiper-button_icon' ).val() !== 'none' );
			// Nor a Cube a hover (is_reveal()).
			field( 'button_reveal' ).toggle( $( '#wp-swiper-effect' ).val() !== 'cube' );
		}

		// A disabled fieldset is not sent: enabled for that, so saving keeps its values.
		beforeSend( function () {
			if ( locked ) {
				$box.prop( 'disabled', false );
				setTimeout( function () {
					$box.prop( 'disabled', locked );
				} );
			}
		} );

		// A new Style: the text colors that read well with it, where they are
		// still those of the Style before (Flat's dark text would not show on a photo).
		var before = $style.val();
		$style.on( 'change', function () {
			var from = TEXT[ before ];
			var to = TEXT[ $style.val() ];
			before = $style.val();
			[ 'button_text_color', 'button_text_color_hover' ].forEach( function ( name, i ) {
				var $input = $( '[name="wp_swiper_settings[' + name + ']"]' );
				if ( String( $input.val() ).toLowerCase() === from[ i ] ) {
					$input.val( to[ i ] );
				}
			} );
			syncColorPicks();
		} );

		syncButtons();
		// The Caption page ran before this part.
		shared.syncCaptions();
	};
}( jQuery ) );
