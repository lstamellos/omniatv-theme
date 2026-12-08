/* Live programme card: muted preview of a PeerTube programme, loaded when visible. */
( function () {
	'use strict';
	var cards = document.querySelectorAll( '.otv-sc[data-instance]' );
	if ( ! cards.length || ! ( 'IntersectionObserver' in window ) ) { return; }
	var mq = function ( q ) { return window.matchMedia && window.matchMedia( q ).matches; };
	var conn = navigator.connection || {};
	// Visitors who ask to save data or motion keep the picture.
	if ( mq( '(prefers-reduced-data: reduce)' ) || mq( '(prefers-reduced-motion: reduce)' ) || conn.saveData ) { return; }

	function start( card ) {
		var instance = card.dataset.instance, status = card.dataset.status, fixed = card.dataset.video;
		var media = card.querySelector( '.otv-sc__media' ), frame = null, current = '', timer = 0, visible = true;

		function embed( uuid, offset ) {
			var u = instance + '/videos/embed/' + encodeURIComponent( uuid ) +
				'?autoplay=1&muted=1&controls=0&title=0&warningTitle=0&peertubeLink=0&p2p=0&loop=0&api=0';
			if ( offset > 0 ) { u += '&start=' + Math.floor( offset ); }
			var f = document.createElement( 'iframe' );
			f.className = 'otv-sc__frame';
			f.src = u;
			f.title = '';
			f.tabIndex = -1;
			f.setAttribute( 'aria-hidden', 'true' );
			f.allow = 'autoplay; encrypted-media; picture-in-picture';
			f.referrerPolicy = 'strict-origin-when-cross-origin';
			f.addEventListener( 'load', function () { if ( f === frame ) { card.classList.add( 'is-playing' ); } } );
			if ( frame ) { frame.remove(); }
			card.classList.remove( 'is-playing' );
			frame = f;
			media.appendChild( f );
		}

		function tick() {
			timer = 0;
			if ( ! visible || document.hidden ) { return; }
			if ( ! status ) {
				if ( ! frame ) { current = fixed; embed( fixed, 0 ); }
				return;
			}
			fetch( status, { cache: 'no-store', credentials: 'omit' } ).then( function ( r ) {
				if ( ! r.ok ) { throw 0; }
				return r.json();
			} ).then( function ( s ) {
				var uuid = s && s.current && s.current.uuid;
				if ( ! uuid || ! /^[A-Za-z0-9-]{1,64}$/.test( uuid ) ) { throw 0; }
				if ( uuid !== current ) {
					current = uuid;
					embed( uuid, s.mode === 'vod' ? Number( s.elapsedSeconds ) || 0 : 0 );
				}
			} ).catch( function () {
				if ( fixed && ! frame ) { current = fixed; embed( fixed, 0 ); }
			} ).then( function () {
				if ( visible && ! timer ) { timer = setTimeout( tick, 30000 ); }
			} );
		}

		// Pause everything while off screen or in a background tab.
		new IntersectionObserver( function ( e ) {
			visible = e[ 0 ].isIntersecting;
			if ( visible && ! timer ) { tick(); }
			if ( ! visible && frame ) { frame.remove(); frame = null; current = ''; card.classList.remove( 'is-playing' ); }
		}, { rootMargin: '100px' } ).observe( card );
		document.addEventListener( 'visibilitychange', function () { if ( ! document.hidden && visible && ! timer ) { tick(); } } );
		tick();
	}

	// Wait until a card is near the viewport before doing anything at all.
	var io = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( en ) {
			if ( en.isIntersecting ) { io.unobserve( en.target ); start( en.target ); }
		} );
	}, { rootMargin: '100px' } );
	cards.forEach( function ( c ) { io.observe( c ); } );
}() );
