// The descriptions on the slides (cases.php described-*): under the caption,
// over the button, their links clicked, in the lightbox, and the editor's
// Placement.
const { test, expect } = require( '@playwright/test' );
const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php?case=';

for ( const name of [ 'described-button', 'described-up' ] ) {
	test( name + ': caption, description, button, all in the slide', async ( { page } ) => {
		await page.goto( FIXTURE + name );
		await expect( page.locator( '.swiper-slide-active .wp-swiper__description' ) ).toBeVisible();
		const at = await page.evaluate( () => {
			const slide = document.querySelector( '.swiper-slide-active' );
			const rect = ( s ) => slide.querySelector( s ).getBoundingClientRect();
			return { slide: slide.getBoundingClientRect(), caption: rect( '.wp-swiper__caption-text' ), text: rect( '.wp-swiper__description' ), button: rect( '.wp-swiper__button' ) };
		} );
		expect( at.caption.top ).toBeGreaterThanOrEqual( at.slide.top );
		expect( at.text.top ).toBeGreaterThanOrEqual( at.caption.bottom );
		expect( at.button.top ).toBeGreaterThanOrEqual( at.text.bottom );
		expect( at.button.bottom ).toBeLessThanOrEqual( at.slide.bottom );
		await expect( page.locator( '.wp-swiper-descriptions' ) ).toHaveCount( 0 );
	} );
}

for ( const name of [ 'described-slide', 'described-button', 'described-vertical' ] ) {
	test( name + ': a link in it is followed, no lightbox', async ( { page } ) => {
		await page.goto( FIXTURE + name );
		await page.locator( '.swiper-slide-active .wp-swiper__description a' ).click();
		await expect.poll( () => page.evaluate( () => window.location.hash ) ).toBe( '#more-1' );
		await expect( page.locator( '.wp-swiper-lightbox' ) ).toHaveCount( 0 );
	} );
}

test( 'described-slide: in the lightbox too', async ( { page } ) => {
	await page.goto( FIXTURE + 'described-slide' );
	await page.waitForSelector( '.wp-swiper--ready' );
	await page.locator( '.swiper-slide-active' ).click( { position: { x: 120, y: 30 } } );
	await expect( page.locator( '.wp-swiper-lightbox .swiper-slide-active' ) ).toContainText( 'About photo 1' );
} );
