/**
 * WP Swiper: Direction per device, for a slider that is horizontal on one
 * device and vertical on another (only then on the page, after slider.js;
 * render: trait-wp-swiper-render-direction.php). Its block gets the class,
 * style and config a slider of the device's direction has, then slider.js
 * makes it as any other. On a device of the other direction (a phone or
 * tablet turned, a window resized): the block as the page brought it, made
 * anew that way at the slide it was at, rather than Swiper's own change of
 * direction, which the effects, loop and the wider active slide do not follow.
 */
( function () {
	'use strict';

	var shared = window.wpSwiperShared;
	if ( ! shared ) {
		return;
	}

	var ATTRIBUTE = 'data-wp-swiper-turn';

	// The slides' descriptions right after the block (slider.js descriptionsBox()).
	function descriptionsOf( root ) {
		var next = root.nextElementSibling;
		return next && next.classList.contains( 'wp-swiper-descriptions' ) ? next : null;
	}

	// Not now: the lightbox is open, or a video of the slider fills the screen
	// (a phone turned to watch it): it would close with the old block.
	function busy( root ) {
		var full = document.fullscreenElement || document.webkitFullscreenElement;
		return document.documentElement.classList.contains( 'wp-swiper-lightbox-open' ) ||
			!! ( full && root.contains( full ) ) ||
			[].some.call( root.querySelectorAll( 'video' ), function ( video ) {
				return video.webkitDisplayingFullscreen;
			} );
	}

	// The real slide a slider is at.
	function currentOf( el ) {
		return el.wpSwiperController ? el.wpSwiperController.current() || 0 : 0;
	}

	// To a slide at once, without moving there.
	function show( el, index ) {
		if ( ! index || ! el.swiper || ! el.wpSwiperController ) {
			return;
		}
		var speed = el.swiper.params.speed;
		el.swiper.params.speed = 0;
		el.wpSwiperController.goTo( index );
		el.swiper.params.speed = speed;
	}

	// The old block's Swipers (the slider's and its strip of thumbnails) ended.
	// It stays in a box of its own, off the page: slider.js still measures it
	// when the window resizes.
	function retire( root ) {
		[].forEach.call( root.querySelectorAll( '.swiper' ), function ( node ) {
			if ( node.swiper ) {
				node.swiper.destroy( false, false );
			}
		} );
		if ( root.wpSwiperControls ) {
			root.wpSwiperControls.remove();
		}
		document.createElement( 'div' ).appendChild( root );
	}

	// A lazy loading script's work on the images (its src, its classes), on the
	// new block's: that script has seen only the first ones.
	function copyImages( from, to ) {
		[].forEach.call( to.querySelectorAll( 'img' ), function ( img, i ) {
			[ 'src', 'srcset', 'class' ].forEach( function ( name ) {
				if ( from[ i ] && from[ i ].hasAttribute( name ) ) {
					img.setAttribute( name, from[ i ].getAttribute( name ) );
				}
			} );
		} );
	}

	function setup( first, data ) {
		var root = first.parentNode;
		var under = descriptionsOf( root );
		// As the page brought them, before anything is made of them.
		var fresh = root.cloneNode( true );
		var freshUnder = under && under.cloneNode( true );
		var images = [].slice.call( root.querySelectorAll( 'img' ) );
		var direction = '';

		// The block of this direction, ready for slider.js (frontend.js init()).
		function dress() {
			var own = data[ direction ];
			var el = root.querySelector( '[' + ATTRIBUTE + ']' );
			root.className = own.class;
			root.setAttribute( 'style', own.style );
			el.wpSwiperTurn = true;
			el.setAttribute( 'data-wp-swiper', JSON.stringify( own.config ) );
			if ( under ) {
				under.hidden = direction === 'vertical';
			}
			return el;
		}

		function turn() {
			var next = data.directions[ shared.device() ];
			if ( next === direction || busy( root ) ) {
				return;
			}
			direction = next;
			var old = root;
			var at = currentOf( old.querySelector( '[' + ATTRIBUTE + ']' ) );
			root = fresh.cloneNode( true );
			copyImages( images, root );
			images = [].slice.call( root.querySelectorAll( 'img' ) );
			old.parentNode.replaceChild( root, old );
			if ( under ) {
				var text = freshUnder.cloneNode( true );
				under.parentNode.replaceChild( text, under );
				under = text;
			}
			retire( old );
			var el = dress();
			window.wpSwiperInit( root );
			show( el, at );
		}

		direction = data.directions[ shared.device() ];
		dress();
		window.addEventListener( 'resize', turn );
		// Once nothing keeps it from turning (busy()), after their own work.
		[ 'wpswiperlightbox', 'fullscreenchange', 'webkitfullscreenchange', 'webkitendfullscreen' ].forEach( function ( name ) {
			document.addEventListener( name, function () {
				setTimeout( turn, 50 );
			}, true );
		} );
	}

	function start() {
		[].forEach.call( document.querySelectorAll( '[' + ATTRIBUTE + ']' ), function ( el ) {
			if ( el.wpSwiperTurn ) {
				return;
			}
			try {
				setup( el, JSON.parse( el.getAttribute( ATTRIBUTE ) ) );
			} catch ( e ) {}
		} );
		// While the page loads frontend.js makes them itself, once it is there.
		if ( document.readyState !== 'loading' ) {
			window.wpSwiperInit();
		}
	}

	start();
	// WPBakery front-end editor re-renders elements without a page reload.
	if ( window.jQuery ) {
		window.jQuery( window ).on( 'vc_reload', start );
	}
}() );
