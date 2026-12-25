/**
 * WP Swiper slider edit screen, the preview: what is done in it (a photo
 * dragged, a line between photos, sizes) kept in the fields, Shuffle and
 * Reset, and when it is drawn again. A part of admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.preview = function ( shared ) {
		if ( ! $( '.wp-swiper-preview' ).length ) {
			return;
		}
		// From the parts before this one (shared).
		var $list = shared.$list;
		var $order = shared.$order;
		var $stage = shared.$stage;
		var $update = shared.$update;
		var deviceListeners = shared.deviceListeners;
		var DEVICES = shared.DEVICES;
		var field = shared.field;
		var fitPreview = shared.fitPreview;
		var input = shared.input;
		var orderDevice = shared.orderDevice;
		var previewFrame = shared.previewFrame;
		var record = shared.record;
		var resolved = shared.resolved;
		var setByHand = shared.setByHand;
		var setCuts = shared.setCuts;
		var setMosaic = shared.setMosaic;
		var setOrder = shared.setOrder;
		var syncResponsive = shared.syncResponsive;
		var syncScreenFields = shared.syncScreenFields;
		var TEMPLATES = shared.TEMPLATES;
		var updatePreview = shared.updatePreview;

		$order.on( 'click', '.wp-swiper-shuffle', function () {
			var $input = input( 'collage_order', orderDevice() );
			var ids = $list.find( 'input[name="wp_swiper_slides[id][]"]' ).map( function () {
				return Number( this.value ) || 0;
			} ).get().filter( function ( id ) {
				return id > 0;
			} );
			var shuffled;
			var tries = 0;
			do {
				shuffled = ids.slice();
				for ( var i = shuffled.length - 1; i > 0; i-- ) {
					var j = Math.floor( Math.random() * ( i + 1 ) );
					var swap = shuffled[ i ];
					shuffled[ i ] = shuffled[ j ];
					shuffled[ j ] = swap;
				}
			} while ( shuffled.length > 1 && shuffled.join( ',' ) === $input.val() && ++tries < 10 );
			record( orderDevice(), $order.closest( '.wp-swiper-page' ).data( 'page' ) );
			setOrder( orderDevice(), shuffled );
			// Random mosaic: cuts kept on saving (keepShownMosaic) go with the
			// old order; the new one is cut afresh. Not set by hand: Shuffle
			// is locked then.
			setMosaic( orderDevice(), '' );
			updatePreview();
		} );

		// Reset: the order and the mosaic or template sizes, and that they were set by hand.
		$order.on( 'click', '.wp-swiper-order-reset', function () {
			record( orderDevice(), $order.closest( '.wp-swiper-page' ).data( 'page' ) );
			setOrder( orderDevice(), [] );
			setMosaic( orderDevice(), '' );
			setCuts( orderDevice(), '' );
			setByHand( orderDevice(), false );
			updatePreview();
		} );

		// From the preview's frame only: the order a photo dragged there made,
		// or the mosaic a line dragged there made, for the device it shows. The
		// frame shows it already: no update needed.
		window.addEventListener( 'message', function ( e ) {
			var data = e.data || {};
			if ( e.source !== previewFrame.contentWindow || DEVICES.indexOf( data.device ) === -1 ) {
				return;
			}
			if ( /^collage-(order|mosaic|scatter|free|count)$/.test( data.wpSwiper ) ) {
				record( data.device );
			}
			// Scattered: a place taken out there, one photo fewer on screen on that device.
			if ( data.wpSwiper === 'collage-count' && data.count >= 1 && data.count <= 30 ) {
				input( 'collage_count', data.device ).val( Math.round( data.count ) );
				syncResponsive( field( 'collage_count' ) );
			}
			// Content in a place dragged onto a photo there: its new place.
			if ( data.wpSwiper === 'collage-content' && data.place >= 1 && data.place <= 30 ) {
				input( 'collage_content_place', data.device ).val( Math.round( data.place ) );
				syncResponsive( field( 'collage_content_place' ) );
			}
			if ( data.wpSwiper === 'collage-order' && Array.isArray( data.ids ) ) {
				setOrder( data.device, data.ids.map( Number ).filter( function ( id ) {
					return id > 0;
				} ) );
				setByHand( data.device, true );
			} else if ( data.wpSwiper === 'collage-mosaic' && typeof data.mosaic === 'string' && /^[VH0-9.,[\]]{1,4000}$/.test( data.mosaic ) ) {
				// Checked again when saved (WP_Swiper_Settings::sanitize_mosaic(),
				// sanitize_template_cuts()): a template's sizes apart from Random mosaic's.
				if ( TEMPLATES.indexOf( data.template ) !== -1 ) {
					setCuts( data.device, data.template + ':' + data.mosaic );
				} else {
					setMosaic( data.device, data.mosaic );
				}
				setByHand( data.device, true );
			} else if ( data.wpSwiper === 'collage-scatter' && typeof data.layout === 'string' && /^[0-9.x;,TRBLao]{1,4000}$/.test( data.layout ) ) {
				// Scattered's layout, a photo's edge dragged or two photos swapped
				// there; checked again when saved (WP_Swiper_Settings::sanitize_scatter()).
				setCuts( data.device, 'scatter:' + data.layout );
				setByHand( data.device, true );
			} else if ( data.wpSwiper === 'collage-free' && typeof data.layout === 'string' && /^[0-9.,;-]{1,4000}$/.test( data.layout ) ) {
				// Freeform's layout (or Overlap's, its places with their layers), a
				// photo moved, resized or sent back there; checked again when
				// saved (WP_Swiper_Settings::sanitize_freeform()).
				setCuts( data.device, ( data.style === 'overlap' ? 'overlap:' : 'freeform:' ) + data.layout );
				setByHand( data.device, true );
			}
		} );

		/*
		 * Random mosaic with no cuts of its own: worked out on the page, it
		 * follows the block's proportions there (a narrower column, other
		 * cuts) and would differ from the preview. So on saving, the cuts the
		 * preview shows are kept for the device it shows, as a line dragged
		 * there keeps them, but not as set by hand (Shuffle still works).
		 */
		var shownMosaic = function () {
			var win = previewFrame.contentWindow;
			var block = win && win.document.querySelector( '.wp-swiper-collage' );
			var api = block && block.wpSwiperCollage;
			if ( ! api || ! api.mosaic || api.mosaic.template() !== '' ) {
				return null;
			}
			var device = api.places().device;
			if ( DEVICES.indexOf( device ) === -1 || resolved( 'collage_layout', device ) !== 'random' || resolved( 'collage_mosaic', device ) !== '' ) {
				return null;
			}
			var text = api.mosaic.serialize();
			return /^[VH0-9.,[\]]{1,4000}$/.test( text ) ? { device: device, text: text } : null;
		};
		var keepShownMosaic = function () {
			if ( $( '#wp-swiper-effect' ).val() !== 'collage' ) {
				return;
			}
			try {
				var shown = shownMosaic();
				if ( shown ) {
					setMosaic( shown.device, shown.text );
				}
			} catch ( e ) {}
		};
		// Before the form's own submit handlers (capture), which write each
		// effect's Layout values out from these fields.
		var $postForm = $( '#post' );
		if ( $postForm.length ) {
			$postForm[ 0 ].addEventListener( 'submit', keepShownMosaic, true );
		}

		// Art (apart from the collage above): the order a photo dragged onto
		// another piece in the preview made, for the device it shows, kept in
		// the hidden art_order values (class-wp-swiper-art.php). No update needed.
		// And the Ring's middle circle size its edge dragged there made (art_ring_center).
		window.addEventListener( 'message', function ( e ) {
			var data = e.data || {};
			if ( e.source !== previewFrame.contentWindow || DEVICES.indexOf( data.device ) === -1 ) {
				return;
			}
			var suffix = data.device === 'desktop' ? '' : '_' + data.device;
			if ( data.wpSwiper === 'art-order' || data.wpSwiper === 'art-center' || data.wpSwiper === 'art-cells' ) {
				record( data.device );
			}
			// Grid shapes: the layout drawn there (one for every device; checked again when saved).
			if ( data.wpSwiper === 'art-cells' && typeof data.cells === 'string' && data.cells.length <= 2000 ) {
				$( '#wp-swiper-art_cells' ).val( data.cells );
				return;
			}
			if ( data.wpSwiper === 'art-order' && Array.isArray( data.ids ) ) {
				$( '#wp-swiper-art_order' + suffix ).val( data.ids.map( Number ).filter( function ( id ) {
					return id > 0;
				} ).join( ',' ) );
			} else if ( data.wpSwiper === 'art-content' && data.window >= 1 && data.window <= 100 ) {
				// SVG shape, Content in a window dragged onto another window (with
				// the order just before it: one step back with Undo).
				input( 'art_content_window', data.device ).val( Math.round( data.window ) );
				syncResponsive( field( 'art_content_window' ) );
			} else if ( data.wpSwiper === 'art-center' && isFinite( data.center ) ) {
				// Checked again when saved (20–75).
				$( '#wp-swiper-art_ring_center' + suffix ).val( Math.round( Math.max( 20, Math.min( 75, Number( data.center ) ) ) * 10 ) / 10 );
			}
		} );

		// Changes since the last update: the button says so.
		$( '#wp-swiper-slides, #wp-swiper-settings' ).on( 'input change', 'input, select', function () {
			$update.addClass( 'is-stale' );
		} );
		$list.on( 'sortupdate', function () {
			$update.addClass( 'is-stale' );
		} );

		// Another device: the frame takes its size; the slider follows by itself.
		deviceListeners.push( fitPreview );
		// And the screen size fields show its size of one's own.
		deviceListeners.push( syncScreenFields );
		syncScreenFields();

		$( window ).on( 'resize', fitPreview );
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( fitPreview ).observe( $stage[ 0 ] );
		}
		fitPreview();
		updatePreview();
	};
}( jQuery ) );
