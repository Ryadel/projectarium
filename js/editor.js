/**
 * Projectarium: "Project" panels of the block editor (no build step, wp.* globals).
 *
 * The panels edit the registered meta of the project (window.projectariumEditorData.fields) through the editor store,
 * so they are saved with the post by the REST API. The pure logic is in `logic`, exported on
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

	// A document panel whose controls are spaced evenly: they have no bottom margin of their own (__nextHasNoMarginBottom).
	function Panel( props ) {
		return el(
			DocumentPanel,
			{ name: props.name, title: props.title, className: props.className },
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

	function text( meta, name, label, help, extra ) {
		return el( c.TextControl, Object.assign( {}, common, {
			label: label,
			help: help,
			value: meta.get( name ) || '',
			onChange: function ( value ) {
				meta.set( name, value );
			},
		}, extra || {} ) );
	}

	function area( meta, name, label, help ) {
		return el( c.TextareaControl, {
			__nextHasNoMarginBottom: true,
			label: label,
			help: help,
			value: meta.get( name ) || '',
			rows: 3,
			onChange: function ( value ) {
				meta.set( name, value );
			},
		} );
	}

	function toggle( meta, name, label, help ) {
		return el( c.ToggleControl, {
			__nextHasNoMarginBottom: true,
			label: label,
			help: help,
			checked: !! meta.get( name ),
			onChange: function ( value ) {
				meta.set( name, value );
			},
		} );
	}

	function date( meta, name, label ) {
		var value = meta.get( name ) || '';
		return text( meta, name, label, logic.isPartialDate( value ) ? __( 'YYYY, YYYY-MM or YYYY-MM-DD.', 'projectarium' ) : __( 'Not a valid date: it will not be saved.', 'projectarium' ), { placeholder: 'YYYY-MM-DD' } );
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
			label: props.label,
			help: props.help || __( 'One per line.', 'projectarium' ),
			value: shown,
			rows: 3,
			onChange: function ( value ) {
				setDraft( value );
				meta.set( props.name, logic.linesToList( value ) );
			},
		} );
	}

	/** Object field made of label + URL (+ new tab). */
	function LinkFields( props ) {
		var meta = props.meta;
		var value = Object.assign( { label: '', url: '' }, meta.get( props.name ) || {} );
		var set = function ( key ) {
			return function ( v ) {
				var next = Object.assign( {}, value );
				next[ key ] = v;
				meta.set( props.name, next );
			};
		};
		return el(
			'fieldset',
			{ className: 'projectarium-link' },
			el( 'legend', null, props.label ),
			el( c.TextControl, Object.assign( {}, common, { label: __( 'Label', 'projectarium' ), value: value.label, onChange: set( 'label' ) } ) ),
			el( c.TextControl, Object.assign( {}, common, { label: __( 'URL', 'projectarium' ), type: 'url', value: value.url, onChange: set( 'url' ) } ) ),
			props.newTab &&
				el( c.CheckboxControl, { __nextHasNoMarginBottom: true, label: __( 'Open in a new tab', 'projectarium' ), checked: !! value.new_tab, onChange: set( 'new_tab' ) } )
		);
	}

	/** List of links (label, URL, type). */
	function LinkList( props ) {
		var meta = props.meta;
		var list = meta.get( 'links' ) || [];
		var change = function ( index, value ) {
			meta.set( 'links', logic.updateList( list, index, value ) );
		};
		return el(
			'div',
			{ className: 'projectarium-links' },
			el( 'p', { className: 'components-base-control__label' }, __( 'Official links', 'projectarium' ) ),
			list.map( function ( link, index ) {
				return el(
					'fieldset',
					{ key: index, className: 'projectarium-link' },
					el( c.TextControl, Object.assign( {}, common, { label: __( 'Label', 'projectarium' ), value: link.label || '', onChange: function ( v ) { change( index, { label: v } ); } } ) ),
					el( c.TextControl, Object.assign( {}, common, { label: __( 'URL', 'projectarium' ), type: 'url', value: link.url || '', onChange: function ( v ) { change( index, { url: v } ); } } ) ),
					el( c.TextControl, Object.assign( {}, common, { label: __( 'Type', 'projectarium' ), help: __( 'Optional, e.g. app-store, google-play, github.', 'projectarium' ), value: link.type || '', onChange: function ( v ) { change( index, { type: v } ); } } ) ),
					el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { change( index, null ); } }, __( 'Remove link', 'projectarium' ) )
				);
			} ),
			el( c.Button, { variant: 'secondary', onClick: function () { change( list.length, { label: '', url: '', type: '' } ); } }, __( 'Add link', 'projectarium' ) )
		);
	}

	/** Token field of post IDs, with suggestions from a REST search. */
	function PostTokens( props ) {
		var meta = props.meta;
		var ids = meta.get( props.name ) || [];
		var search = useState( '' );
		var found = useSelect(
			function ( select ) {
				var core = select( 'core' );
				var chosen = ids.length ? core.getEntityRecords( 'postType', props.postType, { include: ids, per_page: 100, context: 'view', _fields: 'id,title' } ) : [];
				var query = { per_page: 20, context: 'view', _fields: 'id,title', orderby: 'title', order: 'asc' };
				if ( search[ 0 ] ) {
					query.search = search[ 0 ];
				}
				return { chosen: chosen || [], suggestions: core.getEntityRecords( 'postType', props.postType, query ) || [] };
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
		return el( c.FormTokenField, {
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
			label: props.label,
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
		} );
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
			el( 'p', { className: 'components-base-control__label' }, props.label ),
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
			props.help && el( 'p', { className: 'components-base-control__help' }, props.help )
		);
	}

	/** Primary type: one of the types assigned to the project. */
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
			label: __( 'Primary type', 'projectarium' ),
			help: __( 'The type shown on the page of the project.', 'projectarium' ),
			value: meta.get( 'primary_type' ) || 0,
			options: [ { label: __( 'The first one', 'projectarium' ), value: 0 } ].concat(
				terms.map( function ( term ) {
					return { label: term.name, value: term.id };
				} )
			),
			onChange: function ( value ) {
				meta.set( 'primary_type', parseInt( value, 10 ) || 0 );
			},
		} ) );
	}

	function tokenLabels() {
		return {
			fit: __( 'Fit (whole image)', 'projectarium' ),
			pad: __( 'Padding', 'projectarium' ),
			plain: __( 'Plain background', 'projectarium' ),
			solid: __( 'Solid colour background', 'projectarium' ),
			wb: __( 'White background', 'projectarium' ),
			top: __( 'Align to top', 'projectarium' ),
			low: __( 'Align to bottom', 'projectarium' ),
			ph: __( 'Placeholder', 'projectarium' ),
		};
	}

	function ProjectPanels() {
		var meta = useMeta();
		var kind = meta.get( 'kind' ) || 'product';
		var media = meta.get( 'media' ) || '';
		var labels = tokenLabels();
		var show = function ( name ) {
			return logic.appliesTo( F[ name ], kind );
		};

		return el(
			Fragment,
			null,
			el(
				Panel,
				{ name: 'projectarium-kind', title: __( 'Project', 'projectarium' ), className: 'projectarium-panel' },
				el( c.RadioControl, {
					label: __( 'Kind', 'projectarium' ),
					selected: kind,
					options: [
						{ label: __( 'Own product', 'projectarium' ), value: 'product' },
						{ label: __( 'Custom solution for a client', 'projectarium' ), value: 'solution' },
					],
					onChange: function ( value ) {
						meta.set( 'kind', value );
					},
				} ),
				el( c.SelectControl, Object.assign( {}, common, {
					label: __( 'Status', 'projectarium' ),
					value: meta.get( 'status' ) || 'active',
					options: [
						{ label: __( 'Active', 'projectarium' ), value: 'active' },
						{ label: __( 'Past project', 'projectarium' ), value: 'legacy' },
					],
					onChange: function ( value ) {
						meta.set( 'status', value );
					},
				} ) ),
				el( PrimaryType, { meta: meta } ),
				date( meta, 'release_date', __( 'Release date', 'projectarium' ) ),
				toggle( meta, 'featured', __( 'Featured', 'projectarium' ), __( 'Shown among the featured products (ordered by the "Order" attribute).', 'projectarium' ) )
			),
			el(
				Panel,
				{ name: 'projectarium-card', title: __( 'Project card', 'projectarium' ), className: 'projectarium-panel' },
				text( meta, 'label', __( 'Label', 'projectarium' ), __( 'Short label on the card, e.g. "VS Code extension".', 'projectarium' ) ),
				area( meta, 'short_text', __( 'Short text', 'projectarium' ), __( 'One or two lines for the cards. Empty: the excerpt.', 'projectarium' ) ),
				area( meta, 'lead', __( 'Lead', 'projectarium' ), __( 'Summary under the title of the page. Empty: the excerpt.', 'projectarium' ) ),
				el( c.ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Wide card', 'projectarium' ),
					checked: 'wide' === meta.get( 'card_size' ),
					onChange: function ( on ) {
						meta.set( 'card_size', on ? 'wide' : '' );
					},
				} ),
				el( 'p', { className: 'components-base-control__label' }, __( 'Image treatment', 'projectarium' ) ),
				data.mediaTokens.map( function ( token ) {
					return el( c.CheckboxControl, {
						key: token,
						__nextHasNoMarginBottom: true,
						label: labels[ token ] || token,
						checked: logic.hasToken( media, token ),
						onChange: function ( on ) {
							meta.set( 'media', logic.toggleToken( media, token, on, data.mediaTokens ) );
						},
					} );
				} ),
				logic.hasToken( media, 'solid' ) && text( meta, 'background', __( 'Background colour', 'projectarium' ), __( 'Hexadecimal, e.g. #10223B.', 'projectarium' ), { placeholder: '#RRGGBB' } ),
				text( meta, 'position', __( 'Image position', 'projectarium' ), __( 'CSS object-position, e.g. "center 40%".', 'projectarium' ) ),
				el( ImageField, { meta: meta, name: 'image_wide', label: __( 'Wide image', 'projectarium' ), help: __( 'Optional wide logo, for narrow screens and related projects.', 'projectarium' ) } )
			),
			el(
				Panel,
				{ name: 'projectarium-details', title: __( 'Project details', 'projectarium' ), className: 'projectarium-panel' },
				el( Lines, { meta: meta, name: 'platforms', label: __( 'Platforms', 'projectarium' ) } ),
				show( 'version' ) && text( meta, 'version', __( 'Latest version', 'projectarium' ) ),
				show( 'version_date' ) && date( meta, 'version_date', __( 'Date of the latest version', 'projectarium' ) ),
				show( 'version_url' ) && text( meta, 'version_url', __( 'Release notes URL', 'projectarium' ), '', { type: 'url' } ),
				show( 'usage' ) && text( meta, 'usage', __( 'Usage', 'projectarium' ), __( 'E.g. "Graphical interface and command line".', 'projectarium' ) ),
				show( 'license' ) && text( meta, 'license', __( 'License', 'projectarium' ) ),
				show( 'languages' ) && text( meta, 'languages', __( 'Languages', 'projectarium' ) ),
				show( 'deliverables' ) && el( Lines, { meta: meta, name: 'deliverables', label: __( 'What we did', 'projectarium' ) } )
			),
			show( 'quote' ) &&
				el(
					Panel,
					{ name: 'projectarium-quote', title: __( 'Client quote', 'projectarium' ), className: 'projectarium-panel' },
					el( c.TextareaControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Quote', 'projectarium' ),
						value: ( meta.get( 'quote' ) || {} ).text || '',
						onChange: function ( value ) {
							meta.set( 'quote', Object.assign( {}, meta.get( 'quote' ) || {}, { text: value } ) );
						},
					} ),
					el( c.TextControl, Object.assign( {}, common, {
						label: __( 'Author', 'projectarium' ),
						value: ( meta.get( 'quote' ) || {} ).author || '',
						onChange: function ( value ) {
							meta.set( 'quote', Object.assign( {}, meta.get( 'quote' ) || {}, { author: value } ) );
						},
					} ) ),
					el( c.TextControl, Object.assign( {}, common, {
						label: __( 'Role', 'projectarium' ),
						value: ( meta.get( 'quote' ) || {} ).role || '',
						onChange: function ( value ) {
							meta.set( 'quote', Object.assign( {}, meta.get( 'quote' ) || {}, { role: value } ) );
						},
					} ) )
				),
			el(
				Panel,
				{ name: 'projectarium-links', title: __( 'Project links', 'projectarium' ), className: 'projectarium-panel' },
				text( meta, 'website_url', __( 'Website', 'projectarium' ), '', { type: 'url' } ),
				text( meta, 'repository_url', __( 'Source code repository', 'projectarium' ), __( 'A repository makes the project open source.', 'projectarium' ), { type: 'url' } ),
				toggle( meta, 'open_source', __( 'Open source', 'projectarium' ) ),
				text( meta, 'external_url', __( 'Card link', 'projectarium' ), __( 'Where the cards point when it is not this page, e.g. an article.', 'projectarium' ), { type: 'url' } ),
				show( 'trial' ) && el( LinkFields, { meta: meta, name: 'trial', label: __( 'Trial version', 'projectarium' ) } ),
				el( LinkFields, { meta: meta, name: 'cta_primary', label: __( 'Main button', 'projectarium' ), newTab: true } ),
				el( LinkFields, { meta: meta, name: 'cta_secondary', label: __( 'Second button', 'projectarium' ), newTab: true } ),
				el( LinkList, { meta: meta } )
			),
			el(
				Panel,
				{ name: 'projectarium-related', title: __( 'Related content', 'projectarium' ), className: 'projectarium-panel' },
				el( PostTokens, { meta: meta, name: 'related', postType: data.postType, label: __( 'Related projects', 'projectarium' ) } ),
				el( 'p', { className: 'components-base-control__help' }, __( 'Empty: projects of the same kind sharing a type, then the other open source ones.', 'projectarium' ) ),
				el( PostTokens, { meta: meta, name: 'related_posts', postType: 'post', label: __( 'Related posts', 'projectarium' ) } )
			)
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
