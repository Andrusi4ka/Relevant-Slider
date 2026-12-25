// Drift (cases.php "drift", "drift-reverse"): as many photos in view as set,
// the near ones larger and faster, every photo in turn, copies hidden from
// screen readers, hover and the lightbox slow or stop them, reduced motion
// keeps them still, and Swiper is not loaded.
const { test, expect } = require( '@playwright/test' );

const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

async function open( page, name ) {
	const errors = [];
	const files = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( 'error' === message.type() ) {
			errors.push( message.text() );
		}
	} );
	page.on( 'request', ( request ) => files.push( request.url() ) );
	await page.goto( FIXTURE + '?case=' + name );
	await page.waitForSelector( '.wp-swiper--effect-drift.wp-swiper--ready .wp-swiper-drift__stage .swiper-slide' );
	return { errors, files };
}

// Each photo on the stage, in its place there: where it is along the block now, its size,
// which slide, and its own mark (one that came back in at the other end is a new node).
function photos( page ) {
	return page.$$eval( '.wp-swiper-drift__stage > .swiper-slide', ( list ) => list.map( ( node ) => {
		const m = new DOMMatrix( getComputedStyle( node ).transform );
		node.testMark = node.testMark || ( window.testMarks = ( window.testMarks || 0 ) + 1 );
		return {
			mark: node.testMark,
			x: m.m41,
			width: node.offsetWidth,
			height: node.offsetHeight,
			index: Number( node.getAttribute( 'data-wp-swiper-index' ) ),
			hidden: 'true' === node.getAttribute( 'aria-hidden' ),
		};
	} ) );
}

// How far each photo goes in `ms` (one that came back in at the other end left out: null).
// Read and timed in the page: a busy computer makes a pause longer, not the photos faster.
function steps( page, ms ) {
	return page.evaluate( async ( wait ) => {
		const nodes = () => [].slice.call( document.querySelectorAll( '.wp-swiper-drift__stage > .swiper-slide' ) );
		const at = ( node ) => new DOMMatrix( getComputedStyle( node ).transform ).m41;
		const frame = () => new Promise( requestAnimationFrame );
		const start = await frame();
		const before = nodes().map( ( node ) => ( { node, x: at( node ) } ) );
		await new Promise( ( done ) => setTimeout( done, wait ) );
		const share = wait / ( ( await frame() ) - start );
		return nodes().map( ( node, i ) => ( before[ i ] && node === before[ i ].node ? ( at( node ) - before[ i ].x ) * share : null ) );
	}, ms );
}

