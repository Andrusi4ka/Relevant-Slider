/**
 * Developer mode of the preview: a collage's boxes and spaces.
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewDev = window.wpSwiperPreviewDev || {};
	var box = kit.box;
	var dimension = kit.dimension;
	var round = kit.round;
	// For the files after it.
	kit.drawCollage = drawCollage;

	// The space to each place's nearest neighbour to the right and below
	// (sharing some of its height, or width), where nothing is between.
	// Not Overlap's (`layered`): its photos lie over one another, no Gap between them.
	function drawGaps( layer, places, layered ) {
		var between = function ( a, b, across ) {
			if ( layered ) {
				return null;
			}
			var from = across ? Math.max( a.top, b.top ) : Math.max( a.left, b.left );
			var to = across ? Math.min( a.bottom, b.bottom ) : Math.min( a.right, b.right );
			var space = across ? b.left - a.right : b.top - a.bottom;
			if ( to - from < 1 || space < 0.5 ) {
				return null;
			}
			return across
				? { left: a.right, top: from, width: space, height: to - from, space: space }
				: { left: from, top: a.bottom, width: to - from, height: space, space: space };
		};
		places.forEach( function ( a ) {
			[ true, false ].forEach( function ( across ) {
				var nearest = null;
				places.forEach( function ( b ) {
					var gap = b !== a ? between( a, b, across ) : null;
					if ( gap && ( ! nearest || gap.space < nearest.space ) ) {
						nearest = gap;
					}
				} );
				if ( nearest ) {
					box( layer, 'gap', nearest );
					dimension( layer, { x: nearest.left + nearest.width / 2, y: nearest.top + nearest.height / 2 }, round( nearest.space ) );
				}
			} );
		} );
	}

	/*
	 * A collage: a layer in its grid (turned with it, Rotation; its labels
	 * upright, preview-dev.css), each place's box with its size, the space
	 * between neighbouring places (hatched, the distance on it), the grid's
	 * own box with its size (and angle); and over the block, its box with its
	 * size (a turned grid's edges cut off by it, or its corners empty).
	 */
	function drawCollage( block ) {
		var grid = block.querySelector( '.wp-swiper-collage__grid' );
		if ( ! grid ) {
			return;
		}
		var layer = grid.querySelector( ':scope > .wp-swiper-dev' );
		if ( ! layer ) {
			layer = document.createElement( 'div' );
			layer.className = 'wp-swiper-dev wp-swiper-dev--collage';
			grid.appendChild( layer );
		}
		var outer = block.querySelector( ':scope > .wp-swiper-dev' );
		if ( ! outer ) {
			outer = document.createElement( 'div' );
			outer.className = 'wp-swiper-dev wp-swiper-dev--block';
			block.appendChild( outer );
		}
		var angle = grid.wpAngle || 0;
		var places = [].slice.call( grid.querySelectorAll( ':scope > .wp-swiper-collage__cell' ) ).map( function ( cell ) {
			var left = cell.offsetLeft;
			var top = cell.offsetTop;
			return { left: left, top: top, width: cell.offsetWidth, height: cell.offsetHeight, right: left + cell.offsetWidth, bottom: top + cell.offsetHeight };
		} );
		var size = { width: grid.offsetWidth, height: grid.offsetHeight };
		var key = [ angle, size.width, size.height, block.offsetWidth, block.offsetHeight ].concat( places.map( function ( p ) {
			return [ p.left, p.top, p.width, p.height ].map( round ).join( ',' );
		} ) ).join( ';' );
		if ( layer.getAttribute( 'data-key' ) === key ) {
			return;
		}
		layer.setAttribute( 'data-key', key );
		layer.textContent = '';
		outer.textContent = '';

		drawGaps( layer, places, grid.classList.contains( 'wp-swiper-collage__grid--overlap' ) );
		places.forEach( function ( p ) {
			box( layer, 'media', p );
			dimension( layer, { x: p.left + p.width / 2, y: p.top + p.height / 2 }, round( p.width ) + ' × ' + round( p.height ) ).classList.add( 'wp-swiper-dev__size' );
		} );
		// The grid's box where it is not the block's (Fill, Fit: larger or
		// smaller, turned); the block's label says the angle and that size
		// (the box's own corner may be cut off).
		// Scattered, Freeform turned (collage.js orient(): the grid is the block,
		// turned): the box round the photos instead, turned with them.
		var inPlace = !! grid.wpInPlace;
		var other = ! inPlace && ( Math.abs( size.width - block.offsetWidth ) > 1 || Math.abs( size.height - block.offsetHeight ) > 1 );
		if ( angle && other ) {
			box( layer, 'grid', { left: 0, top: 0, width: size.width, height: size.height } );
		}
		if ( angle && inPlace && places.length ) {
			var left = Math.min.apply( null, places.map( function ( p ) {
				return p.left;
			} ) );
			var top = Math.min.apply( null, places.map( function ( p ) {
				return p.top;
			} ) );
			box( layer, 'grid', {
				left: left,
				top: top,
				width: Math.max.apply( null, places.map( function ( p ) {
					return p.right;
				} ) ) - left,
				height: Math.max.apply( null, places.map( function ( p ) {
					return p.bottom;
				} ) ) - top
			} );
		}
		box( outer, 'cell', { left: 0, top: 0, width: block.offsetWidth, height: block.offsetHeight } );
		var label = round( block.offsetWidth ) + ' × ' + round( block.offsetHeight );
		if ( angle ) {
			label += ', ' + angle + '°' + ( other ? ', laid out in ' + round( size.width ) + ' × ' + round( size.height ) : '' );
		}
		dimension( outer, { x: block.offsetWidth / 2, y: 12 }, label ).classList.add( 'wp-swiper-dev__block-size' );
	}
}() );
