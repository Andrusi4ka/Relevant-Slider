/**
 * The Art effect in the preview (WP_Swiper_Preview, its frame only; apart
 * from the collage's preview-collage.js): a photo dragged onto another
 * piece swaps with it. While dragging, a small copy of the photo in a white
 * frame follows the pointer, its piece is an empty shape, and over another
 * piece both show the swap before it is made; Escape gives it up. On the
 * drop the Art block takes the new order for the device in view (art.js
 * setOrder()) and the editor stores it (admin.js: an "art-order" message
 * with the photos' IDs).
 * Its other files (sharing window.wpSwiperPreviewArt): preview-art-ring.js
 * (the middle circle's edge), preview-art-cells.js and -cells-draw.js (Grid
 * shapes).
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewArt = window.wpSwiperPreviewArt || {};
	// For the files after it.
	kit.stopNextClick = stopNextClick;

	var DISTANCE = 5; // px moved before a press becomes a drag.
	kit.DISTANCE = DISTANCE;
	var GHOST = 140; // The copy's longer side, px.
	kit.drag = null;
	var swallow = false;

	function stopNextClick() {
		var stop = function ( e ) {
			e.stopPropagation();
			e.preventDefault();
		};
		document.addEventListener( 'click', stop, true );
		setTimeout( function () {
			document.removeEventListener( 'click', stop, true );
		} );
	}

	function pieceAt( x, y, stage ) {
		var node = document.elementFromPoint( x, y );
		var piece = node && node.closest( '.wp-swiper-art__piece' );
		return piece && piece.parentNode === stage ? piece : null;
	}

	// The piece's own photo (not one shown for the drag).
	function ownPhoto( piece ) {
		return [].filter.call( piece.childNodes, function ( node ) {
			return ! ( node.classList && node.classList.contains( 'wp-swiper-art__shown' ) );
		} );
	}

	// `nodes` shown in `piece` over its own photo, for the time of the drag.
	function show( piece, nodes ) {
		var box = document.createElement( 'div' );
		box.className = 'wp-swiper-art__shown';
		nodes.forEach( function ( node ) {
			var copy = node.cloneNode( true );
			if ( copy.querySelectorAll ) {
				[].forEach.call( copy.querySelectorAll( 'img[loading]' ), function ( img ) {
					img.removeAttribute( 'loading' );
				} );
				if ( copy.matches && copy.matches( 'img[loading]' ) ) {
					copy.removeAttribute( 'loading' );
				}
			}
			box.appendChild( copy );
		} );
		piece.appendChild( box );
	}

	function unshow( piece ) {
		[].forEach.call( piece.querySelectorAll( ':scope > .wp-swiper-art__shown' ), function ( node ) {
			node.parentNode.removeChild( node );
		} );
	}

	function makeGhost( piece ) {
		var rect = piece.getBoundingClientRect();
		var scale = GHOST / Math.max( rect.width, rect.height, 1 );
		var ghost = document.createElement( 'div' );
		ghost.className = 'wp-swiper-art-ghost';
		ghost.style.width = Math.round( rect.width * scale ) + 'px';
		ghost.style.height = Math.round( rect.height * scale ) + 'px';
		var img = piece.querySelector( 'img' );
		if ( img ) {
			var copy = img.cloneNode( true );
			copy.removeAttribute( 'loading' );
			ghost.appendChild( copy );
		}
		document.body.appendChild( ghost );
		return ghost;
	}

	function moveGhost( x, y ) {
		if ( kit.drag && kit.drag.ghost ) {
			kit.drag.ghost.style.transform = 'translate(' + ( x - kit.drag.ghost.offsetWidth / 2 ) + 'px, ' + ( y - kit.drag.ghost.offsetHeight / 2 ) + 'px)';
		}
	}

	function hover( target ) {
		if ( target === kit.drag.target ) {
			return;
		}
		if ( kit.drag.target ) {
			kit.drag.target.classList.remove( 'is-drop-target' );
			unshow( kit.drag.target );
			unshow( kit.drag.piece );
			kit.drag.piece.classList.add( 'is-dragged' );
		}
		kit.drag.target = target;
		if ( target ) {
			target.classList.add( 'is-drop-target' );
			show( kit.drag.piece, ownPhoto( target ) );
			show( target, kit.drag.photo );
			kit.drag.piece.classList.remove( 'is-dragged' );
		}
	}

	function end() {
		if ( ! kit.drag ) {
			return;
		}
		if ( kit.drag.moved ) {
			hover( null );
			unshow( kit.drag.piece );
			kit.drag.piece.classList.remove( 'is-dragged', 'is-source' );
			if ( kit.drag.ghost ) {
				kit.drag.ghost.parentNode.removeChild( kit.drag.ghost );
			}
			document.documentElement.classList.remove( 'wp-swiper-art-dragging' );
		}
		kit.drag = null;
	}

	document.addEventListener( 'pointerdown', function ( e ) {
		var piece = e.button === 0 && e.target.closest( '.wp-swiper-art__piece' );
		var block = piece && piece.closest( '.wp-swiper-art' );
		var api = block && block.wpSwiperArt;
		if ( ! api || ! api.setOrder ) {
			return;
		}
		kit.drag = { piece: piece, stage: piece.parentNode, api: api, x: e.clientX, y: e.clientY, moved: false, target: null, photo: null, ghost: null };
	} );

	document.addEventListener( 'pointermove', function ( e ) {
		if ( ! kit.drag ) {
			return;
		}
		if ( ! kit.drag.moved ) {
			if ( Math.abs( e.clientX - kit.drag.x ) < DISTANCE && Math.abs( e.clientY - kit.drag.y ) < DISTANCE ) {
				return;
			}
			kit.drag.moved = true;
			kit.drag.photo = ownPhoto( kit.drag.piece );
			kit.drag.ghost = makeGhost( kit.drag.piece );
			kit.drag.piece.classList.add( 'is-source', 'is-dragged' );
			document.documentElement.classList.add( 'wp-swiper-art-dragging' );
		}
		moveGhost( e.clientX, e.clientY );
		var target = pieceAt( e.clientX, e.clientY, kit.drag.stage );
		hover( target === kit.drag.piece ? null : target );
	} );

	document.addEventListener( 'pointerup', function () {
		if ( ! kit.drag ) {
			if ( swallow ) {
				swallow = false;
				stopNextClick();
			}
			return;
		}
		// No click after a drag (a photo's link would open).
		if ( kit.drag.moved ) {
			stopNextClick();
		}
		if ( kit.drag.moved && kit.drag.target ) {
			var pieces = [].slice.call( kit.drag.stage.querySelectorAll( ':scope > .wp-swiper-art__piece' ) );
			var from = pieces.indexOf( kit.drag.piece );
			var to = pieces.indexOf( kit.drag.target );
			var api = kit.drag.api;
			var list = api.pieces().slice();
			var swap = list[ from ];
			list[ from ] = list[ to ];
			list[ to ] = swap;
			// Content in a window (-1): the window it is in now, counted among
			// all the windows — before the repeated photos go (below), which
			// would move it up (with 10 photos never past the 11th window).
			var content = list.indexOf( -1 );
			// Each photo once; with more windows than photos (they repeat) every
			// window as it is now, so a photo dragged past the photos' number
			// stays there (content.js wpSwiperPlaces.kept()).
			list = window.wpSwiperPlaces.kept( list, api.ids.length );
			end();
			if ( content !== -1 && api.setContentWindow ) {
				api.setContentWindow( content + 1 );
			}
			api.setOrder( list );
			if ( window.parent && window.parent !== window ) {
				window.parent.postMessage( {
					wpSwiper: 'art-order',
					device: api.device(),
					ids: list.map( function ( real ) {
						return api.ids[ real ] || 0;
					} ).filter( function ( id ) {
						return id > 0;
					} )
				}, window.location.origin );
				// Content in a window moved with the photos: its window.
				if ( content !== -1 && api.contentWindow ) {
					window.parent.postMessage( { wpSwiper: 'art-content', device: api.device(), window: api.contentWindow() }, window.location.origin );
				}
			}
			return;
		}
		end();
	} );

	/*
	 * Undo / redo in the editor (admin.js calls it, as it stores them): the
	 * Art blocks shown for `state.device` take its order (photo IDs, each to
	 * the first slide with it not taken yet, as WP_Swiper_Art::orders() does)
	 * and middle circle at once. False when none did (the editor then updates
	 * the preview).
	 */
	window.wpSwiperRestoreArt = function ( state ) {
		var done = false;
		var missed = false;
		[].forEach.call( document.querySelectorAll( '.wp-swiper-art' ), function ( block ) {
			var api = block.wpSwiperArt;
			if ( ! api || ! api.setOrder || api.device() !== state.device ) {
				return;
			}
			// A photo in more windows than it has slides: its first one again.
			var order = window.wpSwiperPlaces.reals( state.order || [], api.ids );
			if ( api.setCenter && typeof state.center === 'number' && isFinite( state.center ) ) {
				api.setCenter( state.center );
			}
			// Grid shapes: its layout (none kept, the default one: the editor updates the preview).
			if ( api.setGrid && api.grid() && typeof state.cells === 'string' && window.wpSwiperArtCells ) {
				var grid = window.wpSwiperArtCells.parse( state.cells );
				var now = api.grid();
				if ( ! grid || grid.columns !== now.columns || grid.rows !== now.rows ) {
					missed = true;
					return;
				}
				api.setGrid( window.wpSwiperArtCells.number( grid ) );
				if ( block.wpSwiperArtEditor ) {
					block.wpSwiperArtEditor.selected = -1;
					block.wpSwiperArtEditor.corner = null;
					kit.refresh( block.wpSwiperArtEditor );
				}
			}
			// Content in a window: its window as it was (laid out with the order).
			if ( api.setContentWindow && state.contentWindow > 0 ) {
				api.setContentWindow( state.contentWindow );
			}
			api.setOrder( order );
			done = true;
		} );
		return done && ! missed;
	};

	document.addEventListener( 'pointercancel', end );
	document.addEventListener( 'keydown', function ( e ) {
		if ( kit.drag && e.key === 'Escape' ) {
			swallow = kit.drag.moved;
			end();
		}
	} );
	// The photos are not dragged out as files or links.
	document.addEventListener( 'dragstart', function ( e ) {
		if ( e.target.closest && e.target.closest( '.wp-swiper-art__piece' ) ) {
			e.preventDefault();
		}
	} );
}() );
