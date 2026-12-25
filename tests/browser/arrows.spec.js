// The arrows' icon (render.php arrows()), whoever moves them: Swiper (Slide,
// a background's layer) or slider.js (Expand active, the Thumbnails strip).
// As large and as far from the edge as with Swiper 11.
const { test, expect } = require( '@playwright/test' );
const path = require( 'path' );

const fixture = '/wp-content/plugins/' + path.basename( path.resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

for ( const name of [ 'slide', 'expand', 'thumbs', 'background-controls' ] ) {
	test( name + ': an icon in each arrow, one each way', async ( { page } ) => {
		await page.goto( fixture + '?case=' + name, { waitUntil: 'domcontentloaded' } );
		await page.waitForFunction( () => document.querySelector( '.swiper-initialized' ) );
		const arrows = await page.evaluate( () => [ 'prev', 'next' ].map( ( way ) => {
			const all = document.querySelectorAll( '.swiper-button-' + way );
			const icons = all[ 0 ].querySelectorAll( 'svg' );
			const button = all[ 0 ].getBoundingClientRect();
			const icon = icons[ 0 ].getBoundingClientRect();
			return {
				arrows: all.length,
				icons: icons.length,
				same: Math.abs( button.width - icon.width ) < 1 && Math.abs( button.height - icon.height ) < 1,
				ratio: Math.round( button.width / button.height * 44 ),
				turned: getComputedStyle( icons[ 0 ] ).transform !== 'none',
			};
		} ) );
		expect( arrows ).toEqual( [ true, false ].map( ( turned ) => ( { arrows: 1, icons: 1, same: true, ratio: 27, turned } ) ) );
	} );
}

// A page a cache kept from before 3.17.0: empty buttons, the new files.
for ( const name of [ 'slide', 'expand', 'thumbs' ] ) {
	test( name + ': a cached page of an older version has its arrows too', async ( { page } ) => {
		await page.route( '**/fixture.php?case=*', async ( route ) => {
			const response = await route.fetch();
			const body = ( await response.text() ).replace( /<svg class="wp-swiper__arrow".*?<\/svg>/g, '' );
			await route.fulfill( { response, body } );
		} );
		await page.goto( fixture + '?case=' + name, { waitUntil: 'domcontentloaded' } );
		await page.waitForFunction( () => document.querySelector( '.swiper-initialized' ) );
		const arrows = await page.evaluate( () => [ 'prev', 'next' ].map( ( way ) => {
			const button = document.querySelector( '.swiper-button-' + way );
			const after = getComputedStyle( button, '::after' );
			// Swiper puts its own icon in the arrows it moves.
			return {
				own: !! button.querySelector( 'svg' ),
				drawn: 'none' !== after.content && ( after.maskImage || after.webkitMaskImage ).includes( 'svg' ) && parseFloat( after.width ) > 5,
			};
		} ) );
		const own = 'slide' === name;
		expect( arrows ).toEqual( [ { own, drawn: ! own }, { own, drawn: ! own } ] );
	} );
}
