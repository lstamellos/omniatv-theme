/*
 * The subscription forms of the cart and checkout (inc/subscription-cart.php):
 * no duration for a single payment, and what is already typed in the checkout
 * survives the reload of an update.
 */
( function () {
	'use strict';
	var store = 'otvCheckoutFields';
	var fields = 'form.checkout [name^="billing_"], form.checkout [name="order_comments"]';

	document.querySelectorAll( 'form.otv-edit' ).forEach( function ( form ) {
		var row = form.querySelector( '.otv-edit__expiry' );
		function sync() {
			if ( row ) {
				row.hidden = ! form.querySelector( '[name="otv_frequency"][value="month"]:checked' );
			}
		}
		form.addEventListener( 'change', sync );
		sync();
		form.addEventListener( 'submit', function () {
			var data = {};
			document.querySelectorAll( fields ).forEach( function ( el ) {
				if ( 'password' !== el.type && 'checkbox' !== el.type && 'radio' !== el.type && el.value ) {
					data[ el.name ] = el.value;
				}
			} );
			try {
				sessionStorage.setItem( store, JSON.stringify( data ) );
			} catch ( e ) {}
		} );
	} );

	try {
		var saved = JSON.parse( sessionStorage.getItem( store ) || 'null' );
		if ( saved && document.querySelector( 'form.checkout' ) ) {
			sessionStorage.removeItem( store );
			document.querySelectorAll( fields ).forEach( function ( el ) {
				if ( saved[ el.name ] ) {
					el.value = saved[ el.name ];
					el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				}
			} );
		}
	} catch ( e ) {}
}() );
