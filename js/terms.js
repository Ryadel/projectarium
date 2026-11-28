/**
 * Projectarium: logo picker of the client screens (media library).
 */
( function ( $, wp ) {
	'use strict';

	var __ = wp.i18n.__;

	function reset( box ) {
		box.find( 'input' ).val( '0' );
		box.find( '.projectarium-logo__preview' ).empty();
		box.find( '.projectarium-logo__remove' ).prop( 'hidden', true );
	}

	$( document ).on( 'click', '.projectarium-logo__choose', function ( event ) {
		event.preventDefault();
		var box = $( this ).closest( '.projectarium-logo' );
		var frame = wp.media( {
			title: __( 'Client logo', 'projectarium' ),
			button: { text: __( 'Use this logo', 'projectarium' ) },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			var size = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail : image;
			box.find( 'input' ).val( image.id );
			box.find( '.projectarium-logo__preview' ).empty().append( $( '<img>', { src: size.url, alt: '', style: 'max-width:150px;height:auto' } ) );
			box.find( '.projectarium-logo__remove' ).prop( 'hidden', false );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.projectarium-logo__remove', function ( event ) {
		event.preventDefault();
		reset( $( this ).closest( '.projectarium-logo' ) );
	} );

	// The "Add" form is sent with AJAX and stays on screen: clear the picker after a successful add.
	$( document ).ajaxSuccess( function ( event, xhr, settings ) {
		if ( settings && 'string' === typeof settings.data && -1 !== settings.data.indexOf( 'action=add-tag' ) && -1 === xhr.responseText.indexOf( 'wp_error' ) ) {
			$( '#addtag .projectarium-logo' ).each( function () {
				reset( $( this ) );
			} );
		}
	} );
} )( window.jQuery, window.wp );
