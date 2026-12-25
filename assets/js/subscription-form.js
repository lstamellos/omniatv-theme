/*
 * Arranges the add-to-cart form of a subscription / open price product.
 * The fields are the plugins' own: they are only wrapped and moved, inside
 * the same form, so what is submitted does not change.
 */
( function () {
	'use strict';
	var text = window.otvSubscriptionForm || {};

	function el( tag, name, content ) {
		var node = document.createElement( tag );
		node.className = name;
		if ( content ) {
			node.textContent = content;
		}
		return node;
	}

	document.querySelectorAll( 'form.cart' ).forEach( function ( form ) {
		var price = form.querySelector( 'input.alg_open_price' );
		var frequency = form.querySelector( '.otv-frequency' );
		var duration = form.querySelector( '.wps_wsp_expiry_interval_field_wrap' );
		if ( ! price && ! frequency && ! duration ) {
			return;
		}
		form.classList.add( 'otv-subform' );

		if ( frequency ) {
			frequency.removeAttribute( 'style' );
			frequency.querySelectorAll( 'label' ).forEach( function ( label ) {
				label.removeAttribute( 'style' );
				// The text gets its own element, to be styled by the radio's state.
				var span = el( 'span', 'otv-frequency__text', label.textContent.trim() );
				var input = label.querySelector( 'input' );
				label.textContent = '';
				label.append( input, span );
			} );
		}

		if ( price ) {
			var label = price.id && form.querySelector( 'label[for="' + price.id + '"]' );
			var currency = form.querySelector( '.popfwc-currency-symbol' );
			var amount = el( 'div', 'otv-amount' );
			var box = el( 'div', 'otv-amount__box' );
			price.parentNode.insertBefore( amount, label || price );
			price.removeAttribute( 'style' );
			box.append( price );
			if ( currency ) {
				box.append( currency );
			}
			if ( label ) {
				amount.append( label );
			}
			amount.append( box );
		}

		if ( ! duration ) {
			return;
		}
		var details = el( 'details', 'otv-duration' );
		details.append( el( 'summary', 'otv-duration__toggle', text.toggle ), duration );
		if ( text.note ) {
			details.append( el( 'p', 'otv-duration__note', text.note ) );
		}
		form.append( details );

		var fields = duration.querySelectorAll( '.wps_wsp_expiry_number, .wps_wsp_expiry_number_interval' );
		var number = duration.querySelector( '.wps_wsp_expiry_number' );
		if ( number ) {
			// A value the browser kept (back button) must not stay out of sight.
			details.open = '' !== number.value;
		}
		// Nor must a field the browser refuses to submit.
		details.addEventListener( 'invalid', function () {
			details.open = true;
		}, true );

		// A single payment has no duration: hide it and do not send it.
		function sync() {
			var once = !! form.querySelector( 'input[name="otv_frequency"][value="once"]:checked' );
			details.hidden = once;
			fields.forEach( function ( field ) {
				field.disabled = once;
			} );
		}
		form.addEventListener( 'change', sync );
		window.addEventListener( 'pageshow', sync );
		sync();
	} );
}() );
