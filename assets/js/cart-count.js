/*
 * Keeps the number next to "My cart" right when the cart changes without a page
 * load and WooCommerce sends no fragment: the cart page and the cart blocks.
 */
( function () {
	'use strict';

	var cfg = window.otvCart;
	if ( ! cfg ) {
		return;
	}
	var doc = document;

	function paint( n ) {
		doc.querySelectorAll( '.otv-account__links .otv-cart-count' ).forEach( function ( el ) {
			var label = doc.createElement( 'span' );
			label.className = 'screen-reader-text';
			label.textContent = ' ' + ( 1 === n ? cfg.one : cfg.many );
			el.textContent = n > 99 ? '99+' : n;
			el.appendChild( label );
			el.hidden = n < 1;
		} );
	}

	function refresh() {
		fetch( cfg.url, { credentials: 'same-origin', cache: 'no-store' } )
			.then( function ( r ) {
				return r.ok ? r.json() : null;
			} )
			.then( function ( cart ) {
				if ( cart ) {
					paint( cart.items_count | 0 );
				}
			} )
			.catch( function () {} );
	}

	/* Classic cart page (jQuery events). */
	if ( window.jQuery ) {
		window.jQuery( doc.body ).on( 'updated_wc_div wc_cart_emptied', refresh );
	}
	/* Blocks: adding and removing fire events; quantity changes only reach the cart's data store. */
	doc.body.addEventListener( 'wc-blocks_added_to_cart', refresh );
	doc.body.addEventListener( 'wc-blocks_removed_from_cart', refresh );
	window.addEventListener( 'load', function () {
		var data = window.wp && window.wp.data;
		if ( ! data || ! data.select( 'wc/store/cart' ) ) {
			return;
		}
		var last = null;
		data.subscribe( function () {
			var store = data.select( 'wc/store/cart' );
			if ( ! store.hasFinishedResolution( 'getCartData' ) ) {
				return;
			}
			var n = store.getCartData().itemsCount | 0;
			if ( n !== last ) {
				last = n;
				paint( n );
			}
		} );
	} );
	/* Back button: the page may come from memory with an old number. */
	window.addEventListener( 'pageshow', function ( e ) {
		if ( e.persisted ) {
			refresh();
		}
	} );
}() );
