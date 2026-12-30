// Where a slide's texts show, in the editor: the descriptions' Placement
// (Description page), the captions on narrow slides (Caption page).
const { test, expect } = require( '@playwright/test' );
const { setup, edit, openPage, frame } = require( './admin-kit.js' );

setup( test );

test( 'Placement: on the slide, its fields, the Caption page and a vertical slider', async ( { page } ) => {
	const errors = await edit( page, 'described-vertical' );
	await openPage( page, 'description' );
	const box = page.locator( '#wp-swiper-page-description' );
	await expect( page.locator( '[data-field="description_offset"]' ) ).toBeHidden();
	// No caption, but their background is that page's.
	await expect( page.locator( '#wp-swiper-page-caption' ) ).toHaveJSProperty( 'disabled', false );
	await page.selectOption( '#wp-swiper-description_place', 'under' );
	await expect( page.locator( '[data-field="description_offset"]' ) ).toBeVisible();
	await expect( box.locator( '[data-note="vertical"]' ) ).toBeVisible();
	await expect( box ).toHaveJSProperty( 'disabled', false );
	await expect( page.locator( '#wp-swiper-page-caption' ) ).toHaveJSProperty( 'disabled', true );
	await page.selectOption( '#wp-swiper-description_place', 'slide' );
	await expect( box.locator( '[data-note="vertical"]' ) ).toBeHidden();
	await page.click( '.wp-swiper-preview__update' );
	await expect( frame( page ).locator( '.wp-swiper__description' ).first() ).toContainText( 'About photo' );
	// Art: always under it.
	await page.selectOption( '#wp-swiper-effect', 'art' );
	await expect( page.locator( '[data-field="description_place"]' ) ).toBeHidden();
	expect( errors ).toEqual( [] );
} );

test( 'Caption on narrow slides: with a wider active one only, and in the preview', async ( { page } ) => {
	const errors = await edit( page, 'narrow-vertical' );
	await openPage( page, 'caption' );
	const row = page.locator( '#wp-swiper-page-caption [data-field="narrow_caption"]' );
	await expect( row ).toBeVisible();
	await page.selectOption( '#wp-swiper-narrow_caption', 'normal' );
	await page.click( '.wp-swiper-preview__update' );
	await expect( frame( page ).locator( '.wp-swiper--narrow-normal' ) ).toHaveCount( 1 );
	// Not without it, nor with another effect.
	await page.selectOption( '#wp-swiper-effect', 'fade' );
	await expect( row ).toBeHidden();
	await page.selectOption( '#wp-swiper-effect', 'slide' );
	await expect( row ).toBeVisible();
	await openPage( page, 'layout' );
	await page.locator( '[data-field="expand_active"] input[type="checkbox"]' ).uncheck();
	await openPage( page, 'caption' );
	await expect( row ).toBeHidden();
	expect( errors ).toEqual( [] );
} );

test( 'Always show the description: while things show on hover, and in the preview', async ( { page } ) => {
	const errors = await edit( page, 'reveal-slide' );
	await openPage( page, 'description' );
	const row = page.locator( '#wp-swiper-page-description [data-field="description_always"]' );
	await expect( row ).toBeVisible();
	await row.locator( 'input[type="checkbox"]' ).check( { force: true } );
	await page.click( '.wp-swiper-preview__update' );
	await expect( frame( page ).locator( '.wp-swiper__caption-text + .wp-swiper__description' ).first() ).toBeAttached();
	await page.selectOption( '#wp-swiper-description_place', 'under' );
	await expect( row ).toBeHidden();
	await page.selectOption( '#wp-swiper-description_place', 'slide' );
	await openPage( page, 'button' );
	await page.selectOption( '#wp-swiper-button_reveal', 'always' );
	await openPage( page, 'description' );
	await expect( row ).toBeHidden();
	expect( errors ).toEqual( [] );
} );

test( 'Position on the slide: for a button alone too, and in the preview', async ( { page } ) => {
	const errors = await edit( page, 'placed-right-bottom' );
	// The menu in the order they show on a slide.
	expect( ( await page.locator( '.wp-swiper-menu__item' ).evaluateAll( ( all ) => all.map( ( item ) => item.dataset.page ) ) ).join() ).toContain( 'caption,description,button' );
	await openPage( page, 'caption' );
	await expect( page.locator( '#wp-swiper-page-caption' ) ).toHaveJSProperty( 'disabled', false );
	await expect( page.locator( '#wp-swiper-content_align' ) ).toHaveValue( 'right' );
	await page.selectOption( '#wp-swiper-content_align', 'left' );
	await page.selectOption( '#wp-swiper-content_valign', 'middle' );
	await page.click( '.wp-swiper-preview__update' );
	await expect( frame( page ).locator( '.wp-swiper--content-left.wp-swiper--content-middle' ) ).toHaveCount( 1 );
	// Not with a vertical caption, nor on Drift's small photos.
	await page.selectOption( '#wp-swiper-caption_orientation', 'up' );
	await expect( page.locator( '[data-field="content_align"]' ) ).toBeHidden();
	await page.selectOption( '#wp-swiper-caption_orientation', 'horizontal' );
	await expect( page.locator( '[data-field="content_valign"]' ) ).toBeVisible();
	await page.selectOption( '#wp-swiper-effect', 'drift' );
	await expect( page.locator( '[data-field="content_valign"]' ) ).toBeHidden();
	expect( errors ).toEqual( [] );
} );
