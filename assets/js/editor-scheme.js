/**
 * "Dark colours" in the editors' View options menu: previews the site's dark
 * appearance in the canvas. Only the preview changes, nothing is saved.
 */
( function ( wp ) {
	if ( ! wp || ! wp.plugins || ! wp.editor || ! wp.editor.PluginPreviewMenuItem ) {
		return;
	}
	var el = wp.element.createElement;

	function canvases() {
		var found = [ ];
		document.querySelectorAll( 'iframe[name="editor-canvas"]' ).forEach( function ( frame ) {
			if ( frame.contentDocument && frame.contentDocument.documentElement ) {
				found.push( frame.contentDocument.documentElement );
			}
		} );
		return found;
	}

	function Item() {
		var state = wp.element.useState( false ), dark = state[ 0 ], setDark = state[ 1 ];

		// The canvas is replaced when the editor switches view or device: keep it marked.
		wp.element.useEffect( function () {
			function mark() {
				canvases().forEach( function ( root ) {
					var want = dark ? 'dark' : 'light';
					if ( root.getAttribute( 'data-otv-resolved' ) !== want ) {
						root.setAttribute( 'data-otv-resolved', want );
					}
				} );
			}
			mark();
			var timer = dark ? window.setInterval( mark, 500 ) : 0;
			return function () {
				window.clearInterval( timer );
			};
		}, [ dark ] );

		return el( wp.editor.PluginPreviewMenuItem, {
			onClick: function () {
				setDark( ! dark );
			}
		}, dark ? window.otvEditorScheme.light : window.otvEditorScheme.dark );
	}

	wp.plugins.registerPlugin( 'omniatv-preview-scheme', { render: Item } );
}( window.wp ) );
