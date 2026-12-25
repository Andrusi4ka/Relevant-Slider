// The edit screen's tests (admin*.spec.js): their own setup and helpers.
// admin-login.php logs in as the tests' own administrator, saves a slider
// with a case's settings (cases.php) and opens it; each test's slider is
// deleted after it (only its own: the others may still be open). Desktop
// only (the editor is not for a phone).
const { expect } = require( '@playwright/test' );
const path = require( 'path' );
const helper = '/wp-content/plugins/' + path.basename( path.resolve( __dirname, '../..' ) ) + '/tests/browser/admin-login.php';

// Called by each spec file with its `test`.
function setup( test ) {
	test.skip( ( { isMobile } ) => isMobile, 'the editor is for a desktop' );

	// The admin with the theme's and other plugins' scripts and the preview, a few
	// tests at once on a local server: more time than the site's pages need.
	test.describe.configure( { timeout: 180000 } );

	test.afterEach( async ( { page, request } ) => {
		const id = /[?&]post=(\d+)/.exec( page.url() );
		if ( id ) {
			await request.get( helper + '?delete=' + id[ 1 ] );
		}
	} );
}

// Console errors that are not the plugin's: a theme's or another plugin's
// failed request, and Chrome refusing the "unload" listener of WordPress's
// own TinyMCE (the caption and text editors; the plugin uses beforeunload
// only). Exactly these: every other error still fails the test.
function notOurs( text ) {
	return /Failed to load resource/.test( text ) ||
		/^Permissions policy violation: unload is not allowed in this document\.$/.test( text );
}

// The edit screen of a new slider with this case's settings; errors kept.
async function edit( page, name ) {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( message.type() === 'error' && ! notOurs( message.text() ) ) {
			errors.push( message.text() );
		}
	} );
	await page.setViewportSize( { width: 1440, height: 900 } );
	await page.goto( helper + '?case=' + name );
	await page.waitForSelector( '#wp-swiper-settings', { timeout: 60000 } );
	await shown( page );
	return errors;
}

// The preview's frame.
function frame( page ) {
	return page.frameLocator( '.wp-swiper-preview__frame' );
}

// Once it shows a slider (or Art, a collage) and all its scripts have run:
// a drag before the preview's own (preview-*.js, the last ones) moves nothing.
async function shown( page ) {
	const slider = frame( page ).locator( '.wp-swiper, .wp-swiper-art' ).first();
	await expect( slider ).toBeAttached();
	await expect.poll( () => slider.evaluate( ( el ) => el.ownerDocument.readyState, null, { timeout: 5000 } ).catch( () => '' ) ).toBe( 'complete' );
}

async function openPage( page, name ) {
	await page.click( '.wp-swiper-menu__item[data-page="' + name + '"]' );
	await expect( page.locator( '#wp-swiper-page-' + name ) ).toBeVisible();
}

module.exports = { helper, setup, edit, frame, shown, openPage };
