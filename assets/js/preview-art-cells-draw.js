/**
 * The Art effect in the preview, Grid shapes: shapes drawn over the cells and
 * a corner's radius dragged.
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewArt = window.wpSwiperPreviewArt || {};
	var apply = kit.apply;
	var cellAt = kit.cellAt;
	var cellsTools = kit.cellsTools;
	var DISTANCE = kit.DISTANCE;
	var editorOf = kit.editorOf;
	var editors = kit.editors;
	var layoutOf = kit.layoutOf;
	var refresh = kit.refresh;
	var setRadius = kit.setRadius;
	var stopNextClick = kit.stopNextClick;

	// The selected shape's corner dot under a point (its handle from art.js), if any.
	function cornerAt( ed, x, y ) {
		var grid = ed.api.grid();
		var shape = ed.selected >= 0 && grid ? grid.cells[ ed.selected ] : -1;
		var outline = shape >= 0 && ed.block.wpSwiperArtOutlines ? ed.block.wpSwiperArtOutlines[ shape ] : null;
		if ( ! outline ) {
			return null;
		}
		var rect = ed.stage.getBoundingClientRect();
		var found = null;
		var best = 12;
		( outline.corners || [] ).forEach( function ( corner ) {
			var distance = Math.hypot( x - rect.left - corner.x, y - rect.top - corner.y );
			if ( distance < best ) {
				best = distance;
				found = corner;
			}
		} );
		return found;
	}

	/*
	 * A corner dot dragged: inwards along its diagonal the radius grows, back
	 * it shrinks. The red dot (the corner
	 * selected): that corner alone; another: the whole shape (no corner
	 * selected then; a corner with its own radius keeps it). A press without a
	 * move is a click: that corner selected (again: none). While dragging, the
	 * value shows by the dot; on release the editor keeps it, as the slider's.
	 */
	kit.turn = null;

	// The value the drag starts from (a share of half a cell): the corner's
	// own, or the shape's own, or as drawn (Radius), from a dot without its own.
	function startValue( ed, corner, alone ) {
		var grid = ed.api.grid();
		var shape = grid.cells[ ed.selected ];
		var own = function ( key ) {
			return grid.corners && typeof grid.corners[ key ] === 'number';
		};
		if ( alone && own( corner.key ) ) {
			return grid.corners[ corner.key ];
		}
		if ( ! alone && grid.radii && typeof grid.radii[ shape ] === 'number' ) {
			return grid.radii[ shape ];
		}
		var outline = ed.block.wpSwiperArtOutlines[ shape ];
		var plain = alone || ! own( corner.key ) ? corner : null;
		( outline.corners || [] ).forEach( function ( one ) {
			if ( ! plain && ! own( one.key ) ) {
				plain = one;
			}
		} );
		return plain && corner.half > 0 ? Math.round( plain.r / corner.half * 100 ) : 0;
	}

	function turnMove( e ) {
		var moveX = e.clientX - kit.turn.x;
		var moveY = e.clientY - kit.turn.y;
		if ( ! kit.turn.moved ) {
			if ( Math.hypot( moveX, moveY ) < DISTANCE ) {
				return;
			}
			kit.turn.moved = true;
			// Not the red dot: the whole shape.
			if ( kit.turn.corner.key !== kit.turn.ed.corner ) {
				kit.turn.ed.corner = null;
			}
			kit.turn.alone = !! kit.turn.ed.corner;
			kit.turn.start = startValue( kit.turn.ed, kit.turn.corner, kit.turn.alone );
		}
		// Along the inward diagonal, a px a px of radius (the dot itself moves
		// less, on the curve: following it, 0 to 100% would be some 20px).
		var radius = ( moveX * kit.turn.corner.dx + moveY * kit.turn.corner.dy ) / 2;
		var value = kit.turn.start + ( kit.turn.corner.half > 0 ? radius / kit.turn.corner.half * 100 : 0 );
		value = Math.round( Math.max( 0, Math.min( 100, value ) ) );
		if ( value !== kit.turn.value ) {
			kit.turn.value = value;
			setRadius( kit.turn.ed, value, false );
		}
	}

	document.addEventListener( 'pointerdown', function ( e ) {
		if ( e.button !== 0 || kit.cellsMode !== 'shapes' ) {
			return;
		}
		var ed = editorOf( e.target );
		if ( ! ed ) {
			return;
		}
		e.stopImmediatePropagation();
		e.preventDefault();
		// A dot on the selected shape's corner: dragged, or (a click) selected.
		var corner = cornerAt( ed, e.clientX, e.clientY );
		if ( corner ) {
			kit.turn = { ed: ed, corner: corner, x: e.clientX, y: e.clientY, moved: false, value: null, before: cellsTools().text( ed.api.grid() ), selected: ed.corner };
			ed.stage.classList.add( 'is-turning' );
			stopNextClick();
			return;
		}
		var cell = cellAt( ed, e.clientX, e.clientY );
		kit.paint = { ed: ed, from: cell, to: cell, moved: false };
		refresh( ed );
	}, true );

	document.addEventListener( 'pointermove', function ( e ) {
		if ( kit.turn ) {
			turnMove( e );
			return;
		}
		// Over a corner dot: the hand.
		if ( ! kit.paint && kit.cellsMode === 'shapes' ) {
			var over = editorOf( e.target );
			editors.forEach( function ( one ) {
				one.stage.classList.toggle( 'is-over-corner', one === over && !! cornerAt( one, e.clientX, e.clientY ) );
			} );
		}
		if ( ! kit.paint ) {
			return;
		}
		var cell = cellAt( kit.paint.ed, e.clientX, e.clientY );
		if ( cell !== kit.paint.to ) {
			kit.paint.to = cell;
			kit.paint.moved = true;
			refresh( kit.paint.ed );
		}
	} );

	// The rectangle of cells between two of them, all of one shape.
	function fill( grid, from, to, shape ) {
		var columns = grid.columns;
		var x0 = Math.min( from % columns, to % columns );
		var x1 = Math.max( from % columns, to % columns );
		var y0 = Math.min( Math.floor( from / columns ), Math.floor( to / columns ) );
		var y1 = Math.max( Math.floor( from / columns ), Math.floor( to / columns ) );
		for ( var y = y0; y <= y1; y++ ) {
			for ( var x = x0; x <= x1; x++ ) {
				grid.cells[ y * columns + x ] = shape;
			}
		}
	}

	document.addEventListener( 'pointerup', function () {
		if ( kit.turn ) {
			var dragged = kit.turn;
			kit.turn = null;
			stopNextClick();
			dragged.ed.stage.classList.remove( 'is-turning' );
			if ( ! dragged.moved ) {
				// A click: that corner selected (again: none).
				dragged.ed.corner = dragged.ed.corner === dragged.corner.key ? null : dragged.corner.key;
				refresh( dragged.ed );
			} else if ( null !== dragged.value ) {
				setRadius( dragged.ed, dragged.value, true );
			} else {
				refresh( dragged.ed );
			}
			return;
		}
		if ( ! kit.paint ) {
			return;
		}
		var done = kit.paint;
		kit.paint = null;
		stopNextClick();
		var ed = done.ed;
		var grid = layoutOf( ed );
		var first = grid.cells[ done.from ];
		if ( done.from === done.to ) {
			// A click: its shape selected (again: none); an empty cell a shape of its own.
			if ( first < 0 ) {
				grid.cells[ done.from ] = grid.count;
				ed.selected = done.from;
				ed.corner = null;
				apply( ed, grid );
				return;
			}
			// On the selected shape with a corner selected: back to the whole shape.
			var same = ed.selected >= 0 && grid.cells[ ed.selected ] === first;
			if ( same && ed.corner ) {
				ed.corner = null;
			} else {
				ed.selected = same ? -1 : done.from;
				ed.corner = null;
			}
			refresh( ed );
			return;
		}
		ed.corner = null;
		// A drag: the rectangle joins the first cell's shape (a new one from an empty cell).
		var shape = first >= 0 ? first : grid.count;
		fill( grid, done.from, done.to, shape );
		ed.selected = done.from;
		apply( ed, grid );
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'Escape' ) {
			return;
		}
		// A corner being dragged: the layout as it was before.
		if ( kit.turn ) {
			var given = kit.turn;
			kit.turn = null;
			given.ed.stage.classList.remove( 'is-turning' );
			if ( given.moved ) {
				given.ed.api.setGrid( cellsTools().number( cellsTools().parse( given.before ) ) );
				given.ed.corner = given.selected;
			}
			refresh( given.ed );
			return;
		}
		if ( kit.paint ) {
			var ed = kit.paint.ed;
			kit.paint = null;
			refresh( ed );
			return;
		}
		editors.forEach( function ( one ) {
			one.selected = -1;
			one.corner = null;
			refresh( one );
		} );
	} );
}() );
