/**
 * Projectarium: editor side of the fallback blocks (no build step, wp.* globals).
 * Both blocks are dynamic: the editor shows the server rendering.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var useSelect = wp.data.useSelect;

	function TypeSelect( props ) {
		var types = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', 'projectarium_type', { per_page: 100, context: 'view' } );
		}, [] );
		var options = [ { label: __( 'All types', 'projectarium' ), value: '' } ];
		( types || [] ).forEach( function ( term ) {
			options.push( { label: term.name, value: term.slug } );
		} );
		return el( c.SelectControl, {
			label: __( 'Project type', 'projectarium' ),
			value: props.value,
			options: options,
			onChange: props.onChange,
			__nextHasNoMarginBottom: true,
		} );
	}

	wp.blocks.registerBlockType( 'projectarium/projects', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( value ) {
					var change = {};
					change[ key ] = value;
					props.setAttributes( change );
				};
			};
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Projects', 'projectarium' ) },
						el( c.SelectControl, {
							label: __( 'Kind', 'projectarium' ),
							value: a.kind,
							options: [
								{ label: __( 'Products and solutions', 'projectarium' ), value: 'any' },
								{ label: __( 'Products', 'projectarium' ), value: 'product' },
								{ label: __( 'Custom solutions', 'projectarium' ), value: 'solution' },
							],
							onChange: set( 'kind' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( c.SelectControl, {
							label: __( 'Status', 'projectarium' ),
							value: a.status,
							options: [
								{ label: __( 'Active', 'projectarium' ), value: 'active' },
								{ label: __( 'Past projects', 'projectarium' ), value: 'legacy' },
								{ label: __( 'All', 'projectarium' ), value: 'any' },
							],
							onChange: set( 'status' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( TypeSelect, { value: a.type, onChange: set( 'type' ) } ),
						el( c.ToggleControl, {
							label: __( 'Featured only', 'projectarium' ),
							checked: a.featured,
							onChange: set( 'featured' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( c.RangeControl, {
							label: __( 'Number of projects', 'projectarium' ),
							value: a.number,
							min: 1,
							max: 100,
							onChange: set( 'number' ),
						} ),
						el( c.SelectControl, {
							label: __( 'Layout', 'projectarium' ),
							value: a.layout,
							options: [
								{ label: __( 'Grid', 'projectarium' ), value: 'grid' },
								{ label: __( 'List', 'projectarium' ), value: 'list' },
							],
							onChange: set( 'layout' ),
							__nextHasNoMarginBottom: true,
						} ),
						'grid' === a.layout &&
							el( c.RangeControl, {
								label: __( 'Columns', 'projectarium' ),
								value: a.columns,
								min: 2,
								max: 4,
								onChange: set( 'columns' ),
							} ),
						el( c.ToggleControl, {
							label: __( 'Show images', 'projectarium' ),
							checked: a.showImage,
							onChange: set( 'showImage' ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el( ServerSideRender, { block: 'projectarium/projects', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );

	/**
	 * Edit function of a block about one project: a project chooser ("the current project" by default, which is the
	 * project being edited or the one of the Query Loop item) and the server rendering.
	 *
	 * @param {string}   name     Block name.
	 * @param {string}   title    Block title, for the placeholders.
	 * @param {string}   empty    Text when the project has nothing to show.
	 * @param {Function} controls Extra controls: ( attributes, setAttributes ) => elements.
	 * @return {Function} Edit component.
	 */
	function projectBlock( name, title, empty, controls ) {
		return function ( props ) {
			var postId = props.context && props.context.postId;
			var postType = props.context && props.context.postType;
			var projects = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'postType', 'projectarium', { per_page: 100, context: 'view', _fields: 'id,title' } );
			}, [] );
			var options = [ { label: __( 'The current project', 'projectarium' ), value: 0 } ];
			( projects || [] ).forEach( function ( project ) {
				options.push( { label: project.title.rendered || '#' + project.id, value: project.id } );
			} );
			var id = props.attributes.projectId || ( 'projectarium' === postType ? postId : 0 );
			var attributes = Object.assign( {}, props.attributes, { projectId: id } );
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Project', 'projectarium' ) },
						el( c.SelectControl, {
							label: __( 'Project', 'projectarium' ),
							value: props.attributes.projectId,
							options: options,
							onChange: function ( value ) {
								props.setAttributes( { projectId: parseInt( value, 10 ) || 0 } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						controls ? controls( props.attributes, props.setAttributes ) : null
					)
				),
				id
					? el( ServerSideRender, {
							block: name,
							attributes: attributes,
							EmptyResponsePlaceholder: function () {
								return el( c.Placeholder, { label: title }, empty );
							},
					  } )
					: el( c.Placeholder, { label: title }, __( 'Choose a project in the block settings.', 'projectarium' ) )
			);
		};
	}

	wp.blocks.registerBlockType( 'projectarium/project-details', {
		edit: projectBlock( 'projectarium/project-details', __( 'Project Details', 'projectarium' ), __( 'This project has no details yet.', 'projectarium' ) ),
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'projectarium/project-links', {
		edit: projectBlock( 'projectarium/project-links', __( 'Project Links', 'projectarium' ), __( 'This project has no link buttons yet.', 'projectarium' ), function ( a, set ) {
			return el( c.SelectControl, {
				label: __( 'Show', 'projectarium' ),
				value: { actions: 'all', links: 'buttons' }[ a.show ] || a.show,
				options: [
					{ label: __( 'Link buttons and trial', 'projectarium' ), value: 'all' },
					{ label: __( 'Link buttons only', 'projectarium' ), value: 'buttons' },
					{ label: __( 'Trial only', 'projectarium' ), value: 'trial' },
				],
				onChange: function ( value ) {
					set( { show: value } );
				},
				__nextHasNoMarginBottom: true,
			} );
		} ),
		save: function () {
			return null;
		},
	} );

	/**
	 * A multiple choice of projects or clients, by name, kept as IDs in the chosen order.
	 *
	 * @param {Object}   props          Properties.
	 * @param {string}   props.kind     postType or taxonomy.
	 * @param {string}   props.name     projectarium or projectarium_client.
	 * @param {string}   props.label    Label.
	 * @param {number[]} props.value    Chosen IDs.
	 * @param {Function} props.onChange Receives the IDs.
	 * @return {Object} Element.
	 */
	function ChooseMany( props ) {
		var records = useSelect(
			function ( select ) {
				return select( 'core' ).getEntityRecords( props.kind, props.name, { per_page: 100, context: 'view' } );
			},
			[ props.kind, props.name ]
		);
		var label = function ( record ) {
			var text = record.title ? record.title.rendered : record.name;
			return ( text || '#' + record.id ) + ' (#' + record.id + ')';
		};
		var byId = {};
		var byLabel = {};
		( records || [] ).forEach( function ( record ) {
			byId[ record.id ] = label( record );
			byLabel[ label( record ) ] = record.id;
		} );
		return el( c.FormTokenField, {
			label: props.label,
			value: ( props.value || [] ).map( function ( id ) {
				return byId[ id ] || '#' + id;
			} ),
			suggestions: Object.keys( byLabel ),
			onChange: function ( tokens ) {
				props.onChange(
					tokens
						.map( function ( token ) {
							var match = /#(\d+)\)?$/.exec( token );
							return byLabel[ token ] || ( match ? parseInt( match[ 1 ], 10 ) : 0 );
						} )
						.filter( function ( id ) {
							return id > 0;
						} )
				);
			},
			__experimentalExpandOnFocus: true,
			__nextHasNoMarginBottom: true,
		} );
	}

	/**
	 * "Copy HTML": asks the server for the static HTML of the wall (inline styles, absolute addresses) and copies it;
	 * where the browser does not allow copying, shows it in a window to copy by hand.
	 *
	 * @param {Object} props            Properties.
	 * @param {Object} props.attributes Block attributes.
	 * @return {Object} Element.
	 */
	function CopyHtml( props ) {
		var state = wp.element.useState( null );
		var busy = wp.element.useState( false );
		var notices = wp.data.dispatch( 'core/notices' );
		var copy = function () {
			busy[ 1 ]( true );
			wp.apiFetch( { path: '/projectarium/v1/logo-wall-html', method: 'POST', data: { attributes: props.attributes } } )
				.then( function ( response ) {
					var html = response && response.html ? response.html : '';
					if ( ! html ) {
						notices.createNotice( 'warning', __( 'No logos to copy.', 'projectarium' ), { type: 'snackbar' } );
						return;
					}
					var done = function () {
						notices.createNotice( 'success', __( 'HTML copied.', 'projectarium' ), { type: 'snackbar' } );
					};
					if ( window.navigator.clipboard && window.isSecureContext ) {
						return window.navigator.clipboard.writeText( html ).then( done, function () {
							state[ 1 ]( html );
						} );
					}
					state[ 1 ]( html );
				} )
				.catch( function ( error ) {
					notices.createNotice( 'error', ( error && error.message ) || __( 'The HTML could not be made.', 'projectarium' ), { type: 'snackbar' } );
				} )
				.finally( function () {
					busy[ 1 ]( false );
				} );
		};
		return el(
			wp.element.Fragment,
			null,
			el( c.Button, { variant: 'secondary', onClick: copy, isBusy: busy[ 0 ], disabled: busy[ 0 ] }, __( 'Copy HTML', 'projectarium' ) ),
			el( 'p', { className: 'components-base-control__help' }, __( 'Static HTML with inline styles, for other sites and newsletters: no scrolling, the grey logos stay grey.', 'projectarium' ) ),
			null !== state[ 0 ] &&
				el(
					c.Modal,
					{
						title: __( 'Copy HTML', 'projectarium' ),
						onRequestClose: function () {
							state[ 1 ]( null );
						},
					},
					el( c.TextareaControl, {
						label: __( 'Select the HTML and copy it.', 'projectarium' ),
						value: state[ 0 ],
						rows: 12,
						readOnly: true,
						onChange: function () {},
						onFocus: function ( event ) {
							event.target.select();
						},
						__nextHasNoMarginBottom: true,
					} )
				)
		);
	}

	wp.blocks.registerBlockType( 'projectarium/logo-wall', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( value ) {
					var change = {};
					change[ key ] = value;
					props.setAttributes( change );
				};
			};
			var technologies = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'taxonomy', 'projectarium_tag', { per_page: 100, context: 'view' } );
			}, [] );
			var techOptions = [ { label: __( 'All technologies', 'projectarium' ), value: '' } ];
			( technologies || [] ).forEach( function ( term ) {
				techOptions.push( { label: term.name, value: term.slug } );
			} );
			var sources = a.sources || [];
			var source = function ( name, label ) {
				return el( c.CheckboxControl, {
					key: name,
					label: label,
					checked: sources.indexOf( name ) >= 0,
					onChange: function ( on ) {
						var next = sources.filter( function ( s ) {
							return s !== name;
						} );
						if ( on ) {
							next.push( name );
						}
						props.setAttributes( { sources: next } );
					},
					__nextHasNoMarginBottom: true,
				} );
			};
			var chosen = ( a.include || [] ).length + ( a.includeClients || [] ).length > 0;
			var scroll = 'scroll' === a.mode;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Logos', 'projectarium' ) },
						el( 'p', { className: 'components-base-control__help' }, __( 'Clients and projects with a logo and "Show in logo walls" on.', 'projectarium' ) ),
						! chosen && el( 'fieldset', { className: 'projectarium-sources' }, el( 'legend', null, __( 'Show', 'projectarium' ) ), source( 'clients', __( 'Clients', 'projectarium' ) ), source( 'solutions', __( 'Custom solutions', 'projectarium' ) ), source( 'products', __( 'Products', 'projectarium' ) ) ),
						! chosen && el( TypeSelect, { value: a.type, onChange: set( 'type' ) } ),
						! chosen &&
							el( c.SelectControl, {
								label: __( 'Technology', 'projectarium' ),
								value: a.technology,
								options: techOptions,
								onChange: set( 'technology' ),
								__nextHasNoMarginBottom: true,
							} ),
						el( c.SelectControl, {
							label: __( 'Status', 'projectarium' ),
							value: a.status,
							options: [
								{ label: __( 'All', 'projectarium' ), value: 'any' },
								{ label: __( 'Active', 'projectarium' ), value: 'active' },
								{ label: __( 'Past projects', 'projectarium' ), value: 'legacy' },
							],
							onChange: set( 'status' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ChooseMany, { kind: 'taxonomy', name: 'projectarium_client', label: __( 'Only these clients', 'projectarium' ), value: a.includeClients, onChange: set( 'includeClients' ) } ),
						el( ChooseMany, { kind: 'postType', name: 'projectarium', label: __( 'Only these projects', 'projectarium' ), value: a.include, onChange: set( 'include' ) } ),
						el( c.SelectControl, {
							label: __( 'Order', 'projectarium' ),
							value: a.orderby,
							options: [
								{ label: __( 'Newest first', 'projectarium' ), value: 'date' },
								{ label: __( 'Name', 'projectarium' ), value: 'name' },
								{ label: __( 'Order attribute of the projects', 'projectarium' ), value: 'menu_order' },
								{ label: __( 'Random', 'projectarium' ), value: 'random' },
								{ label: __( 'As chosen', 'projectarium' ), value: 'include' },
							],
							onChange: set( 'orderby' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( c.RangeControl, {
							label: __( 'Maximum number (0 = all)', 'projectarium' ),
							value: a.number,
							min: 0,
							max: 60,
							onChange: set( 'number' ),
						} ),
						el( c.SelectControl, {
							label: __( 'Project without a logo', 'projectarium' ),
							value: a.missing,
							options: [
								{ label: __( 'Not shown', 'projectarium' ), value: 'hide' },
								{ label: __( 'Use its main image', 'projectarium' ), value: 'image' },
							],
							onChange: set( 'missing' ),
							__nextHasNoMarginBottom: true,
						} )
					),
					el(
						c.PanelBody,
						{ title: __( 'Layout', 'projectarium' ) },
						el( c.SelectControl, {
							label: __( 'Mode', 'projectarium' ),
							value: a.mode,
							options: [
								{ label: __( 'Grid', 'projectarium' ), value: 'static' },
								{ label: __( 'Scrolling', 'projectarium' ), value: 'scroll' },
							],
							onChange: set( 'mode' ),
							__nextHasNoMarginBottom: true,
						} ),
						! scroll && el( c.RangeControl, { label: __( 'Logos per row', 'projectarium' ), value: a.columns, min: 2, max: 12, onChange: set( 'columns' ) } ),
						scroll && el( c.RangeControl, { label: __( 'Speed (pixels per second)', 'projectarium' ), value: a.speed, min: 5, max: 200, onChange: set( 'speed' ) } ),
						scroll && el( c.RangeControl, { label: __( 'Rows', 'projectarium' ), value: a.rows, min: 1, max: 3, onChange: set( 'rows' ) } ),
						scroll &&
							el( c.SelectControl, {
								label: __( 'Direction', 'projectarium' ),
								value: a.direction,
								options: [
									{ label: __( 'To the left', 'projectarium' ), value: 'left' },
									{ label: __( 'To the right', 'projectarium' ), value: 'right' },
									{ label: __( 'Rows in turn', 'projectarium' ), value: 'alternate' },
								],
								onChange: set( 'direction' ),
								__nextHasNoMarginBottom: true,
							} ),
						scroll && el( c.ToggleControl, { label: __( 'Pause under the mouse', 'projectarium' ), checked: a.pause, onChange: set( 'pause' ), __nextHasNoMarginBottom: true } ),
						el( c.RangeControl, { label: __( 'Height (pixels)', 'projectarium' ), help: __( 'The height of a square logo; wider logos are lower.', 'projectarium' ), value: a.height, min: 16, max: 160, onChange: set( 'height' ) } ),
						el( c.RangeControl, { label: __( 'Normalization (%)', 'projectarium' ), help: __( '0: same height. 50: same area, so wide and square logos look alike.', 'projectarium' ), value: a.normalize, min: 0, max: 100, step: 5, onChange: set( 'normalize' ) } ),
						el( c.RangeControl, { label: __( 'Spacing (pixels)', 'projectarium' ), value: a.gap, min: 0, max: 120, onChange: set( 'gap' ) } ),
						el( c.SelectControl, {
							label: __( 'Colour', 'projectarium' ),
							value: a.color,
							options: [
								{ label: __( 'Original', 'projectarium' ), value: 'original' },
								{ label: __( 'Grey, colour on hover', 'projectarium' ), value: 'grey' },
								{ label: __( 'One colour, dark', 'projectarium' ), value: 'dark' },
								{ label: __( 'One colour, light', 'projectarium' ), value: 'light' },
							],
							onChange: set( 'color' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( c.TextControl, { label: __( 'Title', 'projectarium' ), value: a.title, onChange: set( 'title' ), __nextHasNoMarginBottom: true } ),
						el( c.ToggleControl, { label: __( 'Names under the logos', 'projectarium' ), checked: a.caption, onChange: set( 'caption' ), __nextHasNoMarginBottom: true } ),
						el( c.ToggleControl, {
							label: __( 'Links', 'projectarium' ),
							help: __( 'To the project page and to the client website.', 'projectarium' ),
							checked: 'none' !== a.link,
							onChange: function ( on ) {
								props.setAttributes( { link: on ? 'auto' : 'none' } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						'none' !== a.link && el( c.ToggleControl, { label: __( 'Open in a new tab', 'projectarium' ), checked: a.newTab, onChange: set( 'newTab' ), __nextHasNoMarginBottom: true } )
					),
					el( c.PanelBody, { title: __( 'Copy HTML', 'projectarium' ), initialOpen: false }, el( CopyHtml, { attributes: a } ) )
				),
				el( ServerSideRender, {
					block: 'projectarium/logo-wall',
					attributes: a,
					EmptyResponsePlaceholder: function () {
						return el( c.Placeholder, { icon: 'images-alt2', label: __( 'Logo Wall', 'projectarium' ) }, __( 'No logos yet: add a logo to the clients (Projects > Clients) or to the projects (Card panel), or show the main image of the projects without one.', 'projectarium' ) );
					},
				} )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'projectarium/project-list', {
		edit: projectBlock( 'projectarium/project-list', __( 'Project List', 'projectarium' ), __( 'This field is empty for this project.', 'projectarium' ), function ( a, set ) {
			return [
				el( c.SelectControl, {
					key: 'field',
					label: __( 'Field', 'projectarium' ),
					value: a.field,
					options: [
						{ label: __( 'Platforms', 'projectarium' ), value: 'platforms' },
						{ label: __( 'Technologies', 'projectarium' ), value: 'technologies' },
						{ label: __( 'Project types', 'projectarium' ), value: 'types' },
						{ label: __( 'Clients', 'projectarium' ), value: 'clients' },
						{ label: __( 'What we did', 'projectarium' ), value: 'deliverables' },
					],
					onChange: function ( value ) {
						set( { field: value } );
					},
					__nextHasNoMarginBottom: true,
				} ),
				el( c.SelectControl, {
					key: 'layout',
					label: __( 'Layout', 'projectarium' ),
					value: a.layout,
					options: [
						{ label: __( 'List', 'projectarium' ), value: 'list' },
						{ label: __( 'On one line', 'projectarium' ), value: 'inline' },
					],
					onChange: function ( value ) {
						set( { layout: value } );
					},
					__nextHasNoMarginBottom: true,
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );
} )( window.wp );
