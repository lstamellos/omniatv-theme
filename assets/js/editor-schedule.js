/* "Scheduled display" in every block's sidebar (inc/schedule.php). No build step. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.hooks.addFilter( 'blocks.registerBlockType', 'omniatv/show-window', function ( settings ) {
		return Object.assign( {}, settings, {
			attributes: Object.assign( {}, settings.attributes, { otvShowFrom: { type: 'string' }, otvShowUntil: { type: 'string' } } ),
		} );
	} );

	wp.hooks.addFilter( 'editor.BlockEdit', 'omniatv/show-window', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			function field( name, label ) {
				return el( wp.components.TextControl, {
					type: 'datetime-local',
					label: label,
					value: props.attributes[ name ] || '',
					onChange: function ( v ) {
						var p = {}; p[ name ] = v || undefined; props.setAttributes( p );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} );
			}
			return el( wp.element.Fragment, {},
				el( BlockEdit, props ),
				props.isSelected ? el( wp.blockEditor.InspectorControls, {},
					el( wp.components.PanelBody, { title: __( 'Scheduled display', 'omniatv-theme' ), initialOpen: !! ( props.attributes.otvShowFrom || props.attributes.otvShowUntil ) },
						field( 'otvShowFrom', __( 'Show from', 'omniatv-theme' ) ),
						field( 'otvShowUntil', __( 'Show until', 'omniatv-theme' ) ),
						el( 'p', { style: { fontSize: '12px', color: '#757575' } }, __( 'Site time. The editor always shows the block.', 'omniatv-theme' ) )
					)
				) : null
			);
		};
	}, 'withShowWindow' ) );
} )( window.wp );
