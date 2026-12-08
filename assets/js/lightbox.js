/* OmniaTV theme: image lightbox and gallery. No dependencies; loaded on single posts and pages with images. */
( function () {
	'use strict';

	var doc = document;
	var t = window.otvLightbox || {};
	/* Posts: every picture of the article. Pages: only pictures that link to their own file. */
	var all = !! t.all;
	var AREAS = '.otv-featured-image img, .wp-block-post-content img, .liveblog-entry-content img';
	var SKIP = '.otv-thumb__bg, .emoji, .wp-smiley, .avatar, .otv-video *, .wp-block-embed *, .wp-block-post-template *, button *, form *';
	var FILE = /\.(?:jpe?g|png|gif|webp|avif)(?:[?#].*)?$/i;
	var box, big, caption, counter, items = [], current = 0, touch = null, drag = null, dragged = false;

	if ( ! window.HTMLDialogElement ) {
		return;
	}

	/* The largest version we know of, for a picture that is not linked to a file. */
	function largest( img ) {
		var best = img.getAttribute( 'data-full' ), width = 0;
		if ( ! best ) {
			( img.getAttribute( 'srcset' ) || '' ).split( ',' ).forEach( function ( part ) {
				var m = part.trim().match( /^(\S+)\s+(\d+)w$/ );
				if ( m && +m[2] > width ) {
					best = m[1];
					width = +m[2];
				}
			} );
		}
		return best || img.currentSrc || img.src;
	}

	/* The file to show for a picture, or null if a click on it should do something else. */
	function fileOf( img ) {
		if ( img.matches( SKIP ) ) {
			return null;
		}
		var a = img.closest( 'a[href]' );
		if ( a ) {
			if ( FILE.test( a.getAttribute( 'href' ) ) ) {
				return a.href;
			}
			return all && /\battachment\b/.test( a.rel ) ? largest( img ) : null;
		}
		/* Badges and icons stay as they are. */
		var width = +img.getAttribute( 'width' ) || img.naturalWidth || img.clientWidth;
		return all && ! ( width && width < 100 ) ? largest( img ) : null;
	}

	function captionOf( img ) {
		var wrap = img.closest( 'figure, .wp-caption, .gallery-item' );
		var el = wrap && wrap.querySelector( ':scope > figcaption, :scope > .wp-caption-text, :scope > .gallery-caption' );
		return el ? el.textContent.trim() : '';
	}

	function show( index ) {
		current = ( index + items.length ) % items.length;
		var item = items[ current ];
		big.removeAttribute( 'src' );
		big.src = item.url;
		big.alt = item.img.alt || '';
		caption.textContent = captionOf( item.img );
		caption.scrollTop = 0;
		counter.textContent = items.length > 1 ? ( current + 1 ) + ' / ' + items.length : '';
	}

	/* Left for the next picture, right for the previous one. */
	function swipe( x, y ) {
		if ( Math.abs( x ) <= 50 || Math.abs( x ) <= Math.abs( y ) ) {
			return false;
		}
		show( current + ( x < 0 ? 1 : -1 ) );
		return true;
	}

	function button( name, text, label ) {
		var el = doc.createElement( 'button' );
		el.type = 'button';
		el.className = 'otv-lightbox__' + name;
		el.textContent = text;
		el.setAttribute( 'aria-label', label );
		return el;
	}

	function build() {
		box = doc.createElement( 'dialog' );
		box.className = 'otv-lightbox';
		box.innerHTML = '<figure><img alt=""><figcaption></figcaption></figure><p class="otv-lightbox__count" aria-live="polite"></p>';
		big = box.querySelector( 'img' );
		big.draggable = false;
		caption = box.querySelector( 'figcaption' );
		counter = box.querySelector( 'p' );
		box.prepend( button( 'close', '×', t.close || 'Close' ) );
		box.append( button( 'prev', '‹', t.prev || 'Previous image' ), button( 'next', '›', t.next || 'Next image' ) );

		box.addEventListener( 'click', function ( e ) {
			/* The click that ends a mouse drag has already been used. */
			if ( dragged ) {
				dragged = false;
				return;
			}
			if ( e.target === box || e.target.closest( '.otv-lightbox__close' ) ) {
				box.close();
			} else if ( e.target.closest( '.otv-lightbox__prev' ) ) {
				show( current - 1 );
			} else if ( items.length > 1 && ( e.target === big || e.target.closest( '.otv-lightbox__next' ) ) ) {
				show( current + 1 );
			}
		} );
		box.addEventListener( 'keydown', function ( e ) {
			if ( items.length > 1 && ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) ) {
				e.preventDefault();
				show( current + ( e.key === 'ArrowLeft' ? -1 : 1 ) );
			}
		} );
		/* Dragging with the mouse works like a swipe. */
		box.addEventListener( 'pointerdown', function ( e ) {
			dragged = false;
			drag = e.pointerType === 'mouse' && e.button === 0 && ! e.target.closest( 'button, figcaption' ) ? e : null;
		} );
		box.addEventListener( 'pointerup', function ( e ) {
			if ( drag && items.length > 1 && swipe( e.clientX - drag.clientX, e.clientY - drag.clientY ) ) {
				dragged = true;
			}
			drag = null;
		} );
		/* Swipe left or right. Two fingers (or a zoomed page) are left to the browser. */
		box.addEventListener( 'touchstart', function ( e ) {
			var zoomed = window.visualViewport && window.visualViewport.scale > 1.05;
			touch = e.touches.length === 1 && ! zoomed ? e.touches[0] : null;
		}, { passive: true } );
		box.addEventListener( 'touchend', function ( e ) {
			if ( ! touch || items.length < 2 || e.target.closest( 'figcaption' ) ) {
				return;
			}
			var x = e.changedTouches[0].clientX - touch.clientX;
			var y = e.changedTouches[0].clientY - touch.clientY;
			touch = null;
			if ( swipe( x, y ) ) {
				e.preventDefault();
			}
		} );
		box.addEventListener( 'close', function () { big.removeAttribute( 'src' ); } );
		doc.body.appendChild( box );
	}

	function open( img ) {
		var url = fileOf( img );
		var seen = {};
		items = [];
		doc.querySelectorAll( AREAS ).forEach( function ( el ) {
			var file = fileOf( el );
			if ( file && ! seen[ file ] ) {
				seen[ file ] = true;
				items.push( { img: el, url: file } );
			}
		} );
		var index = items.findIndex( function ( item ) { return item.url === url; } );
		if ( index < 0 ) {
			return;
		}
		if ( ! box ) {
			build();
		}
		box.classList.toggle( 'has-gallery', items.length > 1 );
		show( index );
		box.showModal();
	}

	/* The article picture a click or key press is about, if any. */
	function pictureAt( target ) {
		var a = target.closest( 'a[href]' );
		var img = target.matches( 'img:not(.otv-thumb__bg)' ) ? target : a && a.querySelector( 'img:not(.otv-thumb__bg)' );
		return img && img.matches( AREAS ) && fileOf( img ) ? img : null;
	}

	doc.addEventListener( 'click', function ( e ) {
		if ( e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey ) {
			return;
		}
		var img = pictureAt( e.target );
		if ( img ) {
			e.preventDefault();
			open( img );
		}
	} );
	doc.addEventListener( 'keydown', function ( e ) {
		if ( ( e.key === 'Enter' || e.key === ' ' ) && e.target.matches( 'img.otv-zoom' ) ) {
			e.preventDefault();
			open( e.target );
		}
	} );

	/* Zoom cursor, and keyboard access for pictures that are not links. */
	doc.querySelectorAll( AREAS ).forEach( function ( img ) {
		if ( ! fileOf( img ) ) {
			return;
		}
		img.classList.add( 'otv-zoom' );
		if ( ! img.closest( 'a[href]' ) ) {
			img.tabIndex = 0;
			img.setAttribute( 'role', 'button' );
			if ( ! img.alt ) {
				img.setAttribute( 'aria-label', t.open || 'Open image' );
			}
		}
	} );
} )();
