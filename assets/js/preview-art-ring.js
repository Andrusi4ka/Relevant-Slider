/**
 * The Art effect in the preview: the Ring's middle circle resized by its edge.
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewArt = window.wpSwiperPreviewArt || {};
	var stopNextClick = kit.stopNextClick;

	/*
	 * Ring: the middle circle's edge (the gap round it) is a handle; dragged
	 * in or out, the circle grows or shrinks and the ring follows (art.js
	 * setCenter()), the ring kept at least MIN_RING thick. On hover and while
	 * dragged a white line marks the edge and the cursor points away from the
	 * middle. On the release the size is kept for the device in view and the
	 * editor stores it (admin.js: an "art-center" message). Caught before a
	 * photo's drag (capture), so the edge is never taken for a photo.
	 */
	var MIN_CENTER = 20; // % of the whole.
	var MAX_CENTER = 75;
	var MIN_RING = 20; // px.
	var resize = null;

	// How far a point is from the middle: round a circle; along the axes for
	// a square (Grid + square), whose edge is at the same distance all along.
	function reach( ring, dx, dy ) {
		return ring.square ? Math.max( Math.abs( dx ), Math.abs( dy ) ) : Math.hypot( dx, dy );
	}

	// The Ring (the grids too) under the pointer and how far from its middle, if at its edge.
	function edgeAt( e ) {
		var node = document.elementFromPoint( e.clientX, e.clientY );
		var block = node && node.closest( '.wp-swiper-art--ring, .wp-swiper-art--grid-circle, .wp-swiper-art--grid-square' );
		var api = block && block.wpSwiperArt;
		var ring = block && block.wpSwiperArtRing;
		if ( ! api || ! api.setCenter || ! ring ) {
			return null;
		}
		var stage = block.querySelector( '.wp-swiper-art__stage' );
		var rect = stage.getBoundingClientRect();
		var dx = e.clientX - rect.left - ring.cx;
		var dy = e.clientY - rect.top - ring.cy;
		var distance = reach( ring, dx, dy );
		var edge = ring.middle + ring.gap / 2;
		if ( Math.abs( distance - edge ) > Math.max( 8, ring.gap / 2 + 4 ) ) {
			return null;
		}
		return { block: block, stage: stage, api: api, ring: ring, dx: dx, dy: dy };
	}

	// A resize cursor pointing away from the middle.
	function edgeCursor( dx, dy ) {
		var angle = ( Math.atan2( dy, dx ) * 180 / Math.PI + 360 ) % 180;
		if ( angle < 22.5 || angle >= 157.5 ) {
			return 'ew-resize';
		}
		if ( angle < 67.5 ) {
			return 'nwse-resize';
		}
		return angle < 112.5 ? 'ns-resize' : 'nesw-resize';
	}

	// The white line on the edge (one per Ring), where its edge is now.
	function markEdge( block, on ) {
		var stage = block.querySelector( '.wp-swiper-art__stage' );
		var line = stage.querySelector( ':scope > .wp-swiper-art__edge' );
		if ( ! line ) {
			line = document.createElement( 'div' );
			line.className = 'wp-swiper-art__edge';
			stage.appendChild( line );
		}
		var ring = block.wpSwiperArtRing;
		var radius = ring.middle + ring.gap / 2;
		line.style.left = ( ring.cx - radius ) + 'px';
		line.style.top = ( ring.cy - radius ) + 'px';
		line.style.width = line.style.height = ( radius * 2 ) + 'px';
		line.classList.toggle( 'is-square', !! ring.square );
		line.classList.toggle( 'is-shown', on );
	}

	var hovered = null;
	function hoverEdge( found, e ) {
		var block = found ? found.block : null;
		if ( hovered && hovered !== block ) {
			markEdge( hovered, false );
		}
		hovered = block;
		document.documentElement.classList.toggle( 'wp-swiper-art-edge', !! found );
		if ( found ) {
			document.documentElement.style.setProperty( '--wp-swiper-art-edge-cursor', edgeCursor( found.dx, found.dy ) );
			markEdge( block, true );
		}
	}

	document.addEventListener( 'pointerdown', function ( e ) {
		if ( e.button !== 0 || kit.drag ) {
			return;
		}
		var found = edgeAt( e );
		if ( ! found ) {
			return;
		}
		// Not a photo's drag (preview-art.js above), nor a text selection.
		e.stopImmediatePropagation();
		e.preventDefault();
		resize = found;
		resize.share = null;
		document.documentElement.classList.add( 'wp-swiper-art-resizing' );
	}, true );

	document.addEventListener( 'pointermove', function ( e ) {
		if ( resize ) {
			var rect = resize.stage.getBoundingClientRect();
			var ring = resize.block.wpSwiperArtRing;
			var dx = e.clientX - rect.left - ring.cx;
			var dy = e.clientY - rect.top - ring.cy;
			var max = Math.min( MAX_CENTER, ( ring.outer - ring.gap - MIN_RING ) / ring.outer * 100 );
			var share = ( reach( ring, dx, dy ) - ring.gap / 2 ) / ring.outer * 100;
			share = Math.round( Math.max( MIN_CENTER, Math.min( max, share ) ) * 10 ) / 10;
			if ( share !== resize.share ) {
				resize.share = share;
				resize.api.setCenter( share );
			}
			document.documentElement.style.setProperty( '--wp-swiper-art-edge-cursor', edgeCursor( dx, dy ) );
			markEdge( resize.block, true );
			return;
		}
		if ( ! kit.drag ) {
			hoverEdge( edgeAt( e ), e );
		}
	} );

	document.addEventListener( 'pointerup', function () {
		if ( ! resize ) {
			return;
		}
		var done = resize;
		resize = null;
		document.documentElement.classList.remove( 'wp-swiper-art-resizing' );
		stopNextClick();
		if ( null !== done.share && window.parent && window.parent !== window ) {
			window.parent.postMessage( { wpSwiper: 'art-center', device: done.api.device(), center: done.share }, window.location.origin );
		}
	} );
}() );
