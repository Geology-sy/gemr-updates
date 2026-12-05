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
	// Wheel scrolling glides instead of jumping a notch at a time (Site settings > Appearance). Every wheel and
	// touchpad step moves the same distance as before, spread over a moment. The keyboard, boxes that scroll
	// on their own and "reduce motion" keep the browser's own scrolling; touch screens send no wheel events.
	( function () {
		if ( ! document.body.classList.contains( 'has-smooth-scroll' ) || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}
		var root = document.scrollingElement || document.documentElement;
		var target = 0, pos = 0, frame = 0, last = 0;

		function end() {
			frame = 0;
			last = 0;
			root.style.scrollBehavior = ''; // Back to the stylesheet's smooth jumps for links inside the page.
		}
		function step( t ) {
			var dt = last ? Math.min( 50, t - last ) : 16;
			last = t;
			pos += ( target - pos ) * ( 1 - Math.pow( 0.88, dt / 16.7 ) ); // most of the way in a quarter second, settled in half a second
			if ( Math.abs( target - pos ) < 0.5 ) {
				pos = target;
			}
			root.scrollTop = pos;
			if ( pos === target ) {
				end();
			} else {
				frame = window.requestAnimationFrame( step );
			}
		}
		function stop() {
			if ( frame ) {
				window.cancelAnimationFrame( frame );
				end();
			}
		}
		function scrollsItself( el ) {
			for ( ; el && el !== document.body && el !== root; el = el.parentElement ) {
				var oy = window.getComputedStyle( el ).overflowY;
				if ( ( oy === 'auto' || oy === 'scroll' ) && el.scrollHeight > el.clientHeight + 1 ) {
					return true;
				}
			}
			return false;
		}
		window.addEventListener( 'wheel', function ( e ) {
			if ( e.defaultPrevented || e.ctrlKey || e.shiftKey || Math.abs( e.deltaX ) > Math.abs( e.deltaY ) ) {
				return;
			}
			var dy = e.deltaMode === 1 ? e.deltaY * 40 : ( e.deltaMode === 2 ? e.deltaY * window.innerHeight : e.deltaY );
			if ( scrollsItself( e.target ) ) {
				return;
			}
			e.preventDefault();
			if ( ! frame ) {
				pos = target = root.scrollTop;
				root.style.scrollBehavior = 'auto'; // each frame is set directly, not animated again by the browser
				frame = window.requestAnimationFrame( step );
			}
			target = Math.max( 0, Math.min( root.scrollHeight - root.clientHeight, target + dy ) );
		}, { passive: false } );
		[ 'keydown', 'mousedown', 'touchstart' ].forEach( function ( type ) {
			window.addEventListener( type, stop, { passive: true } );
		} );
	}() );
} )();
