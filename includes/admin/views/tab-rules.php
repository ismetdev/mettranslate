<?php
/**
 * Translation Rules tab.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rules       = isset( $settings['writing_rules'] ) ? $settings['writing_rules'] : '';
$rules_ms_en = isset( $settings['writing_rules_ms_en'] ) ? $settings['writing_rules_ms_en'] : '';
$meta_max    = isset( $settings['meta_desc_max'] ) ? (int) $settings['meta_desc_max'] : 150;
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Translation Rules', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc"><?php esc_html_e( 'These rules are sent to the model with every translation, so the output follows your house style.', 'mettranslate' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( MetTranslate_Settings::OPTION_GROUP ); ?>

		<div class="mtwp-field">
			<label class="mtwp-label" for="mtwp-writing-rules"><?php esc_html_e( 'Writing rules', 'mettranslate' ); ?></label>
			<textarea id="mtwp-writing-rules" class="mtwp-textarea" rows="8"
				name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[writing_rules]"><?php echo esc_textarea( $rules ); ?></textarea>
			<p class="mtwp-help"><?php esc_html_e( 'One rule per line. Example: No em dash. Not verbose. Fewer adjectives.', 'mettranslate' ); ?></p>
			<p class="mtwp-help"><?php esc_html_e( 'Used for the editor English to Malay translation.', 'mettranslate' ); ?></p>
		</div>

		<div class="mtwp-field">
			<label class="mtwp-label" for="mtwp-writing-rules-ms-en"><?php esc_html_e( 'Writing rules (Malay to English)', 'mettranslate' ); ?></label>
			<textarea id="mtwp-writing-rules-ms-en" class="mtwp-textarea" rows="8"
				name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[writing_rules_ms_en]"><?php echo esc_textarea( $rules_ms_en ); ?></textarea>
			<p class="mtwp-help"><?php esc_html_e( 'Used by Bulk Translation when translating existing Malay posts into English. Kept separate so each direction reads naturally.', 'mettranslate' ); ?></p>
		</div>

		<div class="mtwp-field">
			<label class="mtwp-label" for="mtwp-meta-max"><?php esc_html_e( 'Meta description max length', 'mettranslate' ); ?></label>
			<input type="number" id="mtwp-meta-max" class="mtwp-input mtwp-input-sm" min="1" step="1"
				name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[meta_desc_max]"
				value="<?php echo esc_attr( $meta_max ); ?>" />
			<span class="mtwp-suffix"><?php esc_html_e( 'characters', 'mettranslate' ); ?></span>
			<p class="mtwp-help"><?php esc_html_e( 'Used as guidance when generating the meta description.', 'mettranslate' ); ?></p>
		</div>

		<?php submit_button( __( 'Save changes', 'mettranslate' ), 'primary mtwp-submit' ); ?>
	</form>
</div>
