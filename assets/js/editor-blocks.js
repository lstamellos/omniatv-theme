/* Editor side of the theme's dynamic blocks. No build step. */
( function ( wp, defs ) {
	'use strict';
	var el = wp.element.createElement;
	var C = wp.components;
	var BE = wp.blockEditor;
	var SSR = wp.serverSideRender;

	function control( name, schema, value, set ) {
		var label = schema.label || name;
		if ( schema.type === 'boolean' ) {
			return el( C.ToggleControl, { key: name, label: label, checked: !! value, onChange: set, __nextHasNoMarginBottom: true } );
		}
		if ( schema.enum ) {
			return el( C.SelectControl, {
				key: name, label: label, value: value, __nextHasNoMarginBottom: true,
				options: schema.enum.map( function ( v ) { return { label: schema.labels && schema.labels[ v ] !== undefined ? schema.labels[ v ] : String( v ), value: v }; } ),
				onChange: set,
			} );
		}
		if ( schema.type === 'number' || schema.type === 'integer' ) {
			return el( C.TextControl, { key: name, label: label, type: 'number', value: value === undefined ? '' : value, onChange: function ( v ) { set( v === '' ? undefined : Number( v ) ); }, __nextHasNoMarginBottom: true } );
		}
		return el( C.TextControl, { key: name, label: label, value: value || '', onChange: set, __nextHasNoMarginBottom: true } );
	}

	/*
	 * Plugins add their own attributes to every block, with defaults. The preview
	 * fills in every default before it asks the server, which does not know them
	 * (some are added on admin pages only) and refuses the request. On the theme's
	 * blocks, attributes that are not theirs lose their default: they stay
	 * usable, but are only sent once set.
	 */
	wp.hooks.addFilter( 'blocks.registerBlockType', 'omniatv/own-attributes', function ( settings, name ) {
		var def = defs && defs[ name ];
		if ( ! def || ! settings.attributes ) {
			return settings;
		}
		var attrs = {};
		Object.keys( settings.attributes ).forEach( function ( k ) {
			var a = settings.attributes[ k ];
			if ( ( def.preview || [] ).indexOf( k ) === -1 && a && a.default !== undefined ) {
				a = Object.assign( {}, a );
				delete a.default;
			}
			attrs[ k ] = a;
		} );
		return Object.assign( {}, settings, { attributes: attrs } );
	}, 999 );

	Object.keys( defs || {} ).forEach( function ( name ) {
		var def = defs[ name ];
		if ( wp.blocks.getBlockType( name ) ) {
			return;
		}
		wp.blocks.registerBlockType( name, {
			edit: function ( props ) {
				var attrs = def.attributes || {};
				var controls = Object.keys( attrs ).filter( function ( k ) {
					return [ 'className', 'lock', 'metadata', 'style', 'anchor' ].indexOf( k ) === -1 && attrs[ k ].type;
				} ).map( function ( k ) {
					return control( k, attrs[ k ], props.attributes[ k ], function ( v ) {
						var p = {}; p[ k ] = v; props.setAttributes( p );
					} );
				} );
				/*
				 * Preview only with the attributes the server knows: plugins add their
				 * own to every block in the editor, and the server refuses unknown ones.
				 */
				var known = {};
				Object.keys( props.attributes ).forEach( function ( k ) {
					if ( ( def.preview || [] ).indexOf( k ) !== -1 ) { known[ k ] = props.attributes[ k ]; }
				} );
				return el( 'div', BE.useBlockProps(),
					controls.length ? el( BE.InspectorControls, {}, el( C.PanelBody, { title: def.title }, controls ) ) : null,
					/*
					 * The preview is for looking only. A link followed in it (the live
					 * programme card is one big link) loads another site into the
					 * editor's canvas and the editor crashes.
					 */
					el( C.Disabled, {}, el( SSR, { block: name, attributes: known, urlQueryArgs: props.context && props.context.postId ? { post_id: props.context.postId } : {} } ) )
				);
			},
			save: function () { return null; },
		} );
	} );
} )( window.wp, window.otvBlocks );
