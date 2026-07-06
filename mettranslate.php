<?php
/**
 * Plugin Name:       MetTranslate WP
 * Plugin URI:        https://github.com/ismetdev/mettranslate
 * Description:       Translate English blog posts to Bahasa Melayu Malaysia using the Gemini API, saved as a separate SEO-friendly linked post.
 * Version:           0.3.0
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
define( 'METTRANSLATE_VERSION', '0.3.0' );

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
