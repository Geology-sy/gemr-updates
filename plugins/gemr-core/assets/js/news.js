/**
 * "Latest news" category chips: a plain click shows that category's news in place, without reloading the
 * page. The chips stay ordinary links, so a new tab, a middle click or a page without scripts still opens
 * the category page. Lists are kept once loaded, and fetched ahead when the pointer rests on a chip.
 */
( function () {
	'use strict';

	document.querySelectorAll( 'nav[data-gemr-news]' ).forEach( function ( nav ) {
		var opts;
		try {
			opts = JSON.parse( nav.getAttribute( 'data-gemr-news' ) );
		} catch ( e ) {
			return;
		}
		var box = nav.parentElement;
		var lists = {};
		var status = document.createElement( 'p' );
		status.className = 'screen-reader-text';
		status.setAttribute( 'role', 'status' );
		nav.after( status );

		// What the page first showed is the "All" list.
		var first = box.querySelector( '.gemr-news' );
		if ( first ) {
			lists[ '' ] = Promise.resolve( first.outerHTML );
		}

		function load( cat ) {
			if ( ! lists[ cat ] ) {
				var q = new URLSearchParams( {
					cat: cat,
					count: opts.count,
					featured: opts.featured,
					images: opts.images,
					style: opts.style || '',
					lang: opts.lang,
				} );
				lists[ cat ] = fetch( opts.url + ( opts.url.indexOf( '?' ) < 0 ? '?' : '&' ) + q.toString(), { credentials: 'omit' } )
					.then( function ( r ) {
						if ( ! r.ok ) {
							throw new Error( r.status );
						}
						return r.json();
					} )
					.then( function ( d ) {
						return d.html || '';
					} )
					.catch( function ( e ) {
						delete lists[ cat ];
						throw e;
					} );
			}
			return lists[ cat ];
		}

		function chipOf( e ) {
			var a = e.target.closest ? e.target.closest( 'a.gemr-chip[data-cat]' ) : null;
			return a && nav.contains( a ) ? a : null;
		}

		nav.addEventListener( 'pointerover', function ( e ) {
			var a = chipOf( e );
			if ( a ) {
				load( a.getAttribute( 'data-cat' ) ).catch( function () {} );
			}
		} );

		nav.addEventListener( 'click', function ( e ) {
			var a = chipOf( e );
			if ( ! a || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
				return;
			}
			e.preventDefault();
			if ( a.classList.contains( 'is-current' ) ) {
				return;
			}
			nav.querySelectorAll( 'a.gemr-chip' ).forEach( function ( c ) {
				var on = c === a;
				c.classList.toggle( 'is-current', on );
				if ( on ) {
					c.setAttribute( 'aria-current', 'true' );
				} else {
					c.removeAttribute( 'aria-current' );
				}
			} );
			var current = box.querySelector( '.gemr-news, .gemr-news-empty' );
			if ( current ) {
				current.classList.add( 'is-loading' );
				current.setAttribute( 'aria-busy', 'true' );
			}
			load( a.getAttribute( 'data-cat' ) )
				.then( function ( html ) {
					var tmp = document.createElement( 'div' );
					tmp.innerHTML = html;
					var fresh = tmp.querySelector( '.gemr-news' );
					if ( ! fresh ) {
						fresh = document.createElement( 'p' );
						fresh.className = 'gemr-news-empty';
						fresh.textContent = opts.empty;
					}
					fresh.classList.add( 'is-in' );
					var now = box.querySelector( '.gemr-news, .gemr-news-empty' );
					if ( now ) {
						now.replaceWith( fresh );
					} else {
						status.after( fresh );
					}
					status.textContent = opts.shown.replace( '%s', a.textContent.trim() );
				} )
				.catch( function () {
					window.location.href = a.href; // No connection to the list: open the category page instead.
				} );
		} );
	} );
}() );
