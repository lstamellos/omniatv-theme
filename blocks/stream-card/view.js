/* Live programme card: muted preview of a PeerTube programme, loaded when visible. */
( function () {
	'use strict';
	var cards = document.querySelectorAll( '.otv-sc[data-instance]' );
	if ( ! cards.length || ! ( 'IntersectionObserver' in window ) ) { return; }
	var mq = function ( q ) { return window.matchMedia && window.matchMedia( q ).matches; };
	var conn = navigator.connection || {};
	// Visitors who ask to save data or motion keep the picture, but still read what is on.
	var still = mq( '(prefers-reduced-data: reduce)' ) || mq( '(prefers-reduced-motion: reduce)' ) || conn.saveData;

	function start( card ) {
		var instance = card.dataset.instance, status = card.dataset.status, fixed = card.dataset.video;
		var subtitles = card.dataset.subtitles === '1', asked = 0, captioned = false;
		var sizes = 0, sized = false;
		var language = ( document.documentElement.lang || '' ).split( '-' )[ 0 ].toLowerCase();
		if ( still && ! card.querySelector( '.otv-sc__now' ) ) { return; }
		var media = card.querySelector( '.otv-sc__media' ), frame = null, current = '', timer = 0, visible = true, giveUp = 0, away = 0;
		var origin = new URL( instance, location.href ).origin, position = 0, failed = '', failures = 0;
		var wrap = card.parentNode.classList.contains( 'otv-sc-wrap' ) ? card.parentNode : null;

		// With an original element underneath, show the card only while the preview plays.
		function live( on ) {
			if ( wrap ) { wrap.classList.toggle( 'is-live', on ); }
		}
		function drop() {
			clearTimeout( giveUp );
			if ( frame ) { frame.remove(); frame = null; }
			current = '';
			card.classList.remove( 'is-playing' );
			live( false );
		}

		// The preview did not start, or stopped moving. Give up on a video after three tries.
		function fail() {
			if ( ! document.hidden ) {
				failures = current === failed ? failures + 1 : 1;
				failed = current;
			}
			drop();
		}

		// The preview is muted, so show the video's subtitles when it has any: those in the
		// page's language, or else the first ones. Track ids are language codes.
		function call( method, params ) {
			var id = Math.floor( Math.random() * 1e9 ) + 1;
			frame.contentWindow.postMessage( JSON.stringify( { id: id, method: 'peertube::' + method, params: params } ), origin );
			return id;
		}
		function choose( tracks ) {
			if ( ! Array.isArray( tracks ) || ! tracks.length ) { return; }
			var own = tracks.filter( function ( t ) { return String( t.id ).split( '-' )[ 0 ].toLowerCase() === language; } )[ 0 ];
			call( 'setCaption', ( own || tracks[ 0 ] ).id );
		}

		// The player picks a resolution by the connection's speed, up to 1080p for a picture
		// the size of a card. Ask for the smallest one that fills it, 480p at most.
		function fit( list ) {
			list = ( Array.isArray( list ) ? list : [] ).filter( function ( r ) { return r.height > 0; } )
				.sort( function ( a, b ) { return a.height - b.height; } );
			if ( ! list.length ) { return; }
			var want = Math.min( 480, media.clientHeight * ( window.devicePixelRatio || 1 ) );
			var pick = list.filter( function ( r ) { return r.height >= want; } )[ 0 ] || list[ list.length - 1 ];
			sized = true;
			call( 'setResolution', pick.id );
		}

		// The player's API (jschannel messages). Only an advancing position counts as playing:
		// the player page also loads, and even reports "playing", when no video comes.
		window.addEventListener( 'message', function ( e ) {
			if ( ! frame || e.source !== frame.contentWindow || e.origin !== origin ) { return; }
			var m;
			try { m = JSON.parse( e.data ); } catch ( x ) { return; }
			if ( m && asked && m.id === asked && ! m.method ) {
				asked = 0;
				choose( m.result );
				return;
			}
			if ( m && sizes && m.id === sizes && ! m.method ) {
				sizes = 0;
				fit( m.result );
				return;
			}
			if ( ! m || ! m.params ) { return; }
			if ( m.method === 'peertube::__ready' && m.params.type === 'publish-request' ) {
				e.source.postMessage( JSON.stringify( { method: 'peertube::__ready', params: { type: 'publish-reply', publish: [] } } ), origin );
			}
			if ( m.method !== 'peertube::playbackStatusUpdate' ) { return; }
			// The list is empty until the player has read the video's playlist.
			if ( ! sized && ! sizes ) { sizes = call( 'getResolutions' ); }
			if ( m.params.playbackState !== 'playing' ) { return; }
			var now = Number( m.params.position ) || 0;
			// The first positions are 0 and then the start offset; neither shows movement.
			if ( position > 0 && now > position ) {
				failures = 0;
				if ( subtitles && ! captioned ) {
					captioned = true;
					asked = call( 'getCaptions' );
				}
				card.classList.add( 'is-playing' );
				live( true );
				clearTimeout( giveUp );
				giveUp = setTimeout( fail, 8000 );
			}
			position = now;
		} );

		function embed( uuid, offset ) {
			if ( uuid === failed && failures >= 3 ) { drop(); return; }
			current = uuid;
			position = 0;
			asked = 0;
			captioned = false;
			sizes = 0;
			sized = false;
			var u = instance + '/videos/embed/' + encodeURIComponent( uuid ) +
				'?autoplay=1&muted=1&controls=0&title=0&warningTitle=0&peertubeLink=0&p2p=0&loop=0&api=1';
			if ( offset > 0 ) { u += '&start=' + Math.floor( offset ); }
			var f = document.createElement( 'iframe' );
			f.className = 'otv-sc__frame';
			f.src = u;
			f.title = '';
			f.tabIndex = -1;
			f.setAttribute( 'aria-hidden', 'true' );
			f.allow = 'autoplay; encrypted-media; picture-in-picture';
			f.referrerPolicy = 'strict-origin-when-cross-origin';
			f.setAttribute( 'sandbox', 'allow-scripts allow-same-origin allow-presentation' );
			if ( frame ) { frame.remove(); }
			card.classList.remove( 'is-playing' );
			frame = f;
			media.appendChild( f );
			clearTimeout( giveUp );
			giveUp = setTimeout( fail, 20000 );
		}

		// The programme on air, under the picture.
		var now = card.querySelector( '.otv-sc__now' );
		function announce( s ) {
			if ( ! now ) { return; }
			var p = s && s.current, name = p && typeof p.name === 'string' ? p.name : '';
			var onAir = !! p && ( true === p.isLive || s.mode === 'live' );
			now.querySelector( '.otv-sc__name' ).textContent = name;
			now.querySelector( '.otv-sc__live' ).hidden = ! onAir;
			now.hidden = ! name && ! onAir;
		}

		function tick() {
			timer = 0;
			if ( ! visible || document.hidden ) { return; }
			if ( ! status ) {
				if ( ! frame && ! still ) { embed( fixed, 0 ); }
				return;
			}
			fetch( status, { cache: 'no-store', credentials: 'omit' } ).then( function ( r ) {
				if ( ! r.ok ) { throw 0; }
				return r.json();
			} ).then( function ( s ) {
				var uuid = s && s.current && s.current.uuid;
				if ( ! uuid || ! /^[A-Za-z0-9-]{1,64}$/.test( uuid ) ) { throw 0; }
				announce( s );
				if ( ! still && uuid !== current ) {
					embed( uuid, s.mode === 'vod' ? Number( s.elapsedSeconds ) || 0 : 0 );
				}
			} ).catch( function () {
				announce( null );
				if ( fixed ) { if ( ! frame && ! still ) { embed( fixed, 0 ); } } else { drop(); }
			} ).then( function () {
				if ( visible && ! timer ) { timer = setTimeout( tick, 30000 ); }
			} );
		}

		// Stop everything after a minute off screen or in a background tab.
		new IntersectionObserver( function ( e ) {
			visible = e[ 0 ].isIntersecting;
			clearTimeout( away );
			if ( visible && ! timer ) { tick(); }
			// A short scroll away keeps the preview playing; only a longer one stops it.
			if ( ! visible && frame ) { away = setTimeout( drop, 60000 ); }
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
