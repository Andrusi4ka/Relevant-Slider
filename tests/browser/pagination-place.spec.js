// The pagination's place per device (cases.php "pagination-place",
// "pagination-place-progress"): its position, over or outside the slides
// and its offset on desktop, tablet and mobile, and again when the window
// turns into another device (slider.js paginationPlace()).
const { test, expect } = require( '@playwright/test' );

const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

async function open( page, name ) {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( 'error' === message.type() ) {
			errors.push( message.text() );
		}
	} );
	await page.goto( FIXTURE + '?case=' + name );
	await page.waitForSelector( '.wp-swiper--ready' );
	return errors;
}

// Where the pagination is: in .swiper or outside it, and its box against the slides'.
function place( page ) {
	return page.evaluate( () => {
		const root = document.querySelector( '.wp-swiper' );
		const swiper = root.querySelector( '.swiper' );
		const pager = root.querySelector( '.swiper-pagination' );
		const slides = swiper.getBoundingClientRect();
		const box = pager.getBoundingClientRect();
		return {
			inside: pager.parentNode === swiper,
			classes: [ ...root.classList ].filter( ( name ) => /^wp-swiper--pagv?-(top|bottom|left|right|center|inside|outside)$/.test( name ) ).sort(),
			fromTop: Math.round( box.top - slides.top ),
			fromBottom: Math.round( slides.bottom - box.bottom ),
			belowBy: Math.round( box.top - slides.bottom ),
			aboveBy: Math.round( slides.top - box.bottom ),
			left: Math.round( box.left - slides.left ),
			right: Math.round( slides.right - box.right ),
			filled: pager.children.length > 0,
		};
	} );
}

// The bullets' own box (the pagination itself spans the slider's width).
function bulletsBox( page ) {
	return page.evaluate( () => {
		const swiper = document.querySelector( '.wp-swiper .swiper' ).getBoundingClientRect();
		const bullets = [ ...document.querySelectorAll( '.wp-swiper .swiper-pagination-bullet' ) ].map( ( node ) => node.getBoundingClientRect() );
		return {
			left: Math.round( Math.min( ...bullets.map( ( box ) => box.left ) ) - swiper.left ),
			right: Math.round( swiper.right - Math.max( ...bullets.map( ( box ) => box.right ) ) ),
		};
	} );
}

test.describe( 'pagination place per device', () => {
	test( 'bullets: desktop, tablet and mobile each their own', async ( { page }, info ) => {
		test.skip( 'desktop' !== info.project.name, 'resizes the window itself' );
		const errors = await open( page, 'pagination-place' );

		// Desktop: over the slides, at the bottom right, 30px up.
		let now = await place( page );
		expect( now.inside ).toBe( true );
		expect( now.classes ).toEqual( [ 'wp-swiper--pag-bottom', 'wp-swiper--pag-inside', 'wp-swiper--pag-right' ] );
		expect( now.filled ).toBe( true );
		expect( now.fromBottom ).toBe( 30 );
		let bullets = await bulletsBox( page );
		expect( bullets.right ).toBeLessThan( bullets.left );

		// Tablet: over the top, centred, desktop's 30px.
		await page.setViewportSize( { width: 900, height: 800 } );
		await expect.poll( async () => ( await place( page ) ).classes ).toEqual( [ 'wp-swiper--pag-center', 'wp-swiper--pag-inside', 'wp-swiper--pag-top' ] );
		now = await place( page );
		expect( now.inside ).toBe( true );
		expect( now.fromTop ).toBe( 30 );
		bullets = await bulletsBox( page );
		expect( Math.abs( bullets.left - bullets.right ) ).toBeLessThanOrEqual( 2 );

		// Mobile: below the slides, outside them, 6px under.
		await page.setViewportSize( { width: 390, height: 800 } );
		await expect.poll( async () => ( await place( page ) ).inside ).toBe( false );
		now = await place( page );
		expect( now.classes ).toEqual( [ 'wp-swiper--pag-bottom', 'wp-swiper--pag-center', 'wp-swiper--pag-outside' ] );
		expect( now.belowBy ).toBe( 6 );

		// Back to desktop: over the slides again, the bullets still work.
		await page.setViewportSize( { width: 1280, height: 800 } );
		await expect.poll( async () => ( await place( page ) ).inside ).toBe( true );
		expect( ( await place( page ) ).fromBottom ).toBe( 30 );
		await page.locator( '.swiper-pagination-bullet' ).nth( 2 ).click();
		await expect.poll( () => page.$eval( '.swiper', ( node ) => node.swiper.realIndex ) ).toBe( 2 );
		expect( errors ).toEqual( [] );
	} );

	test( 'progress bars: outside on top for desktop, over the slides on mobile', async ( { page }, info ) => {
		const errors = await open( page, 'pagination-place-progress' );
		const now = await place( page );
		expect( now.filled ).toBe( true );
		if ( 'desktop' === info.project.name ) {
			expect( now.inside ).toBe( false );
			expect( now.classes ).toEqual( [ 'wp-swiper--pag-left', 'wp-swiper--pag-outside', 'wp-swiper--pag-top' ] );
			expect( now.aboveBy ).toBe( 16 );
		} else {
			expect( now.inside ).toBe( true );
			expect( now.classes ).toEqual( [ 'wp-swiper--pag-bottom', 'wp-swiper--pag-center', 'wp-swiper--pag-inside' ] );
			expect( now.fromBottom ).toBe( 16 );
		}
		// The bars still go to their slide.
		await page.locator( '.wp-swiper-progress__item' ).nth( 1 ).click();
		await expect.poll( () => page.$eval( '.swiper', ( node ) => node.swiper.realIndex ) ).toBe( 1 );
		expect( errors ).toEqual( [] );
	} );
} );
