/* Suggestions under the header search box. Loaded on first focus by theme.js. */
( function () {
	'use strict';

	var doc = document;
	var count = 0;

	function el( tag, cls, text ) {
		var node = doc.createElement( tag );
		node.className = cls;
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	window.otvLiveSearch = function ( form ) {
		var cfg = JSON.parse( form.getAttribute( 'data-otv-live' ) );
		var input = form.querySelector( 'input[type="search"]' );
		if ( ! input ) {
			return;
		}
		var id = 'otv-live-' + ( ++count );
		var panel = el( 'div', 'otv-live' );
		var list = el( 'div', 'otv-live__list' );
		var status = el( 'div', 'otv-live__status' );
		var cache = {};
		var shown = '';
		var active = -1;
		var timer, request;

		panel.hidden = true;
		list.id = id;
		list.setAttribute( 'role', 'listbox' );
		list.setAttribute( 'aria-label', cfg.label );
		status.setAttribute( 'role', 'status' );
		panel.append( status, list );
		form.append( panel );

		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-controls', id );
		input.setAttribute( 'aria-expanded', 'false' );
		input.setAttribute( 'autocomplete', 'off' );

		function term() {
			var value = input.value.trim();
			return value.length >= cfg.min ? value : '';
		}

		function select( index ) {
			var options = list.children;
			if ( options[ active ] ) {
				options[ active ].setAttribute( 'aria-selected', 'false' );
			}
			active = index;
			if ( options[ active ] ) {
				options[ active ].setAttribute( 'aria-selected', 'true' );
				options[ active ].scrollIntoView( { block: 'nearest' } );
				input.setAttribute( 'aria-activedescendant', options[ active ].id );
			} else {
				input.removeAttribute( 'aria-activedescendant' );
			}
		}

		/* Keep the panel inside the window (and above a phone's keyboard). */
		function fit() {
			if ( panel.hidden ) {
				return;
			}
			panel.style.right = '';
			panel.style.maxHeight = '';
			var box = panel.getBoundingClientRect();
			var view = window.visualViewport;
			if ( box.left < 8 ) {
				panel.style.right = ( box.left - 8 ) + 'px';
			}
			panel.style.maxHeight = Math.max( 160, ( view ? view.height + view.offsetTop : window.innerHeight ) - box.top - 8 ) + 'px';
		}

		function open() {
			panel.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			fit();
		}

		function close() {
			select( -1 );
			panel.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
		}

		function stop() {
			clearTimeout( timer );
			if ( request ) {
				request.abort();
				request = null;
			}
			panel.classList.remove( 'is-loading' );
		}

		function say( text, quiet ) {
			status.textContent = text;
			status.classList.toggle( 'screen-reader-text', !! quiet );
		}

		function option( node, href ) {
			node.id = id + '-' + list.children.length;
			node.href = href;
			node.tabIndex = -1;
			node.setAttribute( 'role', 'option' );
			node.setAttribute( 'aria-selected', 'false' );
			list.append( node );
		}

		function render( value, items ) {
			select( -1 );
			list.textContent = '';
			shown = value;
			items.forEach( function ( item ) {
				var link = el( 'a', 'otv-live__item' );
				var image = el( item.i ? 'img' : 'span', 'otv-live__image' );
				var text = el( 'span', 'otv-live__text' );
				if ( item.i ) {
					// A missing file leaves the plain square, not a broken icon.
					image.onerror = function () { image.removeAttribute( 'src' ); };
					image.src = item.i;
					image.alt = '';
					image.width = image.height = 56;
					image.decoding = 'async';
				}
				text.append(
					el( 'span', 'otv-live__title', item.t ),
					el( 'span', 'otv-live__meta', [ item.c, item.d ].filter( Boolean ).join( ' · ' ) )
				);
				link.append( image, text );
				option( link, item.u );
			} );
			var all = new URL( form.action );
			all.searchParams.set( 's', value );
			option( el( 'a', 'otv-live__all', cfg.all + ' →' ), all.href );
			say( items.length ? cfg.count.replace( '%d', items.length ) : cfg.none, items.length );
			open();
		}

		function search( value ) {
			if ( cache[ value ] ) {
				render( value, cache[ value ] );
				return;
			}
			var url = new URL( cfg.url, location.href );
			url.searchParams.set( 'q', value );
			request = new AbortController();
			panel.classList.add( 'is-loading' );
			if ( ! list.children.length ) {
				say( cfg.loading );
				open();
			}
			fetch( url, { signal: request.signal } )
				.then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( response.status );
					}
					return response.json();
				} )
				.then( function ( items ) {
					request = null;
					panel.classList.remove( 'is-loading' );
					cache[ value ] = items;
					if ( value === term() && form.contains( doc.activeElement ) ) {
						render( value, items );
					}
				} )
				.catch( function ( error ) {
					// The form still submits to the results page.
					if ( 'AbortError' !== error.name ) {
						stop();
						close();
					}
				} );
		}

		function update() {
			var value = term();
			stop();
			select( -1 );
			if ( ! value ) {
				list.textContent = '';
				shown = '';
				say( '' );
				close();
			} else if ( value === shown ) {
				open();
			} else {
				timer = setTimeout( function () { search( value ); }, 250 );
			}
		}

		input.addEventListener( 'input', update );
		input.addEventListener( 'focus', update );

		input.addEventListener( 'keydown', function ( e ) {
			var total = list.children.length;
			if ( e.isComposing ) {
				return;
			}
			if ( ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) && total ) {
				e.preventDefault();
				if ( panel.hidden ) {
					open();
					return;
				}
				// One step past either end returns to the typed text.
				var next = active + ( 'ArrowDown' === e.key ? 1 : -1 );
				select( next >= total ? -1 : ( next < -1 ? total - 1 : next ) );
			} else if ( 'Enter' === e.key && ! panel.hidden && list.children[ active ] ) {
				e.preventDefault();
				list.children[ active ].click();
			} else if ( 'Escape' === e.key && ! panel.hidden ) {
				// First Escape closes the suggestions, the next one the field.
				e.preventDefault();
				e.stopPropagation();
				stop();
				close();
			}
		} );

		/* A tap on a suggestion must not take focus from the field: the search
		 * block collapses it (and this panel) when focus leaves. */
		panel.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } );

		form.addEventListener( 'focusout', function ( e ) {
			if ( ! form.contains( e.relatedTarget ) ) {
				stop();
				close();
			}
		} );
		form.addEventListener( 'submit', stop );
		window.addEventListener( 'pageshow', close );
		window.addEventListener( 'resize', fit );
		if ( window.visualViewport ) {
			window.visualViewport.addEventListener( 'resize', fit );
		}

		// Text typed while this file was loading.
		if ( doc.activeElement === input ) {
			update();
		}
	};
} )();
