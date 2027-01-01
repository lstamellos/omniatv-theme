/* The address of the same article in another language. No build step. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	if ( ! Panel ) {
		return;
	}

	function TranslationPanel() {
		var meta = wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );
		var editPost = wp.data.useDispatch( 'core/editor' ).editPost;

		return el(
			Panel,
			{ name: 'otv-translation', title: __( 'Translation', 'omniatv-theme' ) },
			el( wp.components.TextControl, {
				label: __( 'Same article in another language', 'omniatv-theme' ),
				help: __( 'Its address. Leave empty if the article exists in one language only. The other article gets the link back when you save.', 'omniatv-theme' ),
				type: 'url',
				value: meta.otv_translation || '',
				__nextHasNoMarginBottom: true,
				onChange: function ( url ) {
					editPost( { meta: { otv_translation: url } } );
				},
			} )
		);
	}

	wp.plugins.registerPlugin( 'otv-translation', { render: TranslationPanel } );
}( window.wp ) );
