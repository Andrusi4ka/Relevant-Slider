// A background with "Show arrows and pagination" (cases.php
// "background-controls"): its arrows and pagination in a layer over the
// block's content (frontend.js controlsLayer()), clickable through content
// that covers the whole block, the pagination where it is set; the slides
// themselves still behind the content.
const { test, expect } = require( '@playwright/test' );

const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

test( 'background: arrows and pagination over the content work', async ( { page } ) => {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( 'error' === message.type() ) {
			errors.push( message.text() );
		}
	} );
	await page.goto( FIXTURE + '?case=background-controls' );
	await page.waitForSelector( '.wp-swiper--ready' );

	// Content as a page builder's row has it: over the whole block.
	await page.evaluate( () => {
		const block = document.querySelector( '.fixture-bg' );
		const cover = document.createElement( 'div' );
		cover.className = 'fixture-cover';
		cover.style.cssText = 'position:absolute;inset:0;';
		block.insertBefore( cover, block.querySelector( '.wp-swiper-bg-controls' ) );
	} );

	const layout = await page.evaluate( () => {
		const block = document.querySelector( '.fixture-bg' );
		const layer = block.querySelector( ':scope > .wp-swiper-bg-controls' );
		const slider = block.querySelector( ':scope > .wp-swiper--background' );
		const pager = layer && layer.querySelector( '.swiper-pagination' );
		const box = block.getBoundingClientRect();
		const bullets = pager ? [ ...pager.querySelectorAll( '.swiper-pagination-bullet' ) ].map( ( node ) => node.getBoundingClientRect() ) : [];
		return {
			layer: !! layer,
			last: block.lastElementChild === layer,
			sliderFirst: block.firstElementChild === slider,
			arrows: layer ? layer.querySelectorAll( '.swiper-button-prev, .swiper-button-next' ).length : 0,
			leftInSlider: slider.querySelectorAll( '.swiper-button-prev, .swiper-button-next, .swiper-pagination' ).length,
			bullets: bullets.length,
			// Bottom right, 24px up.
			fromBottom: pager ? Math.round( box.bottom - pager.getBoundingClientRect().bottom ) : null,
			right: bullets.length ? bullets[ bullets.length - 1 ].right > box.left + box.width * 0.6 : null,
		};
	} );
	expect( layout ).toEqual( { layer: true, last: true, sliderFirst: true, arrows: 2, leftInSlider: 0, bullets: 4, fromBottom: 24, right: true } );

	// The arrow and the bullets get the click, not the content over the slides.
	const realIndex = () => page.$eval( '.wp-swiper--background .swiper', ( node ) => node.swiper.realIndex );
	const start = await realIndex();
	await page.locator( '.wp-swiper-bg-controls .swiper-button-next' ).click();
	await expect.poll( realIndex ).toBe( ( start + 1 ) % 4 );
	await page.locator( '.wp-swiper-bg-controls .swiper-pagination-bullet' ).nth( 3 ).click();
	await expect.poll( realIndex ).toBe( 3 );
	// Elsewhere the content takes the click (the layer lets it through).
	const box = await page.locator( '.fixture-bg' ).boundingBox();
	const hit = await page.evaluate( ( [ x, y ] ) => document.elementFromPoint( x, y ).className, [ box.x + box.width * 0.3, box.y + box.height * 0.3 ] );
	expect( hit ).toBe( 'fixture-cover' );
	expect( errors ).toEqual( [] );
} );
