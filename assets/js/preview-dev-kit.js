/**
 * Developer mode of the preview: what its files share
 * (window.wpSwiperPreviewDev): a box and a distance's label drawn.
 */
( function () {
	'use strict';

	var kit = window.wpSwiperPreviewDev = window.wpSwiperPreviewDev || {};
	// For the files after it.
	kit.round = round;
	kit.box = box;
	kit.dimension = dimension;

	function round( value ) {
		return Math.round( value * 10 ) / 10;
	}

	// A box of the layer, at `rect` (px, relative to the layer).
	function box( layer, className, rect, label ) {
		var node = document.createElement( 'div' );
		node.className = 'wp-swiper-dev__' + className;
		node.style.left = rect.left + 'px';
		node.style.top = rect.top + 'px';
		node.style.width = rect.width + 'px';
		node.style.height = rect.height + 'px';
		if ( label ) {
			var text = document.createElement( 'span' );
			text.className = 'wp-swiper-dev__label';
			text.textContent = label;
			node.appendChild( text );
		}
		layer.appendChild( node );
	}

	// A distance's label, centred on `at` (px, relative to the layer).
	function dimension( layer, at, value ) {
		var node = document.createElement( 'span' );
		node.className = 'wp-swiper-dev__label wp-swiper-dev__dimension';
		node.style.left = at.x + 'px';
		node.style.top = at.y + 'px';
		node.textContent = value;
		layer.appendChild( node );
		return node;
	}
}() );
