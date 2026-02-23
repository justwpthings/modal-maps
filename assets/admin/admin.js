( function ( window, document ) {
	'use strict';

	var wpElement = window.wp && window.wp.element;
	if ( ! wpElement ) {
		return;
	}

	var h = wpElement.createElement;
	var Fragment = wpElement.Fragment;
	var useEffect = wpElement.useEffect;
	var useMemo = wpElement.useMemo;
	var useRef = wpElement.useRef;
	var useState = wpElement.useState;

	var config = window.ModalMapsAdmin || {};
	var FALLBACK_DASHICON_SLUGS = [
		'admin-site', 'admin-home', 'admin-multisite', 'admin-page', 'admin-post', 'admin-links', 'admin-media',
		'admin-comments', 'admin-appearance', 'admin-plugins', 'admin-users', 'admin-tools', 'admin-settings',
		'admin-network', 'admin-generic', 'dashboard', 'menu', 'menu-alt', 'menu-alt2', 'menu-alt3',
		'format-image', 'format-gallery', 'format-audio', 'format-video', 'format-status', 'format-chat',
		'format-aside', 'format-links', 'format-quote', 'welcome-view-site', 'welcome-widgets-menus',
		'welcome-add-page', 'welcome-comments', 'welcome-write-blog', 'welcome-learn-more',
		'visibility', 'hidden', 'search', 'share', 'share-alt', 'share-alt2',
		'category', 'tag', 'archive', 'book', 'book-alt', 'download', 'upload',
		'location', 'location-alt', 'marker', 'star-filled', 'star-half', 'star-empty', 'flag', 'heart',
		'calendar', 'calendar-alt', 'clock', 'backup', 'chart-pie', 'chart-bar', 'chart-line', 'chart-area',
		'analytics', 'performance', 'filter', 'database', 'networking',
		'email', 'email-alt', 'email-alt2', 'phone', 'admin-site-alt', 'businessman', 'businessperson',
		'businesswoman', 'groups', 'id', 'id-alt', 'awards', 'yes', 'yes-alt', 'no', 'no-alt', 'warning',
		'plus', 'plus-alt', 'minus', 'dismiss', 'dismiss-alt', 'editor-help', 'info', 'lightbulb',
		'camera', 'images-alt', 'images-alt2', 'video-alt', 'video-alt2', 'video-alt3', 'microphone',
		'cart', 'products', 'money', 'money-alt', 'store', 'car', 'airplane', 'building', 'palmtree',
		'tickets', 'tickets-alt', 'food', 'pets', 'smiley', 'universal-access-alt',
		'editor-bold', 'editor-italic', 'editor-ul', 'editor-ol', 'editor-quote', 'editor-code',
		'editor-textcolor', 'editor-paste-word', 'editor-removeformatting', 'editor-underline',
		'editor-alignleft', 'editor-aligncenter', 'editor-alignright', 'editor-insertmore', 'editor-kitchensink',
		'align-left', 'align-right', 'align-center', 'align-none', 'align-wide', 'align-full-width',
		'arrow-left', 'arrow-right', 'arrow-up', 'arrow-down', 'arrow-left-alt', 'arrow-right-alt',
		'arrow-up-alt', 'arrow-down-alt', 'arrow-left-alt2', 'arrow-right-alt2', 'arrow-up-alt2', 'arrow-down-alt2',
		'controls-play', 'controls-pause', 'controls-forward', 'controls-skipforward', 'controls-back', 'controls-skipback',
		'desktop', 'tablet', 'smartphone', 'laptop', 'phone', 'printer',
		'wordpress', 'wordpress-alt', 'buddicons-buddypress-logo', 'buddicons-replies'
	];
	var DASHICON_OPTIONS_CACHE = null;
	var PRESET_FIELD_TEMPLATES = [
		{ key: 'tagline', label: 'Tagline', type: 'text', icon: 'editor-quote', is_searchable: true },
		{ key: 'pricing', label: 'Pricing', type: 'text', icon: 'money-alt' },
		{ key: 'view_count', label: 'View Count', type: 'number', icon: 'visibility' },
		{ key: 'address', label: 'Address', type: 'text', icon: 'location' },
		{ key: 'phone', label: 'Phone', type: 'text', icon: 'phone' },
		{ key: 'website', label: 'Website', type: 'url', icon: 'admin-site' },
		{ key: 'fax', label: 'Fax', type: 'text', icon: 'print' },
		{ key: 'video', label: 'Video', type: 'url', icon: 'video-alt3' },
		{ key: 'zip_code', label: 'Zip Code', type: 'text', icon: 'location-alt' },
		{ key: 'badges', label: 'Badges', type: 'text', icon: 'awards' },
		{ key: 'email', label: 'Email', type: 'text', icon: 'email' },
		{ key: 'social_media_link', label: 'Social Media Link', type: 'url', icon: 'share' }
	];
	var CUSTOM_FIELD_TEMPLATES = [
		{ key: 'text', label: 'Text', type: 'text', icon: 'editor-textcolor' },
		{ key: 'text_area', label: 'Text Area', type: 'textarea', icon: 'media-text' },
		{ key: 'number', label: 'Number', type: 'number', icon: 'editor-ol' },
		{ key: 'url', label: 'URL', type: 'url', icon: 'admin-links' },
		{ key: 'date', label: 'Date', type: 'date', icon: 'calendar-alt' },
		{ key: 'time', label: 'Time', type: 'time', icon: 'clock' },
		{ key: 'select', label: 'Select', type: 'select', icon: 'arrow-down-alt2' },
		{ key: 'radio', label: 'Radio', type: 'radio', icon: 'marker' },
		{ key: 'checkbox', label: 'Checkbox', type: 'checkbox', icon: 'yes-alt' },
		{ key: 'images', label: 'Images', type: 'image', icon: 'format-image' }
	];

	function normalizeAjaxUrl( url ) {
		var raw = String( url || '' ).trim();
		if ( !raw ) {
			return '';
		}

		if ( raw.indexOf( '//' ) === 0 ) {
			raw = window.location.protocol + raw;
		}

		try {
			var parsed = new window.URL( raw, window.location.origin );
			if ( parsed.origin !== window.location.origin ) {
				return parsed.pathname + ( parsed.search || '' );
			}
			return parsed.href;
		} catch ( error ) {
			return raw;
		}
	}

	function buildDefaultAjaxUrl() {
		var path = String( window.location.pathname || '' );
		var marker = '/wp-admin/';
		var index = path.indexOf( marker );
		if ( index !== -1 ) {
			return path.slice( 0, index + marker.length ) + 'admin-ajax.php';
		}
		return '/wp-admin/admin-ajax.php';
	}

	function getAjaxCandidateUrls() {
		var candidates = [
			config.ajaxUrl,
			window.ajaxurl,
			buildDefaultAjaxUrl(),
			'/wp-admin/admin-ajax.php'
		];
		var seen = {};
		var urls = [];

		candidates.forEach( function ( entry ) {
			var normalized = normalizeAjaxUrl( entry );
			if ( normalized && !seen[ normalized ] ) {
				seen[ normalized ] = true;
				urls.push( normalized );
			}
		} );

		return urls.length ? urls : [ '/wp-admin/admin-ajax.php' ];
	}

	function fetchJsonWithFallback( makeRequest ) {
		var urls = getAjaxCandidateUrls();
		var index = 0;

		function run( lastError ) {
			if ( index >= urls.length ) {
				throw new Error( ( lastError && lastError.message ) || 'Network request failed. Please reload and try again.' );
			}

			var ajaxUrl = urls[ index ];
			index += 1;

			return window.fetch( ajaxUrl, makeRequest( ajaxUrl ) )
				.then( function ( response ) {
					return response.json();
				} )
				.catch( function ( error ) {
					return run( error );
				} );
		}

		return run();
	}

	function postForm( payload ) {
		var form = new URLSearchParams();
		Object.keys( payload ).forEach( function ( key ) {
			var value = payload[ key ];
			if ( typeof value === 'undefined' || value === null ) {
				return;
			}
			form.append( key, typeof value === 'string' ? value : JSON.stringify( value ) );
		} );

		var body = form.toString();
		return fetchJsonWithFallback( function () {
			return {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
				},
				body: body
			};
		} );
	}

	function adminRequest( route, data ) {
		return postForm( {
			action: 'mm_admin_request',
			nonce: config.nonce,
			route: route,
			data: data || {}
		} ).then( function ( response ) {
			if ( ! response || ! response.success ) {
				throw new Error( ( response && response.data && response.data.message ) || 'Request failed' );
			}
			return response.data;
		} );
	}

	function adminUploadRequest( route, data, files ) {
		return fetchJsonWithFallback( function () {
			var form = new window.FormData();
			form.append( 'action', 'mm_admin_request' );
			form.append( 'nonce', config.nonce || '' );
			form.append( 'route', route );
			form.append( 'data', JSON.stringify( data || {} ) );

			if ( files && typeof files === 'object' ) {
				Object.keys( files ).forEach( function ( key ) {
					if ( files[ key ] ) {
						form.append( key, files[ key ] );
					}
				} );
			}

			return {
				method: 'POST',
				credentials: 'same-origin',
				body: form
			};
		} ).then( function ( response ) {
			if ( ! response || ! response.success ) {
				throw new Error( ( response && response.data && response.data.message ) || 'Upload failed' );
			}
			return response.data;
		} );
	}

	function toInt( value, fallback ) {
		var next = parseInt( value, 10 );
		return Number.isFinite( next ) ? next : fallback;
	}

	function normalizeDashiconSlug( value ) {
		var raw = String( value || '' ).trim().toLowerCase();
		if ( !raw ) {
			return '';
		}

		raw = raw.replace( /^dashicons\s+/, '' );
		raw = raw.replace( /^dashicons-/, '' );
		raw = raw.replace( /[^a-z0-9_-]/g, '' );

		return raw;
	}

	function dashiconClassFromValue( value ) {
		var raw = String( value || '' ).trim();
		if ( !raw ) {
			return '';
		}

		if ( raw.indexOf( 'dashicons ' ) === 0 ) {
			return raw;
		}

		if ( raw.indexOf( 'dashicons-' ) === 0 ) {
			return 'dashicons ' + raw;
		}

		var slug = normalizeDashiconSlug( raw );
		return slug ? ( 'dashicons dashicons-' + slug ) : '';
	}

	function humanizeDashiconSlug( slug ) {
		return String( slug || '' )
			.replace( /-/g, ' ' )
			.replace( /\b\w/g, function (letter) {
				return letter.toUpperCase();
			} );
	}

	function getDashiconOptions() {
		if ( Array.isArray( DASHICON_OPTIONS_CACHE ) && DASHICON_OPTIONS_CACHE.length ) {
			return DASHICON_OPTIONS_CACHE;
		}

		var slugs = {};
		FALLBACK_DASHICON_SLUGS.forEach( function ( slug ) {
			var clean = normalizeDashiconSlug( slug );
			if ( clean ) {
				slugs[ clean ] = true;
			}
		} );

		Array.prototype.forEach.call( document.styleSheets || [], function ( sheet ) {
			try {
				var href = sheet && sheet.href ? String( sheet.href ) : '';
				if ( href && href.indexOf( 'dashicons' ) === -1 ) {
					return;
				}

				var rules = sheet.cssRules || sheet.rules;
				if ( !rules ) {
					return;
				}

				Array.prototype.forEach.call( rules, function ( rule ) {
					var selectorText = rule && rule.selectorText ? String( rule.selectorText ) : '';
					if ( !selectorText || selectorText.indexOf( '.dashicons-' ) === -1 || selectorText.indexOf( ':before' ) === -1 ) {
						return;
					}

					selectorText.split( ',' ).forEach( function ( selector ) {
						var match = selector.trim().match( /\.dashicons-([a-z0-9-]+):before/i );
						if ( match && match[ 1 ] ) {
							var found = normalizeDashiconSlug( match[ 1 ] );
							if ( found ) {
								slugs[ found ] = true;
							}
						}
					} );
				} );
			} catch ( error ) {
				// Ignore inaccessible stylesheets.
			}
		} );

		DASHICON_OPTIONS_CACHE = Object.keys( slugs )
			.sort()
			.map( function ( slug ) {
				return {
					slug: slug,
					label: humanizeDashiconSlug( slug )
				};
			} );

		return DASHICON_OPTIONS_CACHE;
	}

	function checkboxChecked( value ) {
		return value === true || value === 1 || value === '1';
	}

	function parseCsvLine( line ) {
		var cells = [];
		var current = '';
		var inQuotes = false;
		var i;

		for ( i = 0; i < line.length; i += 1 ) {
			var char = line.charAt( i );
			if ( char === '"' ) {
				if ( inQuotes && line.charAt( i + 1 ) === '"' ) {
					current += '"';
					i += 1;
				} else {
					inQuotes = !inQuotes;
				}
			} else if ( char === ',' && !inQuotes ) {
				cells.push( current );
				current = '';
			} else {
				current += char;
			}
		}

		cells.push( current );
		return cells.map( function ( cell ) {
			return String( cell || '' ).trim();
		} );
	}

	function extractCsvHeaders( file ) {
		return new window.Promise( function ( resolve, reject ) {
			if ( ! file ) {
				reject( new Error( 'CSV file is required.' ) );
				return;
			}

			var reader = new window.FileReader();
			var blob = file.slice ? file.slice( 0, 64 * 1024 ) : file;
			reader.onload = function ( event ) {
				var text = ( event && event.target && event.target.result ) ? String( event.target.result ) : '';
				if ( ! text ) {
					reject( new Error( 'Could not read CSV file.' ) );
					return;
				}

				var lines = text.split( /\r\n|\n|\r/ );
				var firstLine = ( lines[ 0 ] || '' ).trim();
				if ( ! firstLine ) {
					reject( new Error( 'CSV header row is empty.' ) );
					return;
				}

				resolve( parseCsvLine( firstLine ) );
			};
			reader.onerror = function () {
				reject( new Error( 'Could not parse CSV headers.' ) );
			};
			reader.readAsText( blob );
		} );
	}

	function normalizeHeader( value ) {
		return String( value || '' )
			.trim()
			.toLowerCase()
			.replace( /[^a-z0-9]+/g, '_' )
			.replace( /^_+|_+$/g, '' );
	}

	function findBestHeader( headers, aliases ) {
		var normalizedMap = {};
		headers.forEach( function ( column ) {
			normalizedMap[ normalizeHeader( column ) ] = column;
		} );

		for ( var i = 0; i < aliases.length; i += 1 ) {
			var alias = normalizeHeader( aliases[ i ] );
			if ( normalizedMap[ alias ] ) {
				return normalizedMap[ alias ];
			}
		}

		return '';
	}

	function parseOptionLines( text ) {
		if ( ! text ) {
			return [];
		}
		return String( text )
			.split( '\n' )
			.map( function ( line, index ) {
				var trimmed = line.trim();
				if ( ! trimmed ) {
					return null;
				}
				var split = trimmed.split( '|' );
				var label = ( split[ 0 ] || '' ).trim();
				var value = ( split[ 1 ] || label ).trim();
				if ( ! label && ! value ) {
					return null;
				}
				return {
					label: label || value,
					value: value || label,
					sort_order: index
				};
			} )
			.filter( Boolean );
	}

	function serializeOptionsToLines( options ) {
		if ( ! Array.isArray( options ) ) {
			return '';
		}
		return options.map( function ( option ) {
			return ( option.label || '' ) + '|' + ( option.value || '' );
		} ).join( '\n' );
	}

	function downloadFile( result ) {
		if ( ! result || !result.content ) {
			return;
		}

		var blob = new window.Blob( [ result.content ], {
			type: result.mime || 'text/plain;charset=utf-8'
		} );
		var url = window.URL.createObjectURL( blob );
		var a = document.createElement( 'a' );
		a.href = url;
		a.download = result.filename || 'download.txt';
		document.body.appendChild( a );
		a.click();
		document.body.removeChild( a );
		window.URL.revokeObjectURL( url );
	}

	function Notice( props ) {
		var _useStateToast = useState( false );
		var visible = _useStateToast[ 0 ];
		var setVisible = _useStateToast[ 1 ];
		var message = String( props.message || '' );

		useEffect( function () {
			var timeout = 0;
			if ( !message ) {
				setVisible( false );
				return undefined;
			}

			setVisible( true );
			if ( props.persistent ) {
				return undefined;
			}

			timeout = window.setTimeout( function () {
				setVisible( false );
				if ( typeof props.onDismiss === 'function' ) {
					props.onDismiss();
				}
			}, toInt( props.duration, 0 ) || 3200 );

			return function () {
				window.clearTimeout( timeout );
			};
		}, [ message, props.persistent, props.duration ] );

		if ( !message || !visible ) {
			return null;
		}

		return h(
			'div',
			{
				className: 'mm-toast mm-toast-' + ( props.type || 'info' ),
				role: 'status',
				'aria-live': 'polite'
			},
			h( 'div', { className: 'mm-toast-body' }, message ),
			h(
				'button',
				{
					type: 'button',
					className: 'mm-toast-close',
					'aria-label': 'Dismiss notification',
					onClick: function () {
						setVisible( false );
						if ( typeof props.onDismiss === 'function' ) {
							props.onDismiss();
						}
					}
				},
				'\u00d7'
			)
		);
	}

	function SectionHeading( props ) {
		return h(
			'div',
			{ className: 'mm-heading-row' },
			h( 'h2', null, props.title ),
			props.actions || null
		);
	}

	function ListingTypesScreen( props ) {
		var listingTypes = props.listingTypes || [];
		var refresh = props.refresh;
		var nameInputRef = useRef( null );
		var iconPickerRef = useRef( null );
		var iconTriggerRef = useRef( null );
		var iconPopoverRef = useRef( null );

		var initialForm = { id: 0, name: '', slug: '', icon: '' };
		var _useState = useState( initialForm );
		var form = _useState[ 0 ];
		var setForm = _useState[ 1 ];
		var _useState2 = useState( '' );
		var message = _useState2[ 0 ];
		var setMessage = _useState2[ 1 ];
		var _useState3 = useState( 'info' );
		var messageType = _useState3[ 0 ];
		var setMessageType = _useState3[ 1 ];
		var _useState4 = useState( false );
		var iconPickerOpen = _useState4[ 0 ];
		var setIconPickerOpen = _useState4[ 1 ];
		var _useState5 = useState( '' );
		var iconSearch = _useState5[ 0 ];
		var setIconSearch = _useState5[ 1 ];
		var _useState6 = useState( null );
		var iconPopoverStyle = _useState6[ 0 ];
		var setIconPopoverStyle = _useState6[ 1 ];

		var iconOptions = useMemo( function () {
			return getDashiconOptions();
		}, [] );

		var selectedIconSlug = normalizeDashiconSlug( form.icon );
		var selectedIconOption = iconOptions.find( function ( option ) {
			return option.slug === selectedIconSlug;
		} ) || ( selectedIconSlug ? { slug: selectedIconSlug, label: humanizeDashiconSlug( selectedIconSlug ) } : { slug: '', label: 'No icon' } );
		var filteredIconOptions = iconOptions.filter( function ( option ) {
			if ( !option.slug ) {
				return false;
			}
			if ( !iconSearch ) {
				return true;
			}
			var query = String( iconSearch || '' ).toLowerCase();
			return option.label.toLowerCase().indexOf( query ) !== -1 || option.slug.toLowerCase().indexOf( query ) !== -1;
		} );

		function updateIconPopoverPosition() {
			if ( !iconTriggerRef.current ) {
				return;
			}

			var rect = iconTriggerRef.current.getBoundingClientRect();
			var viewportPadding = 12;
			var gap = 8;
			var availableWidth = Math.max( 300, window.innerWidth - ( viewportPadding * 2 ) );
			var width = Math.min( Math.max( rect.width, 420 ), availableWidth );
			var left = rect.left;
			var heightGuess = iconPopoverRef.current ? ( iconPopoverRef.current.offsetHeight || 360 ) : 360;
			var maxAvailableHeight = Math.max( 220, window.innerHeight - ( viewportPadding * 2 ) );
			var boundedHeight = Math.min( heightGuess, maxAvailableHeight );

			if ( left + width > window.innerWidth - viewportPadding ) {
				left = window.innerWidth - viewportPadding - width;
			}
			if ( left < viewportPadding ) {
				left = viewportPadding;
			}

			var spaceBelow = window.innerHeight - rect.bottom - viewportPadding;
			var spaceAbove = rect.top - viewportPadding;
			var openUpward = spaceBelow < Math.min( 280, boundedHeight ) && spaceAbove > spaceBelow;
			var maxHeight = Math.max( 220, ( openUpward ? spaceAbove : spaceBelow ) - gap );
			var top = openUpward
				? rect.top - boundedHeight - gap
				: rect.bottom + gap;

			if ( top < viewportPadding ) {
				top = viewportPadding;
			}
			if ( top + boundedHeight > window.innerHeight - viewportPadding ) {
				top = window.innerHeight - viewportPadding - boundedHeight;
			}

			setIconPopoverStyle( {
				position: 'fixed',
				top: Math.round( top ) + 'px',
				left: Math.round( left ) + 'px',
				width: Math.round( width ) + 'px',
				maxHeight: Math.round( maxHeight ) + 'px',
				zIndex: 99999
			} );
		}

		useEffect( function () {
			if ( !iconPickerOpen ) {
				setIconPopoverStyle( null );
				return;
			}

			var frame = window.requestAnimationFrame( function () {
				updateIconPopoverPosition();
			} );

			function handlePointerDown( event ) {
				if ( iconPickerRef.current && !iconPickerRef.current.contains( event.target ) ) {
					setIconPickerOpen( false );
				}
			}

			function handleViewportChange() {
				updateIconPopoverPosition();
			}

			function handleEscape( event ) {
				if ( event.key === 'Escape' ) {
					setIconPickerOpen( false );
				}
			}

			document.addEventListener( 'mousedown', handlePointerDown );
			document.addEventListener( 'keydown', handleEscape );
			window.addEventListener( 'resize', handleViewportChange );
			window.addEventListener( 'scroll', handleViewportChange, true );

			return function () {
				window.cancelAnimationFrame( frame );
				document.removeEventListener( 'mousedown', handlePointerDown );
				document.removeEventListener( 'keydown', handleEscape );
				window.removeEventListener( 'resize', handleViewportChange );
				window.removeEventListener( 'scroll', handleViewportChange, true );
			};
		}, [ iconPickerOpen, filteredIconOptions.length ] );

		function updateField( key, value ) {
			setForm( function ( prev ) {
				var next = Object.assign( {}, prev );
				next[ key ] = value;
				return next;
			} );
		}

		function save() {
			var payload = Object.assign( {}, form, {
				icon: normalizeDashiconSlug( form.icon )
			} );

			adminRequest( 'save_listing_type', payload ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Listing type saved.' );
				setForm( initialForm );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function edit( row ) {
			var normalizedIcon = normalizeDashiconSlug( row.icon || '' );
			setForm( {
				id: toInt( row.id, 0 ),
				name: row.name || '',
				slug: row.slug || '',
				icon: normalizedIcon
			} );
			setIconPickerOpen( false );
			setIconSearch( '' );
			setMessageType( 'info' );
			setMessage( 'Editing listing type #' + String( row.id ) + '.' );
			window.setTimeout( function () {
				if ( nameInputRef.current && typeof nameInputRef.current.focus === 'function' ) {
					nameInputRef.current.focus();
				}
			}, 0 );
		}

		function remove( row ) {
			if ( ! window.confirm( 'Delete listing type "' + row.name + '"?' ) ) {
				return;
			}
			adminRequest( 'delete_listing_type', { id: toInt( row.id, 0 ) } ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Listing type deleted.' );
				if ( toInt( form.id, 0 ) === toInt( row.id, 0 ) ) {
					setForm( initialForm );
				}
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		return h(
			Fragment,
			null,
			h( SectionHeading, { title: 'Listing Types' } ),
			h( Notice, { message: message, type: messageType, onDismiss: function () { setMessage( '' ); } } ),
			h(
				'div',
				{ className: 'mm-card' },
				h(
					'div',
					{ className: 'mm-form-grid mm-grid-4 mm-listing-type-grid' },
					h( 'input', {
						ref: nameInputRef,
						className: 'regular-text',
						placeholder: 'Name',
						value: form.name,
						onChange: function ( event ) { return updateField( 'name', event.target.value ); }
					} ),
						h( 'input', {
							className: 'regular-text',
							placeholder: 'Slug',
							value: form.slug,
							onChange: function ( event ) { return updateField( 'slug', event.target.value ); }
						} ),
						h(
							'div',
							{
								className: 'mm-icon-picker',
								ref: iconPickerRef
							},
							h(
								'button',
								{
									ref: iconTriggerRef,
									type: 'button',
									className: 'button mm-icon-trigger' + ( iconPickerOpen ? ' is-open' : '' ),
									onClick: function () {
										setIconPickerOpen( !iconPickerOpen );
									}
								},
								h(
									'span',
									{ className: 'mm-icon-trigger-left' },
									selectedIconOption.slug
										? h( 'span', { className: 'dashicons dashicons-' + selectedIconOption.slug } )
										: h( 'span', { className: 'dashicons dashicons-minus' } ),
									h( 'span', { className: 'mm-icon-trigger-label' }, selectedIconOption.label )
								)
							),
							iconPickerOpen ? h(
								'div',
								{
									className: 'mm-icon-popover',
									ref: iconPopoverRef,
									style: iconPopoverStyle || undefined
								},
								h( 'input', {
									type: 'search',
									className: 'regular-text mm-icon-search',
									placeholder: 'Search icons...',
									value: iconSearch,
									onChange: function ( event ) {
										setIconSearch( event.target.value );
									}
								} ),
								h(
									'div',
									{ className: 'mm-icon-grid' },
									h(
										'button',
										{
											type: 'button',
											className: 'mm-icon-option' + ( !selectedIconOption.slug ? ' is-active' : '' ),
											onClick: function () {
												updateField( 'icon', '' );
												setIconPickerOpen( false );
												setIconSearch( '' );
											}
										},
										h( 'span', { className: 'dashicons dashicons-minus' } ),
										h( 'span', { className: 'mm-icon-option-label' }, 'No icon' )
									),
									filteredIconOptions.map( function ( option ) {
										return h(
											'button',
											{
												key: option.slug,
												type: 'button',
												className: 'mm-icon-option' + ( selectedIconSlug === option.slug ? ' is-active' : '' ),
												onClick: function () {
													updateField( 'icon', option.slug );
													setIconPickerOpen( false );
													setIconSearch( '' );
												}
											},
											h( 'span', { className: 'dashicons dashicons-' + option.slug } ),
											h( 'span', { className: 'mm-icon-option-label' }, option.label )
										);
									} )
								)
							) : null
						),
						h(
							'div',
							{ className: 'mm-form-actions' },
								h( 'button', { className: 'button button-primary', type: 'button', onClick: save }, form.id ? 'Save Changes' : 'Create' ),
								h( 'button', {
									className: 'button',
									type: 'button',
									onClick: function () {
										setForm( initialForm );
										setIconPickerOpen( false );
										setIconSearch( '' );
									}
								}, 'Reset' )
						)
						)
					),
			h(
				'table',
				{ className: 'widefat striped mm-table' },
				h(
					'thead',
					null,
					h(
						'tr',
						null,
						h( 'th', null, 'ID' ),
						h( 'th', null, 'Name' ),
						h( 'th', null, 'Slug' ),
						h( 'th', null, 'Icon' ),
						h( 'th', null, 'Actions' )
					)
				),
				h(
					'tbody',
					null,
					listingTypes.length ? listingTypes.map( function (row) {
						return h(
							'tr',
							{ key: row.id },
							h( 'td', null, String( row.id ) ),
							h( 'td', null, row.name ),
							h( 'td', null, row.slug ),
							h(
								'td',
								null,
								( function () {
									var iconClass = dashiconClassFromValue( row.icon );
									return iconClass ? h( 'span', { className: iconClass, title: row.icon || '' } ) : '-';
								} )()
							),
							h(
								'td',
								null,
								h( 'button', { className: 'button button-small', type: 'button', onClick: function () { return edit( row ); } }, 'Edit' ),
								' ',
								h( 'button', { className: 'button button-small button-link-delete', type: 'button', onClick: function () { return remove( row ); } }, 'Delete' )
							)
						);
					} ) : h(
						'tr',
						null,
						h( 'td', { colSpan: 5 }, 'No listing types yet.' )
					)
				)
			)
		);
	}

	function FieldsScreen( props ) {
		var listingTypes = props.listingTypes || [];
		var refresh = props.refresh;
		var fieldTypes = props.fieldTypes || [];

		var _useState4 = useState( listingTypes[ 0 ] ? toInt( listingTypes[ 0 ].id, 0 ) : 0 );
		var activeListingTypeId = _useState4[ 0 ];
		var setActiveListingTypeId = _useState4[ 1 ];
		var _useState5 = useState( { sections: [], fields: [] } );
		var schema = _useState5[ 0 ];
		var setSchema = _useState5[ 1 ];
		var _useState6 = useState( '' );
		var message = _useState6[ 0 ];
		var setMessage = _useState6[ 1 ];
		var _useState7 = useState( 'info' );
		var messageType = _useState7[ 0 ];
		var setMessageType = _useState7[ 1 ];

		var initialSection = { id: 0, name: '', sort_order: 0 };
		var _useState8 = useState( initialSection );
		var sectionForm = _useState8[ 0 ];
		var setSectionForm = _useState8[ 1 ];

		var initialField = {
			id: 0,
			section_id: 0,
			label: '',
			field_key: '',
			type: fieldTypes[ 0 ] || 'text',
			is_filterable: false,
			is_searchable: false,
			sort_order: 0,
			options_text: ''
		};
		var _useState9 = useState( initialField );
		var fieldForm = _useState9[ 0 ];
		var setFieldForm = _useState9[ 1 ];
		var _useState10 = useState( '' );
		var quickAddingKey = _useState10[ 0 ];
		var setQuickAddingKey = _useState10[ 1 ];

		var existingFieldKeys = useMemo( function () {
			var keyMap = {};
			( schema.fields || [] ).forEach( function ( field ) {
				keyMap[ String( field.field_key || '' ).toLowerCase() ] = true;
			} );
			return keyMap;
		}, [ schema.fields ] );

		function loadSchema( listingTypeId ) {
			if ( ! listingTypeId ) {
				setSchema( { sections: [], fields: [] } );
				return;
			}
			adminRequest( 'listing_type_schema', { listing_type_id: listingTypeId } ).then( function (response) {
				setSchema( {
					sections: response.sections || [],
					fields: response.fields || []
				} );
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		useEffect( function () {
			if ( listingTypes.length && !activeListingTypeId ) {
				setActiveListingTypeId( toInt( listingTypes[ 0 ].id, 0 ) );
				return;
			}
			if ( activeListingTypeId ) {
				loadSchema( activeListingTypeId );
			}
		}, [ activeListingTypeId, listingTypes.length ] );

		useEffect( function () {
			if ( schema.sections.length && !toInt( fieldForm.section_id, 0 ) ) {
				setFieldForm( function (prev) {
					return Object.assign( {}, prev, { section_id: toInt( schema.sections[ 0 ].id, 0 ) } );
				} );
			}
		}, [ schema.sections.length ] );

		function saveSection() {
			adminRequest( 'save_section', Object.assign( {}, sectionForm, { listing_type_id: activeListingTypeId } ) ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Section saved.' );
				setSectionForm( initialSection );
				loadSchema( activeListingTypeId );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function editSection( section ) {
			setSectionForm( {
				id: toInt( section.id, 0 ),
				name: section.name || '',
				sort_order: toInt( section.sort_order, 0 )
			} );
		}

		function deleteSection( section ) {
			if ( ! window.confirm( 'Delete section "' + section.name + '"?' ) ) {
				return;
			}
			adminRequest( 'delete_section', { id: toInt( section.id, 0 ) } ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Section deleted.' );
				setSectionForm( initialSection );
				loadSchema( activeListingTypeId );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function saveField() {
			adminRequest(
				'save_field',
				{
					id: fieldForm.id,
					listing_type_id: activeListingTypeId,
					section_id: fieldForm.section_id,
					label: fieldForm.label,
					field_key: fieldForm.field_key,
					type: fieldForm.type,
					is_filterable: fieldForm.is_filterable ? 1 : 0,
					is_searchable: fieldForm.is_searchable ? 1 : 0,
					sort_order: fieldForm.sort_order,
					options: parseOptionLines( fieldForm.options_text )
				}
			).then( function () {
				setMessageType( 'success' );
				setMessage( 'Field saved.' );
				setFieldForm( Object.assign( {}, initialField, {
					section_id: schema.sections[ 0 ] ? toInt( schema.sections[ 0 ].id, 0 ) : 0
				} ) );
				loadSchema( activeListingTypeId );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function editField( field ) {
			setFieldForm( {
				id: toInt( field.id, 0 ),
				section_id: toInt( field.section_id, 0 ),
				label: field.label || '',
				field_key: field.field_key || '',
				type: field.type || 'text',
				is_filterable: checkboxChecked( field.is_filterable ),
				is_searchable: checkboxChecked( field.is_searchable ),
				sort_order: toInt( field.sort_order, 0 ),
				options_text: serializeOptionsToLines( field.options || [] )
			} );
		}

		function deleteField( field ) {
			if ( ! window.confirm( 'Delete field "' + field.label + '"?' ) ) {
				return;
			}
			adminRequest( 'delete_field', { id: toInt( field.id, 0 ) } ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Field deleted.' );
				setFieldForm( initialField );
				loadSchema( activeListingTypeId );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function getActiveSectionId() {
			var sectionId = toInt( fieldForm.section_id, 0 );
			if ( sectionId > 0 ) {
				return sectionId;
			}
			if ( schema.sections.length ) {
				return toInt( schema.sections[ 0 ].id, 0 );
			}
			return 0;
		}

		function applyTemplateToForm( template ) {
			var sectionId = getActiveSectionId();
			setFieldForm( Object.assign( {}, initialField, {
				section_id: sectionId,
				label: template.label,
				field_key: template.key,
				type: template.type,
				is_filterable: false,
				is_searchable: !!template.is_searchable,
				sort_order: ( schema.fields || [] ).length
			} ) );
		}

		function addPresetField( template ) {
			if ( !activeListingTypeId ) {
				return;
			}

			var normalizedKey = String( template.key || '' ).toLowerCase();
			if ( existingFieldKeys[ normalizedKey ] ) {
				setMessageType( 'info' );
				setMessage( 'Preset field already exists: ' + template.label + '.' );
				return;
			}

			var sectionId = getActiveSectionId();
			if ( sectionId <= 0 ) {
				setMessageType( 'error' );
				setMessage( 'Create a section first, then add preset fields.' );
				return;
			}

			setQuickAddingKey( template.key );
			adminRequest( 'save_field', {
				listing_type_id: activeListingTypeId,
				section_id: sectionId,
				label: template.label,
				field_key: template.key,
				type: template.type,
				is_filterable: template.type === 'select' || template.type === 'radio' || template.type === 'checkbox' ? 1 : 0,
				is_searchable: template.is_searchable ? 1 : 0,
				sort_order: ( schema.fields || [] ).length
			} ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Preset field added: ' + template.label + '.' );
				loadSchema( activeListingTypeId );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} ).finally( function () {
				setQuickAddingKey( '' );
			} );
		}

		function beginFieldCreateForSection( sectionId ) {
			var normalizedSectionId = toInt( sectionId, 0 );
			setFieldForm( Object.assign( {}, initialField, {
				section_id: normalizedSectionId > 0 ? normalizedSectionId : getActiveSectionId(),
				type: fieldForm.type || ( fieldTypes[ 0 ] || 'text' ),
				sort_order: ( schema.fields || [] ).length
			} ) );
		}

		var activeListingTypeName = useMemo( function () {
			var current = listingTypes.find( function ( row ) {
				return toInt( row.id, 0 ) === toInt( activeListingTypeId, 0 );
			} );
			return current ? String( current.name || '' ) : '';
		}, [ listingTypes, activeListingTypeId ] );

		var sectionsWithFields = useMemo( function () {
			var fieldMap = {};
			( schema.sections || [] ).forEach( function ( section ) {
				fieldMap[ String( section.id ) ] = [];
			} );

			var unassigned = [];
			( schema.fields || [] ).forEach( function ( field ) {
				var sectionKey = String( field.section_id || '' );
				if ( fieldMap[ sectionKey ] ) {
					fieldMap[ sectionKey ].push( field );
				} else {
					unassigned.push( field );
				}
			} );

			return {
				fieldMap: fieldMap,
				unassigned: unassigned
			};
		}, [ schema ] );

		return h(
			Fragment,
			null,
			h( SectionHeading, { title: 'Fields & Sections' } ),
			h( Notice, { message: message, type: messageType, onDismiss: function () { setMessage( '' ); } } ),
			h(
				'div',
				{ className: 'mm-card' },
				h( 'label', { className: 'mm-label' }, 'Listing Type' ),
				h(
					'select',
					{
						className: 'mm-select',
						value: activeListingTypeId,
						onChange: function ( event ) {
							var nextId = toInt( event.target.value, 0 );
							setActiveListingTypeId( nextId );
						}
					},
					h( 'option', { value: 0 }, 'Select listing type' ),
					listingTypes.map( function ( row ) {
						return h( 'option', { key: row.id, value: row.id }, row.name );
					} )
				)
			),
			activeListingTypeId ? h(
				'div',
				{ className: 'mm-two-col mm-field-builder-layout' },
				h(
					'div',
					{ className: 'mm-card mm-field-palette mm-builder-palette' },
					h(
						'h3',
						{ className: 'mm-palette-title' },
						'Preset Fields ',
						h( 'span', { className: 'mm-palette-note' }, "(You can't add preset field twice)" )
					),
					h(
						'div',
						{ className: 'mm-palette-grid' },
						PRESET_FIELD_TEMPLATES.map( function ( template ) {
							var exists = !!existingFieldKeys[ String( template.key || '' ).toLowerCase() ];
							var loading = quickAddingKey === template.key;
							return h(
								'button',
								{
									key: 'preset-' + template.key,
									type: 'button',
									className: 'mm-palette-item' + ( exists ? ' is-disabled' : '' ),
									disabled: exists || loading,
									onClick: function () {
										addPresetField( template );
									}
								},
								h( 'span', { className: 'dashicons dashicons-' + template.icon } ),
								h( 'span', null, loading ? 'Adding...' : template.label )
							);
						} )
					),
					h( 'h3', { className: 'mm-palette-title mm-palette-custom' }, 'Custom Fields' ),
					h(
						'div',
						{ className: 'mm-palette-grid' },
						CUSTOM_FIELD_TEMPLATES.map( function ( template ) {
							return h(
								'button',
								{
									key: 'custom-' + template.key,
									type: 'button',
									className: 'mm-palette-item is-custom',
									onClick: function () {
										applyTemplateToForm( template );
									}
								},
								h( 'span', { className: 'dashicons dashicons-' + template.icon } ),
								h( 'span', null, template.label )
							);
						} )
					)
				),
				h(
					'div',
					{ className: 'mm-card mm-field-canvas' },
					h(
						'div',
						{ className: 'mm-builder-canvas-header' },
						h(
							'div',
							null,
							h( 'h3', null, activeListingTypeName ? ( activeListingTypeName + ' Builder' ) : 'Fields Builder' ),
							h( 'p', { className: 'description' }, 'Manage sections and fields in a structured, map-first schema.' )
						),
						h(
							'div',
							{ className: 'mm-builder-counters' },
							h( 'span', { className: 'mm-builder-counter' }, String( schema.sections.length ) + ' Sections' ),
							h( 'span', { className: 'mm-builder-counter' }, String( schema.fields.length ) + ' Fields' )
						)
					),
					h(
						'div',
						{ className: 'mm-builder-inline-card' + ( sectionForm.id ? ' is-editing' : '' ) },
						h( 'h4', null, sectionForm.id ? 'Edit Section' : 'Add Section' ),
						h(
							'div',
							{ className: 'mm-form-grid mm-grid-3' },
							h(
								'div',
								{ className: 'mm-field-block mm-col-span-2' },
								h( 'label', { className: 'mm-label' }, 'Section Name' ),
								h( 'input', {
									className: 'regular-text',
									placeholder: 'e.g. Lounge Details',
									value: sectionForm.name,
									onChange: function (event) {
										setSectionForm( Object.assign( {}, sectionForm, { name: event.target.value } ) );
									}
								} )
							),
							h(
								'div',
								{ className: 'mm-field-block' },
								h( 'label', { className: 'mm-label' }, 'Sort Order' ),
								h( 'input', {
									type: 'number',
									className: 'regular-text',
									value: sectionForm.sort_order,
									onChange: function (event) {
										setSectionForm( Object.assign( {}, sectionForm, { sort_order: toInt( event.target.value, 0 ) } ) );
									}
								} )
							)
						),
						h(
							'div',
							{ className: 'mm-form-actions' },
							h( 'button', { className: 'button button-primary', type: 'button', onClick: saveSection }, sectionForm.id ? 'Update Section' : 'Add Section' ),
							h( 'button', { className: 'button', type: 'button', onClick: function () { return setSectionForm( initialSection ); } }, 'Reset' )
						)
					),
					h(
						'div',
						{ className: 'mm-builder-inline-card' + ( fieldForm.id ? ' is-editing' : '' ) },
						h( 'h4', null, fieldForm.id ? 'Edit Field' : 'Add / Configure Field' ),
						h(
							'div',
							{ className: 'mm-form-grid mm-grid-2' },
							h(
								'div',
								{ className: 'mm-field-block' },
								h( 'label', { className: 'mm-label' }, 'Section' ),
								h(
									'select',
									{
										className: 'mm-select',
										value: fieldForm.section_id,
										onChange: function (event) {
											setFieldForm( Object.assign( {}, fieldForm, { section_id: toInt( event.target.value, 0 ) } ) );
										}
									},
									h( 'option', { value: 0 }, 'Select section' ),
									schema.sections.map( function ( section ) {
										return h( 'option', { key: section.id, value: section.id }, section.name );
									} )
								)
							),
							h(
								'div',
								{ className: 'mm-field-block' },
								h( 'label', { className: 'mm-label' }, 'Field Type' ),
								h(
									'select',
									{
										className: 'mm-select',
										value: fieldForm.type,
										onChange: function (event) {
											setFieldForm( Object.assign( {}, fieldForm, { type: event.target.value } ) );
										}
									},
									fieldTypes.map( function ( type ) {
										return h( 'option', { key: type, value: type }, type );
									} )
								)
							),
							h(
								'div',
								{ className: 'mm-field-block' },
								h( 'label', { className: 'mm-label' }, 'Field Label' ),
								h( 'input', {
									className: 'regular-text',
									placeholder: 'e.g. Networks Supported',
									value: fieldForm.label,
									onChange: function (event) {
										setFieldForm( Object.assign( {}, fieldForm, { label: event.target.value } ) );
									}
								} )
							),
							h(
								'div',
								{ className: 'mm-field-block' },
								h( 'label', { className: 'mm-label' }, 'Field Key' ),
								h( 'input', {
									className: 'regular-text',
									placeholder: 'e.g. networks_supported',
									value: fieldForm.field_key,
									onChange: function (event) {
										setFieldForm( Object.assign( {}, fieldForm, { field_key: event.target.value } ) );
									}
								} )
							),
							h(
								'div',
								{ className: 'mm-field-block' },
								h( 'label', { className: 'mm-label' }, 'Sort Order' ),
								h( 'input', {
									type: 'number',
									className: 'regular-text',
									value: fieldForm.sort_order,
									onChange: function (event) {
										setFieldForm( Object.assign( {}, fieldForm, { sort_order: toInt( event.target.value, 0 ) } ) );
									}
								} )
							),
							h(
								'div',
								{ className: 'mm-field-block' },
								h( 'label', { className: 'mm-label' }, 'Flags' ),
								h(
									'div',
									{ className: 'mm-checks' },
									h(
										'label',
										{ className: 'mm-inline-check' },
										h( 'input', {
											type: 'checkbox',
											checked: !!fieldForm.is_filterable,
											onChange: function (event) {
												setFieldForm( Object.assign( {}, fieldForm, { is_filterable: event.target.checked } ) );
											}
										} ),
										'Filterable'
									),
									h(
										'label',
										{ className: 'mm-inline-check' },
										h( 'input', {
											type: 'checkbox',
											checked: !!fieldForm.is_searchable,
											onChange: function (event) {
												setFieldForm( Object.assign( {}, fieldForm, { is_searchable: event.target.checked } ) );
											}
										} ),
										'Searchable'
									)
								)
							),
							h(
								'div',
								{ className: 'mm-col-span-2 mm-field-block' },
								h( 'label', { className: 'mm-label' }, 'Options (one per line: label|value)' ),
								h( 'textarea', {
									rows: 3,
									className: 'large-text',
									value: fieldForm.options_text,
									onChange: function (event) {
										setFieldForm( Object.assign( {}, fieldForm, { options_text: event.target.value } ) );
									}
								} )
							)
						),
						h(
							'div',
							{ className: 'mm-form-actions' },
							h( 'button', { className: 'button button-primary', type: 'button', onClick: saveField }, fieldForm.id ? 'Update Field' : 'Add Field' ),
							h( 'button', { className: 'button', type: 'button', onClick: function () { return setFieldForm( initialField ); } }, 'Reset' )
						)
					),
					h(
						'div',
						{ className: 'mm-builder-sections' },
						schema.sections.length ? schema.sections.map( function ( section ) {
							var sectionFields = sectionsWithFields.fieldMap[ String( section.id ) ] || [];
							return h(
								'div',
								{
									key: 'builder-section-' + section.id,
									className: 'mm-builder-section-card' + ( toInt( sectionForm.id, 0 ) === toInt( section.id, 0 ) ? ' is-editing' : '' )
								},
								h(
									'div',
									{ className: 'mm-builder-section-head' },
									h(
										'div',
										null,
										h( 'h4', null, section.name ),
										h( 'p', { className: 'description' }, String( sectionFields.length ) + ' fields' )
									),
									h(
										'div',
										{ className: 'mm-builder-actions' },
										h( 'button', { className: 'button button-small', type: 'button', onClick: function () { return beginFieldCreateForSection( toInt( section.id, 0 ) ); } }, 'Add Field' ),
										h( 'button', { className: 'button button-small', type: 'button', onClick: function () { return editSection( section ); } }, 'Edit' ),
										h( 'button', { className: 'button button-small button-link-delete', type: 'button', onClick: function () { return deleteSection( section ); } }, 'Delete' )
									)
								),
								h(
									'div',
									{ className: 'mm-builder-field-list' },
									sectionFields.length ? sectionFields.map( function ( field ) {
										var flags = [];
										if ( checkboxChecked( field.is_filterable ) ) {
											flags.push( 'Filterable' );
										}
										if ( checkboxChecked( field.is_searchable ) ) {
											flags.push( 'Searchable' );
										}
										return h(
											'div',
											{
												key: 'builder-field-' + field.id,
												className: 'mm-builder-field-row' + ( toInt( fieldForm.id, 0 ) === toInt( field.id, 0 ) ? ' is-editing' : '' )
											},
											h(
												'div',
												null,
												h( 'strong', { className: 'mm-builder-field-title' }, field.label ),
												h(
													'p',
													{ className: 'mm-builder-field-meta' },
													field.field_key + ' | ' + field.type + ( flags.length ? ( ' | ' + flags.join( ', ' ) ) : '' )
												)
											),
											h(
												'div',
												{ className: 'mm-builder-actions' },
												h( 'button', { className: 'button button-small', type: 'button', onClick: function () { return editField( field ); } }, 'Edit' ),
												h( 'button', { className: 'button button-small button-link-delete', type: 'button', onClick: function () { return deleteField( field ); } }, 'Delete' )
											)
										);
									} ) : h( 'p', { className: 'mm-builder-empty' }, 'No fields in this section yet.' )
								)
							);
						} ) : h( 'p', { className: 'mm-builder-empty' }, 'Create a section to start organizing fields.' ),
						sectionsWithFields.unassigned.length ? h(
							'div',
							{ className: 'mm-builder-section-card is-unassigned' },
							h( 'h4', null, 'Unassigned Fields' ),
							h(
								'div',
								{ className: 'mm-builder-field-list' },
								sectionsWithFields.unassigned.map( function ( field ) {
									return h(
										'div',
										{ key: 'builder-unassigned-' + field.id, className: 'mm-builder-field-row' },
										h(
											'div',
											null,
											h( 'strong', { className: 'mm-builder-field-title' }, field.label ),
											h( 'p', { className: 'mm-builder-field-meta' }, field.field_key + ' | ' + field.type )
										),
										h(
											'div',
											{ className: 'mm-builder-actions' },
											h( 'button', { className: 'button button-small', type: 'button', onClick: function () { return editField( field ); } }, 'Edit' ),
											h( 'button', { className: 'button button-small button-link-delete', type: 'button', onClick: function () { return deleteField( field ); } }, 'Delete' )
										)
									);
								} )
							)
						) : null
					)
				)
			) : h( 'p', null, 'Create at least one listing type before defining sections and fields.' )
		);
	}

	function ListingsScreen( props ) {
		var listingTypes = props.listingTypes || [];
		var routeContext = props.routeContext || {};
		var forcedListingTypeId = toInt( routeContext.listing_type_id, 0 );
		var taxonomyTypes = Array.isArray( props.taxonomyTypes ) && props.taxonomyTypes.length
			? props.taxonomyTypes
			: [
				{ key: 'category', label: 'Categories' },
				{ key: 'location', label: 'Locations' },
				{ key: 'tag', label: 'Tags' }
			];
		var refresh = props.refresh;

		var _useState10 = useState( forcedListingTypeId > 0 ? forcedListingTypeId : ( listingTypes[ 0 ] ? toInt( listingTypes[ 0 ].id, 0 ) : 0 ) );
		var activeListingTypeId = _useState10[ 0 ];
		var setActiveListingTypeId = _useState10[ 1 ];
		var _useState11 = useState( { sections: [], fields: [] } );
		var schema = _useState11[ 0 ];
		var setSchema = _useState11[ 1 ];
		var _useState12 = useState( [] );
		var listings = _useState12[ 0 ];
		var setListings = _useState12[ 1 ];
		var _useState13 = useState( '' );
		var message = _useState13[ 0 ];
		var setMessage = _useState13[ 1 ];
		var _useState14 = useState( 'info' );
		var messageType = _useState14[ 0 ];
		var setMessageType = _useState14[ 1 ];
		var _useState15 = useState( {} );
		var taxonomyCatalog = _useState15[ 0 ];
		var setTaxonomyCatalog = _useState15[ 1 ];
			var _useState16 = useState( {} );
			var taxonomyDrafts = _useState16[ 0 ];
			var setTaxonomyDrafts = _useState16[ 1 ];
			var _useStateListingSelection = useState( [] );
			var selectedListingIds = _useStateListingSelection[ 0 ];
			var setSelectedListingIds = _useStateListingSelection[ 1 ];

			function emptyTaxonomies() {
				var next = {};
				taxonomyTypes.forEach( function ( taxonomy ) {
					next[ taxonomy.key ] = [];
				} );
				return next;
			}

			function normalizeTaxonomyName( value ) {
				return String( value || '' ).trim().replace( /\s+/g, ' ' );
			}

			function sanitizeSlug( value ) {
				return String( value || '' )
					.toLowerCase()
					.replace( /[^a-z0-9\s_-]/g, '' )
					.trim()
					.replace( /\s+/g, '-' );
			}

			function normalizeTaxonomies( rawTaxonomies ) {
				var next = emptyTaxonomies();
				var source = rawTaxonomies && typeof rawTaxonomies === 'object' ? rawTaxonomies : {};

				taxonomyTypes.forEach( function ( taxonomy ) {
				var values = source[ taxonomy.key ];
				if ( !Array.isArray( values ) ) {
					values = values ? [ values ] : [];
				}

					var cleaned = values
						.map( function ( value ) {
							if ( value && typeof value === 'object' && value.name ) {
								return normalizeTaxonomyName( value.name );
							}
							return normalizeTaxonomyName( value );
						} )
						.filter( Boolean );
					next[ taxonomy.key ] = Array.from( new Set( cleaned ) );
				} );

			return next;
		}

			function normalizeTaxonomyCatalog( rawCatalog ) {
				var next = emptyTaxonomies();
				var source = rawCatalog && typeof rawCatalog === 'object' ? rawCatalog : {};
				taxonomyTypes.forEach( function ( taxonomy ) {
					var list = source[ taxonomy.key ];
					if ( !Array.isArray( list ) ) {
						return;
					}

					var seen = {};
					next[ taxonomy.key ] = list
						.map( function ( row ) {
							if ( typeof row === 'string' ) {
								var fromString = normalizeTaxonomyName( row );
								return fromString ? { name: fromString, slug: sanitizeSlug( fromString ) } : null;
							}

							if ( !row || typeof row !== 'object' ) {
								return null;
							}

							var name = normalizeTaxonomyName( row.name || '' );
							return {
								name: name,
								slug: normalizeTaxonomyName( row.slug || '' ) || sanitizeSlug( name )
							};
						} )
						.filter( function ( row ) {
							if ( !row || !row.name ) {
								return false;
							}
							var marker = row.name.toLowerCase();
							if ( seen[ marker ] ) {
								return false;
							}
							seen[ marker ] = true;
							return true;
						} );
				} );
				return next;
			}

			function mergeTaxonomyCatalog( baseCatalog, selectedTaxonomies ) {
				var merged = normalizeTaxonomyCatalog( baseCatalog || {} );
				var selected = normalizeTaxonomies( selectedTaxonomies || {} );

				taxonomyTypes.forEach( function ( taxonomy ) {
					var key = taxonomy.key;
					var terms = Array.isArray( merged[ key ] ) ? merged[ key ].slice() : [];
					var seen = {};

					terms.forEach( function ( term ) {
						var name = normalizeTaxonomyName( term && term.name ? term.name : '' );
						if ( !name ) {
							return;
						}
						seen[ name.toLowerCase() ] = true;
					} );

					( selected[ key ] || [] ).forEach( function ( termName ) {
						var clean = normalizeTaxonomyName( termName );
						if ( !clean ) {
							return;
						}
						var marker = clean.toLowerCase();
						if ( seen[ marker ] ) {
							return;
						}
						seen[ marker ] = true;
						terms.push( { name: clean, slug: sanitizeSlug( clean ) } );
					} );

					merged[ key ] = terms;
				} );

				return merged;
			}

				function buildInitialForm() {
					return {
						id: 0,
						title: '',
						status: 'publish',
						excerpt: '',
						description: '',
						featured_image: '',
						latitude: '',
						longitude: '',
						address: '',
						values: {},
						taxonomies: emptyTaxonomies()
			};
		}

		var _useState17 = useState( buildInitialForm() );
		var form = _useState17[ 0 ];
		var setForm = _useState17[ 1 ];

		function loadListingTypeData( listingTypeId ) {
			if ( ! listingTypeId ) {
				setSchema( { sections: [], fields: [] } );
				setListings( [] );
				setTaxonomyCatalog( normalizeTaxonomyCatalog( {} ) );
				return;
			}

				window.Promise.all( [
					adminRequest( 'listing_type_schema', { listing_type_id: listingTypeId } ),
					adminRequest( 'listings', { listing_type_id: listingTypeId } ),
					adminRequest( 'taxonomy_terms', { listing_type_id: listingTypeId } )
				] ).then( function (responses) {
					var nextListings = responses[ 1 ].listings || [];
					var nextCatalog = normalizeTaxonomyCatalog( responses[ 2 ].terms || {} );
					nextListings.forEach( function ( row ) {
						nextCatalog = mergeTaxonomyCatalog( nextCatalog, row.taxonomies || {} );
					} );
					setSchema( {
						sections: responses[ 0 ].sections || [],
						fields: responses[ 0 ].fields || []
					} );
					setListings( nextListings );
					setTaxonomyCatalog( nextCatalog );
				} ).catch( function ( error ) {
					setMessageType( 'error' );
					setMessage( error.message );
				} );
			}

			useEffect( function () {
				if ( forcedListingTypeId > 0 && toInt( activeListingTypeId, 0 ) !== forcedListingTypeId ) {
					setActiveListingTypeId( forcedListingTypeId );
					return;
			}

			if ( listingTypes.length && !activeListingTypeId ) {
				setActiveListingTypeId( toInt( listingTypes[ 0 ].id, 0 ) );
				return;
			}
				if ( activeListingTypeId ) {
					loadListingTypeData( activeListingTypeId );
				}
			}, [ activeListingTypeId, listingTypes.length, forcedListingTypeId ] );

			useEffect( function () {
				setSelectedListingIds( function ( prev ) {
					var validMap = {};
					( listings || [] ).forEach( function ( row ) {
						validMap[ String( toInt( row.id, 0 ) ) ] = true;
					} );

					return ( prev || [] ).filter( function ( listingId ) {
						return !!validMap[ String( toInt( listingId, 0 ) ) ];
					} );
				} );
			}, [ listings ] );

			function updateValue( fieldId, value ) {
				setForm( function (prev) {
					var next = Object.assign( {}, prev );
					next.values = Object.assign( {}, prev.values );
					next.values[ String( fieldId ) ] = value;
					return next;
				} );
			}

				function openFeaturedImagePicker() {
					if ( !window.wp || !window.wp.media ) {
						setMessageType( 'error' );
						setMessage( 'WordPress media library is unavailable on this page.' );
						return;
					}

					var frame = window.wp.media( {
						title: 'Select Featured Image',
						button: { text: 'Use Image' },
						library: { type: 'image' },
						multiple: false
					} );

					frame.on( 'select', function () {
						var selection = frame.state().get( 'selection' );
						var attachment = selection && selection.first ? selection.first() : null;
						var data = attachment && attachment.toJSON ? attachment.toJSON() : null;
						var imageUrl = data && data.url ? String( data.url ) : '';
						if ( !imageUrl ) {
							return;
						}
						setForm( function ( prev ) {
							return Object.assign( {}, prev, { featured_image: imageUrl } );
						} );
					} );

					frame.open();
				}

		function resetForm() {
			setForm( buildInitialForm() );
			setTaxonomyDrafts( {} );
		}

		function saveListing() {
			adminRequest(
				'save_listing',
				{
					id: form.id,
					listing_type_id: activeListingTypeId,
						title: form.title,
							status: form.status || 'publish',
							excerpt: form.excerpt || '',
							description: form.description || '',
							featured_image: form.featured_image || '',
							latitude: form.latitude,
							longitude: form.longitude,
							address: form.address,
							values: form.values,
						taxonomies: form.taxonomies || emptyTaxonomies()
				}
			).then( function () {
				setMessageType( 'success' );
				setMessage( 'Listing saved.' );
				resetForm();
				loadListingTypeData( activeListingTypeId );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

			function editListing( listing ) {
				adminRequest( 'get_listing', { id: toInt( listing.id, 0 ) } ).then( function (response) {
					var row = response.listing || {};
					var fromDetails = normalizeTaxonomies( row.taxonomies || {} );
					var fromListRow = normalizeTaxonomies( listing.taxonomies || {} );
					var hydratedTaxonomies = emptyTaxonomies();

					taxonomyTypes.forEach( function ( taxonomy ) {
						var key = taxonomy.key;
						var detailValues = Array.isArray( fromDetails[ key ] ) ? fromDetails[ key ] : [];
						var listValues = Array.isArray( fromListRow[ key ] ) ? fromListRow[ key ] : [];
						hydratedTaxonomies[ key ] = detailValues.length ? detailValues : listValues;
					} );

						setForm( {
							id: toInt( row.id, 0 ),
							title: row.title || '',
								status: row.status || 'publish',
								excerpt: row.excerpt || '',
								description: row.description || '',
								featured_image: row.featured_image || '',
								latitude: row.coordinates && row.coordinates.latitude ? row.coordinates.latitude : '',
							longitude: row.coordinates && row.coordinates.longitude ? row.coordinates.longitude : '',
							address: row.coordinates && row.coordinates.address ? row.coordinates.address : '',
							values: row.values_by_field_id || {},
							taxonomies: hydratedTaxonomies
					} );
					setTaxonomyCatalog( function ( prev ) {
						return mergeTaxonomyCatalog( prev, hydratedTaxonomies );
					} );
					setTaxonomyDrafts( {} );
				} ).catch( function ( error ) {
					setMessageType( 'error' );
					setMessage( error.message );
				} );
			}

			function deleteListing( listing ) {
				if ( ! window.confirm( 'Delete listing "' + listing.title + '"?' ) ) {
					return;
				}
			adminRequest( 'delete_listing', { id: toInt( listing.id, 0 ) } ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Listing deleted.' );
				if ( toInt( form.id, 0 ) === toInt( listing.id, 0 ) ) {
					resetForm();
				}
				loadListingTypeData( activeListingTypeId );
				refresh();
				} ).catch( function ( error ) {
					setMessageType( 'error' );
					setMessage( error.message );
				} );
			}

			function toggleListingSelection( listingId, shouldSelect ) {
				var normalizedId = toInt( listingId, 0 );
				if ( normalizedId <= 0 ) {
					return;
				}

				setSelectedListingIds( function ( prev ) {
					var list = Array.isArray( prev ) ? prev.slice() : [];
					var index = list.indexOf( normalizedId );
					if ( shouldSelect && index === -1 ) {
						list.push( normalizedId );
					}
					if ( !shouldSelect && index !== -1 ) {
						list.splice( index, 1 );
					}
					return list;
				} );
			}

			function toggleAllListings( shouldSelect ) {
				if ( !shouldSelect ) {
					setSelectedListingIds( [] );
					return;
				}

				setSelectedListingIds(
					( listings || [] ).map( function ( row ) {
						return toInt( row.id, 0 );
					} ).filter( function ( listingId ) {
						return listingId > 0;
					} )
				);
			}

			function bulkDeleteListings() {
				var ids = Array.isArray( selectedListingIds ) ? selectedListingIds.filter( function ( listingId ) {
					return toInt( listingId, 0 ) > 0;
				} ) : [];
				if ( !ids.length ) {
					setMessageType( 'error' );
					setMessage( 'Select at least one listing to delete.' );
					return;
				}

				if ( ! window.confirm( 'Delete ' + String( ids.length ) + ' selected listings?' ) ) {
					return;
				}

				adminRequest( 'bulk_delete_listings', {
					ids: ids,
					listing_type_id: activeListingTypeId
				} ).then( function ( result ) {
					var deleted = toInt( result.deleted, 0 );
					var failed = toInt( result.failed, 0 );
					var skipped = toInt( result.skipped, 0 );

					setSelectedListingIds( [] );
					if ( form.id && ids.indexOf( toInt( form.id, 0 ) ) !== -1 ) {
						resetForm();
					}

					setMessageType( failed > 0 ? 'error' : 'success' );
					setMessage(
						'Bulk delete completed. Deleted: ' + String( deleted ) +
						( skipped > 0 ? ( ', Skipped: ' + String( skipped ) ) : '' ) +
						( failed > 0 ? ( ', Failed: ' + String( failed ) ) : '' ) +
						'.'
					);

					loadListingTypeData( activeListingTypeId );
					refresh();
				} ).catch( function ( error ) {
					setMessageType( 'error' );
					setMessage( error.message );
				} );
			}

		function updateTaxonomyValues( taxonomyKey, nextValues ) {
			setForm( function ( prev ) {
				var taxonomies = Object.assign( {}, prev.taxonomies || emptyTaxonomies() );
				taxonomies[ taxonomyKey ] = nextValues;
				return Object.assign( {}, prev, { taxonomies: taxonomies } );
			} );
		}

		function addTaxonomyTerm( taxonomyKey, termValue ) {
			var term = String( termValue || '' ).trim().replace( /\s+/g, ' ' );
			if ( !term ) {
				return;
			}

			var currentValues = ( form.taxonomies && Array.isArray( form.taxonomies[ taxonomyKey ] ) )
				? form.taxonomies[ taxonomyKey ].slice()
				: [];
			var exists = currentValues.some( function ( value ) {
				return String( value ).toLowerCase() === term.toLowerCase();
			} );
			if ( !exists ) {
				currentValues.push( term );
				updateTaxonomyValues( taxonomyKey, currentValues );
			}

			setTaxonomyDrafts( function ( prev ) {
				var next = Object.assign( {}, prev );
				next[ taxonomyKey ] = '';
				return next;
			} );
		}

			function removeTaxonomyTerm( taxonomyKey, termValue ) {
				var currentValues = ( form.taxonomies && Array.isArray( form.taxonomies[ taxonomyKey ] ) )
					? form.taxonomies[ taxonomyKey ]
					: [];
				updateTaxonomyValues(
				taxonomyKey,
				currentValues.filter( function ( value ) {
						return value !== termValue;
					} )
				);
			}

			function toggleTaxonomyTerm( taxonomyKey, termValue, shouldAdd ) {
				var normalizedTerm = normalizeTaxonomyName( termValue );
				if ( !normalizedTerm ) {
					return;
				}

				var currentValues = ( form.taxonomies && Array.isArray( form.taxonomies[ taxonomyKey ] ) )
					? form.taxonomies[ taxonomyKey ].slice()
					: [];
				var existingIndex = currentValues.findIndex( function ( value ) {
					return normalizeTaxonomyName( value ).toLowerCase() === normalizedTerm.toLowerCase();
				} );

				if ( shouldAdd && existingIndex === -1 ) {
					currentValues.push( normalizedTerm );
				}

				if ( !shouldAdd && existingIndex !== -1 ) {
					currentValues.splice( existingIndex, 1 );
				}

				updateTaxonomyValues( taxonomyKey, currentValues );
			}

		function fieldInput( field ) {
			var fieldId = String( field.id );
			var current = form.values[ fieldId ];

			if ( field.type === 'textarea' ) {
				return h( 'textarea', {
					className: 'large-text',
					rows: 3,
					value: current || '',
					onChange: function (event) { return updateValue( fieldId, event.target.value ); }
				} );
			}

			if ( field.type === 'select' || field.type === 'radio' ) {
				return h(
					'select',
					{
						className: 'mm-select',
						value: current || '',
						onChange: function (event) { return updateValue( fieldId, event.target.value ); }
					},
					h( 'option', { value: '' }, 'Select' ),
					( field.options || [] ).map( function ( option ) {
						return h( 'option', { key: option.value, value: option.value }, option.label || option.value );
					} )
				);
			}

			if ( field.type === 'checkbox' && Array.isArray( field.options ) && field.options.length ) {
				var selected = Array.isArray( current ) ? current : ( current ? String( current ).split( ',' ) : [] );
				return h(
					'div',
					{ className: 'mm-checks' },
					field.options.map( function ( option ) {
						return h(
							'label',
							{ key: option.value, className: 'mm-inline-check' },
							h( 'input', {
								type: 'checkbox',
								checked: selected.indexOf( option.value ) !== -1,
								onChange: function (event) {
									var next = selected.slice();
									if ( event.target.checked ) {
										if ( next.indexOf( option.value ) === -1 ) {
											next.push( option.value );
										}
									} else {
										next = next.filter( function (value) { return value !== option.value; } );
									}
									updateValue( fieldId, next );
								}
							} ),
							option.label || option.value
						);
					} )
				);
			}

			var inputType = 'text';
			if ( field.type === 'number' ) {
				inputType = 'number';
			} else if ( field.type === 'url' ) {
				inputType = 'url';
			} else if ( field.type === 'date' ) {
				inputType = 'date';
			} else if ( field.type === 'time' ) {
				inputType = 'time';
			}

			return h( 'input', {
				type: inputType,
				className: 'regular-text',
				value: current || '',
				onChange: function (event) { return updateValue( fieldId, event.target.value ); }
			} );
		}

		var groupedFields = useMemo( function () {
			var sectionsById = {};
			( schema.sections || [] ).forEach( function ( section ) {
				sectionsById[ String( section.id ) ] = {
					id: section.id,
					name: section.name,
					fields: []
				};
			} );

			( schema.fields || [] ).forEach( function ( field ) {
				var sectionId = String( field.section_id );
				if ( ! sectionsById[ sectionId ] ) {
					sectionsById[ sectionId ] = {
						id: field.section_id,
						name: 'General',
						fields: []
					};
				}
				sectionsById[ sectionId ].fields.push( field );
			} );

			return Object.keys( sectionsById )
				.map( function ( key ) { return sectionsById[ key ]; } )
				.filter( function ( group ) { return group.fields.length; } );
		}, [ schema ] );

		var listingCount = listings.length;
		var publishedCount = listings.filter( function ( row ) {
			return String( row.status || '' ) === 'publish';
		} ).length;
		var withCoordsCount = listings.filter( function ( row ) {
			return String( row.latitude || '' ) !== '' && String( row.longitude || '' ) !== '';
		} ).length;
			var fieldCount = ( schema.fields || [] ).length;
			var selectedListingCount = Array.isArray( selectedListingIds ) ? selectedListingIds.length : 0;
			var allListingsSelected = listingCount > 0 && selectedListingCount === listingCount;

		function formatTaxonomySummary( rowTaxonomies ) {
			var chunks = [];
			taxonomyTypes.forEach( function ( taxonomy ) {
				var values = rowTaxonomies && Array.isArray( rowTaxonomies[ taxonomy.key ] ) ? rowTaxonomies[ taxonomy.key ] : [];
				if ( values.length ) {
					chunks.push( taxonomy.label + ': ' + values.join( ', ' ) );
				}
			} );
			return chunks.length ? chunks.join( ' | ' ) : '-';
		}

		return h(
			Fragment,
			null,
			h( SectionHeading, { title: 'Listings' } ),
			h( Notice, { message: message, type: messageType, onDismiss: function () { setMessage( '' ); } } ),
			h(
				'div',
				{ className: 'mm-card mm-screen-shell' },
				h(
					'div',
					{ className: 'mm-screen-toolbar' },
					h(
						'div',
						{ className: 'mm-screen-toolbar-main' },
						h( 'label', { className: 'mm-label' }, 'Listing Type' ),
						h(
							'select',
							{
								className: 'mm-select',
								value: activeListingTypeId,
								disabled: forcedListingTypeId > 0,
								onChange: function (event) { return setActiveListingTypeId( toInt( event.target.value, 0 ) ); }
							},
							h( 'option', { value: 0 }, 'Select listing type' ),
							listingTypes.map( function ( row ) {
								return h( 'option', { key: row.id, value: row.id }, row.name );
							} )
						)
					),
					h(
						'div',
						{ className: 'mm-kpi-row' },
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( listingCount ) ), h( 'span', null, 'Total Listings' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( publishedCount ) ), h( 'span', null, 'Published' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( withCoordsCount ) ), h( 'span', null, 'With Coordinates' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( fieldCount ) ), h( 'span', null, 'Dynamic Fields' ) )
					)
				)
			),
			activeListingTypeId ? h(
				'div',
				{ className: 'mm-two-col mm-screen-two-col' },
				h(
					'div',
					{ className: 'mm-card mm-editor-card' },
					h( 'h3', null, form.id ? 'Edit Listing' : 'Create Listing' ),
					h( 'p', { className: 'description' }, 'Use dynamic fields and coordinates to power map filtering and modal popups.' ),
					h(
						'div',
						{ className: 'mm-form-grid mm-grid-2' },
						h(
							'div',
							{ className: 'mm-field-block' },
							h( 'label', { className: 'mm-label' }, 'Listing Title' ),
							h( 'input', {
								className: 'regular-text',
								placeholder: 'Enter listing title',
								value: form.title,
								onChange: function (event) { return setForm( Object.assign( {}, form, { title: event.target.value } ) ); }
							} )
						),
						h(
							'div',
							{ className: 'mm-field-block' },
							h( 'label', { className: 'mm-label' }, 'Status' ),
							h(
								'select',
								{
									className: 'mm-select',
									value: form.status,
									onChange: function (event) { return setForm( Object.assign( {}, form, { status: event.target.value } ) ); }
								},
								h( 'option', { value: 'publish' }, 'Publish' ),
								h( 'option', { value: 'draft' }, 'Draft' )
							)
						),
						h(
							'div',
							{ className: 'mm-field-block' },
							h( 'label', { className: 'mm-label' }, 'Latitude' ),
							h( 'input', {
								type: 'number',
								step: 'any',
								className: 'regular-text',
								placeholder: 'e.g. 37.0902',
								value: form.latitude,
								onChange: function (event) { return setForm( Object.assign( {}, form, { latitude: event.target.value } ) ); }
							} )
						),
						h(
							'div',
							{ className: 'mm-field-block' },
							h( 'label', { className: 'mm-label' }, 'Longitude' ),
							h( 'input', {
								type: 'number',
								step: 'any',
								className: 'regular-text',
								placeholder: 'e.g. -95.7129',
								value: form.longitude,
								onChange: function (event) { return setForm( Object.assign( {}, form, { longitude: event.target.value } ) ); }
							} )
						),
							h(
								'div',
								{ className: 'mm-field-block mm-col-span-2' },
								h( 'label', { className: 'mm-label' }, 'Address' ),
								h( 'input', {
								className: 'regular-text',
								placeholder: 'Street / city / formatted address',
								value: form.address,
									onChange: function (event) { return setForm( Object.assign( {}, form, { address: event.target.value } ) ); }
								} )
							),
								h(
									'div',
									{ className: 'mm-field-block mm-col-span-2' },
									h( 'label', { className: 'mm-label' }, 'Featured Image (Optional)' ),
									h(
										'div',
										{ className: 'mm-media-actions' },
										h(
											'button',
											{
												type: 'button',
												className: 'button',
												onClick: openFeaturedImagePicker
											},
											form.featured_image ? 'Replace Featured Image' : 'Select Featured Image'
										),
										form.featured_image ? h(
											'button',
											{
												type: 'button',
												className: 'button',
												onClick: function () { return setForm( Object.assign( {}, form, { featured_image: '' } ) ); }
											},
											'Remove'
										) : null
									),
									form.featured_image ? h( 'img', { className: 'mm-listing-media-preview', src: form.featured_image, alt: 'Featured preview' } ) : null,
									h( 'p', { className: 'mm-field-hint' }, 'Use the WordPress media library to upload or select a featured image.' )
								),
							h(
								'div',
								{ className: 'mm-field-block mm-col-span-2' },
								h( 'label', { className: 'mm-label' }, 'Excerpt (Optional)' ),
								h( 'textarea', {
									className: 'large-text',
									rows: 2,
									placeholder: 'Short summary shown near the modal title',
									value: form.excerpt || '',
									onChange: function (event) { return setForm( Object.assign( {}, form, { excerpt: event.target.value } ) ); }
								} )
							),
							h(
								'div',
								{ className: 'mm-field-block mm-col-span-2' },
								h( 'label', { className: 'mm-label' }, 'Description (Optional)' ),
								h( 'textarea', {
									className: 'large-text',
									rows: 5,
									placeholder: 'Detailed description shown in modal content',
									value: form.description || '',
									onChange: function (event) { return setForm( Object.assign( {}, form, { description: event.target.value } ) ); }
								} )
							)
						),
					h(
						'div',
						{ className: 'mm-subsection mm-taxonomy-block' },
						h( 'h4', null, 'Taxonomies' ),
						taxonomyTypes.map( function ( taxonomy ) {
							var selectedValues = form.taxonomies && Array.isArray( form.taxonomies[ taxonomy.key ] ) ? form.taxonomies[ taxonomy.key ] : [];
							var draftValue = taxonomyDrafts[ taxonomy.key ] || '';
							var availableTerms = taxonomyCatalog && Array.isArray( taxonomyCatalog[ taxonomy.key ] ) ? taxonomyCatalog[ taxonomy.key ] : [];
							var selectedLookup = {};
							var availableLookup = {};
							var combinedTerms = [];
							selectedValues.forEach( function ( selected ) {
								var normalizedSelected = normalizeTaxonomyName( selected );
								if ( normalizedSelected ) {
									selectedLookup[ sanitizeSlug( normalizedSelected ) ] = true;
								}
							} );
							availableTerms.forEach( function ( term ) {
								var termName = normalizeTaxonomyName( term && term.name ? term.name : term );
								if ( !termName ) {
									return;
								}
								var termSlug = sanitizeSlug( term && term.slug ? term.slug : termName );
								if ( !termSlug || availableLookup[ termSlug ] ) {
									return;
								}
								availableLookup[ termSlug ] = true;
								combinedTerms.push( {
									name: termName,
									slug: termSlug
								} );
							} );
							selectedValues.forEach( function ( selected ) {
								var selectedName = normalizeTaxonomyName( selected );
								if ( !selectedName ) {
									return;
								}
								var selectedSlug = sanitizeSlug( selectedName );
								if ( !selectedSlug || availableLookup[ selectedSlug ] ) {
									return;
								}
								availableLookup[ selectedSlug ] = true;
								combinedTerms.push( {
									name: selectedName,
									slug: selectedSlug
								} );
							} );

							return h(
								'div',
								{ key: taxonomy.key, className: 'mm-field-row mm-taxonomy-row' },
								h( 'label', { className: 'mm-label' }, taxonomy.label ),
								h(
									'div',
									{ className: 'mm-taxonomy-editor' },
										h(
											'div',
											{ className: 'mm-taxonomy-chips' },
											selectedValues.length ? selectedValues.map( function ( term ) {
												var termName = normalizeTaxonomyName( term );
												if ( !termName ) {
													return null;
												}
												return h(
													'button',
													{
														key: taxonomy.key + '-' + termName,
														type: 'button',
														className: 'mm-taxonomy-chip',
														onClick: function () { return removeTaxonomyTerm( taxonomy.key, termName ); }
													},
													termName,
													h( 'span', { className: 'mm-taxonomy-chip-remove' }, '\u00d7' )
												);
											} ) : h( 'span', { className: 'mm-taxonomy-empty' }, 'No terms selected yet.' )
										),
										h(
											'div',
											{ className: 'mm-taxonomy-options' },
											combinedTerms.length ? combinedTerms.map( function ( term ) {
												var termName = normalizeTaxonomyName( term && term.name ? term.name : '' );
												if ( !termName ) {
													return null;
												}
												var isSelected = !!selectedLookup[ sanitizeSlug( termName ) ];
												return h(
													'label',
													{ key: taxonomy.key + '-option-' + ( term.slug || termName ), className: 'mm-taxonomy-option' + ( isSelected ? ' is-selected' : '' ) },
													h( 'input', {
														type: 'checkbox',
														checked: isSelected,
														onChange: function ( event ) {
															return toggleTaxonomyTerm( taxonomy.key, termName, !!event.target.checked );
														}
													} ),
													h( 'span', null, termName )
												);
											} ) : h( 'span', { className: 'mm-taxonomy-empty' }, 'No saved terms available yet.' )
										),
										h(
											'div',
											{ className: 'mm-taxonomy-input-row' },
											h( 'input', {
											className: 'regular-text',
											placeholder: 'Type term and press Enter',
											value: draftValue,
											onChange: function ( event ) {
												var nextValue = event.target.value;
												setTaxonomyDrafts( function ( prev ) {
													var next = Object.assign( {}, prev );
													next[ taxonomy.key ] = nextValue;
													return next;
												} );
											},
											onKeyDown: function ( event ) {
												if ( event.key === 'Enter' || event.key === ',' ) {
													event.preventDefault();
													addTaxonomyTerm( taxonomy.key, draftValue );
												}
											}
										} ),
										h(
											'button',
											{
												type: 'button',
												className: 'button',
												onClick: function () { return addTaxonomyTerm( taxonomy.key, draftValue ); }
											},
												'Add'
											)
										)
									)
								);
							} )
						),
					groupedFields.map( function ( section ) {
						return h(
							'div',
							{ key: 'section-' + section.id, className: 'mm-subsection mm-dynamic-section' },
							h( 'h4', null, section.name ),
							section.fields.map( function ( field ) {
								return h(
									'div',
									{ key: field.id, className: 'mm-field-row mm-dynamic-row' },
									h( 'label', { className: 'mm-label' }, field.label ),
									fieldInput( field )
								);
							} )
						);
					} ),
					h(
						'div',
						{ className: 'mm-form-actions' },
						h( 'button', { className: 'button button-primary', type: 'button', onClick: saveListing }, form.id ? 'Update Listing' : 'Create Listing' ),
						h( 'button', { className: 'button', type: 'button', onClick: resetForm }, 'Reset' )
					)
				),
					h(
						'div',
						{ className: 'mm-card mm-list-card' },
						h( 'h3', null, 'Existing Listings' ),
						h( 'p', { className: 'description' }, 'Edit or delete records that appear on your maps.' ),
						h(
							'div',
							{ className: 'mm-bulk-actions' },
							h(
								'label',
								{ className: 'mm-bulk-select-all' },
								h( 'input', {
									type: 'checkbox',
									checked: allListingsSelected,
									onChange: function ( event ) {
										toggleAllListings( !!event.target.checked );
									}
								} ),
								h( 'span', null, 'Select all' )
							),
							h( 'span', { className: 'mm-bulk-count' }, String( selectedListingCount ) + ' selected' ),
							h(
								'button',
								{
									className: 'button button-secondary',
									type: 'button',
									disabled: !selectedListingCount,
									onClick: bulkDeleteListings
								},
								'Delete Selected'
							)
						),
						h(
							'table',
							{ className: 'widefat striped mm-table' },
							h( 'thead', null, h( 'tr', null, h( 'th', { className: 'mm-check-col' }, '' ), h( 'th', null, 'ID' ), h( 'th', null, 'Title' ), h( 'th', null, 'Status' ), h( 'th', null, 'Coordinates' ), h( 'th', null, 'Taxonomies' ), h( 'th', null, 'Actions' ) ) ),
							h(
								'tbody',
								null,
								listings.length ? listings.map( function ( row ) {
									var coords = row.latitude && row.longitude ? row.latitude + ', ' + row.longitude : '-';
									var taxonomySummary = formatTaxonomySummary( row.taxonomies || {} );
									var rowId = toInt( row.id, 0 );
									var isSelected = selectedListingIds.indexOf( rowId ) !== -1;
									return h(
										'tr',
										{ key: row.id },
										h(
											'td',
											{ className: 'mm-check-col' },
											h( 'input', {
												type: 'checkbox',
												checked: isSelected,
												onChange: function ( event ) {
													toggleListingSelection( rowId, !!event.target.checked );
												}
											} )
										),
										h( 'td', null, String( row.id ) ),
										h( 'td', null, row.title ),
										h( 'td', null, row.status ),
										h( 'td', null, coords ),
										h( 'td', null, taxonomySummary ),
											h(
												'td',
												null,
												h( 'button', { className: 'button button-small', type: 'button', onClick: function () { return editListing( row ); } }, 'Edit' ),
												' ',
												h( 'button', { className: 'button button-small button-link-delete', type: 'button', onClick: function () { return deleteListing( row ); } }, 'Delete' )
											)
										);
								} ) : h( 'tr', null, h( 'td', { colSpan: 7 }, 'No listings yet.' ) )
							)
						)
					)
				) : h(
				'div',
				{ className: 'mm-card mm-empty-state' },
				h( 'h3', null, 'No Listing Type Selected' ),
				h( 'p', null, 'Create or select a listing type to start adding listings.' )
			)
		);
	}

	function ListingTaxonomiesScreen( props ) {
		var listingTypes = props.listingTypes || [];
		var routeContext = props.routeContext || {};
		var refresh = props.refresh;
		var taxonomyTypes = Array.isArray( props.taxonomyTypes ) && props.taxonomyTypes.length
			? props.taxonomyTypes
			: [
				{ key: 'category', label: 'Categories' },
				{ key: 'location', label: 'Locations' },
				{ key: 'tag', label: 'Tags' }
			];

		var forcedListingTypeId = toInt( routeContext.listing_type_id, 0 );
		var forcedTaxonomyKey = String( routeContext.taxonomy || '' );
		var defaultTaxonomyKey = taxonomyTypes[ 0 ] ? String( taxonomyTypes[ 0 ].key || 'category' ) : 'category';
		var hasForcedTaxonomy = taxonomyTypes.some( function ( taxonomy ) {
			return String( taxonomy.key || '' ) === forcedTaxonomyKey;
		} );
		var initialTaxonomy = hasForcedTaxonomy ? forcedTaxonomyKey : defaultTaxonomyKey;

		var _useState22 = useState( forcedListingTypeId > 0 ? forcedListingTypeId : ( listingTypes[ 0 ] ? toInt( listingTypes[ 0 ].id, 0 ) : 0 ) );
		var activeListingTypeId = _useState22[ 0 ];
		var setActiveListingTypeId = _useState22[ 1 ];
		var _useState23 = useState( initialTaxonomy );
		var activeTaxonomy = _useState23[ 0 ];
		var setActiveTaxonomy = _useState23[ 1 ];
		var _useState24 = useState( {} );
		var termsByTaxonomy = _useState24[ 0 ];
		var setTermsByTaxonomy = _useState24[ 1 ];
		var _useState25 = useState( '' );
		var message = _useState25[ 0 ];
		var setMessage = _useState25[ 1 ];
		var _useState26 = useState( 'info' );
		var messageType = _useState26[ 0 ];
		var setMessageType = _useState26[ 1 ];
			var _useState27 = useState( { id: 0, name: '' } );
			var form = _useState27[ 0 ];
			var setForm = _useState27[ 1 ];
			var _useStateTermSelection = useState( [] );
			var selectedTermIds = _useStateTermSelection[ 0 ];
			var setSelectedTermIds = _useStateTermSelection[ 1 ];

		function emptyBuckets() {
			var buckets = {};
			taxonomyTypes.forEach( function ( taxonomy ) {
				buckets[ taxonomy.key ] = [];
			} );
			return buckets;
		}

		function normalizeTerms( source ) {
			var next = emptyBuckets();
			var input = source && typeof source === 'object' ? source : {};
			taxonomyTypes.forEach( function ( taxonomy ) {
				var key = taxonomy.key;
				var rows = Array.isArray( input[ key ] ) ? input[ key ] : [];
				next[ key ] = rows
					.map( function ( row ) {
						if ( !row || typeof row !== 'object' ) {
							return null;
						}

						return {
							id: toInt( row.id, 0 ),
							name: String( row.name || '' ).trim(),
							slug: String( row.slug || '' ).trim(),
							listing_count: toInt( row.listing_count, 0 )
						};
					} )
					.filter( function ( row ) {
						return row && row.id > 0 && row.name;
					} );
			} );
			return next;
		}

		function loadTerms( listingTypeId ) {
			if ( !listingTypeId ) {
				setTermsByTaxonomy( emptyBuckets() );
				return;
			}

			adminRequest( 'taxonomy_terms', { listing_type_id: listingTypeId } ).then( function ( response ) {
				setTermsByTaxonomy( normalizeTerms( response.terms || {} ) );
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		useEffect( function () {
			if ( forcedListingTypeId > 0 && toInt( activeListingTypeId, 0 ) !== forcedListingTypeId ) {
				setActiveListingTypeId( forcedListingTypeId );
				return;
			}

			if ( listingTypes.length && !activeListingTypeId ) {
				setActiveListingTypeId( toInt( listingTypes[ 0 ].id, 0 ) );
				return;
			}

			loadTerms( activeListingTypeId );
		}, [ activeListingTypeId, listingTypes.length, forcedListingTypeId ] );

		useEffect( function () {
			if ( hasForcedTaxonomy && activeTaxonomy !== forcedTaxonomyKey ) {
				setActiveTaxonomy( forcedTaxonomyKey );
			}
		}, [ hasForcedTaxonomy, forcedTaxonomyKey, activeTaxonomy ] );

		function resetForm() {
			setForm( { id: 0, name: '' } );
		}

		function saveTerm() {
			var name = String( form.name || '' ).trim();
			if ( !activeListingTypeId || !activeTaxonomy || !name ) {
				setMessageType( 'error' );
				setMessage( 'Please select listing type, taxonomy, and term name.' );
				return;
			}

			adminRequest( 'save_taxonomy_term', {
				id: toInt( form.id, 0 ),
				listing_type_id: activeListingTypeId,
				taxonomy: activeTaxonomy,
				name: name
			} ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Term saved.' );
				resetForm();
				loadTerms( activeListingTypeId );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function editTerm( term ) {
			setForm( {
				id: toInt( term.id, 0 ),
				name: term.name || ''
			} );
		}

			function deleteTerm( term ) {
				if ( ! window.confirm( 'Delete term "' + term.name + '"?' ) ) {
					return;
				}

			adminRequest( 'delete_taxonomy_term', {
				id: toInt( term.id, 0 ),
				listing_type_id: activeListingTypeId,
				taxonomy: activeTaxonomy
			} ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Term deleted.' );
				if ( toInt( form.id, 0 ) === toInt( term.id, 0 ) ) {
					resetForm();
				}
				loadTerms( activeListingTypeId );
				refresh();
				} ).catch( function ( error ) {
					setMessageType( 'error' );
					setMessage( error.message );
				} );
			}

			function toggleTermSelection( termId, shouldSelect ) {
				var normalizedId = toInt( termId, 0 );
				if ( normalizedId <= 0 ) {
					return;
				}

				setSelectedTermIds( function ( prev ) {
					var list = Array.isArray( prev ) ? prev.slice() : [];
					var index = list.indexOf( normalizedId );
					if ( shouldSelect && index === -1 ) {
						list.push( normalizedId );
					}
					if ( !shouldSelect && index !== -1 ) {
						list.splice( index, 1 );
					}
					return list;
				} );
			}

			function toggleAllTerms( shouldSelect ) {
				if ( !shouldSelect ) {
					setSelectedTermIds( [] );
					return;
				}

				setSelectedTermIds(
					( terms || [] ).map( function ( term ) {
						return toInt( term.id, 0 );
					} ).filter( function ( termId ) {
						return termId > 0;
					} )
				);
			}

			function bulkDeleteTerms() {
				var ids = Array.isArray( selectedTermIds ) ? selectedTermIds.filter( function ( termId ) {
					return toInt( termId, 0 ) > 0;
				} ) : [];
				if ( !ids.length ) {
					setMessageType( 'error' );
					setMessage( 'Select at least one term to delete.' );
					return;
				}

				if ( ! window.confirm( 'Delete ' + String( ids.length ) + ' selected terms?' ) ) {
					return;
				}

				adminRequest( 'bulk_delete_taxonomy_terms', {
					ids: ids,
					listing_type_id: activeListingTypeId,
					taxonomy: activeTaxonomy
				} ).then( function ( result ) {
					var deleted = toInt( result.deleted, 0 );
					var failed = toInt( result.failed, 0 );
					var skipped = toInt( result.skipped, 0 );

					setSelectedTermIds( [] );
					if ( form.id && ids.indexOf( toInt( form.id, 0 ) ) !== -1 ) {
						resetForm();
					}

					setMessageType( failed > 0 ? 'error' : 'success' );
					setMessage(
						'Bulk delete completed. Deleted: ' + String( deleted ) +
						( skipped > 0 ? ( ', Skipped: ' + String( skipped ) ) : '' ) +
						( failed > 0 ? ( ', Failed: ' + String( failed ) ) : '' ) +
						'.'
					);

					loadTerms( activeListingTypeId );
					refresh();
				} ).catch( function ( error ) {
					setMessageType( 'error' );
					setMessage( error.message );
				} );
			}

		var activeListingTypeName = useMemo( function () {
			var row = listingTypes.find( function ( listingType ) {
				return toInt( listingType.id, 0 ) === toInt( activeListingTypeId, 0 );
			} );
			return row ? String( row.name || '' ) : '';
		}, [ listingTypes, activeListingTypeId ] );

		var taxonomyLabel = useMemo( function () {
			var row = taxonomyTypes.find( function ( taxonomy ) {
				return String( taxonomy.key || '' ) === String( activeTaxonomy || '' );
			} );
			return row ? String( row.label || '' ) : 'Taxonomy';
		}, [ taxonomyTypes, activeTaxonomy ] );

			var terms = Array.isArray( termsByTaxonomy[ activeTaxonomy ] ) ? termsByTaxonomy[ activeTaxonomy ] : [];
			var totalTerms = taxonomyTypes.reduce( function ( sum, taxonomy ) {
				var list = termsByTaxonomy && Array.isArray( termsByTaxonomy[ taxonomy.key ] ) ? termsByTaxonomy[ taxonomy.key ] : [];
				return sum + list.length;
			}, 0 );
			var selectedTermCount = Array.isArray( selectedTermIds ) ? selectedTermIds.length : 0;
			var allTermsSelected = terms.length > 0 && selectedTermCount === terms.length;

			useEffect( function () {
				setSelectedTermIds( function ( prev ) {
					var validMap = {};
					( terms || [] ).forEach( function ( term ) {
						validMap[ String( toInt( term.id, 0 ) ) ] = true;
					} );

					return ( prev || [] ).filter( function ( termId ) {
						return !!validMap[ String( toInt( termId, 0 ) ) ];
					} );
				} );
			}, [ terms ] );

		return h(
			Fragment,
			null,
			h( SectionHeading, { title: 'Taxonomies' } ),
			h( Notice, { message: message, type: messageType, onDismiss: function () { setMessage( '' ); } } ),
			h(
				'div',
				{ className: 'mm-card mm-screen-shell' },
				h(
					'div',
					{ className: 'mm-screen-toolbar' },
					h(
						'div',
						{ className: 'mm-screen-toolbar-main' },
						h( 'label', { className: 'mm-label' }, 'Listing Type' ),
						h(
							'select',
							{
								className: 'mm-select',
								value: activeListingTypeId,
								disabled: forcedListingTypeId > 0,
								onChange: function ( event ) {
									setActiveListingTypeId( toInt( event.target.value, 0 ) );
									resetForm();
								}
							},
							h( 'option', { value: 0 }, 'Select listing type' ),
							listingTypes.map( function ( row ) {
								return h( 'option', { key: row.id, value: row.id }, row.name );
							} )
						),
						h( 'p', { className: 'description' }, activeListingTypeName ? ( 'Manage terms for ' + activeListingTypeName + '.' ) : 'Select a listing type to manage terms.' )
					),
					h(
						'div',
						{ className: 'mm-kpi-row' },
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( totalTerms ) ), h( 'span', null, 'Total Terms' ) ),
						taxonomyTypes.map( function ( taxonomy ) {
							var count = termsByTaxonomy && Array.isArray( termsByTaxonomy[ taxonomy.key ] ) ? termsByTaxonomy[ taxonomy.key ].length : 0;
							return h( 'div', { key: taxonomy.key, className: 'mm-kpi' }, h( 'strong', null, String( count ) ), h( 'span', null, taxonomy.label ) );
						} ).slice( 0, 3 )
					)
				),
				h(
					'div',
					{ className: 'mm-taxonomy-tabs' },
					taxonomyTypes.map( function ( taxonomy ) {
						var key = String( taxonomy.key || '' );
						var isActive = key === String( activeTaxonomy || '' );
						return h(
							'button',
							{
								key: key,
								type: 'button',
								className: 'mm-taxonomy-tab' + ( isActive ? ' is-active' : '' ),
								disabled: hasForcedTaxonomy,
								onClick: function () {
									setActiveTaxonomy( key );
									resetForm();
								}
							},
							taxonomy.label
						);
					} )
				)
			),
			activeListingTypeId ? h(
				'div',
				{ className: 'mm-two-col mm-screen-two-col' },
					h(
						'div',
						{ className: 'mm-card mm-editor-card' },
					h(
						'h3',
						null,
						form.id
							? ( 'Edit ' + ( activeTaxonomy === 'category' ? 'Category' : ( activeTaxonomy === 'location' ? 'Location' : 'Tag' ) ) )
							: ( 'Create ' + ( activeTaxonomy === 'category' ? 'Category' : ( activeTaxonomy === 'location' ? 'Location' : 'Tag' ) ) )
					),
					h( 'p', { className: 'description' }, 'Terms are scoped to this listing type only.' ),
					h(
						'div',
						{ className: 'mm-form-grid' },
						h(
							'div',
							{ className: 'mm-field-block' },
							h( 'label', { className: 'mm-label' }, 'Term Name' ),
							h( 'input', {
								className: 'regular-text',
								placeholder: 'Enter term name',
								value: form.name,
								onChange: function ( event ) {
									setForm( Object.assign( {}, form, { name: event.target.value } ) );
								}
							} )
						)
					),
					h(
						'div',
						{ className: 'mm-form-actions' },
						h( 'button', { className: 'button button-primary', type: 'button', onClick: saveTerm }, form.id ? 'Update Term' : 'Create Term' ),
						h( 'button', { className: 'button', type: 'button', onClick: resetForm }, 'Reset' )
					)
				),
					h(
						'div',
						{ className: 'mm-card mm-list-card' },
						h( 'h3', null, taxonomyLabel ),
						h(
							'div',
							{ className: 'mm-bulk-actions' },
							h(
								'label',
								{ className: 'mm-bulk-select-all' },
								h( 'input', {
									type: 'checkbox',
									checked: allTermsSelected,
									onChange: function ( event ) {
										toggleAllTerms( !!event.target.checked );
									}
								} ),
								h( 'span', null, 'Select all' )
							),
							h( 'span', { className: 'mm-bulk-count' }, String( selectedTermCount ) + ' selected' ),
							h(
								'button',
								{
									className: 'button button-secondary',
									type: 'button',
									disabled: !selectedTermCount,
									onClick: bulkDeleteTerms
								},
								'Delete Selected'
							)
						),
						h(
							'table',
							{ className: 'widefat striped mm-table' },
							h(
								'thead',
								null,
								h( 'tr', null, h( 'th', { className: 'mm-check-col' }, '' ), h( 'th', null, 'ID' ), h( 'th', null, 'Name' ), h( 'th', null, 'Slug' ), h( 'th', null, 'Listings' ), h( 'th', null, 'Actions' ) )
							),
							h(
								'tbody',
								null,
								terms.length ? terms.map( function ( term ) {
									var termId = toInt( term.id, 0 );
									var isSelected = selectedTermIds.indexOf( termId ) !== -1;
									return h(
										'tr',
										{ key: term.id },
										h(
											'td',
											{ className: 'mm-check-col' },
											h( 'input', {
												type: 'checkbox',
												checked: isSelected,
												onChange: function ( event ) {
													toggleTermSelection( termId, !!event.target.checked );
												}
											} )
										),
										h( 'td', null, String( term.id ) ),
										h( 'td', null, term.name ),
										h( 'td', null, term.slug || '-' ),
										h( 'td', null, String( toInt( term.listing_count, 0 ) ) ),
									h(
										'td',
										null,
										h( 'button', { className: 'button button-small', type: 'button', onClick: function () { return editTerm( term ); } }, 'Edit' ),
										' ',
											h( 'button', { className: 'button button-small button-link-delete', type: 'button', onClick: function () { return deleteTerm( term ); } }, 'Delete' )
										)
									);
								} ) : h( 'tr', null, h( 'td', { colSpan: 6 }, 'No terms yet.' ) )
							)
						)
					)
			) : h(
				'div',
				{ className: 'mm-card mm-empty-state' },
				h( 'h3', null, 'No Listing Type Selected' ),
				h( 'p', null, 'Create a listing type first, then add categories, locations, and tags for it.' )
			)
		);
	}

	function MapsScreen( props ) {
		var maps = props.maps || [];
		var listingTypes = props.listingTypes || [];
		var refresh = props.refresh;
		var layouts = props.layouts || [ 'full', 'sidebar', 'floating' ];

		var initialForm = {
			id: 0,
			name: '',
			listing_types: [],
			zoom: 10,
			center_lat: 37.0902,
			center_lng: -95.7129,
			clustering: true,
			layout: layouts[ 0 ] || 'full'
		};
		var _useState16 = useState( initialForm );
		var form = _useState16[ 0 ];
		var setForm = _useState16[ 1 ];
		var _useState17 = useState( '' );
		var message = _useState17[ 0 ];
		var setMessage = _useState17[ 1 ];
		var _useState18 = useState( 'info' );
		var messageType = _useState18[ 0 ];
		var setMessageType = _useState18[ 1 ];

		function toggleListingType( listingTypeId ) {
			var current = Array.isArray( form.listing_types ) ? form.listing_types.slice() : [];
			var index = current.indexOf( listingTypeId );
			if ( index === -1 ) {
				current.push( listingTypeId );
			} else {
				current.splice( index, 1 );
			}
			setForm( Object.assign( {}, form, { listing_types: current } ) );
		}

		function saveMap() {
			adminRequest( 'save_map', form ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Map saved.' );
				setForm( initialForm );
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function editMap( row ) {
			var listingTypeIds = [];
			try {
				listingTypeIds = JSON.parse( row.listing_types || '[]' ).map( function (id) { return toInt( id, 0 ); } );
			} catch ( error ) {
				listingTypeIds = [];
			}

			setForm( {
				id: toInt( row.id, 0 ),
				name: row.name || '',
				listing_types: listingTypeIds,
				zoom: toInt( row.zoom, 10 ),
				center_lat: row.center_lat || 37.0902,
				center_lng: row.center_lng || -95.7129,
				clustering: checkboxChecked( row.clustering ),
				layout: row.layout || ( layouts[ 0 ] || 'full' )
			} );
		}

		function deleteMap( row ) {
			if ( ! window.confirm( 'Delete map "' + row.name + '"?' ) ) {
				return;
			}
			adminRequest( 'delete_map', { id: toInt( row.id, 0 ) } ).then( function () {
				setMessageType( 'success' );
				setMessage( 'Map deleted.' );
				if ( toInt( form.id, 0 ) === toInt( row.id, 0 ) ) {
					setForm( initialForm );
				}
				refresh();
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		var clusteredCount = maps.filter( function ( row ) {
			return checkboxChecked( row.clustering );
		} ).length;
		var sidebarLayoutCount = maps.filter( function ( row ) {
			return String( row.layout || '' ) === 'sidebar';
		} ).length;
		var floatingLayoutCount = maps.filter( function ( row ) {
			return String( row.layout || '' ) === 'floating';
		} ).length;
		function layoutOptionLabel( layoutKey ) {
			if ( layoutKey === 'sidebar' ) {
				return 'Map + Sidebar';
			}
			if ( layoutKey === 'floating' ) {
				return 'Map + Floating Filters';
			}
			return 'Full Map';
		}

		return h(
			Fragment,
			null,
			h( SectionHeading, { title: 'Maps' } ),
			h( Notice, { message: message, type: messageType, onDismiss: function () { setMessage( '' ); } } ),
			h(
				'div',
				{ className: 'mm-card mm-screen-shell' },
				h(
					'div',
					{ className: 'mm-screen-toolbar' },
					h(
						'div',
						{ className: 'mm-screen-toolbar-main' },
						h( 'h3', null, form.id ? 'Edit Map' : 'Create Map' ),
						h( 'p', { className: 'description' }, 'Configure layout, clustering, and scope by listing type.' )
					),
					h(
						'div',
						{ className: 'mm-kpi-row' },
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( maps.length ) ), h( 'span', null, 'Total Maps' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( clusteredCount ) ), h( 'span', null, 'Clustered' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( sidebarLayoutCount ) ), h( 'span', null, 'Sidebar Layout' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( floatingLayoutCount ) ), h( 'span', null, 'Floating Layout' ) )
					)
				),
				h(
					'div',
					{ className: 'mm-form-grid mm-grid-2' },
					h(
						'div',
						{ className: 'mm-field-block' },
						h( 'label', { className: 'mm-label' }, 'Map Name' ),
						h( 'input', {
							className: 'regular-text',
							placeholder: 'e.g. Airport Lounges Map',
							value: form.name,
							onChange: function (event) { return setForm( Object.assign( {}, form, { name: event.target.value } ) ); }
						} )
					),
					h(
						'div',
						{ className: 'mm-field-block' },
						h( 'label', { className: 'mm-label' }, 'Layout Mode' ),
						h(
							'select',
							{
								className: 'mm-select',
								value: form.layout,
								onChange: function (event) { return setForm( Object.assign( {}, form, { layout: event.target.value } ) ); }
							},
							layouts.map( function ( layout ) {
								return h( 'option', { key: layout, value: layout }, layoutOptionLabel( layout ) );
							} )
						),
						h( 'p', { className: 'mm-field-hint' }, 'Choose how filters/list panel are shown around the map.' )
					),
					h(
						'div',
						{ className: 'mm-field-block' },
						h( 'label', { className: 'mm-label' }, 'Default Zoom' ),
						h( 'input', {
							type: 'number',
							className: 'regular-text',
							placeholder: '10',
							value: form.zoom,
							onChange: function (event) { return setForm( Object.assign( {}, form, { zoom: toInt( event.target.value, 10 ) } ) ); }
						} )
					),
					h(
						'div',
						{ className: 'mm-field-block' },
						h( 'label', { className: 'mm-label' }, 'Marker Clustering' ),
						h(
							'label',
							{ className: 'mm-inline-check mm-inline-check-lg' },
							h( 'input', {
								type: 'checkbox',
								checked: !!form.clustering,
								onChange: function (event) { return setForm( Object.assign( {}, form, { clustering: event.target.checked } ) ); }
							} ),
							'Enable clustering'
						)
					),
					h(
						'div',
						{ className: 'mm-field-block' },
						h( 'label', { className: 'mm-label' }, 'Center Latitude' ),
						h( 'input', {
							type: 'number',
							step: 'any',
							className: 'regular-text',
							placeholder: '37.0902',
							value: form.center_lat,
							onChange: function (event) { return setForm( Object.assign( {}, form, { center_lat: event.target.value } ) ); }
						} )
					),
					h(
						'div',
						{ className: 'mm-field-block' },
						h( 'label', { className: 'mm-label' }, 'Center Longitude' ),
						h( 'input', {
							type: 'number',
							step: 'any',
							className: 'regular-text',
							placeholder: '-95.7129',
							value: form.center_lng,
							onChange: function (event) { return setForm( Object.assign( {}, form, { center_lng: event.target.value } ) ); }
						} )
					)
				),
				h(
					'div',
					{ className: 'mm-field-block' },
					h( 'p', { className: 'mm-label' }, 'Included Listing Types' ),
					h( 'p', { className: 'mm-field-hint' }, 'Only selected listing types will appear on this map.' ),
					h(
						'div',
						{ className: 'mm-checks mm-checks-pills' },
						listingTypes.map( function ( row ) {
							var listingTypeId = toInt( row.id, 0 );
							return h(
								'label',
								{ key: row.id, className: 'mm-inline-check mm-check-pill' },
								h( 'input', {
									type: 'checkbox',
									checked: form.listing_types.indexOf( listingTypeId ) !== -1,
									onChange: function () { return toggleListingType( listingTypeId ); }
								} ),
								row.name
							);
						} )
					)
				),
				h(
					'div',
					{ className: 'mm-form-actions' },
					h( 'button', { className: 'button button-primary', type: 'button', onClick: saveMap }, form.id ? 'Update Map' : 'Create Map' ),
					h( 'button', { className: 'button', type: 'button', onClick: function () { return setForm( initialForm ); } }, 'Reset' )
				)
			),
			h(
				'div',
				{ className: 'mm-card mm-list-card' },
				h( 'h3', null, 'Configured Maps' ),
				h( 'p', { className: 'description' }, 'Use shortcode directly or insert from block editor.' ),
				h(
					'table',
					{ className: 'widefat striped mm-table' },
					h( 'thead', null, h( 'tr', null, h( 'th', null, 'ID' ), h( 'th', null, 'Name' ), h( 'th', null, 'Layout' ), h( 'th', null, 'Shortcode' ), h( 'th', null, 'Actions' ) ) ),
					h(
						'tbody',
						null,
						maps.length ? maps.map( function ( row ) {
							return h(
								'tr',
								{ key: row.id },
								h( 'td', null, String( row.id ) ),
								h( 'td', null, row.name ),
								h( 'td', null, row.layout || 'full' ),
								h( 'td', null, '[modal_maps id="' + row.id + '"]' ),
								h(
									'td',
									null,
									h( 'button', { className: 'button button-small', type: 'button', onClick: function () { return editMap( row ); } }, 'Edit' ),
									' ',
									h( 'button', { className: 'button button-small button-link-delete', type: 'button', onClick: function () { return deleteMap( row ); } }, 'Delete' )
								)
							);
						} ) : h( 'tr', null, h( 'td', { colSpan: 5 }, 'No maps yet.' ) )
					)
				)
			)
		);
	}

	function ImportExportScreen( props ) {
		var listingTypes = props.listingTypes || [];
		var fields = props.fields || [];
		var taxonomyTypes = Array.isArray( props.taxonomyTypes ) && props.taxonomyTypes.length
			? props.taxonomyTypes
			: [
				{ key: 'category', label: 'Categories' },
				{ key: 'location', label: 'Locations' },
				{ key: 'tag', label: 'Tags' }
			];
		var activeImportSession = props.activeImportSession || null;
		var _useState19 = useState( listingTypes[ 0 ] ? toInt( listingTypes[ 0 ].id, 0 ) : 0 );
		var activeListingTypeId = _useState19[ 0 ];
		var setActiveListingTypeId = _useState19[ 1 ];
		var _useState20 = useState( '' );
		var message = _useState20[ 0 ];
		var setMessage = _useState20[ 1 ];
		var _useState21 = useState( 'info' );
		var messageType = _useState21[ 0 ];
		var setMessageType = _useState21[ 1 ];
		var _useState22 = useState( null );
		var csvFile = _useState22[ 0 ];
		var setCsvFile = _useState22[ 1 ];
		var _useState23 = useState( [] );
		var csvHeaders = _useState23[ 0 ];
		var setCsvHeaders = _useState23[ 1 ];
		var _useState24 = useState( false );
		var importing = _useState24[ 0 ];
		var setImporting = _useState24[ 1 ];
		var _useState25 = useState( null );
		var importResults = _useState25[ 0 ];
		var setImportResults = _useState25[ 1 ];
		var _useState26 = useState( '' );
		var importSessionId = _useState26[ 0 ];
		var setImportSessionId = _useState26[ 1 ];
		var _useState27 = useState( {
			total_rows: 0,
			processed_rows: 0,
			imported: 0,
			skipped: 0,
			failed: 0,
			percent: 0
		} );
		var progress = _useState27[ 0 ];
		var setProgress = _useState27[ 1 ];
		var _useState28 = useState( {
			title: '',
			latitude: '',
			longitude: '',
			address: '',
			fields: {},
			taxonomies: {
				category: '',
				location: '',
				tag: ''
			}
		} );
		var mapping = _useState28[ 0 ];
		var setMapping = _useState28[ 1 ];
		var _useState29 = useState( 0 );
		var dedupeFieldId = _useState29[ 0 ];
		var setDedupeFieldId = _useState29[ 1 ];
		var stopRequestedRef = useRef( false );
		var recoveryInitializedRef = useRef( false );

		var listingTypeFields = useMemo( function () {
			return fields.filter( function ( field ) {
				return toInt( field.listing_type_id, 0 ) === activeListingTypeId;
			} );
		}, [ fields, activeListingTypeId ] );

		var csvOptions = useMemo( function () {
			return [ h( 'option', { key: '__none', value: '' }, 'Not mapped' ) ].concat(
				csvHeaders.map( function ( header ) {
					return h( 'option', { key: header, value: header }, header );
				} )
			);
		}, [ csvHeaders ] );

		useEffect( function () {
			setMapping( function ( prev ) {
				return Object.assign(
					{},
					prev,
					{
						fields: {},
						taxonomies: {
							category: '',
							location: '',
							tag: ''
						}
					}
				);
			} );
			setDedupeFieldId( 0 );
			setImportResults( null );
			setImportSessionId( '' );
			setProgress( {
				total_rows: 0,
				processed_rows: 0,
				imported: 0,
				skipped: 0,
				failed: 0,
				percent: 0
			} );
		}, [ activeListingTypeId ] );

		useEffect( function () {
			return function () {
				stopRequestedRef.current = true;
			};
		}, [] );

		function exportCsv() {
			adminRequest( 'export_listings_csv', { listing_type_id: activeListingTypeId } ).then( function (result) {
				downloadFile( result );
				setMessageType( 'success' );
				setMessage( 'CSV export generated.' );
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function exportStructure() {
			adminRequest( 'export_structure_json', {} ).then( function (result) {
				downloadFile( result );
				setMessageType( 'success' );
				setMessage( 'Structure export generated.' );
			} ).catch( function ( error ) {
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function autoMapHeaders( headers ) {
			var suggested = {
				title: findBestHeader( headers, [ 'title', 'name', 'listing_title' ] ),
				latitude: findBestHeader( headers, [ 'latitude', 'lat', 'y' ] ),
				longitude: findBestHeader( headers, [ 'longitude', 'lng', 'lon', 'long', 'x' ] ),
				address: findBestHeader( headers, [ 'address', 'location', 'street_address' ] ),
				fields: {},
				taxonomies: {
					category: '',
					location: '',
					tag: ''
				}
			};

			listingTypeFields.forEach( function ( field ) {
				var fieldLabel = normalizeHeader( field.label || '' );
				var fieldKey = normalizeHeader( field.field_key || '' );
				var suggestion = findBestHeader( headers, [ fieldKey, fieldLabel ] );
				if ( suggestion ) {
					suggested.fields[ String( field.id ) ] = suggestion;
				}
			} );

			taxonomyTypes.forEach( function ( taxonomy ) {
				var key = String( taxonomy.key || '' );
				if ( !key ) {
					return;
				}

				var aliases = [ key, key + 's', String( taxonomy.label || '' ) ];
				if ( key === 'category' ) {
					aliases.push( 'categories' );
				} else if ( key === 'location' ) {
					aliases.push( 'locations' );
				} else if ( key === 'tag' ) {
					aliases.push( 'tags' );
				}

				var suggestion = findBestHeader( headers, aliases );
				if ( suggestion ) {
					suggested.taxonomies[ key ] = suggestion;
				}
			} );

			setMapping( suggested );
		}

		function onCsvSelected( event ) {
			var file = event.target.files && event.target.files[ 0 ] ? event.target.files[ 0 ] : null;
			setCsvFile( file );
			setImportResults( null );
			setImportSessionId( '' );
			setProgress( {
				total_rows: 0,
				processed_rows: 0,
				imported: 0,
				skipped: 0,
				failed: 0,
				percent: 0
			} );

			if ( !file ) {
				setCsvHeaders( [] );
				return;
			}

			extractCsvHeaders( file ).then( function (headers) {
				setCsvHeaders( headers );
				autoMapHeaders( headers );
				setMessageType( 'info' );
				setMessage( 'CSV headers detected. Review mappings and run import.' );
			} ).catch( function ( error ) {
				setCsvHeaders( [] );
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function updateCoreMapping( key, value ) {
			setMapping( function ( prev ) {
				return Object.assign( {}, prev, ( function () {
					var next = {};
					next[ key ] = value;
					return next;
				} )() );
			} );
		}

		function updateFieldMapping( fieldId, value ) {
			setMapping( function ( prev ) {
				var nextFields = Object.assign( {}, prev.fields || {} );
				if ( value ) {
					nextFields[ String( fieldId ) ] = value;
				} else {
					delete nextFields[ String( fieldId ) ];
				}
				return Object.assign( {}, prev, { fields: nextFields } );
			} );
		}

		function updateTaxonomyMapping( taxonomyKey, value ) {
			setMapping( function ( prev ) {
				var nextTaxonomies = Object.assign(
					{
						category: '',
						location: '',
						tag: ''
					},
					prev.taxonomies || {}
				);
				nextTaxonomies[ String( taxonomyKey ) ] = value || '';
				return Object.assign( {}, prev, { taxonomies: nextTaxonomies } );
			} );
		}

		function setProgressFromPayload( payload ) {
			setProgress( {
				total_rows: toInt( payload.total_rows, 0 ),
				processed_rows: toInt( payload.processed_rows, 0 ),
				imported: toInt( payload.imported, 0 ),
				skipped: toInt( payload.skipped, 0 ),
				failed: toInt( payload.failed, 0 ),
				percent: Number( payload.percent || 0 )
			} );
		}

		function showImportCompletionToast( payload ) {
			var importedCount = toInt( payload && payload.imported, 0 );
			var skippedCount = toInt( payload && payload.skipped, 0 );
			var failedCount = toInt( payload && payload.failed, 0 );

			if ( failedCount > 0 ) {
				setMessageType( 'error' );
				setMessage(
					'Import completed with errors. Imported: ' + String( importedCount ) +
					', Skipped: ' + String( skippedCount ) +
					', Failed: ' + String( failedCount ) + '.'
				);
				return;
			}

			setMessageType( 'success' );
			setMessage(
				'Import completed successfully. Imported: ' + String( importedCount ) +
				', Skipped: ' + String( skippedCount ) +
				', Failed: ' + String( failedCount ) + '.'
			);
		}

		function refreshAfterImportToast() {
			window.setTimeout( function () {
				props.refresh();
			}, 900 );
		}

		useEffect( function () {
			if ( recoveryInitializedRef.current ) {
				return;
			}
			recoveryInitializedRef.current = true;

			if ( !activeImportSession || !activeImportSession.session_id ) {
				return;
			}

			var recoveredSessionId = String( activeImportSession.session_id );
			setImportSessionId( recoveredSessionId );
			setImportResults( null );
			setProgressFromPayload( activeImportSession.progress || {} );
			setMessageType( 'info' );
			setMessage( 'Recovered active import session from server. Resuming...' );
			stopRequestedRef.current = false;
			setImporting( true );
			processChunkLoop( recoveredSessionId );
		}, [ activeImportSession ] );

		function processChunkLoop( sessionId ) {
			if ( !sessionId ) {
				setImporting( false );
				return;
			}
			if ( stopRequestedRef.current ) {
				setImporting( false );
				return;
			}

			adminRequest( 'import_csv_process_chunk', { session_id: sessionId, chunk_size: 200 } ).then( function (response) {
				var nextProgress = response.progress || {};
				setProgressFromPayload( nextProgress );

				if ( response.done ) {
					setImporting( false );
					setImportSessionId( '' );
					setImportResults( {
						imported: toInt( nextProgress.imported, 0 ),
						skipped: toInt( nextProgress.skipped, 0 ),
						failed: toInt( nextProgress.failed, 0 )
					} );
					showImportCompletionToast( nextProgress );
					refreshAfterImportToast();
					return;
				}

				window.setTimeout( function () {
					processChunkLoop( sessionId );
				}, 40 );
			} ).catch( function ( error ) {
				setImporting( false );
				setImportSessionId( '' );
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function runImport() {
			if ( importing ) {
				return;
			}
			if ( importSessionId ) {
				stopRequestedRef.current = false;
				setImporting( true );
				processChunkLoop( importSessionId );
				return;
			}
			if ( !activeListingTypeId ) {
				setMessageType( 'error' );
				setMessage( 'Select a listing type before importing.' );
				return;
			}
			if ( !csvFile ) {
				setMessageType( 'error' );
				setMessage( 'Select a CSV file to import.' );
				return;
			}
			if ( !mapping.title ) {
				setMessageType( 'error' );
				setMessage( 'Map a title column before importing.' );
				return;
			}

			stopRequestedRef.current = false;
			setImporting( true );
			adminUploadRequest(
				'import_csv_prepare',
				{
					listing_type_id: activeListingTypeId,
					mapping: mapping,
					options: {
						dedupe_field_id: dedupeFieldId
					}
				},
				{
					csv_file: csvFile
				}
			).then( function ( result ) {
				var sessionId = String( result.session_id || '' );
				var initialProgress = result.progress || {};
				setImportSessionId( sessionId );
				setProgressFromPayload( initialProgress );

				if ( result.done ) {
					setImporting( false );
					setImportSessionId( '' );
					setImportResults( {
						imported: toInt( initialProgress.imported, 0 ),
						skipped: toInt( initialProgress.skipped, 0 ),
						failed: toInt( initialProgress.failed, 0 )
					} );
					showImportCompletionToast( initialProgress );
					refreshAfterImportToast();
					return;
				}

				setMessageType( 'info' );
				setMessage( 'Import started. Processing in background chunks...' );
				processChunkLoop( sessionId );
			} ).catch( function ( error ) {
				setImporting( false );
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function cancelImport() {
			stopRequestedRef.current = true;
			var sessionId = importSessionId;
			if ( !sessionId ) {
				setImporting( false );
				return;
			}

			adminRequest( 'import_csv_cancel', { session_id: sessionId } ).then( function () {
				setImporting( false );
				setImportSessionId( '' );
				setProgress( {
					total_rows: 0,
					processed_rows: 0,
					imported: 0,
					skipped: 0,
					failed: 0,
					percent: 0
				} );
				setMessageType( 'info' );
				setMessage( 'Import canceled.' );
			} ).catch( function ( error ) {
				setImporting( false );
				setMessageType( 'error' );
				setMessage( error.message );
			} );
		}

		function mappingRow( label, value, onChange ) {
			return h(
				'div',
				{ className: 'mm-import-row' },
				h( 'label', { className: 'mm-label' }, label ),
				h(
					'select',
					{
						className: 'mm-select',
						value: value || '',
						onChange: function (event) {
							onChange( event.target.value );
						}
					},
					csvOptions
				)
			);
		}

		var mappedFieldCount = Object.keys( mapping.fields || {} ).length;
		var mappedTaxonomyCount = taxonomyTypes.reduce( function ( count, taxonomy ) {
			var key = String( taxonomy.key || '' );
			var selected = key && mapping.taxonomies ? String( mapping.taxonomies[ key ] || '' ) : '';
			return count + ( selected ? 1 : 0 );
		}, 0 );
		var csvFileName = csvFile && csvFile.name ? csvFile.name : '';

		return h(
			Fragment,
			null,
			h( SectionHeading, { title: 'Import / Export' } ),
			h( Notice, { message: message, type: messageType, onDismiss: function () { setMessage( '' ); } } ),
			h(
				'div',
				{ className: 'mm-card mm-screen-shell' },
				h(
					'div',
					{ className: 'mm-screen-toolbar' },
					h(
						'div',
						{ className: 'mm-screen-toolbar-main' },
						h( 'h3', null, 'Data Portability' ),
						h( 'p', { className: 'description' }, 'Move listings and structure safely with export and chunked import tools.' )
					),
					h(
						'div',
						{ className: 'mm-kpi-row' },
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( csvHeaders.length ) ), h( 'span', null, 'CSV Headers' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( mappedFieldCount ) ), h( 'span', null, 'Mapped Fields' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( mappedTaxonomyCount ) ), h( 'span', null, 'Mapped Taxonomies' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( progress.percent || 0 ) + '%' ), h( 'span', null, 'Progress' ) ),
						h( 'div', { className: 'mm-kpi' }, h( 'strong', null, String( progress.imported || 0 ) ), h( 'span', null, 'Imported Rows' ) )
					)
				),
			),
			h(
				'div',
				{ className: 'mm-two-col mm-screen-two-col' },
				h(
					'div',
					{ className: 'mm-card mm-export-card' },
					h( 'h3', null, 'CSV Export' ),
					h( 'p', { className: 'description' }, 'Export listing records for backup or migration.' ),
					h( 'label', { className: 'mm-label' }, 'Listing type' ),
					h(
						'select',
						{
							className: 'mm-select',
							value: activeListingTypeId,
							onChange: function (event) { return setActiveListingTypeId( toInt( event.target.value, 0 ) ); }
						},
						h( 'option', { value: 0 }, 'All listing types' ),
						listingTypes.map( function ( row ) {
							return h( 'option', { key: row.id, value: row.id }, row.name );
						} )
					),
					h(
						'div',
						{ className: 'mm-form-actions' },
						h( 'button', { className: 'button button-primary', type: 'button', onClick: exportCsv }, 'Export CSV' )
					)
				),
				h(
					'div',
					{ className: 'mm-card mm-export-card' },
					h( 'h3', null, 'Structure Export' ),
					h( 'p', { className: 'description' }, 'Export listing types, sections, fields, and maps as JSON.' ),
					h(
						'div',
						{ className: 'mm-form-actions' },
						h( 'button', { className: 'button button-primary', type: 'button', onClick: exportStructure }, 'Export JSON Structure' )
					)
				)
			),
			h(
				'div',
				{ className: 'mm-card mm-import-card' },
				h( 'h3', null, 'CSV Import' ),
				h( 'p', { className: 'description' }, 'Upload a CSV file, map columns to fields, then run import.' ),
					h(
						'div',
						{ className: 'mm-form-grid mm-grid-2' },
						h(
							'div',
							{ className: 'mm-field-block' },
							h( 'label', { className: 'mm-label' }, 'Target Listing Type' ),
							h(
								'select',
							{
								className: 'mm-select',
								value: activeListingTypeId,
								onChange: function (event) { return setActiveListingTypeId( toInt( event.target.value, 0 ) ); }
							},
							h( 'option', { value: 0 }, 'Select listing type' ),
							listingTypes.map( function ( row ) {
								return h( 'option', { key: row.id, value: row.id }, row.name );
							} )
						)
						),
						h(
							'div',
							{ className: 'mm-field-block' },
							h( 'label', { className: 'mm-label' }, 'CSV File' ),
							h( 'input', { className: 'mm-file-input', type: 'file', accept: '.csv,text/csv', onChange: onCsvSelected } ),
							h( 'p', { className: 'mm-field-hint' }, csvFileName ? ( 'Selected: ' + csvFileName ) : 'Upload a UTF-8 CSV with a header row.' )
						)
					),
					csvHeaders.length ? h(
						Fragment,
						null,
						h( 'h4', { className: 'mm-subheading' }, 'Column Mapping' ),
						h(
							'div',
							{ className: 'mm-form-grid mm-grid-2' },
							mappingRow( 'Title Column', mapping.title, function ( value ) { return updateCoreMapping( 'title', value ); } ),
							mappingRow( 'Latitude Column', mapping.latitude, function ( value ) { return updateCoreMapping( 'latitude', value ); } ),
							mappingRow( 'Longitude Column', mapping.longitude, function ( value ) { return updateCoreMapping( 'longitude', value ); } ),
							mappingRow( 'Address Column', mapping.address, function ( value ) { return updateCoreMapping( 'address', value ); } )
						),
						h( 'h4', { className: 'mm-subheading' }, 'Taxonomy Mapping' ),
						h(
							'div',
							{ className: 'mm-form-grid mm-grid-2' },
							taxonomyTypes.map( function ( taxonomy ) {
								var key = String( taxonomy.key || '' );
								if ( !key ) {
									return null;
								}

								return mappingRow(
									String( taxonomy.label || key ) + ' Column',
									( mapping.taxonomies && mapping.taxonomies[ key ] ) || '',
									function ( value ) {
										updateTaxonomyMapping( key, value );
									}
								);
							} )
						),
						h( 'h4', { className: 'mm-subheading' }, 'Field Mapping' ),
					h(
						'div',
						{ className: 'mm-import-fields' },
						listingTypeFields.length ? listingTypeFields.map( function ( field ) {
							return h(
								'div',
								{ className: 'mm-import-row', key: 'map-field-' + field.id },
								h( 'label', { className: 'mm-label' }, field.label + ' (' + field.field_key + ')' ),
								h(
									'select',
									{
										className: 'mm-select',
										value: ( mapping.fields && mapping.fields[ String( field.id ) ] ) || '',
										onChange: function (event) {
											updateFieldMapping( field.id, event.target.value );
										}
									},
									csvOptions
								)
							);
						} ) : h( 'p', null, 'No fields found for selected listing type.' )
					),
						h( 'h4', { className: 'mm-subheading' }, 'Duplicate Handling' ),
					h(
						'div',
						{ className: 'mm-import-row' },
						h( 'label', { className: 'mm-label' }, 'Unique Field (optional)' ),
						h(
							'select',
							{
								className: 'mm-select',
								value: dedupeFieldId,
								onChange: function (event) { return setDedupeFieldId( toInt( event.target.value, 0 ) ); }
							},
							h( 'option', { value: 0 }, 'No duplicate check' ),
							listingTypeFields.map( function ( field ) {
								return h( 'option', { key: 'dedupe-' + field.id, value: field.id }, field.label + ' (' + field.field_key + ')' );
							} )
						)
					)
				) : null,
				h(
					'div',
					{ className: 'mm-form-actions' },
					h(
						'button',
						{
							className: 'button button-primary',
							type: 'button',
							onClick: runImport,
							disabled: importing || ( !importSessionId && ( !csvFile || !csvHeaders.length ) )
						},
						importing ? 'Processing...' : ( importSessionId ? 'Resume Import' : 'Run Import' )
					),
					importing || importSessionId ? h(
						'button',
						{
							className: 'button',
							type: 'button',
							onClick: cancelImport
						},
						'Cancel'
					) : null
				),
				progress.total_rows > 0 ? h(
					'div',
					{ className: 'mm-progress-wrap' },
					h(
						'div',
						{ className: 'mm-progress-track' },
						h( 'div', { className: 'mm-progress-fill', style: { width: String( progress.percent || 0 ) + '%' } } )
					),
					h(
						'p',
						{ className: 'description' },
						'Processed ' + String( progress.processed_rows ) + ' of ' + String( progress.total_rows ) + ' rows (' + String( progress.percent ) + '%)'
					)
				) : null,
				importResults ? h(
					'div',
					{ className: 'mm-import-results' },
					h( 'strong', null, 'Results:' ),
					h( 'p', null, 'Imported: ' + String( importResults.imported || 0 ) ),
					h( 'p', null, 'Skipped: ' + String( importResults.skipped || 0 ) ),
					h( 'p', null, 'Failed: ' + String( importResults.failed || 0 ) )
				) : null
			)
		);
	}

		function DashboardScreen( props ) {
			var counts = props.counts || {};
			var maps = props.maps || [];

		return h(
			Fragment,
			null,
			h( SectionHeading, { title: 'Modal Maps Overview' } ),
			h(
				'div',
				{ className: 'mm-stats-grid' },
				h( 'div', { className: 'mm-stat' }, h( 'strong', null, String( counts.listing_types || 0 ) ), h( 'span', null, 'Listing Types' ) ),
				h( 'div', { className: 'mm-stat' }, h( 'strong', null, String( counts.sections || 0 ) ), h( 'span', null, 'Sections' ) ),
				h( 'div', { className: 'mm-stat' }, h( 'strong', null, String( counts.fields || 0 ) ), h( 'span', null, 'Fields' ) ),
				h( 'div', { className: 'mm-stat' }, h( 'strong', null, String( counts.listings || 0 ) ), h( 'span', null, 'Listings' ) ),
				h( 'div', { className: 'mm-stat' }, h( 'strong', null, String( counts.maps || 0 ) ), h( 'span', null, 'Maps' ) )
			),
			h(
				'div',
				{ className: 'mm-card' },
				h( 'h3', null, 'Map Shortcodes' ),
				maps.length ? h(
					'ul',
					null,
					maps.map( function ( map ) {
						return h( 'li', { key: map.id }, map.name + ': [modal_maps id="' + map.id + '"]' );
					} )
				) : h( 'p', null, 'No maps created yet.' )
				)
			);
		}

		function SettingsScreen() {
			var version = String( config.version || '1.0.0' );
			return h(
				Fragment,
				null,
				h( SectionHeading, { title: 'Support Us' } ),
				h(
					'div',
					{ className: 'mm-card mm-settings-card' },
					h( 'div', { className: 'mm-support-header' }, 'Support & Credits' ),
					h(
						'div',
						{ className: 'mm-support-body' },
						h(
							'div',
							{ className: 'mm-support-block' },
							h( 'h3', null, 'Created By' ),
							h(
								'p',
								null,
								h( 'strong', null, 'JustWPThings' ),
								' - ',
								h(
									'a',
									{
										href: 'https://justwpthings.com',
										target: '_blank',
										rel: 'noopener noreferrer'
									},
									'https://justwpthings.com'
								)
							)
						),
						h(
							'div',
							{ className: 'mm-support-block' },
							h( 'h3', null, 'Support Us' ),
							h(
								'p',
								null,
								'If you find this plugin useful, please consider ',
								h(
									'a',
									{
										href: 'https://justwpthings.com/donate/',
										target: '_blank',
										rel: 'noopener noreferrer'
									},
									'making a donation'
								),
								' to support further development and help make the plugin more sustainable.'
							)
						),
						h(
							'div',
							{ className: 'mm-support-block' },
							h( 'h3', null, 'Plugin Version' ),
							h( 'p', null, h( 'strong', null, 'Version: ' + version ) )
						)
					)
				)
			);
		}

		function App() {
		var _useState28 = useState( true );
		var loading = _useState28[ 0 ];
		var setLoading = _useState28[ 1 ];
		var _useState29 = useState( '' );
		var error = _useState29[ 0 ];
		var setError = _useState29[ 1 ];
		var _useState30 = useState( {
			listing_types: [],
			sections: [],
			fields: [],
			maps: [],
			counts: {},
			field_types: [ 'text' ],
			taxonomy_types: [],
			layouts: [ 'full', 'sidebar', 'floating' ]
		} );
		var bootstrap = _useState30[ 0 ];
		var setBootstrap = _useState30[ 1 ];

		function loadBootstrap() {
			setLoading( true );
			setError( '' );
			adminRequest( 'bootstrap', {} ).then( function ( result ) {
				setBootstrap( result || {} );
				setLoading( false );
			} ).catch( function ( err ) {
				setError( err.message );
				setLoading( false );
			} );
		}

		useEffect( function () {
			loadBootstrap();
		}, [] );

		if ( loading ) {
			return h( 'div', { className: 'mm-admin-shell' }, 'Loading Modal Maps admin data...' );
		}

		if ( error ) {
			return h(
				'div',
				{ className: 'mm-admin-shell' },
				h( Notice, { message: error, type: 'error', persistent: true } ),
				h( 'button', { type: 'button', className: 'button button-primary', onClick: loadBootstrap }, 'Retry' )
			);
		}

		var screen = config.screen || 'modal-maps';
		var commonProps = {
			refresh: loadBootstrap,
			listingTypes: bootstrap.listing_types || [],
			fields: bootstrap.fields || [],
			maps: bootstrap.maps || [],
			activeImportSession: bootstrap.active_import_session || null,
			counts: bootstrap.counts || {},
			fieldTypes: bootstrap.field_types || [ 'text' ],
			taxonomyTypes: bootstrap.taxonomy_types || [],
			layouts: bootstrap.layouts || [ 'full', 'sidebar', 'floating' ],
			routeContext: config.routeContext || {}
		};

		if ( screen === 'modal-maps-listing-types' ) {
			return h( ListingTypesScreen, commonProps );
		}
		if ( screen === 'modal-maps-fields' ) {
			return h( FieldsScreen, commonProps );
		}
		if ( screen === 'modal-maps-listings' ) {
			return h( ListingsScreen, commonProps );
		}
		if ( screen === 'modal-maps-taxonomies' ) {
			return h( ListingTaxonomiesScreen, commonProps );
		}
		if ( screen === 'modal-maps-maps' ) {
			return h( MapsScreen, commonProps );
		}
			if ( screen === 'modal-maps-import-export' ) {
				return h( ImportExportScreen, commonProps );
			}
			if ( screen === 'modal-maps-settings' ) {
				return h( SettingsScreen, commonProps );
			}

			return h( DashboardScreen, commonProps );
		}

	function mount() {
		var root = document.getElementById( 'modal-maps-admin-app' );
		if ( ! root ) {
			return;
		}
		wpElement.render( h( App ), root );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', mount );
	} else {
		mount();
	}
} )( window, document );
