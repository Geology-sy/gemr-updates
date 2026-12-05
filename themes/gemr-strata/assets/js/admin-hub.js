/* Site settings > Appearance: choose or remove the footer emblem from the media library. */
( function ( $ ) {
	$( document ).on( 'click', '[data-gemr-media-pick]', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '[data-gemr-media]' );
		var frame = wp.media( { title: $( this ).data( 'title' ), library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var img = frame.state().get( 'selection' ).first().toJSON();
			var src = ( img.sizes && img.sizes.thumbnail ) ? img.sizes.thumbnail.url : img.url;
			box.find( '[data-gemr-media-id]' ).val( img.id );
			box.find( '[data-gemr-media-preview]' ).empty().append( $( '<img>', { src: src, alt: '' } ) );
			box.find( '[data-gemr-media-clear]' ).prop( 'hidden', false );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '[data-gemr-media-clear]', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '[data-gemr-media]' );
		box.find( '[data-gemr-media-id]' ).val( '0' );
		box.find( '[data-gemr-media-preview]' ).empty();
		$( this ).prop( 'hidden', true );
	} );
} )( jQuery );
