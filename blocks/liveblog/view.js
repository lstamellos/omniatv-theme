/* OmniaTV Liveblog block. Runs right before the Liveblog plugin's app (added inline before it). */
( function () {
	'use strict';

	var doc = document;
	var slot = doc.querySelector( '[data-otv-lb-key="' + window.otvLbKey + '"]' );
	var cfg;
	try { cfg = JSON.parse( slot.getAttribute( 'data-otv-lb' ) ); } catch ( err ) { return; }

	/* The plugin puts its container at the end of the article text: move it into the block. */
	var box = doc.getElementById( 'wpcom-liveblog-container' );
	if ( ! box ) {
		box = doc.createElement( 'div' );
		box.id = 'wpcom-liveblog-container';
		box.className = String( cfg.post );
	}
	slot.appendChild( box );

	/* Page size: the app reads it from its settings, the server from each request. */
	var per = Math.min( Math.max( parseInt( cfg.perPage, 10 ) || 20, 1 ), 100 );
	if ( window.liveblog_settings ) {
		window.liveblog_settings.entries_per_page = per;
	}

	/*
	 * A link to one entry (#123) makes the app jump to it. The page may be cached
	 * with an old "latest entry", so such requests ask for the latest one, and
	 * the next pages use a fresh one, fetched alongside.
	 */
	var hash = window.location.hash.match( /^#(\d+)$/ );
	var deep = hash ? hash[ 1 ] : '';
	var deepSession = !! deep;
	var anchor = '';
	var endpoint = String( ( window.liveblog_settings && window.liveblog_settings.endpoint_url ) || '' );
	function withPer( url ) {
		return url + ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'otv_lb_per_page=' + per;
	}
	if ( deepSession && endpoint && window.fetch ) {
		fetch( withPer( endpoint + 'get-entries/1/latest' ), { credentials: 'same-origin' } ).then( function ( r ) {
			return r.ok ? r.json() : null;
		} ).then( function ( j ) {
			var e = j && j.entries && j.entries[ 0 ];
			if ( e && e.id && e.timestamp ) { anchor = e.id + '-' + e.timestamp; }
		} ).catch( function () {} );
	}
	function setAnchor( url, a ) {
		return url.replace( /(jump-to-key-event\/\d+\/)[^/?]+/, '$1' + a ).replace( /(get-entries\/\d+\/)[^/?]+/, '$1' + a );
	}
	/*
	 * Polling for new entries: the app can be sent entries it already shows, as
	 * new ones, and then shows them twice. Tell the server what is already here,
	 * so it leaves those out (see inc/liveblog.php).
	 */
	var settings = window.liveblog_settings || {};
	var baseId = parseInt( settings.latest_entry_id, 10 ) || 0;
	var baseTs = parseInt( settings.latest_entry_timestamp, 10 ) || 0;
	function pollArgs( url ) {
		var seen = [];
		var nodes = slot.querySelectorAll( 'article.liveblog-entry[id^="id_"]' );
		for ( var i = 0; i < nodes.length && seen.length < 100; i++ ) {
			var id = nodes[ i ].id.slice( 3 );
			if ( /^\d+$/.test( id ) ) { seen.push( id ); }
		}
		var add = [];
		if ( seen.length ) { add.push( 'otv_lb_seen=' + seen.join( ',' ) ); }
		if ( baseId > 0 ) { add.push( 'otv_lb_base_id=' + baseId ); }
		if ( baseTs > 0 ) { add.push( 'otv_lb_base_ts=' + baseTs ); }
		if ( ! add.length ) { return url; }
		var cut = url.indexOf( '#' );
		var frag = cut === -1 ? '' : url.slice( cut );
		var base = cut === -1 ? url : url.slice( 0, cut );
		return base + ( base.indexOf( '?' ) === -1 ? '?' : '&' ) + add.join( '&' ) + frag;
	}

	var open = XMLHttpRequest.prototype.open;
	XMLHttpRequest.prototype.open = function ( method, url ) {
		var args = Array.prototype.slice.call( arguments );
		var u = typeof url === 'string' ? url : ( url && url.href ) || '';
		var jump = u.indexOf( 'jump-to-key-event/' ) !== -1;
		var page = u.match( /get-entries\/(\d+)\// );
		if ( /\/liveblog\/v1\/\d+\/entries\/\d+\/\d+\/?(?:[?&#]|$)/.test( u ) ) {
			args[ 1 ] = pollArgs( u );
		}
		if ( jump || page ) {
			if ( deepSession && jump ) {
				u = setAnchor( u, 'latest' );
			}
			if ( deepSession && page ) {
				var first = page[ 1 ] === '1';
				u = setAnchor( u, first ? 'latest' : ( anchor || 'latest' ) );
				if ( first ) {
					var xhr = this;
					xhr.addEventListener( 'load', function () {
						if ( xhr.status >= 200 && xhr.status < 300 ) { deepSession = false; }
					}, { once: true } );
				}
			}
			if ( u.indexOf( 'otv_lb_per_page=' ) === -1 ) {
				u = withPer( u );
			}
			args[ 1 ] = u;
		}
		return open.apply( this, args );
	};

	/* Scroll to the linked entry once the app has drawn it (its own scroll can be missed). */
	function toEntry() {
		var el = deep && window.location.hash === '#' + deep && doc.getElementById( 'id_' + deep );
		if ( ! el || ! slot.contains( el ) ) {
			return false;
		}
		requestAnimationFrame( function () {
			requestAnimationFrame( function () {
				if ( window.location.hash === '#' + deep ) { el.scrollIntoView( { block: 'start' } ); }
			} );
		} );
		return true;
	}
	if ( deep && window.MutationObserver ) {
		var mo = new MutationObserver( function () {
			if ( toEntry() ) { mo.disconnect(); }
		} );
		mo.observe( slot, { childList: true, subtree: true } );
		setTimeout( function () { mo.disconnect(); }, 10000 );
	}

	doc.addEventListener( 'click', function ( e ) {
		var t = e.target;
		/* After paging, the entry link (#123) no longer matches what is shown. */
		if ( t.closest( '.liveblog-pagination-btn, .liveblog-update-btn' ) && slot.contains( t ) && /^#\d+$/.test( window.location.hash ) ) {
			history.replaceState( history.state, '', window.location.pathname + window.location.search );
		}

		/* Editors: end or reopen the coverage, with the plugin's own request. */
		var b = t.closest( '.otv-lb__btn' );
		var wrap = b && b.closest( '[data-otv-lb-manage]' );
		/* Only the block's own buttons, not look-alikes in the article text. */
		if ( ! wrap || ! slot.contains( wrap ) ) {
			return;
		}
		var m = JSON.parse( wrap.getAttribute( 'data-otv-lb-manage' ) );
		if ( m.confirm && ! window.confirm( m.confirm ) ) {
			return;
		}
		var out = wrap.querySelector( '.otv-lb__feedback' );
		var body = new URLSearchParams();
		body.set( 'action', 'set_liveblog_state_for_post' );
		body.set( 'post_id', m.post );
		body.set( 'state', m.state );
		body.set( m.key, m.nonce );
		b.disabled = true;
		out.textContent = m.working;
		fetch( m.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			if ( ! r.ok ) { throw new Error( r.status ); }
			window.location.reload();
		} ).catch( function () {
			b.disabled = false;
			out.textContent = m.error;
		} );
	} );
}() );
