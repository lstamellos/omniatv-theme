/*
 * Site Logo block: a second picture for light backgrounds, chosen on the block
 * (else the theme setting), and shown in the editor as on the site. No build step.
 */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var BE = wp.blockEditor;
	var C = wp.components;

	wp.hooks.addFilter( 'blocks.registerBlockType', 'omniatv/light-logo', function ( settings, name ) {
		if ( name !== 'core/site-logo' ) {
			return settings;
		}
		return Object.assign( {}, settings, { attributes: Object.assign( {}, settings.attributes, { otvLightLogo: { type: 'string' } } ) } );
	} );

	wp.hooks.addFilter( 'editor.BlockEdit', 'omniatv/light-logo', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( props.name !== 'core/site-logo' ) {
				return el( BlockEdit, props );
			}
			var own = props.attributes.otvLightLogo || '';
			var shown = own || window.otvLogoLight || '';
			// The editor's canvas is light unless its dark appearance is on.
			var css = shown && 'html:not([data-otv-resolved="dark"]) #block-' + props.clientId + ' img { content: url("' + encodeURI( shown ) + '"); height: auto; }';
			return el( wp.element.Fragment, {},
				el( BlockEdit, props ),
				css ? el( 'style', {}, css ) : null,
				el( BE.InspectorControls, {},
					el( C.PanelBody, { title: __( 'Logo for light backgrounds', 'omniatv-theme' ), initialOpen: false },
						el( BE.MediaUploadCheck, {},
							el( BE.MediaUpload, {
								allowedTypes: [ 'image' ],
								onSelect: function ( media ) { props.setAttributes( { otvLightLogo: media.url } ); },
								render: function ( upload ) {
									return el( C.Button, { variant: 'secondary', onClick: upload.open }, __( 'Choose picture', 'omniatv-theme' ) );
								},
							} )
						),
						own ? el( C.Button, { variant: 'link', isDestructive: true, onClick: function () { props.setAttributes( { otvLightLogo: undefined } ); } }, __( 'Use the theme setting', 'omniatv-theme' ) ) : null
					)
				)
			);
		};
	}, 'otvLightLogo' ) );
} )( window.wp );
