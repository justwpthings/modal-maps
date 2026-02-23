( function ( window, document ) {
	'use strict';

	var appConfig = window.ModalMapsFrontend || {};
	var fallbackConfig = appConfig.assetFallback && typeof appConfig.assetFallback === 'object' ? appConfig.assetFallback : {};
	var leafletScriptCandidates = Array.isArray( fallbackConfig.leafletScript ) ? fallbackConfig.leafletScript : [];
	var leafletStyleCandidates = Array.isArray( fallbackConfig.leafletStyle ) ? fallbackConfig.leafletStyle : [];
	var clusterScriptCandidates = Array.isArray( fallbackConfig.clusterScript ) ? fallbackConfig.clusterScript : [];
	var clusterStyleCandidates = Array.isArray( fallbackConfig.clusterStyle ) ? fallbackConfig.clusterStyle : [];
	var clusterDefaultStyleCandidates = Array.isArray( fallbackConfig.clusterDefaultStyle ) ? fallbackConfig.clusterDefaultStyle : [];

	var runtimeConfig = null;
	var leafletReadyPromise = null;
	var clusterReadyPromise = null;
	var modal = null;

	function getRuntimeConfig() {
		if ( runtimeConfig ) {
			return runtimeConfig;
		}

		var domConfig = {
			maps: [],
			ajaxUrl: ''
		};

		Array.prototype.forEach.call( document.querySelectorAll( '.modal-maps-wrapper' ), function ( wrapper ) {
			if ( !domConfig.ajaxUrl ) {
				domConfig.ajaxUrl = String( wrapper.getAttribute( 'data-mm-ajax-url' ) || '' ).trim();
			}
			Array.prototype.forEach.call( wrapper.querySelectorAll( 'script.mm-map-config' ), function ( scriptNode ) {
				var raw = scriptNode.textContent || scriptNode.innerText || '';
				if ( !raw ) {
					return;
				}

				try {
					var parsed = JSON.parse( raw );
					if ( parsed && typeof parsed === 'object' && parsed.containerId ) {
						domConfig.maps.push( parsed );
					}
				} catch ( error ) {
					// Ignore malformed map config blocks.
				}
			} );
		} );

		var mergedMapIndex = {};
		var globalMaps = Array.isArray( appConfig.maps ) ? appConfig.maps : [];
		globalMaps.concat( domConfig.maps ).forEach( function ( mapConfig ) {
			if ( !mapConfig || typeof mapConfig !== 'object' || !mapConfig.containerId ) {
				return;
			}

			var containerKey = String( mapConfig.containerId );
			mergedMapIndex[ containerKey ] = Object.assign( {}, mergedMapIndex[ containerKey ] || {}, mapConfig );
		} );

		runtimeConfig = {
			maps: Object.keys( mergedMapIndex ).map( function ( key ) {
				return mergedMapIndex[ key ];
			} ),
			ajaxUrl: String( appConfig.ajaxUrl || domConfig.ajaxUrl || '' ),
			i18n: appConfig.i18n && typeof appConfig.i18n === 'object' ? appConfig.i18n : {}
		};

		return runtimeConfig;
	}

	function createModal() {
		var backdrop = document.createElement( 'div' );
		var i18n = getRuntimeConfig().i18n || {};
		backdrop.className = 'mm-modal-backdrop';
		backdrop.innerHTML =
			'<div class="mm-modal" role="dialog" aria-modal="true">' +
			'<button type="button" class="mm-modal-close" aria-label="' + escapeHtml( i18n.close ? i18n.close : 'Close' ) + '">\u00d7</button>' +
			'<div class="mm-modal-content"></div>' +
			'</div>';

		backdrop.addEventListener( 'click', function ( event ) {
			if ( event.target === backdrop || event.target.classList.contains( 'mm-modal-close' ) ) {
				hideModal();
			}
		} );

		document.body.appendChild( backdrop );

		function showModal( html ) {
			var content = backdrop.querySelector( '.mm-modal-content' );
			if ( content ) {
				content.innerHTML = html;
				content.scrollTop = 0;
			}
			backdrop.classList.add( 'is-open' );
			document.body.classList.add( 'mm-modal-open' );
		}

		function hideModal() {
			backdrop.classList.remove( 'is-open' );
			document.body.classList.remove( 'mm-modal-open' );
		}

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && backdrop.classList.contains( 'is-open' ) ) {
				hideModal();
			}
		} );

		return {
			show: showModal,
			hide: hideModal
		};
	}

	function encodeFormBody( payload ) {
		var parts = [];

		function encode( key, value ) {
			if ( value === null || typeof value === 'undefined' ) {
				return;
			}

			if ( Array.isArray( value ) ) {
				value.forEach( function ( item ) {
					encode( key + '[]', item );
				} );
				return;
			}

			if ( typeof value === 'object' ) {
				Object.keys( value ).forEach( function ( childKey ) {
					encode( key + '[' + childKey + ']', value[ childKey ] );
				} );
				return;
			}

			parts.push( encodeURIComponent( key ) + '=' + encodeURIComponent( String( value ) ) );
		}

		Object.keys( payload ).forEach( function ( key ) {
			encode( key, payload[ key ] );
		} );

		return parts.join( '&' );
	}

	function debounce( callback, wait ) {
		var timeout = null;
		return function () {
			var args = arguments;
			clearTimeout( timeout );
			timeout = setTimeout( function () {
				callback.apply( null, args );
			}, wait );
		};
	}

	function escapeHtml( value ) {
		return String( value || '' )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	function loadStyle( href ) {
		return new window.Promise( function ( resolve, reject ) {
			var link = document.createElement( 'link' );
			link.rel = 'stylesheet';
			link.href = href;
			link.onload = function () { resolve(); };
			link.onerror = function () { reject( new Error( 'Failed to load stylesheet: ' + href ) ); };
			document.head.appendChild( link );
		} );
	}

	function loadScript( src ) {
		return new window.Promise( function ( resolve, reject ) {
			var script = document.createElement( 'script' );
			script.src = src;
			script.async = true;
			script.onload = function () { resolve(); };
			script.onerror = function () { reject( new Error( 'Failed to load script: ' + src ) ); };
			document.head.appendChild( script );
		} );
	}

	function loadFirstAvailable( candidates, loader ) {
		var index = 0;

		function tryNext() {
			if ( index >= candidates.length ) {
				return window.Promise.reject( new Error( 'No asset candidate succeeded.' ) );
			}

			var candidate = candidates[ index ];
			index += 1;
			return loader( candidate ).catch( function () {
				return tryNext();
			} );
		}

		return tryNext();
	}

	function shouldUseCluster() {
		return getRuntimeConfig().maps.some( function ( mapConfig ) {
			return Number( mapConfig && mapConfig.clustering ) === 1;
		} );
	}

	function ensureLeafletReady() {
		if ( leafletReadyPromise ) {
			return leafletReadyPromise;
		}

		leafletReadyPromise = window.Promise.resolve()
			.then( function () {
				return loadFirstAvailable( leafletStyleCandidates, loadStyle ).catch( function () {
					return null;
				} );
			} )
			.then( function () {
				if ( window.L && typeof window.L.map === 'function' ) {
					return null;
				}
				return loadFirstAvailable( leafletScriptCandidates, loadScript );
			} )
			.then( function () {
				if ( !window.L || typeof window.L.map !== 'function' ) {
					throw new Error( 'Leaflet unavailable.' );
				}
			} );

		return leafletReadyPromise;
	}

	function ensureClusterReady() {
		if ( !shouldUseCluster() ) {
			return window.Promise.resolve();
		}

		if ( clusterReadyPromise ) {
			return clusterReadyPromise;
		}

		clusterReadyPromise = window.Promise.all( [
			loadFirstAvailable( clusterStyleCandidates, loadStyle ).catch( function () { return null; } ),
			loadFirstAvailable( clusterDefaultStyleCandidates, loadStyle ).catch( function () { return null; } )
		] ).then( function () {
			if ( window.L && typeof window.L.markerClusterGroup === 'function' ) {
				return null;
			}
			return loadFirstAvailable( clusterScriptCandidates, loadScript ).catch( function () {
				return null;
			} );
		} );

		return clusterReadyPromise;
	}

	function renderFilters( container, fields, state, onChange ) {
		if ( ! container ) {
			return;
		}

		container.innerHTML = '';
		container.classList.add( 'mm-filters' );

		var search = document.createElement( 'input' );
		search.type = 'search';
		search.className = 'mm-filter-search';
		search.placeholder = getRuntimeConfig().i18n && getRuntimeConfig().i18n.searchPlaceholder ? getRuntimeConfig().i18n.searchPlaceholder : 'Search listings';
		search.addEventListener( 'input', debounce( function () {
			state.__search = search.value.trim();
			onChange();
		}, 200 ) );
		container.appendChild( search );

		if ( ! Array.isArray( fields ) || ! fields.length ) {
			return;
		}

		fields.forEach( function ( field ) {
			var group = document.createElement( 'div' );
			group.className = 'mm-filter-group';

			var label = document.createElement( 'label' );
			label.className = 'mm-filter-label';
			label.textContent = field.label || field.field_key || 'Filter';
			group.appendChild( label );

			var fieldId = String( field.id || '' );
			var type = String( field.type || 'text' ).toLowerCase();
			var options = Array.isArray( field.options ) ? field.options : [];

			if ( type === 'checkbox' ) {
				options.forEach( function ( option ) {
					var wrap = document.createElement( 'label' );
					wrap.className = 'mm-filter-checkbox';
					var input = document.createElement( 'input' );
					input.type = 'checkbox';
					input.value = option.value;

					input.addEventListener( 'change', function () {
						var selected = [];
						group.querySelectorAll( 'input[type="checkbox"]' ).forEach( function (checkboxEl) {
							if ( checkboxEl.checked ) {
								selected.push( checkboxEl.value );
							}
						} );
						if ( selected.length ) {
							state[ fieldId ] = selected;
						} else {
							delete state[ fieldId ];
						}
						onChange();
					} );

					var text = document.createElement( 'span' );
					text.textContent = option.label || option.value;

					wrap.appendChild( input );
					wrap.appendChild( text );
					group.appendChild( wrap );
				} );
			} else if ( type === 'number' ) {
				var min = document.createElement( 'input' );
				min.type = 'number';
				min.placeholder = 'Min';
				min.className = 'mm-filter-input mm-filter-number';

				var max = document.createElement( 'input' );
				max.type = 'number';
				max.placeholder = 'Max';
				max.className = 'mm-filter-input mm-filter-number';

				var updateRange = debounce( function () {
					var minValue = min.value.trim();
					var maxValue = max.value.trim();
					if ( minValue !== '' && maxValue !== '' ) {
						state[ fieldId ] = {
							min: parseFloat( minValue ),
							max: parseFloat( maxValue )
						};
					} else {
						delete state[ fieldId ];
					}
					onChange();
				}, 200 );

				min.addEventListener( 'input', updateRange );
				max.addEventListener( 'input', updateRange );
				group.appendChild( min );
				group.appendChild( max );
			} else if ( type === 'select' || type === 'radio' ) {
				var select = document.createElement( 'select' );
				select.className = 'mm-filter-input';
				select.innerHTML = '<option value="">Any</option>';
				options.forEach( function ( option ) {
					var node = document.createElement( 'option' );
					node.value = option.value;
					node.textContent = option.label || option.value;
					select.appendChild( node );
				} );
				select.addEventListener( 'change', function () {
					var selected = select.value.trim();
					if ( selected ) {
						state[ fieldId ] = [ selected ];
					} else {
						delete state[ fieldId ];
					}
					onChange();
				} );
				group.appendChild( select );
			} else {
				var inputText = document.createElement( 'input' );
				inputText.type = 'text';
				inputText.className = 'mm-filter-input';
				inputText.placeholder = 'Contains...';
				inputText.addEventListener( 'input', debounce( function () {
					var value = inputText.value.trim();
					if ( value ) {
						state[ fieldId ] = [ value ];
					} else {
						delete state[ fieldId ];
					}
					onChange();
				}, 200 ) );
				group.appendChild( inputText );
			}

			container.appendChild( group );
		} );
	}

	function fetchMapData( payload ) {
		var ajaxUrl = String( getRuntimeConfig().ajaxUrl || '' );
		if ( !ajaxUrl ) {
			return window.Promise.resolve( [] );
		}

		return fetch( ajaxUrl, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			body: encodeFormBody( payload )
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( data ) {
			if ( data && data.success && Array.isArray( data.data ) ) {
				return data.data;
			}
			return [];
		} ).catch( function () {
			return [];
		} );
	}

	function mountMap( mapConfig ) {
		var container = document.getElementById( mapConfig.containerId );
		if ( ! container || ! window.L ) {
			return;
		}

		var map = window.L.map( container ).setView(
			[ mapConfig.centerLat || 37.0902, mapConfig.centerLng || -95.7129 ],
			mapConfig.zoom || 10
		);

		window.L.tileLayer( 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			attribution: '&copy; OpenStreetMap contributors'
		} ).addTo( map );

		var markerLayer;
		if ( Number( mapConfig.clustering ) === 1 && window.L.markerClusterGroup ) {
			markerLayer = window.L.markerClusterGroup();
		} else {
			markerLayer = window.L.layerGroup();
		}
		map.addLayer( markerLayer );

		var activeFilters = {};
		var filterPanel = document.querySelector( '[data-mm-filters-for="' + mapConfig.containerId + '"]' );
		var hasAutoFitted = false;

		function collectRequestFilters() {
			var requestFilters = {};
			Object.keys( activeFilters ).forEach( function ( key ) {
				if ( key === '__search' ) {
					return;
				}
				requestFilters[ key ] = activeFilters[ key ];
			} );
			return requestFilters;
		}

		function buildPayload( requestFilters, bounds ) {
			return {
				action: 'mm_get_map_data',
				nonce: String( mapConfig.nonce || '' ),
				map_id: mapConfig.mapId,
				limit: 500,
				bounds: {
					northEast: {
						lat: bounds.getNorthEast().lat,
						lng: bounds.getNorthEast().lng
					},
					southWest: {
						lat: bounds.getSouthWest().lat,
						lng: bounds.getSouthWest().lng
					}
				},
				filters: requestFilters,
				search: activeFilters.__search || ''
			};
		}

		function renderMarkers( markers ) {
			markerLayer.clearLayers();

			if ( !Array.isArray( markers ) || !markers.length ) {
				container.dataset.empty = '1';
				return;
			}

			container.dataset.empty = '0';

				var latLngs = [];
				markers.forEach( function ( item ) {
					var lat = Number( item.lat );
					var lng = Number( item.lng );
					if ( !Number.isFinite( lat ) || !Number.isFinite( lng ) ) {
						return;
					}

					latLngs.push( [ lat, lng ] );
					var marker = window.L.marker( [ lat, lng ] );
					var title = String( item.title || '' ).trim();
					if ( title ) {
						marker.bindTooltip( title, {
							direction: 'top',
							offset: [ 0, -12 ],
							opacity: 0.96,
							className: 'mm-marker-tooltip'
						} );
					}
					marker.on( 'click', function () {
						var popup = item.popup_html || '<h3>' + escapeHtml( item.title ) + '</h3>';
						modal.show( popup );
					} );
					markerLayer.addLayer( marker );
				} );

			if ( !hasAutoFitted && latLngs.length > 1 ) {
				hasAutoFitted = true;
				map.fitBounds( window.L.latLngBounds( latLngs ), { padding: [ 24, 24 ], maxZoom: 14 } );
			} else if ( !hasAutoFitted && latLngs.length === 1 ) {
				hasAutoFitted = true;
				map.setView( latLngs[0], Math.max( map.getZoom(), 14 ) );
			}
		}

		function loadMarkers( useGlobalFallback ) {
			var bounds = map.getBounds();
			var requestFilters = collectRequestFilters();
			var payload = buildPayload( requestFilters, bounds );

			fetchMapData( payload ).then( function ( markers ) {
				if ( Array.isArray( markers ) && markers.length ) {
					renderMarkers( markers );
					return;
				}

				if ( !useGlobalFallback ) {
					renderMarkers( [] );
					return;
				}

				var worldBounds = {
					getNorthEast: function () {
						return { lat: 85, lng: 180 };
					},
					getSouthWest: function () {
						return { lat: -85, lng: -180 };
					}
				};
				var fallbackPayload = buildPayload( requestFilters, worldBounds );
				fetchMapData( fallbackPayload ).then( function ( fallbackMarkers ) {
					renderMarkers( fallbackMarkers || [] );
				} );
			} );
		}

		renderFilters( filterPanel, mapConfig.filters, activeFilters, function () {
			loadMarkers( false );
		} );
		map.on( 'moveend', debounce( function () {
			loadMarkers( false );
		}, 150 ) );
		loadMarkers( true );
	}

	function setMapLoadError( mapConfig ) {
		var container = document.getElementById( mapConfig.containerId );
		if ( !container ) {
			return;
		}

		container.dataset.error = '1';
		container.innerHTML = '<div class="mm-map-error">Could not load map assets. Ensure Leaflet files are bundled or enable external asset fallback.</div>';
	}

	function boot() {
		var config = getRuntimeConfig();
		if ( !Array.isArray( config.maps ) || !config.maps.length ) {
			Array.prototype.forEach.call( document.querySelectorAll( '.modal-maps-container' ), function ( container ) {
				container.dataset.error = '1';
				container.innerHTML = '<div class="mm-map-error">Map config not found. Refresh cache and ensure latest plugin assets are loaded.</div>';
			} );
			return;
		}

		modal = createModal();

		ensureLeafletReady()
			.then( function () {
				return ensureClusterReady();
			} )
			.then( function () {
				config.maps.forEach( mountMap );
			} )
			.catch( function ( error ) {
				config.maps.forEach( setMapLoadError );
				if ( window.console && typeof window.console.error === 'function' ) {
					window.console.error( '[Modal Maps] Frontend map initialization failed.', error );
				}
			} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )( window, document );
