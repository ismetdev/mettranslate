<?php
/**
 * Import / Export tab.
 *
 * Exports settings as JSON (API key excluded unless opted in), imports the
 * same, and shows a live read-only preview of what is currently stored.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Notices from redirect after import.
$notice = isset( $_GET['mtwp_notice'] ) ? sanitize_key( wp_unslash( $_GET['mtwp_notice'] ) ) : '';
if ( $notice ) {
	$map = array(
		'import_ok'      => array( 'is-good', __( 'Settings imported successfully.', 'mettranslate' ) ),
		'import_invalid' => array( 'is-bad', __( 'That file is not a valid MetTranslate export.', 'mettranslate' ) ),
		'import_nofile'  => array( 'is-bad', __( 'Please choose a file to import.', 'mettranslate' ) ),
	);
	if ( isset( $map[ $notice ] ) ) {
		printf(
			'<div class="mtwp-callout %1$s">%2$s</div>',
			esc_attr( $map[ $notice ][0] ),
			esc_html( $map[ $notice ][1] )
		);
	}
}

// Build a masked preview of stored settings. Mask every engine key, not just
// Gemini, so the preview never reveals a Claude/Groq key in clear text.
$preview = $settings;
foreach ( MetTranslate_Settings::key_constants() as $engine => $meta ) {
	$field = $meta['option'];
	if ( MetTranslate_Settings::key_is_locked( $engine ) ) {
		$preview[ $field ] = esc_html__( '(set via wp-config.php — not stored)', 'mettranslate' );
	} elseif ( ! empty( $preview[ $field ] ) ) {
		$preview[ $field ] = str_repeat( '•', 8 ) . ' (' . strlen( $preview[ $field ] ) . ' ' . esc_html__( 'chars', 'mettranslate' ) . ')';
	}
}
$preview_json = wp_json_encode( $preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Import / Export', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc"><?php esc_html_e( 'Move your configuration between sites. Export here, import on the other site, and skip retyping your rules.', 'mettranslate' ); ?></p>

	<div class="mtwp-grid-2">
		<div class="mtwp-subcard">
			<h3 class="mtwp-subtitle"><?php esc_html_e( 'Export', 'mettranslate' ); ?></h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mettranslate_export" />
				<?php wp_nonce_field( 'mettranslate_export' ); ?>

				<label class="mtwp-check">
					<input type="checkbox" name="include_api_key" value="1" />
					<span><?php esc_html_e( 'Include API key in the export', 'mettranslate' ); ?></span>
				</label>
				<p class="mtwp-help"><?php esc_html_e( 'Off by default. Only include the key if you trust where this file will be stored.', 'mettranslate' ); ?></p>

				<?php submit_button( __( 'Download export file', 'mettranslate' ), 'primary', 'submit', false ); ?>
			</form>
		</div>

		<div class="mtwp-subcard">
			<h3 class="mtwp-subtitle"><?php esc_html_e( 'Import', 'mettranslate' ); ?></h3>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mettranslate_import" />
				<?php wp_nonce_field( 'mettranslate_import' ); ?>

				<input type="file" name="import_file" accept="application/json,.json" class="mtwp-file" />
				<p class="mtwp-help"><?php esc_html_e( 'Importing overwrites your current settings with the file contents.', 'mettranslate' ); ?></p>

				<?php submit_button( __( 'Import settings', 'mettranslate' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
	</div>

	<h3 class="mtwp-subtitle"><?php esc_html_e( 'Current stored data', 'mettranslate' ); ?></h3>
	<p class="mtwp-help"><?php esc_html_e( 'Read-only preview of what will be exported. The API key is masked here for safety.', 'mettranslate' ); ?></p>
	<pre class="mtwp-code"><?php echo esc_html( $preview_json ); ?></pre>
</div>
