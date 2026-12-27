/* OmniaTV theme: small progressive enhancements. No dependencies. */
( function () {
	'use strict';

	var doc = document;
	var root = doc.documentElement;

	/* Video facade: load the player only on click. */
	doc.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.otv-video__facade' );
		if ( ! btn ) {
			return;
		}
		var fig = btn.closest( '.otv-video' );
		var src = fig && fig.getAttribute( 'data-embed' );
		if ( ! src ) {
			return;
		}
		e.preventDefault();
		/* The address is in the page's markup, which post authors can write: only another site's player. */
		var url = new URL( src, window.location.href );
		if ( ! /^https?:$/.test( url.protocol ) || url.origin === window.location.origin ) {
			return;
		}
		var iframe = doc.createElement( 'iframe' );
		iframe.src = src + ( src.indexOf( '?' ) > -1 ? '&' : '?' ) + 'autoplay=1';
		iframe.title = fig.getAttribute( 'data-title' ) || '';
		iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen';
		iframe.setAttribute( 'allowfullscreen', '' );
		/* Players such as YouTube refuse to play without the page's origin as referrer. */
		iframe.referrerPolicy = 'strict-origin-when-cross-origin';
		iframe.setAttribute( 'sandbox', 'allow-same-origin allow-scripts allow-popups allow-forms allow-presentation' );
		fig.classList.add( 'is-playing' );
		btn.replaceWith( iframe );
		iframe.focus();
	} );

	/* Copy link. */
	doc.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( '[data-otv-copy]' );
		if ( ! a ) {
			return;
		}
		e.preventDefault();
		var txt = a.querySelector( '.otv-share__txt' );
		var done = function () {
			if ( txt ) {
				var old = txt.otvText || ( txt.otvText = txt.textContent );
				txt.textContent = a.getAttribute( 'data-copied' ) || 'OK';
				txt.classList.add( 'is-done' );
				setTimeout( function () {
					txt.textContent = old;
					txt.classList.remove( 'is-done' );
				}, 1600 );
			}
		};
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( a.getAttribute( 'data-otv-copy' ) ).then( done );
		}
	} );

	/* Live search: fetch its script and styles when the box is first used. */
	var liveReady;
	doc.addEventListener( 'focusin', function ( e ) {
		var form = e.target.closest( 'form[data-otv-live]' );
		var files = window.otvLiveFiles;
		if ( ! form || form.otvLive || ! files ) {
			return;
		}
		form.otvLive = true;
		liveReady = liveReady || Promise.all( [ [ 'link', files.css ], [ 'script', files.js ] ].map( function ( file ) {
			return new Promise( function ( resolve, reject ) {
				var node = doc.createElement( file[ 0 ] );
				node.onload = resolve;
				node.onerror = reject;
				if ( 'link' === file[ 0 ] ) {
					node.rel = 'stylesheet';
					node.href = file[ 1 ];
				} else {
					node.src = file[ 1 ];
				}
				doc.head.appendChild( node );
			} );
		} ) );
		liveReady.then( function () { window.otvLiveSearch( form ); }, function () {} );
	} );

	/* Off-canvas menu. */
	function closePanel( panel ) {
		var btn = doc.querySelector( '[aria-controls="' + panel.id + '"]' );
		panel.hidden = true;
		root.classList.remove( 'otv-offcanvas-open' );
		if ( btn ) {
			btn.setAttribute( 'aria-expanded', 'false' );
			btn.focus();
		}
	}
	doc.addEventListener( 'click', function ( e ) {
		var open = e.target.closest( '.otv-offcanvas__open' );
		if ( open ) {
			var panel = doc.getElementById( open.getAttribute( 'aria-controls' ) );
			panel.hidden = false;
			open.setAttribute( 'aria-expanded', 'true' );
			root.classList.add( 'otv-offcanvas-open' );
			var first = panel.querySelector( 'a, button' );
			if ( first ) {
				first.focus();
			}
			return;
		}
		var close = e.target.closest( '.otv-offcanvas__close' );
		if ( close ) {
			closePanel( close.closest( '.otv-offcanvas__panel' ) );
		}
	} );
	function closeScheme( menu ) {
		menu.hidden = true;
		menu.previousElementSibling.setAttribute( 'aria-expanded', 'false' );
	}
	doc.addEventListener( 'keydown', function ( e ) {
		/* The open off-canvas menu covers the page: Tab stays inside it. */
		var panel = 'Tab' === e.key && doc.querySelector( '.otv-offcanvas__panel:not([hidden])' );
		if ( panel ) {
			var items = panel.querySelectorAll( 'a[href], button' );
			var edge = items[ e.shiftKey ? 0 : items.length - 1 ];
			if ( doc.activeElement === edge || ! panel.contains( doc.activeElement ) ) {
				e.preventDefault();
				items[ e.shiftKey ? items.length - 1 : 0 ].focus();
			}
			return;
		}
		if ( e.key !== 'Escape' ) {
			return;
		}
		doc.querySelectorAll( '.otv-offcanvas__panel:not([hidden])' ).forEach( closePanel );
		doc.querySelectorAll( '.otv-scheme__menu:not([hidden])' ).forEach( closeScheme );
		doc.querySelectorAll( 'details.otv-account__menu[open]' ).forEach( function ( d ) { d.open = false; } );
	} );

	/* Color scheme. */
	var KEY = root.getAttribute( 'data-otv-scheme-key' ) || 'otv-color-scheme';
	var mq = window.matchMedia ? window.matchMedia( '(prefers-color-scheme: dark)' ) : null;
	/* Embedded posts cannot read the choice (sandboxed iframe): tell them. */
	function tell( win ) {
		win.postMessage( { otvScheme: root.getAttribute( 'data-otv-resolved' ) }, '*' );
	}
	window.addEventListener( 'message', function ( e ) {
		if ( e.data && 'scheme?' === e.data.otv && e.source ) {
			tell( e.source );
		}
	} );
	function apply( pref ) {
		var dark = pref === 'dark' || ( pref === 'auto' && mq && mq.matches );
		root.setAttribute( 'data-otv-scheme', pref );
		root.setAttribute( 'data-otv-resolved', dark ? 'dark' : 'light' );
		doc.querySelectorAll( '.otv-scheme__menu [data-scheme]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', b.getAttribute( 'data-scheme' ) === pref ? 'true' : 'false' );
		} );
		doc.querySelectorAll( 'iframe.wp-embedded-content' ).forEach( function ( f ) { tell( f.contentWindow ); } );
	}
	apply( root.getAttribute( 'data-otv-scheme' ) || 'auto' );
	if ( mq && mq.addEventListener ) {
		mq.addEventListener( 'change', function () { apply( root.getAttribute( 'data-otv-scheme' ) || 'auto' ); } );
	}
	doc.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( '.otv-scheme__toggle' );
		if ( t ) {
			var menu = t.nextElementSibling;
			menu.hidden = ! menu.hidden;
			t.setAttribute( 'aria-expanded', menu.hidden ? 'false' : 'true' );
			return;
		}
		var b = e.target.closest( '.otv-scheme__menu [data-scheme]' );
		if ( b ) {
			var pref = b.getAttribute( 'data-scheme' );
			try {
				if ( pref === 'auto' ) {
					localStorage.removeItem( KEY );
				} else {
					localStorage.setItem( KEY, pref );
				}
			} catch ( err ) {}
			apply( pref );
			var open = b.closest( '.otv-scheme__menu' );
			closeScheme( open );
			open.previousElementSibling.focus();
			return;
		}
		doc.querySelectorAll( '.otv-scheme__menu:not([hidden])' ).forEach( function ( m ) {
			if ( ! m.parentNode.contains( e.target ) ) {
				closeScheme( m );
			}
		} );
		doc.querySelectorAll( 'details.otv-account__menu[open]' ).forEach( function ( d ) {
			if ( ! d.contains( e.target ) ) {
				d.open = false;
			}
		} );
	} );

	/*
	 * Sticky header: past the header's own height, mark the page so the CSS
	 * fixes the header at the top (desktop) or shadows the top bar (mobile).
	 * The header's place in the page keeps its height meanwhile, so nothing
	 * below it jumps.
	 * Back to top: visible after one screen of scrolling.
	 * Both follow one scroll listener, at most once per frame.
	 */
	var header = doc.querySelector( '.otv-header' );
	var place  = header && header.parentElement;
	var totop  = doc.querySelector( '.otv-totop' );
	var stuck  = false;
	var limit  = 0;
	var ticking = false;
	var measure = function () {
		if ( place && ! stuck ) {
			limit = place.getBoundingClientRect().top + window.scrollY + header.offsetHeight;
		}
	};
	var update = function () {
		ticking = false;
		var y = window.scrollY;
		if ( place ) {
			var on = y > limit;
			if ( on !== stuck ) {
				if ( on ) {
					place.style.minHeight = header.offsetHeight + 'px';
				}
				stuck = on;
				root.classList.toggle( 'otv-header-stuck', on );
				if ( on ) {
					// In-page links scroll to just below the stuck header (see theme.css).
					var bar = 'fixed' === getComputedStyle( header ).position ? header : header.querySelector( '.otv-header__top' );
					if ( bar ) {
						root.style.scrollPaddingTop = ( bar.offsetHeight + ( parseFloat( getComputedStyle( bar ).top ) || 0 ) + 16 ) + 'px';
					}
				} else {
					place.style.minHeight = '';
					measure();
				}
			}
		}
		if ( totop ) {
			totop.classList.toggle( 'is-visible', y > window.innerHeight );
		}
	};
	if ( place || totop ) {
		measure();
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}, { passive: true } );
		window.addEventListener( 'resize', function () {
			if ( stuck ) {
				stuck = false;
				root.classList.remove( 'otv-header-stuck' );
				place.style.minHeight = '';
				root.style.scrollPaddingTop = '';
			}
			measure();
			update();
		} );
		update();
	}
	if ( totop ) {
		totop.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			window.scrollTo( { top: 0, behavior: still ? 'auto' : 'smooth' } );
		} );
	}

	/* Embedded Fediverse posts: ask the instance how tall the post is. */
	var posts = doc.querySelectorAll( 'iframe.otv-fediverse--post' );
	if ( posts.length ) {
		posts.forEach( function ( frame, i ) {
			var ask = function () {
				frame.contentWindow.postMessage( { type: 'setHeight', id: i + 1 }, new URL( frame.src ).origin );
			};
			frame.addEventListener( 'load', ask );
		} );
		window.addEventListener( 'message', function ( e ) {
			var d = e.data;
			var frame = d && 'setHeight' === d.type && posts[ d.id - 1 ];
			if ( frame && frame.contentWindow === e.source && d.height > 0 ) {
				frame.height = d.height;
			}
		} );
	}
} )();
