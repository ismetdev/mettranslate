<?php
/**
 * Plugin Name:       MetTranslate WP
 * Plugin URI:        https://github.com/ismetdev/mettranslate
 * Description:       Translate posts between English and Bahasa Melayu Malaysia with your choice of AI engine, saved as separate, SEO-friendly linked posts.
 * Version:           0.9.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ismetdev
 * Author URI:        https://github.com/ismetdev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mettranslate
 * Domain Path:       /languages
 *
 * @package MetTranslate
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version. Keep in sync with the header above and Git tags.
 */
define( 'METTRANSLATE_VERSION', '0.9.1' );

/**
 * Absolute path to the plugin directory, with trailing slash.
 * e.g. /wp-content/plugins/mettranslate/
 */
define( 'METTRANSLATE_PATH', plugin_dir_path( __FILE__ ) );

/**
 * URL to the plugin directory, with trailing slash.
 */
define( 'METTRANSLATE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Full path to the main plugin file. Used for activation hooks and links.
 */
define( 'METTRANSLATE_FILE', __FILE__ );

/**
 * Plugin basename, e.g. mettranslate/mettranslate.php
 */
define( 'METTRANSLATE_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Auto-updater. Checks GitHub for newer releases and shows the update on the
 * Plugins and Updates screens, so the plugin updates like any other. Uses the
 * bundled Plugin Update Checker library (YahnisElsts, v5), the same approach as
 * the Haraka plugin.
 */
require_once METTRANSLATE_PATH . 'libs/plugin-update-checker/plugin-update-checker.php';
$mettranslate_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	'https://github.com/ismetdev/mettranslate/',
	METTRANSLATE_FILE,
	'mettranslate'
);
$mettranslate_update_checker->setBranch( 'main' );

// Authenticate with GitHub only when a token is provided. Not needed while the
// repository is public. Define METTRANSLATE_GITHUB_TOKEN in wp-config.php to use
// one; it is never committed to the repository.
if ( defined( 'METTRANSLATE_GITHUB_TOKEN' ) && METTRANSLATE_GITHUB_TOKEN ) {
	$mettranslate_update_checker->setAuthentication( METTRANSLATE_GITHUB_TOKEN );
}

// Deliver updates from the zip attached to each GitHub Release, so the plugin
// unpacks into a clean mettranslate/ folder.
$mettranslate_update_checker->getVcsApi()->enableReleaseAssets();

/**
 * Load the core loader class, which is responsible for requiring and
 * initialising every other part of the plugin.
 */
require_once METTRANSLATE_PATH . 'includes/core/class-mettranslate-loader.php';

/**
 * Activation hook. Runs once when the plugin is activated.
 *
 * @return void
 */
function mettranslate_activate() {
	require_once METTRANSLATE_PATH . 'includes/core/class-mettranslate-activator.php';
	MetTranslate_Activator::activate();
}
register_activation_hook( __FILE__, 'mettranslate_activate' );

/**
 * Deactivation hook. Runs once when the plugin is deactivated.
 *
 * @return void
 */
function mettranslate_deactivate() {
	require_once METTRANSLATE_PATH . 'includes/core/class-mettranslate-deactivator.php';
	MetTranslate_Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'mettranslate_deactivate' );

/**
 * Boot the plugin on plugins_loaded so all WordPress APIs are available.
 *
 * @return void
 */
function mettranslate_run() {
	$loader = new MetTranslate_Loader();
	$loader->run();
}
add_action( 'plugins_loaded', 'mettranslate_run' );
