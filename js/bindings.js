/**
 * Projectarium: editor side of the block bindings source `projectarium/field` and the Query Loop variation
 * "Projects" (no build step, wp.* globals). Data from PHP in window.projectariumBindings.
 */
( function ( wp, data ) {
	'use strict';

	if ( ! wp || ! data ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var coreStore = 'core';

	/**
	 * Pure logic, exported for the tests.
	 */
	var logic = {
		/**
		 * The field with a key.
		 *
		 * @param {string} key Field key.
		 * @return {Object|undefined} { key, label, type, metaKey }.
		 */
		field: function ( key ) {
			return data.fields.filter( function ( f ) {
				return f.key === key;
			} )[ 0 ];
		},

		/**
		 * Value of a field for a project record (edited meta first, then the values computed by the server).
		 *
		 * @param {Object} field     Field.
		 * @param {Object} record    Edited entity record, or null.
		 * @param {string} attribute Bound attribute.
		 * @return {*} Value; the label as a placeholder for text attributes without a value.
		 */
		value: function ( field, record, attribute ) {
			var value;
			if ( record ) {
				if ( field.metaKey && record.meta && 'string' === typeof record.meta[ field.metaKey ] && '' !== record.meta[ field.metaKey ] ) {
					value = record.meta[ field.metaKey ];
				} else if ( record[ data.restKey ] && undefined !== record[ data.restKey ][ field.key ] ) {
					value = record[ data.restKey ][ field.key ];
				}
			}
			if ( 'id' === attribute ) {
				return value ? Number( value ) : undefined;
			}
			if ( undefined === value || '' === value ) {
				return 'url' === attribute ? '' : field.label;
			}
			return value;
		},

		/**
		 * Whether a binding can be edited from the block: a simple text field of the project being edited, not in a
		 * Query Loop.
		 *
		 * @param {Object}  field   Field.
		 * @param {Object}  context Block context.
		 * @param {boolean} canEdit Whether the user can edit the project.
		 * @return {boolean} Editable.
		 */
		editable: function ( field, context, canEdit ) {
			if ( ! field || ! field.metaKey || ! context || context.query || context.queryId ) {
				return false;
			}
			return data.postType === context.postType && !! context.postId && !! canEdit;
		},

		/**
		 * The fields offered in the bindings panel: only for projects.
		 *
		 * @param {Object} context Block context.
		 * @return {Object[]} { label, type, args: { key } }.
		 */
		fieldsList: function ( context ) {
			if ( ! context || data.postType !== context.postType ) {
				return [];
			}
			return data.fields.map( function ( f ) {
				return { label: f.label, type: f.type, args: { key: f.key } };
			} );
		},

		/**
		 * Meta query arguments of the variation, added to the `query` attribute of the Query Loop.
		 *
		 * @param {Object} query  Current query attribute.
		 * @param {Object} change { projectariumKind?, projectariumStatus?, projectariumFeatured? }.
		 * @return {Object} New query attribute.
		 */
		query: function ( query, change ) {
			return Object.assign( {}, query, change );
		},
	};

	if ( wp.blocks.registerBlockBindingsSource ) {
		wp.blocks.registerBlockBindingsSource( {
			name: data.source,
			label: __( 'Project field', 'projectarium' ),
			usesContext: [ 'postId', 'postType' ],
			getValues: function ( args ) {
				var context = args.context || {};
				var record = null;
				if ( context.postId && data.postType === context.postType ) {
					record = args.select( coreStore ).getEditedEntityRecord( 'postType', context.postType, context.postId );
				}
				var values = {};
				Object.keys( args.bindings ).forEach( function ( attribute ) {
					var binding = args.bindings[ attribute ];
					var field = logic.field( binding.args && binding.args.key );
					values[ attribute ] = field ? logic.value( field, record, attribute ) : ( binding.args && binding.args.key );
				} );
				return values;
			},
			setValues: function ( args ) {
				var context = args.context || {};
				var meta = {};
				Object.keys( args.bindings ).forEach( function ( attribute ) {
					var binding = args.bindings[ attribute ];
					var field = logic.field( binding.args && binding.args.key );
					if ( field && field.metaKey ) {
						meta[ field.metaKey ] = binding.newValue;
					}
				} );
				if ( Object.keys( meta ).length ) {
					args.dispatch( coreStore ).editEntityRecord( 'postType', context.postType, context.postId, { meta: meta } );
				}
			},
			canUserEditValue: function ( args ) {
				var context = args.context || {};
				var field = logic.field( args.args && args.args.key );
				var canEdit = !! context.postId && args.select( coreStore ).canUser( 'update', { kind: 'postType', name: context.postType, id: context.postId } );
				return logic.editable( field, context, canEdit );
			},
			getFieldsList: function ( args ) {
				return logic.fieldsList( args.context );
			},
		} );
	}

	// ---- Query Loop variation "Projects".
	var VARIATION = 'projectarium/projects';
	var bound = function ( key ) {
		return { metadata: { bindings: { content: { source: data.source, args: { key: key } } } } };
	};
	wp.blocks.registerBlockVariation( 'core/query', {
		name: VARIATION,
		title: __( 'Projects (Query Loop)', 'projectarium' ),
		description: __( 'Portfolio projects, laid out with any blocks. Filter by kind, status and featured projects.', 'projectarium' ),
		icon: 'portfolio',
		category: 'theme',
		keywords: [ 'portfolio', 'projects' ],
		isActive: [ 'namespace' ],
		scope: [ 'inserter' ],
		allowedControls: [ 'order', 'taxQuery', 'search' ],
		attributes: {
			namespace: VARIATION,
			query: {
				perPage: 9,
				pages: 0,
				offset: 0,
				postType: data.postType,
				order: 'desc',
				orderBy: 'date',
				author: '',
				search: '',
				exclude: [],
				sticky: '',
				inherit: false,
				projectariumKind: 'any',
				projectariumStatus: 'active',
				projectariumFeatured: false,
			},
		},
		innerBlocks: [
			[
				'core/post-template',
				{ layout: { type: 'grid', columnCount: 3 } },
				[
					[ 'core/post-featured-image', { isLink: true, aspectRatio: '16/9' } ],
					[ 'core/paragraph', Object.assign( { fontSize: 'small' }, bound( 'tag' ) ) ],
					[ 'core/post-title', { isLink: true, level: 3 } ],
					[ 'core/paragraph', bound( 'text' ) ],
				],
			],
			[ 'core/query-no-results', {}, [ [ 'core/paragraph', { content: __( 'No projects yet.', 'projectarium' ) } ] ] ],
		],
	} );

	var c = wp.components;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var withFilters = wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( 'core/query' !== props.name || VARIATION !== props.attributes.namespace ) {
				return el( BlockEdit, props );
			}
			var query = props.attributes.query || {};
			var set = function ( key ) {
				return function ( value ) {
					var change = {};
					change[ key ] = value;
					props.setAttributes( { query: logic.query( query, change ) } );
				};
			};
			return el(
				wp.element.Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Projects', 'projectarium' ) },
						el( c.SelectControl, {
							label: __( 'Kind', 'projectarium' ),
							value: query.projectariumKind || 'any',
							options: [
								{ label: __( 'Products and solutions', 'projectarium' ), value: 'any' },
								{ label: __( 'Products', 'projectarium' ), value: 'product' },
								{ label: __( 'Custom solutions', 'projectarium' ), value: 'solution' },
							],
							onChange: set( 'projectariumKind' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( c.SelectControl, {
							label: __( 'Status', 'projectarium' ),
							value: query.projectariumStatus || 'any',
							options: [
								{ label: __( 'Active', 'projectarium' ), value: 'active' },
								{ label: __( 'Past projects', 'projectarium' ), value: 'legacy' },
								{ label: __( 'All', 'projectarium' ), value: 'any' },
							],
							onChange: set( 'projectariumStatus' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( c.ToggleControl, {
							label: __( 'Featured only', 'projectarium' ),
							checked: !! query.projectariumFeatured,
							onChange: set( 'projectariumFeatured' ),
							__nextHasNoMarginBottom: true,
						} )
					)
				)
			);
		};
	}, 'withProjectariumQueryFilters' );
	wp.hooks.addFilter( 'editor.BlockEdit', 'projectarium/query-filters', withFilters );

	window.projectariumBindingsLogic = logic;
} )( window.wp, window.projectariumBindings );
