/* The archive calendar: another month without leaving the page. */
( function () {
	function setUp( box ) {
		if ( box.dataset.ready ) {
			return;
		}
		box.dataset.ready = '1';
		var data = JSON.parse( box.dataset.cal );
		var month = box.querySelector( '.otv-cal__month' );
		var year = box.querySelector( '.otv-cal__year' );
		var body = box.querySelector( 'tbody' );
		var all = box.querySelector( '.otv-cal__all a' );
		var toggle = box.querySelector( '.otv-cal__toggle' );
		var wanted = 0;

		box.classList.add( 'is-scripted' );
		toggle.addEventListener( 'click', function () {
			toggle.setAttribute( 'aria-expanded', box.classList.toggle( 'is-open' ) );
		} );

		function link( pattern, y, m, d ) {
			return pattern.replace( '%y', y ).replace( '%m', ( '0' + m ).slice( -2 ) ).replace( '%d', ( '0' + d ).slice( -2 ) );
		}

		function step( selector, n ) {
			var a = box.querySelector( selector );
			if ( n < data.first || n > data.last ) {
				a.removeAttribute( 'href' );
				a.setAttribute( 'aria-disabled', 'true' );
			} else {
				a.href = link( data.month, Math.floor( ( n - 1 ) / 12 ), ( n - 1 ) % 12 + 1, 1 );
				a.removeAttribute( 'aria-disabled' );
			}
		}

		/* n: months counted from year 0, so that a step is plus or minus one. */
		function show( n ) {
			n = Math.min( data.last, Math.max( data.first, n ) );
			var y = Math.floor( ( n - 1 ) / 12 );
			var m = ( n - 1 ) % 12 + 1;
			var call = ++wanted;
			month.value = m;
			year.value = y;
			step( '.is-prev', n - 1 );
			step( '.is-next', n + 1 );
			all.href = link( data.month, y, m, 1 );
			body.classList.add( 'is-loading' );
			var url = data.api.replace( /\/?$/, '' ) + '/' + y + '/' + m;
			fetch( url ).then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( r.status );
				}
				return r.json();
			} ).then( function ( r ) {
				if ( call !== wanted ) {
					return;
				}
				var blank = ( new Date( Date.UTC( y, m - 1, 1 ) ).getUTCDay() - data.start + 7 ) % 7;
				var count = new Date( Date.UTC( y, m, 0 ) ).getUTCDate();
				var cells = Math.ceil( ( blank + count ) / 7 ) * 7;
				var row;
				body.textContent = '';
				for ( var i = 0; i < cells; i++ ) {
					if ( i % 7 === 0 ) {
						row = body.insertRow();
					}
					var cell = row.insertCell();
					var d = i - blank + 1;
					if ( d < 1 || d > count ) {
						continue;
					}
					var el = document.createElement( r.days.indexOf( d ) === -1 ? 'span' : 'a' );
					el.textContent = d;
					if ( el.tagName === 'A' ) {
						el.href = link( data.day, y, m, d );
						if ( data.chosen === y + '-' + m + '-' + d ) {
							el.setAttribute( 'aria-current', 'date' );
						}
					}
					cell.appendChild( el );
				}
				body.classList.remove( 'is-loading' );
			} ).catch( function () {
				window.location.href = link( data.month, y, m, 1 );
			} );
		}

		function chosen() {
			return Number( year.value ) * 12 + Number( month.value );
		}
		month.addEventListener( 'change', function () {
			show( chosen() );
		} );
		year.addEventListener( 'change', function () {
			show( chosen() );
		} );
		box.querySelectorAll( '.otv-cal__step' ).forEach( function ( a ) {
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				if ( a.hasAttribute( 'href' ) ) {
					show( chosen() + ( a.classList.contains( 'is-prev' ) ? -1 : 1 ) );
				}
			} );
		} );
	}

	function start() {
		document.querySelectorAll( '.otv-cal[data-cal]' ).forEach( setUp );
	}
	start();
	document.addEventListener( 'DOMContentLoaded', start );
} )();
