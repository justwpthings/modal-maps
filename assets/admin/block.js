( function ( wp, data ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var createElement = wp.element.createElement;
	var InspectorControls = wp.blockEditor && wp.blockEditor.InspectorControls;
	var SelectControl = wp.components && wp.components.SelectControl;
	var PanelBody = wp.components && wp.components.PanelBody;
	var maps = ( data && Array.isArray( data.maps ) ) ? data.maps : [];
	var options = [ { label: 'Select a map', value: 0 } ].concat(
		maps.map( function ( map ) {
			return {
				label: map.name || ( 'Map #' + map.id ),
				value: map.id
			};
		} )
	);

	registerBlockType( 'modal-maps/map', {
		apiVersion: 2,
		title: 'Modal Maps',
		description: 'Render a Modal Maps instance.',
		icon: 'location-alt',
		category: 'widgets',
		attributes: {
			mapId: {
				type: 'number',
				default: 0
			}
		},
		edit: function ( props ) {
			var mapId = Number( props.attributes.mapId || 0 );
			var selected = maps.find( function ( map ) {
				return Number( map.id ) === mapId;
			} );

			return createElement(
				'div',
				{ className: 'modal-maps-block-editor' },
				InspectorControls ? createElement(
					InspectorControls,
					null,
					createElement(
						PanelBody,
						{ title: 'Modal Maps Settings', initialOpen: true },
						createElement( SelectControl, {
							label: 'Map',
							value: mapId,
							options: options,
							onChange: function ( value ) {
								props.setAttributes( { mapId: parseInt( value, 10 ) || 0 } );
							}
						} )
					)
				) : null,
				createElement(
					'p',
					null,
					mapId > 0
						? 'Selected map: ' + ( selected ? selected.name : ( 'Map #' + mapId ) )
						: 'Select a map in block settings.'
				),
				createElement(
					'code',
					null,
					mapId > 0 ? '[modal_maps id="' + mapId + '"]' : '[modal_maps id=""]'
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp, window.ModalMapsBlockData || {} );

