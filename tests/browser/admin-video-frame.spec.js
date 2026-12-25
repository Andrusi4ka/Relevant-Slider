// The edit screen's video slides without a poster: a frame of the video
// itself as their thumbnail (admin-slides.js frameOf(), slide_frame()), in
// the Slides box, the Video page's list and the slide's window; a poster
// chosen over it, the frame back when it is removed. No file is made.
const { test, expect } = require( '@playwright/test' );
const { setup, edit, openPage } = require( './admin-kit' );

setup( test );

test( 'a video without a poster shows a frame of itself', async ( { page }, info ) => {
	test.skip( 'desktop' !== info.project.name, 'the edit screen: desktop only' );
	const errors = await edit( page, 'video' );
	const slide = page.locator( '.wp-swiper-slide--video' ).first();
	const frame = slide.locator( '.wp-swiper-slide__frame' );

	await expect( frame ).toHaveCount( 1 );
	expect( await frame.getAttribute( 'src' ) ).toMatch( /video[^/]*\.mp4#t=1$/ );
	await expect( frame ).toHaveClass( /is-loaded/, { timeout: 10000 } );
	// The picture of it shown, the icon not: a frame, not a black box.
	await expect( frame ).toBeVisible();
	await expect( slide.locator( '.wp-swiper-slide__video-icon' ) ).toBeHidden();
	expect( await frame.evaluate( ( video ) => video.videoWidth > 0 && video.currentTime > 0 && video.paused && video.muted ) ).toBe( true );
	// Photo slides: none.
	expect( await page.locator( '.wp-swiper-slide:not(.wp-swiper-slide--video) .wp-swiper-slide__frame' ).count() ).toBe( 0 );

	// The Video page's list: the same frame.
	const id = await page.locator( '[data-field="video_autoplay"], [data-field="video_muted"]' ).first().evaluate( ( node ) => node.closest( '[id^="wp-swiper-page-"]' ).id );
	await openPage( page, id.replace( 'wp-swiper-page-', '' ) );
	const listed = page.locator( '.wp-swiper-posters__item' ).first().locator( '.wp-swiper-slide__frame' );
	await expect( listed ).toHaveClass( /is-loaded/, { timeout: 10000 } );
	await expect( listed ).toBeVisible();
	if ( process.env.WP_SWIPER_SHOTS ) {
		await page.locator( '.wp-swiper-slides' ).first().screenshot( { path: process.env.WP_SWIPER_SHOTS + '/video-frame-slides.png' } );
		await page.locator( '.wp-swiper-posters__list' ).screenshot( { path: process.env.WP_SWIPER_SHOTS + '/video-frame-posters.png' } );
	}

	// The slide's window: the frame too.
	await slide.locator( '.wp-swiper-slide__edit' ).click();
	const media = page.locator( '.wp-swiper-modal__thumb-media' ).first();
	await expect( media.locator( '.wp-swiper-slide__frame' ) ).toHaveClass( /is-loaded/, { timeout: 10000 } );
	await page.click( '.wp-swiper-modal__cancel' );

	// A clone of the slide: its own frame loaded again.
	await slide.locator( '.wp-swiper-slide__clone' ).click( { force: true } );
	await expect( page.locator( '.wp-swiper-slide--video .wp-swiper-slide__frame.is-loaded' ) ).toHaveCount( 2, { timeout: 10000 } );
	// Chrome's note on the WordPress editor page (CLAUDE.md, Стан), not ours.
	expect( errors.filter( ( text ) => ! /Permissions policy violation: unload/.test( text ) ) ).toEqual( [] );
} );
