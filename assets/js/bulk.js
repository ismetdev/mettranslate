/**
 * MetTranslate Bulk Translation page script.
 *
 * Vanilla JS, no jQuery. Drives the scaled run: start snapshots the queue, then
 * step is polled one chunk at a time until done. The button is disabled for the
 * whole run, progress updates live, and the job state lives server-side so a
 * page reload resumes the run instead of restarting it.
 */
( function () {
	'use strict';

	var cfg = window.MetTranslateBulk || {};
	var i18n = cfg.i18n || {};
	var actions = cfg.actions || {};

	// Confirm destructive row actions (Delete & unpair) anywhere on the page.
	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( '.mtwp-confirm' );
		if ( ! link ) {
			return;
		}
		var message = link.getAttribute( 'data-confirm' ) || 'Are you sure?';
		if ( ! window.confirm( message ) ) {
			event.preventDefault();
		}
	} );

	var btn = document.getElementById( 'mtwp-bulk-run' );
	if ( ! btn ) {
		return;
	}

	var statusEl = document.getElementById( 'mtwp-bulk-status' );
	var bar = document.getElementById( 'mtwp-bulk-bar' );
	var fill = document.getElementById( 'mtwp-bulk-bar-fill' );
	var notice = document.getElementById( 'mtwp-bulk-notice' );

	var running = false;

	/**
	 * Escape untrusted text before inserting it into the DOM.
	 */
	function escapeHtml( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text == null ? '' : String( text );
		return div.innerHTML;
	}

	/**
	 * Fill a gettext-style template using positional (%1$s, %2$s) or, failing
	 * that, sequential (%s) placeholders. Keeps the script dependency-free while
	 * using standard translatable tokens on the PHP side.
	 */
	function fmt( template, a, b ) {
		var str = String( template || '' );
		if ( str.indexOf( '%1$s' ) !== -1 || str.indexOf( '%2$s' ) !== -1 ) {
			return str.replace( /%1\$s/g, a ).replace( /%2\$s/g, b );
		}
		var args = [ a, b ];
		var i = 0;
		return str.replace( /%s/g, function () {
			return i < args.length ? args[ i++ ] : '';
		} );
	}

	/**
	 * POST an AJAX action and resolve with the parsed JSON.
	 */
	function post( action ) {
		var params = new URLSearchParams();
		params.append( 'action', action );
		params.append( 'nonce', cfg.nonce || '' );

		return fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: params.toString()
		} ).then( function ( response ) {
			return response.json();
		} );
	}

	function disableButton() {
		btn.disabled = true;
		btn.classList.add( 'is-busy' );
	}

	function enableButton() {
		btn.disabled = false;
		btn.classList.remove( 'is-busy' );
	}

	function renderProgress( p ) {
		if ( ! p || ! p.total ) {
			return;
		}
		if ( bar ) {
			bar.hidden = false;
		}
		if ( fill ) {
			var pct = Math.round( ( p.processed / p.total ) * 100 );
			fill.style.width = pct + '%';
		}
		if ( statusEl ) {
			statusEl.textContent = fmt( i18n.progress, p.processed, p.total );
		}
	}

	function showComplete( p ) {
		if ( ! notice ) {
			return;
		}
		var msg = fmt( i18n.complete, p.created, p.total );
		if ( p.errors ) {
			msg += ' ' + fmt( i18n.withErrors, p.errors );
		}

		var html = '<p>' + escapeHtml( msg ) + '</p>';
		if ( p.errorList && p.errorList.length ) {
			html += '<ul class="mtwp-bulk-errors">';
			p.errorList.forEach( function ( line ) {
				html += '<li>' + escapeHtml( line ) + '</li>';
			} );
			html += '</ul>';
		}
		html += '<p><button type="button" class="button" id="mtwp-bulk-clear">' +
			escapeHtml( i18n.clear || 'Clear' ) + '</button></p>';

		notice.className = 'notice notice-success mtwp-bulk-complete';
		notice.innerHTML = html;
		notice.hidden = false;

		var clearBtn = document.getElementById( 'mtwp-bulk-clear' );
		if ( clearBtn ) {
			clearBtn.addEventListener( 'click', function () {
				post( actions.clear ).then( function () {
					notice.hidden = true;
					notice.innerHTML = '';
					if ( bar ) {
						bar.hidden = true;
					}
					if ( fill ) {
						fill.style.width = '0%';
					}
					if ( statusEl ) {
						statusEl.textContent = '';
					}
				} );
			} );
		}
	}

	function fail( message ) {
		if ( statusEl ) {
			statusEl.textContent = message;
		}
		enableButton();
		running = false;
	}

	/**
	 * Process one chunk, then recurse until the job reports done.
	 */
	function step() {
		post( actions.step ).then( function ( json ) {
			if ( ! json || ! json.success ) {
				// Another step holds the chunk lock; wait briefly and retry
				// instead of aborting the run.
				if ( json && json.data && json.data.busy ) {
					setTimeout( step, 1500 );
					return;
				}
				fail( ( json && json.data && json.data.message ) || i18n.error || 'Error.' );
				return;
			}
			var p = json.data;
			renderProgress( p );
			if ( p.status === 'done' ) {
				enableButton();
				running = false;
				showComplete( p );
			} else {
				step();
			}
		} ).catch( function () {
			fail( i18n.network || 'Network error.' );
		} );
	}

	btn.addEventListener( 'click', function () {
		if ( running ) {
			return;
		}
		running = true;
		disableButton();
		if ( notice ) {
			notice.hidden = true;
		}
		if ( statusEl ) {
			statusEl.textContent = i18n.starting || 'Starting…';
		}

		post( actions.start ).then( function ( json ) {
			if ( ! json || ! json.success ) {
				fail( ( json && json.data && json.data.message ) || i18n.error || 'Error.' );
				return;
			}
			var p = json.data;
			if ( p.status === 'done' && p.total === 0 ) {
				enableButton();
				running = false;
				if ( statusEl ) {
					statusEl.textContent = i18n.nothing || 'Nothing to translate.';
				}
				return;
			}
			renderProgress( p );
			if ( p.status === 'done' ) {
				enableButton();
				running = false;
				showComplete( p );
			} else {
				step();
			}
		} ).catch( function () {
			fail( i18n.network || 'Network error.' );
		} );
	} );

	// On load, resume a job that is still running, or show a finished one.
	post( actions.status ).then( function ( json ) {
		if ( ! json || ! json.success ) {
			return;
		}
		var p = json.data;
		if ( p.status === 'running' ) {
			running = true;
			disableButton();
			renderProgress( p );
			step();
		} else if ( p.status === 'done' && p.total > 0 ) {
			renderProgress( p );
			showComplete( p );
		}
	} );
}() );
