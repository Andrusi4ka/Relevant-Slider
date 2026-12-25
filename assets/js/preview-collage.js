/**
 * Collage in the preview (WP_Swiper_Preview, its frame only): a photo
 * dragged onto another place swaps with it. While dragging, a small copy of
 * the photo follows the pointer and its place is an empty frame; over
 * another place, the two show the swap before it is made (each with the
 * other's photo), back as they were once the pointer leaves. On the drop
 * the collage takes the new order for the device in view (collage.js
 * collage() setOrder()) and the editor stores it (admin.js: a message with
 * the photos' IDs). Scattered: dropped on a dashed frame at an arm's end,
 * the photo moves there instead (makeSlots()).
 * Its other files: preview-collage-kit.js (what they share), -handles.js
 * (the lines, corners and buttons over the photos), -resize.js (the lines
 * and edges dragged), -free.js (Freeform's and Overlap's photos moved).
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewCollage = window.wpSwiperPreviewCollage || {};
	var cellsOf = kit.cellsOf;
	var DISTANCE = kit.DISTANCE;
	var gridPoint = kit.gridPoint;
	var itemOf = kit.itemOf;
	var makeGhost = kit.makeGhost;
	var postFree = kit.postFree;
	var show = kit.show;
	var stopNextClick = kit.stopNextClick;
	var store = kit.store;
	var unshow = kit.unshow;

	var drag = null;

	function cellAt( x, y, grid ) {
		var node = document.elementFromPoint( x, y );
		var cell = node && node.closest( '.wp-swiper-collage__cell' );
		return cell && cell.parentNode === grid ? cell : null;
	}

	// Centred on the pointer (it lets the pointer through: the place under it is found).
	function moveGhost( x, y ) {
		if ( drag && drag.ghost ) {
			drag.ghost.style.transform = 'translate(' + ( x - drag.ghost.offsetWidth / 2 ) + 'px, ' + ( y - drag.ghost.offsetHeight / 2 ) + 'px)';
		}
	}

	// Over another place (or none): the swap shown there, or undone.
	function hover( target ) {
		if ( target === drag.target ) {
			return;
		}
		if ( drag.target ) {
			drag.target.classList.remove( 'is-drop-target' );
			unshow( drag.target );
			unshow( drag.cell );
			drag.cell.classList.add( 'is-dragged' );
		}
		drag.target = target;
		if ( target ) {
			target.classList.add( 'is-drop-target' );
			show( target, drag.item );
			show( drag.cell, itemOf( target ) );
			drag.cell.classList.remove( 'is-dragged' );
		}
	}

	/*
	 * Scattered: a photo can also be moved to the end of an arm (collage.js
	 * scatterMoves()). Those places are dashed frames while it is dragged;
	 * over one, the collage shows itself as it would be (the photo in it, the
	 * photos after it in its arm closed up), back once the pointer leaves.
	 */
	function makeSlots() {
		drag.slots = [];
		drag.slotEls = [];
		var from = cellsOf( drag.grid ).indexOf( drag.cell );
		if ( ! drag.api.scatter || ! drag.api.scatter.active() || from < 1 ) {
			return;
		}
		// Made smaller first where needed, so the frames fit the block too.
		drag.slots = drag.api.scatter.startMove( from );
		drag.moving = drag.slots.length > 0;
		drag.slots.forEach( function ( slot ) {
			var frame = document.createElement( 'div' );
			frame.className = 'wp-swiper-collage__slot';
			frame.style.left = slot.left + 'px';
			frame.style.top = slot.top + 'px';
			frame.style.width = slot.width + 'px';
			frame.style.height = slot.height + 'px';
			// Before the places: under them, wherever a frame runs into one.
			drag.grid.insertBefore( frame, drag.grid.firstChild );
			drag.slotEls.push( frame );
		} );
		if ( drag.moving ) {
			document.documentElement.classList.add( 'wp-swiper-collage-moving' );
		}
	}

	function inSlot( slot, x, y ) {
		return x >= slot.left && x <= slot.left + slot.width && y >= slot.top && y <= slot.top + slot.height;
	}

	// The move to frame `i` shown (-1: none, the collage as it is).
	function showSlot( i ) {
		if ( i === drag.slot ) {
			return;
		}
		if ( drag.slot >= 0 ) {
			drag.slotEls[ drag.slot ].classList.remove( 'is-active' );
		}
		drag.slot = i;
		drag.api.scatter.showMove( i );
		if ( i >= 0 ) {
			// The photo itself in its new place, framed as a place to drop on.
			drag.slotEls[ i ].classList.add( 'is-active' );
			drag.cell.classList.remove( 'is-source', 'is-dragged' );
			drag.cell.classList.add( 'is-drop-target' );
		} else {
			drag.cell.classList.remove( 'is-drop-target' );
			drag.cell.classList.add( 'is-source', 'is-dragged' );
		}
	}

	function end() {
		if ( ! drag ) {
			return;
		}
		if ( drag.moved ) {
			hover( null );
			unshow( drag.cell );
			drag.cell.classList.remove( 'is-dragged', 'is-source', 'is-drop-target' );
			drag.slotEls.forEach( function ( frame ) {
				frame.parentNode.removeChild( frame );
			} );
			document.documentElement.classList.remove( 'wp-swiper-collage-moving' );
			// Given up (or a swap): the collage as it was, fitted to the block again.
			if ( drag.moving ) {
				drag.api.scatter.endMove( -1 );
			}
			if ( drag.ghost ) {
				drag.ghost.parentNode.removeChild( drag.ghost );
			}
			document.documentElement.classList.remove( 'wp-swiper-collage-dragging' );
		}
		drag.api.hold( false );
		drag = null;
	}

	/*
	 * Scattered: a place taken out with its button (collage.js collage()
	 * scatter.removePlace()): the rest of the layout as it is, one photo
	 * fewer on screen on this device, its photo waiting with the others (the
	 * slide stays). The editor stores the layout, the order and the number
	 * (admin.js; Undo brings it back).
	 */
	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest && e.target.closest( '.wp-swiper-collage__remove' );
		if ( ! button ) {
			return;
		}
		// Not a click on the collage (the lightbox).
		e.preventDefault();
		e.stopPropagation();
		var api = button.wpApi;
		var device = api.places().device;
		// Freeform's or Scattered's.
		var done = ( button.wpFree ? api.free : api.scatter ).removePlace( button.wpIndex );
		if ( ! done || ! window.parent || window.parent === window ) {
			return;
		}
		window.parent.postMessage( { wpSwiper: 'collage-count', device: device, count: done.count }, window.location.origin );
		if ( button.wpFree ) {
			store( api, device, done.order, '' );
			postFree( device, done.layout, api.free.style() );
		} else {
			store( api, device, done.order, done.layout );
		}
	}, true );

	/*
	 * Overlap: a photo's button that sends it under all the others
	 * (collage.js collage() free.toBottom()), kept for this device; the
	 * editor stores the layout (admin.js; Undo brings it back).
	 */
	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest && e.target.closest( '.wp-swiper-collage__back' );
		if ( ! button ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		var api = button.wpApi;
		var device = api.places().device;
		postFree( device, api.free.toBottom( button.wpIndex ), api.free.style() );
	}, true );

	document.addEventListener( 'pointerdown', function ( e ) {
		// The buttons that take a place out or send a photo back are no photo to drag.
		if ( e.target.closest && e.target.closest( '.wp-swiper-collage__remove, .wp-swiper-collage__back' ) ) {
			return;
		}
		var cell = e.button === 0 && e.target.closest( '.wp-swiper-collage__cell' );
		var block = cell && cell.closest( '.wp-swiper-collage' );
		var api = block && block.wpSwiperCollage;
		// Freeform: its photos are moved, not swapped (below).
		if ( ! api || ! api.setOrder || ( api.free && api.free.active() ) ) {
			return;
		}
		drag = { cell: cell, grid: cell.parentNode, api: api, x: e.clientX, y: e.clientY, moved: false, target: null, item: null, ghost: null, slots: [], slotEls: [], slot: -1, moving: false };
		api.hold( true );
	} );

	document.addEventListener( 'pointermove', function ( e ) {
		if ( ! drag ) {
			return;
		}
		if ( ! drag.moved ) {
			if ( Math.abs( e.clientX - drag.x ) < DISTANCE && Math.abs( e.clientY - drag.y ) < DISTANCE ) {
				return;
			}
			drag.moved = true;
			drag.item = itemOf( drag.cell );
			drag.ghost = makeGhost( drag.cell, drag.item );
			// The place taken from: an empty frame (.is-source hides its own photo).
			drag.cell.classList.add( 'is-source', 'is-dragged' );
			document.documentElement.classList.add( 'wp-swiper-collage-dragging' );
			makeSlots();
		}
		moveGhost( e.clientX, e.clientY );
		var point = gridPoint( drag.grid, e.clientX, e.clientY );
		var x = point.x;
		var y = point.y;
		// Over the frame shown: it stays (the places moved, the photo is in it now).
		if ( drag.slot >= 0 && inSlot( drag.slots[ drag.slot ], x, y ) ) {
			return;
		}
		showSlot( -1 );
		var target = cellAt( e.clientX, e.clientY, drag.grid );
		target = target === drag.cell ? null : target;
		hover( target );
		if ( ! target ) {
			showSlot( drag.slots.findIndex( function ( slot ) {
				return inSlot( slot, x, y );
			} ) );
		}
	} );

	document.addEventListener( 'pointerup', function () {
		if ( ! drag ) {
			if ( kit.swallow ) {
				kit.swallow = false;
				stopNextClick();
			}
			return;
		}
		// No click after a drag (the lightbox would open).
		if ( drag.moved ) {
			stopNextClick();
		}
		var api = drag.api;
		var places = drag.moved ? api.places() : null;
		var list = places ? places.order.slice() : [];

		// Scattered, dropped on a frame: the photo moved to the end of that arm,
		// its place with it (and so its size); the order follows the places.
		if ( drag.moved && drag.slot >= 0 ) {
			var made = api.scatter.endMove( drag.slot );
			drag.moving = false;
			end();
			if ( made ) {
				list.splice( made.index, 0, list.splice( made.from, 1 )[ 0 ] );
				var layout = api.scatter.serialize();
				api.scatter.set( layout );
				store( api, places.device, list, layout );
			}
			return;
		}

		if ( drag.moved && drag.target ) {
			var cells = cellsOf( drag.grid );
			var from = cells.indexOf( drag.cell );
			var to = cells.indexOf( drag.target );
			var swap = list[ from ];
			list[ from ] = list[ to ];
			list[ to ] = swap;
			// Content in a place (-1): its place now, among all of them — before
			// the repeated photos go (below), which would move it up.
			var content = list.indexOf( -1 );
			// Each photo once; a template with more places than photos (they
			// repeat): every place as it is now, so a photo dragged past the
			// photos' number stays there (content.js wpSwiperPlaces.kept()).
			list = window.wpSwiperPlaces.kept( list, api.ids.length );
			end();
			// Scattered: each place keeps the shape of its photo, so the two
			// places swap sizes too; kept as set, the new order goes into it.
			var scattered = '';
			if ( api.scatter && api.scatter.active() ) {
				api.scatter.swap( from, to );
				scattered = api.scatter.serialize();
				api.scatter.set( scattered );
			}
			store( api, places.device, list, scattered, content );
			return;
		}
		end();
	} );

	/*
	 * Undo / redo in the editor (admin.js calls it, as it stores them): the
	 * collages shown for `state.device` take its order (photo IDs, each to
	 * the first slide with it not taken yet, as WP_Swiper_Settings::
	 * collage_orders() does) and sizes at once. False when none did (the
	 * editor then updates the preview).
	 */
	window.wpSwiperRestoreCollage = function ( state ) {
		var done = false;
		[].forEach.call( document.querySelectorAll( '.wp-swiper-collage' ), function ( block ) {
			var api = block.wpSwiperCollage;
			if ( ! api || ! api.restore || api.places().device !== state.device ) {
				return;
			}
			// A photo in more places than it has slides: its first one again.
			var order = window.wpSwiperPlaces.reals( state.order || [], api.ids );
			api.restore( { order: order, mosaic: state.mosaic, cuts: state.cuts, count: Number( state.count ) || 0, contentPlace: Number( state.contentPlace ) || 0 } );
			done = true;
		} );
		return done;
	};

	document.addEventListener( 'pointercancel', end );
	// Escape: the drag given up, everything as it was.
	document.addEventListener( 'keydown', function ( e ) {
		if ( drag && e.key === 'Escape' ) {
			kit.swallow = drag.moved;
			end();
		}
	} );
	// The photos are not dragged out as files.
	document.addEventListener( 'dragstart', function ( e ) {
		if ( e.target.closest && e.target.closest( '.wp-swiper-collage__cell' ) ) {
			e.preventDefault();
		}
	} );
}() );
