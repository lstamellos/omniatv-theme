#!/usr/bin/env node
/*
 * Checks to run before a release, against a local or staging WordPress with
 * this theme. No packages: Node 22 and a Chrome or Chromium.
 *
 *   node tools/visual-check.mjs shots  <dir>          pictures of the site pages
 *   node tools/visual-check.mjs diff   <dirA> <dirB>  compare two sets of pictures
 *   node tools/visual-check.mjs editor [<dir>]        editors against the site
 *
 * Environment:
 *   OTV_URL    site address (default http://localhost:8095)
 *   OTV_USER   account for "editor" (an administrator)
 *   OTV_PASS   its password
 *   OTV_PAGES  site paths for "shots", space separated
 *   CHROME     browser binary (default google-chrome)
 *
 * "diff" and "editor" exit with 1 when something differs.
 */
import { spawn } from 'node:child_process';
import { mkdtempSync, mkdirSync, readFileSync, readdirSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const BASE = ( process.env.OTV_URL || 'http://localhost:8095' ).replace( /\/$/, '' );
const PAGES = ( process.env.OTV_PAGES || '/ /latest/ /about/ /?s=a' ).split( /\s+/ ).filter( Boolean );
const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );

async function browser() {
	const dir = mkdtempSync( join( tmpdir(), 'otv-chrome-' ) );
	const proc = spawn( process.env.CHROME || 'google-chrome', [ '--headless=new', '--no-sandbox', '--hide-scrollbars', '--disable-gpu', '--force-color-profile=srgb', '--remote-debugging-port=0', `--user-data-dir=${ dir }`, 'about:blank' ], { stdio: [ 'ignore', 'ignore', 'pipe' ] } );
	const ws = await new Promise( ( resolve, reject ) => {
		let err = '';
		proc.stderr.on( 'data', ( d ) => {
			err += d;
			const m = err.match( /DevTools listening on (ws:\/\/\S+)/ );
			if ( m ) resolve( m[ 1 ] );
		} );
		proc.on( 'exit', () => reject( new Error( err ) ) );
	} );
	const socket = new WebSocket( ws );
	await new Promise( ( r ) => socket.addEventListener( 'open', r, { once: true } ) );
	let id = 0;
	const waiting = new Map();
	socket.addEventListener( 'message', ( e ) => {
		const msg = JSON.parse( e.data );
		const w = waiting.get( msg.id );
		if ( ! w ) return;
		waiting.delete( msg.id );
		if ( msg.error ) w.reject( new Error( msg.error.message ) );
		else w.resolve( msg.result );
	} );
	const send = ( method, params = {}, sessionId ) => new Promise( ( resolve, reject ) => {
		waiting.set( ++id, { resolve, reject } );
		socket.send( JSON.stringify( { id, method, params, sessionId } ) );
	} );
	const { targetId } = await send( 'Target.createTarget', { url: 'about:blank' } );
	const { sessionId } = await send( 'Target.attachToTarget', { targetId, flatten: true } );
	const page = {
		send: ( m, p ) => send( m, p, sessionId ),
		async eval( expression ) {
			const r = await page.send( 'Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true } );
			if ( r.exceptionDetails ) throw new Error( r.exceptionDetails.exception?.description || r.exceptionDetails.text );
			return r.result.value;
		},
		async until( expression, ms = 30000 ) {
			for ( const end = Date.now() + ms; Date.now() < end; await sleep( 250 ) ) {
				try {
					if ( await page.eval( `!!(${ expression })` ) ) return true;
				} catch {} // The page is between two documents.
			}
			return false;
		},
		async size( width, height = 900 ) {
			await page.send( 'Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 600 } );
		},
		async scheme( value ) {
			await page.send( 'Emulation.setEmulatedMedia', { features: [ { name: 'prefers-color-scheme', value }, { name: 'prefers-reduced-motion', value: 'reduce' } ] } );
		},
		async go( url ) {
			await page.send( 'Page.navigate', { url } );
			await sleep( 200 );
			await page.until( 'document.readyState === "complete"' );
		},
		async shot( file, full = true ) {
			const r = await page.send( 'Page.captureScreenshot', { format: 'png', captureBeyondViewport: full } );
			writeFileSync( file, Buffer.from( r.data, 'base64' ) );
		},
		async close() {
			socket.close();
			proc.kill();
			await sleep( 300 );
			rmSync( dir, { recursive: true, force: true } );
		},
	};
	await page.send( 'Page.enable' );
	return page;
}

/* Lazy images load and web fonts settle before a picture is taken. */
const settle = `(async () => {
	document.querySelectorAll( 'img[loading=lazy]' ).forEach( ( i ) => { i.loading = 'eager'; } );
	await Promise.all( [ ...document.images ].map( ( i ) => i.complete ? 0 : new Promise( ( r ) => { i.onload = i.onerror = r; } ) ) );
	await document.fonts.ready;
	await Promise.all( [ ...document.images ].map( ( i ) => i.decode().catch( () => 0 ) ) );
	const still = document.createElement( 'style' );
	still.textContent = '*, *::before, *::after { transition: none !important; animation: none !important; caret-color: transparent !important; }';
	document.head.append( still );
})()`;

async function shots( out ) {
	mkdirSync( out, { recursive: true } );
	const page = await browser();
	for ( const scheme of [ 'light', 'dark' ] ) {
		await page.scheme( scheme );
		for ( const width of [ 1440, 390 ] ) {
			await page.size( width );
			for ( const [ i, path ] of PAGES.entries() ) {
				await page.go( BASE + path );
				await page.eval( settle );
				await sleep( 500 );
				// A first picture draws what lies below the window; the second one is kept.
				await page.shot( join( out, `${ String( i ).padStart( 2, '0' ) }-${ width }-${ scheme }.png` ) );
				await sleep( 500 );
				await page.shot( join( out, `${ String( i ).padStart( 2, '0' ) }-${ width }-${ scheme }.png` ) );
			}
		}
	}
	await page.close();
}

async function diff( a, b ) {
	const page = await browser();
	let bad = 0;
	const uri = ( f ) => 'data:image/png;base64,' + readFileSync( f ).toString( 'base64' );
	for ( const name of readdirSync( a ).filter( ( f ) => f.endsWith( '.png' ) ).sort() ) {
		const r = await page.eval( `(async () => {
			const load = ( src ) => new Promise( ( ok, no ) => { const i = new Image(); i.onload = () => ok( i ); i.onerror = no; i.src = src; } );
			const [ x, y ] = await Promise.all( [ load( ${ JSON.stringify( uri( join( a, name ) ) ) } ), load( ${ JSON.stringify( uri( join( b, name ) ) ) } ) ] );
			const data = ( i ) => { const c = new OffscreenCanvas( i.width, i.height ).getContext( '2d' ); c.drawImage( i, 0, 0 ); return c.getImageData( 0, 0, i.width, i.height ).data; };
			const size = x.width + 'x' + x.height + ' / ' + y.width + 'x' + y.height;
			if ( x.width !== y.width || x.height !== y.height ) return { size, count: -1 };
			const p = data( x ), q = data( y );
			let count = 0, top = 1e9, bottom = 0;
			for ( let i = 0; i < p.length; i += 4 ) {
				if ( Math.abs( p[ i ] - q[ i ] ) + Math.abs( p[ i + 1 ] - q[ i + 1 ] ) + Math.abs( p[ i + 2 ] - q[ i + 2 ] ) > 24 ) {
					count++;
					const row = Math.floor( i / 4 / x.width );
					top = Math.min( top, row ); bottom = Math.max( bottom, row );
				}
			}
			return { size, count, top, bottom };
		})()` );
		if ( r.count !== 0 ) {
			bad++;
			console.log( `${ name }: ${ r.count < 0 ? 'size ' + r.size : r.count + ' pixels, rows ' + r.top + '-' + r.bottom }` );
		}
	}
	console.log( bad ? `${ bad } pictures differ.` : 'No differences.' );
	await page.close();
	process.exitCode = bad ? 1 : 0;
}

/*
 * What a reader and an editor should agree on. Each entry: a name, the element
 * on the site, the element in the editor's canvas, and the styles compared.
 */
const TYPE = [ 'fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'letterSpacing', 'color', 'width' ];
const BOX = [ 'fontFamily', 'fontSize', 'color', 'backgroundColor', 'width', 'height' ];
const ARTICLE = [
	[ 'title', '.otv-single-title', '.editor-post-title', TYPE ],
	[ 'paragraph', '.otv-content-box > p', '.is-root-container > p.wp-block-paragraph', TYPE ],
	[ 'heading', '.otv-content-box > h2', '.is-root-container > h2', TYPE ],
	[ 'quote', '.otv-content-box > blockquote', '.is-root-container > blockquote', BOX ],
	[ 'list item', '.otv-content-box li', '.is-root-container li', TYPE ],
	[ 'picture', '.otv-content-box .wp-block-image img', '.is-root-container .wp-block-image img', [ 'width', 'height' ] ],
	[ 'caption', '.otv-content-box .wp-block-image figcaption', '.is-root-container .wp-block-image figcaption', TYPE ],
	[ 'page background', 'body', 'body', [ 'backgroundColor' ] ],
];
const FRONT = [
	[ 'topic chips', '.otv-chips', '.otv-chips', BOX ],
	[ 'lead title', '.otv-st-lead .otv-st__title', '.otv-st-lead .otv-st__title', TYPE ],
	[ 'first of the latest', '.otv-st-list li:first-child .otv-st__title', '.otv-st-list li:first-child .otv-st__title', [ 'text' ] ],
	[ 'latest list', '.otv-hero__side .otv-box', '.otv-hero__side .otv-box', BOX ],
	[ 'support card', '.otv-hero__side .otv-support', '.otv-hero__side .otv-support', BOX ],
	[ 'topic boxes', '.otv-topics', '.otv-topics', [ 'width', 'height' ] ],
	[ 'page background', 'body', 'body', [ 'backgroundColor' ] ],
];

const measure = ( list, column ) => `(() => {
	const list = ${ JSON.stringify( list ) };
	return list.map( ( row ) => {
		const el = document.querySelector( row[ ${ column } ] );
		if ( ! el ) return null;
		const s = getComputedStyle( el ), box = el.getBoundingClientRect();
		return Object.fromEntries( row[ 3 ].map( ( p ) => [ p, p === 'width' || p === 'height' ? Math.round( box[ p ] ) : p === 'text' ? el.textContent.trim() : s[ p ] ] ) );
	} );
})()`;

/* The editor's canvas is an iframe of the same origin: run the script inside it. */
const inCanvas = ( script ) => `(() => {
	const frame = document.querySelector( 'iframe[name="editor-canvas"]' );
	return frame.contentWindow.eval( ${ JSON.stringify( script ) } );
})()`;

async function editor( out ) {
	if ( ! process.env.OTV_USER || ! process.env.OTV_PASS ) throw new Error( 'Set OTV_USER and OTV_PASS.' );
	if ( out ) mkdirSync( out, { recursive: true } );
	const page = await browser();
	await page.size( 1600, 1000 );
	await page.scheme( 'light' );
	await page.go( BASE + '/wp-login.php' );
	await page.eval( `(() => { document.querySelector( '#user_login' ).value = ${ JSON.stringify( process.env.OTV_USER ) }; document.querySelector( '#user_pass' ).value = ${ JSON.stringify( process.env.OTV_PASS ) }; document.querySelector( '#loginform' ).submit(); })()` );
	if ( ! await page.until( 'location.pathname.startsWith("/wp-admin")' ) ) throw new Error( 'Login failed.' );

	const api = async ( path ) => {
		await page.go( BASE + '/wp-admin/post-new.php' );
		await page.until( 'window.wp && wp.apiFetch' );
		return page.eval( `wp.apiFetch( { path: ${ JSON.stringify( path ) } } )` );
	};
	const [ post ] = await api( '/wp/v2/posts?per_page=1&orderby=date&_fields=id,link' );
	const settings = await api( '/wp/v2/settings' );
	const targets = [ [ 'article', post.id, post.link, ARTICLE ] ];
	if ( settings.page_on_front ) targets.push( [ 'front-page', settings.page_on_front, BASE + '/', FRONT ] );

	let bad = 0;
	for ( const [ name, id, link, list ] of targets ) {
		// The editor's column is narrower than the window: the site is measured at the same width.
		await page.go( `${ BASE }/wp-admin/post.php?post=${ id }&action=edit` );
		if ( ! await page.until( 'document.querySelector("iframe[name=editor-canvas]")?.contentDocument?.querySelector(".is-root-container > *")' ) ) throw new Error( name + ': the editor did not load.' );
		await page.eval( `wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false ); wp.data.dispatch( 'core/edit-post' ).closeGeneralSidebar();` );
		// Server-rendered blocks arrive one by one.
		await page.until( '!document.querySelector("iframe[name=editor-canvas]").contentDocument.querySelector(".components-spinner")' );
		await sleep( 2500 );
		const width = await page.eval( 'document.querySelector("iframe[name=editor-canvas]").clientWidth' );
		const inEditor = await page.eval( inCanvas( measure( list, 2 ) ) );
		if ( out ) await page.shot( join( out, `${ name }-editor.png` ), false );
		await page.size( width, 1000 );
		await page.go( link );
		await page.eval( settle );
		const onSite = await page.eval( measure( list, 1 ) );
		if ( out ) await page.shot( join( out, `${ name }-site.png` ) );
		await page.size( 1600, 1000 );

		console.log( `\n${ name } (${ width }px)` );
		list.forEach( ( [ label, , , props ], i ) => {
			const s = onSite[ i ], e = inEditor[ i ];
			if ( ! s && ! e ) return;
			if ( ! s || ! e ) {
				bad++;
				console.log( `  ${ label }: only ${ s ? 'on the site' : 'in the editor' }` );
				return;
			}
			const off = props.filter( ( p ) => typeof s[ p ] === 'number' ? Math.abs( s[ p ] - e[ p ] ) > 2 : s[ p ] !== e[ p ] );
			if ( off.length ) {
				bad++;
				console.log( `  ${ label }: ` + off.map( ( p ) => `${ p } ${ s[ p ] } / editor ${ e[ p ] }` ).join( '; ' ) );
			}
		} );
	}
	console.log( bad ? `\n${ bad } elements differ.` : '\nNo differences.' );
	await page.close();
	process.exitCode = bad ? 1 : 0;
}

const [ command, a, b ] = process.argv.slice( 2 );
const run = { shots: () => shots( a ), diff: () => diff( a, b ), editor: () => editor( a ) }[ command ];
if ( ! run || ( command === 'shots' && ! a ) || ( command === 'diff' && ! b ) ) {
	console.error( 'Usage: visual-check.mjs shots <dir> | diff <dirA> <dirB> | editor [<dir>]' );
	process.exit( 2 );
}
await run();
