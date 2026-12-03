/* GEMR Core: media picker for "files" fields on the edit screen. No dependencies beyond wp.media. */
( function () {
	'use strict';
	var L = window.gemrCoreAdmin || {};

	function sync( box ) {
		var ids = [];
		box.querySelectorAll( '.gemr-files-list li' ).forEach( function ( li ) {
			ids.push( li.getAttribute( 'data-id' ) );
		} );
		box.querySelector( 'input[type=hidden]' ).value = ids.join( ',' );
	}

	function addItem( box, id, title ) {
		if ( box.querySelector( '.gemr-files-list li[data-id="' + id + '"]' ) ) {
			return;
		}
		var li = document.createElement( 'li' );
		li.setAttribute( 'data-id', String( id ) );
		var span = document.createElement( 'span' );
		span.textContent = title;
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'button-link gemr-file-remove';
		btn.textContent = L.remove || 'Remove';
		li.appendChild( span );
		li.appendChild( document.createTextNode( ' ' ) );
		li.appendChild( btn );
		box.querySelector( '.gemr-files-list' ).appendChild( li );
	}

	document.addEventListener( 'click', function ( e ) {
		var add = e.target.closest( '.gemr-files-add' );
		if ( add && window.wp && wp.media ) {
			e.preventDefault();
			var box = add.closest( '.gemr-files' );
			var mime = box.getAttribute( 'data-mime' );
			var frame = wp.media( {
				title: L.choose,
				button: { text: L.use },
				multiple: true,
				library: mime ? { type: mime } : {}
			} );
			frame.on( 'select', function () {
				frame.state().get( 'selection' ).each( function ( att ) {
					addItem( box, att.id, att.get( 'title' ) || att.get( 'filename' ) );
				} );
				sync( box );
			} );
			frame.open();
			return;
		}
		var rm = e.target.closest( '.gemr-file-remove' );
		if ( rm ) {
			e.preventDefault();
			var parent = rm.closest( '.gemr-files' );
			rm.closest( 'li' ).remove();
			sync( parent );
		}
	} );
} )();
