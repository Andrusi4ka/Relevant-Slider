// The edit screen of Progress bars and of Fade's Sweep: a slide's Label written
// in Slide info, kept in the slide and shown in the preview's bars; the bars'
// fields only with Progress bars, Sweep's only with Fade and Sweep.
const { test, expect } = require( '@playwright/test' );
const { setup, edit, frame, openPage } = require( './admin-kit' );

setup( test );

// The settings page a field is on, opened.
async function openFieldPage( page, key ) {
	const id = await page.locator( '[data-field="' + key + '"]' ).first().evaluate( ( node ) => node.closest( '[id^="wp-swiper-page-"]' ).id );
	await openPage( page, id.replace( 'wp-swiper-page-', '' ) );
}

test( 'Slide info: a label written, kept in the slide, in the preview\'s bars', async ( { page } ) => {
	const errors = await edit( page, 'progress' );
	await page.locator( '.wp-swiper-slide__edit' ).first().click();
	const modal = page.locator( '.wp-swiper-modal' ).first();
	await expect( modal ).toBeVisible();
	await page.click( '#wp-swiper-modal-tab-label' );
	await expect( page.locator( '#wp-swiper-modal-panel-label' ) ).toBeVisible();
	await page.fill( '#wp-swiper-label-input', 'Havrafting' );
	// The field as wide as the row, its color beside it, in one line.
	const input = await page.locator( '#wp-swiper-label-input' ).boundingBox();
	const color = await page.locator( '#wp-swiper-modal-panel-label .wp-swiper-modal__color' ).boundingBox();
	const row = await page.locator( '.wp-swiper-modal__label-row' ).boundingBox();
	expect( color.x ).toBeGreaterThan( input.x + input.width );
	expect( Math.abs( ( input.y + input.height ) - ( color.y + color.height ) ) ).toBeLessThan( 2 );
	expect( input.width ).toBeGreaterThan( row.width * 0.6 );
	await page.selectOption( '#wp-swiper-label-color-mode', 'custom' );
	await expect( page.locator( '#wp-swiper-modal-panel-label .wp-swiper-color-pick' ) ).toBeVisible();
	if ( process.env.WP_SWIPER_SHOTS ) {
		await page.locator( '.wp-swiper-modal__box, .wp-swiper-modal' ).first().screenshot( { path: process.env.WP_SWIPER_SHOTS + '/label-tab.png' } );
	}
	await page.click( '.wp-swiper-modal__apply' );
	await expect( modal ).toBeHidden();
	await expect( page.locator( '.wp-swiper-slide' ).first().locator( 'input[name="wp_swiper_slides[label][]"]' ) ).toHaveValue( 'Havrafting' );
	// Custom from the pagination's color (white): kept with the slide.
	await expect( page.locator( '.wp-swiper-slide' ).first().locator( 'input[name="wp_swiper_slides[label_color][]"]' ) ).toHaveValue( '#ffffff' );
	// The preview drawn again with its Update button (as for a caption).
	await page.click( '.wp-swiper-preview__update' );
	await expect( frame( page ).locator( '.wp-swiper-progress__item' ).first() ).toContainText( 'Havrafting' );
	// Opened again: the label is there.
	await page.locator( '.wp-swiper-slide__edit' ).first().click();
	await page.click( '#wp-swiper-modal-tab-label' );
	await expect( page.locator( '#wp-swiper-label-input' ) ).toHaveValue( 'Havrafting' );
	await page.click( '.wp-swiper-modal__cancel' );
	expect( errors.filter( ( text ) => ! /unload is not allowed/.test( text ) ) ).toEqual( [] );
} );

