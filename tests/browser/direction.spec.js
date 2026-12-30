// Direction per device (cases.php "turn-*"): another direction on the phone,
// when the page opens and when the window turns into the other device
// (direction.js); Lanes' rows and columns the same (lanes.js).
const { test, expect } = require( '@playwright/test' );

const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';
const PHONE = { width: 390, height: 844 };
const DESKTOP = { width: 1280, height: 800 };

async function open( page, name, size ) {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( 'error' === message.type() ) {
			errors.push( message.text() );
		}
	} );
	await page.setViewportSize( size );
	await page.goto( FIXTURE + '?case=' + name );
	await page.waitForSelector( '.wp-swiper--ready' );
	return errors;
}

async function turned( page, size, direction ) {
	await page.setViewportSize( size );
	await page.waitForSelector( '.wp-swiper--ready.wp-swiper--' + direction );
}

// The slider as it is: its direction by the classes, Swiper's and where the slides lie.
function state( page ) {
	return page.evaluate( () => {
		const roots = document.querySelectorAll( '.wp-swiper' );
		const root = roots[ 0 ];
		const el = root.querySelector( '.swiper' );
		const box = el.getBoundingClientRect();
		const under = document.querySelector( '.wp-swiper-descriptions' );
		return {
			vertical: root.classList.contains( 'wp-swiper--vertical' ),
			horizontal: root.classList.contains( 'wp-swiper--horizontal' ),
			swiper: el.swiper.params.direction,
			current: el.wpSwiperController.current(),
			height: Math.round( box.height ),
			width: Math.round( box.width ),
			pager: [ ...document.querySelectorAll( '.swiper-pagination' ) ].map( ( node ) => node.classList.contains( 'swiper-pagination-vertical' ) ),
			under: under ? getComputedStyle( under ).display : null,
			roots: roots.length,
		};
	} );
}

for ( const effect of [ 'slide', 'expand', 'cube', 'coverflow', 'flip', 'cards', 'creative', 'thumbs', 'marquee', 'auto-height' ] ) {
	test( effect + ': horizontal, vertical on the phone, and turned both ways', async ( { page, isMobile } ) => {
		const errors = await open( page, 'turn-' + effect, isMobile ? PHONE : DESKTOP );
		const first = isMobile ? 'vertical' : 'horizontal';
		const other = isMobile ? 'horizontal' : 'vertical';
		for ( const [ size, direction ] of [ [ null, first ], [ isMobile ? DESKTOP : PHONE, other ], [ isMobile ? PHONE : DESKTOP, first ] ] ) {
			if ( size ) {
				await turned( page, size, direction );
			}
			const now = await state( page );
			expect( now ).toMatchObject( { [ direction ]: true, swiper: direction, roots: 1 } );
			expect( now.vertical ).not.toBe( now.horizontal );
			expect( now.height ).toBeGreaterThan( 100 );
			expect( now.width ).toBeGreaterThan( 100 );
		}
		expect( errors ).toEqual( [] );
	} );
}

test( 'the same slide after a turn; pagination and descriptions of the direction', async ( { page, isMobile } ) => {
	test.skip( isMobile, 'the desktop turns into the phone' );
	const errors = await open( page, 'turn-slide', DESKTOP );
	expect( await state( page ) ).toMatchObject( { pager: [ false ], under: 'grid', current: 0 } );
	await page.locator( '.swiper-pagination-bullet' ).nth( 3 ).click();
	await expect.poll( async () => ( await state( page ) ).current ).toBe( 3 );
	await turned( page, PHONE, 'vertical' );
	expect( await state( page ) ).toMatchObject( { pager: [ true ], under: 'none', current: 3 } );
	// Its controls work: the next slide, along the height.
	await page.locator( '.swiper-button-next' ).click();
	await expect.poll( async () => ( await state( page ) ).current ).toBe( 4 );
	await turned( page, DESKTOP, 'horizontal' );
	expect( await state( page ) ).toMatchObject( { pager: [ false ], under: 'grid', current: 4 } );
	await expect( page.locator( '.wp-swiper-descriptions__item.is-active' ) ).toContainText( 'About photo 5' );
	expect( errors ).toEqual( [] );
} );

