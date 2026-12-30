// Captions on the slides beside a wider active one (cases.php narrow-*): as
// usual or vertical; the description and the button on the active one only.
const { test, expect } = require( '@playwright/test' );
const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php?case=';

// The active slide and the one after it.
const look = ( page ) => page.evaluate( () => {
	const current = document.querySelector( '.wp-swiper-slide-current' );
	const read = ( slide ) => {
		const box = slide.getBoundingClientRect();
		const text = slide.querySelector( '.wp-swiper__caption-text' );
		const at = text.getBoundingClientRect();
		const style = getComputedStyle( text );
		const button = slide.querySelector( '.wp-swiper__button' );
		return {
			index: slide.dataset.wpSwiperIndex,
			shown: Number( style.opacity ) * Number( getComputedStyle( text.parentNode ).opacity ),
			inside: at.left >= box.left - 1 && at.right <= box.right + 1 && at.top >= box.top - 1 && at.bottom <= box.bottom + 1,
			// Along the slide's left edge.
			turned: 'vertical-rl' === style.writingMode && at.left - box.left < 12,
			button: !! button && button.checkVisibility( { checkVisibilityCSS: true } ),
		};
	};
	return { current: read( current ), next: read( current.nextElementSibling ) };
} );

for ( const [ name, turned ] of [ [ 'narrow-normal', false ], [ 'narrow-vertical', true ], [ 'narrow-solid', true ], [ 'narrow-rows', false ] ] ) {
	test( name + ': the narrow slides show their caption, the active one all of it', async ( { page } ) => {
		await page.goto( FIXTURE + name );
		await page.waitForSelector( '.wp-swiper--ready' );
		// To the third slide and back: each takes its look as it changes.
		for ( const index of [ '0', '1', '2' ] ) {
			await expect.poll( async () => {
				const now = await look( page );
				return [ now.current, now.next ];
			} ).toEqual( [
				// (The tests' second slide has no button.)
				{ index, shown: 1, inside: true, turned: false, button: 'narrow-solid' !== name && '1' !== index },
				{ index: String( Number( index ) + 1 ), shown: 1, inside: true, turned, button: false },
			] );
			await page.click( '.swiper-button-next' );
		}
	} );
}

test( 'expand: hidden there otherwise', async ( { page } ) => {
	await page.goto( FIXTURE + 'button-expand' );
	await page.waitForSelector( '.wp-swiper--ready' );
	await expect.poll( async () => {
		const now = await look( page );
		return [ now.current.shown, now.next.shown ];
	} ).toEqual( [ 1, 0 ] );
} );

// While the slide widens its lines would wrap anew: nothing of what the
// narrow slides hide shows until it has its width (slider.js settle()).
for ( const [ name, part ] of [ [ 'narrow-normal', '.wp-swiper__reveal' ], [ 'narrow-vertical', '.wp-swiper__caption' ], [ 'button-expand', '.wp-swiper__caption' ] ] ) {
	test( name + ': the text opens once its slide is wide', async ( { page } ) => {
		await page.goto( FIXTURE + name );
		await page.waitForSelector( '.wp-swiper--ready' );
		const opacity = () => page.evaluate( ( selector ) => Number( getComputedStyle( document.querySelector( '.wp-swiper-slide-current ' + selector ) ).opacity ), part );
		// On load it does not wait.
		expect( await page.locator( '.wp-swiper--settling' ).count() ).toBe( 0 );
		await expect.poll( opacity ).toBe( 1 );
		// Every frame from the click until the text is there: widths it showed at.
		const seen = await page.evaluate( ( selector ) => new Promise( ( done ) => {
			const widths = [];
			document.querySelector( '.swiper-button-next' ).click();
			document.querySelector( '.swiper-button-next' ).click();
			const look = () => {
				const slide = document.querySelector( '.wp-swiper-slide-current' );
				const shown = Number( getComputedStyle( slide.querySelector( selector ) ).opacity );
				if ( shown > 0.05 ) {
					widths.push( slide.offsetWidth );
				}
				if ( shown === 1 && widths.length ) {
					done( [ Math.min( ...widths ), slide.offsetWidth ] );
				} else {
					requestAnimationFrame( look );
				}
			};
			requestAnimationFrame( look );
		} ), part );
		expect( seen[ 1 ] - seen[ 0 ] ).toBeLessThanOrEqual( 2 );
	} );
}