test( 'the bars\' fields only with Progress bars', async ( { page } ) => {
	const errors = await edit( page, 'progress' );
	await openFieldPage( page, 'pagination_progress_labels' );
	for ( const key of [ 'pagination_progress_labels', 'pagination_progress_height', 'pagination_progress_gap', 'pagination_progress_width', 'pagination_progress_font_size' ] ) {
		await expect( page.locator( '[data-field="' + key + '"]' ) ).toBeVisible();
	}
	await expect( page.locator( '[data-field="pagination_fraction_size"]' ) ).toBeHidden();
	await expect( frame( page ).locator( '.wp-swiper-progress__item' ) ).toHaveCount( 4 );

	// Bar width: px only, right after Bar height.
	await expect( page.locator( '[data-field="pagination_progress_width"] .wp-swiper-devices__unit' ) ).toHaveCount( 0 );
	await expect( page.locator( '[data-field="pagination_progress_height"] + [data-field="pagination_progress_width"]' ) ).toHaveCount( 1 );
	// Pagination width: on the Pagination page, its unit on the same row, % by default.
	await openFieldPage( page, 'pagination' );
	const unit = page.locator( '[data-field="pagination_width"] #wp-swiper-pagination_width_unit' );
	await expect( unit ).toBeVisible();
	await expect( unit ).toHaveValue( '%' );
	await expect( unit.locator( 'option' ) ).toHaveText( [ 'px', '%' ] );
	await openFieldPage( page, 'pagination_progress_labels' );

	// Own colors: Others with its opacity in the color, no opacity field.
	await page.locator( '#wp-swiper-pagination_colors' ).check();
	const others = page.locator( '[data-field="pagination_inactive_color"]' );
	await expect( others ).toBeVisible();
	await expect( others.locator( '.wp-swiper-color-pick__value' ) ).toHaveValue( 'rgba(255,255,255,0.5)' );
	await expect( page.locator( '[data-field="pagination_inactive_opacity"]' ) ).toHaveCount( 0 );
	await others.locator( '.wp-swiper-color-pick__swatch' ).click();
	await expect( page.locator( '.pcr-app.visible .pcr-color-opacity' ) ).toBeVisible();
	await page.keyboard.press( 'Escape' );

	// No labels: no font size.
	await page.selectOption( '#wp-swiper-pagination_progress_labels', 'none' );
	await expect( page.locator( '[data-field="pagination_progress_font_size"]' ) ).toBeHidden();

	await openFieldPage( page, 'pagination' );
	await page.selectOption( '#wp-swiper-pagination', 'bullets' );
	await openFieldPage( page, 'pagination_progress_labels' );
	await expect( page.locator( '[data-field="pagination_progress_labels"]' ) ).toBeHidden();
	await expect( page.locator( '[data-field="pagination_progress_height"]' ) ).toBeHidden();
	expect( errors ).toEqual( [] );
} );

test( 'Sweep\'s fields only with Fade and Sweep', async ( { page } ) => {
	const errors = await edit( page, 'fade' );
	await openFieldPage( page, 'fade_transition' );
	await expect( page.locator( '[data-field="fade_transition"]' ) ).toBeVisible();
	await expect( page.locator( '[data-field="fade_sweep_from"]' ) ).toBeHidden();
	await page.click( '[data-field="fade_transition"] .wp-swiper-segmented__btn[data-value="sweep"]' );
	await expect( page.locator( '[data-field="fade_sweep_from"]' ) ).toBeVisible();
	await expect( page.locator( '[data-field="fade_sweep_soft"]' ) ).toBeVisible();
	await page.click( '.wp-swiper-preview__update' );
	await expect( frame( page ).locator( '.wp-swiper.wp-swiper--sweep' ) ).toBeAttached();

	// Another effect: none of them.
	await page.selectOption( '#wp-swiper-effect', 'slide' );
	for ( const key of [ 'fade_transition', 'fade_sweep_from', 'fade_sweep_soft' ] ) {
		await expect( page.locator( '[data-field="' + key + '"]' ) ).toBeHidden();
	}
	expect( errors ).toEqual( [] );
} );

test( 'Pagination place per device: its fields by device, the preview on mobile', async ( { page } ) => {
	const errors = await edit( page, 'pagination-place' );
	await openFieldPage( page, 'pagination_placement' );
	// Position, placement and offset each with the device icons; mobile's own kept.
	for ( const key of [ 'pagination_position', 'pagination_placement', 'pagination_offset' ] ) {
		await expect( page.locator( '[data-field="' + key + '"] .wp-swiper-devices__btn[data-device="mobile"]' ) ).toBeVisible();
	}
	await expect( page.locator( '#wp-swiper-pagination_placement_mobile' ) ).toHaveValue( 'outside' );
	await expect( page.locator( '#wp-swiper-pagination_placement_tablet' ) ).toHaveValue( '' );
	await expect( page.locator( '#wp-swiper-pagination_offset_mobile' ) ).toHaveValue( '6' );
	// The preview on a phone: the bullets below the slides.
	await page.click( '.wp-swiper-preview__devices [data-device="mobile"]' );
	await expect( page.locator( '[data-field="pagination_placement"] .wp-swiper-devices__btn[data-device="mobile"]' ) ).toHaveClass( /is-active/ );
	await expect( page.locator( '#wp-swiper-pagination_placement_mobile' ) ).toBeVisible();
	await expect.poll( () => frame( page ).locator( '.wp-swiper' ).first().evaluate( ( root ) => root.querySelector( '.swiper-pagination' ).parentNode === root ).catch( () => null ) ).toBe( true );
	if ( process.env.WP_SWIPER_SHOTS ) {
		await page.locator( '[data-field="pagination_position"]' ).locator( 'xpath=..' ).screenshot( { path: process.env.WP_SWIPER_SHOTS + '/pagination-place-fields.png' } );
		await page.locator( '.wp-swiper-preview__frame' ).screenshot( { path: process.env.WP_SWIPER_SHOTS + '/pagination-place-mobile.png' } );
	}
	await page.click( '.wp-swiper-preview__devices [data-device="desktop"]' );
	await expect.poll( () => frame( page ).locator( '.wp-swiper .swiper' ).first().evaluate( ( swiper ) => swiper.querySelector( ':scope > .swiper-pagination' ) !== null ).catch( () => null ) ).toBe( true );
	expect( errors ).toEqual( [] );
} );

