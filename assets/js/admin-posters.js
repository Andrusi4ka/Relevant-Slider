/**
 * WP Swiper slider edit screen: what is chosen from the media library or a
 * file apart from the slides (the Video page's posters, an image setting, an
 * SVG shape's file). A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.posters = function ( shared ) {
		// From the parts before this one (shared).
		var $list = shared.$list;
		var frameOf = shared.frameOf;
		var i18n = shared.i18n;
		var watchFrame = shared.watchFrame;
		// For the other parts.
		shared.syncPosters = syncPosters;
		shared.syncPicker = syncPicker;

		/*
		 * Video slides' posters, chosen on the Video page: one row per video slide
		 * of the Slides box, in its order. A poster is kept in its slide's hidden
		 * input and shown at once as the thumbnail both here and in the slide.
		 */
		var $posters = $( '.wp-swiper-posters__list' );
		var posterFrame;
		var $posterSlide;

		function syncPosters() {
			$posters.empty();
			$list.children( '.wp-swiper-slide' ).each( function ( index ) {
				var $slide = $( this );
				if ( ! $slide.hasClass( 'wp-swiper-slide--video' ) ) {
					return;
				}
				var $img = $slide.find( '.wp-swiper-slide__thumb img' );
				var own = $slide.find( 'input[name="wp_swiper_slides[poster][]"]' ).val() !== '';
				var $row = $( '<li class="wp-swiper-posters__item"></li>' ).data( 'slide', $slide );
				var $thumb = $( '<span class="wp-swiper-posters__thumb"></span>' ).appendTo( $row );

				var frame = frameOf( $slide );
				if ( ! $img.prop( 'hidden' ) && $img.attr( 'src' ) ) {
					$( '<img alt="">' ).attr( 'src', $img.attr( 'src' ) ).appendTo( $thumb );
				} else if ( frame ) {
					$thumb.append( frame );
				} else {
					$thumb.append( '<span class="dashicons dashicons-video-alt3" aria-hidden="true"></span>' );
				}
				$( '<span class="wp-swiper-posters__name"></span>' )
					.append( $( '<strong></strong>' ).text( ( i18n.slideNumber || '%d' ).replace( '%d', index + 1 ) ) )
					.append( $( '<span></span>' ).text( $slide.data( 'title' ) || '' ) )
					.appendTo( $row );
				var $actions = $( '<span class="wp-swiper-posters__actions"></span>' ).appendTo( $row );
				$( '<button type="button" class="button button-small wp-swiper-posters__set"></button>' )
					.text( own ? i18n.posterChange : i18n.posterChoose )
					.appendTo( $actions );
				if ( own ) {
					$( '<button type="button" class="button-link wp-swiper-posters__remove"></button>' ).text( i18n.posterRemove ).appendTo( $actions );
				}
				$posters.append( $row );
			} );
		}

		function setPoster( $slide, id, url ) {
			// Without a poster: the video's own thumbnail again, if it has one.
			url = url || $slide.attr( 'data-default-thumb' ) || '';
			$slide.find( 'input[name="wp_swiper_slides[poster][]"]' ).val( id );
			$slide.find( '.wp-swiper-slide__thumb img' ).attr( 'src', url ).prop( 'hidden', ! url );
			$( '.wp-swiper-preview__update' ).addClass( 'is-stale' );
			syncPosters();
		}

		$posters.on( 'click', '.wp-swiper-posters__set', function () {
			$posterSlide = $( this ).closest( '.wp-swiper-posters__item' ).data( 'slide' );
			if ( ! posterFrame ) {
				posterFrame = wp.media( {
					title: i18n.posterTitle,
					button: { text: i18n.posterButton },
					library: { type: 'image' },
					multiple: false
				} );
				posterFrame.on( 'select', function () {
					var data = posterFrame.state().get( 'selection' ).first().toJSON();
					var sizes = data.sizes || {};
					setPoster( $posterSlide, data.id, ( sizes.medium || sizes.thumbnail || data ).url );
				} );
			}
			posterFrame.open();
		} );

		$posters.on( 'click', '.wp-swiper-posters__remove', function () {
			setPoster( $( this ).closest( '.wp-swiper-posters__item' ).data( 'slide' ), '', '' );
		} );

		// The slides' order changes the numbers.
		$list.on( 'sortupdate', syncPosters );
		syncPosters();
		// The saved video slides' frames (the list above shows them once loaded).
		$list.find( '.wp-swiper-slide__frame' ).each( function () {
			watchFrame( this );
		} );

		/*
		 * Image settings (the continuous scroll's separator): the hidden input
		 * keeps the image's ID, its data-url the thumbnail shown; the buttons
		 * pick one from the media library or clear it. "change" on the input
		 * lets syncFields and the preview know.
		 */
		var pickerFrame;
		var $pickerInput;

		function syncPicker( $input ) {
			var url = Number( $input.val() ) > 0 ? $input.attr( 'data-url' ) : '';
			var $picker = $input.siblings( '.wp-swiper-picker' );
			$picker.find( '.wp-swiper-picker__thumb' ).empty().append( url ? $( '<img alt="">' ).attr( 'src', url ) : null );
			$picker.find( '.wp-swiper-picker__choose' ).text( url ? i18n.posterChange : i18n.posterChoose );
			$picker.find( '.wp-swiper-picker__remove' ).prop( 'hidden', ! url );
		}

		$( '#wp-swiper-settings' ).on( 'click', '.wp-swiper-picker__choose', function () {
			$pickerInput = $( this ).closest( '.wp-swiper-field' ).find( 'input[type="hidden"]' );
			if ( ! pickerFrame ) {
				pickerFrame = wp.media( {
					title: i18n.imageTitle,
					button: { text: i18n.imageButton },
					library: { type: 'image' },
					multiple: false
				} );
				pickerFrame.on( 'select', function () {
					var data = pickerFrame.state().get( 'selection' ).first().toJSON();
					var sizes = data.sizes || {};
					$pickerInput.attr( 'data-url', ( sizes.thumbnail || sizes.medium || data ).url ).val( data.id );
					syncPicker( $pickerInput );
					$pickerInput.trigger( 'change' );
				} );
			}
			pickerFrame.open();
		} );

		$( '#wp-swiper-settings' ).on( 'click', '.wp-swiper-picker__remove', function () {
			var $input = $( this ).closest( '.wp-swiper-field' ).find( 'input[type="hidden"]' );
			$input.val( '' );
			syncPicker( $input );
			$input.trigger( 'change' );
		} );

		/*
		 * Art's SVG shape (a field of type svg_shape): the file chosen is read
		 * here, in the browser, and goes into the field as { name, svg }; the
		 * server keeps only its shapes' geometry (WP_Swiper_Svg_Shape) when the
		 * preview updates (at once, below) or the slider is saved. The file is
		 * not uploaded to the media library.
		 */
		var SHAPE_MAX = 1048576;
		function shapeState( $box, text, loaded ) {
			$box.find( '.wp-swiper-shape__summary' ).text( text );
			$box.find( '.wp-swiper-shape__thumb' ).prop( 'hidden', true ).empty();
			$box.find( '.wp-swiper-shape__remove' ).prop( 'hidden', ! loaded );
			$box.find( '.wp-swiper-shape__choose' ).contents().filter( function () {
				return this.nodeType === 3 && $.trim( this.nodeValue ) !== '';
			} ).first().replaceWith( document.createTextNode( ( loaded ? i18n.shapeReplace : i18n.shapeUpload ) + ' ' ) );
		}
		function shapeChanged( $input ) {
			$input.trigger( 'change' );
			$( '.wp-swiper-preview__update' ).trigger( 'click' );
		}
		$( '#wp-swiper-settings' ).on( 'change', '.wp-swiper-shape input[type="file"]', function () {
			var file = this.files && this.files[ 0 ];
			var $box = $( this ).closest( '.wp-swiper-shape' );
			var $input = $box.prevAll( 'input[type="hidden"]' ).first();
			// The same file chosen again is a change too.
			this.value = '';
			if ( ! file ) {
				return;
			}
			if ( file.size > SHAPE_MAX ) {
				$box.find( '.wp-swiper-shape__summary' ).text( i18n.shapeTooBig );
				return;
			}
			var reader = new FileReader();
			reader.onload = function () {
				var text = String( reader.result || '' );
				if ( ! /<svg[\s>]/i.test( text ) ) {
					$box.find( '.wp-swiper-shape__summary' ).text( i18n.shapeNotSvg );
					return;
				}
				$input.val( JSON.stringify( { name: file.name, svg: text } ) );
				shapeState( $box, ( i18n.shapeRead || '%s' ).replace( '%s', file.name ), true );
				shapeChanged( $input );
			};
			reader.readAsText( file );
		} );
		$( '#wp-swiper-settings' ).on( 'click', '.wp-swiper-shape__remove', function () {
			var $box = $( this ).closest( '.wp-swiper-shape' );
			var $input = $box.prevAll( 'input[type="hidden"]' ).first();
			$input.val( '' );
			// Tablet and mobile: back to the larger screen's.
			var device = $box.closest( '.wp-swiper-shape-device' ).data( 'device' );
			shapeState( $box, device && device !== 'desktop' ? i18n.shapeInherit : i18n.shapeNone, false );
			shapeChanged( $input );
		} );
	};
}( jQuery ) );
