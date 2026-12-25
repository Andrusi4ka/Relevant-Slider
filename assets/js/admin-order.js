/**
 * WP Swiper slider edit screen: Collage's Order field (each device's photo
 * order, sizes and cuts, kept in hidden inputs) and its buttons. A part of
 * admin.js, run by it (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.order = function ( shared ) {
		if ( ! $( '.wp-swiper-preview' ).length ) {
			return;
		}
		// From the parts before this one (shared).
		var deviceListeners = shared.deviceListeners;
		var field = shared.field;
		var i18n = shared.i18n;
		var syncResponsive = shared.syncResponsive;

		/*
		 * Collage order (the Order field): the photos' IDs per device, the first
		 * ones in the first places. For the device the field shows: Shuffle sets
		 * one at random, Reset clears it (back to the larger screen's; desktop:
		 * the shuffle number's), and a photo dragged onto another place in the
		 * preview (preview-collage.js) sends the order it made. Shown right away.
		 */
		var $order = field( 'collage_order' );
		shared.$order = $order;
		var orderDevice = function () {
			return $order.find( '.wp-swiper-devices__btn.is-active' ).data( 'device' ) || shared.currentDevice;
		};
		shared.orderDevice = orderDevice;
		// The field keeps three values per device: the order, the mosaic sizes
		// and whether either was set by hand in the preview ("1").
		var input = function ( name, device ) {
			return $( '#wp-swiper-' + name + ( device === 'desktop' ? '' : '_' + device ) );
		};
		shared.input = input;
		var $shuffle = $order.find( '.wp-swiper-shuffle' );
		var $reset = $order.find( '.wp-swiper-order-reset' );

		/*
		 * For the device the field shows: Reset only while it has an order or
		 * sizes of its own (there is something to go back from); Shuffle not
		 * while they were set by hand (it would undo that without a word).
		 */
		var syncOrderButtons = function () {
			var device = orderDevice();
			var own = input( 'collage_order', device ).val() !== '' || input( 'collage_mosaic', device ).val() !== '' || input( 'collage_cuts', device ).val() !== '';
			var byHand = own && input( 'collage_manual', device ).val() === '1';
			$shuffle.prop( 'disabled', byHand ).attr( 'title', byHand ? i18n.shuffleLocked || '' : '' );
			$reset.prop( 'disabled', ! own ).attr( 'title', own ? '' : i18n.resetNothing || '' );
		};
		shared.syncOrderButtons = syncOrderButtons;
		var setOrder = function ( device, ids ) {
			input( 'collage_order', device ).val( ids.join( ',' ) );
			syncResponsive( $order );
			syncOrderButtons();
		};
		shared.setOrder = setOrder;
		var setMosaic = function ( device, text ) {
			input( 'collage_mosaic', device ).val( text );
			syncResponsive( $order );
			syncOrderButtons();
		};
		shared.setMosaic = setMosaic;
		// A template's sizes: "feature-left:V0.7[...]" (WP_Swiper_Settings::sanitize_template_cuts()).
		var setCuts = function ( device, text ) {
			input( 'collage_cuts', device ).val( text );
			syncResponsive( $order );
			syncOrderButtons();
		};
		shared.setCuts = setCuts;
		var setByHand = function ( device, on ) {
			input( 'collage_manual', device ).val( on ? '1' : '' );
			syncResponsive( $order );
			syncOrderButtons();
		};
		shared.setByHand = setByHand;

		// Another device shown in the field (its own icons): its buttons, once
		// the field has switched. The field follows the preview's device, so
		// the buttons are those of the collage in view.
		var showOrderDevice = function ( device ) {
			$order.find( '.wp-swiper-devices__btn[data-device="' + device + '"]' ).trigger( 'click' );
		};
		$order.on( 'click', '.wp-swiper-devices__btn', function () {
			setTimeout( syncOrderButtons );
		} );
		deviceListeners.push( showOrderDevice );
		showOrderDevice( shared.currentDevice );
		syncOrderButtons();
	};
}( jQuery ) );
