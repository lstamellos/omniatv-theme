/**
 * Compares what the editors show with what the site shows, element by element:
 * sizes, type and colours of the text column, and the order of the articles in
 * the front page's sections, on a usual and on an ultrawide screen.
 *
 * usage: node check.js <directory given to setup.sh> [url]
 * Screenshots of both go to <directory>/otv-shots. Exits 1 on any difference.
 */
const { chromium } = require( 'playwright' );
const fs = require( 'fs' );

const dir = process.argv[ 2 ];
const base = process.argv[ 3 ] || 'http://localhost:8089';
const ids = JSON.parse( fs.readFileSync( dir + '/otv-check.json' ) );
const shots = dir + '/otv-shots';
fs.mkdirSync( shots, { recursive: true } );

// Selectors inside the text column; "" is the column itself.
const PARTS = [ '', 'p', 'p a', 'h2.wp-block-heading', 'h3.wp-block-heading', 'blockquote', 'li', 'td', '.wp-element-button', '.otv-support__button', '.wp-block-omniatv-selected-posts .otv-badge', '.wp-block-omniatv-selected-posts .otv-card__title' ];
const PROPS = [ 'font-family', 'font-size', 'font-weight', 'line-height', 'color', 'background-color' ];

function measure( [ root, parts, props ] ) {
	const box = document.querySelector( root );
	const out = {};
	for ( const part of parts ) {
		const node = part ? box.querySelector( part ) : box;
		const name = part || 'text column';
		if ( ! node ) {
			out[ name ] = 'missing';
			continue;
		}
		const css = getComputedStyle( node );
		out[ name + ' / width' ] = Math.round( node.getBoundingClientRect().width );
		props.forEach( ( p ) => ( out[ name + ' / ' + p ] = css.getPropertyValue( p ) ) );
	}
	return out;
}

const sections = () => [ ...document.querySelectorAll( '.wp-block-omniatv-stories .otv-stories__inner, .wp-block-omniatv-stories.otv-stories' ) ]
	.filter( ( s ) => ! s.parentElement.closest( '.wp-block-omniatv-stories.otv-stories' ) )
	.map( ( s ) => [ ...s.querySelectorAll( 'h1,h2,h3,h4' ) ].map( ( h ) => h.textContent.trim().slice( 0, 30 ) ).join( ' | ' ) );

const widths = () => [ ...document.querySelectorAll( '.wp-block-omniatv-stories.otv-stories' ) ]
	.filter( ( s ) => ! s.parentElement.closest( '.wp-block-omniatv-stories.otv-stories' ) )
	.map( ( s ) => Math.round( s.getBoundingClientRect().width ) );

( async () => {
	const browser = await chromium.launch();
	const local = async ( context ) => context.route( ( u ) => u.hostname !== new URL( base ).hostname, ( r ) => r.abort() );

	const visitor = await browser.newContext( { viewport: { width: 1360, height: 900 } } );
	const editor = await browser.newContext( { viewport: { width: 1600, height: 4000 } } );
	await local( visitor );
	await local( editor );
	const site = await visitor.newPage();
	const admin = await editor.newPage();
	admin.setDefaultTimeout( 90000 );
	site.setDefaultTimeout( 90000 );
	await admin.goto( base + '/wp-login.php' );
	await admin.fill( '#user_login', 'admin' );
	await admin.fill( '#user_pass', 'pass' );
	await admin.click( '#wp-submit' );
	await admin.waitForLoadState( 'networkidle' );

	async function canvas( id ) {
		await admin.goto( `${ base }/wp-admin/post.php?post=${ id }&action=edit` );
		await admin.waitForFunction( () => window.wp && wp.data && wp.data.select( 'core/block-editor' ).getBlocks().length );
		await admin.evaluate( () => wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false ) );
		const frame = await ( await admin.waitForSelector( 'iframe[name="editor-canvas"]' ) ).contentFrame();
		// Wait for the server-rendered previews to arrive: no spinner left for a few
		// seconds. (The editor never goes network-idle on a slow machine.)
		for ( let quiet = 0, tries = 0; quiet < 3 && tries < 90; tries++ ) {
			await admin.waitForTimeout( 1000 );
			quiet = ( await frame.$( '.components-spinner' ) ) ? 0 : quiet + 1;
		}
		return frame;
	}

	let failures = 0;
	const report = ( what, a, b ) => {
		failures++;
		console.log( `${ what }: site ${ JSON.stringify( a ) }, editor ${ JSON.stringify( b ) }` );
	};

	// A usual screen, and an ultrawide one, where only the theme's widths stop the page.
	for ( const screen of [ 1600, 3440 ] ) {
		await admin.setViewportSize( { width: screen, height: 4000 } );

		for ( const [ kind, url ] of [ [ 'post', `/?p=${ ids.post }` ], [ 'page', `/?page_id=${ ids.page }` ] ] ) {
			const frame = await canvas( ids[ kind ] );
			// The site in a window as wide as the editor's canvas.
			await site.setViewportSize( { width: await frame.evaluate( () => window.innerWidth ), height: 900 } );
			await site.goto( base + url, { waitUntil: 'networkidle' } );
			const front = await site.evaluate( measure, [ '.otv-content-box', PARTS, PROPS ] );
			await ( await site.$( '.otv-content-box' ) ).screenshot( { path: `${ shots }/${ kind }-site-${ screen }.png` } );
			const edit = await frame.evaluate( measure, [ '.is-root-container', PARTS, PROPS ] );
			await ( await frame.$( '.is-root-container' ) ).screenshot( { path: `${ shots }/${ kind }-editor-${ screen }.png` } );
			for ( const key of Object.keys( front ) ) {
				const same = 'number' === typeof front[ key ] ? Math.abs( front[ key ] - edit[ key ] ) <= 2 : front[ key ] === edit[ key ];
				if ( ! same ) {
					report( `${ screen }px ${ kind }: ${ key }`, front[ key ], edit[ key ] );
				}
			}
		}

		const frame = await canvas( ids.front );
		await site.setViewportSize( { width: await frame.evaluate( () => window.innerWidth ), height: 900 } );
		await site.goto( base + '/', { waitUntil: 'networkidle' } );
		await site.screenshot( { path: `${ shots }/front-site-${ screen }.png`, fullPage: true } );
		const listed = await site.evaluate( sections );
		const previewed = await frame.evaluate( sections );
		await admin.screenshot( { path: `${ shots }/front-editor-${ screen }.png` } );
		if ( ! listed.length || JSON.stringify( listed ) !== JSON.stringify( previewed ) ) {
			report( `${ screen }px front page: articles of the sections`, listed, previewed );
		}
		const wide = await site.evaluate( widths );
		const drawn = await frame.evaluate( widths );
		if ( wide.length !== drawn.length || wide.some( ( w, i ) => Math.abs( w - drawn[ i ] ) > 2 ) ) {
			report( `${ screen }px front page: widths of the sections`, wide, drawn );
		}
	}

	await browser.close();
	console.log( failures ? `${ failures } differences` : 'The editors match the site.' );
	process.exit( failures ? 1 : 0 );
} )();
