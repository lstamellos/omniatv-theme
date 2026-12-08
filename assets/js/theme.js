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
				var old = txt.textContent;
				txt.textContent = a.getAttribute( 'data-copied' ) || 'OK';
				setTimeout( function () { txt.textContent = old; }, 1600 );
			}
		};
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( a.getAttribute( 'data-otv-copy' ) ).then( done );
		}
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
	doc.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'Escape' ) {
			return;
		}
		doc.querySelectorAll( '.otv-offcanvas__panel:not([hidden])' ).forEach( closePanel );
		doc.querySelectorAll( '.otv-scheme__menu:not([hidden])' ).forEach( function ( m ) { m.hidden = true; } );
		doc.querySelectorAll( 'details.otv-account__menu[open]' ).forEach( function ( d ) { d.open = false; } );
	} );

	/* Color scheme. */
	var KEY = root.getAttribute( 'data-otv-scheme-key' ) || 'otv-color-scheme';
	var mq = window.matchMedia ? window.matchMedia( '(prefers-color-scheme: dark)' ) : null;
	function apply( pref ) {
		var dark = pref === 'dark' || ( pref === 'auto' && mq && mq.matches );
		root.setAttribute( 'data-otv-scheme', pref );
		root.setAttribute( 'data-otv-resolved', dark ? 'dark' : 'light' );
		doc.querySelectorAll( '.otv-scheme__menu [data-scheme]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', b.getAttribute( 'data-scheme' ) === pref ? 'true' : 'false' );
		} );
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
			b.closest( '.otv-scheme__menu' ).hidden = true;
			return;
		}
		doc.querySelectorAll( '.otv-scheme__menu:not([hidden])' ).forEach( function ( m ) {
			if ( ! m.parentNode.contains( e.target ) ) {
				m.hidden = true;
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
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		} );
	}

	/*
	 * The article image, and images in the text that link to their own file,
	 * open in a lightbox, as on the previous theme. Ctrl/Cmd-click still opens the file.
	 */
	var lightbox = null;
	doc.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( '.wp-block-post-content a[href], a.otv-featured-image__box' );
		if ( ! a || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.target === '_blank' ) {
			return;
		}
		var img = a.querySelector( 'img' );
		if ( ! img || ! /\.(?:jpe?g|png|gif|webp|avif)(?:[?#].*)?$/i.test( a.getAttribute( 'href' ) ) || ! window.HTMLDialogElement ) {
			return;
		}
		e.preventDefault();
		if ( ! lightbox ) {
			lightbox = doc.createElement( 'dialog' );
			lightbox.className = 'otv-lightbox';
			lightbox.innerHTML = '<button type="button" class="otv-lightbox__close" aria-label="&times;">&times;</button><figure><img alt=""><figcaption></figcaption></figure>';
			lightbox.addEventListener( 'click', function ( ev ) {
				if ( ev.target === lightbox || ev.target.closest( '.otv-lightbox__close' ) ) { lightbox.close(); }
			} );
			lightbox.addEventListener( 'close', function () { lightbox.querySelector( 'img' ).removeAttribute( 'src' ); } );
			doc.body.appendChild( lightbox );
		}
		var label = a.closest( 'figure' ) && a.closest( 'figure' ).querySelector( 'figcaption' );
		var big = lightbox.querySelector( 'img' );
		big.src = a.href;
		big.alt = img.alt || '';
		lightbox.querySelector( 'figcaption' ).textContent = label ? label.textContent : '';
		lightbox.querySelector( '.otv-lightbox__close' ).setAttribute( 'aria-label', doc.documentElement.lang && doc.documentElement.lang.indexOf( 'el' ) === 0 ? 'Κλείσιμο' : 'Close' );
		lightbox.showModal();
	} );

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
