/**
 * WP Swiper slider edit screen: the Slide info window (opened with a slide's
 * texts, fonts, colors and link, applied to it, another photo in its place).
 * A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.slideInfo = function ( shared ) {
		// From the parts before this one (shared).
		var $list = shared.$list;
		var $modal = shared.$modal;
		var allowLink = shared.allowLink;
		var CAPTION_EDITOR = shared.CAPTION_EDITOR;
		var captionForEditor = shared.captionForEditor;
		var closeColorPickers = shared.closeColorPickers;
		var COLOR_PROPS = shared.COLOR_PROPS;
		var DESCRIPTION_EDITOR = shared.DESCRIPTION_EDITOR;
		var editor = shared.editor;
		var editorValue = shared.editorValue;
		var FONT_PROPS = shared.FONT_PROPS;
		var hasText = shared.hasText;
		var i18n = shared.i18n;
		var mediaRow = shared.mediaRow;
		var openPickr = shared.openPickr;
		var readColor = shared.readColor;
		var readFont = shared.readFont;
		var showColor = shared.showColor;
		var showFont = shared.showFont;
		var showTab = shared.showTab;
		var slideInput = shared.slideInput;
		var startEditor = shared.startEditor;
		var syncPosters = shared.syncPosters;
		// For the other parts.
		shared.slidesWith = slidesWith;
		shared.hasDescriptions = hasDescriptions;

		// Any slide with this text (caption, description).
		function slidesWith( name ) {
			return $list.find( 'textarea[name="wp_swiper_slides[' + name + '][]"]' ).filter( function () {
				return hasText( this.value );
			} ).length > 0;
		}

		function hasDescriptions() {
			return slidesWith( 'description' );
		}

		// The marks under the button: what the slide has; the button says Add or Edit.
		function syncMarks( $slide ) {
			var marks = {
				caption: hasText( slideInput( $slide, 'caption' ).val() ),
				description: hasText( slideInput( $slide, 'description' ).val() ),
				label: $.trim( slideInput( $slide, 'label' ).val() ) !== '',
				button: shared.slideHasButton( $slide ),
				link: ! $slide.hasClass( 'wp-swiper-slide--video' ) && $.trim( slideInput( $slide, 'link' ).val() ) !== ''
			};
			$slide.find( '.wp-swiper-slide__mark' ).each( function () {
				this.hidden = ! marks[ $( this ).data( 'mark' ) ];
			} );
		}

		function openSlide( $slide ) {
			shared.$editing = $slide;
			$modal.find( '.wp-swiper-modal__slide' ).text( '— ' + ( i18n.slideNumber || '%d' ).replace( '%d', $slide.index() + 1 ) );
			// Which picture it is about: the slide's own thumbnail, as in the list.
			$replacement = null;
			showModalThumb( $slide );
			$( '#' + CAPTION_EDITOR ).val( captionForEditor( slideInput( $slide, 'caption' ).val() ) );
			$( '#' + DESCRIPTION_EDITOR ).val( slideInput( $slide, 'description' ).val() );
			FONT_PROPS.forEach( function ( prop ) {
				showFont( prop, slideInput( $slide, prop ).val() );
			} );
			COLOR_PROPS.forEach( function ( prop ) {
				showColor( prop, slideInput( $slide, prop ).val() );
			} );
			$( '#wp-swiper-label-input' ).val( slideInput( $slide, 'label' ).val() );
			shared.openButton( $slide );
			$( '#wp-swiper-link-input' ).val( slideInput( $slide, 'link' ).val() );
			$( '#wp-swiper-new-tab-input' ).prop( 'checked', slideInput( $slide, 'new_tab' ).val() === '1' );
			// A video slide has no link (a click on it is the player's).
			allowLink( ! $slide.hasClass( 'wp-swiper-slide--video' ) );
			showTab( 'caption' );
			$modal.prop( 'hidden', false );
			$( document.body ).addClass( 'wp-swiper-modal-open' );

			// The caption: paragraph or heading (aligned), the inline styles (text color too); no links (render.php keeps
			// what caption_tags() allows). The first field, so it takes the focus.
			startEditor( CAPTION_EDITOR, {
				toolbar1: 'formatselect,bold,italic,underline,forecolor,alignleft,aligncenter,alignright,removeformat,undo,redo',
				toolbar2: '',
				block_formats: 'Paragraph=p;Heading 1=h1;Heading 2=h2;Heading 3=h3;Heading 4=h4;Heading 5=h5;Heading 6=h6',
				height: 90,
				init_instance_callback: function ( instance ) {
					instance.focus();
				}
			}, 'strong,em' );
			if ( ! window.tinymce ) {
				$( '#' + CAPTION_EDITOR ).trigger( 'focus' );
			}
		}

		/*
		 * The window's Replace photo button (under its title) picks another image
		 * or video from the media library for the slide. Its thumbnail at once,
		 * applied with the rest: a new row for it (as when added) takes the
		 * slide's place with its caption, description, fonts, colors and link;
		 * its own image position and poster are the new media's (none yet). No
		 * way to leave the slide without one: the old media until another is chosen.
		 */
		var $replacement = null;
		var replaceFrame;

		// A row's picture in the window: its image or poster, else a video icon.
		function showModalThumb( $row ) {
			var $img = $row.find( '.wp-swiper-slide__thumb img' );
			var $media = $modal.find( '.wp-swiper-modal__thumb-media' ).empty();
			var frame = shared.frameOf( $row );
			if ( ! $img.prop( 'hidden' ) && $img.attr( 'src' ) ) {
				$( '<img alt="">' ).attr( 'src', $img.attr( 'src' ) ).appendTo( $media );
			} else if ( frame ) {
				$media.append( frame );
			} else {
				$media.append( '<span class="dashicons dashicons-video-alt3"></span>' );
			}
		}

		$modal.on( 'click', '.wp-swiper-modal__replace', function () {
			if ( ! window.wp || ! wp.media ) {
				return;
			}
			if ( ! replaceFrame ) {
				replaceFrame = wp.media( {
					title: i18n.replaceTitle,
					button: { text: i18n.replaceButton },
					library: { type: [ 'image', 'video' ] },
					multiple: false
				} );
				replaceFrame.on( 'select', function () {
					var data = replaceFrame.state().get( 'selection' ).first().toJSON();
					replaceFrame.state().get( 'selection' ).reset();
					if ( ! shared.$editing ) {
						return;
					}
					$replacement = mediaRow( data );
					showModalThumb( $replacement );
					// A video slide has no link (a click on it is the player's).
					allowLink( ! $replacement.hasClass( 'wp-swiper-slide--video' ) );
				} );
			}
			replaceFrame.open();
		} );

		// The slide's values into the new row; the collage and Art orders (photo
		// ids) keep the new one where the old one was.
		function replaceSlide( $old, $row ) {
			var skip = [ 'id', 'embed', 'poster', 'position' ];
			$old.find( '[name^="wp_swiper_slides["]' ).each( function () {
				var prop = this.name.replace( /^wp_swiper_slides\[([^\]]+)\]\[\]$/, '$1' );
				if ( skip.indexOf( prop ) === -1 ) {
					slideInput( $row, prop ).val( $( this ).val() );
				}
			} );
			var from = String( slideInput( $old, 'id' ).val() || '' );
			var to = String( slideInput( $row, 'id' ).val() || '' );
			if ( from !== '0' && from !== '' ) {
				$( '[name^="wp_swiper_settings[collage_order"], [name^="wp_swiper_settings[art_order"]' ).each( function () {
					var ids = String( $( this ).val() || '' ).split( ',' );
					if ( ids.indexOf( from ) !== -1 ) {
						// An order with a photo more than once (more places than
						// photos: what each place shows) keeps every place; else
						// each photo once, as ever.
						var repeats = ids.some( function ( id, i ) {
							return ids.indexOf( id ) !== i;
						} );
						$( this ).val( ids.map( function ( id ) {
							return id === from ? to : id;
						} ).filter( function ( id, i, all ) {
							return repeats || all.indexOf( id ) === i;
						} ).join( ',' ) );
					}
				} );
			}
			$old.replaceWith( $row );
			return $row;
		}

		function closeSlide( apply ) {
			if ( ! shared.$editing ) {
				return;
			}
			if ( apply ) {
				var caption = editorValue( CAPTION_EDITOR );
				var description = editorValue( DESCRIPTION_EDITOR );
				slideInput( shared.$editing, 'caption' ).val( hasText( caption ) ? $.trim( caption ) : '' );
				slideInput( shared.$editing, 'description' ).val( hasText( description ) ? description : '' );
				FONT_PROPS.forEach( function ( prop ) {
					slideInput( shared.$editing, prop ).val( readFont( prop ) );
				} );
				COLOR_PROPS.forEach( function ( prop ) {
					slideInput( shared.$editing, prop ).val( readColor( prop ) );
				} );
				slideInput( shared.$editing, 'label' ).val( $.trim( $( '#wp-swiper-label-input' ).val() ) );
				shared.applyButton( shared.$editing );
				if ( ! shared.$editing.hasClass( 'wp-swiper-slide--video' ) ) {
					slideInput( shared.$editing, 'link' ).val( $.trim( $( '#wp-swiper-link-input' ).val() ) );
					slideInput( shared.$editing, 'new_tab' ).val( $( '#wp-swiper-new-tab-input' ).is( ':checked' ) ? '1' : '0' );
				}
				if ( $replacement ) {
					shared.$editing = replaceSlide( shared.$editing, $replacement );
					// The Video page's posters too (it may be a video now, or no longer).
					syncPosters();
				}
				syncMarks( shared.$editing );
				$( '.wp-swiper-preview__update' ).addClass( 'is-stale' );
				// The Caption and Description pages and the lightbox lock (links) follow the slides.
				shared.syncCaptions();
				shared.syncFields();
			}
			$replacement = null;
			if ( editor() ) {
				editor().remove( CAPTION_EDITOR );
				if ( shared.descriptionStarted ) {
					editor().remove( DESCRIPTION_EDITOR );
				}
			}
			shared.descriptionStarted = false;
			closeColorPickers();
			$modal.prop( 'hidden', true );
			$( document.body ).removeClass( 'wp-swiper-modal-open' );
			var $button = shared.$editing.find( '.wp-swiper-slide__edit' );
			shared.$editing = null;
			$button.trigger( 'focus' );
		}

		$list.on( 'click', '.wp-swiper-slide__edit', function () {
			openSlide( $( this ).closest( '.wp-swiper-slide' ) );
		} );
		$modal.on( 'click', '.wp-swiper-modal__apply', function () {
			closeSlide( true );
		} );
		$modal.on( 'click', '.wp-swiper-modal__cancel, .wp-swiper-modal__close', function () {
			closeSlide( false );
		} );
		// Enter in the link, label or button field applies, as in a form.
		$( '#wp-swiper-link-input, #wp-swiper-label-input, #wp-swiper-button-text-input' ).on( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				closeSlide( true );
			}
		} );
		$( document ).on( 'keydown', function ( e ) {
			// Not while the editor's own link window is open (Escape closes that).
			// Nor while the media library is open over it (for a replacement).
			if ( e.key === 'Escape' && shared.$editing && ! $( '#wp-link-wrap' ).is( ':visible' ) && ! $( '.media-modal' ).is( ':visible' ) ) {
				// An open color picker first.
				if ( openPickr() ) {
					closeColorPickers();
					return;
				}
				closeSlide( false );
			}
		} );
	};
}( jQuery ) );
