/**
 * WP Swiper slider edit screen: which fields Collage and Art show (steps of
 * admin-fields.js syncFields()). A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.artFields = function ( shared ) {
		// From the parts before this one (shared).
		var field = shared.field;
		var TEMPLATES = shared.TEMPLATES;
		// For the other parts.
		shared.syncCollageStyle = syncCollageStyle;
		shared.syncRatios = syncRatios;
		shared.syncCollageContent = syncCollageContent;
		shared.syncArt = syncArt;

		// "Image proportions" of each device (desktop, tablet, mobile), an empty one inherited.
		function slideRatios() {
			var values = [];
			var inherited = 'off';
			field( 'slide_ratio' ).find( '.wp-swiper-devices__input' ).each( function () {
				inherited = $( this ).val() || inherited;
				values.push( inherited );
			} );
			return values;
		}

		// Collage: the Style of the device being edited and the preview's
		// hints.
		function syncCollageStyle( s ) {
			// Collage: the fields of the Style of the device being edited (the
			// device switch; an empty tablet / mobile Style inherits), so a
			// template's page has none of the grid's. The swapping's once it is on.
			// Controls are a slider's: none applies, so the page goes (its menu item below).
			var collageStyle = '';
			field( 'collage_layout' ).find( '.wp-swiper-devices__input' ).each( function () {
				var device = $( this ).data( 'device' );
				collageStyle = $( this ).val() || collageStyle;
				return device !== ( shared.currentDevice || 'desktop' );
			} );
			s.collageUses = function ( names ) {
				return s.collage && names.indexOf( collageStyle ) !== -1;
			};
			// Which photo is in which place: every style (its own per device).
			field( 'collage_order' ).toggle( s.collage );
			// Lines between the photos resize them: Random mosaic and the templates.
			$( '.wp-swiper-preview__hint[data-effect="mosaic"]' ).prop( 'hidden', ! s.collageUses( [ 'random' ].concat( TEMPLATES ) ) );
			// Scattered: the photos' outer edges.
			$( '.wp-swiper-preview__hint[data-effect="scatter"]' ).prop( 'hidden', ! s.collageUses( [ 'scatter' ] ) );
			// Freeform: photos moved and resized by hand.
			$( '.wp-swiper-preview__hint[data-effect="freeform"]' ).prop( 'hidden', ! s.collageUses( [ 'freeform' ] ) );
			// Overlap: the same, over one another, on layers; no Gap (the photos lie over one another).
			$( '.wp-swiper-preview__hint[data-effect="overlap"]' ).prop( 'hidden', ! s.collageUses( [ 'overlap' ] ) );
			if ( s.collageUses( [ 'overlap' ] ) ) {
				field( 'collage_gap' ).hide();
			}
			// The preview says its photos swap by dragging.
			// Not Overlap's: a photo dropped on another one lies over it there.
			$( '.wp-swiper-preview__hint[data-effect="collage"]' ).prop( 'hidden', ! s.collage || s.collageUses( [ 'overlap' ] ) );
			// The collage's Height: not for the styles as tall as their photos make them.
			field( 'height' ).toggle( ! s.collage || ! s.collageUses( [ 'justified', 'masonry' ] ) );
		}

		// Image proportions (Slide) and the collage's counts and rotation.
		function syncRatios( s ) {
			// Image proportions (Slide effect, data-effects): a horizontal row of slides
			// of one width, not as a background (WP_Swiper_Settings::slide_ratios()).
			// Their custom numbers and Distribution once a device has them.
			var canRatio = s.slide && ! s.vertical && ! s.background && ! s.autoWidth && ! s.expand;
			var ratioOn = ( canRatio ? slideRatios() : [] ).filter( function ( value ) {
				return value !== 'off';
			} );
			if ( ! canRatio ) {
				field( 'slide_ratio' ).hide();
			}
			field( 'slide_ratio_custom' ).toggle( ratioOn.indexOf( 'custom' ) !== -1 );
			field( 'slide_distribution' ).toggle( ratioOn.length > 0 );
			// Its places always crop their photos (Cover): no Image fit; nor in Lanes
			// and Drift.
			field( 'image_fit' ).toggle( ! s.collage && ! s.lanes && ! s.drift );
			field( 'collage_count' ).toggle( s.collageUses( [ 'grid', 'justified', 'masonry', 'random', 'scatter', 'freeform', 'overlap' ] ) );
			field( 'collage_columns' ).toggle( s.collageUses( [ 'grid', 'masonry' ] ) );
			field( 'collage_row_height' ).toggle( s.collageUses( [ 'justified' ] ) );
			field( 'collage_row_exact' ).toggle( s.collageUses( [ 'justified' ] ) );
			// Rotation: the Styles laid out in the Height (collage.js orient());
			// Fill or Fit once this device's angle (its own or inherited) is not
			// 0, not for Scattered and Freeform (always as large as fits).
			s.turnable = s.collageUses( [ 'grid', 'random', 'scatter', 'freeform', 'overlap' ].concat( TEMPLATES ) );
			var turnFits = s.collageUses( [ 'grid', 'random' ].concat( TEMPLATES ) );
			var collageAngle = '';
			field( 'collage_rotate' ).find( '.wp-swiper-devices__input' ).each( function () {
				collageAngle = $( this ).val() !== '' ? $( this ).val() : collageAngle;
				return $( this ).data( 'device' ) !== ( shared.currentDevice || 'desktop' );
			} );
			field( 'collage_rotate' ).toggle( s.turnable );
			field( 'collage_rotate_fit' ).toggle( turnFits && Number( collageAngle ) !== 0 );
		}

		// Collage: Content in a place, Photo swapping; Controls not used
		// there.
		function syncCollageContent( s ) {
			// Content in a place: not Justified rows or Masonry, not a background
			// (render.php collage_content()); its settings while it is on.
			var contentable = s.collageUses( [ 'grid', 'random', 'scatter', 'freeform', 'overlap' ].concat( TEMPLATES ) ) && ! $( '#wp-swiper-background' ).is( ':checked' );
			var contentOn = contentable && $( '#wp-swiper-collage_content' ).is( ':checked' );
			$( '.wp-swiper-block[data-block="collage_content"]' ).toggle( contentable );
			field( 'collage_content' ).toggle( contentable );
			[ 'collage_content_place', 'collage_content_image', 'collage_content_image_size', 'collage_content_text', 'collage_content_font_size', 'collage_content_padding', 'collage_content_valign', 'collage_content_bg' ].forEach( function ( name ) {
				field( name ).toggle( contentOn );
			} );
			// Turn with the collage: while the collage is turned on some device.
			var turnedSomewhere = false;
			field( 'collage_rotate' ).find( '.wp-swiper-devices__input' ).each( function () {
				turnedSomewhere = turnedSomewhere || ( $( this ).val() !== '' && Number( $( this ).val() ) !== 0 );
			} );
			field( 'collage_content_turn' ).toggle( contentOn && s.turnable && turnedSomewhere );
			// The preview says the content is dragged as a photo is.
			$( '.wp-swiper-preview__hint[data-effect="collage-content"]' ).prop( 'hidden', ! contentOn );
			var swapping = s.collage && $( '#wp-swiper-collage_swap' ).is( ':checked' );
			[ 'collage_swap_delay', 'collage_swap_speed', 'collage_pause' ].forEach( function ( name ) {
				field( name ).toggle( swapping );
			} );
			// A class of its own, over the toggles above (which keep their say for the
			// other effects): of the Controls page a Collage uses Photo swapping only,
			// Lanes and Drift none of it (they move on their own, their Pause on
			// hover and Slow down on hover are theirs).
			var $controlFields = $( '#wp-swiper-page-controls .wp-swiper-field' ).removeClass( 'is-not-applicable' );
			if ( s.collage || s.lanes || s.drift ) {
				$controlFields.not( '[data-effects~="' + s.effect + '"]' ).addClass( 'is-not-applicable' );
			}
		}

		// Art and Text mask: their own fields only. Last, over the toggles
		// above.
		function syncArt( s ) {
			// Art: the preview says its photos swap by dragging.
			$( '.wp-swiper-preview__hint[data-effect="art"]' ).prop( 'hidden', s.effect !== 'art' && ! ( s.effect === 'text-mask' && $( '#wp-swiper-text_mask_photos' ).val() === 'each' ) );
			// Grid shapes: its shapes are drawn there (preview-art.js).
			$( '.wp-swiper-preview__hint[data-effect="art-cells"]' ).prop( 'hidden', s.effect !== 'art' || $( '#wp-swiper-art_style' ).val() !== 'grid-shapes' );
			// Art (class-wp-swiper-art.php): its own fields only, those of its Style
			// (data-styles); of the rest the Effect, the slider's class and id, the
			// lightbox's (images only, no strip), and the Caption and Description
			// pages (all as the toggles above left them; vertical captions
			// excepted). Last, over the toggles above: none of the others applies to it.
			var ART_SHARED = [ 'effect', 'css_class', 'css_id', 'custom_css', 'lightbox', 'lightbox_border_rounded', 'lightbox_radius', 'description_lightbox', 'description_lightbox_place', 'description_lightbox_width', 'description_lightbox_max' ];
			// Text mask is drawn by Art too, as its Style "text" (WP_Swiper_Art::style_of()):
			// the same here, its own fields (data-effects) and no captions (its
			// letters would cut them up), the descriptions kept.
			s.textMask = s.effect === 'text-mask';
			if ( s.effect === 'art' || s.textMask ) {
				var artStyle = s.textMask ? 'text' : $( '#wp-swiper-art_style' ).val();
				var textSections = s.textMask ? 'fieldset[data-section="description"]' : 'fieldset[data-section="caption"], fieldset[data-section="description"]';
				$( '.wp-swiper-field' ).each( function () {
					var $field = $( this );
					if ( String( $field.data( 'effects' ) || '' ).split( ' ' ).indexOf( s.effect ) === -1 ) {
						var name = $field.data( 'field' );
						var text = $field.closest( textSections ).length > 0;
						if ( ( ! text || name === 'caption_orientation' ) && ART_SHARED.indexOf( name ) === -1 ) {
							$field.addClass( 'is-art-hidden' ).hide();
						}
						return;
					}
					// Not of this Style: hidden. The others stay as the toggles above
					// left them (data-effects showed them; Image shadow's own fields,
					// for one, only while it is on).
					var styles = $field.data( 'styles' );
					if ( styles && String( styles ).split( ' ' ).indexOf( artStyle ) === -1 ) {
						$field.hide();
					}
				} );
				syncArtLook( s );
				syncArtContent( s );
				syncArtChange( s );
				syncArtUnits( s );
			}
		}

		// Art: corners, Text mask's strips and letters, Image border.
		function syncArtLook( s ) {
			// Rounded corners: the radius only while it is on (as a slider's).
			if ( ! $( '#wp-swiper-art_rounded' ).is( ':checked' ) ) {
				field( 'art_radius' ).hide();
			}
			// Text mask's strips too (and which end).
			if ( ! $( '#wp-swiper-text_mask_rounded' ).is( ':checked' ) ) {
				field( 'text_mask_radius' ).hide();
				field( 'text_mask_corners' ).hide();
			}
			// Text mask without strips (Strips off): none of their settings
			// (kept for when they are on).
			var stripsOff = s.textMask && ! $( '#wp-swiper-text_mask_strips_on' ).is( ':checked' );
			if ( stripsOff ) {
				[ 'text_mask_strip_width', 'text_mask_join', 'text_mask_strips', 'text_mask_strip_min', 'text_mask_strip_max', 'text_mask_rounded', 'text_mask_radius', 'text_mask_corners' ].forEach( function ( name ) {
					field( name ).hide();
				} );
			}
			// Letter alignment (with strips or without): across a row (Top,
			// Bottom) or a column (Left, Right).
			var sideways = [ 'right', 'left' ].indexOf( $( '#wp-swiper-text_mask_direction' ).val() ) !== -1;
			field( 'text_mask_align_v' ).toggle( s.textMask && ! sideways );
			field( 'text_mask_align_h' ).toggle( s.textMask && sideways );
			// Image border: its width and color only while it is on (as a slider's).
			if ( ! $( '#wp-swiper-art_border' ).is( ':checked' ) ) {
				field( 'art_border_width' ).hide();
				field( 'art_border_color' ).hide();
			}
		}

		// Art: Content in a window, Photo swapping, Text mask's font and
		// size.
		function syncArtContent( s ) {
			// Content in a window: not as a background (render
			// leaves it out there); its own settings only while it is on.
			if ( s.background ) {
				field( 'art_content' ).hide();
			}
			if ( s.background || ! $( '#wp-swiper-art_content' ).is( ':checked' ) ) {
				[ 'art_content_window', 'art_content_image', 'art_content_image_size', 'art_content_text', 'art_content_font_size', 'art_content_padding', 'art_content_valign', 'art_content_bg' ].forEach( function ( name ) {
					field( name ).hide();
				} );
			}
			// Photo swapping's own settings only while it is on (as the Collage's).
			if ( ! $( '#wp-swiper-art_swap' ).is( ':checked' ) ) {
				[ 'art_swap_target', 'art_swap_delay', 'art_swap_speed', 'art_pause' ].forEach( function ( name ) {
					field( name ).hide();
				} );
			}
			// Text mask: the font's name only with Font "By name".
			if ( s.textMask && $( '#wp-swiper-text_mask_font' ).val() !== 'name' ) {
				field( 'text_mask_font_name' ).hide();
			}
			// Text mask, strips right or left: the word fills the Height, its
			// letters as large as that leaves (art.js textLayout()): no Letter size.
			if ( s.textMask && [ 'right', 'left' ].indexOf( $( '#wp-swiper-text_mask_direction' ).val() ) !== -1 ) {
				field( 'text_mask_size' ).hide();
			}
		}

		// Art: What changes, Appearance, Opening.
		function syncArtChange( s ) {
			// Text mask: What changes only with a photo in each letter (its "One
			// photo through all windows" is Photos' to say: not offered there),
			// and only while photos swap; with one photo, as that choice.
			var eachLetter = s.textMask && $( '#wp-swiper-text_mask_photos' ).val() === 'each';
			var $target = $( '#wp-swiper-art_shape_target' );
			$target.find( 'option[value="one"]' ).prop( { hidden: s.textMask, disabled: s.textMask } );
			if ( s.textMask && ( ! eachLetter || ! $( '#wp-swiper-art_swap' ).is( ':checked' ) ) ) {
				field( 'art_shape_target' ).hide();
			}
			var target = s.textMask ? ( eachLetter ? ( $target.val() === 'one' ? 'any' : $target.val() ) : 'one' ) : $target.val();
			// SVG shape: the order windows show a new photo in, only where they all
			// change at once.
			if ( [ 'one', 'advance' ].indexOf( target ) === -1 ) {
				field( 'art_shape_appear' ).hide();
			}
			// Opening: its size and content (image and text, either or both) only
			// while it is on (as Content in the middle).
			if ( ! $( '#wp-swiper-art_opening' ).is( ':checked' ) ) {
				[ 'art_ring_opening', 'art_opening_image', 'art_opening_image_size', 'art_opening_text', 'art_opening_font_size', 'art_opening_gap' ].forEach( function ( name ) {
					field( name ).hide();
				} );
			}
		}

		// Art: sizes set to Auto on a device.
		function syncArtUnits( s ) {
			// Height "Auto" on a device (its unit, else the larger screen's): its
			// number does not apply there (greyed, kept), as a slider's.
			var artHeightUnit = 'px';
			[ 'desktop', 'tablet', 'mobile' ].forEach( function ( device ) {
				var suffix = device === 'desktop' ? '' : '_' + device;
				artHeightUnit = $( '#wp-swiper-art_height_unit' + suffix ).val() || artHeightUnit;
				$( '#wp-swiper-art_height' + suffix ).prop( 'readOnly', artHeightUnit === 'auto' ).toggleClass( 'is-unused', artHeightUnit === 'auto' );
			} );
			// Text mask, Letter size Auto on a device: its % does not apply there (greyed, kept).
			var sizeUnit = 'auto';
			[ 'desktop', 'tablet', 'mobile' ].forEach( function ( device ) {
				var suffix = device === 'desktop' ? '' : '_' + device;
				sizeUnit = $( '#wp-swiper-text_mask_size_unit' + suffix ).val() || sizeUnit;
				$( '#wp-swiper-text_mask_size' + suffix ).prop( 'readOnly', sizeUnit === 'auto' ).toggleClass( 'is-unused', sizeUnit === 'auto' );
			} );
		}
	};
}( jQuery ) );
