<?php
/**
 * MetTranslate uninstall handler.
 *
 * Runs only when the plugin is DELETED from Plugins, not on deactivation.
 * Removes the plugin's own settings and the small link meta it adds to posts,
 * so nothing is left behind in the database.
 *
 * It deliberately keeps the translated posts and their images. Those are real
 * content the site owner created, and a plugin must not delete a user's posts
 * on uninstall.
 *
 * Values are hardcoded here on purpose: uninstall.php runs on its own, without
 * the plugin's classes loaded.
 *
 * @package MetTranslate
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! current_user_can( 'activate_plugins' ) ) {
	exit;
}

/**
 * Remove MetTranslate data for the current site.
 *
 * @return void
 */
function mettranslate_uninstall_cleanup() {
	// Plugin options.
	delete_option( 'mettranslate_settings' );
	delete_option( 'mettranslate_version' );
	delete_option( 'mettranslate_bulk_job' );

	// Link meta keys added to posts. The posts themselves are kept.
	$meta_keys = array(
		'_mettranslate_translation_id',
		'_mettranslate_source_id',
		'_mettranslate_lang',
		'_mettranslate_is_translation',
		'_mettranslate_needs_review',
	);
	foreach ( $meta_keys as $meta_key ) {
		delete_post_meta_by_key( $meta_key );
	}
}

if ( is_multisite() ) {
	// Clean every site in the network.
	$site_ids = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		mettranslate_uninstall_cleanup();
		restore_current_blog();
	}
} else {
	mettranslate_uninstall_cleanup();
}
