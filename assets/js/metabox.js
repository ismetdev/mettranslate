/**
 * MetTranslate editor meta box script.
 *
 * Vanilla JS, no jQuery. Sends the post id to admin-ajax, which creates or
 * updates the linked Malay draft, then shows a link to it. Same pattern as the
 * Phase 2 "Test connection" button.
 */
( function () {
	'use strict';

	var cfg = window.MetTranslateBox || {};
	var i18n = cfg.i18n || {};

	/**
	 * Escape untrusted text before inserting it into the DOM.
	 */
	function escapeHtml( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text == null ? '' : String( text );
		return div.innerHTML;
	}

	/**
	 * Build the success markup: badge, link, status line.
	 */
	function successHtml( data ) {
		return '<p class="mtwp-badge is-good">' + escapeHtml( i18n.created || 'Malay draft ready' ) + '</p>' +
			'<p><a href="' + escapeHtml( data.edit_link ) + '" id="mtwp-box-link">' + escapeHtml( data.title ) + '</a><br />' +
			'<span class="mtwp-box-sub">' + escapeHtml( ( i18n.statusLabel || 'Status:' ) + ' ' + ( data.status || '' ) ) + '</span></p>';
	}

	/**
	 * Build the error markup: badge plus message.
	 */
	function errorHtml( message ) {
		return '<p class="mtwp-badge is-bad">' + escapeHtml( i18n.failed || 'Failed' ) + '</p>' +
			'<p class="mtwp-box-error">' + escapeHtml( message ) + '</p>';
	}

	/**
	 * Indeterminate progress bar markup, shared with the Bulk Translation flow.
	 */
	function progressHtml() {
		return '<div class="mtwp-bulk-bar"><div class="mtwp-bulk-bar-fill is-indeterminate"></div></div>';
	}

	/**
	 * Show a top-of-page notification through the editor's own notice store, so
	 * the core editor is never touched directly. No-op outside the block editor.
	 */
	function notify( type, message ) {
		try {
			if ( window.wp && wp.data && wp.data.dispatch && wp.data.dispatch( 'core/notices' ) ) {
				wp.data.dispatch( 'core/notices' ).createNotice( type, message, { isDismissible: true } );
			}
		} catch ( e ) {
			/* Notices are best-effort; the in-box badge still reports the result. */
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var btn = event.target.closest( '#mtwp-box-translate' );
		if ( ! btn ) {
			return;
		}

		if ( btn.getAttribute( 'data-mode' ) === 'update' &&
			! window.confirm( i18n.confirmUpdate || 'Replace the Malay draft?' ) ) {
			return;
		}

		var result = document.getElementById( 'mtwp-box-result' );
		var original = btn.textContent;

		btn.disabled = true;
		btn.classList.add( 'is-busy' );
		btn.textContent = i18n.working || 'Translating…';

		// Show the shared indeterminate progress bar while the call runs.
		if ( result ) {
			result.innerHTML = progressHtml();
		}

		var params = new URLSearchParams();
		params.append( 'action', cfg.action );
		params.append( 'nonce', cfg.nonce || '' );
		params.append( 'post_id', btn.getAttribute( 'data-post' ) );

		fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: params.toString()
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( json && json.success ) {
					if ( result ) {
						result.innerHTML = successHtml( json.data || {} );
					}
					btn.setAttribute( 'data-mode', 'update' );
					original = i18n.updateLabel || 'Update Malay draft';
					notify( 'success', i18n.created || 'Malay draft ready' );
				} else {
					var msg = ( json && json.data && json.data.message ) || ( i18n.failed || 'Failed' );
					if ( result ) {
						result.innerHTML = errorHtml( msg );
					}
					notify( 'error', msg );
				}
			} )
			.catch( function () {
				var netMsg = i18n.network || 'Network error.';
				if ( result ) {
					result.innerHTML = errorHtml( netMsg );
				}
				notify( 'error', netMsg );
			} )
			.finally( function () {
				btn.disabled = false;
				btn.classList.remove( 'is-busy' );
				btn.textContent = original;
			} );
	} );
}() );
