<?php
/**
 * Gemini API tab.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$api_key = isset( $settings['api_key'] ) ? $settings['api_key'] : '';
$model   = isset( $settings['model'] ) ? $settings['model'] : 'gemini-flash-latest';

// Model choices. Values are Gemini API model identifiers; verify current
// availability in Google AI Studio before relying on any single one.
$models = array(
	'gemini-flash-latest'      => __( 'Gemini Flash (latest) — recommended, free tier', 'mettranslate' ),
	'gemini-flash-lite-latest' => __( 'Gemini Flash-Lite (latest) — faster, higher RPM', 'mettranslate' ),
);
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Gemini API', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc"><?php esc_html_e( 'Connect to Google Gemini. The free tier is enough for a blog. Keep billing disabled on the API project to stay on the free tier.', 'mettranslate' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( MetTranslate_Settings::OPTION_GROUP ); ?>

		<div class="mtwp-field">
			<label class="mtwp-label" for="mtwp-api-key"><?php esc_html_e( 'API key', 'mettranslate' ); ?></label>
			<div class="mtwp-input-row">
				<input type="password" id="mtwp-api-key" class="mtwp-input mtwp-input-mono"
					autocomplete="off" spellcheck="false"
					name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[api_key]"
					value="<?php echo esc_attr( $api_key ); ?>" />
				<button type="button" class="button mtwp-toggle-visibility" data-target="mtwp-api-key">
					<?php esc_html_e( 'Show', 'mettranslate' ); ?>
				</button>
			</div>
			<p class="mtwp-help">
				<?php esc_html_e( 'Get a free key from Google AI Studio. Your key is stored in your database and never shared.', 'mettranslate' ); ?>
			</p>
		</div>

		<div class="mtwp-field">
			<label class="mtwp-label" for="mtwp-model"><?php esc_html_e( 'Model', 'mettranslate' ); ?></label>
			<select id="mtwp-model" class="mtwp-input"
				name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[model]">
				<?php foreach ( $models as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $model, $value ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="mtwp-help"><?php esc_html_e( 'Flash is the recommended default for quality and cost.', 'mettranslate' ); ?></p>
		</div>

		<?php submit_button( __( 'Save changes', 'mettranslate' ), 'primary mtwp-submit' ); ?>
	</form>

	<hr class="mtwp-divider" />

	<div class="mtwp-field">
		<button type="button" class="button button-secondary" id="mtwp-test-connection">
			<?php esc_html_e( 'Test connection', 'mettranslate' ); ?>
		</button>
		<p class="mtwp-help">
			<?php esc_html_e( 'Sends one short test translation using your saved key. Save your key first.', 'mettranslate' ); ?>
		</p>
		<div id="mtwp-test-result" class="mtwp-test-result" aria-live="polite"></div>
	</div>
</div>
