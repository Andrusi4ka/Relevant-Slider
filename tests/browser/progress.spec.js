// Progress bars (cases.php "progress", "progress-title") and the Fade effect's
// Sweep (cases.php "fade-sweep"): a bar per slide with its label, the number
// where a slide has none, a click goes to its slide, the bar fills with the
// autoplay; Sweep lays the next slide over the last with a mask, then clears.
const { test, expect } = require( '@playwright/test' );

const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

async function open( page, name ) {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( 'error' === message.type() ) {
			errors.push( message.text() );
		}
	} );
	await page.goto( FIXTURE + '?case=' + name );
	await page.waitForSelector( '.wp-swiper--ready' );
	return errors;
}

function bars( page ) {
	return page.$$eval( '.wp-swiper-progress__item', ( list ) => list.map( ( item ) => ( {
		label: item.querySelector( '.wp-swiper-progress__label' ) ? item.querySelector( '.wp-swiper-progress__label' ).textContent : null,
		aria: item.getAttribute( 'aria-label' ),
		current: item.classList.contains( 'is-current' ),
		done: item.classList.contains( 'is-done' ),
		fill: Number( getComputedStyle( item ).getPropertyValue( '--wp-swiper-progress' ) || 0 ),
	} ) ) );
}

test.describe( 'progress bars', () => {
	test.use( { contextOptions: { reducedMotion: 'no-preference' } } );

	// The bars are buttons: a theme's button style (as WoodMart's: centred,
	// uppercase, a fixed height) must not squeeze them or change their labels.
	test( 'a theme\'s button style changes nothing', async ( { page } ) => {
		await page.addInitScript( () => {
			document.addEventListener( 'DOMContentLoaded', () => {
				const style = document.createElement( 'style' );
				style.textContent = 'button { align-items: center; justify-content: center; text-transform: uppercase; letter-spacing: 2px; height: 42px; min-height: 42px; padding: 5px 20px; border-radius: 35px; background: #f57662; box-shadow: 0 0 4px #000; }';
				document.head.appendChild( style );
			} );
		} );
		await open( page, 'progress' );
		const look = await page.$$eval( '.wp-swiper-progress__item', ( list ) => list.map( ( item ) => ( {
			bar: Math.round( item.querySelector( '.wp-swiper-progress__bar' ).getBoundingClientRect().width / item.getBoundingClientRect().width * 100 ),
			transform: getComputedStyle( item ).textTransform,
			background: getComputedStyle( item ).backgroundColor,
			padding: getComputedStyle( item ).paddingLeft,
		} ) ) );
		look.forEach( ( item ) => expect( item ).toEqual( { bar: 100, transform: 'none', background: 'rgba(0, 0, 0, 0)', padding: '0px' } ) );
	} );

	test( 'a bar per slide, number and title, a click goes to its slide', async ( { page } ) => {
		const errors = await open( page, 'progress' );
		expect( errors ).toEqual( [] );
		// Swiper's own bullets not drawn.
		expect( await page.locator( '.swiper-pagination-bullet' ).count() ).toBe( 0 );

		let list = await bars( page );
		expect( list.map( ( bar ) => bar.label ) ).toEqual( [ '01Label 1', '02', '03Label 3', '04Label 4' ] );
		expect( list.map( ( bar ) => bar.aria ) ).toEqual( [ 'Label 1', '2', 'Label 3', 'Label 4' ] );
		// The third slide's own color (fixture.php), the others the pagination's.
		const colors = await page.$$eval( '.wp-swiper-progress__label', ( labels ) => labels.map( ( label ) => getComputedStyle( label ).color ) );
		expect( colors[ 2 ] ).toBe( 'rgb(255, 0, 0)' );
		expect( colors[ 1 ] ).not.toBe( 'rgb(255, 0, 0)' );
		// No autoplay: the current one full, the others empty.
		expect( list.map( ( bar ) => bar.fill ) ).toEqual( [ 1, 0, 0, 0 ] );

		await page.locator( '.wp-swiper-progress__item' ).nth( 2 ).click();
		await expect.poll( () => page.$eval( '.swiper', ( node ) => node.swiper.realIndex ) ).toBe( 2 );
		list = await bars( page );
		expect( list.map( ( bar ) => bar.current ) ).toEqual( [ false, false, true, false ] );
		expect( list.map( ( bar ) => bar.done ) ).toEqual( [ true, true, false, false ] );
		expect( await page.locator( '.wp-swiper-progress__item[aria-current="true"]' ).count() ).toBe( 1 );

		// The bars laid out in a row, under the photos.
		const boxes = await page.$$eval( '.wp-swiper-progress__item', ( list ) => list.map( ( item ) => item.getBoundingClientRect().top ) );
		expect( new Set( boxes.map( Math.round ) ).size ).toBe( 1 );
	} );

	test( 'title by default: the number in place of a missing title; filled by the autoplay', async ( { page } ) => {
		// Each frame's first bar and the current one, kept in the page itself: a
		// look from here after a pause comes too late on a busy computer.
		await page.addInitScript( () => {
			window.testFrames = [];
			const look = () => {
				const items = [].slice.call( document.querySelectorAll( '.wp-swiper-progress__item' ) );
				const current = items.findIndex( ( item ) => item.classList.contains( 'is-current' ) );
				if ( current >= 0 && window.testFrames.length < 5000 ) {
					window.testFrames.push( { current, fill: Number( getComputedStyle( items[ 0 ] ).getPropertyValue( '--wp-swiper-progress' ) || 0 ) } );
				}
				requestAnimationFrame( look );
			};
			requestAnimationFrame( look );
		} );
		const errors = await open( page, 'progress-title' );
		expect( errors ).toEqual( [] );
		const list = await bars( page );
		expect( list.map( ( bar ) => bar.label ) ).toEqual( [ 'Label 1', '02', 'Label 3', 'Label 4' ] );

		// The current bar fills over the delay (2 s), then the next one starts.
		await expect.poll( () => page.evaluate( () => window.testFrames.some( ( one ) => 1 === one.current ) ) ).toBe( true );
		const frames = await page.evaluate( () => window.testFrames );
		const next = frames.findIndex( ( one ) => 1 === one.current );
		expect( frames.slice( 0, next ).some( ( one ) => 0 === one.current && one.fill > 0.2 && one.fill < 0.9 ) ).toBe( true );
		expect( frames[ next ].fill ).toBe( 1 );
	} );

	test( 'own colors: the others color with its opacity on the track, the labels solid', async ( { page } ) => {
		const errors = await open( page, 'progress-colors' );
		const look = await page.$eval( '.wp-swiper-progress__item:not(.is-current)', ( item ) => {
			const track = getComputedStyle( item.querySelector( '.wp-swiper-progress__bar' ), '::before' );
			return { track: track.backgroundColor, opacity: track.opacity, label: getComputedStyle( item.querySelector( '.wp-swiper-progress__label' ) ).color };
		} );
		expect( look ).toEqual( { track: 'rgb(245, 118, 98)', opacity: '0.3', label: 'rgb(245, 118, 98)' } );
		expect( errors ).toEqual( [] );
	} );

	// Pagination width: the whole row, at its Position's side (desktop 50% in
	// the center over the slides, the phone 200px at the left below them).
	test( 'Pagination width: 50% centered; on a phone 200px at the left', async ( { page }, info ) => {
		const errors = await open( page, 'pagination-width' );
		const box = await page.$eval( '.wp-swiper', ( slider ) => {
			const s = slider.querySelector( '.swiper' ).getBoundingClientRect();
			const p = slider.querySelector( '.wp-swiper-progress' ).getBoundingClientRect();
			return { left: p.left - s.left, right: s.right - p.right, width: p.width, slider: s.width, bars: slider.querySelectorAll( '.wp-swiper-progress__item' ).length };
		} );
		expect( box.bars ).toBe( 4 );
		if ( 'mobile' === info.project.name ) {
			expect( Math.abs( box.width - 200 ) ).toBeLessThan( 1 );
			expect( Math.abs( box.left ) ).toBeLessThan( 1 );
		} else {
			expect( Math.abs( box.width - box.slider / 2 ) ).toBeLessThan( 1 );
			expect( Math.abs( box.left - box.right ) ).toBeLessThan( 1 );
		}
		expect( errors ).toEqual( [] );
	} );

	// Bar width beside a vertical slider: the column's width, in px.
	test( 'Bar width beside a vertical slider: the column 90px', async ( { page } ) => {
		const errors = await open( page, 'progress-width-vertical' );
		const widths = await page.$$eval( '.wp-swiper-progress__item', ( list ) => list.map( ( item ) => item.getBoundingClientRect().width ) );
		expect( widths.length ).toBe( 4 );
		for ( const width of widths ) {
			expect( Math.abs( width - 90 ) ).toBeLessThan( 1 );
		}
		expect( errors ).toEqual( [] );
	} );
} );

