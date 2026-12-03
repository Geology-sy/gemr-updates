/**
 * GEMR Core: editor registration for all sections, generated from the server registry.
 * Plain JavaScript on WordPress packages only, so there is no build step and no third-party library.
 */
( function ( wp, config ) {
	'use strict';
	if ( ! wp || ! config || ! config.blocks ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var C = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var L = config.l10n;

	function optionsList( map ) {
		return Object.keys( map ).map( function ( value ) {
			return { value: value, label: map[ value ] };
		} );
	}

	function control( key, field, value, onChange ) {
		var type = field[ 0 ];
		var label = field[ 1 ];
		var common = { key: key, label: label, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

		if ( type === 'textarea' ) {
			return el( C.TextareaControl, Object.assign( {}, common, { value: value || '', onChange: onChange, rows: 3 } ) );
		}
		if ( type === 'number' ) {
			return el( C.TextControl, Object.assign( {}, common, {
				type: 'number',
				min: 0,
				help: L.zero,
				value: value || 0,
				onChange: function ( v ) { onChange( parseInt( v, 10 ) || 0 ); }
			} ) );
		}
		if ( type === 'toggle' ) {
			return el( C.ToggleControl, { key: key, label: label, checked: !! value, onChange: onChange, __nextHasNoMarginBottom: true } );
		}
		if ( type === 'select' ) {
			return el( C.SelectControl, Object.assign( {}, common, {
				value: value || '',
				options: optionsList( field[ 3 ] || field[ 2 ] || {} ),
				onChange: onChange
			} ) );
		}
		if ( type === 'image' ) {
			return el( 'div', { key: key, className: 'gemr-image-control', style: { marginBottom: '16px' } },
				el( 'div', { style: { marginBottom: '8px', fontWeight: 600 } }, label ),
				el( MediaUploadCheck, null,
					el( MediaUpload, {
						allowedTypes: [ 'image' ],
						value: value || 0,
						onSelect: function ( media ) { onChange( media && media.id ? media.id : 0 ); },
						render: function ( props ) {
							return el( Fragment, null,
								el( C.Button, { variant: 'secondary', onClick: props.open }, value ? '#' + value + ' — ' + L.choose : L.choose ),
								value ? el( C.Button, { variant: 'link', isDestructive: true, onClick: function () { onChange( 0 ); }, style: { marginInlineStart: '8px' } }, L.clear ) : null
							);
						}
					} )
				)
			);
		}
		if ( type === 'repeater' ) {
			return repeater( key, field, Array.isArray( value ) ? value : [], onChange );
		}
		return el( C.TextControl, Object.assign( {}, common, {
			type: type === 'url' ? 'url' : 'text',
			value: value || '',
			onChange: onChange
		} ) );
	}

	function repeater( key, field, rows, onChange ) {
		var subFields = field[ 3 ];

		function update( index, sub, v ) {
			var next = rows.map( function ( row, i ) {
				if ( i !== index ) { return row; }
				var copy = Object.assign( {}, row );
				copy[ sub ] = v;
				return copy;
			} );
			onChange( next );
		}
		function remove( index ) {
			onChange( rows.filter( function ( r, i ) { return i !== index; } ) );
		}
		function moveUp( index ) {
			if ( index === 0 ) { return; }
			var next = rows.slice();
			var tmp = next[ index - 1 ];
			next[ index - 1 ] = next[ index ];
			next[ index ] = tmp;
			onChange( next );
		}
		function add() {
			var blank = {};
			Object.keys( subFields ).forEach( function ( sub ) { blank[ sub ] = ''; } );
			onChange( rows.concat( [ blank ] ) );
		}

		return el( 'div', { key: key, className: 'gemr-repeater' },
			el( 'div', { style: { fontWeight: 600, marginBottom: '8px' } }, field[ 1 ] ),
			rows.map( function ( row, index ) {
				return el( 'div', {
					key: index,
					style: { border: '1px solid #ddd', padding: '12px', marginBottom: '12px', borderRadius: '2px' }
				},
					el( 'div', { style: { display: 'flex', justifyContent: 'space-between', marginBottom: '8px' } },
						el( 'strong', null, L.item + ' ' + ( index + 1 ) ),
						el( 'span', null,
							index > 0 ? el( C.Button, { variant: 'link', onClick: function () { moveUp( index ); } }, L.up ) : null,
							el( C.Button, { variant: 'link', isDestructive: true, style: { marginInlineStart: '8px' }, onClick: function () { remove( index ); } }, L.remove )
						)
					),
					Object.keys( subFields ).map( function ( sub ) {
						var def = subFields[ sub ];
						var asField = [ def[ 0 ], def[ 1 ], '', def[ 2 ] ];
						return el( 'div', { key: sub, style: { marginBottom: '8px' } },
							control( sub, asField, row[ sub ], function ( v ) { update( index, sub, v ); } )
						);
					} )
				);
			} ),
			el( C.Button, { variant: 'secondary', onClick: add }, L.add )
		);
	}

	Object.keys( config.blocks ).forEach( function ( name ) {
		var def = config.blocks[ name ];
		var designKeys = Object.keys( def.design || {} );

		registerBlockType( name, {
			apiVersion: 3,
			title: def.title,
			description: def.description,
			icon: def.icon,
			category: 'gemr',
			attributes: def.attributes,
			supports: { html: false, customClassName: false },
			edit: function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				var blockProps = useBlockProps();

				function set( key ) {
					return function ( value ) {
						var patch = {};
						patch[ key ] = value;
						setAttributes( patch );
					};
				}
				function resetDesign() {
					var patch = { wide: false };
					designKeys.forEach( function ( key ) { patch[ key ] = ''; } );
					setAttributes( patch );
				}

				return el( 'div', blockProps,
					el( InspectorControls, null,
						el( C.PanelBody, { title: L.content, initialOpen: true },
							Object.keys( def.fields ).map( function ( key ) {
								return el( 'div', { key: key, style: { marginBottom: '16px' } },
									control( key, def.fields[ key ], attributes[ key ], set( key ) )
								);
							} )
						),
						el( C.PanelBody, { title: L.design, initialOpen: false },
							designKeys.map( function ( key ) {
								var d = def.design[ key ];
								return el( 'div', { key: key, style: { marginBottom: '16px' } },
									el( C.SelectControl, {
										label: d.label,
										value: attributes[ key ] || '',
										options: optionsList( d.options ),
										onChange: set( key ),
										__nextHasNoMarginBottom: true,
										__next40pxDefaultSize: true
									} )
								);
							} ),
							el( C.ToggleControl, { label: L.wide, checked: !! attributes.wide, onChange: set( 'wide' ), __nextHasNoMarginBottom: true } ),
							el( 'div', { style: { marginTop: '16px' } },
								el( C.Button, { variant: 'secondary', onClick: resetDesign }, L.reset )
							)
						),
						el( C.PanelBody, { title: L.visibility, initialOpen: false },
							el( C.ToggleControl, { label: L.hidden, checked: !! attributes.hidden, onChange: set( 'hidden' ), __nextHasNoMarginBottom: true } )
						)
					),
					el( C.Disabled, null,
						el( ServerSideRender, { block: name, attributes: attributes } )
					)
				);
			},
			save: function () {
				return null;
			}
		} );
	} );
} )( window.wp, window.gemrCoreBlocks );
