/* Editor side of the theme's dynamic blocks. No build step. */
( function ( wp, defs ) {
	'use strict';
	var el = wp.element.createElement;
	var C = wp.components;
	var BE = wp.blockEditor;
	var SSR = wp.serverSideRender;

	/* A control shows only where it does something: block.json "showIf" and "hideIf". */
	function applies( schema, values ) {
		function match( rule ) {
			return Object.keys( rule ).every( function ( k ) { return rule[ k ].indexOf( values[ k ] ) !== -1; } );
		}
		return ( ! schema.showIf || match( schema.showIf ) ) && ( ! schema.hideIf || ! match( schema.hideIf ) );
	}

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

	/*
	 * "Selected posts": search and add, reorder, remove. The list is shown while
	 * the block is selected; the preview below it is the server's.
	 */
	function PostPicker( props ) {
		var __ = wp.i18n.__;
		var ids = props.ids;
		var state = wp.element.useState( '' );
		var search = state[ 0 ];
		var data = wp.data.useSelect( function ( select ) {
			var store = select( 'core' );
			var statuses = [ 'publish', 'future', 'draft', 'pending', 'private' ];
			return {
				chosen: ids.length ? store.getEntityRecords( 'postType', 'post', { include: ids, per_page: 100, status: statuses, _fields: 'id,title,status' } ) : [],
				found: search.length > 1 ? store.getEntityRecords( 'postType', 'post', { search: search, search_columns: [ 'post_title' ], per_page: 20, _fields: 'id,title,date' } ) : [],
			};
		}, [ ids.join( ',' ), search ] );
		var titles = {};
		( data.chosen || [] ).forEach( function ( p ) {
			titles[ p.id ] = text( p ) + ( p.status === 'publish' ? '' : ' — ' + __( 'not published, not shown', 'omniatv-theme' ) );
		} );
		function text( p ) {
			return wp.htmlEntities.decodeEntities( p.title.rendered ) || '#' + p.id;
		}
		function move( i, by ) {
			var next = ids.slice();
			next.splice( i + by, 0, next.splice( i, 1 )[ 0 ] );
			props.onChange( next );
		}
		// Text marks, not icons: the editor canvas does not load the icon font.
		function button( label, mark, disabled, onClick ) {
			return el( C.Button, { label: label, showTooltip: true, disabled: disabled, accessibleWhenDisabled: true, onClick: onClick, variant: 'secondary', size: 'small' }, mark );
		}
		return el( 'div', { style: { padding: '16px', marginBottom: '16px', border: '1px solid #949494', borderRadius: '2px', background: '#fff', color: '#1e1e1e', textAlign: 'left', fontSize: '13px' } },
			el( C.ComboboxControl, {
				label: __( 'Add a post (search by title)', 'omniatv-theme' ),
				value: null,
				options: ( data.found || [] ).filter( function ( p ) { return ids.indexOf( p.id ) === -1; } ).map( function ( p ) {
					return { value: p.id, label: text( p ) + ' (' + String( p.date ).slice( 0, 10 ) + ')' };
				} ),
				onFilterValueChange: state[ 1 ],
				onChange: function ( id ) { if ( id ) { props.onChange( ids.concat( Number( id ) ) ); } },
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
			} ),
			el( 'ol', { style: { margin: '12px 0 0', paddingLeft: '24px' } }, ids.map( function ( id, i ) {
				return el( 'li', { key: id, style: { margin: '2px 0' } },
					el( 'div', { style: { display: 'flex', alignItems: 'center', gap: '4px' } },
						el( 'span', { style: { flex: 1 } }, titles[ id ] || '#' + id ),
						button( __( 'Move up', 'omniatv-theme' ), '↑', i === 0, function () { move( i, -1 ); } ),
						button( __( 'Move down', 'omniatv-theme' ), '↓', i === ids.length - 1, function () { move( i, 1 ); } ),
						button( __( 'Remove', 'omniatv-theme' ), '✕', false, function () { props.onChange( ids.filter( function ( x ) { return x !== id; } ) ); } )
					)
				);
			} ) )
		);
	}

	/* Which of the page's blocks of this kind a block is, from 0, in reading order. */
	function position( blocks, name, clientId, count ) {
		for ( var i = 0; i < blocks.length; i++ ) {
			if ( blocks[ i ].clientId === clientId ) { return { found: true, count: count }; }
			if ( blocks[ i ].name === name ) { count++; }
			var inner = position( blocks[ i ].innerBlocks, name, clientId, count );
			if ( inner.found ) { return inner; }
			count = inner.count;
		}
		return { found: false, count: count };
	}

	Object.keys( defs || {} ).forEach( function ( name ) {
		var def = defs[ name ];
		if ( wp.blocks.getBlockType( name ) ) {
			return;
		}
		wp.blocks.registerBlockType( name, {
			edit: function ( props ) {
				var attrs = def.attributes || {};
				var controls = Object.keys( attrs ).filter( function ( k ) {
					return [ 'className', 'lock', 'metadata', 'style', 'anchor' ].indexOf( k ) === -1 && attrs[ k ].type && attrs[ k ].type !== 'array' && applies( attrs[ k ], props.attributes );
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
				// Article sections leave out what the sections above them show (inc/stories.php).
				var nth = wp.data.useSelect( function ( select ) {
					if ( name !== 'omniatv/stories' ) { return 0; }
					var found = position( select( 'core/block-editor' ).getBlocks(), name, props.clientId, 0 );
					return found.found ? found.count : 0;
				}, [ props.clientId ] );
				var query = {};
				if ( props.context && props.context.postId ) { query.post_id = props.context.postId; }
				if ( nth ) { query.otv_nth = nth; }
				return el( 'div', BE.useBlockProps(),
					controls.length ? el( BE.InspectorControls, {}, el( C.PanelBody, { title: def.title }, controls ) ) : null,
					/*
					 * The preview is for looking only. A link followed in it (the live
					 * programme card is one big link) loads another site into the
					 * editor's canvas and the editor crashes.
					 */
					( name === 'omniatv/selected-posts' || ( name === 'omniatv/stories' && props.attributes.layout === 'selected' ) ) && ( props.isSelected || ! ( props.attributes.ids || [] ).length )
						? el( PostPicker, { ids: props.attributes.ids || [], onChange: function ( v ) { props.setAttributes( { ids: v } ); } } )
						: null,
					el( C.Disabled, {}, el( SSR, { block: name, attributes: known, urlQueryArgs: query } ) )
				);
			},
			save: function () { return null; },
		} );
	} );
} )( window.wp, window.otvBlocks );
