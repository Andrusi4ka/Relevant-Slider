// "Always show the description" (Description page; cases.php always-*): there
// without a hover, on the active slide only beside a wider one; the button
// still on hover.
const { test, expect } = require( '@playwright/test' );
const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php?case=';

// How much of a part of the current slide, or of the one after it, shows.
const shown = ( page, part, next ) => page.evaluate( ( [ selector, after ] ) => {
	const current = document.querySelector( '.wp-swiper-slide-current, .swiper-slide-active' );
	let node = ( after ? current.nextElementSibling : current ).querySelector( selector );
	let opacity = node.checkVisibility( { checkVisibilityCSS: true } ) ? 1 : 0;
	const box = node.closest( '.wp-swiper__reveal' );
	if ( box && box.offsetHeight < 10 ) {
		opacity = 0;
	}
	for ( ; node && ! node.matches( '.swiper-slide' ); node = node.parentElement ) {
		opacity *= Number( getComputedStyle( node ).opacity );
	}
	return opacity;
}, [ part, next ] );

for ( const name of [ 'always-slide', 'always-alone', 'always-narrow' ] ) {
	test( name + ': the description stays, the button on hover', async ( { page, isMobile } ) => {
		await page.goto( FIXTURE + name );
		await page.waitForSelector( '.wp-swiper--ready' );
		await expect.poll( () => shown( page, '.wp-swiper__description' ) ).toBe( 1 );
		await expect.poll( () => shown( page, '.wp-swiper__button-row' ) ).toBe( isMobile ? 1 : 0 );
		if ( 'always-narrow' === name ) {
			await expect.poll( () => shown( page, '.wp-swiper__description', true ) ).toBe( 0 );
		}
		if ( isMobile ) {
			return;
		}
		await page.locator( '.wp-swiper-slide-current, .swiper-slide-active' ).first().hover( { position: { x: 60, y: 60 } } );
		await expect.poll( () => shown( page, '.wp-swiper__button-row' ) ).toBe( 1 );
		expect( await shown( page, '.wp-swiper__description' ) ).toBe( 1 );
		await page.mouse.move( 2, 2 );
		await expect.poll( () => shown( page, '.wp-swiper__button-row' ) ).toBe( 0 );
		expect( await shown( page, '.wp-swiper__description' ) ).toBe( 1 );
	} );
}
