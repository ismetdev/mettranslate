<?php
/**
 * Fired during plugin activation.
 *
 * Seeds the default settings option if it does not already exist, so later
 * phases can read a predictable structure. Nothing destructive happens here.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Activator
 */
class MetTranslate_Activator {

	/**
	 * Option key that stores all plugin settings as a single array.
	 */
	const OPTION_KEY = 'mettranslate_settings';

	/**
	 * Run activation tasks.
	 *
	 * @return void
	 */
	public static function activate() {
		self::seed_default_settings();

		// Store the version so future upgrade routines can compare.
		update_option( 'mettranslate_version', METTRANSLATE_VERSION );
	}

	/**
	 * Create the settings option with sensible defaults if missing.
	 * Uses add_option so an existing configuration is never overwritten.
	 * Defaults come from MetTranslate_Settings so there is one source of truth.
	 *
	 * @return void
	 */
	private static function seed_default_settings() {
		// The settings class holds the canonical default structure.
		require_once METTRANSLATE_PATH . 'includes/admin/class-mettranslate-settings.php';
		add_option( self::OPTION_KEY, MetTranslate_Settings::get_defaults() );
	}
}