test( 'Background: "Show arrows and pagination" unlocks them; Pagination by device', async ( { page } ) => {
	const errors = await edit( page, 'background-controls' );
	await openFieldPage( page, 'background_controls' );
	const box = page.locator( '#wp-swiper-background_controls' );
	await expect( box ).toBeVisible();
	await expect( box ).toBeChecked();
	// On: the controls editable, the placement fixed over the slides.
	await expect( page.locator( '#wp-swiper-navigation' ) ).toBeEnabled();
	await expect( page.locator( '#wp-swiper-pagination' ) ).toBeEnabled();
	await expect( page.locator( '#wp-swiper-pagination_placement' ) ).toBeDisabled();
	await expect( page.locator( '#wp-swiper-pagination_placement' ) ).toHaveValue( 'inside' );
	// Off: locked as before (no pagination).
	await box.uncheck();
	await expect( page.locator( '#wp-swiper-navigation' ) ).toBeDisabled();
	await expect( page.locator( '#wp-swiper-pagination' ) ).toHaveValue( 'none' );
	await box.check();
	await expect( page.locator( '#wp-swiper-pagination' ) ).toHaveValue( 'bullets' );
	// Not a background: the box hidden.
	await page.locator( '#wp-swiper-background' ).uncheck();
	await expect( box ).toBeHidden();

	// Pagination: device icons; None on mobile, Progress bars on tablet show the bars' fields.
	await openFieldPage( page, 'pagination' );
	await expect( page.locator( '[data-field="pagination"] .wp-swiper-devices__btn[data-device="tablet"]' ) ).toBeVisible();
	await expect( page.locator( '[data-field="pagination_progress_height"]' ) ).toBeHidden();
	await page.click( '[data-field="pagination"] .wp-swiper-devices__btn[data-device="tablet"]' );
	await page.selectOption( '#wp-swiper-pagination_tablet', 'progress' );
	await expect( page.locator( '[data-field="pagination_progress_height"]' ) ).toBeVisible();
	await expect( page.locator( '[data-field="pagination_bullet_width"]' ) ).toBeVisible();
	if ( process.env.WP_SWIPER_SHOTS ) {
		await page.locator( '[data-field="pagination"]' ).screenshot( { path: process.env.WP_SWIPER_SHOTS + '/pagination-devices-field.png' } );
	}
	expect( errors.filter( ( text ) => ! /Permissions policy violation: unload/.test( text ) ) ).toEqual( [] );
} );

test( 'Scrollbar: its fields, no loop with it, for a slider that moves as a strip', async ( { page } ) => {
	const errors = await edit( page, 'scrollbar' );
	await openFieldPage( page, 'pagination' );
	const option = page.locator( '#wp-swiper-pagination option[value="scrollbar"]' );
	const loop = page.locator( '#wp-swiper-loop' );
	await expect( page.locator( '#wp-swiper-pagination' ) ).toHaveValue( 'scrollbar' );
	await expect( page.locator( '[data-field="pagination_progress_height"]' ) ).toBeVisible();
	await expect( page.locator( '[data-field="pagination_progress_gap"]' ) ).toBeHidden();
	await expect( loop ).toBeDisabled();
	await expect( loop ).not.toBeChecked();
	await expect( frame( page ).locator( '.wp-swiper-scroll__handle' ) ).toHaveCount( 1 );
	// Another type: the loop as it was.
	await page.selectOption( '#wp-swiper-pagination', 'bullets' );
	await expect( loop ).toBeEnabled();
	await expect( loop ).toBeChecked();
	expect( await option.evaluate( ( node ) => node.hidden ) ).toBe( false );
	await page.selectOption( '#wp-swiper-effect', 'fade' );
	expect( await option.evaluate( ( node ) => node.hidden ) ).toBe( true );
	expect( errors ).toEqual( [] );
} );
