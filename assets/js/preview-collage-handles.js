/**
 * Collage in the preview: the handles and buttons over its photos (a mosaic's
 * lines, Scattered's edges, Freeform's corners and edges, × and Send to the
 * back), drawn again each time the collage is laid out.
 */
( function () {
	'use strict';

	var HANDLE = 12; // The handle's thickness, px (at least the gap).
	// Scattered's button that takes a place out: its size (preview-dev.css) and words.
	var REMOVE_SIZE = 24;
	var REMOVE_LABEL = ( window.wpSwiperPreviewI18n && window.wpSwiperPreviewI18n.removePlace ) || 'Remove this place from the collage';
	// Overlap's button that sends a photo under the others (left of the ×).
	var BACK_LABEL = ( window.wpSwiperPreviewI18n && window.wpSwiperPreviewI18n.sendBack ) || 'Send this photo to the back';

	// Freeform's handles: a photo's corners (CORNER px squares) and edges.
	var CORNER = 16;
	var GRIPS = [
		{ name: 'nw', sides: [ 'left', 'top' ] },
		{ name: 'ne', sides: [ 'right', 'top' ] },
		{ name: 'se', sides: [ 'right', 'bottom' ] },
		{ name: 'sw', sides: [ 'left', 'bottom' ] },
		{ name: 'n', sides: [ 'top' ] },
		{ name: 'e', sides: [ 'right' ] },
		{ name: 's', sides: [ 'bottom' ] },
		{ name: 'w', sides: [ 'left' ] }
	];

	function clear( grid, selector ) {
		[].forEach.call( grid.querySelectorAll( selector ), function ( node ) {
			node.parentNode.removeChild( node );
		} );
	}

	// `node` at this place of the grid, px.
	function put( node, left, top, width, height ) {
		node.style.left = left + 'px';
		node.style.top = top + 'px';
		node.style.width = width + 'px';
		node.style.height = height + 'px';
	}

	// Random mosaic and the templates: a handle on each cut's line.
	function drawLines( grid, api ) {
		api.mosaic.lines().forEach( function ( line ) {
			var thick = Math.max( HANDLE, line.gap );
			var at = line.at + line.gap / 2 - thick / 2;
			var handle = document.createElement( 'div' );
			handle.className = 'wp-swiper-collage__line wp-swiper-collage__line--' + ( line.vertical ? 'vertical' : 'horizontal' );
			if ( line.vertical ) {
				put( handle, at, line.top, thick, line.height );
			} else {
				put( handle, line.left, at, line.width, thick );
			}
			handle.wpLine = line;
			handle.wpApi = api;
			grid.appendChild( handle );
		} );
	}

	// A button over a photo (`name`: remove, back), its left edge at `left`.
	function photoButton( api, place, name, label, left ) {
		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'wp-swiper-collage__' + name;
		button.title = label;
		button.setAttribute( 'aria-label', label );
		button.style.left = left + 'px';
		button.style.top = ( place.top + 6 ) + 'px';
		button.wpIndex = place.index;
		button.wpApi = api;
		return button;
	}

	// Overlap: what belongs to a photo, on its layer.
	function layerOf( node, place, layered ) {
		if ( layered && typeof place.z === 'number' ) {
			node.style.zIndex = String( place.z + 1 );
		}
	}

	// Freeform's and Overlap's buttons over a photo.
	function drawFreeButtons( grid, api, place, layered ) {
		var right = place.left + place.width - CORNER - 6;
		var removable = api.free.removable( place.index ) && place.width >= REMOVE_SIZE + CORNER + 12;
		if ( removable ) {
			var button = photoButton( api, place, 'remove', REMOVE_LABEL, right - REMOVE_SIZE );
			button.wpFree = true;
			layerOf( button, place, layered );
			grid.appendChild( button );
		}
		// The lowest photo is at the back already.
		if ( ! layered || ! place.z || place.width < 2 * REMOVE_SIZE + CORNER + 16 ) {
			return;
		}
		var back = photoButton( api, place, 'back', BACK_LABEL, right - ( removable ? 2 * REMOVE_SIZE + 4 : REMOVE_SIZE ) );
		layerOf( back, place, layered );
		grid.appendChild( back );
	}

	// Freeform's and Overlap's corners and edges of a photo.
	function drawGrips( grid, place, layered ) {
		GRIPS.forEach( function ( grip ) {
			var corner = grip.sides.length === 2;
			var node = document.createElement( 'div' );
			node.className = 'wp-swiper-collage__grip wp-swiper-collage__grip--' + grip.name + ( corner ? ' wp-swiper-collage__grip--corner' : '' );
			var size = corner ? CORNER : HANDLE;
			var has = function ( side ) {
				return grip.sides.indexOf( side ) !== -1;
			};
			// Inside the photo: not over its neighbour a gap away.
			var left = has( 'left' ) ? place.left : ( has( 'right' ) ? place.left + place.width - size : place.left + CORNER );
			var top = has( 'top' ) ? place.top : ( has( 'bottom' ) ? place.top + place.height - size : place.top + CORNER );
			var width = has( 'left' ) || has( 'right' ) ? size : Math.max( 0, place.width - 2 * CORNER );
			var height = has( 'top' ) || has( 'bottom' ) ? size : Math.max( 0, place.height - 2 * CORNER );
			put( node, left, top, width, height );
			node.wpIndex = place.index;
			node.wpSides = grip.sides;
			node.wpName = grip.name;
			layerOf( node, place, layered );
			grid.appendChild( node );
		} );
	}

	/*
	 * Freeform: each photo's corners and edges resize it (preview-collage-free.js),
	 * and a button by its top right corner (left of that corner's handle) takes
	 * its place out. Overlap: the same, and left of the × a button that
	 * sends the photo under the others (not the lowest one's); all of them
	 * on its layer (collage.js place()), so a photo over it covers them too.
	 */
	function drawFree( grid, api ) {
		var layered = api.free.layered();
		var places = api.free.places();
		places.forEach( function ( place ) {
			drawFreeButtons( grid, api, place, layered );
		} );
		places.forEach( function ( place ) {
			drawGrips( grid, place, layered );
		} );
		// Overlap: the buttons on the same layer as the handles, so after
		// them, over them (Freeform's × is over them by its z-index).
		if ( layered ) {
			[].forEach.call( grid.querySelectorAll( ':scope > .wp-swiper-collage__remove, :scope > .wp-swiper-collage__back' ), function ( button ) {
				grid.appendChild( button );
			} );
		}
	}

	// Scattered: each photo's two outer edges (preview-collage-resize.js), and a
	// button in its corner that takes its place out (not the middle one's).
	function drawScatter( grid, api ) {
		api.scatter.places().forEach( function ( place ) {
			if ( api.scatter.removable( place.index ) ) {
				grid.appendChild( photoButton( api, place, 'remove', REMOVE_LABEL, place.left + place.width - REMOVE_SIZE - 6 ) );
			}
		} );
		api.scatter.places().forEach( function ( place ) {
			place.edges.forEach( function ( side ) {
				var vertical = side === 'left' || side === 'right';
				var handle = document.createElement( 'div' );
				handle.className = 'wp-swiper-collage__line wp-swiper-collage__edge wp-swiper-collage__line--' + ( vertical ? 'vertical' : 'horizontal' );
				if ( vertical ) {
					put( handle, place.left + ( side === 'right' ? place.width : 0 ) - HANDLE / 2, place.top, HANDLE, place.height );
				} else {
					put( handle, place.left, place.top + ( side === 'bottom' ? place.height : 0 ) - HANDLE / 2, place.width, HANDLE );
				}
				handle.wpEdge = { index: place.index, side: side, place: place };
				handle.wpApi = api;
				grid.appendChild( handle );
			} );
		} );
	}

	function drawHandles( block, api ) {
		var grid = block.querySelector( '.wp-swiper-collage__grid' );
		clear( grid, ':scope > .wp-swiper-collage__line' );
		drawLines( grid, api );
		clear( grid, ':scope > .wp-swiper-collage__remove, :scope > .wp-swiper-collage__back, :scope > .wp-swiper-collage__grip' );
		if ( api.free && api.free.active() ) {
			drawFree( grid, api );
		}
		if ( api.scatter && api.scatter.active() ) {
			drawScatter( grid, api );
		}
	}

	function setup() {
		[].forEach.call( document.querySelectorAll( '.wp-swiper-collage' ), function ( block ) {
			var api = block.wpSwiperCollage;
			if ( ! api || ! api.mosaic || block.wpSwiperHandles ) {
				return;
			}
			block.wpSwiperHandles = true;
			api.onPlace( function () {
				drawHandles( block, api );
			} );
			drawHandles( block, api );
		} );
	}

	// The collages are set up by frontend.js (with collage.js) once the page is there.
	if ( document.readyState === 'complete' ) {
		setup();
	} else {
		window.addEventListener( 'load', setup );
	}
	document.addEventListener( 'DOMContentLoaded', function () {
		setTimeout( setup );
	} );
}() );
