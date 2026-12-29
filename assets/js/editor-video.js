/* Featured video panel in the post editor sidebar. No build step. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	var TextControl = wp.components.TextControl;
	var key = ( window.otvVideo && window.otvVideo.metaKey ) || 'td_post_video';

	if ( ! Panel ) {
		return;
	}

	function FeaturedVideoPanel() {
		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );
		var editPost = useDispatch( 'core/editor' ).editPost;
		var value = meta[ key ] && typeof meta[ key ] === 'object' ? meta[ key ] : {};

		return el(
			Panel,
			{ name: 'otv-featured-video', title: __( 'Featured video', 'omniatv-theme' ), className: 'otv-featured-video-panel' },
			el( TextControl, {
				label: __( 'Video URL', 'omniatv-theme' ),
				help: __( 'YouTube, Vimeo, Dailymotion, PeerTube or a video file. Shown in place of the featured image. If the post has no featured image, the video thumbnail is used.', 'omniatv-theme' ),
				type: 'url',
				value: value.td_video || '',
				__nextHasNoMarginBottom: true,
				onChange: function ( url ) {
					var next = Object.assign( {}, value, { td_video: url } );
					var patch = {};
					patch[ key ] = next;
					editPost( { meta: patch } );
				},
			} )
		);
	}

	function ArticleDetailsPanel() {
		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );
		var editPost = useDispatch( 'core/editor' ).editPost;
		var value = meta.td_post_theme_settings && typeof meta.td_post_theme_settings === 'object' ? meta.td_post_theme_settings : {};
		function set( field ) {
			return function ( v ) {
				var next = Object.assign( {}, value );
				next[ field ] = v;
				editPost( { meta: { td_post_theme_settings: next } } );
			};
		}
		var TextareaControl = wp.components.TextareaControl;
		return el(
			Panel,
			{ name: 'otv-article-details', title: __( 'Subtitle & source', 'omniatv-theme' ) },
			el( TextareaControl, { label: __( 'Subtitle', 'omniatv-theme' ), value: value.td_subtitle || '', onChange: set( 'td_subtitle' ), __nextHasNoMarginBottom: true } ),
			el( TextControl, { label: __( 'Source name', 'omniatv-theme' ), value: value.td_source || '', onChange: set( 'td_source' ), __nextHasNoMarginBottom: true } ),
			el( TextControl, { label: __( 'Source URL', 'omniatv-theme' ), type: 'url', value: value.td_source_url || '', onChange: set( 'td_source_url' ), __nextHasNoMarginBottom: true } )
		);
	}

	/*
	 * Subtitle field right under the post title, in the editor canvas. Plain
	 * DOM (the canvas is an iframe the plugin API has no slot in), kept in
	 * sync with the same meta the sidebar panel edits.
	 */
	function subtitleField() {
		var store = wp.data.select( 'core/editor' );
		var field = null;
		var setting = false;

		function current() {
			var meta = store.getEditedPostAttribute( 'meta' ) || {};
			var s = meta.td_post_theme_settings && typeof meta.td_post_theme_settings === 'object' ? meta.td_post_theme_settings : {};
			return { settings: s, text: s.td_subtitle || '' };
		}
		function fit() {
			field.style.height = 'auto';
			// scrollHeight leaves out the border, which the height includes.
			field.style.height = field.scrollHeight + field.offsetHeight - field.clientHeight + 'px';
		}
		function canvas() {
			var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
			var doc = frame ? frame.contentDocument : document;
			return doc && doc.querySelector( '.editor-visual-editor__post-title-wrapper .editor-post-title' );
		}
		function place() {
			var title = canvas();
			if ( ! title || ( field && field.isConnected && field.ownerDocument === title.ownerDocument ) ) {
				return;
			}
			var doc = title.ownerDocument;
			field = doc.createElement( 'textarea' );
			field.className = 'otv-subtitle otv-subtitle-field';
			field.rows = 1;
			field.placeholder = __( 'Subtitle', 'omniatv-theme' );
			field.setAttribute( 'aria-label', __( 'Subtitle', 'omniatv-theme' ) );
			field.value = current().text;
			field.addEventListener( 'input', function () {
				var next = Object.assign( {}, current().settings, { td_subtitle: field.value } );
				setting = true;
				wp.data.dispatch( 'core/editor' ).editPost( { meta: { td_post_theme_settings: next } } );
				setting = false;
				fit();
			} );
			field.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key && ! e.shiftKey ) {
					e.preventDefault(); // Like the title: Enter does not add lines.
				}
			} );
			title.insertAdjacentElement( 'afterend', field );
			fit();
			// The lines wrap differently when the canvas is resized or the font arrives.
			doc.defaultView.addEventListener( 'resize', fit );
			doc.fonts.ready.then( fit );
		}

		var queued = false;
		function update() {
			queued = false;
			if ( store.getCurrentPostType() !== 'post' ) {
				return;
			}
			place();
			if ( field && ! setting && field.ownerDocument.activeElement !== field ) {
				var text = current().text;
				if ( field.value !== text ) {
					field.value = text;
					fit();
				}
			}
		}
		// The store changes often; look at the page at most once a frame.
		wp.data.subscribe( function () {
			if ( ! queued ) {
				queued = true;
				window.requestAnimationFrame( update );
			}
		} );
	}
	/*
	 * The featured picture or video under the title and subtitle, as the article
	 * shows it. For looking only: both are chosen in the sidebar. Plain DOM, in
	 * the site's own classes, like the subtitle field.
	 */
	function mediaPreview() {
		var store = wp.data.select( 'core/editor' );
		var box = null;
		var drawn = '';

		function update() {
			if ( store.getCurrentPostType() !== 'post' ) {
				return;
			}
			var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
			var doc = frame ? frame.contentDocument : document;
			var after = doc && doc.querySelector( '.editor-visual-editor__post-title-wrapper .otv-subtitle-field' );
			if ( ! after ) {
				return;
			}
			var id = store.getEditedPostAttribute( 'featured_media' ) || 0;
			var media = id ? wp.data.select( 'core' ).getEntityRecord( 'postType', 'attachment', id ) : null;
			var meta = ( store.getEditedPostAttribute( 'meta' ) || {} )[ key ];
			var video = ( meta && meta.td_video ) || '';
			var now = [ id, media ? media.source_url : '', video ].join( '|' );
			if ( box && box.isConnected && box.ownerDocument === doc && now === drawn ) {
				return;
			}
			if ( box ) {
				box.remove();
			}
			drawn = now;
			box = doc.createElement( 'div' );
			box.className = 'otv-featured-media';
			box.setAttribute( 'contenteditable', 'false' );
			after.insertAdjacentElement( 'afterend', box );
			if ( ! media && ! video ) {
				return;
			}
			var figure = box.appendChild( doc.createElement( 'figure' ) );
			figure.className = 'otv-featured-image';
			figure.style.marginBottom = '15px';
			var picture = figure.appendChild( doc.createElement( 'span' ) );
			picture.className = 'otv-featured-image__box otv-thumb';
			picture.style.cssText = 'position:relative;overflow:hidden;border-radius:26px;cursor:default;background:#000';
			if ( media ) {
				var img = picture.appendChild( doc.createElement( 'img' ) );
				img.src = media.source_url;
				img.alt = '';
				var size = media.media_details || {};
				if ( size.width && size.height && Math.abs( size.width / size.height / ( 16 / 9 ) - 1 ) > 0.01 ) {
					img.className = 'otv-thumb__img';
					var blur = img.cloneNode();
					blur.className = 'otv-thumb__bg';
					picture.appendChild( blur );
				}
			}
			var note = video ? __( 'Video', 'omniatv-theme' ) + ' ▶ ' + video : '';
			if ( note ) {
				var badge = picture.appendChild( doc.createElement( 'span' ) );
				badge.textContent = note;
				badge.style.cssText = 'position:absolute;left:12px;bottom:12px;max-width:calc(100% - 24px);overflow:hidden;white-space:nowrap;text-overflow:ellipsis;z-index:2;padding:6px 14px;border-radius:999px;background:rgba(0,0,0,.75);color:#fff;font-size:13px';
			}
			var caption = media && ! video && media.caption && ( media.caption.raw || media.caption.rendered );
			if ( caption ) {
				figure.appendChild( doc.createElement( 'figcaption' ) ).textContent = new window.DOMParser().parseFromString( caption, 'text/html' ).body.textContent.trim();
			}
		}
		var queued = false;
		wp.data.subscribe( function () {
			if ( ! queued ) {
				queued = true;
				window.requestAnimationFrame( function () {
					queued = false;
					update();
				} );
			}
		} );
	}
	function inCanvas() {
		subtitleField();
		mediaPreview();
	}
	if ( wp.domReady ) {
		wp.domReady( inCanvas );
	} else {
		inCanvas();
	}

	wp.plugins.registerPlugin( 'otv-featured-video', { render: FeaturedVideoPanel } );
	wp.plugins.registerPlugin( 'otv-article-details', { render: ArticleDetailsPanel } );
} )( window.wp );