test( 'the wider active slide, with loop, keeps its slide and works', async ( { page, isMobile } ) => {
	test.skip( isMobile, 'the desktop turns into the phone' );
	const errors = await open( page, 'turn-expand', DESKTOP );
	await page.locator( '.swiper-pagination-bullet' ).nth( 4 ).click();
	await expect.poll( async () => ( await state( page ) ).current ).toBe( 4 );
	await page.waitForTimeout( 700 );
	await turned( page, PHONE, 'vertical' );
	expect( ( await state( page ) ).current ).toBe( 4 );
	// The current slide is the taller one now.
	await expect.poll( () => page.evaluate( () => {
		const height = ( node ) => node.getBoundingClientRect().height;
		const current = document.querySelector( '.wp-swiper-slide-current' );
		return height( current ) > 1.2 * height( current.nextElementSibling );
	} ) ).toBe( true );
	await page.locator( '.swiper-button-next' ).click();
	await expect.poll( async () => ( await state( page ) ).current ).toBe( 5 );
	expect( errors ).toEqual( [] );
} );

test( 'vertical, horizontal on the phone: the descriptions there only', async ( { page, isMobile } ) => {
	const errors = await open( page, 'turn-back', isMobile ? PHONE : DESKTOP );
	expect( await state( page ) ).toMatchObject( isMobile ? { swiper: 'horizontal', under: 'grid' } : { swiper: 'vertical', under: 'none' } );
	expect( errors ).toEqual( [] );
} );

test( 'an open lightbox stays; the slider turns once it closes', async ( { page, isMobile } ) => {
	test.skip( isMobile, 'the desktop turns into the phone' );
	const errors = await open( page, 'turn-slide', DESKTOP );
	await page.locator( '.swiper-slide-active' ).first().click();
	await expect( page.locator( 'html.wp-swiper-lightbox-open' ) ).toBeAttached();
	await page.setViewportSize( PHONE );
	await page.waitForTimeout( 500 );
	await expect( page.locator( 'html.wp-swiper-lightbox-open' ) ).toBeAttached();
	expect( ( await state( page ) ).swiper ).toBe( 'horizontal' );
	await page.keyboard.press( 'Escape' );
	await page.waitForSelector( '.wp-swiper--ready.wp-swiper--vertical' );
	expect( errors ).toEqual( [] );
} );

test( 'a background: still first in its block, one layer of controls', async ( { page, isMobile } ) => {
	test.skip( isMobile, 'the desktop turns into the phone' );
	const errors = await open( page, 'turn-background', DESKTOP );
	await turned( page, PHONE, 'vertical' );
	expect( await page.evaluate( () => ( {
		first: document.querySelector( '.fixture-block' ).firstElementChild.classList.contains( 'wp-swiper--background' ),
		layers: [ ...document.querySelectorAll( '.wp-swiper-bg-controls' ) ].map( ( layer ) => layer.classList.contains( 'wp-swiper--vertical' ) ),
	} ) ) ).toEqual( { first: true, layers: [ true ] } );
	expect( errors ).toEqual( [] );
} );

test( 'Lanes: rows, columns on the phone', async ( { page, isMobile } ) => {
	const errors = await open( page, 'turn-lanes', isMobile ? PHONE : DESKTOP );
	const lanes = () => page.evaluate( () => {
		const root = document.querySelector( '.wp-swiper' );
		const lane = root.querySelector( '.wp-swiper-lanes__lane' ).getBoundingClientRect();
		return [ root.classList.contains( 'wp-swiper--lanes-columns' ), root.classList.contains( 'wp-swiper--lanes-rows' ), lane.height > lane.width ];
	} );
	const rows = [ false, true, false ];
	const columns = [ true, false, true ];
	expect( await lanes() ).toEqual( isMobile ? columns : rows );
	await page.setViewportSize( isMobile ? DESKTOP : PHONE );
	await expect.poll( lanes ).toEqual( isMobile ? rows : columns );
	expect( errors ).toEqual( [] );
} );
