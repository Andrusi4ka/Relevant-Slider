/**
 * Collage in the preview: Random mosaic's and the templates' lines and
 * Scattered's edges dragged.
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewCollage = window.wpSwiperPreviewCollage || {};
	var gridPoint = kit.gridPoint;
	var MIN_PART = kit.MIN_PART;

	/*
	 * Random mosaic and the templates: each cut's line between its two parts
	 * is a handle; dragged
	 * along, the photos on either side grow and shrink (collage.js collage()
	 * mosaic.setShare()), each part at least MIN_PART of the cut's size. On the
	 * release the mosaic as it is now is kept for the device in view and the
	 * editor stores it (admin.js: a message with the cuts).
	 */
	var MIN_SHARE = 0.08;

	var resize = null;

	document.addEventListener( 'pointerdown', function ( e ) {
		var handle = e.button === 0 && e.target.closest( '.wp-swiper-collage__line' );
		// Scattered's edges: their own handlers (below).
		if ( ! handle || ! handle.wpLine ) {
			return;
		}
		e.preventDefault();
		var line = handle.wpLine;
		resize = {
			api: handle.wpApi,
			grid: handle.parentNode,
			node: line.node,
			line: line,
			device: handle.wpApi.places().device
		};
		resize.api.hold( true );
		handle.classList.add( 'is-active' );
		document.documentElement.classList.add( 'wp-swiper-collage-resizing', 'wp-swiper-collage-resizing--' + ( line.vertical ? 'vertical' : 'horizontal' ) );
	} );

	document.addEventListener( 'pointermove', function ( e ) {
		if ( ! resize ) {
			return;
		}
		var line = resize.line;
		var point = gridPoint( resize.grid, e.clientX, e.clientY );
		var size = ( line.vertical ? line.width : line.height ) - line.gap;
		if ( size <= 0 ) {
			return;
		}
		var pointer = line.vertical ? point.x - line.left : point.y - line.top;
		var min = Math.min( 0.45, Math.max( MIN_SHARE, MIN_PART / size ) );
		var share = Math.max( min, Math.min( 1 - min, ( pointer - line.gap / 2 ) / size ) );
		resize.api.mosaic.setShare( resize.node, share );
	} );

	document.addEventListener( 'pointerup', function () {
		if ( ! resize ) {
			return;
		}
		var api = resize.api;
		var device = resize.device;
		resize = null;
		document.documentElement.classList.remove( 'wp-swiper-collage-resizing', 'wp-swiper-collage-resizing--vertical', 'wp-swiper-collage-resizing--horizontal' );
		api.hold( false );
		// Kept as it is now: rebuilt (another order, a resize) it stays.
		var text = api.mosaic.serialize();
		api.mosaic.set( text );
		if ( text && window.parent && window.parent !== window ) {
			// A template's sizes are kept apart from Random mosaic's (collage_cuts).
			window.parent.postMessage( { wpSwiper: 'collage-mosaic', device: device, mosaic: text, template: api.mosaic.template() }, window.location.origin );
		}
	} );

	/*
	 * Scattered: a photo's outer edge is a handle; dragged, the photo grows or
	 * shrinks on that side (its other edges stay), at least MIN_PART, and the
	 * photos beyond it move along, a gap away as always (collage.js
	 * collage() scatter.resize()). Meanwhile the collage stays at its scale
	 * and spot (it may run over the block's edges); on the release it is
	 * fitted to the block again, kept for the device in view and the editor
	 * stores it (admin.js: a message with the layout).
	 */
	var edge = null;

	document.addEventListener( 'pointerdown', function ( e ) {
		var handle = e.button === 0 && e.target.closest( '.wp-swiper-collage__edge' );
		if ( ! handle || ! handle.wpEdge ) {
			return;
		}
		e.preventDefault();
		var vertical = handle.wpEdge.side === 'left' || handle.wpEdge.side === 'right';
		edge = {
			api: handle.wpApi,
			grid: handle.parentNode,
			index: handle.wpEdge.index,
			side: handle.wpEdge.side,
			place: handle.wpEdge.place,
			device: handle.wpApi.places().device
		};
		edge.api.hold( true );
		edge.api.scatter.freeze( true );
		handle.classList.add( 'is-active' );
		document.documentElement.classList.add( 'wp-swiper-collage-resizing', 'wp-swiper-collage-resizing--' + ( vertical ? 'vertical' : 'horizontal' ) );
	} );

	document.addEventListener( 'pointermove', function ( e ) {
		if ( ! edge ) {
			return;
		}
		var point = gridPoint( edge.grid, e.clientX, e.clientY );
		var x = point.x;
		var y = point.y;
		var p = edge.place;
		var width = p.width;
		var height = p.height;
		if ( edge.side === 'right' ) {
			width = x - p.left;
		} else if ( edge.side === 'left' ) {
			width = p.left + p.width - x;
		} else if ( edge.side === 'bottom' ) {
			height = y - p.top;
		} else {
			height = p.top + p.height - y;
		}
		edge.api.scatter.resize( edge.index, Math.max( MIN_PART, width ), Math.max( MIN_PART, height ) );
	} );

	function endEdge() {
		if ( ! edge ) {
			return;
		}
		var api = edge.api;
		var device = edge.device;
		edge = null;
		document.documentElement.classList.remove( 'wp-swiper-collage-resizing', 'wp-swiper-collage-resizing--vertical', 'wp-swiper-collage-resizing--horizontal' );
		api.hold( false );
		// Kept as it is now (fitted to the block again): rebuilt (another order, a resize) it stays.
		var text = api.scatter.serialize();
		api.scatter.set( text );
		if ( text && window.parent && window.parent !== window ) {
			window.parent.postMessage( { wpSwiper: 'collage-scatter', device: device, layout: text }, window.location.origin );
		}
	}
	document.addEventListener( 'pointerup', endEdge );
	document.addEventListener( 'pointercancel', endEdge );
}() );
