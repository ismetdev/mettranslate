<?php
/**
 * Core loader.
 *
 * Requires the files each subsystem needs and wires them up. For Phase 0
 * this only loads i18n. Admin, API and frontend subsystems are added in
 * later phases; their require/init lines live here so the growth point is
 * obvious and centralised.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Loader
 */
class MetTranslate_Loader {

	/**
	 * Wire up everything the plugin needs.
	 *
	 * @return void
	 */
	public function run() {
		$this->load_dependencies();
		$this->set_locale();

		if ( is_admin() ) {
			$this->init_admin();
		} else {
			$this->init_frontend();
		}
	}

	/**
	 * Require the class files this loader is responsible for.
	 *
	 * @return void
	 */
	private function load_dependencies() {
		require_once METTRANSLATE_PATH . 'includes/admin/class-mettranslate-settings.php';

		// Gemini client. Static utility invoked programmatically (admin test
		// connection now, editor meta box in Phase 3), so no init hook needed.
		require_once METTRANSLATE_PATH . 'includes/api/class-mettranslate-gemini.php';

		if ( is_admin() ) {
			require_once METTRANSLATE_PATH . 'includes/admin/class-mettranslate-admin.php';
			require_once METTRANSLATE_PATH . 'includes/admin/class-mettranslate-metabox.php';
		} else {
			require_once METTRANSLATE_PATH . 'includes/frontend/class-mettranslate-frontend.php';
		}
	}

	/**
	 * Boot the admin settings page.
	 *
	 * @return void
	 */
	private function init_admin() {
		$admin = new MetTranslate_Admin();
		$admin->init();

		$metabox = new MetTranslate_Metabox();
		$metabox->init();
	}

	/**
	 * Boot the front-end output (hreflang tags and the language switch).
	 *
	 * @return void
	 */
	private function init_frontend() {
		$frontend = new MetTranslate_Frontend();
		$frontend->init();
	}

	/**
	 * Load the plugin text domain for translations.
	 *
	 * @return void
	 */
	private function set_locale() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Register the .mo/.po location.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'mettranslate',
			false,
			dirname( METTRANSLATE_BASENAME ) . '/languages'
		);
	}
}
