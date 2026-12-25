// The edit screen's slides (admin-slides.js, admin-slide-info.js): added
// from the media library or a video link, cloned, a poster, another photo in
// a slide's place, the image position; an SVG shape's file; a gradient's
// points. The media library is only read, and no file is uploaded.
const { test, expect } = require( '@playwright/test' );
const path = require( 'path' );
const { setup, edit, frame, openPage } = require( './admin-kit' );

setup( test );

const slides = ( page ) => page.locator( '.wp-swiper-slides > .wp-swiper-slide' );
const kept = ( slide, prop ) => slide.locator( '[name="wp_swiper_slides[' + prop + '][]"]' );

// In the media window just opened: the n-th image chosen; its id.
async function choose( page, n ) {
	const modal = page.locator( '.media-modal:visible' );
	// The library, not the upload tab.
	await modal.locator( '#menu-item-browse' ).click();
	const item = modal.locator( '.attachments .attachment:has(.thumbnail):not(:has(.filename))' ).nth( n );
	await item.click();
	const id = await item.getAttribute( 'data-id' );
	await modal.locator( '.media-toolbar-primary .button-primary' ).click();
	await expect( modal ).toHaveCount( 0 );
	return id;
}

test( 'slides added from the media library, one cloned with its texts', async ( { page } ) => {
	const errors = await edit( page, 'slide' );
	await page.click( '#wp-swiper-add' );
	const id = await choose( page, 0 );
	await expect( slides( page ) ).toHaveCount( 9 );
	const added = slides( page ).last();
	await expect( kept( added, 'id' ) ).toHaveValue( id );
	await expect( added.locator( '.wp-swiper-slide__thumb img' ) ).toHaveAttribute( 'src', /\/uploads\// );
	await expect( page.locator( '.wp-swiper-preview__update' ) ).toHaveClass( /is-stale/ );
	// The copy beside its slide, with what was written since the page opened.
	await kept( added, 'link' ).evaluate( ( input ) => {
		input.value = 'https://example.com/a';
	} );
	await added.locator( '.wp-swiper-slide__clone' ).click( { force: true } );
	await expect( slides( page ) ).toHaveCount( 10 );
	await expect( kept( slides( page ).last(), 'link' ) ).toHaveValue( 'https://example.com/a' );
	await expect( kept( slides( page ).last(), 'id' ) ).toHaveValue( id );
	expect( errors ).toEqual( [] );
} );

test( 'video links: YouTube and Vimeo added, another link refused', async ( { page } ) => {
	// Their thumbnails: not from the internet.
	await page.route( /i\.ytimg\.com/, ( route ) => route.fulfill( { contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="9"/>' } ) );
	const errors = await edit( page, 'slide' );
	const url = page.locator( '#wp-swiper-embed-url' );
	const refused = page.locator( '.wp-swiper-embed-error' );

	await url.fill( 'https://example.com/film' );
	await page.click( '#wp-swiper-embed-add' );
	await expect( refused ).toBeVisible();
	await expect( slides( page ) ).toHaveCount( 8 );
	await url.fill( 'https://youtu.be/abcdefghijk' );
	await expect( refused ).toBeHidden();
	// Enter adds it, the form not sent.
	await url.press( 'Enter' );
	await expect( slides( page ) ).toHaveCount( 9 );
	const youtube = slides( page ).last();
	await expect( youtube ).toHaveClass( /wp-swiper-slide--embed/ );
	await expect( kept( youtube, 'embed' ) ).toHaveValue( 'https://youtu.be/abcdefghijk' );
	await expect( youtube.locator( '.wp-swiper-slide__thumb img' ) ).toHaveAttribute( 'src', 'https://i.ytimg.com/vi/abcdefghijk/mqdefault.jpg' );
	await url.fill( 'https://vimeo.com/123456789' );
	await page.click( '#wp-swiper-embed-add' );
	await expect( slides( page ) ).toHaveCount( 10 );
	// Vimeo's thumbnail comes with the save.
	await expect( slides( page ).last().locator( '.wp-swiper-slide__thumb img' ) ).toBeHidden();
	await expect( url ).toHaveValue( '' );
	// Both on the Video page's list.
	await expect( page.locator( '.wp-swiper-posters__item' ) ).toHaveCount( 2 );
	expect( errors ).toEqual( [] );
} );

test( 'a video\'s poster: chosen on the Video page, removed', async ( { page } ) => {
	const errors = await edit( page, 'video' );
	const slide = page.locator( '.wp-swiper-slide--video' ).first();
	const picture = slide.locator( '.wp-swiper-slide__thumb img' );
	await openPage( page, 'video' );
	const row = page.locator( '.wp-swiper-posters__item' ).first();
	await expect( row.locator( '.wp-swiper-posters__remove' ) ).toHaveCount( 0 );
	await row.locator( '.wp-swiper-posters__set' ).click();
	const id = await choose( page, 0 );
	await expect( kept( slide, 'poster' ) ).toHaveValue( id );
	await expect( picture ).toHaveAttribute( 'src', /\/uploads\// );
	await expect( row.locator( '.wp-swiper-posters__thumb img' ) ).toHaveAttribute( 'src', await picture.getAttribute( 'src' ) );
	await row.locator( '.wp-swiper-posters__remove' ).click();
	await expect( kept( slide, 'poster' ) ).toHaveValue( '' );
	await expect( picture ).toBeHidden();
	expect( errors ).toEqual( [] );
} );

test( 'another photo in a slide\'s place: its texts stay, its position does not', async ( { page } ) => {
	const errors = await edit( page, 'slide' );
	const slide = slides( page ).first();
	const old = await kept( slide, 'id' ).inputValue();
	await kept( slide, 'position' ).evaluate( ( input ) => {
		input.value = '10 20';
	} );
	await slide.locator( '.wp-swiper-slide__edit' ).click();
	await page.click( '#wp-swiper-modal-tab-link' );
	await page.fill( '#wp-swiper-link-input', 'https://example.com/b' );
	// The slide itself changes with Apply only.
	await page.click( '.wp-swiper-modal__replace' );
	let id = await choose( page, 0 );
	id = id === old ? null : id;
	if ( ! id ) {
		await page.click( '.wp-swiper-modal__replace' );
		id = await choose( page, 1 );
	}
	await expect( kept( slide, 'id' ) ).toHaveValue( old );
	await page.locator( '.wp-swiper-modal__apply:visible' ).click();
	await expect( slides( page ) ).toHaveCount( 8 );
	await expect( kept( slide, 'id' ) ).toHaveValue( id );
	await expect( kept( slide, 'link' ) ).toHaveValue( 'https://example.com/b' );
	await expect( kept( slide, 'position' ) ).toHaveValue( '' );
	expect( errors ).toEqual( [] );
} );

test( 'a slide\'s image position: dragged, moved by keys, reset', async ( { page } ) => {
	const errors = await edit( page, 'slide' );
	const slide = slides( page ).first();
	const modal = page.locator( '#wp-swiper-position-modal' );
	const point = async () => ( await kept( slide, 'position' ).inputValue() ).split( ' ' ).map( Number );
	await slide.locator( '.wp-swiper-slide__position' ).click();
	const image = modal.locator( '.wp-swiper-focus__image' );
	await expect.poll( () => image.evaluate( ( img ) => img.complete && img.naturalWidth > 0 ) ).toBe( true );
	const box = await image.boundingBox();
	await page.mouse.move( box.x + box.width * 0.5, box.y + box.height * 0.5 );
	await page.mouse.down();
	await page.mouse.move( box.x + box.width * 0.25, box.y + box.height * 0.75, { steps: 4 } );
	await page.mouse.up();
	await modal.locator( '.wp-swiper-modal__apply' ).click();
	await expect( modal ).toBeHidden();
	const [ x, y ] = await point();
	expect( Math.abs( x - 25 ) ).toBeLessThan( 1.5 );
	expect( Math.abs( y - 75 ) ).toBeLessThan( 1.5 );
	await expect( slide.locator( '.wp-swiper-slide__position' ) ).toHaveClass( /is-set/ );
	// 1% to the right, 10% up; Enter applies.
	await slide.locator( '.wp-swiper-slide__position' ).click();
	await page.keyboard.press( 'ArrowRight' );
	await page.keyboard.press( 'Shift+ArrowUp' );
	await page.keyboard.press( 'Enter' );
	await expect( modal ).toBeHidden();
	const moved = await point();
	expect( moved[ 0 ] ).toBeCloseTo( x + 1, 1 );
	expect( moved[ 1 ] ).toBeCloseTo( y - 10, 1 );
	// Escape leaves it; Reset clears it.
	await slide.locator( '.wp-swiper-slide__position' ).click();
	await modal.locator( '.wp-swiper-focus__reset' ).click();
	await page.keyboard.press( 'Escape' );
	expect( await point() ).toEqual( moved );
	await slide.locator( '.wp-swiper-slide__position' ).click();
	await modal.locator( '.wp-swiper-focus__reset' ).click();
	await modal.locator( '.wp-swiper-modal__apply' ).click();
	await expect( kept( slide, 'position' ) ).toHaveValue( '' );
	expect( errors ).toEqual( [] );
} );

test( 'an SVG shape: its file read, drawn at once, a wrong one refused, removed', async ( { page } ) => {
	const errors = await edit( page, 'art-shape-many' );
	const value = page.locator( '#wp-swiper-art_shape' );
	const box = page.locator( '#wp-swiper-art_shape + .wp-swiper-shape' );
	const windows = frame( page ).locator( '.wp-swiper-art__piece' );
	await openPage( page, 'layout' );
	const was = await value.inputValue();
	await box.locator( 'input[type="file"]' ).setInputFiles( { name: 'not.svg', mimeType: 'image/svg+xml', buffer: Buffer.from( 'hello' ) } );
	await expect( box.locator( '.wp-swiper-shape__remove' ) ).toBeVisible();
	expect( await value.inputValue() ).toBe( was );
	const before = await windows.count();
	await box.locator( 'input[type="file"]' ).setInputFiles( path.resolve( __dirname, '../data/ex-3.svg' ) );
	await expect( box.locator( '.wp-swiper-shape__summary' ) ).toContainText( 'ex-3.svg' );
	expect( JSON.parse( await value.inputValue() ).name ).toBe( 'ex-3.svg' );
	// The frame reloads meanwhile: a read while it does (or before its windows are there) is tried again.
	await expect.poll( async () => ( await windows.count().catch( () => 0 ) ) || before ).not.toBe( before );
	await box.locator( '.wp-swiper-shape__remove' ).click();
	await expect( value ).toHaveValue( '' );
	await expect( box.locator( '.wp-swiper-shape__remove' ) ).toBeHidden();
	expect( errors ).toEqual( [] );
} );

test( 'a gradient\'s point: dragged, moved by keys, deleted', async ( { page } ) => {
	const errors = await edit( page, 'slide' );
	await openPage( page, 'layout' );
	await page.check( '#wp-swiper-image_gradient_on' );
	const editor = page.locator( '[data-field="image_gradient"] .wp-swiper-gradient' );
	const value = editor.locator( '.wp-swiper-gradient__value' );
	const count = async () => ( await value.inputValue() ).split( ';' ).length;
	const first = await count();
	const bar = await editor.locator( '.wp-swiper-gradient__bar' ).boundingBox();
	const middle = bar.y + bar.height / 2;
	await page.mouse.click( bar.x + bar.width * 0.5, middle );
	await expect.poll( count ).toBe( first + 1 );
	const added = await value.inputValue();
	const handle = await editor.locator( '.wp-swiper-gradient__handle.is-chosen' ).boundingBox();
	await page.mouse.move( handle.x + handle.width / 2, handle.y + handle.height / 2 );
	await page.mouse.down();
	await page.mouse.move( bar.x + bar.width * 0.3, middle, { steps: 4 } );
	await page.mouse.up();
	await expect.poll( () => value.inputValue() ).not.toBe( added );
	const dragged = await value.inputValue();
	await page.keyboard.press( 'ArrowRight' );
	await expect.poll( () => value.inputValue() ).not.toBe( dragged );
	await page.keyboard.press( 'Delete' );
	await expect.poll( count ).toBe( first );
	expect( errors ).toEqual( [] );
} );
