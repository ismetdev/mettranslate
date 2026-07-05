/**
 * MetTranslate admin scripts.
 *
 * Vanilla JS, no jQuery dependency. Handles the show/hide toggle on the
 * API key field. Tab switching is plain links (page reload), which keeps
 * each tab's state in the URL and the code simple.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var btn = event.target.closest( '.mtwp-toggle-visibility' );
		if ( ! btn ) {
			return;
		}

		var targetId = btn.getAttribute( 'data-target' );
		var input = document.getElementById( targetId );
		if ( ! input ) {
			return;
		}

		if ( input.type === 'password' ) {
			input.type = 'text';
			btn.textContent = btn.getAttribute( 'data-hide-label' ) || 'Hide';
		} else {
			input.type = 'password';
			btn.textContent = btn.getAttribute( 'data-show-label' ) || 'Show';
		}
	} );
}() );
