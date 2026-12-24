// Expand active: the slides in view fill the slider exactly, the current one
// wider, from the first slide on, also in a loop and after the window's size
// has changed (slider.js expandOptions(): Swiper's own sizes made to fit).
const { test, expect } = require( '@playwright/test' );
const path = require( 'path' );

const fixture = '/wp-content/plugins/' + path.basename( path.resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

// The slides in view, from the left: which one, its width, "*" the current.
function shown( page ) {
	return page.evaluate( () => {
		const slider = document.querySelector( '[data-wp-swiper]' );
		const box = slider.getBoundingClientRect();
		return [].slice.call( slider.querySelectorAll( '.swiper-slide' ) )
			.map( ( slide ) => ( { slide, at: slide.getBoundingClientRect() } ) )
			.filter( ( { at } ) => at.right > box.left + 2 && at.left < box.right - 2 )
			.sort( ( a, b ) => a.at.left - b.at.left )
			.map( ( { slide, at } ) => slide.dataset.wpSwiperIndex + ( /current/.test( slide.className ) ? '*' : '' ) + ' ' + Math.round( at.width / box.width * 100 ) );
	} );
}

test.skip( ( { isMobile } ) => isMobile, 'the window is resized on a desktop' );

for ( const name of [ 'expand', 'expand-loop' ] ) {
	test( name + ': starts at the first slide, the arrow makes the next one current', async ( { page } ) => {
		await page.goto( fixture + '?case=' + name, { waitUntil: 'domcontentloaded' } );
		await expect.poll( async () => ( await shown( page ) ).map( ( slide ) => slide.split( ' ' )[ 0 ] ) ).toEqual( [ '0*', '1', '2', '3', '4' ] );
		await page.click( '.swiper-button-next' );
		await expect.poll( async () => ( await shown( page ) ).map( ( slide ) => slide.split( ' ' )[ 0 ] ) ).toEqual( [ '0', '1*', '2', '3', '4' ] );
	} );
}

test( 'expand-loop: its sizes follow the window', async ( { page } ) => {
	await page.goto( fixture + '?case=expand-loop', { waitUntil: 'domcontentloaded' } );
	const widths = async () => ( await shown( page ) ).map( ( slide ) => Number( slide.split( ' ' )[ 1 ] ) );
	await expect.poll( widths ).toEqual( [ 40, 13, 13, 13, 13 ] );
	await page.setViewportSize( { width: 390, height: 844 } );
	await expect.poll( widths ).toEqual( [ 60, 18, 18 ] );
	await page.setViewportSize( { width: 1280, height: 800 } );
	await expect.poll( widths ).toEqual( [ 40, 13, 13, 13, 13 ] );
} );
