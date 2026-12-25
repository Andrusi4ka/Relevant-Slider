// The slides' buttons in the editor: the Slide info window's Button tab, the
// Button page (greyed until a slide has one) and the preview.
const { test, expect } = require( '@playwright/test' );
const { setup, edit, openPage, frame } = require( './admin-kit.js' );

setup( test );

test( 'a button written in Slide info, styled on its page, shown and saved', async ( { page } ) => {
	const errors = await edit( page, 'slide' );
	const slide = page.locator( '.wp-swiper-slide' ).first();
	await openPage( page, 'button' );
	const box = page.locator( '#wp-swiper-page-button' );
	await expect( box ).toHaveJSProperty( 'disabled', true );
	await expect( box.locator( '[data-note="empty"]' ) ).toBeVisible();

	await slide.locator( '.wp-swiper-slide__edit' ).click();
	await page.click( '#wp-swiper-modal-tab-button' );
	await page.fill( '#wp-swiper-button-text-input', 'Book now' );
	await expect( page.locator( '#wp-swiper-modal-tab-button' ) ).toHaveClass( /has-value/ );
	// It leads to the slide's own link.
	await page.click( '#wp-swiper-modal-tab-link' );
	await page.fill( '#wp-swiper-link-input', 'https://example.com/booking' );
	await page.check( '#wp-swiper-new-tab-input' );
	await page.click( '.wp-swiper-modal__apply' );
	await expect( slide.locator( '[data-mark="button"]' ) ).toBeVisible();
	await expect( box ).toHaveJSProperty( 'disabled', false );

	// Bordered: light text over the photo, unless the color was changed; Link: no Shape.
	const text = page.locator( '[name="wp_swiper_settings[button_text_color]"]' );
	await box.locator( '[data-value="bordered"]' ).click();
	await expect( text ).toHaveValue( '#ffffff' );
	await box.locator( '[data-value="link"]' ).click();
	await expect( page.locator( '[data-field="button_shape"]' ) ).toBeHidden();
	await box.locator( '[data-value="flat"]' ).click();
	await expect( text ).toHaveValue( '#3e3e3e' );
	await box.locator( '[data-value="rounded"]' ).click();
	await page.selectOption( '#wp-swiper-button_size', 'small' );
	await page.selectOption( '#wp-swiper-button_reveal', 'hover' );
	// Its side: only with an icon.
	await expect( page.locator( '[data-field="button_icon_side"]' ) ).toBeHidden();
	// The icons open under a button, closed by Escape, a click elsewhere, a choice.
	const pick = box.locator( '.wp-swiper-tiles-drop__button' );
	const list = box.locator( '.wp-swiper-tiles-drop__list' );
	await expect( pick ).toHaveText( 'None' );
	await pick.click();
	await expect( list ).toBeVisible();
	await page.keyboard.press( 'Escape' );
	await expect( list ).toBeHidden();
	await pick.click();
	await page.locator( '#wp-swiper-page-button legend, [data-field="button_size"] label' ).first().click();
	await expect( list ).toBeHidden();
	await pick.click();
	await list.locator( '[data-value="arrow"]' ).click();
	await expect( list ).toBeHidden();
	await expect( pick ).toHaveText( 'Arrow' );
	await expect( pick.locator( 'svg' ) ).toBeVisible();
	await page.selectOption( '#wp-swiper-button_icon_side', 'left' );
	await page.click( '.wp-swiper-preview__update' );
	await expect( frame( page ).locator( '.wp-swiper__button--rounded.wp-swiper__button--small' ).first() ).toHaveText( 'Book now' );
	await expect( frame( page ).locator( '.wp-swiper__reveal' ).first() ).toBeAttached();
	await expect( frame( page ).locator( '.wp-swiper__button > svg:first-child' ).first() ).toBeAttached();

	await Promise.all( [ page.waitForNavigation(), page.click( '#publish' ) ] );
	await page.waitForSelector( '#wp-swiper-settings' );
	await expect( slide.locator( 'input[name="wp_swiper_slides[button_text][]"]' ) ).toHaveValue( 'Book now' );
	await expect( slide.locator( 'input[name="wp_swiper_slides[link][]"]' ) ).toHaveValue( 'https://example.com/booking' );
	await expect( page.locator( '#wp-swiper-button_shape' ) ).toHaveValue( 'rounded' );
	await expect( page.locator( '#wp-swiper-button_reveal' ) ).toHaveValue( 'hover' );
	await expect( page.locator( '#wp-swiper-button_icon' ) ).toHaveValue( 'arrow' );
	await expect( page.locator( '#wp-swiper-button_icon_side' ) ).toHaveValue( 'left' );
	expect( errors ).toEqual( [] );
} );
