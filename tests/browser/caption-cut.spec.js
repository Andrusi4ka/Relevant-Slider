// Collage captions with an opaque background (caption-cut.js): the photo ends
// under the caption's edge. In a place tilted by Custom CSS it showed through
// between a white caption and a white border, a thin dark line.
const { test, expect } = require( '@playwright/test' );
const path = require( 'path' );
const fixture = '/wp-content/plugins/' + path.basename( path.resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

async function open( page, name ) {
	await page.goto( fixture + '?case=' + name );
	await page.waitForLoadState( 'networkidle' );
	await page.waitForTimeout( 400 );
	return page.evaluate( () => [].map.call( document.querySelectorAll( '.wp-swiper-collage__cell .wp-swiper__media' ), ( media ) => ( {
		cut: getComputedStyle( media.querySelector( '.wp-swiper__image' ) ).clipPath,
		height: media.querySelector( '.wp-swiper__caption' ).offsetHeight,
		width: media.querySelector( '.wp-swiper__caption' ).offsetWidth,
	} ) ) );
}

// The darkest channel (0–255) in the caption and across the border round it,
// its three sides and corners, of each place (its text hidden).
async function darkest( page ) {
	await page.addStyleTag( { content: '.wp-swiper__caption-text { visibility: hidden; }' } );
	const png = ( await page.screenshot( { fullPage: true } ) ).toString( 'base64' );
	return page.evaluate( async ( png ) => {
		const img = new Image();
		img.src = 'data:image/png;base64,' + png;
		await img.decode();
		const canvas = document.createElement( 'canvas' );
		canvas.width = img.width;
		canvas.height = img.height;
		const ctx = canvas.getContext( '2d' );
		ctx.drawImage( img, 0, 0 );
		const all = ctx.getImageData( 0, 0, canvas.width, canvas.height ).data;
		const dpr = img.width / document.documentElement.scrollWidth;
		let min = 255;
		document.querySelectorAll( '.wp-swiper-collage__cell' ).forEach( ( cell ) => {
			// The place's own axes: its middle on the page, its tilt.
			const r = cell.getBoundingClientRect();
			const m = new DOMMatrix( getComputedStyle( cell ).transform );
			const cx = r.left + r.width / 2 + window.scrollX;
			const cy = r.top + r.height / 2 + window.scrollY;
			const w = cell.offsetWidth / 2;
			const h = cell.offsetHeight / 2;
			const caption = cell.querySelector( '.wp-swiper__caption' ).offsetHeight;
			// From under the caption's top edge to the border's middle.
			for ( let y = h - 10 - caption + 3; y < h - 5; y += 0.4 ) {
				for ( let x = -w + 5; x < w - 5; x += 0.4 ) {
					const px = Math.floor( ( cx + m.a * x + m.c * y ) * dpr );
					const py = Math.floor( ( cy + m.b * x + m.d * y ) * dpr );
					// Past the place's outer corner (radius 20) is the page: white too.
					const i = ( py * canvas.width + px ) * 4;
					min = Math.min( min, all[ i ], all[ i + 1 ], all[ i + 2 ] );
				}
			}
		} );
		return min;
	}, png );
}

test( 'no line between an opaque caption and the border of a tilted photo', async ( { page } ) => {
	const found = await open( page, 'caption-cut' );
	expect( found ).toHaveLength( 2 );
	found.forEach( ( place ) => expect( place.cut ).toBe( `inset(0px 0px ${ place.height - 2 }px)` ) );
	expect( await darkest( page ) ).toBeGreaterThanOrEqual( 250 );
	// The measure sees the line where the photo is not cut.
	await page.addStyleTag( { content: '.wp-swiper .wp-swiper-collage__cell .wp-swiper__image { clip-path: none !important; }' } );
	expect( await darkest( page ) ).toBeLessThan( 240 );
} );

test( 'a caption of more lines cuts more', async ( { page } ) => {
	const before = await open( page, 'caption-cut' );
	await page.evaluate( () => {
		document.querySelector( '.wp-swiper-collage__cell .wp-swiper__caption-text' ).innerHTML = 'One<br>Two<br>Three';
	} );
	const cut = () => page.evaluate( () => {
		const media = document.querySelector( '.wp-swiper-collage__cell .wp-swiper__media' );
		return getComputedStyle( media.querySelector( '.wp-swiper__image' ) ).clipPath === `inset(0px 0px ${ media.querySelector( '.wp-swiper__caption' ).offsetHeight - 2 }px)` && media.querySelector( '.wp-swiper__caption' ).offsetHeight;
	} );
	await expect.poll( cut ).toBeGreaterThan( before[ 0 ].height );
} );

test( 'a photo swapped in is cut too', async ( { page } ) => {
	await open( page, 'caption-cut-swap' );
	await page.locator( '.wp-swiper' ).first().scrollIntoViewIfNeeded();
	const shown = () => page.evaluate( () => [].map.call( document.querySelectorAll( '.wp-swiper-collage__cell' ), ( cell ) => cell.lastElementChild.dataset.wpSwiperIndex ).join() );
	const first = await shown();
	await expect.poll( shown, { timeout: 8000 } ).not.toBe( first );
	const cuts = await page.evaluate( () => [].map.call( document.querySelectorAll( '.wp-swiper-collage__cell .wp-swiper__image' ), ( image ) => getComputedStyle( image ).clipPath ) );
	cuts.forEach( ( cut ) => expect( cut ).toMatch( /^inset\(0px 0px \d+px\)$/ ) );
} );

test( 'a vertical caption cuts the side it is on', async ( { page } ) => {
	( await open( page, 'caption-cut-down' ) ).forEach( ( place ) => expect( place.cut ).toBe( `inset(0px 0px 0px ${ place.width - 2 }px)` ) );
} );

[ 'caption-cut-turned', 'caption-see-through' ].forEach( ( name ) => {
	test( 'the photo whole: ' + name, async ( { page } ) => {
		( await open( page, name ) ).forEach( ( place ) => expect( place.cut ).toBe( 'none' ) );
	} );
} );
