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
