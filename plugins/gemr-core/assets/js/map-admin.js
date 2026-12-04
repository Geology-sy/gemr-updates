/* GEMR Core: editable tables of the map data page, the governorate screen, Settings > Lists and Settings > Redirects. Needs wp.media only for symbols. */
( function () {
	'use strict';
	var L = window.gemrCoreMapAdmin || {};

	function each( list, fn ) {
		Array.prototype.forEach.call( list, fn );
	}

	/* Every table is sent as one JSON field, so long tables never hit the server's input limit. */
	function serialize( box ) {
		var rows = [];
		each( box.querySelectorAll( 'tbody tr' ), function ( tr ) {
			var row = {};
			each( tr.querySelectorAll( '[data-k]' ), function ( input ) {
				row[ input.getAttribute( 'data-k' ) ] = 'checkbox' === input.type ? ( input.checked ? '1' : '' ) : input.value;
			} );
			rows.push( row );
		} );
		box.querySelector( '[data-gemr-json]' ).value = JSON.stringify( rows );
	}

	each( document.querySelectorAll( '[data-gemr-rows]' ), function ( box ) {
		var form = box.closest( 'form' );
		if ( form && ! form.gemrRowsBound ) {
			form.gemrRowsBound = true;
			form.addEventListener( 'submit', function () {
				each( form.querySelectorAll( '[data-gemr-rows]' ), serialize );
			} );
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		var add = e.target.closest( '[data-gemr-add]' );
		if ( add ) {
			e.preventDefault();
			var box = add.closest( '[data-gemr-rows]' );
			var tpl = box.querySelector( 'template' );
			var body = box.querySelector( 'tbody' );
			body.appendChild( tpl.content.cloneNode( true ) );
			var row = body.lastElementChild;
			var filter = box.querySelector( '[data-gemr-rowfilter]' );
			if ( filter && filter.value ) { // A new site starts with the ore being viewed.
				var sel = row.querySelector( '[data-k="' + filter.getAttribute( 'data-gemr-rowfilter' ) + '"]' );
				if ( sel ) {
					sel.value = filter.value;
				}
			}
			var first = row.querySelector( 'input:not([type=hidden]),select' );
			if ( first ) {
				first.focus();
			}
			return;
		}
		var move = e.target.closest( '[data-gemr-up],[data-gemr-down]' );
		if ( move ) { // Reorder rows (lists).
			e.preventDefault();
			var tr = move.closest( 'tr' );
			if ( move.hasAttribute( 'data-gemr-up' ) && tr.previousElementSibling ) {
				tr.parentNode.insertBefore( tr, tr.previousElementSibling );
			} else if ( move.hasAttribute( 'data-gemr-down' ) && tr.nextElementSibling ) {
				tr.parentNode.insertBefore( tr.nextElementSibling, tr );
			}
			move.focus();
			return;
		}
		var del = e.target.closest( '[data-gemr-del]' );
		if ( del ) {
			e.preventDefault();
			del.closest( 'tr' ).remove();
			return;
		}
		var prefill = e.target.closest( '[data-gemr-prefill]' );
		if ( prefill ) { // Redirects: a missing address becomes a new row, waiting for its new address.
			e.preventDefault();
			var target = document.getElementById( prefill.getAttribute( 'data-gemr-target' ) );
			if ( target ) {
				var tbody = target.querySelector( 'tbody' );
				tbody.appendChild( target.querySelector( 'template' ).content.cloneNode( true ) );
				var added = tbody.lastElementChild;
				added.querySelector( '[data-k="from"]' ).value = prefill.getAttribute( 'data-gemr-prefill' );
				added.scrollIntoView( { block: 'center' } );
				added.querySelector( '[data-k="to"]' ).focus();
				prefill.disabled = true;
			}
			return;
		}
		var pick = e.target.closest( '[data-gemr-pick]' );
		if ( pick && window.wp && wp.media ) {
			e.preventDefault();
			var cell = pick.closest( 'td' );
			var frame = wp.media( { title: L.choose, button: { text: L.use }, multiple: false, library: { type: 'image' } } );
			frame.on( 'select', function () {
				var att = frame.state().get( 'selection' ).first().toJSON();
				var img = cell.querySelector( 'img' );
				cell.querySelector( '[data-k="symbol"]' ).value = att.id;
				img.src = ( att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url );
				img.hidden = false;
			} );
			frame.open();
			return;
		}
		var unpick = e.target.closest( '[data-gemr-unpick]' );
		if ( unpick ) {
			e.preventDefault();
			var td = unpick.closest( 'td' );
			td.querySelector( '[data-k="symbol"]' ).value = '0';
			td.querySelector( 'img' ).hidden = true;
			return;
		}
		var sure = e.target.closest( '[data-gemr-confirm]' );
		if ( sure && ! window.confirm( sure.getAttribute( 'data-gemr-confirm' ) ) ) {
			e.preventDefault();
		}
	} );

	/* Text filter over long tables (interface phrases): matches any cell or the value typed in the row. */
	function filterTables() {
		var box = document.querySelector( '[data-gemr-tablefilter]' );
		var only = document.querySelector( '[data-gemr-onlyfilled]' );
		var q = box ? box.value.trim().toLowerCase() : '';
		each( document.querySelectorAll( '[data-gemr-filtered] tbody tr' ), function ( tr ) {
			var input = tr.querySelector( 'input[type=text]' );
			var text = ( tr.textContent + ' ' + ( input ? input.value : '' ) ).toLowerCase();
			tr.hidden = ( !! q && text.indexOf( q ) === -1 ) || ( !! only && only.checked && input && ! input.value );
		} );
	}
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.closest( '[data-gemr-tablefilter]' ) ) {
			filterTables();
		}
	} );

	document.addEventListener( 'change', function ( e ) {
		if ( e.target.closest( '[data-gemr-onlyfilled]' ) ) {
			filterTables();
			return;
		}
		var filter = e.target.closest( '[data-gemr-rowfilter]' );
		if ( ! filter ) {
			return;
		}
		var k = filter.getAttribute( 'data-gemr-rowfilter' );
		each( filter.closest( '[data-gemr-rows]' ).querySelectorAll( 'tbody tr' ), function ( tr ) {
			var cell = tr.querySelector( '[data-k="' + k + '"]' );
			tr.hidden = !! filter.value && cell && cell.value !== filter.value;
		} );
	} );
} )();
