// Pagination per device (cases.php "pagination-devices"): bullets on
// desktop, Progress bars on tablet, none on mobile; each built once, only
// the device's shown, again when the window turns into another device
// (slider.js paginate()).
const { test, expect } = require( '@playwright/test' );

const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

function shown( page ) {
	return page.evaluate( () => [ ...document.querySelectorAll( '.wp-swiper .swiper-pagination' ) ]
		.filter( ( node ) => getComputedStyle( node ).display !== 'none' && node.getBoundingClientRect().height > 0 )
		.map( ( node ) => node.getAttribute( 'data-wp-swiper-pagination' ) ) );
}

test( 'each device its pagination', async ( { page }, info ) => {
	test.skip( 'desktop' !== info.project.name, 'resizes the window itself' );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( 'error' === message.type() ) {
			errors.push( message.text() );
		}
	} );
	await page.goto( FIXTURE + '?case=pagination-devices' );
	await page.waitForSelector( '.wp-swiper--ready' );

	// One of each type in use: bullets and bars.
	expect( await page.locator( '.wp-swiper .swiper-pagination' ).count() ).toBe( 2 );
	expect( await shown( page ) ).toEqual( [ 'bullets' ] );
	await expect( page.locator( '.swiper-pagination-bullet' ) ).toHaveCount( 4 );
	await page.locator( '.swiper-pagination-bullet' ).nth( 2 ).click();
	const realIndex = () => page.$eval( '.wp-swiper .swiper', ( node ) => node.swiper.realIndex );
	await expect.poll( realIndex ).toBe( 2 );

	// Tablet: the bars, the current one the same slide.
	await page.setViewportSize( { width: 900, height: 800 } );
	await expect.poll( () => shown( page ) ).toEqual( [ 'progress' ] );
	await expect( page.locator( '.wp-swiper-progress__item.is-current' ) ).toHaveAttribute( 'data-index', '2' );
	await page.locator( '.wp-swiper-progress__item' ).nth( 1 ).click();
	await expect.poll( realIndex ).toBe( 1 );

	// Mobile: none.
	await page.setViewportSize( { width: 390, height: 800 } );
	await expect.poll( () => shown( page ) ).toEqual( [] );

	// Desktop again: the bullets, on the slide shown.
	await page.setViewportSize( { width: 1280, height: 800 } );
	await expect.poll( () => shown( page ) ).toEqual( [ 'bullets' ] );
	await expect( page.locator( '.swiper-pagination-bullet' ).nth( 1 ) ).toHaveClass( /swiper-pagination-bullet-active/ );
	expect( errors ).toEqual( [] );
} );

test( 'a phone opens with no pagination', async ( { page }, info ) => {
	test.skip( 'mobile' !== info.project.name, 'the phone size' );
	await page.goto( FIXTURE + '?case=pagination-devices' );
	await page.waitForSelector( '.wp-swiper--ready' );
	expect( await shown( page ) ).toEqual( [] );
} );
