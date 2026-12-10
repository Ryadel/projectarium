/**
 * Projectarium: meta boxes of the classic editor (Admin\Meta_Boxes). No build step; wp.apiFetch, wp.i18n, wp.media.
 *
 * Shows the fields of the kind chosen (and those whose `show_if` token is on), keeps the "Primary type" choices in step
 * with the ticked types, and drives the composite controls: image, rows of links, lists of posts with a search.
 * The pure logic is in `logic`, exported on window.projectariumClassicLogic for the tests.
 */
( function ( window, document ) {
	'use strict';

	var logic = {
		/** Whether a field of kind `fieldKind` is shown for a project of kind `kind`. */
		appliesTo: function ( fieldKind, kind ) {
			return 'any' === fieldKind || fieldKind === ( kind || 'product' );
		},

		/** Text of a REST title, without tags. */
		plainTitle: function ( post ) {
			var title = post && post.title ? post.title.rendered || post.title.raw || '' : '';
			return String( title ).replace( /<[^>]*>/g, '' ).replace( /&#8217;/g, '’' ).replace( /&amp;/g, '&' ).trim();
		},

		/** Whether an address is on github.com (same test as Fields::is_github_url() in PHP). */
		isGithubUrl: function ( url ) {
			return /^https?:\/\/(www\.)?github\.com\/[^\/?#\s]+/i.test( String( url || '' ).trim() );
		},

		/** REST path of a search: the route, the search terms, the IDs to leave out. */
		searchPath: function ( route, search, exclude ) {
			var path = route + '?context=view&per_page=20&_fields=id,title&search=' + encodeURIComponent( search );
			return exclude.length ? path + '&exclude=' + exclude.join( ',' ) : path;
		},
	};
	window.projectariumClassicLogic = logic;

	var root = document.getElementById( 'post' );
	if ( ! root || ! document.querySelector( '.projectarium-box' ) ) {
		return;
	}
	var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function ( s ) {
		return s;
	};

	function kind() {
		var checked = root.querySelector( 'input[name="projectarium[kind]"]:checked' );
		return checked ? checked.value : 'product';
	}

	function tokenOn( spec ) {
		var parts = String( spec || '' ).split( ':' );
		var box = root.querySelector( 'input[name="projectarium[' + parts[ 0 ] + '][]"][value="' + parts[ 1 ] + '"]' );
		return !! ( box && box.checked );
	}

	/** Whether the condition of a `requires` ("field:github") holds, from the value in the form. */
	function requiresOn( spec ) {
		var parts = String( spec || '' ).split( ':' );
		var input = root.querySelector( '[name="projectarium[' + parts[ 0 ] + ']"]' );
		var value = input ? input.value : '';
		return 'github' === parts[ 1 ] ? logic.isGithubUrl( value ) : '' !== value;
	}

	/** Shows the fields of the kind, the boxes with at least one field shown; enables the toggles whose `requires` holds. */
	function refresh() {
		var current = kind();
		root.querySelectorAll( '.projectarium-field' ).forEach( function ( field ) {
			var shown = logic.appliesTo( field.getAttribute( 'data-kind' ), current );
			if ( shown && field.hasAttribute( 'data-show-if' ) ) {
				shown = tokenOn( field.getAttribute( 'data-show-if' ) );
			}
			if ( shown && field.hasAttribute( 'data-few' ) ) {
				shown = false;
			}
			field.hidden = ! shown;
			if ( field.hasAttribute( 'data-requires' ) ) {
				var enabled = requiresOn( field.getAttribute( 'data-requires' ) );
				field.querySelectorAll( 'input[type="checkbox"]' ).forEach( function ( box ) {
					box.disabled = ! enabled;
					if ( ! enabled ) {
						box.checked = false;
					}
				} );
			}
		} );
		root.querySelectorAll( '.projectarium-box' ).forEach( function ( box ) {
			var postbox = box.closest( '.postbox' );
			if ( postbox ) {
				postbox.classList.toggle( 'projectarium-off', ! box.querySelector( '.projectarium-field:not([hidden])' ) );
			}
		} );
	}

	/** "Primary type": the ticked types of the Types box; shown with two or more, as in the block editor. */
	function primaryTypes() {
		var select = root.querySelector( 'select[data-taxonomy]' );
		if ( ! select ) {
			return;
		}
		var list = document.getElementById( select.getAttribute( 'data-taxonomy' ) + 'checklist' );
		var field = select.closest( '.projectarium-field' );
		if ( list ) {
			var chosen = select.value;
			select.innerHTML = '';
			select.appendChild( new Option( select.getAttribute( 'data-empty' ), '0' ) );
			list.querySelectorAll( 'input[type="checkbox"]:checked' ).forEach( function ( box ) {
				select.appendChild( new Option( box.parentNode.textContent.trim(), box.value ) );
			} );
			select.value = select.querySelector( 'option[value="' + chosen + '"]' ) ? chosen : '0';
		}
		if ( select.options.length < 3 ) {
			field.setAttribute( 'data-few', '' );
		} else {
			field.removeAttribute( 'data-few' );
		}
	}

	// ---- Image.
	function image( field ) {
		var idInput = field.querySelector( '.projectarium-image-id' );
		var preview = field.querySelector( '.projectarium-image-preview' );
		var choose = field.querySelector( '.projectarium-image-choose' );
		var remove = field.querySelector( '.projectarium-image-remove' );
		var frame = null;
		choose.addEventListener( 'click', function () {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			if ( ! frame ) {
				frame = window.wp.media( { library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					var sizes = attachment.sizes || {};
					var img = document.createElement( 'img' );
					img.src = ( sizes.medium || sizes.full || attachment ).url;
					img.alt = '';
					img.style.cssText = 'max-width:100%;height:auto;display:block';
					preview.innerHTML = '';
					preview.appendChild( img );
					idInput.value = attachment.id;
					choose.textContent = choose.getAttribute( 'data-replace' );
					remove.hidden = false;
				} );
			}
			frame.open();
		} );
		remove.addEventListener( 'click', function () {
			idInput.value = '0';
			preview.innerHTML = '';
			choose.textContent = choose.getAttribute( 'data-choose' );
			remove.hidden = true;
		} );
	}

	// ---- Rows of a list of objects.
	var rowCount = 0;
	function rows( field ) {
		var holder = field.querySelector( '.projectarium-rows' );
		var template = field.querySelector( '.projectarium-row-template' );
		field.querySelector( '.projectarium-row-add' ).addEventListener( 'click', function () {
			var wrap = document.createElement( 'div' );
			wrap.innerHTML = template.innerHTML.replace( /__INDEX__/g, 'n' + Date.now() + '-' + rowCount++ );
			var row = wrap.firstElementChild;
			holder.appendChild( row );
			var first = row.querySelector( 'input:not([type="hidden"]), textarea' );
			if ( first ) {
				first.focus();
			}
		} );
		holder.addEventListener( 'click', function ( event ) {
			var row = event.target.closest( '.projectarium-row' );
			if ( ! row ) {
				return;
			}
			if ( event.target.classList.contains( 'projectarium-row-remove' ) ) {
				row.remove();
			} else if ( event.target.classList.contains( 'projectarium-row-up' ) && row.previousElementSibling ) {
				holder.insertBefore( row, row.previousElementSibling );
				event.target.focus();
			} else if ( event.target.classList.contains( 'projectarium-row-down' ) && row.nextElementSibling ) {
				holder.insertBefore( row.nextElementSibling, row );
				event.target.focus();
			}
		} );
	}

	// ---- List of posts with a search.
	function posts( field ) {
		var list = field.querySelector( '.projectarium-post-list' );
		var box = field.querySelector( '.projectarium-post-search' );
		var search = box.querySelector( 'input[type="search"]' );
		var suggestions = box.querySelector( '.projectarium-suggestions' );
		var timer = 0;
		var asked = 0; // Ticket of the latest search: an answer to an older one is dropped.
		var shownFor = null; // Terms of the suggestions shown.

		function chosen() {
			var ids = [];
			list.querySelectorAll( 'input[type="hidden"]' ).forEach( function ( input ) {
				if ( input.value ) {
					ids.push( parseInt( input.value, 10 ) );
				}
			} );
			return ids;
		}

		function add( id, title ) {
			var li = document.createElement( 'li' );
			var input = document.createElement( 'input' );
			input.type = 'hidden';
			input.name = box.getAttribute( 'data-input' ) + '[]';
			input.value = id;
			var label = document.createElement( 'span' );
			label.textContent = ( title || '#' + id ) + ' ';
			var idText = document.createElement( 'span' );
			idText.className = 'projectarium-id';
			idText.textContent = '(#' + id + ')';
			label.appendChild( idText );
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'button-link button-link-delete projectarium-post-remove';
			button.textContent = box.getAttribute( 'data-remove' );
			li.appendChild( input );
			li.appendChild( label );
			li.appendChild( document.createTextNode( ' ' ) );
			li.appendChild( button );
			list.appendChild( li );
		}

		// Closes the suggestions and drops the pending search (scheduled or waiting for its answer).
		function hide() {
			clearTimeout( timer );
			asked++;
			shownFor = null;
			suggestions.hidden = true;
			suggestions.innerHTML = '';
		}

		function show( found, terms ) {
			shownFor = terms;
			suggestions.innerHTML = '';
			found.forEach( function ( post ) {
				var li = document.createElement( 'li' );
				var button = document.createElement( 'button' );
				button.type = 'button';
				button.setAttribute( 'data-id', post.id );
				button.textContent = ( logic.plainTitle( post ) || '#' + post.id ) + ' (#' + post.id + ')';
				button.setAttribute( 'data-title', logic.plainTitle( post ) );
				li.appendChild( button );
				suggestions.appendChild( li );
			} );
			if ( ! found.length ) {
				var none = document.createElement( 'li' );
				none.className = 'projectarium-none';
				none.textContent = __( 'Nothing found.', 'projectarium' );
				suggestions.appendChild( none );
			}
			suggestions.hidden = false;
		}

		function ask() {
			var terms = search.value.trim();
			if ( ! terms || ! window.wp || ! window.wp.apiFetch ) {
				hide();
				return;
			}
			var ticket = ++asked;
			var exclude = chosen().concat( [ parseInt( box.getAttribute( 'data-exclude' ), 10 ) || 0 ] ).filter( Boolean );
			window.wp.apiFetch( { path: logic.searchPath( box.getAttribute( 'data-rest' ), terms, exclude ) } ).then( function ( found ) {
				if ( ticket === asked && terms === search.value.trim() ) {
					show( Array.isArray( found ) ? found : [], terms );
				}
			} ).catch( function () {
				if ( ticket === asked ) {
					hide();
				}
			} );
		}

		search.addEventListener( 'input', function () {
			clearTimeout( timer );
			asked++; // The text changed: an answer still on its way is for other terms.
			if ( ! search.value.trim() ) {
				hide();
				return;
			}
			timer = setTimeout( ask, 250 );
		} );
		search.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault(); // Never submit the post from the search box.
				// Only a suggestion for the terms in the box (not for older ones, not with the box empty).
				var current = search.value.trim();
				var first = ! suggestions.hidden && current && shownFor === current ? suggestions.querySelector( 'button' ) : null;
				if ( first ) {
					first.click();
				}
			} else if ( 'Escape' === event.key ) {
				hide();
			}
		} );
		suggestions.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( 'button' );
			if ( button ) {
				add( button.getAttribute( 'data-id' ), button.getAttribute( 'data-title' ) );
				search.value = '';
				hide();
				search.focus();
			}
		} );
		list.addEventListener( 'click', function ( event ) {
			if ( event.target.classList.contains( 'projectarium-post-remove' ) ) {
				event.target.closest( 'li' ).remove();
				search.focus();
			}
		} );
	}

	root.querySelectorAll( '.projectarium-control-image' ).forEach( image );
	root.querySelectorAll( '.projectarium-control-links' ).forEach( rows );
	root.querySelectorAll( '.projectarium-control-posts' ).forEach( posts );

	// The toggles whose `requires` reads an address follow it while it is typed.
	root.addEventListener( 'input', function ( event ) {
		if ( 'INPUT' === event.target.tagName && 'text' === event.target.type && 0 === ( event.target.name || '' ).indexOf( 'projectarium[' ) ) {
			refresh();
		}
	} );
	root.addEventListener( 'change', function ( event ) {
		var name = event.target.name || '';
		if ( 0 === name.indexOf( 'projectarium[' ) ) {
			refresh();
		}
		if ( event.target.closest && event.target.closest( '[id$="checklist"]' ) ) {
			primaryTypes();
			refresh();
		}
	} );
	primaryTypes();
	refresh();
} )( window, document );
