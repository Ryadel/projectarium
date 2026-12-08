/**
 * Projectarium: "Project" panels of the block editor (no build step, wp.* globals).
 *
 * The panels edit the registered meta of the project (window.projectariumEditorData.fields) through the editor store,
 * so they are saved with the post by the REST API. Groups, controls and texts come from PHP (Fields::groups(),
 * Fields::ui()), the same that build the meta boxes of the classic editor. The pure logic is in `logic`, exported on
 * window.projectariumEditorLogic for the tests.
 */
( function ( window ) {
	'use strict';

	var logic = {
		/** Text with one entry per line → list of non-empty, trimmed entries. */
		linesToList: function ( text ) {
			return String( text || '' )
				.split( /\r\n|\r|\n/ )
				.map( function ( line ) {
					return line.trim();
				} )
				.filter( function ( line ) {
					return '' !== line;
				} );
		},

		/** List → text with one entry per line. */
		listToLines: function ( list ) {
			return Array.isArray( list ) ? list.join( '\n' ) : '';
		},

		/** Image treatment string with a token turned on or off, in the canonical order of the tokens. */
		toggleToken: function ( media, token, on, order ) {
			var tokens = String( media || '' ).split( /\s+/ ).filter( Boolean );
			tokens = tokens.filter( function ( t ) {
				return t !== token;
			} );
			if ( on ) {
				tokens.push( token );
			}
			return order
				.filter( function ( t ) {
					return -1 !== tokens.indexOf( t );
				} )
				.join( ' ' );
		},

		/** Whether a token is on. */
		hasToken: function ( media, token ) {
			return -1 !== String( media || '' ).split( /\s+/ ).indexOf( token );
		},

		/** Whether a field applies to a kind of project. */
		appliesTo: function ( field, kind ) {
			return !! field && ( 'any' === field.kind || field.kind === ( kind || 'product' ) );
		},

		/** A partial date (YYYY, YYYY-MM, YYYY-MM-DD) or ''. */
		isPartialDate: function ( value ) {
			return '' === value || /^\d{4}(-(0[1-9]|1[0-2])(-(0[1-9]|[12]\d|3[01]))?)?$/.test( value );
		},

		/** Label of a post for a token field: its title and its ID, so equal titles stay distinct. */
		tokenLabel: function ( post ) {
			var title = post && post.title ? post.title.rendered || post.title.raw || '' : '';
			title = String( title ).replace( /<[^>]*>/g, '' ).trim();
			return ( title || '#' + post.id ) + ' (#' + post.id + ')';
		},

		/** IDs from token labels "Title (#123)"; unknown tokens are dropped. */
		tokensToIds: function ( tokens ) {
			var ids = [];
			( tokens || [] ).forEach( function ( token ) {
				var match = /\(#(\d+)\)\s*$/.exec( String( 'object' === typeof token ? token.value : token ) );
				var id = match ? parseInt( match[ 1 ], 10 ) : 0;
				if ( id && -1 === ids.indexOf( id ) ) {
					ids.push( id );
				}
			} );
			return ids;
		},

		/** A list of link objects with one entry changed, added or removed. */
		updateList: function ( list, index, value ) {
			var copy = Array.isArray( list ) ? list.slice() : [];
			if ( null === value ) {
				copy.splice( index, 1 );
			} else if ( index >= copy.length ) {
				copy.push( value );
			} else {
				copy[ index ] = Object.assign( {}, copy[ index ], value );
			}
			return copy;
		},
	};

	window.projectariumEditorLogic = logic;


	/** Whether a field is shown: it applies to the kind, and the token of its `show_if` is on. */
	logic.isShown = function ( field, kind, get ) {
		if ( ! logic.appliesTo( field, kind ) ) {
			return false;
		}
		var showIf = field.ui && field.ui.show_if;
		return ! showIf || logic.hasToken( get( showIf[ 0 ] ), showIf[ 1 ] );
	};

	/** Options of a radio or select control: value => label → [ { label, value } ]. */
	logic.options = function ( options ) {
		return Object.keys( options || {} ).map( function ( value ) {
			return { label: options[ value ], value: value };
		} );
	};

	var wp = window.wp;
	var data = window.projectariumEditorData;
	if ( ! wp || ! wp.plugins || ! data ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var __ = wp.i18n.__;
	var c = wp.components;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var DocumentPanel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	// Title of a panel: the logo (css/admin.css) and "Projectarium ·" before the group title, as in the classic editor.
	// One element: the toggle of a panel is a flex container, separate children would lose the space between them.
	function brandTitle( title ) {
		return el(
			'span',
			{ className: 'projectarium-title' },
			el( 'span', { className: 'projectarium-brand' }, 'Projectarium', el( 'span', { 'aria-hidden': 'true' }, ' ·' ) ),
			' ' + title
		);
	}

	// A document panel whose controls are spaced evenly: they have no bottom margin of their own (__nextHasNoMarginBottom).
	function Panel( props ) {
		return el(
			DocumentPanel,
			{ name: props.name, title: brandTitle( props.title ), className: props.className },
			el( 'div', { className: 'projectarium-fields', style: { display: 'flex', flexDirection: 'column', gap: '16px' } }, props.children )
		);
	}
	var MediaUpload = ( wp.blockEditor && wp.blockEditor.MediaUpload ) || ( wp.editor && wp.editor.MediaUpload );
	var MediaUploadCheck = ( wp.blockEditor && wp.blockEditor.MediaUploadCheck ) || ( wp.editor && wp.editor.MediaUploadCheck );
	var F = data.fields;

	function useMeta() {
		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );
		var editPost = useDispatch( 'core/editor' ).editPost;
		return {
			get: function ( name ) {
				return meta[ F[ name ].key ];
			},
			set: function ( name, value ) {
				var change = {};
				change[ F[ name ].key ] = value;
				editPost( { meta: change } );
			},
		};
	}

	var common = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

	function help( text ) {
		return text ? el( 'p', { className: 'components-base-control__help' }, text ) : null;
	}

	function text( meta, name, ui, extra ) {
		return el( c.TextControl, Object.assign( {}, common, {
			label: ui.label,
			help: ui.help,
			placeholder: ui.placeholder,
			value: meta.get( name ) || '',
			onChange: function ( value ) {
				meta.set( name, value );
			},
		}, extra || {} ) );
	}

	function date( meta, name, ui ) {
		var value = meta.get( name ) || '';
		return text( meta, name, ui, {
			help: logic.isPartialDate( value ) ? __( 'YYYY, YYYY-MM or YYYY-MM-DD.', 'projectarium' ) : __( 'Not a valid date: it will not be saved.', 'projectarium' ),
			placeholder: 'YYYY-MM-DD',
		} );
	}

	/** Textarea editing a list, one entry per line; keeps the raw text while typing. */
	function Lines( props ) {
		var meta = props.meta;
		var list = meta.get( props.name ) || [];
		var state = useState( null );
		var draft = state[ 0 ];
		var setDraft = state[ 1 ];
		var shown = null !== draft && logic.linesToList( draft ).join( '\n' ) === list.join( '\n' ) ? draft : logic.listToLines( list );
		return el( c.TextareaControl, {
			__nextHasNoMarginBottom: true,
			label: props.ui.label,
			help: props.ui.help || __( 'One per line.', 'projectarium' ),
			value: shown,
			rows: 3,
			onChange: function ( value ) {
				setDraft( value );
				meta.set( props.name, logic.linesToList( value ) );
			},
		} );
	}

	/** One property of an object (or of an entry of a list): text, URL, textarea or checkbox. */
	function property( kind, label, value, onChange, propertyHelp ) {
		if ( 'boolean' === kind ) {
			return el( c.CheckboxControl, { __nextHasNoMarginBottom: true, label: label, checked: !! value, onChange: onChange } );
		}
		if ( 'textarea' === kind ) {
			return el( c.TextareaControl, { __nextHasNoMarginBottom: true, label: label, help: propertyHelp, value: value || '', onChange: onChange } );
		}
		return el( c.TextControl, Object.assign( {}, common, { label: label, help: propertyHelp, type: 'url' === kind ? 'url' : 'text', value: value || '', onChange: onChange } ) );
	}

	/** Object field: one control per property (a link: label, URL, new tab; the quote: text, author, role). */
	function ObjectFields( props ) {
		var meta = props.meta;
		var ui = props.ui;
		var kinds = F[ props.name ].properties || {};
		var value = Object.assign( {}, meta.get( props.name ) || {} );
		var controls = Object.keys( kinds ).map( function ( key ) {
			return el( Fragment, { key: key }, property( kinds[ key ], ( ui.properties || {} )[ key ] || key, value[ key ], function ( v ) {
				var next = Object.assign( {}, value );
				next[ key ] = v;
				meta.set( props.name, next );
			}, ( ui.property_help || {} )[ key ] ) );
		} );
		if ( ! ui.label ) {
			return el( Fragment, null, controls );
		}
		return el( 'fieldset', { className: 'projectarium-link' }, el( 'legend', null, ui.label ), controls );
	}

	/** List of objects (the official links: label, URL, type). */
	function ObjectList( props ) {
		var meta = props.meta;
		var ui = props.ui;
		var kinds = F[ props.name ].properties || {};
		var list = meta.get( props.name ) || [];
		var change = function ( index, value ) {
			meta.set( props.name, logic.updateList( list, index, value ) );
		};
		var empty = {};
		Object.keys( kinds ).forEach( function ( key ) {
			empty[ key ] = 'boolean' === kinds[ key ] ? false : '';
		} );
		return el(
			'div',
			{ className: 'projectarium-links' },
			el( 'p', { className: 'components-base-control__label' }, ui.label ),
			list.map( function ( entry, index ) {
				return el(
					'fieldset',
					{ key: index, className: 'projectarium-link' },
					Object.keys( kinds ).map( function ( key ) {
						return el( Fragment, { key: key }, property( kinds[ key ], ( ui.properties || {} )[ key ] || key, entry[ key ], function ( v ) {
							var part = {};
							part[ key ] = v;
							change( index, part );
						}, ( ui.property_help || {} )[ key ] ) );
					} ),
					el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { change( index, null ); } }, __( 'Remove link', 'projectarium' ) )
				);
			} ),
			el( c.Button, { variant: 'secondary', onClick: function () { change( list.length, empty ); } }, __( 'Add link', 'projectarium' ) )
		);
	}

	/** Token field of post IDs, with suggestions from a REST search. */
	function PostTokens( props ) {
		var meta = props.meta;
		var ids = meta.get( props.name ) || [];
		var postType = props.ui.post_type || 'post';
		var search = useState( '' );
		var found = useSelect(
			function ( select ) {
				var core = select( 'core' );
				var chosen = ids.length ? core.getEntityRecords( 'postType', postType, { include: ids, per_page: 100, context: 'view', _fields: 'id,title' } ) : [];
				var query = { per_page: 20, context: 'view', _fields: 'id,title', orderby: 'title', order: 'asc' };
				if ( search[ 0 ] ) {
					query.search = search[ 0 ];
				}
				return { chosen: chosen || [], suggestions: core.getEntityRecords( 'postType', postType, query ) || [] };
			},
			[ ids.join( ',' ), search[ 0 ] ]
		);
		var byId = {};
		found.chosen.forEach( function ( post ) {
			byId[ post.id ] = logic.tokenLabel( post );
		} );
		var currentId = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostId();
		}, [] );
		return el(
			Fragment,
			null,
			el( c.FormTokenField, {
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				label: props.ui.label,
				value: ids.map( function ( id ) {
					return byId[ id ] || '#' + id + ' (#' + id + ')';
				} ),
				suggestions: found.suggestions
					.filter( function ( post ) {
						return post.id !== currentId;
					} )
					.map( logic.tokenLabel ),
				onInputChange: function ( value ) {
					search[ 1 ]( value );
				},
				onChange: function ( tokens ) {
					meta.set( props.name, logic.tokensToIds( tokens ) );
				},
				__experimentalShowHowTo: false,
			} ),
			help( props.ui.help )
		);
	}

	/** Image picker storing an attachment ID. */
	function ImageField( props ) {
		var meta = props.meta;
		var id = meta.get( props.name ) || 0;
		var image = useSelect(
			function ( select ) {
				return id ? select( 'core' ).getMedia( id, { context: 'view' } ) : null;
			},
			[ id ]
		);
		return el(
			'div',
			{ className: 'projectarium-image' },
			el( 'p', { className: 'components-base-control__label' }, props.ui.label ),
			image && image.source_url && el( 'img', { src: image.media_details && image.media_details.sizes && image.media_details.sizes.medium ? image.media_details.sizes.medium.source_url : image.source_url, alt: '', style: { maxWidth: '100%', height: 'auto', display: 'block', marginBottom: '8px' } } ),
			el( MediaUploadCheck, null, el( MediaUpload, {
				allowedTypes: [ 'image' ],
				value: id,
				onSelect: function ( media ) {
					meta.set( props.name, media.id );
				},
				render: function ( o ) {
					return el( c.Button, { variant: 'secondary', onClick: o.open }, id ? __( 'Replace image', 'projectarium' ) : __( 'Choose image', 'projectarium' ) );
				},
			} ) ),
			id ? el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { meta.set( props.name, 0 ); } }, __( 'Remove image', 'projectarium' ) ) : null,
			help( props.ui.help )
		);
	}

	/** Primary type: one of the types assigned to the project (shown with two or more). */
	function PrimaryType( props ) {
		var meta = props.meta;
		var terms = useSelect( function ( select ) {
			var ids = select( 'core/editor' ).getEditedPostAttribute( data.typeRestBase ) || [];
			return ids.length ? select( 'core' ).getEntityRecords( 'taxonomy', data.typeTaxonomy, { include: ids, per_page: 100, context: 'view' } ) || [] : [];
		}, [] );
		if ( terms.length < 2 ) {
			return null;
		}
		return el( c.SelectControl, Object.assign( {}, common, {
			label: props.ui.label,
			help: props.ui.help,
			value: meta.get( props.name ) || 0,
			options: [ { label: props.ui.empty, value: 0 } ].concat(
				terms.map( function ( term ) {
					return { label: term.name, value: term.id };
				} )
			),
			onChange: function ( value ) {
				meta.set( props.name, parseInt( value, 10 ) || 0 );
			},
		} ) );
	}

	/** The control of a field, from its `ui` (Fields::ui() in PHP). */
	function control( meta, name ) {
		var ui = F[ name ].ui || {};
		var props = { key: name, meta: meta, name: name, ui: ui };
		var current = undefined === meta.get( name ) || null === meta.get( name ) ? F[ name ].default : meta.get( name );
		var set = function ( value ) {
			meta.set( name, value );
		};
		switch ( ui.control ) {
			case 'radio':
				return el( c.RadioControl, { key: name, label: ui.label, help: ui.help, selected: current, options: logic.options( ui.options ), onChange: set } );
			case 'select':
				return el( c.SelectControl, Object.assign( {}, common, { key: name, label: ui.label, help: ui.help, value: current, options: logic.options( ui.options ), onChange: set } ) );
			case 'primary_type':
				return el( PrimaryType, props );
			case 'date':
				return el( Fragment, { key: name }, date( meta, name, ui ) );
			case 'toggle':
				return el( c.ToggleControl, { key: name, __nextHasNoMarginBottom: true, label: ui.label, help: ui.help, checked: !! meta.get( name ), onChange: set } );
			case 'switch':
				return el( c.ToggleControl, {
					key: name,
					__nextHasNoMarginBottom: true,
					label: ui.label,
					help: ui.help,
					checked: ui.on === meta.get( name ),
					onChange: function ( on ) {
						meta.set( name, on ? ui.on : '' );
					},
				} );
			case 'tokens':
				var order = Object.keys( ui.options || {} );
				var value = meta.get( name ) || '';
				return el(
					Fragment,
					{ key: name },
					el( 'p', { className: 'components-base-control__label' }, ui.label ),
					order.map( function ( token ) {
						return el( c.CheckboxControl, {
							key: token,
							__nextHasNoMarginBottom: true,
							label: ui.options[ token ],
							checked: logic.hasToken( value, token ),
							onChange: function ( on ) {
								meta.set( name, logic.toggleToken( value, token, on, order ) );
							},
						} );
					} ),
					help( ui.help )
				);
			case 'textarea':
				return el( c.TextareaControl, { key: name, __nextHasNoMarginBottom: true, label: ui.label, help: ui.help, value: meta.get( name ) || '', rows: 3, onChange: set } );
			case 'url':
				return el( Fragment, { key: name }, text( meta, name, ui, { type: 'url' } ) );
			case 'image':
				return el( ImageField, props );
			case 'lines':
				return el( Lines, props );
			case 'object':
				return el( ObjectFields, props );
			case 'links':
				return el( ObjectList, props );
			case 'posts':
				return el( PostTokens, props );
			default:
				return el( Fragment, { key: name }, text( meta, name, ui ) );
		}
	}

	function ProjectPanels() {
		var meta = useMeta();
		var kind = meta.get( 'kind' ) || 'product';
		return el(
			Fragment,
			null,
			data.groups.map( function ( group ) {
				var names = data.order.filter( function ( name ) {
					return F[ name ].ui && group.id === F[ name ].ui.group && logic.isShown( F[ name ], kind, meta.get );
				} );
				if ( ! names.length ) {
					return null;
				}
				return el(
					Panel,
					{ key: group.id, name: 'projectarium-' + group.id, title: group.title, className: 'projectarium-panel' },
					names.map( function ( name ) {
						return control( meta, name );
					} )
				);
			} )
		);
	}

	wp.plugins.registerPlugin( 'projectarium-project', {
		render: function () {
			var postType = useSelect( function ( select ) {
				return select( 'core/editor' ).getCurrentPostType();
			}, [] );
			return postType === data.postType ? el( ProjectPanels ) : null;
		},
	} );
} )( window );
