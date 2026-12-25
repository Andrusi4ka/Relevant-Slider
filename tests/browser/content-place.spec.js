// Position on the slide (Caption page; cases.php placed-*): the caption, the
// description and the button as one block, at the side and height set.
const { test, expect } = require( '@playwright/test' );
const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php?case=';

// Where the active slide's texts and button are, in its box: 0 is its left or
// top edge, 1 its right or bottom one.
const place = ( page ) => page.evaluate( () => {
	const slide = document.querySelector( '.wp-swiper-slide-current, .swiper-slide-active' );
	const box = slide.getBoundingClientRect();
	const rects = [ ...slide.querySelectorAll( '.wp-swiper__caption-text, .wp-swiper__description > *, .wp-swiper__button' ) ].map( ( e ) => {
		// A paragraph's text, not its whole line.
		const range = document.createRange();
		range.selectNodeContents( e );
		return e.matches( '.wp-swiper__button' ) ? e.getBoundingClientRect() : range.getBoundingClientRect();
	} );
	const side = ( way, get ) => Math[ way ]( ...rects.map( get ) );
	const left = side( 'min', ( r ) => r.left );
	const right = side( 'max', ( r ) => r.right );
	const top = side( 'min', ( r ) => r.top );
	const bottom = side( 'max', ( r ) => r.bottom );
	return {
		left: left - box.left,
		right: box.right - right,
		top: top - box.top,
		bottom: box.bottom - bottom,
		x: ( ( left + right ) / 2 - box.left ) / box.width,
		y: ( ( top + bottom ) / 2 - box.top ) / box.height,
	};
} );

const open = async ( page, name ) => {
	await page.goto( FIXTURE + name );
	await page.waitForSelector( '.wp-swiper--ready' );
	await page.waitForTimeout( 300 );
};

test( 'left, middle: beside the arrow, the photo free on the right', async ( { page }, info ) => {
	await open( page, 'placed-left-middle' );
	const at = await place( page );
	const arrow = await page.locator( '.swiper-button-prev' ).boundingBox();
	expect( at.left ).toBeGreaterThan( arrow.x + arrow.width - ( await page.locator( '.swiper-slide-active' ).boundingBox() ).x );
	expect( at.y ).toBeCloseTo( 0.5, 1 );
	if ( 'desktop' === info.project.name ) {
		expect( at.x ).toBeLessThan( 0.45 );
	}
} );

test( 'right, top: under the pagination', async ( { page } ) => {
	await open( page, 'placed-right-top' );
	const at = await place( page );
	const pager = await page.locator( '.swiper-pagination' ).boundingBox();
	const slide = await page.locator( '.swiper-slide-active' ).boundingBox();
	expect( Math.round( at.right ) ).toBe( 24 );
	expect( at.top + slide.y ).toBeGreaterThanOrEqual( pager.y + pager.height );
	expect( at.y ).toBeLessThan( 0.5 );
} );

test( 'center, middle: in the middle both ways', async ( { page } ) => {
	await open( page, 'placed-center-middle' );
	const at = await place( page );
	expect( at.x ).toBeCloseTo( 0.5, 1 );
	expect( at.y ).toBeCloseTo( 0.5, 1 );
} );

test( 'right, bottom: a button alone', async ( { page } ) => {
	await open( page, 'placed-right-bottom' );
	// It shows on hover.
	await page.hover( '.swiper-slide-active' );
	await page.waitForTimeout( 500 );
	const at = await place( page );
	expect( Math.round( at.right ) ).toBe( 24 );
	expect( Math.round( at.bottom ) ).toBe( 36 );
} );

test( 'center, top: a vertical slider, under its arrow', async ( { page } ) => {
	await open( page, 'placed-center-top' );
	const at = await place( page );
	const arrow = await page.locator( '.swiper-button-prev' ).boundingBox();
	const slide = await page.locator( '.swiper-slide-active' ).boundingBox();
	expect( at.x ).toBeCloseTo( 0.5, 1 );
	expect( at.top + slide.y ).toBeGreaterThanOrEqual( arrow.y + arrow.height );
} );

test( 'a narrow slide\'s vertical caption keeps its left edge and bottom', async ( { page } ) => {
	await open( page, 'placed-narrow' );
	const at = await page.evaluate( () => {
		const slide = document.querySelector( '.wp-swiper-slide-current' ).nextElementSibling;
		const box = slide.getBoundingClientRect();
		const text = slide.querySelector( '.wp-swiper__caption-text' ).getBoundingClientRect();
		return { left: text.left - box.left, bottom: box.bottom - text.bottom };
	} );
	expect( at.left ).toBeLessThan( 12 );
	expect( at.bottom ).toBeLessThan( 40 );
	expect( ( await place( page ) ).y ).toBeCloseTo( 0.5, 1 );
} );
