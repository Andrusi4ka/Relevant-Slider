// Where a slide's texts show, in the editor: the descriptions' Placement
// (Description page), the captions on narrow slides (Layout page).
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
	await openPage( page, 'layout' );
	const row = page.locator( '[data-field="narrow_caption"]' );
	await expect( row ).toBeVisible();
	await page.selectOption( '#wp-swiper-narrow_caption', 'normal' );
	await page.click( '.wp-swiper-preview__update' );
	await expect( frame( page ).locator( '.wp-swiper--narrow-normal' ) ).toHaveCount( 1 );
	await page.locator( '[data-field="expand_active"] input[type="checkbox"]' ).uncheck();
	await expect( row ).toBeHidden();
	expect( errors ).toEqual( [] );
} );
