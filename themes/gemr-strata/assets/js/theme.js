/* GEMR Strata: navigation toggles, copy-link and print. Content never depends on this file. */
( function () {
	'use strict';
	var nav = document.getElementById( 'gemr-nav' );
	var toggle = document.querySelector( '.gemr-nav-toggle' );

	if ( nav && toggle ) {
		toggle.addEventListener( 'click', function () {
			var open = toggle.getAttribute( 'aria-expanded' ) === 'true';
			toggle.setAttribute( 'aria-expanded', String( ! open ) );
			nav.classList.toggle( 'is-open', ! open );
		} );
		// Phones: the search button opens the menu panel on its search field.
		var find = document.querySelector( '.gemr-search-toggle' );
		var field = document.getElementById( 'gemr-s-m' );
		if ( find && field ) {
			find.addEventListener( 'click', function () {
				toggle.setAttribute( 'aria-expanded', 'true' );
				nav.classList.add( 'is-open' );
				field.focus();
			} );
		}
	}

	var subs = nav ? nav.querySelectorAll( '.gemr-sub-toggle' ) : [];
	function closeAll( except ) {
		Array.prototype.forEach.call( subs, function ( btn ) {
			if ( btn === except ) { return; }
			btn.setAttribute( 'aria-expanded', 'false' );
			btn.parentNode.classList.remove( 'is-open' );
		} );
	}
	Array.prototype.forEach.call( subs, function ( btn ) {
		btn.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			var open = btn.getAttribute( 'aria-expanded' ) === 'true';
			closeAll( btn );
			btn.setAttribute( 'aria-expanded', String( ! open ) );
			btn.parentNode.classList.toggle( 'is-open', ! open );
		} );
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( nav && ! nav.contains( e.target ) ) { closeAll(); }
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) { closeAll(); }
	} );

	document.addEventListener( 'click', function ( e ) {
		var native = e.target.closest( '[data-gemr-native]' );
		if ( native && navigator.share ) {
			var box = native.closest( '.gemr-share' );
			navigator.share( { title: box.getAttribute( 'data-title' ) || document.title, url: box.getAttribute( 'data-url' ) || window.location.href } ).catch( function () {} );
			return;
		}
		var copy = e.target.closest( '[data-gemr-copy]' );
		if ( copy && navigator.clipboard ) {
			var bar = copy.closest( '.gemr-share' );
			navigator.clipboard.writeText( ( bar && bar.getAttribute( 'data-url' ) ) || window.location.href ).then( function () {
				var done = copy.getAttribute( 'data-done' );
				if ( done ) { copy.textContent = done; }
			} );
			return;
		}
		if ( e.target.closest( '[data-gemr-print]' ) ) {
			window.print();
		}
	} );
	// Organisational chart: a link to #unit-<name> opens that directorate's or branch's layer.
	function openLayer() {
		var id = window.location.hash.slice( 1 );
		try { id = decodeURIComponent( id ); } catch ( err ) { return; }
		var layer = id ? document.getElementById( id ) : null;
		var box = layer && layer.classList.contains( 'gemr-layer' ) ? layer.querySelector( 'details' ) : null;
		if ( box ) { box.open = true; }
	}
	openLayer();
	window.addEventListener( 'hashchange', openLayer );

	if ( navigator.share ) { // Phones: show the share-sheet button.
		Array.prototype.forEach.call( document.querySelectorAll( '[data-gemr-native]' ), function ( b ) { b.hidden = false; } );
	}
} )();
