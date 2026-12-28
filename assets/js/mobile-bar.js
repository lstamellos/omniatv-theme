/* OmniaTV theme: the toolbar on phones. No dependencies. */
( function () {
	'use strict';

	var doc = document;
	var bar = doc.querySelector( '.otv-mbar' );
	if ( ! bar ) {
		return;
	}
	var tocItem = bar.querySelector( '.otv-mbar__toc' );
	var tocBtn = tocItem.querySelector( 'button' );
	var sheet = tocItem.querySelector( '.otv-mbar__sheet' );

	/* The contents: the table of contents plugin's own list, or the article's headings. */
	var add = function ( href, text, sub ) {
		var a = doc.createElement( 'a' );
		a.href = href;
		a.textContent = text;
		if ( sub ) {
			a.className = 'is-sub';
		}
		sheet.appendChild( a );
	};
	var list = doc.querySelector( '#ez-toc-sticky-container nav > ul, #ez-toc-container nav > ul' );
	if ( list ) {
		list.querySelectorAll( 'a[href*="#"]' ).forEach( function ( a ) {
			add( a.getAttribute( 'href' ), a.textContent.trim(), a.closest( 'ul' ) !== list );
		} );
	} else if ( bar.hasAttribute( 'data-headings' ) ) {
		var heads = doc.querySelectorAll( bar.getAttribute( 'data-headings' ) );
		if ( heads.length > 1 ) {
			heads.forEach( function ( h, i ) {
				h.id = h.id || 'otv-h-' + ( i + 1 );
				add( '#' + h.id, h.textContent.trim(), 'H3' === h.tagName );
			} );
		}
	}
	tocItem.hidden = ! sheet.children.length;

	function setContents( open ) {
		sheet.hidden = ! open;
		tocBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}
	tocBtn.addEventListener( 'click', function () {
		setContents( sheet.hidden );
	} );
	sheet.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( 'a' ) ) {
			setContents( false );
			doc.activeElement.blur();
		}
	} );
	doc.addEventListener( 'click', function ( e ) {
		if ( ! tocItem.contains( e.target ) ) {
			setContents( false );
		}
		/* Cookie settings from inside the menu: close the menu behind the banner. */
		if ( e.target.closest( '.otv-offcanvas__panel .otv-cookie-button' ) ) {
			e.target.closest( '.otv-offcanvas__panel' ).querySelector( '.otv-offcanvas__close' ).click();
		}
	} );
	doc.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! sheet.hidden ) {
			setContents( false );
			tocBtn.focus();
		}
	} );

	bar.querySelector( '.otv-mbar__top' ).addEventListener( 'click', function () {
		var still = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		this.blur();
		window.scrollTo( { top: 0, behavior: still ? 'auto' : 'smooth' } );
	} );

	/* Shown on the way up and at the end of the page, away on the way down. */
	var last = window.scrollY;
	var ticking = false;
	var goingUp = false; /* The "Top" button scrolls: the bar should not flicker. */
	function update() {
		ticking = false;
		var y = window.scrollY;
		var end = y > 0 && y + window.innerHeight >= doc.documentElement.scrollHeight - 4;
		var open = bar.querySelector( '.otv-mbar__sheet:not([hidden])' );
		if ( Math.abs( y - last ) < 6 && ! end ) {
			return;
		}
		goingUp = y < last;
		bar.classList.toggle( 'is-away', ! ( goingUp || end || open ) );
		last = y;
	}
	window.addEventListener( 'scroll', function () {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( update );
		}
	}, { passive: true } );
	/* A page too short to scroll has no "way up": show it. */
	if ( doc.documentElement.scrollHeight <= window.innerHeight + 80 ) {
		bar.classList.remove( 'is-away' );
	}
} )();
