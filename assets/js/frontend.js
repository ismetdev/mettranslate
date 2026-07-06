/**
 * MetTranslate floating language switch (front end).
 *
 * Desktop uses CSS hover to reveal the other language. Touch screens have no
 * hover, so the first tap opens the switch and the next tap follows the link.
 * A tap outside closes it.
 */
( function () {
	'use strict';

	function closeAll( except ) {
		var open = document.querySelectorAll( '[data-mtwp-switch].is-open' );
		for ( var i = 0; i < open.length; i++ ) {
			if ( open[ i ] !== except ) {
				open[ i ].classList.remove( 'is-open' );
			}
		}
	}

	var canHover = window.matchMedia && window.matchMedia( '(hover: hover)' ).matches;

	document.addEventListener( 'click', function ( event ) {
		var sw = event.target.closest( '[data-mtwp-switch]' );

		// A click outside any switch closes open ones.
		if ( ! sw ) {
			closeAll( null );
			return;
		}

		// On devices that support hover, CSS already handles the reveal.
		if ( canHover ) {
			return;
		}

		if ( ! sw.classList.contains( 'is-open' ) ) {
			// First tap: open the switch, do not navigate yet.
			event.preventDefault();
			closeAll( sw );
			sw.classList.add( 'is-open' );
			return;
		}

		// Already open: tapping the active language just closes it.
		var item = event.target.closest( '.mtwp-switch-item' );
		if ( item && item.classList.contains( 'is-active' ) ) {
			event.preventDefault();
			sw.classList.remove( 'is-open' );
		}
		// Tapping the other language falls through and navigates.
	} );
}() );
