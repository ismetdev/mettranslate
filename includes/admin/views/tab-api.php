<?php
/**
 * Translation Engine tab.
 *
 * Pick the engine; the API key and model fields shown match the selection. A
 * single form saves everything. Test connection exercises the saved engine, so
 * save before testing.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$engine  = MetTranslate_Settings::get_engine();
$engines = MetTranslate_Engine::engines();
$opt     = MetTranslate_Settings::OPTION_KEY;

// Gemini fields.
$api_key = isset( $settings['api_key'] ) ? $settings['api_key'] : '';
$model   = isset( $settings['model'] ) ? $settings['model'] : 'gemini-2.0-flash-lite';
$models  = array(
	'gemini-2.0-flash-lite'    => __( 'Gemini 2.0 Flash-Lite — highest free-tier limits', 'mettranslate' ),
	'gemini-2.5-flash'         => __( 'Gemini 2.5 Flash — current stable, best quality', 'mettranslate' ),
	'gemini-2.0-flash'         => __( 'Gemini 2.0 Flash — stable, fast', 'mettranslate' ),
	'gemini-1.5-flash'         => __( 'Gemini 1.5 Flash — older, widely available', 'mettranslate' ),
	'gemini-flash-latest'      => __( 'Gemini Flash (latest alias) — may point at a preview model', 'mettranslate' ),
	'gemini-flash-lite-latest' => __( 'Gemini Flash-Lite (latest alias)', 'mettranslate' ),
);
$is_known_model = array_key_exists( $model, $models );
$custom_model   = $is_known_model ? '' : $model;

// Claude / Groq fields.
$claude_key   = isset( $settings['claude_api_key'] ) ? $settings['claude_api_key'] : '';
$claude_model = isset( $settings['claude_model'] ) ? $settings['claude_model'] : '';
$groq_key     = isset( $settings['groq_api_key'] ) ? $settings['groq_api_key'] : '';
$groq_model   = isset( $settings['groq_model'] ) ? $settings['groq_model'] : '';

// Keys defined in wp-config.php are read-only here and kept out of the DB.
$gemini_locked = MetTranslate_Settings::key_is_locked( 'gemini' );
$claude_locked = MetTranslate_Settings::key_is_locked( 'claude' );
$groq_locked   = MetTranslate_Settings::key_is_locked( 'groq' );
$locked_note   = __( 'Set via wp-config.php; managed there, not here.', 'mettranslate' );
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Translation Engine', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc"><?php esc_html_e( 'Choose which AI service translates your posts, then add its API key. Save before using Test connection.', 'mettranslate' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( MetTranslate_Settings::OPTION_GROUP ); ?>

		<div class="mtwp-field">
			<label class="mtwp-label" for="mtwp-engine"><?php esc_html_e( 'Engine', 'mettranslate' ); ?></label>
			<select id="mtwp-engine" class="mtwp-input" name="<?php echo esc_attr( $opt ); ?>[engine]">
				<?php foreach ( $engines as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $engine, $value ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="mtwp-help"><?php esc_html_e( 'Gemini and Groq have free tiers (subject to Google/Groq limits). Claude needs a paid Anthropic API key, separate from Claude Pro. Mock returns stub text for testing without any API.', 'mettranslate' ); ?></p>
		</div>

		<!-- Gemini -->
		<div class="mtwp-engine-fields" data-engine="gemini" <?php echo 'gemini' === $engine ? '' : 'hidden'; ?>>
			<div class="mtwp-field">
				<label class="mtwp-label" for="mtwp-api-key"><?php esc_html_e( 'Gemini API key', 'mettranslate' ); ?></label>
				<div class="mtwp-input-row">
					<input type="password" id="mtwp-api-key" class="mtwp-input mtwp-input-mono" autocomplete="off" spellcheck="false"
						name="<?php echo esc_attr( $opt ); ?>[api_key]" value="<?php echo $gemini_locked ? '' : esc_attr( $api_key ); ?>"
						<?php disabled( $gemini_locked ); ?> <?php echo $gemini_locked ? 'placeholder="' . esc_attr__( '••••••••  (from wp-config.php)', 'mettranslate' ) . '"' : ''; ?> />
					<button type="button" class="button mtwp-toggle-visibility" data-target="mtwp-api-key" <?php disabled( $gemini_locked ); ?>><?php esc_html_e( 'Show', 'mettranslate' ); ?></button>
				</div>
				<p class="mtwp-help"><?php echo $gemini_locked ? esc_html( $locked_note ) : esc_html__( 'Get a free key from Google AI Studio.', 'mettranslate' ); ?></p>
			</div>
			<div class="mtwp-field">
				<label class="mtwp-label" for="mtwp-model"><?php esc_html_e( 'Model', 'mettranslate' ); ?></label>
				<select id="mtwp-model" class="mtwp-input" name="<?php echo esc_attr( $opt ); ?>[model]">
					<?php foreach ( $models as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $model, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="mtwp-help"><?php esc_html_e( 'Prefer a stable version over a "latest" alias.', 'mettranslate' ); ?></p>
			</div>
			<div class="mtwp-field">
				<label class="mtwp-label" for="mtwp-model-custom"><?php esc_html_e( 'Custom model ID (optional)', 'mettranslate' ); ?></label>
				<input type="text" id="mtwp-model-custom" class="mtwp-input mtwp-input-mono" autocomplete="off" spellcheck="false"
					name="<?php echo esc_attr( $opt ); ?>[model_custom]" value="<?php echo esc_attr( $custom_model ); ?>" placeholder="e.g. gemini-2.5-flash-lite" />
				<p class="mtwp-help"><?php esc_html_e( 'If Google renames a model, type its exact ID here. When filled, it overrides the dropdown.', 'mettranslate' ); ?></p>
			</div>
		</div>

		<!-- Claude -->
		<div class="mtwp-engine-fields" data-engine="claude" <?php echo 'claude' === $engine ? '' : 'hidden'; ?>>
			<div class="mtwp-field">
				<label class="mtwp-label" for="mtwp-claude-key"><?php esc_html_e( 'Claude API key', 'mettranslate' ); ?></label>
				<div class="mtwp-input-row">
					<input type="password" id="mtwp-claude-key" class="mtwp-input mtwp-input-mono" autocomplete="off" spellcheck="false"
						name="<?php echo esc_attr( $opt ); ?>[claude_api_key]" value="<?php echo $claude_locked ? '' : esc_attr( $claude_key ); ?>"
						<?php disabled( $claude_locked ); ?> <?php echo $claude_locked ? 'placeholder="' . esc_attr__( '••••••••  (from wp-config.php)', 'mettranslate' ) . '"' : ''; ?> />
					<button type="button" class="button mtwp-toggle-visibility" data-target="mtwp-claude-key" <?php disabled( $claude_locked ); ?>><?php esc_html_e( 'Show', 'mettranslate' ); ?></button>
				</div>
				<p class="mtwp-help"><?php echo $claude_locked ? esc_html( $locked_note ) : esc_html__( 'From console.anthropic.com (a paid API account, not Claude Pro).', 'mettranslate' ); ?></p>
			</div>
			<div class="mtwp-field">
				<label class="mtwp-label" for="mtwp-claude-model"><?php esc_html_e( 'Model', 'mettranslate' ); ?></label>
				<input type="text" id="mtwp-claude-model" class="mtwp-input mtwp-input-mono" autocomplete="off" spellcheck="false"
					name="<?php echo esc_attr( $opt ); ?>[claude_model]" value="<?php echo esc_attr( $claude_model ); ?>" placeholder="claude-haiku-4-5-20251001" />
				<p class="mtwp-help"><?php esc_html_e( 'Haiku is the cheapest and is plenty for translation.', 'mettranslate' ); ?></p>
			</div>
		</div>

		<!-- Groq -->
		<div class="mtwp-engine-fields" data-engine="groq" <?php echo 'groq' === $engine ? '' : 'hidden'; ?>>
			<div class="mtwp-field">
				<label class="mtwp-label" for="mtwp-groq-key"><?php esc_html_e( 'Groq API key', 'mettranslate' ); ?></label>
				<div class="mtwp-input-row">
					<input type="password" id="mtwp-groq-key" class="mtwp-input mtwp-input-mono" autocomplete="off" spellcheck="false"
						name="<?php echo esc_attr( $opt ); ?>[groq_api_key]" value="<?php echo $groq_locked ? '' : esc_attr( $groq_key ); ?>"
						<?php disabled( $groq_locked ); ?> <?php echo $groq_locked ? 'placeholder="' . esc_attr__( '••••••••  (from wp-config.php)', 'mettranslate' ) . '"' : ''; ?> />
					<button type="button" class="button mtwp-toggle-visibility" data-target="mtwp-groq-key" <?php disabled( $groq_locked ); ?>><?php esc_html_e( 'Show', 'mettranslate' ); ?></button>
				</div>
				<p class="mtwp-help"><?php echo $groq_locked ? esc_html( $locked_note ) : esc_html__( 'Get a free key from console.groq.com.', 'mettranslate' ); ?></p>
			</div>
			<div class="mtwp-field">
				<label class="mtwp-label" for="mtwp-groq-model"><?php esc_html_e( 'Model', 'mettranslate' ); ?></label>
				<input type="text" id="mtwp-groq-model" class="mtwp-input mtwp-input-mono" autocomplete="off" spellcheck="false"
					name="<?php echo esc_attr( $opt ); ?>[groq_model]" value="<?php echo esc_attr( $groq_model ); ?>" placeholder="llama-3.3-70b-versatile" />
				<p class="mtwp-help"><?php esc_html_e( 'See console.groq.com for current model IDs.', 'mettranslate' ); ?></p>
			</div>
		</div>

		<!-- Mock -->
		<div class="mtwp-engine-fields" data-engine="mock" <?php echo 'mock' === $engine ? '' : 'hidden'; ?>>
			<div class="mtwp-field">
				<p class="mtwp-help"><?php esc_html_e( 'Mock needs no API key. It returns stub English text prefixed with [MOCK], so you can verify the whole flow without any provider quota. Switch to a real engine for actual translations.', 'mettranslate' ); ?></p>
			</div>
		</div>

		<?php submit_button( __( 'Save changes', 'mettranslate' ), 'primary mtwp-submit' ); ?>
	</form>

	<hr class="mtwp-divider" />

	<div class="mtwp-field">
		<button type="button" class="button button-secondary" id="mtwp-test-connection">
			<?php esc_html_e( 'Test connection', 'mettranslate' ); ?>
		</button>
		<p class="mtwp-help">
			<?php esc_html_e( 'Sends one short test translation using the saved engine. Save first.', 'mettranslate' ); ?>
		</p>
		<div id="mtwp-test-result" class="mtwp-test-result" aria-live="polite"></div>
	</div>
</div>
