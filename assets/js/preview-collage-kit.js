/**
 * Collage in the preview (WP_Swiper_Preview, its frame only): what the files
 * of it share (window.wpSwiperPreviewCollage): a pointer in the grid, the
 * photo a place shows, the copies shown while one is dragged, and what is
 * sent to the editor (admin-preview.js keeps it).
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewCollage = window.wpSwiperPreviewCollage || {};
	// For the files after it.
	kit.stopNextClick = stopNextClick;
	kit.gridPoint = gridPoint;
	kit.gridDelta = gridDelta;
	kit.itemOf = itemOf;
	kit.show = show;
	kit.unshow = unshow;
	kit.makeGhost = makeGhost;
	kit.cellsOf = cellsOf;
	kit.store = store;
	kit.postFree = postFree;

	var DISTANCE = 5; // px moved before a press becomes a drag.
	kit.DISTANCE = DISTANCE;
	var GHOST = 140; // The copy's longer side, px.

	// A drag given up with Escape: its release is no click either.
	kit.swallow = false;

	function stopNextClick() {
		var stop = function ( e ) {
			e.stopPropagation();
			e.preventDefault();
		};
		document.addEventListener( 'click', stop, true );
		// The click comes right after the pointerup, if at all.
		setTimeout( function () {
			document.removeEventListener( 'click', stop, true );
		} );
	}

	/*
	 * A pointer in the grid's own px (from its top left corner), the grid
	 * turned or not (collage.js orient(): grid.wpAngle, about its middle).
	 */
	function gridPoint( grid, x, y ) {
		var rect = grid.getBoundingClientRect();
		var angle = grid.wpAngle || 0;
		if ( ! angle ) {
			return { x: x - rect.left, y: y - rect.top };
		}
		var back = -angle * Math.PI / 180;
		var dx = x - ( rect.left + rect.width / 2 );
		var dy = y - ( rect.top + rect.height / 2 );
		return {
			x: dx * Math.cos( back ) - dy * Math.sin( back ) + grid.offsetWidth / 2,
			y: dx * Math.sin( back ) + dy * Math.cos( back ) + grid.offsetHeight / 2
		};
	}

	// A pointer's move along the grid's own sides (the grid turned or not).
	function gridDelta( grid, dx, dy ) {
		var back = -( grid.wpAngle || 0 ) * Math.PI / 180;
		return {
			x: dx * Math.cos( back ) - dy * Math.sin( back ),
			y: dx * Math.sin( back ) + dy * Math.cos( back )
		};
	}

	// The photo a place shows now (the last one: a swap may be fading in over it).
	function itemOf( cell ) {
		var items = cell.querySelectorAll( ':scope > .wp-swiper-collage__item:not(.wp-swiper-collage__shown)' );
		return items[ items.length - 1 ] || null;
	}

	// `item` shown in `cell` over its own photo, for the time of the drag.
	function show( cell, item ) {
		if ( ! item ) {
			return;
		}
		var copy = item.cloneNode( true );
		copy.classList.remove( 'is-entering' );
		copy.classList.add( 'wp-swiper-collage__shown' );
		// Its file is loaded already: drawn at once, not when "lazy" gets to it.
		[].forEach.call( copy.querySelectorAll( 'img[loading]' ), function ( img ) {
			img.removeAttribute( 'loading' );
		} );
		cell.appendChild( copy );
	}

	function unshow( cell ) {
		[].forEach.call( cell.querySelectorAll( ':scope > .wp-swiper-collage__shown' ), function ( node ) {
			node.parentNode.removeChild( node );
		} );
	}

	// The small copy of the dragged photo under the pointer.
	function makeGhost( cell, item ) {
		var rect = cell.getBoundingClientRect();
		var scale = GHOST / Math.max( rect.width, rect.height, 1 );
		var ghost = document.createElement( 'div' );
		ghost.className = 'wp-swiper-collage-ghost';
		ghost.style.width = Math.round( rect.width * scale ) + 'px';
		ghost.style.height = Math.round( rect.height * scale ) + 'px';
		var img = item && item.querySelector( 'img' );
		if ( img ) {
			var copy = img.cloneNode( true );
			copy.removeAttribute( 'loading' );
			ghost.appendChild( copy );
		}
		document.body.appendChild( ghost );
		return ghost;
	}

	// The places (not the handles or frames) in a grid, in order.
	function cellsOf( grid ) {
		return [].slice.call( grid.querySelectorAll( ':scope > .wp-swiper-collage__cell' ) );
	}

	// The new order (and Scattered's layout) taken by the collage and stored by
	// the editor; `content`: Content in a place's place (from 0, -1: none) when
	// the list has it no longer, else where it is in the list.
	function store( api, device, list, scattered, content ) {
		content = undefined === content ? list.indexOf( -1 ) : content;
		api.setOrder( list, content === -1 ? undefined : content );
		if ( window.parent && window.parent !== window ) {
			window.parent.postMessage( {
				wpSwiper: 'collage-order',
				device: device,
				ids: list.map( function ( real ) {
					return api.ids[ real ] || 0;
				} ).filter( function ( id ) {
					return id > 0;
				} )
			}, window.location.origin );
			if ( scattered ) {
				window.parent.postMessage( { wpSwiper: 'collage-scatter', device: device, layout: scattered }, window.location.origin );
			}
			// Content in a place moved with the photos: its place.
			if ( content !== -1 && api.contentPlace ) {
				window.parent.postMessage( { wpSwiper: 'collage-content', device: device, place: api.contentPlace() }, window.location.origin );
			}
		}
	}

	var MIN_PART = 40; // px.
	kit.MIN_PART = MIN_PART;

	// `style`: what the layout is stored after, "freeform" or "overlap".
	function postFree( device, text, style ) {
		if ( text && window.parent && window.parent !== window ) {
			window.parent.postMessage( { wpSwiper: 'collage-free', device: device, layout: text, style: style }, window.location.origin );
		}
	}
}() );
