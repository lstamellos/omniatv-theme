/* OmniaTV share buttons: the device share sheet and sharing to the reader's Fediverse instance. Loaded only with the share block. */
( function () {
	'use strict';

	var doc = document;
	var KEY = 'otv-fedi';

	/*
	 * One row of buttons. What does not fit the width moves into a panel opened
	 * by the (+) button; it is measured again whenever the width changes.
	 */
	function fit( box ) {
		var more = box.querySelector( ':scope > .otv-share__more' );
		var panel = box.querySelector( ':scope > .otv-share__panel' );
		var items = box.otvItems;
		var css = getComputedStyle( box );
		var gap = parseFloat( css.columnGap ) || 0;
		/* The width inside the frame: clientWidth would also count the padding, and is rounded. */
		var inner = box.getBoundingClientRect().width;
		[ 'paddingLeft', 'paddingRight', 'borderLeftWidth', 'borderRightWidth' ].forEach( function ( side ) { inner -= parseFloat( css[ side ] ) || 0; } );
		var used = 0;
		var shown = [];
		var i;
		items.forEach( function ( el ) { box.insertBefore( el, more ); } );
		more.hidden = true;
		close( box );
		panel.hidden = true;
		box.querySelectorAll( ':scope > *' ).forEach( function ( el ) {
			if ( el !== more && el !== panel && ! el.hidden ) { shown.push( el.getBoundingClientRect().width ); }
		} );
		shown.forEach( function ( w ) { used += w + gap; } );
		used -= gap;
		if ( used <= inner + 0.001 ) { return; }
		more.hidden = false;
		var room = inner - more.getBoundingClientRect().width - gap;
		var movable = items.filter( function ( el ) { return ! el.hidden; } );
		/* Keep the label and as many buttons as fit; the rest go to the panel in the same order. */
		var keep = 0;
		var width = 0;
		var label = box.querySelector( ':scope > .otv-share__label' );
		if ( label ) { width = label.getBoundingClientRect().width + gap; }
		for ( i = 0; i < movable.length; i++ ) {
			var w = movable[ i ].getBoundingClientRect().width + gap;
			if ( width + w > room + 0.001 ) { break; }
			width += w;
			keep++;
		}
		keep = Math.max( keep, 1 );
		movable.slice( keep ).forEach( function ( el ) { panel.appendChild( el ); } );
	}
	function close( box ) {
		var more = box.querySelector( ':scope > .otv-share__more' );
		var panel = box.querySelector( ':scope > .otv-share__panel' );
		if ( more.getAttribute( 'aria-expanded' ) === 'true' ) {
			more.setAttribute( 'aria-expanded', 'false' );
			panel.hidden = true;
		}
	}
	function initFit( box ) {
		var more = box.querySelector( ':scope > .otv-share__more' );
		var panel = box.querySelector( ':scope > .otv-share__panel' );
		if ( ! more || ! panel ) { return; }
		box.otvItems = [].filter.call( box.children, function ( el ) {
			return el !== more && el !== panel && el.classList.contains( 'otv-share__btn' );
		} );
		box.classList.add( 'is-fit' );
		var last = 0;
		var run = function () { last = box.clientWidth; fit( box ); };
		run();
		if ( window.ResizeObserver ) {
			new ResizeObserver( function () { if ( box.clientWidth !== last ) { run(); } } ).observe( box );
		} else {
			window.addEventListener( 'resize', run );
		}
		if ( doc.fonts && doc.fonts.ready ) { doc.fonts.ready.then( run ); }
		more.addEventListener( 'click', function () {
			var open = more.getAttribute( 'aria-expanded' ) !== 'true';
			more.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			panel.hidden = ! open;
			if ( open ) {
				var first = panel.querySelector( 'a, button' );
				if ( first && more.matches( ':focus-visible' ) ) { first.focus(); }
			}
		} );
		panel.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '[data-otv-copy]' ) ) { close( box ); }
		} );
		box.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && more.getAttribute( 'aria-expanded' ) === 'true' ) {
				close( box );
				more.focus();
			}
		} );
		box.addEventListener( 'focusout', function ( e ) {
			if ( e.relatedTarget && ! box.contains( e.relatedTarget ) ) { close( box ); }
		} );
	}
	doc.querySelectorAll( '.otv-share' ).forEach( initFit );
	doc.addEventListener( 'click', function ( e ) {
		doc.querySelectorAll( '.otv-share__more[aria-expanded="true"]' ).forEach( function ( m ) {
			if ( ! m.parentNode.contains( e.target ) ) { close( m.parentNode ); }
		} );
	} );

	/* Device share sheet, where the browser has one. */
	if ( navigator.share ) {
		doc.querySelectorAll( '[data-otv-native]' ).forEach( function ( b ) { b.hidden = false; } );
		doc.querySelectorAll( '.otv-share.is-fit' ).forEach( function ( box ) { fit( box ); } );
	}
	doc.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-otv-native]' );
		if ( b && navigator.share ) {
			navigator.share( { title: b.getAttribute( 'data-title' ), url: b.getAttribute( 'data-otv-native' ) } ).catch( function () {} );
		}
	} );

	/*
	 * Fediverse. Each server software has its own "compose" address; it is read
	 * from the instance's public nodeinfo. Unknown or unreachable: the Mastodon
	 * address, which most services understand.
	 */
	var PATHS = {
		friendica: 'compose?title={title}&body={text}',
		hubzilla: 'rpost?title={title}&body={text}',
		streams: 'rpost?title={title}&body={text}',
		forte: 'rpost?title={title}&body={text}',
		gnusocial: 'notice/new?status_textarea={text}',
		lemmy: 'create_post?url={url}&title={title}',
		kbin: 'new/link?url={url}',
		mbin: 'new/link?url={url}',
		diaspora: 'bookmarklet?title={title}&url={url}',
		microdotblog: 'post?text={text}'
	};

	function saved() {
		try { return JSON.parse( localStorage.getItem( KEY ) ) || {}; } catch ( err ) { return {}; }
	}
	function save( v ) {
		try { localStorage.setItem( KEY, JSON.stringify( v ) ); } catch ( err ) {}
	}
	function domainOf( v ) {
		v = String( v || '' ).trim().toLowerCase().replace( /^https?:\/\//, '' ).replace( /^@?[^@\/]+@/, '' ).replace( /[\/?#].*$/, '' );
		return /^[a-z0-9.-]+\.[a-z]{2,}$/.test( v ) ? v : '';
	}
	function getJSON( url ) {
		var ctl = window.AbortController ? new AbortController() : null;
		var t = ctl && setTimeout( function () { ctl.abort(); }, 4000 );
		return fetch( url, { signal: ctl && ctl.signal, credentials: 'omit', referrerPolicy: 'no-referrer' } ).then( function ( r ) {
			clearTimeout( t );
			if ( ! r.ok ) { throw new Error( r.status ); }
			return r.json();
		} );
	}
	function detect( domain ) {
		var s = saved();
		if ( s.domain === domain && s.software ) {
			return Promise.resolve( s.software );
		}
		return getJSON( 'https://' + domain + '/.well-known/nodeinfo' ).then( function ( j ) {
			var links = ( j && j.links ) || [];
			return getJSON( links[ links.length - 1 ].href );
		} ).then( function ( j ) {
			return String( ( j && j.software && j.software.name ) || '' ).toLowerCase().replace( /[^a-z0-9]/g, '' );
		} ).catch( function () { return ''; } ).then( function ( software ) {
			save( { domain: domain, software: software || 'mastodon' } );
			return software;
		} );
	}
	function shareUrl( domain, software, d ) {
		var text = d.title + '\n\n' + d.url + ( d.via ? '\n\nvia ' + d.via : '' );
		var path = PATHS[ software ] || 'share?text={text}';
		return 'https://' + domain + '/' + path
			.replace( '{text}', encodeURIComponent( text ) )
			.replace( '{title}', encodeURIComponent( d.title ) )
			.replace( '{url}', encodeURIComponent( d.url ) );
	}

	var dialog;
	function open( d ) {
		var t = d.i18n;
		if ( ! dialog ) {
			dialog = doc.createElement( 'dialog' );
			dialog.className = 'otv-fedi';
			dialog.setAttribute( 'aria-labelledby', 'otv-fedi-h' );
			dialog.innerHTML = '<form method="dialog" class="otv-fedi__form"><h2 id="otv-fedi-h" class="otv-fedi__h"></h2>'
				+ '<label class="otv-fedi__label" for="otv-fedi-i"></label>'
				+ '<input id="otv-fedi-i" class="otv-fedi__input" type="text" inputmode="url" autocomplete="url" autocapitalize="none" spellcheck="false" placeholder="mastodon.social" list="otv-fedi-l"><datalist id="otv-fedi-l"></datalist>'
				+ '<p class="otv-fedi__err" role="alert" hidden></p><p class="otv-fedi__help"></p>'
				+ '<div class="otv-fedi__actions"><button type="button" value="cancel" class="otv-fedi__cancel"></button><button type="submit" value="share" class="otv-fedi__go"></button></div></form>';
			doc.body.appendChild( dialog );
			dialog.addEventListener( 'click', function ( e ) {
				if ( e.target === dialog || e.target.closest( '.otv-fedi__cancel' ) ) { dialog.close(); }
			} );
			dialog.querySelector( 'form' ).addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				var data = dialog._data;
				var input = dialog.querySelector( 'input' );
				var err = dialog.querySelector( '.otv-fedi__err' );
				var domain = domainOf( input.value );
				if ( ! domain ) {
					err.textContent = data.i18n.invalid;
					err.hidden = false;
					input.focus();
					return;
				}
				var s = saved();
				if ( s.domain === domain && s.software ) {
					window.open( shareUrl( domain, s.software, data ), '_blank', 'noopener' );
					dialog.close();
					return;
				}
				/* Open the window now, while the click still counts, and point it at the instance once known. */
				var w = window.open( '', '_blank' );
				if ( w ) { w.opener = null; }
				dialog.close();
				detect( domain ).then( function ( software ) {
					var url = shareUrl( domain, software, data );
					if ( w ) { w.location.href = url; } else { window.location.href = url; }
				} );
			} );
		}
		dialog._data = d;
		dialog.querySelector( 'h2' ).textContent = t.heading;
		dialog.querySelector( 'label' ).textContent = t.label;
		dialog.querySelector( '.otv-fedi__help' ).textContent = t.help;
		dialog.querySelector( '.otv-fedi__cancel' ).textContent = t.cancel;
		dialog.querySelector( '.otv-fedi__go' ).textContent = t.share;
		dialog.querySelector( '.otv-fedi__err' ).hidden = true;
		var list = dialog.querySelector( 'datalist' );
		list.textContent = '';
		( d.instances || [] ).forEach( function ( i ) {
			var o = doc.createElement( 'option' );
			o.value = i;
			list.appendChild( o );
		} );
		var input = dialog.querySelector( 'input' );
		input.value = saved().domain || '';
		dialog.showModal();
		input.focus();
		input.select();
	}

	doc.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-otv-fedi]' );
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		var d;
		try { d = JSON.parse( b.getAttribute( 'data-otv-fedi' ) ); } catch ( err ) { return; }
		if ( ! window.HTMLDialogElement ) {
			var domain = domainOf( window.prompt( d.i18n.label, saved().domain || '' ) );
			if ( domain ) { window.open( shareUrl( domain, 'mastodon', d ), '_blank', 'noopener' ); }
			return;
		}
		open( d );
	} );

	/* QR code of the article link, drawn on the device by qr.js (loaded on first use). */
	var qrDialog;
	function loadQR( done ) {
		if ( 'function' === typeof window.otvQR ) { done(); return; }
		if ( 'string' !== typeof window.otvQRFile ) { return; }
		var sc = doc.createElement( 'script' );
		sc.src = window.otvQRFile;
		sc.onload = done;
		doc.head.appendChild( sc );
	}
	function showQR( d ) {
		var svg = window.otvQR( d.url );
		if ( ! qrDialog ) {
			qrDialog = doc.createElement( 'dialog' );
			qrDialog.className = 'otv-fedi otv-qr';
			qrDialog.setAttribute( 'aria-labelledby', 'otv-qr-h' );
			qrDialog.innerHTML = '<h2 id="otv-qr-h" class="otv-fedi__h"></h2><div class="otv-qr__code"></div><p class="otv-qr__title"></p>'
				+ '<div class="otv-fedi__actions"><button type="button" class="otv-fedi__cancel"></button><a class="otv-qr__dl" download></a></div>';
			doc.body.appendChild( qrDialog );
			qrDialog.addEventListener( 'click', function ( e ) {
				if ( e.target === qrDialog || e.target.closest( '.otv-fedi__cancel' ) ) { qrDialog.close(); }
			} );
		}
		qrDialog.querySelector( 'h2' ).textContent = d.i18n.heading;
		qrDialog.querySelector( '.otv-qr__code' ).innerHTML = svg;
		qrDialog.querySelector( '.otv-qr__code svg' ).setAttribute( 'role', 'img' );
		qrDialog.querySelector( '.otv-qr__code svg' ).setAttribute( 'aria-label', d.url );
		qrDialog.querySelector( '.otv-qr__title' ).textContent = d.title;
		qrDialog.querySelector( '.otv-fedi__cancel' ).textContent = d.i18n.close;
		var dl = qrDialog.querySelector( '.otv-qr__dl' );
		dl.textContent = d.i18n.download;
		dl.href = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( svg );
		dl.setAttribute( 'download', d.file + '-qr.svg' );
		qrDialog.showModal();
		qrDialog.querySelector( '.otv-fedi__cancel' ).focus();
	}
	doc.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-otv-qr]' );
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		var d;
		try { d = JSON.parse( b.getAttribute( 'data-otv-qr' ) ); } catch ( err ) { return; }
		loadQR( function () {
			if ( window.HTMLDialogElement ) { showQR( d ); } else { window.open( 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( window.otvQR( d.url ) ) ); }
		} );
	} );
}() );
