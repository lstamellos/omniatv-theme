/* Light / dark preview of the editor's canvas, in the editor's "View" menu. No build step. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var Item = wp.editor && wp.editor.PluginPreviewMenuItem;
	if ( ! Item || ! wp.plugins ) {
		return;
	}
	var dark = false;

	// The canvas is redrawn when the device preview or the template changes.
	function apply() {
		var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
		var root = frame && frame.contentDocument && frame.contentDocument.documentElement;
		var value = dark ? 'dark' : 'light';
		if ( root && root.getAttribute( 'data-otv-resolved' ) !== value ) {
			root.setAttribute( 'data-otv-resolved', value );
			root.style.colorScheme = value;
		}
	}
	var watching = 0;

	wp.plugins.registerPlugin( 'otv-editor-scheme', {
		render: function () {
			var state = wp.element.useState( dark );
			return el( Item, {
				onClick: function () {
					dark = ! state[ 0 ];
					state[ 1 ]( dark );
					apply();
					window.clearInterval( watching );
					watching = dark ? window.setInterval( apply, 500 ) : 0;
				},
			}, state[ 0 ] ? __( 'Light appearance', 'omniatv-theme' ) : __( 'Dark appearance', 'omniatv-theme' ) );
		},
	} );
} )( window.wp );