test.describe( 'drifting', () => {
	test.use( { contextOptions: { reducedMotion: 'no-preference' } } );

	test( 'no Swiper, as many as set, the near ones larger and faster, right to left', async ( { page } ) => {
		const { errors, files } = await open( page, 'drift' );
		expect( errors ).toEqual( [] );
		expect( files.some( ( url ) => /\/drift\.js/.test( url ) ) ).toBe( true );
		expect( files.some( ( url ) => /swiper-bundle/.test( url ) ) ).toBe( false );

		// 6 of the 10 photos, in their order (not shuffled), each once.
		const list = await photos( page );
		expect( list.map( ( photo ) => photo.index ) ).toEqual( [ 0, 1, 2, 3, 4, 5 ] );
		expect( list.some( ( photo ) => photo.hidden ) ).toBe( false );
		// Depth: sizes differ.
		const widths = list.map( ( photo ) => photo.width );
		expect( Math.max( ...widths ) / Math.min( ...widths ) ).toBeGreaterThan( 1.2 );

		const moved = await steps( page, 500 );
		const pairs = moved.map( ( step, i ) => ( { step, width: list[ i ].width } ) ).filter( ( pair ) => null !== pair.step );
		expect( pairs.length ).toBeGreaterThanOrEqual( 4 );
		// All to the left.
		pairs.forEach( ( pair ) => expect( pair.step ).toBeLessThan( -5 ) );
		// The largest one faster than the smallest.
		pairs.sort( ( a, b ) => a.width - b.width );
		expect( Math.abs( pairs[ pairs.length - 1 ].step ) ).toBeGreaterThan( Math.abs( pairs[ 0 ].step ) );
	} );

	test( 'every photo in turn: one that drifts out comes back as the next', async ( { page } ) => {
		await open( page, 'drift' );
		await expect.poll( async () => ( await photos( page ) ).some( ( photo ) => photo.index >= 6 ) ).toBe( true );
		// Still each once on the stage (10 photos, 6 in view).
		const list = await photos( page );
		expect( new Set( list.map( ( photo ) => photo.index ) ).size ).toBe( 6 );
	} );

	test( 'hover slows them down, the lightbox stops them', async ( { page }, testInfo ) => {
		test.skip( 'mobile' === testInfo.project.name, 'A mouse.' );
		await open( page, 'drift' );
		const fast = ( await steps( page, 400 ) ).filter( ( step ) => null !== step );

		// Over the photo nearest the middle of the block, the pointer following it while they slow down.
		const mark = await page.evaluate( () => {
			const block = document.querySelector( '.wp-swiper-drift' ).getBoundingClientRect();
			const middle = block.left + block.width / 2;
			const nodes = [].slice.call( document.querySelectorAll( '.wp-swiper-drift__stage > .swiper-slide' ) );
			const away = ( node ) => Math.abs( node.getBoundingClientRect().left + node.offsetWidth / 2 - middle );
			nodes.sort( ( a, b ) => away( a ) - away( b ) );
			nodes[ 0 ].testFollow = true;
			return true;
		} );
		expect( mark ).toBe( true );
		for ( let i = 0; i < 12; i++ ) {
			const point = await page.evaluate( () => {
				const block = document.querySelector( '.wp-swiper-drift' ).getBoundingClientRect();
				const node = [].find.call( document.querySelectorAll( '.wp-swiper-drift__stage > .swiper-slide' ), ( one ) => one.testFollow );
				const box = node.getBoundingClientRect();
				return { x: box.left + box.width / 2, y: Math.min( Math.max( box.top + box.height / 2, block.top + 10 ), block.bottom - 10 ) };
			} );
			await page.mouse.move( point.x, point.y );
			await page.waitForTimeout( 100 );
		}
		const slow = ( await steps( page, 400 ) ).filter( ( step ) => null !== step );
		const mean = ( list ) => list.reduce( ( sum, step ) => sum + Math.abs( step ), 0 ) / list.length;
		expect( mean( slow ) ).toBeLessThan( mean( fast ) * 0.7 );
		await page.mouse.move( 0, 0 );

		// A photo clicked: the lightbox with each photo once, from the one clicked; they wait.
		const photo = page.locator( '.wp-swiper-drift__stage > .swiper-slide' ).nth( 2 );
		const index = Number( await photo.getAttribute( 'data-wp-swiper-index' ) );
		await photo.dispatchEvent( 'click' );
		await expect( page.locator( '.wp-swiper-lightbox' ) ).toBeVisible();
		await expect( page.locator( '.wp-swiper-lightbox__counter' ) ).toHaveText( ( index + 1 ) + ' / 10' );
		expect( ( await steps( page, 300 ) ).every( ( step ) => 0 === step ) ).toBe( true );
		await page.keyboard.press( 'Escape' );
		await expect( page.locator( '.wp-swiper-lightbox' ) ).toHaveCount( 0 );
		await expect.poll( async () => ( await steps( page, 200 ) ).some( ( step ) => step && step < 0 ) ).toBe( true );
	} );

	test( 'left to right, one size, square, as many as set for the device, copies hidden', async ( { page }, testInfo ) => {
		const { errors } = await open( page, 'drift-reverse' );
		expect( errors ).toEqual( [] );
		const list = await photos( page );
		// 8 in view (4 on a phone) of 6 photos: those past the 6 shown again, hidden from screen readers.
		const mobile = 'mobile' === testInfo.project.name;
		expect( list.length ).toBe( mobile ? 4 : 8 );
		expect( list.filter( ( photo ) => photo.hidden ).length ).toBe( mobile ? 0 : 2 );
		// Depth 0: all alike; 1:1.
		list.forEach( ( photo ) => {
			expect( photo.width ).toBeCloseTo( list[ 0 ].width, 0 );
			expect( photo.width / photo.height ).toBeCloseTo( 1, 1 );
		} );
		( await steps( page, 400 ) ).filter( ( step ) => null !== step ).forEach( ( step ) => expect( step ).toBeGreaterThan( 5 ) );
	} );
} );

test.describe( 'reduced motion', () => {
	// A context option (playwright.config.js's top-level reducedMotion is not applied).
	test.use( { contextOptions: { reducedMotion: 'reduce' } } );

	test( 'the photos stand still, all placed', async ( { page } ) => {
		const { errors } = await open( page, 'drift' );
		expect( errors ).toEqual( [] );
		expect( ( await photos( page ) ).length ).toBe( 6 );
		expect( ( await steps( page, 400 ) ).every( ( step ) => 0 === step ) ).toBe( true );
	} );
} );
