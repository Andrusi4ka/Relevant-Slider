// The button and the description shown on hover (cases.php reveal-*): hidden
// until the pointer is on the slide, the caption moving up for them; on a
// phone they always show; the keyboard's focus shows them too.
const { test, expect } = require( '@playwright/test' );
const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php?case=';

// A photo in the middle of the screen with a button: what of it shows now.
const look = ( page ) => page.evaluate( () => {
	const boxes = [ ...document.querySelectorAll( '.swiper-slide, .wp-swiper-art__piece' ) ].filter( ( n ) => n.querySelector( '.wp-swiper__reveal' ) && ! n.hidden );
	const slide = document.querySelector( '.wp-swiper-slide-current, .swiper-slide-active' ) || boxes.find( ( n ) => {
		const r = n.querySelector( '.wp-swiper__caption-text, .wp-swiper-art__caption-text' ).getBoundingClientRect();
		return r.width && n.contains( document.elementFromPoint( r.left + r.width / 2, r.top - 8 ) );
	} );
	const reveal = slide.querySelector( '.wp-swiper__reveal' );
	const caption = slide.querySelector( '.wp-swiper__caption-text, .wp-swiper-art__caption-text' );
	const block = slide.querySelector( '.wp-swiper__caption, .wp-swiper-art__caption' );
	const at = ( caption || slide ).getBoundingClientRect();
	return {
		opacity: Number( getComputedStyle( reveal ).opacity ) * Number( getComputedStyle( block ).opacity ),
		height: reveal.getBoundingClientRect().height,
		top: at.top,
		x: at.left + at.width / 2,
		y: caption ? at.top - 8 : at.top + at.height / 2,
	};
} );

for ( const name of [ 'reveal-slide', 'reveal-alone', 'reveal-flip', 'reveal-expand', 'reveal-turned', 'reveal-art' ] ) {
	test( name + ': shown with the pointer on the photo', async ( { page, isMobile } ) => {
		await page.goto( FIXTURE + name );
		await page.waitForTimeout( 800 );
		if ( 'reveal-flip' === name ) {
			// A turned one: its face still takes the pointer.
			await page.evaluate( () => document.querySelector( '.swiper' ).swiper.slideTo( 2, 0 ) );
			await page.waitForTimeout( 400 );
		}
		const before = await look( page );
		if ( isMobile ) {
			expect( before.opacity ).toBe( 1 );
			expect( before.height ).toBeGreaterThan( 20 );
			return;
		}
		expect( before.opacity ).toBe( 0 );
		await page.mouse.move( before.x, before.y );
		await expect.poll( async () => ( await look( page ) ).opacity ).toBe( 1 );
		await page.waitForTimeout( 400 );
		const on = await look( page );
		expect( on.height ).toBeGreaterThan( 20 );
		if ( 'reveal-slide' === name ) {
			expect( before.height ).toBe( 0 );
			expect( on.top ).toBeLessThan( before.top - 40 );
		}
		await page.mouse.move( 2, 2 );
		await expect.poll( async () => ( await look( page ) ).opacity ).toBe( 0 );
	} );
}

test( 'reveal-lanes: every lane\'s photos hide theirs until hovered', async ( { page, isMobile } ) => {
	await page.goto( FIXTURE + 'reveal-lanes' );
	await page.waitForTimeout( 800 );
	const shown = await page.evaluate( () => [ ...document.querySelectorAll( '.wp-swiper__reveal' ) ].filter( ( n ) => getComputedStyle( n ).opacity === '1' ).length );
	if ( isMobile ) {
		expect( shown ).toBeGreaterThan( 0 );
	} else {
		expect( shown ).toBe( 0 );
	}
} );

test( 'reveal-slide: the keyboard shows it, and the button is clicked', async ( { page, isMobile } ) => {
	test.skip( isMobile, 'no keyboard' );
	await page.goto( FIXTURE + 'reveal-slide' );
	await page.waitForTimeout( 800 );
	for ( let i = 0; i < 12 && ! await page.evaluate( () => document.activeElement.matches( '.swiper-slide-active .wp-swiper__button' ) ); i++ ) {
		await page.keyboard.press( 'Tab' );
	}
	await expect.poll( async () => ( await look( page ) ).opacity ).toBe( 1 );
	await page.locator( '.swiper-slide-active .wp-swiper__button' ).click();
	await expect.poll( () => page.evaluate( () => window.location.hash ) ).toBe( '#button-1' );
} );