test.describe( 'fade sweep', () => {
	test.use( { contextOptions: { reducedMotion: 'no-preference' } } );

	test( 'the next slide comes in over the last with a mask, then the classes go', async ( { page } ) => {
		const errors = await open( page, 'fade-sweep' );
		expect( errors ).toEqual( [] );
		const root = page.locator( '.wp-swiper' ).first();
		await expect( root ).toHaveClass( /wp-swiper--sweep/ );
		await expect( root ).toHaveClass( /wp-swiper--sweep-from-right/ );
		expect( await root.evaluate( ( node ) => getComputedStyle( node ).getPropertyValue( '--wp-swiper-sweep-soft' ).trim() ) ).toBe( '40%' );

		// Half way (0.4 of 1.2 s, counted in the page): the last slide still shown
		// under the new one, the new one masked.
		const mid = await page.$$eval( '.swiper-slide', async ( list ) => {
			document.querySelector( '.swiper-button-next' ).click();
			await new Promise( ( done ) => setTimeout( done, 400 ) );
			return list.map( ( slide ) => ( {
				from: slide.classList.contains( 'wp-swiper-sweep-from' ),
				in: slide.classList.contains( 'wp-swiper-sweep-in' ),
				opacity: getComputedStyle( slide ).opacity,
				mask: getComputedStyle( slide ).maskImage || getComputedStyle( slide ).webkitMaskImage,
				animation: getComputedStyle( slide ).animationName,
			} ) );
		} );
		expect( mid[ 0 ].from ).toBe( true );
		expect( mid[ 0 ].opacity ).toBe( '1' );
		expect( mid[ 1 ].in ).toBe( true );
		expect( mid[ 1 ].mask ).toMatch( /gradient/ );
		expect( mid[ 1 ].animation ).toBe( 'wp-swiper-sweep-right' );
		// The others not shown.
		mid.slice( 2 ).forEach( ( slide ) => expect( slide.opacity ).toBe( '0' ) );

		// After it: only the new one, no classes left.
		await expect.poll( () => page.locator( '.wp-swiper-sweep-in, .wp-swiper-sweep-from' ).count() ).toBe( 0 );
		const after = await page.$$eval( '.swiper-slide', ( list ) => list.map( ( slide ) => getComputedStyle( slide ).opacity ) );
		expect( after[ 1 ] ).toBe( '1' );
		expect( after.filter( ( opacity ) => '1' === opacity ).length ).toBe( 1 );
	} );

	// Swiper fades on its slides' transitionend, which Sweep turns off: it must
	// still hear the move is over, or with Infinite loop the arrows stop after one.
	async function goesRound( page ) {
		for ( const expected of [ 1, 2, 0, 1 ] ) {
			await page.locator( '.swiper-button-next' ).first().click();
			await expect.poll( () => page.$eval( '.swiper', ( node ) => node.swiper.realIndex ) ).toBe( expected );
			await expect.poll( () => page.$eval( '.swiper', ( node ) => node.swiper.animating ) ).toBe( false );
		}
	}

	test( 'Sweep with Infinite loop: every arrow click moves on', async ( { page } ) => {
		const errors = await open( page, 'fade-sweep-loop' );
		await goesRound( page );
		expect( errors ).toEqual( [] );
	} );

	test( 'Sweep with Infinite loop, reduced motion: every arrow click moves on', async ( { browser } ) => {
		const context = await browser.newContext( { reducedMotion: 'reduce', ignoreHTTPSErrors: true, baseURL: test.info().project.use.baseURL } );
		const page = await context.newPage();
		await open( page, 'fade-sweep-loop' );
		await goesRound( page );
		await context.close();
	} );

	test( 'reduced motion: no sweep animation', async ( { browser } ) => {
		const context = await browser.newContext( { reducedMotion: 'reduce', ignoreHTTPSErrors: true, baseURL: test.info().project.use.baseURL } );
		const page = await context.newPage();
		await open( page, 'fade-sweep' );
		await page.locator( '.swiper-button-next' ).first().click();
		await page.waitForTimeout( 200 );
		const names = await page.$$eval( '.swiper-slide', ( list ) => list.map( ( slide ) => getComputedStyle( slide ).animationName ) );
		expect( names.every( ( name ) => 'none' === name ) ).toBe( true );
		await context.close();
	} );
} );
