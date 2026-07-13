<?php
/**
 * Core loader.
 *
 * Requires the files each subsystem needs and wires them up. The admin, API,
 * and frontend subsystems each have their require/init lines here so the
 * growth point is obvious and centralised.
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

		// Translation engines. Static utilities invoked programmatically (admin
		// test connection, editor meta box, bulk flow), so no init hook needed.
		// The dispatcher routes to the selected provider adapter.
		require_once METTRANSLATE_PATH . 'includes/api/class-mettranslate-http.php';
		require_once METTRANSLATE_PATH . 'includes/api/class-mettranslate-engine.php';
		require_once METTRANSLATE_PATH . 'includes/api/class-mettranslate-gemini.php';
		require_once METTRANSLATE_PATH . 'includes/api/class-mettranslate-claude.php';
		require_once METTRANSLATE_PATH . 'includes/api/class-mettranslate-groq.php';
		require_once METTRANSLATE_PATH . 'includes/api/class-mettranslate-mock.php';

		if ( is_admin() ) {
			require_once METTRANSLATE_PATH . 'includes/admin/trait-mettranslate-post-copy.php';
			require_once METTRANSLATE_PATH . 'includes/admin/class-mettranslate-admin.php';
			require_once METTRANSLATE_PATH . 'includes/admin/class-mettranslate-metabox.php';
			require_once METTRANSLATE_PATH . 'includes/admin/class-mettranslate-bulk.php';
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

		$bulk = new MetTranslate_Bulk();
		$bulk->init();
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
