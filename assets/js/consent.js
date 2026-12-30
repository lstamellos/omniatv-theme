/*
 * Cookie consent: applies the visitor's choice in the browser (pages stay the
 * same for everyone, so page caches work). No dependencies.
 */
( function () {
	'use strict';

	var doc = document;
	var config = window.otvConsentConfig;
	if ( ! config ) {
		return;
	}
	var categories = [ 'preferences', 'statistics', 'marketing' ];
	var banner = doc.querySelector( '.otv-consent' );
	var choice = {};
	var chosen = false;

	function cookie( name ) {
		var found = doc.cookie.split( '; ' ).filter( function ( c ) {
			return c.indexOf( name + '=' ) === 0;
		} )[ 0 ];
		return found ? decodeURIComponent( found.slice( name.length + 1 ) ) : '';
	}

	function write( name, value ) {
		doc.cookie = config.prefix + name + '=' + encodeURIComponent( value ) + ';max-age=' + config.days * 86400 + ';path=' + config.path + ';SameSite=Lax' + ( 'https:' === location.protocol ? ';Secure' : '' );
	}

	/* The services the visitor said to always load ("YouTube"). */
	function services() {
		return cookie( config.prefix + 'services' ).split( '|' ).filter( Boolean );
	}

	function read() {
		var i, p;
		if ( cookie( config.prefix + 'version' ) === String( config.version ) ) {
			categories.forEach( function ( c ) {
				choice[ c ] = 'allow' === cookie( config.prefix + c );
			} );
			chosen = true;
			return;
		}
		/* A choice made with Complianz before: kept, so nobody is asked again. */
		if ( ! cookie( config.prefix + 'version' ) && 1 === config.version ) {
			var legacy = [ 'cmplz_', 'cmplz_rt_' ];
			for ( i = 0; i < legacy.length; i++ ) {
				p = legacy[ i ];
				if ( 'dismissed' === cookie( p + 'banner-status' ) ) {
					categories.forEach( function ( c ) {
						choice[ c ] = 'allow' === cookie( p + c );
					} );
					store( choice );
					return;
				}
			}
		}
	}

	function store( next ) {
		categories.forEach( function ( c ) {
			choice[ c ] = !! next[ c ];
			write( c, choice[ c ] ? 'allow' : 'deny' );
		} );
		write( 'version', config.version );
		chosen = true;
	}

	/* "Do not sell or track" signals of the browser count as "reject". */
	function signalled() {
		return config.gpc && ( true === navigator.globalPrivacyControl || '1' === navigator.doNotTrack );
	}

	function allowed( category ) {
		return 'functional' === category || !! choice[ category ];
	}

	function runScripts() {
		/* One at a time, in order: a script may need the one before it. */
		var held = [].slice.call( doc.querySelectorAll( 'script[type="text/plain"][data-otv-category]' ) ).filter( function ( s ) {
			return ! s.closest( 'template' ) && allowed( s.getAttribute( 'data-otv-category' ) );
		} );
		held.forEach( function ( old ) {
			var script = doc.createElement( 'script' );
			[].slice.call( old.attributes ).forEach( function ( a ) {
				if ( 'type' !== a.name && 0 !== a.name.indexOf( 'data-otv-' ) ) {
					script.setAttribute( a.name, a.value );
				}
			} );
			if ( old.getAttribute( 'data-otv-type' ) ) {
				script.type = old.getAttribute( 'data-otv-type' );
			}
			script.text = old.text;
			script.async = false;
			old.replaceWith( script );
		} );
	}

	function load( gate ) {
		var template = gate.querySelector( 'template' );
		if ( ! template ) {
			return;
		}
		var content = template.content.cloneNode( true );
		var frame = content.querySelector( 'iframe' );
		gate.textContent = '';
		gate.appendChild( content );
		gate.classList.add( 'is-loaded' );
		return frame;
	}

	function openGates() {
		var list = services();
		[].forEach.call( doc.querySelectorAll( '.otv-gate:not(.is-loaded)' ), function ( gate ) {
			if ( allowed( 'marketing' ) || list.indexOf( gate.getAttribute( 'data-service' ) ) > -1 ) {
				load( gate );
			}
		} );
		[].forEach.call( doc.querySelectorAll( '[data-otv-area]' ), function ( area ) {
			var template = area.querySelector( ':scope > template' );
			if ( template && allowed( area.getAttribute( 'data-otv-area' ) ) ) {
				area.replaceChildren( template.content.cloneNode( true ) );
			}
		} );
	}

	/* "Always load from X" under each placeholder. */
	function offerAlways() {
		[].forEach.call( doc.querySelectorAll( '.otv-gate:not(.is-loaded) .otv-gate__actions' ), function ( actions ) {
			if ( actions.querySelector( '.otv-gate__always' ) ) {
				return;
			}
			var label = doc.createElement( 'label' );
			var box = doc.createElement( 'input' );
			label.className = 'otv-gate__always';
			box.type = 'checkbox';
			label.append( box, ' ' + config.always.replace( '%s', actions.closest( '.otv-gate' ).getAttribute( 'data-service' ) ) );
			actions.appendChild( label );
		} );
	}

	/* Tell the trackers and plugins that wait for the choice. */
	function tell() {
		var paq = window._paq = window._paq || [];
		if ( allowed( 'statistics' ) ) {
			paq.push( [ 'setCookieConsentGiven' ] );
		} else if ( chosen ) {
			paq.push( [ 'forgetCookieConsentGiven' ] );
			paq.push( [ 'deleteCookies' ] );
		}
		var woo = window.wc_order_attribution;
		if ( woo && woo.setOrderTracking && chosen && woo.params.allowTracking !== allowed( 'marketing' ) ) {
			woo.setOrderTracking( allowed( 'marketing' ) );
		}
		if ( window.wp_set_consent ) {
			window.wp_consent_type = 'optin';
			window.wp_set_consent( 'functional', 'allow' );
			[ 'preferences', 'statistics', 'statistics-anonymous', 'marketing' ].forEach( function ( c ) {
				window.wp_set_consent( c, allowed( c.replace( '-anonymous', '' ) ) ? 'allow' : 'deny' );
			} );
		}
		doc.dispatchEvent( new CustomEvent( 'otv-consent', { detail: Object.assign( {}, choice ) } ) );
	}

	function apply() {
		runScripts();
		openGates();
		tell();
		[].forEach.call( doc.querySelectorAll( 'input[data-otv-category]:not(:disabled)' ), function ( box ) {
			box.checked = allowed( box.getAttribute( 'data-otv-category' ) );
		} );
	}

	function show( on, prefs ) {
		if ( ! banner ) {
			return;
		}
		banner.hidden = ! on;
		banner.querySelector( '.otv-consent__prefs' ).hidden = ! prefs;
		banner.querySelector( '[data-otv-consent="save"]' ).hidden = ! prefs;
		var toggle = banner.querySelector( '[data-otv-consent="prefs"]' );
		toggle.setAttribute( 'aria-expanded', prefs ? 'true' : 'false' );
	}

	function decide( next, from ) {
		var before = Object.assign( {}, choice );
		if ( ! next.marketing ) {
			write( 'services', '' );
		}
		store( next );
		show( false );
		var saved = from && from.closest( '.otv-cookiedoc' );
		if ( saved ) {
			saved.querySelector( '.otv-cookiedoc__saved' ).hidden = false;
		}
		/* What already runs cannot be taken back: a withdrawal reloads the page. */
		var withdrawn = categories.some( function ( c ) {
			return before[ c ] && ! choice[ c ];
		} );
		apply();
		if ( withdrawn ) {
			setTimeout( function () {
				location.reload();
			}, 150 );
		}
	}

	doc.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '[data-otv-consent]' );
		if ( button ) {
			var action = button.getAttribute( 'data-otv-consent' );
			if ( 'prefs' === action ) {
				show( true, banner.querySelector( '.otv-consent__prefs' ).hidden );
				return;
			}
			var next = {};
			var scope = button.closest( '.otv-cookiedoc, .otv-consent' );
			categories.forEach( function ( c ) {
				var box = scope && scope.querySelector( 'input[data-otv-category="' + c + '"]' );
				next[ c ] = 'accept' === action || ( 'save' === action && !! box && box.checked );
			} );
			decide( next, button );
			return;
		}
		if ( e.target.closest( '.cmplz-manage-consent, .otv-consent-open, a[href="#cmplz-manage-consent"], a[href="#cookie-settings"]' ) && banner ) {
			e.preventDefault();
			show( true, true );
			banner.focus();
			return;
		}
		var allow = e.target.closest( '[data-otv-allow], .cmplz-accept' );
		if ( allow ) {
			e.preventDefault();
			var wanted = Object.assign( {}, choice );
			wanted[ allow.getAttribute( 'data-otv-allow' ) || 'marketing' ] = true;
			decide( wanted );
			return;
		}
		var loader = e.target.closest( '.otv-gate__load' );
		if ( loader ) {
			var gate = loader.closest( '.otv-gate' );
			var always = gate.querySelector( '.otv-gate__always input' );
			if ( always && always.checked ) {
				var list = services().concat( gate.getAttribute( 'data-service' ) );
				write( 'services', list.join( '|' ) );
				openGates();
				return;
			}
			var frame = load( gate );
			if ( frame ) {
				frame.focus();
			}
		}
	} );

	function start() {
		read();
		var quiet = ! chosen && signalled();
		offerAlways();
		apply();
		show( ! chosen && ! quiet && ! config.skip, false );
	}

	if ( 'loading' === doc.readyState ) {
		doc.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
