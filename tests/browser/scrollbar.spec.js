// Scrollbar pagination (cases.php scrollbar*): Swiper's own, in the
// pagination's place. Its handle moves the slides and follows them; it starts
// at one end and stops at the other (no loop).
const { test, expect } = require( '@playwright/test' );
const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php?case=';

async function open( page, name ) {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	await page.goto( FIXTURE + name );
	await page.waitForSelector( '.wp-swiper--ready' );
	return errors;
}

const box = ( page, selector ) => page.locator( selector ).first().boundingBox();
const TRACK = '.wp-swiper-scroll__track';
const HANDLE = '.wp-swiper-scroll__handle';
const state = ( page ) => page.evaluate( () => {
	const swiper = document.querySelector( '.swiper' ).swiper;
	return { index: swiper.activeIndex, progress: swiper.progress, end: swiper.isEnd, loop: !! swiper.params.loop };
} );

for ( const name of [ 'scrollbar', 'scrollbar-inside', 'scrollbar-vertical', 'scrollbar-vertical-inside' ] ) {
	test( name + ': the handle moves the slides from the first to the last and back', async ( { page } ) => {
		const errors = await open( page, name );
		const along = /vertical/.test( name ) ? [ 'y', 'height', 'x', 'width' ] : [ 'x', 'width', 'y', 'height' ];
		await page.locator( TRACK ).scrollIntoViewIfNeeded();
		const track = await box( page, TRACK );
		await expect.poll( async () => ( await box( page, HANDLE ) )[ along[ 1 ] ] ).toBeGreaterThan( 5 );
		const handle = await box( page, HANDLE );
		expect( handle[ along[ 1 ] ] ).toBeLessThan( track[ along[ 1 ] ] * 0.7 );
		expect( track[ along[ 1 ] ] ).toBeGreaterThan( 200 );
		expect( await state( page ) ).toEqual( { index: 0, progress: 0, end: false, loop: false } );
		const at = ( part ) => {
			const point = {};
			point[ along[ 0 ] ] = track[ along[ 0 ] ] + track[ along[ 1 ] ] * part;
			point[ along[ 2 ] ] = track[ along[ 2 ] ] + track[ along[ 3 ] ] / 2;
			return [ point.x, point.y ];
		};
		// Dragged, the slides with it: half way before it is let go.
		await page.mouse.move( ...at( handle[ along[ 1 ] ] / track[ along[ 1 ] ] / 2 ) );
		await page.mouse.down();
		await page.mouse.move( ...at( 0.5 ), { steps: 6 } );
		const half = ( await state( page ) ).progress;
		expect( half ).toBeGreaterThan( 0.3 );
		expect( half ).toBeLessThan( 0.7 );
		await page.mouse.move( ...at( 1.2 ), { steps: 6 } );
		await page.mouse.up();
		await expect.poll( async () => ( await state( page ) ).end ).toBe( true );
		await expect.poll( async () => {
			const now = await box( page, HANDLE );
			return Math.abs( now[ along[ 0 ] ] + now[ along[ 1 ] ] - track[ along[ 0 ] ] - track[ along[ 1 ] ] );
		} ).toBeLessThan( 2 );
		// A click at the start of the line: back there.
		await page.mouse.click( ...at( 0.01 ) );
		await expect.poll( async () => ( await state( page ) ).index ).toBe( 0 );
		// The arrow moves the handle.
		await page.locator( '.swiper-button-next' ).click();
		await expect.poll( async () => ( await box( page, HANDLE ) )[ along[ 0 ] ] - track[ along[ 0 ] ] ).toBeGreaterThan( 5 );
		expect( errors ).toEqual( [] );
	} );
}

test( 'scrollbar: its place, height and colors are the pagination\'s', async ( { page } ) => {
	await open( page, 'scrollbar' );
	const look = await page.evaluate( () => {
		const track = document.querySelector( '.wp-swiper-scroll__track' );
		const slider = document.querySelector( '.swiper' ).getBoundingClientRect();
		const handle = track.querySelector( '.wp-swiper-scroll__handle' );
		const pager = track.parentNode.getBoundingClientRect();
		return {
			gap: Math.round( pager.top - slider.bottom ),
			width: Math.round( pager.width / slider.width * 100 ),
			height: handle.offsetHeight,
			color: getComputedStyle( handle ).backgroundColor,
			line: getComputedStyle( track, '::before' ).backgroundColor + ' ' + getComputedStyle( track, '::before' ).opacity,
			bullets: document.querySelectorAll( '.swiper-pagination-bullet' ).length,
		};
	} );
	expect( look ).toEqual( { gap: 40, width: 80, height: 6, color: 'rgb(17, 34, 51)', line: 'rgb(245, 118, 98) 0.3', bullets: 0 } );
} );

test( 'scrollbar-devices: on the phone only, measured once it shows', async ( { page, isMobile } ) => {
	await open( page, 'scrollbar-devices' );
	await expect( page.locator( TRACK ) ).toBeVisible( { visible: !! isMobile } );
	if ( ! isMobile ) {
		await page.setViewportSize( { width: 390, height: 800 } );
		await expect( page.locator( TRACK ) ).toBeVisible();
	}
	await expect.poll( async () => Math.round( ( await box( page, HANDLE ) ).width / ( await box( page, TRACK ) ).width * 8 ) ).toBe( 1 );
} );

test( 'scrollbar-expand: bullets in its place, the loop kept', async ( { page } ) => {
	await open( page, 'scrollbar-expand' );
	await expect( page.locator( TRACK ) ).toHaveCount( 0 );
	await expect( page.locator( '.swiper-pagination-bullet' ) ).toHaveCount( 8 );
	expect( ( await state( page ) ).loop ).toBe( true );
} );
