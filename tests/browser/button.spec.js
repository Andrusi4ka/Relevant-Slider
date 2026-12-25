// The slides' buttons (cases.php button-*): where they sit, a click on one
// follows the slide's link, as one on the photo does.
const { test, expect } = require( '@playwright/test' );

const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php?case=';

async function open( page, name ) {
	await page.goto( FIXTURE + name );
	await page.waitForLoadState( 'load' );
	await page.waitForTimeout( 600 );
}

// The first button in view that a click on its middle would reach.
const clickable = ( page ) => page.evaluate( () => {
	const all = [ ...document.querySelectorAll( '.wp-swiper__button' ) ];
	for ( const button of all ) {
		const box = button.getBoundingClientRect();
		const x = box.left + box.width / 2;
		const y = box.top + box.height / 2;
		const hit = box.width && document.elementFromPoint( x, y );
		if ( hit && button.contains( hit ) ) {
			return { x, y, href: button.getAttribute( 'href' ) };
		}
	}
	return null;
} );

for ( const name of [ 'button-slide', 'button-fade', 'button-cube', 'button-cards', 'button-expand', 'button-collage', 'button-turned', 'button-lanes', 'button-drift', 'button-art' ] ) {
	test( name + ': a click on the button follows the slide\'s link', async ( { page } ) => {
		await open( page, name );
		// Lanes and Drift move: found and clicked at once, until one lands.
		await expect.poll( async () => {
			const at = await clickable( page );
			if ( at ) {
				await page.mouse.click( at.x, at.y );
			}
			return page.evaluate( () => window.location.hash );
		} ).toMatch( /^#button-\d$/ );
		await expect( page.locator( '.wp-swiper-lightbox' ) ).toHaveCount( 0 );
	} );
}

test( 'button-cube: a turned cube, the active slide\'s button', async ( { page } ) => {
	await open( page, 'button-cube' );
	await page.evaluate( () => document.querySelector( '.swiper' ).swiper.slideTo( 2, 0 ) );
	await page.waitForTimeout( 400 );
	const at = await page.evaluate( () => {
		const box = document.querySelector( '.swiper-slide-active .wp-swiper__button' ).getBoundingClientRect();
		return { x: box.left + box.width / 2, y: box.top + box.height / 2 };
	} );
	await page.mouse.click( at.x, at.y );
	await expect.poll( () => page.evaluate( () => window.location.hash ) ).toBe( '#button-3' );
	await expect( page.locator( '.wp-swiper-lightbox' ) ).toHaveCount( 0 );
} );

test( 'button-slide: under the caption, in the slide, WoodMart\'s round Default', async ( { page } ) => {
	await open( page, 'button-slide' );
	const it = await page.evaluate( () => {
		const slide = document.querySelector( '.swiper-slide-active' );
		const rect = ( s ) => slide.querySelector( s ).getBoundingClientRect();
		const style = getComputedStyle( slide.querySelector( '.wp-swiper__button' ) );
		return { text: rect( '.wp-swiper__caption-text' ).bottom, top: rect( '.wp-swiper__button' ).top, bottom: rect( '.wp-swiper__button' ).bottom, slide: slide.getBoundingClientRect().bottom, height: rect( '.wp-swiper__button' ).height, radius: style.borderTopLeftRadius, color: style.color, background: style.backgroundColor };
	} );
	expect( it.top ).toBeGreaterThanOrEqual( it.text );
	expect( it.bottom ).toBeLessThan( it.slide );
	expect( it.height ).toBe( 42 );
	expect( it.radius ).toBe( '35px' );
	expect( it.color ).toBe( 'rgb(62, 62, 62)' );
	expect( it.background ).toBe( 'rgb(243, 243, 243)' );
	await page.locator( '.swiper-slide-active .wp-swiper__button' ).hover();
	await expect.poll( () => page.evaluate( () => getComputedStyle( document.querySelector( '.swiper-slide-active .wp-swiper__button' ) ).backgroundColor ) ).toBe( 'rgb(224, 224, 224)' );
} );

test( 'button-alone: no background behind it, bordered, filled on hover', async ( { page } ) => {
	await open( page, 'button-alone' );
	const button = page.locator( '.swiper-slide-active .wp-swiper__button' );
	const styles = () => button.evaluate( ( node ) => {
		const style = getComputedStyle( node );
		return [ style.backgroundColor, style.borderTopWidth, style.borderTopColor, getComputedStyle( node.closest( '.wp-swiper__caption' ) ).backgroundImage ];
	} );
	expect( await styles() ).toEqual( [ 'rgba(0, 0, 0, 0)', '2px', 'rgb(243, 243, 243)', 'none' ] );
	await button.hover();
	await expect.poll( async () => ( await styles() )[ 0 ] ).toBe( 'rgb(224, 224, 224)' );
} );

test( 'button-expand: only the wide slide\'s button can be reached', async ( { page } ) => {
	await open( page, 'button-expand' );
	const seen = await page.evaluate( () => [ ...document.querySelectorAll( '.wp-swiper__button' ) ].filter( ( b ) => getComputedStyle( b ).visibility === 'visible' ).every( ( b ) => b.closest( '.wp-swiper-slide-current' ) ) );
	expect( seen ).toBe( true );
} );

for ( const [ name, left ] of [ [ 'button-icon', false ], [ 'button-icon-left', true ] ] ) {
	test( name + ': beside the text, level with it, in its color', async ( { page } ) => {
		await open( page, name );
		const it = await page.locator( '.swiper-slide-active .wp-swiper__button' ).evaluate( ( button ) => {
			const icon = button.querySelector( 'svg' );
			const a = icon.getBoundingClientRect();
			const b = button.querySelector( 'span' ).getBoundingClientRect();
			return { left: a.right <= b.left, right: a.left >= b.right, off: Math.abs( ( a.top + a.bottom - b.top - b.bottom ) / 2 ), size: a.width, same: getComputedStyle( icon ).stroke === getComputedStyle( button ).color };
		} );
		expect( [ it.left, it.right, it.same ] ).toEqual( [ left, ! left, true ] );
		expect( it.off ).toBeLessThan( 1.5 );
		expect( it.size ).toBeGreaterThan( 14 );
		expect( it.size ).toBeLessThan( 22 );
	} );
}
