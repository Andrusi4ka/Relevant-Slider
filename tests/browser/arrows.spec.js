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
