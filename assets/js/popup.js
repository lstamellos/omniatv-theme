/* Popups: the first one the reader has not closed lately opens after its delay. */
( function () {
	var now = Date.now();

	function closedAt( box ) {
		try {
			return Number( localStorage.getItem( 'otv-popup-' + box.dataset.id ) ) || 0;
		} catch ( e ) {
			return 0;
		}
	}

	var box = Array.prototype.find.call( document.querySelectorAll( 'dialog.otv-popup' ), function ( item ) {
		var end = Number( item.dataset.end );
		return ( ! end || now < end * 1000 ) && now - closedAt( item ) >= item.dataset.days * 864e5;
	} );
	if ( ! box || ! box.show ) {
		return;
	}
	var modal = box.classList.contains( 'otv-popup--center' );

	function remember() {
		try {
			localStorage.setItem( 'otv-popup-' + box.dataset.id, String( Date.now() ) );
		} catch ( e ) {}
	}

	function open() {
		/* The consent banner, the in-app browser notice and other dialogs come first. */
		var other = document.querySelector( '#otv-inapp, .cmplz-cookiebanner.cmplz-show, dialog[open]' );
		if ( other ) {
			setTimeout( open, 1000 );
			return;
		}
		if ( modal ) {
			box.showModal();
			return;
		}
		/* A box at the edge must not take the keyboard from what the reader is doing. */
		var before = document.activeElement;
		box.show();
		if ( box.contains( document.activeElement ) ) {
			document.activeElement.blur();
			if ( before && before !== document.body ) {
				before.focus( { preventScroll: true } );
			}
		}
	}

	box.addEventListener( 'close', remember );
	box.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( 'a' ) ) {
			remember();
		}
		if ( e.target.closest( '.otv-popup__close' ) ) {
			box.close();
		} else if ( modal && e.target === box ) {
			/* A click on the dimmed page is reported on the dialog itself. */
			var r = box.getBoundingClientRect();
			if ( e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom ) {
				box.close();
			}
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! modal && box.open ) {
			box.close();
		}
	} );
	setTimeout( open, box.dataset.delay * 1000 );
}() );
