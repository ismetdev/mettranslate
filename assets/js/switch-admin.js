/**
 * MetTranslate Language Switch tab: live preview and reset.
 *
 * Reads the control values, mirrors them into a preview switch inside the
 * stage, and lets the user flip the preview page language. Reset to default
 * fills the controls with the defaults and refreshes the preview. Nothing is
 * saved until the form is submitted.
 */
( function () {
	'use strict';

	var cfg = window.MetTranslateSwitch || {};
	var flags = cfg.flags || {};
	var defaults = cfg.defaults || {};

	var form = document.getElementById( 'mtwp-sw-form' );
	var mount = document.getElementById( 'mtwp-sw-mount' );
	var hint = document.querySelector( '.mtwp-switch-stage-hint' );
	if ( ! form || ! mount ) {
		return;
	}

	function escapeHtml( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text == null ? '' : String( text );
		return div.innerHTML;
	}

	function field( name ) {
		return form.querySelector( '[name="mettranslate_settings[' + name + ']"]' );
	}

	function isChecked( name ) {
		var el = field( name );
		return !! ( el && el.checked );
	}

	function textVal( name ) {
		var el = field( name );
		return el ? el.value : '';
	}

	function positionVal() {
		var el = form.querySelector( '[name="mettranslate_settings[switch_position]"]:checked' );
		return el ? el.value : 'bottom-right';
	}

	function previewLang() {
		var el = form.parentNode.parentNode.querySelector( '[name="mtwp_sw_preview_lang"]:checked' ) ||
			document.querySelector( '[name="mtwp_sw_preview_lang"]:checked' );
		return el ? el.value : 'en';
	}

	function itemHtml( flagSrc, label, isActive, showFlag, showName ) {
		var inner = '';
		if ( showFlag ) {
			inner += '<img class="mtwp-switch-flag" src="' + escapeHtml( flagSrc ) + '" alt="" width="20" height="14" />';
		}
		if ( showName ) {
			inner += '<span class="mtwp-switch-name">' + escapeHtml( label ) + '</span>';
		}
		return '<li class="mtwp-switch-item' + ( isActive ? ' is-active' : '' ) + '">' +
			'<a class="mtwp-switch-link" href="#" onclick="return false;">' + inner + '</a></li>';
	}

	function render() {
		var enabled = isChecked( 'switch_enabled' );
		var showFlag = isChecked( 'switch_show_flag' );
		var showName = isChecked( 'switch_show_name' );
		if ( ! showFlag && ! showName ) {
			showName = true;
		}
		var pos = positionVal();
		var onEnglish = previewLang() === 'en';

		var active, other;
		if ( onEnglish ) {
			active = { flag: flags.en, label: textVal( 'switch_label_en_on_en' ) };
			other = { flag: flags.ms, label: textVal( 'switch_label_ms_on_en' ) };
		} else {
			active = { flag: flags.ms, label: textVal( 'switch_label_ms_on_ms' ) };
			other = { flag: flags.en, label: textVal( 'switch_label_en_on_ms' ) };
		}

		var cls = 'mtwp-switch mtwp-switch--preview is-' + pos + ( enabled ? '' : ' is-dimmed' );
		mount.innerHTML = '<nav class="' + cls + '"><ul class="mtwp-switch-list">' +
			itemHtml( active.flag, active.label, true, showFlag, showName ) +
			itemHtml( other.flag, other.label, false, showFlag, showName ) +
			'</ul></nav>';

		if ( hint ) {
			hint.textContent = enabled
				? ( cfg.hoverHint || 'Preview. Hover the switch to see the reveal.' )
				: ( cfg.offHint || 'The switch is turned off. Turn it on and save to show it.' );
		}
	}

	function applyDefaults() {
		var setCheck = function ( name, on ) {
			var el = field( name );
			if ( el ) {
				el.checked = !! on;
			}
		};
		var setText = function ( name, val ) {
			var el = field( name );
			if ( el ) {
				el.value = val;
			}
		};
		var setPos = function ( val ) {
			var el = form.querySelector( '[name="mettranslate_settings[switch_position]"][value="' + val + '"]' );
			if ( el ) {
				el.checked = true;
			}
		};

		setCheck( 'switch_enabled', defaults.switch_enabled );
		setCheck( 'switch_show_flag', defaults.switch_show_flag );
		setCheck( 'switch_show_name', defaults.switch_show_name );
		setPos( defaults.switch_position || 'bottom-right' );
		setText( 'switch_label_en_on_en', defaults.switch_label_en_on_en || '' );
		setText( 'switch_label_ms_on_en', defaults.switch_label_ms_on_en || '' );
		setText( 'switch_label_en_on_ms', defaults.switch_label_en_on_ms || '' );
		setText( 'switch_label_ms_on_ms', defaults.switch_label_ms_on_ms || '' );
		render();
	}

	// Live update on any change or typing in the form.
	form.addEventListener( 'input', render );
	form.addEventListener( 'change', render );

	// Preview language radios live outside the form.
	var langRadios = document.querySelectorAll( '[name="mtwp_sw_preview_lang"]' );
	for ( var i = 0; i < langRadios.length; i++ ) {
		langRadios[ i ].addEventListener( 'change', render );
	}

	var resetBtn = document.getElementById( 'mtwp-sw-reset' );
	if ( resetBtn ) {
		resetBtn.addEventListener( 'click', applyDefaults );
	}

	render();
}() );
