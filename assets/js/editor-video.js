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

	wp.plugins.registerPlugin( 'otv-featured-video', { render: FeaturedVideoPanel } );
	wp.plugins.registerPlugin( 'otv-article-details', { render: ArticleDetailsPanel } );
} )( window.wp );
