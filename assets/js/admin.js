/**
 * MetTranslate admin scripts.
 *
 * Vanilla JS, no jQuery dependency. Handles the show/hide toggle on the
 * API key field and the Gemini "Test connection" button. Tab switching is
 * plain links (page reload), which keeps each tab's state in the URL and the
 * code simple.
 */
( function () {
	'use strict';

	var cfg = window.MetTranslate || {};
	var i18n = cfg.i18n || {};

	// Show only the field group for the selected engine.
	var engineSelect = document.getElementById( 'mtwp-engine' );
	if ( engineSelect ) {
		var groups = document.querySelectorAll( '.mtwp-engine-fields' );
		var syncEngine = function () {
			var value = engineSelect.value;
			groups.forEach( function ( group ) {
				group.hidden = ( group.getAttribute( 'data-engine' ) !== value );
			} );
		};
		engineSelect.addEventListener( 'change', syncEngine );
		syncEngine();
	}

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

	/**
	 * Render a badge + optional detail into the result container.
	 */
	function renderResult( target, state, badgeText, detailHtml ) {
		if ( ! target ) {
			return;
		}
		var html = '<span class="mtwp-badge ' + state + '">' + badgeText + '</span>';
		if ( detailHtml ) {
			html += '<div class="mtwp-callout">' + detailHtml + '</div>';
		}
		target.innerHTML = html;
	}

	/**
	 * Escape untrusted text before inserting it into the DOM.
	 */
	function escapeHtml( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text == null ? '' : String( text );
		return div.innerHTML;
	}

	document.addEventListener( 'click', function ( event ) {
		var btn = event.target.closest( '#mtwp-test-connection' );
		if ( ! btn ) {
			return;
		}

		var result = document.getElementById( 'mtwp-test-result' );
		var original = btn.textContent;

		btn.disabled = true;
		btn.textContent = i18n.testing || 'Testing…';
		if ( result ) {
			result.innerHTML = '';
		}

		fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: new URLSearchParams( {
				action: 'mettranslate_test_connection',
				nonce: cfg.nonce || ''
			} ).toString()
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( json && json.success ) {
					var d = json.data || {};
					var detail = '<div class="mtwp-test-sample"><strong>EN:</strong> ' +
						escapeHtml( d.sample_en ) + '</div>' +
						'<div class="mtwp-test-sample"><strong>BM:</strong> ' +
						escapeHtml( d.sample_bm ) + '</div>';
					if ( d.model ) {
						detail += '<div class="mtwp-help">' + escapeHtml( d.model ) + '</div>';
					}
					renderResult( result, 'is-good', i18n.connected || 'Connected', detail );
				} else {
					var msg = ( json && json.data && json.data.message ) || ( i18n.failed || 'Failed' );
					renderResult( result, 'is-bad', i18n.failed || 'Failed', escapeHtml( msg ) );
				}
			} )
			.catch( function () {
				renderResult( result, 'is-bad', i18n.failed || 'Failed', escapeHtml( i18n.network || 'Network error.' ) );
			} )
			.finally( function () {
				btn.disabled = false;
				btn.textContent = original;
			} );
	} );
}() );
