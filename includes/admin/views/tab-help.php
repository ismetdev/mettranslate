<?php
/**
 * Help / About tab.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Help / About', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc"><?php esc_html_e( 'What this plugin does and how to get set up.', 'mettranslate' ); ?></p>

	<div class="mtwp-subcard">
		<h3 class="mtwp-subtitle"><?php esc_html_e( 'How it works', 'mettranslate' ); ?></h3>
		<ol class="mtwp-list">
			<li><?php esc_html_e( 'Add a free Gemini API key under the Gemini API tab.', 'mettranslate' ); ?></li>
			<li><?php esc_html_e( 'Set your writing rules under Translation Rules.', 'mettranslate' ); ?></li>
			<li><?php esc_html_e( 'From a post, translate to Bahasa Melayu. A linked Malay post is created as a draft.', 'mettranslate' ); ?></li>
			<li><?php esc_html_e( 'Fill the four Yoast fields on the Malay post, then publish.', 'mettranslate' ); ?></li>
		</ol>
		<p class="mtwp-help"><?php esc_html_e( 'Editor and front-end features arrive in later build phases.', 'mettranslate' ); ?></p>
	</div>

	<div class="mtwp-subcard">
		<h3 class="mtwp-subtitle"><?php esc_html_e( 'Details', 'mettranslate' ); ?></h3>
		<table class="mtwp-kv">
			<tr>
				<th><?php esc_html_e( 'Version', 'mettranslate' ); ?></th>
				<td><?php echo esc_html( METTRANSLATE_VERSION ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Engine', 'mettranslate' ); ?></th>
				<td><?php esc_html_e( 'Google Gemini (free tier)', 'mettranslate' ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Storage', 'mettranslate' ); ?></th>
				<td><?php esc_html_e( 'Separate linked post with hreflang', 'mettranslate' ); ?></td>
			</tr>
		</table>
	</div>
</div>
