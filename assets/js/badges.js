/* Unread counts in the account menu. Asked for after load, kept 3 minutes. */
( function () {
	'use strict';

	var cfg = window.otvBadges;
	if ( ! cfg ) {
		return;
	}
	var doc = document;
	var store = 'otvBadges:' + cfg.user;

	function hidden( text ) {
		var span = doc.createElement( 'span' );
		span.className = 'screen-reader-text';
		span.textContent = text;
		return span;
	}

	function paint( counts ) {
		doc.querySelectorAll( '[data-otv-badge]' ).forEach( function ( link ) {
			var n = counts[ link.getAttribute( 'data-otv-badge' ) ] | 0;
			if ( n < 1 || link.querySelector( '.otv-unread' ) ) {
				return;
			}
			var badge = doc.createElement( 'span' );
			badge.className = 'otv-unread';
			badge.textContent = n > 99 ? '99+' : n;
			badge.appendChild( hidden( ' ' + cfg.label ) );
			link.appendChild( badge );

			/* A dot on the avatar, so it shows with the menu closed. */
			var menu = link.closest( '.otv-account__menu' );
			if ( menu && ! menu.classList.contains( 'has-unread' ) ) {
				menu.classList.add( 'has-unread' );
				menu.querySelector( 'summary' ).appendChild( hidden( cfg.label ) );
			}
		} );
	}

	try {
		var saved = JSON.parse( sessionStorage.getItem( store ) );
		if ( saved && Date.now() - saved.t < 180000 ) {
			paint( saved.c );
			return;
		}
	} catch ( e ) {}

	fetch( cfg.url, { credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } } )
		.then( function ( r ) {
			return r.ok ? r.json() : null;
		} )
		.then( function ( counts ) {
			if ( ! counts ) {
				return;
			}
			try {
				sessionStorage.setItem( store, JSON.stringify( { t: Date.now(), c: counts } ) );
			} catch ( e ) {}
			paint( counts );
		} )
		.catch( function () {} );
}() );
