/**
 * WP Swiper: a Collage whose captions have a solid, opaque background (only
 * then on the page, after collage.js; render: enqueue_caption_cut()). The
 * photo ends under the caption's near edge instead of going on behind it: in
 * a place tilted by Custom CSS the browser smooths the slanting edges of the
 * photo and of the caption over it apart, and the photo showed through as a
 * thin line between the caption and the border. The caption's size is known
 * only here (its lines); the cut itself is in collage.css.
 */
( function () {
	'use strict';

	var collage = window.wpSwiperCollage;
	if ( typeof collage !== 'function' ) {
		return;
	}

	// The photo goes on this far under the caption: no gap between the two.
	var OVERLAP = 2;

	/**
	 * What to cut off the photo behind a caption, as CSS's inset(): the band
	 * at the bottom, or at the left (a vertical caption); '' for one that
	 * does not cover the photo to its edges (Rotation: in the middle), or
	 * that the photo shows through.
	 */
	function cutOf( caption, media ) {
		// An opaque color computes to rgb(), any other to rgba().
		if ( getComputedStyle( caption ).backgroundColor.indexOf( 'rgb(' ) !== 0 || caption.offsetLeft > 0 ) {
			return '';
		}
		var bottom = caption.offsetTop + caption.offsetHeight >= media.clientHeight - 1;
		if ( bottom && caption.offsetTop > 0 && caption.offsetWidth >= media.clientWidth - 1 ) {
			return 'inset(0 0 ' + Math.max( 0, caption.offsetHeight - OVERLAP ) + 'px 0)';
		}
		if ( bottom && caption.offsetTop <= 0 && caption.offsetWidth < media.clientWidth ) {
			return 'inset(0 0 0 ' + Math.max( 0, caption.offsetWidth - OVERLAP ) + 'px)';
		}
		return '';
	}

	function cut( caption ) {
		var media = caption.parentNode;
		if ( ! media ) {
			return;
		}
		var value = cutOf( caption, media );
		if ( value ) {
			media.style.setProperty( '--wp-swiper-caption-cut', value );
		} else {
			media.style.removeProperty( '--wp-swiper-caption-cut' );
		}
	}

	// A collage's captions, those of photos swapped in or laid out anew too.
	function watch( el ) {
		var grid = el.querySelector( '.wp-swiper-collage__grid' );
		if ( ! grid || ! el.parentNode.classList.contains( 'wp-swiper--caption-solid' ) || ! window.ResizeObserver ) {
			return;
		}
		// The caption's own size and its photo's: its place, text or font changed.
		var sizes = new ResizeObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				var caption = entry.target.classList.contains( 'wp-swiper__caption' ) ? entry.target : entry.target.querySelector( '.wp-swiper__caption' );
				if ( caption ) {
					cut( caption );
				}
			} );
		} );
		var observe = function () {
			sizes.disconnect();
			[].forEach.call( grid.querySelectorAll( '.wp-swiper__caption' ), function ( caption ) {
				cut( caption );
				sizes.observe( caption );
				sizes.observe( caption.parentNode );
			} );
		};
		new MutationObserver( observe ).observe( grid, { childList: true, subtree: true } );
		observe();
	}

	window.wpSwiperCollage = function ( el, config ) {
		var api = collage( el, config );
		watch( el );
		return api;
	};
	// Laid out already (these files came later, say added by a page builder).
	[].forEach.call( document.querySelectorAll( '[data-wp-swiper-collage]' ), function ( el ) {
		if ( el.wpSwiperCollage ) {
			watch( el );
		}
	} );
}() );
