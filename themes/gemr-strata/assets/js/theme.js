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
		var copy = e.target.closest( '[data-gemr-copy]' );
		if ( copy && navigator.clipboard ) {
			navigator.clipboard.writeText( window.location.href ).then( function () {
				var done = copy.getAttribute( 'data-done' );
				if ( done ) { copy.textContent = done; }
			} );
			return;
		}
		if ( e.target.closest( '[data-gemr-print]' ) ) {
			window.print();
		}
	} );
} )();
