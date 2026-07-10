<?php
/**
 * Fired during plugin deactivation.
 *
 * Deliberately does NOT delete settings or content. Deactivation should be
 * reversible. Data removal belongs in an uninstall routine, added later only
 * if you decide you want it.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Deactivator
 */
class MetTranslate_Deactivator {

	/**
	 * Run deactivation tasks.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// Clear any in-flight bulk job so a stalled run-lock never blocks a
		// future run after reactivation. Settings and content are kept.
		delete_option( 'mettranslate_bulk_job' );
	}
}
