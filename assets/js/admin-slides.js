/**
 * WP Swiper slider edit screen: the slides (added from the media library or
 * a video link, removed, reordered, cloned). A part of admin.js, run by it
 * (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.slides = function ( shared ) {
		// From the parts before this one (shared).
		var $empty = shared.$empty;
		var $hint = shared.$hint;
		var $list = shared.$list;
		var i18n = shared.i18n;
		var template = shared.template;
		// For the other parts.
		shared.watchFrame = watchFrame;
		shared.frameOf = frameOf;
		shared.mediaRow = mediaRow;

		/*
		 * A video's own frame where it has no poster (render_slide_item(),
		 * slide_frame()): shown once it has a picture; the icon stays if the
		 * video cannot load.
		 */
		function watchFrame( video ) {
			function loaded() {
				video.classList.add( 'is-loaded' );
				// A slide's own: the Video page's list with it too.
				if ( $list.get( 0 ).contains( video ) ) {
					shared.syncPosters();
				}
			}
			if ( video.readyState >= 2 ) {
				loaded();
			} else {
				video.addEventListener( 'loadeddata', loaded, { once: true } );
			}
		}

		function newFrame( url ) {
			var video = document.createElement( 'video' );
			video.className = 'wp-swiper-slide__frame';
			video.muted = true;
			video.playsInline = true;
			video.preload = 'metadata';
			video.tabIndex = -1;
			video.setAttribute( 'aria-hidden', 'true' );
			video.src = url;
			watchFrame( video );
			return video;
		}

		// A slide's frame, once loaded, as a copy for another place (the Video
		// page's list, the slide's window); else null.
		function frameOf( $slide ) {
			var video = $slide.find( '.wp-swiper-slide__frame.is-loaded' ).get( 0 );
			return video ? newFrame( video.getAttribute( 'src' ) ) : null;
		}

		// After slides are added or removed.
		function toggleEmpty() {
			var hasSlides = $list.children().length > 0;
			$empty.prop( 'hidden', hasSlides );
			shared.syncCaptions();
			$hint.prop( 'hidden', ! hasSlides );
			// The Video page, the lightbox lock (links) and what else follows the slides.
			shared.syncFields();
			// The preview no longer shows these slides.
			$( '.wp-swiper-preview__update' ).addClass( 'is-stale' );
			// Nor the Video page its list of posters.
			shared.syncPosters();
			// The preview's Developer mode (none without slides).
			$list.trigger( 'wpswiperslides' );
		}

		function escapeAttr( value ) {
			return String( value ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' );
		}

		// A new slide's row from the template.
		function slideRow( id, thumb, title, embed, badge, full ) {
			return template
				.replace( /\{\{id\}\}/g, escapeAttr( id ) )
				.replace( /\{\{thumb\}\}/g, escapeAttr( thumb ) )
				.replace( /\{\{full\}\}/g, escapeAttr( full || '' ) )
				.replace( /\{\{title\}\}/g, escapeAttr( title ) )
				.replace( /\{\{embed\}\}/g, escapeAttr( embed ) )
				.replace( /\{\{badge\}\}/g, escapeAttr( badge ) );
		}

		/**
		 * A YouTube or Vimeo link as its provider and id (as
		 * WP_Swiper_Settings::parse_embed() reads it), or null.
		 */
		function parseEmbed( url ) {
			var match = /^https?:\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtube-nocookie\.com\/embed\/|youtu\.be\/)([\w-]{11})/i.exec( url );
			if ( match ) {
				return { provider: 'youtube', id: match[ 1 ] };
			}
			match = /^https?:\/\/(?:www\.)?(?:player\.)?vimeo\.com\/(?:.*?\/)?(\d{6,})/i.exec( url );
			return match ? { provider: 'vimeo', id: match[ 1 ] } : null;
		}

		// Slides: a YouTube / Vimeo video from its link. Its thumbnail: YouTube's
		// at once; Vimeo's once the slider is saved (it comes from Vimeo).
		var $embedUrl = $( '#wp-swiper-embed-url' );
		var $embedError = $( '.wp-swiper-embed-error' );

		function addEmbed() {
			var url = $.trim( $embedUrl.val() );
			var embed = parseEmbed( url );

			$embedError.prop( 'hidden', !! embed || url === '' );
			if ( ! embed ) {
				return;
			}
			// YouTube's 16:9 thumbnail (its larger ones have black bands in the picture).
			var thumb = embed.provider === 'youtube' ? 'https://i.ytimg.com/vi/' + embed.id + '/mqdefault.jpg' : '';
			var $item = $( slideRow( 0, thumb, url, url, embed.provider === 'youtube' ? 'YouTube' : 'Vimeo' ) ).appendTo( $list );

			$item.addClass( 'wp-swiper-slide--video wp-swiper-slide--embed' ).attr( 'data-default-thumb', thumb );
			if ( ! thumb ) {
				$item.find( '.wp-swiper-slide__thumb img' ).prop( 'hidden', true );
			}
			$embedUrl.val( '' );
			toggleEmpty();
		}

		$( '#wp-swiper-embed-add' ).on( 'click', addEmbed );
		$embedUrl.on( 'keydown', function ( e ) {
			// Enter adds it (not the form's submit).
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				addEmbed();
			}
		} ).on( 'input', function () {
			$embedError.prop( 'hidden', true );
		} );

		// A new slide's row for a media library image or video (its JSON).
		function mediaRow( data ) {
			var video = data.type === 'video';
			var sizes = data.sizes || {};
			// A video has no picture of its own until a poster is chosen.
			var thumb = video ? '' : ( sizes.medium || sizes.thumbnail || data ).url;
			// The larger image for the Image position window.
			var full = video ? '' : ( sizes.large || data ).url;
			var $item = $( slideRow( data.id, thumb, data.title || data.filename || '', '', i18n.videoBadge, full ) );
			// Without a poster a video has no thumbnail to go back to.
			$item.attr( 'data-default-thumb', '' );
			if ( video ) {
				$item.addClass( 'wp-swiper-slide--video' ).find( '.wp-swiper-slide__thumb img' ).prop( 'hidden', true );
				// Its own frame until a poster is chosen.
				if ( data.url ) {
					$item.find( '.wp-swiper-slide__thumb img' ).after( newFrame( data.url + '#t=1' ) );
				}
			}
			return $item;
		}

		// Slides: add from media library.
		$( '#wp-swiper-add' ).on( 'click', function ( e ) {
			e.preventDefault();

			if ( ! shared.frame ) {
				shared.frame = wp.media( {
					title: i18n.frameTitle,
					button: { text: i18n.frameButton },
					library: { type: [ 'image', 'video' ] },
					multiple: 'add'
				} );

				shared.frame.on( 'select', function () {
					shared.frame.state().get( 'selection' ).each( function ( attachment ) {
						mediaRow( attachment.toJSON() ).appendTo( $list );
					} );

					// Start with an empty selection next time.
					shared.frame.state().get( 'selection' ).reset();
					toggleEmpty();
				} );
			}

			shared.frame.open();
		} );

		// Slides: remove and reorder.
		$list.on( 'click', '.wp-swiper-slide__remove', function () {
			$( this ).closest( '.wp-swiper-slide' ).remove();
			toggleEmpty();
		} );

		// Slides: clone. The copy (media, caption, description, fonts, colors,
		// link, position, poster) right after it, the others one place on.
		$list.on( 'click', '.wp-swiper-slide__clone', function () {
			var $slide = $( this ).closest( '.wp-swiper-slide' );
			var $copy = $slide.clone();
			// Values as they are now (a clone keeps a textarea's first one only).
			var fields = $slide.find( 'input, textarea' );
			$copy.find( 'input, textarea' ).each( function ( i ) {
				this.value = fields[ i ].value;
			} );
			// Its frame loads again in the copy.
			$copy.find( '.wp-swiper-slide__frame' ).removeClass( 'is-loaded' ).each( function () {
				watchFrame( this );
			} );
			$slide.after( $copy );
			toggleEmpty();
			$copy.find( '.wp-swiper-slide__clone' ).trigger( 'focus' );
		} );

		$list.sortable( {
			items: '> .wp-swiper-slide',
			placeholder: 'wp-swiper-slide wp-swiper-slide--placeholder',
			cancel: 'input, button, label',
			tolerance: 'pointer',
			forcePlaceholderSize: true
		} );
	};
}( jQuery ) );
