/*
 * "Edit" on the article cards, for the signed-in people who may edit them.
 * One button, moved to the card under the pointer (or with the keyboard focus),
 * so the cards' own markup and layout are not touched.
 */
( function ( doc, data ) {
	'use strict';
	if ( ! data ) {
		return;
	}
	var CARDS = '.otv-card, .otv-st-lead, .otv-st-second, .otv-st-list li, .otv-st-box__first, .otv-st-box li, .otv-st-grid li';
	var button = doc.createElement( 'a' );
	var card = null;
	button.className = 'otv-edit';
	button.textContent = '✎';
	button.title = data.label;
	button.setAttribute( 'aria-label', data.label );
	button.hidden = true;

	function editLink( node ) {
		var links = node.matches( 'a[href]' ) ? [ node ] : node.querySelectorAll( 'a[href]' );
		for ( var i = 0; i < links.length; i++ ) {
			if ( Object.prototype.hasOwnProperty.call( data.posts, links[ i ].href ) ) {
				return data.posts[ links[ i ].href ];
			}
		}
		return '';
	}

	function show( node ) {
		var href = editLink( node );
		card = node;
		button.hidden = ! href;
		if ( ! href ) {
			return;
		}
		// The top right corner of the card's picture, or of the card without one.
		var at = ( node.querySelector( 'img' ) || node ).closest( 'figure, [class*="__media"], [class*="__thumb"]' );
		var box = ( at && node.contains( at ) ? at : node ).getBoundingClientRect();
		button.href = href;
		button.style.top = ( box.top + window.scrollY + 6 ) + 'px';
		// Beside the play mark of a video, not over it.
		var play = node.querySelector( '.otv-st__play, .otv-play-ico' );
		button.style.left = ( box.right + window.scrollX - button.offsetWidth - ( play ? 56 : 6 ) ) + 'px';
	}

	function follow( e ) {
		if ( e.target === button ) {
			return;
		}
		var node = e.target.closest ? e.target.closest( CARDS ) : null;
		if ( node ) {
			if ( node !== card ) {
				show( node );
			}
		} else {
			button.hidden = true;
			card = null;
		}
	}

	doc.body.appendChild( button );
	doc.addEventListener( 'mouseover', follow );
	doc.addEventListener( 'focusin', follow );
} )( document, window.otvEditButton );
