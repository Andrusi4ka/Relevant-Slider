/**
 * Collage in the preview: Freeform's and Overlap's photos moved and resized.
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewCollage = window.wpSwiperPreviewCollage || {};
	var cellsOf = kit.cellsOf;
	var DISTANCE = kit.DISTANCE;
	var gridDelta = kit.gridDelta;
	var gridPoint = kit.gridPoint;
	var itemOf = kit.itemOf;
	var makeGhost = kit.makeGhost;
	var MIN_PART = kit.MIN_PART;
	var postFree = kit.postFree;
	var show = kit.show;
	var stopNextClick = kit.stopNextClick;
	var store = kit.store;
	var unshow = kit.unshow;

	/*
	 * Freeform: a photo dragged moves with the pointer, anywhere in the
	 * block, but never onto another one: it stops a Gap away from it (and
	 * slides along it), and near a neighbour it snaps to the Gap from it or
	 * in line with its edge (within SNAP px). Its corners and edges resize it
	 * the same way, the opposite ones staying. Let go over another photo, the
	 * two photos swap places instead (the places stay). Meanwhile the collage
	 * stays at its scale (collage.js collage() free.begin()); on the release
	 * it is kept for the device in view and the editor stores it (admin.js:
	 * a message with the layout); Escape puts it back.
	 * Overlap: the same, but nothing is in the way (the photo goes over the
	 * others, on top of them while moved or resized; their edges still
	 * snapped to) and no swap: let go over another photo, it stays there.
	 */
	var SNAP = 8; // px.
	var free = null;

	function freeClash( a, b, gap ) {
		var e = 0.01;
		return a.left < b.left + b.width + gap - e && b.left < a.left + a.width + gap - e && a.top < b.top + b.height + gap - e && b.top < a.top + a.height + gap - e;
	}

	// Inside the block and clear of the other places.
	function freeValid( r ) {
		var b = free.bounds;
		var e = 0.01;
		return r.left >= b.left - e && r.top >= b.top - e && r.left + r.width <= b.right + e && r.top + r.height <= b.bottom + e && free.others.every( function ( o ) {
			return o.skip || ! freeClash( r, o, o.keep );
		} );
	}

	// `value` moved to the nearest of `list` within SNAP px, if any.
	function snapTo( value, list ) {
		var best = value;
		var distance = SNAP + 0.001;
		list.forEach( function ( at ) {
			if ( Math.abs( at - value ) < distance ) {
				distance = Math.abs( at - value );
				best = at;
			}
		} );
		return best;
	}

	// The rectangle part `t` of the way from `a` to `b`.
	function lerpRect( a, b, t ) {
		return {
			left: a.left + ( b.left - a.left ) * t,
			top: a.top + ( b.top - a.top ) * t,
			width: a.width + ( b.width - a.width ) * t,
			height: a.height + ( b.height - a.height ) * t
		};
	}

	// As far from `from` (allowed) towards `to` as allowed.
	function furthest( from, to ) {
		if ( freeValid( to ) ) {
			return to;
		}
		var low = 0;
		var high = 1;
		for ( var i = 0; i < 18; i++ ) {
			var mid = ( low + high ) / 2;
			if ( freeValid( lerpRect( from, to, mid ) ) ) {
				low = mid;
			} else {
				high = mid;
			}
		}
		return lerpRect( from, to, low );
	}

	// Moved by dx, dy from where it started.
	function freeMove( dx, dy ) {
		var s = free.start;
		var b = free.bounds;
		var gap = free.gap;
		var target = {
			left: Math.max( b.left, Math.min( b.right - s.width, s.left + dx ) ),
			top: Math.max( b.top, Math.min( b.bottom - s.height, s.top + dy ) ),
			width: s.width,
			height: s.height
		};
		var xs = [ b.left, b.right - s.width ];
		var ys = [ b.top, b.bottom - s.height ];
		free.others.forEach( function ( o ) {
			xs.push( o.left + o.width + gap, o.left - gap - s.width, o.left, o.left + o.width - s.width );
			ys.push( o.top + o.height + gap, o.top - gap - s.height, o.top, o.top + o.height - s.height );
		} );
		var snapped = { left: snapTo( target.left, xs ), top: snapTo( target.top, ys ), width: s.width, height: s.height };
		if ( freeValid( snapped ) ) {
			return snapped;
		}
		if ( freeValid( target ) ) {
			return target;
		}
		// In the way: as far as it goes, then along the obstacle each way.
		var at = furthest( free.rect, target );
		at = furthest( at, { left: target.left, top: at.top, width: s.width, height: s.height } );
		at = furthest( at, { left: at.left, top: target.top, width: s.width, height: s.height } );
		var near = { left: snapTo( at.left, xs ), top: snapTo( at.top, ys ), width: s.width, height: s.height };
		return freeValid( near ) ? near : at;
	}

	// Its edges in free.sides moved by dx, dy from where they started.
	function freeResize( dx, dy ) {
		var s = free.start;
		var b = free.bounds;
		var gap = free.gap;
		var has = function ( side ) {
			return free.sides.indexOf( side ) !== -1;
		};
		var left = s.left;
		var top = s.top;
		var right = s.left + s.width;
		var bottom = s.top + s.height;
		var xs = { left: [ b.left ], right: [ b.right ] };
		var ys = { top: [ b.top ], bottom: [ b.bottom ] };
		free.others.forEach( function ( o ) {
			xs.left.push( o.left + o.width + gap, o.left, o.left + o.width );
			xs.right.push( o.left - gap, o.left + o.width, o.left );
			ys.top.push( o.top + o.height + gap, o.top, o.top + o.height );
			ys.bottom.push( o.top - gap, o.top + o.height, o.top );
		} );
		var edges = function ( snap ) {
			var l = left;
			var t = top;
			var r = right;
			var d = bottom;
			if ( has( 'left' ) ) {
				l = s.left + dx;
				l = Math.max( b.left, Math.min( r - MIN_PART, snap ? snapTo( l, xs.left ) : l ) );
			}
			if ( has( 'right' ) ) {
				r = s.left + s.width + dx;
				r = Math.min( b.right, Math.max( l + MIN_PART, snap ? snapTo( r, xs.right ) : r ) );
			}
			if ( has( 'top' ) ) {
				t = s.top + dy;
				t = Math.max( b.top, Math.min( d - MIN_PART, snap ? snapTo( t, ys.top ) : t ) );
			}
			if ( has( 'bottom' ) ) {
				d = s.top + s.height + dy;
				d = Math.min( b.bottom, Math.max( t + MIN_PART, snap ? snapTo( d, ys.bottom ) : d ) );
			}
			return { left: l, top: t, width: r - l, height: d - t };
		};
		var snapped = edges( true );
		if ( freeValid( snapped ) ) {
			return snapped;
		}
		return furthest( s, edges( false ) );
	}

	// The other place under the pointer (a move only): the photos swap there.
	function freeTarget( x, y ) {
		var hit = null;
		free.others.forEach( function ( o ) {
			if ( x >= o.left && x <= o.left + o.width && y >= o.top && y <= o.top + o.height ) {
				hit = o.index;
			}
		} );
		return hit;
	}

	/*
	 * Over another photo (index; null: none): the swap shown before it is
	 * made, as the other styles do: the dragged photo back in its place with
	 * the other's photo, the other with the dragged one, and a small copy of
	 * the dragged photo under the pointer. Undone once the pointer leaves.
	 */
	function freeMark( index ) {
		if ( index === free.target ) {
			return;
		}
		var cells = cellsOf( free.grid );
		if ( null !== free.target && cells[ free.target ] ) {
			cells[ free.target ].classList.remove( 'is-drop-target' );
			unshow( cells[ free.target ] );
			unshow( free.cell );
		}
		free.target = index;
		if ( null !== index && cells[ index ] ) {
			cells[ index ].classList.add( 'is-drop-target' );
			show( cells[ index ], itemOf( free.cell ) );
			show( free.cell, itemOf( cells[ index ] ) );
			free.rect = free.start;
			free.api.free.setRect( free.index, free.start );
			if ( ! free.ghost ) {
				free.ghost = makeGhost( free.cell, itemOf( free.cell ) );
			}
		} else if ( free.ghost ) {
			free.ghost.parentNode.removeChild( free.ghost );
			free.ghost = null;
		}
	}

	function freeGhostAt( x, y ) {
		if ( free.ghost ) {
			free.ghost.style.transform = 'translate(' + ( x - free.ghost.offsetWidth / 2 ) + 'px, ' + ( y - free.ghost.offsetHeight / 2 ) + 'px)';
		}
	}

	function freeFinish() {
		if ( null !== free.target ) {
			freeMark( null );
		}
		free.cell.classList.remove( 'is-moved' );
		document.documentElement.classList.remove( 'wp-swiper-collage-dragging', 'wp-swiper-collage-resizing', 'wp-swiper-collage-free-' + ( free.sides ? 'resizing' : 'moving' ), 'wp-swiper-collage-grip-' + ( free.name || 'none' ) );
		free.api.hold( false );
	}

	document.addEventListener( 'pointerdown', function ( e ) {
		if ( e.button !== 0 || ! e.target.closest ) {
			return;
		}
		var grip = e.target.closest( '.wp-swiper-collage__grip' );
		var cell = grip ? null : e.target.closest( '.wp-swiper-collage__cell' );
		var block = ( grip || cell ) && ( grip || cell ).closest( '.wp-swiper-collage' );
		var api = block && block.wpSwiperCollage;
		if ( ! api || ! api.free || ! api.free.active() ) {
			return;
		}
		if ( grip ) {
			e.preventDefault();
		}
		var grid = block.querySelector( '.wp-swiper-collage__grid' );
		var cells = cellsOf( grid );
		var index = grip ? grip.wpIndex : cells.indexOf( cell );
		var places = api.free.places();
		var start = places[ index ];
		if ( ! start || ! cells[ index ] ) {
			return;
		}
		var gap = api.free.gap();
		var layered = api.free.layered();
		var others = places.filter( function ( p ) {
			return p.index !== index;
		} );
		// Each other place kept as far away as now, at most a Gap; one it runs
		// into already (a layout made for another Gap or block) does not count.
		// Overlap: none is in the way (the photo goes over them), their edges
		// still snapped to.
		others.forEach( function ( o ) {
			var apart = Math.max( o.left - start.left - start.width, start.left - o.left - o.width, o.top - start.top - start.height, start.top - o.top - o.height );
			o.skip = layered || apart < -0.5;
			o.keep = Math.max( 0, Math.min( gap, apart ) );
		} );
		free = {
			api: api,
			grid: grid,
			cell: cells[ index ],
			index: index,
			start: start,
			rect: start,
			others: others,
			gap: gap,
			layered: layered,
			sides: grip ? grip.wpSides : null,
			name: grip ? grip.wpName : '',
			bounds: { left: 0, top: 0, right: grid.clientWidth, bottom: grid.clientHeight },
			x: e.clientX,
			y: e.clientY,
			moved: false,
			target: null,
			device: api.places().device
		};
		api.hold( true );
	} );

	document.addEventListener( 'pointermove', function ( e ) {
		if ( ! free ) {
			return;
		}
		var dx = e.clientX - free.x;
		var dy = e.clientY - free.y;
		if ( ! free.moved ) {
			if ( Math.abs( dx ) < DISTANCE && Math.abs( dy ) < DISTANCE ) {
				return;
			}
			free.moved = true;
			free.api.free.begin();
			// Overlap: the photo moved or resized over all the others (Escape: back).
			free.api.free.toTop( free.index );
			free.cell.classList.add( 'is-moved' );
			document.documentElement.classList.add( free.sides ? 'wp-swiper-collage-resizing' : 'wp-swiper-collage-dragging', 'wp-swiper-collage-free-' + ( free.sides ? 'resizing' : 'moving' ), 'wp-swiper-collage-grip-' + ( free.name || 'none' ) );
		}
		// The grid turned (Rotation): moved and resized along its own sides.
		var along = gridDelta( free.grid, dx, dy );
		dx = along.x;
		dy = along.y;
		if ( free.sides ) {
			free.rect = freeResize( dx, dy );
			free.api.free.setRect( free.index, free.rect );
			return;
		}
		// Over another photo: the swap shown (freeMark()); else moved. Overlap:
		// always moved (a photo is put over another one there, not swapped).
		var point = gridPoint( free.grid, e.clientX, e.clientY );
		var over = free.layered ? null : freeTarget( point.x, point.y );
		freeMark( over );
		freeGhostAt( e.clientX, e.clientY );
		if ( null === over ) {
			free.rect = freeMove( dx, dy );
			free.api.free.setRect( free.index, free.rect );
		}
	} );

	document.addEventListener( 'pointerup', function () {
		if ( ! free ) {
			return;
		}
		var done = free;
		if ( ! done.moved ) {
			free = null;
			done.api.hold( false );
			return;
		}
		// No click after a drag (the lightbox would open).
		stopNextClick();
		var api = done.api;
		var target = done.target;
		freeFinish();
		free = null;
		if ( null !== target ) {
			// Over another photo: the two photos swap, the places stay where they were.
			api.free.cancel();
			var list = api.places().order.slice();
			var swap = list[ done.index ];
			list[ done.index ] = list[ target ];
			list[ target ] = swap;
			// Kept as it is: a new order alone would work out another layout.
			var kept = api.free.store();
			store( api, done.device, list, '' );
			postFree( done.device, kept, api.free.style() );
			return;
		}
		postFree( done.device, api.free.store(), api.free.style() );
	} );

	function cancelFree() {
		if ( ! free ) {
			return;
		}
		var done = free;
		free = null;
		if ( done.moved ) {
			// Put back as it was.
			free = done;
			freeFinish();
			free = null;
			done.api.free.cancel();
			kit.swallow = true;
		} else {
			done.api.hold( false );
		}
	}
	document.addEventListener( 'pointercancel', cancelFree );
	document.addEventListener( 'keydown', function ( e ) {
		if ( free && e.key === 'Escape' ) {
			cancelFree();
		}
	} );
}() );
