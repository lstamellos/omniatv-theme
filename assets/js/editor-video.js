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
	if ( wp.domReady ) {
		wp.domReady( subtitleField );
	} else {
		subtitleField();
	}

	wp.plugins.registerPlugin( 'otv-featured-video', { render: FeaturedVideoPanel } );
	wp.plugins.registerPlugin( 'otv-article-details', { render: ArticleDetailsPanel } );
} )( window.wp );
