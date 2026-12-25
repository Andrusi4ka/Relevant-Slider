/**
 * WP Swiper slider edit screen: a slide's own caption and description fonts in
 * the Slide info window (sizes per device, weight). A part of admin.js, run
 * by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.slideFonts = function ( shared ) {
		// From the parts before this one (shared).
		var $list = shared.$list;
		// For the other parts.
		shared.slideInput = slideInput;
		shared.captionForEditor = captionForEditor;
		shared.syncFontInherits = syncFontInherits;
		shared.showFontDevice = showFontDevice;
		shared.showFont = showFont;
		shared.readFont = readFont;

		/*
		 * A slide's caption, description and link: kept in its hidden fields,
		 * edited in one window (WordPress's editor, wp.editor, for the two
		 * texts), whose editors start when it opens and are removed when it
		 * closes, so the slides stay plain fields that can be dragged. "Apply"
		 * puts the values into the slide; saving the slider saves them.
		 */
		var CAPTION_EDITOR = 'wp-swiper-caption-editor';
		shared.CAPTION_EDITOR = CAPTION_EDITOR;
		var DESCRIPTION_EDITOR = 'wp-swiper-description-editor';
		shared.DESCRIPTION_EDITOR = DESCRIPTION_EDITOR;
		// Out of the form (its fields are not sent) and of the box, which may be folded.
		var $modal = $( '#wp-swiper-slide-modal' ).appendTo( document.body );
		shared.$modal = $modal;
		shared.$editing = null;

		function slideInput( $slide, name ) {
			return $slide.find( '[name="wp_swiper_slides[' + name + '][]"]' );
		}

		/*
		 * A slide's own font size and weight, for its caption and its description.
		 * A size "20,16," — desktop, tablet, mobile, one field with device icons
		 * that switch it (as a responsive setting); an empty one takes the larger
		 * screen's, before the first one the slider's (a caption: the Caption
		 * page's Font size) or the plugin's 16px. A weight "700", one
		 * for every screen, picked from a list (.wp-swiper-modal__weight); none:
		 * the tag's or the page's. Set in the Slide info window under each editor,
		 * each in its row (.wp-swiper-modal__size[data-prop]).
		 */
		var FONT_PROPS = [ 'caption_size', 'caption_weight', 'description_size', 'description_weight' ];
		shared.FONT_PROPS = FONT_PROPS;
		var FONT_DEVICES = [ 'desktop', 'tablet', 'mobile' ];

		// A slider saved with one size or weight for all (until 2.8): into the
		// slides without their own, so saving keeps it (render.php uses it until then).
		// Not the captions' size: it is the Caption page's Font size now (WP_Swiper_Settings::get()).
		FONT_PROPS.forEach( function ( prop ) {
			var legacy = $list.attr( 'data-legacy-' + prop.replace( '_', '-' ) ) || '';
			if ( legacy ) {
				$list.children( '.wp-swiper-slide' ).each( function () {
					var $input = slideInput( $( this ), prop );
					if ( ! $input.val() ) {
						$input.val( legacy );
					}
				} );
			}
		} );

		/*
		 * A caption's lines are paragraphs or headings (the editor's Format). One
		 * saved before (until 2.8) has none: its text goes into the slider's old
		 * tag (the Caption page's Tag; a paragraph for "div"), each aligned line
		 * (a span shown as a block, WP_Swiper_Settings::sanitize_caption()) into
		 * one of its own, so the Format and alignment buttons show them.
		 */
		function captionForEditor( html ) {
			html = String( html || '' );
			if ( /<(?:p|h[1-6])\b/i.test( html ) || $.trim( html ) === '' ) {
				return html;
			}
			var tag = $list.attr( 'data-legacy-caption-tag' ) || '';
			tag = /^(p|h[1-6])$/.test( tag ) ? tag : 'p';
			// Parsed inert (a template): nothing in it loads or runs.
			var box = document.createElement( 'template' );
			box.innerHTML = html;
			var out = document.createElement( 'div' );
			var line = null;
			[].slice.call( box.content.childNodes ).forEach( function ( node ) {
				var align = node.nodeType === 1 && node.tagName === 'SPAN' && node.style.display === 'block' ? node.style.textAlign : '';
				if ( [ 'left', 'center', 'right' ].indexOf( align ) !== -1 ) {
					// The break before it only ended the line above.
					if ( line && line.lastChild && line.lastChild.nodeName === 'BR' ) {
						line.removeChild( line.lastChild );
					}
					var own = document.createElement( tag );
					own.style.textAlign = align;
					while ( node.firstChild ) {
						own.appendChild( node.firstChild );
					}
					out.appendChild( own );
					line = null;
					return;
				}
				// A break right after an aligned line was only its end.
				if ( ! line && node.nodeType === 1 && node.tagName === 'BR' ) {
					return;
				}
				line = line || out.appendChild( document.createElement( tag ) );
				line.appendChild( node );
			} );
			return out.innerHTML;
		}

		// The same for a caption saved in the slider's old tag (p, h1–h6; "div"
		// needs none): its lines into that tag, as the editor shows them.
		if ( /^(p|h[1-6])$/.test( $list.attr( 'data-legacy-caption-tag' ) || '' ) ) {
			$list.children( '.wp-swiper-slide' ).each( function () {
				var $caption = slideInput( $( this ), 'caption' );
				$caption.val( captionForEditor( $caption.val() ) );
			} );
		}

		function fontControl( prop ) {
			return $( '.wp-swiper-modal__size[data-prop="' + prop + '"]' );
		}

		function fontField( $control, device ) {
			return $control.find( '[data-device="' + device + '"]' );
		}

		/*
		 * The size a slide without its own gets, per device: a caption the
		 * Caption page's Font size (caption_size: empty tablet / mobile take the
		 * larger screen's, empty desktop 16px), a description 16px.
		 */
		function baseFontSizes( prop ) {
			var size = '16';
			return FONT_DEVICES.map( function ( device ) {
				if ( prop === 'caption_size' ) {
					var key = 'caption_size' + ( device === 'desktop' ? '' : '_' + device );
					size = $.trim( $( '[name="wp_swiper_settings[' + key + ']"]' ).val() || '' ) || size;
				}
				return size;
			} );
		}

		// Empty sizes show what they take as their placeholder: the slide's own
		// for a larger screen, else the slider's (baseFontSizes()); a dot on the
		// icon of one with its own (as on a responsive setting).
		function syncFontInherits( $control ) {
			var base = baseFontSizes( $control.data( 'prop' ) );
			var own = '';
			FONT_DEVICES.forEach( function ( device, i ) {
				var $field = fontField( $control, device ).filter( 'input' );
				$field.attr( 'placeholder', own || base[ i ] );
				if ( device !== 'desktop' ) {
					$control.find( '.wp-swiper-devices__btn[data-device="' + device + '"]' ).toggleClass( 'has-value', $field.val() !== '' );
				}
				own = $field.val() || own;
			} );
		}

		// Which device's size the row shows.
		function showFontDevice( $control, device ) {
			$control.find( '.wp-swiper-devices__btn' ).each( function () {
				var on = $( this ).data( 'device' ) === device;
				$( this ).toggleClass( 'is-active', on ).attr( 'aria-pressed', on ? 'true' : 'false' );
			} );
			$control.find( '.wp-swiper-modal__size-input' ).each( function () {
				this.hidden = $( this ).data( 'device' ) !== device;
			} );
		}

		function showFont( prop, value ) {
			var $control = fontControl( prop );
			var values = String( value || '' ).split( ',' );
			var $weight = $control.find( '.wp-swiper-modal__weight' );
			if ( $weight.length ) {
				// An old per-device weight ("700,,400"): its desktop one.
				$weight.val( values[ 0 ] );
				if ( $weight.val() === null ) {
					$weight.val( '' );
				}
				return;
			}
			FONT_DEVICES.forEach( function ( device, i ) {
				fontField( $control, device ).filter( 'input' ).val( values[ i ] || '' );
			} );
			// The editor's device (shareDevice()), as every field shows.
			showFontDevice( $control, shared.DEVICES.indexOf( shared.currentDevice ) !== -1 ? shared.currentDevice : 'desktop' );
			syncFontInherits( $control );
		}

		// What the row says, as stored ("" for Default); render.php checks it again.
		function readFont( prop ) {
			var $control = fontControl( prop );
			var $weight = $control.find( '.wp-swiper-modal__weight' );
			if ( $weight.length ) {
				return $weight.val() || '';
			}
			var values = FONT_DEVICES.map( function ( device ) {
				var value = parseInt( fontField( $control, device ).filter( 'input' ).val(), 10 );
				return isNaN( value ) ? '' : String( Math.max( 8, Math.min( 200, value ) ) );
			} );
			return values.join( '' ) ? values.join( ',' ) : '';
		}
	};
}( jQuery ) );
