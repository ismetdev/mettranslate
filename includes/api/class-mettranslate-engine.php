<?php
/**
 * Translation engine dispatcher.
 *
 * A thin façade over the provider adapters (Gemini, Claude, Groq, Mock). Every
 * caller translates through MetTranslate_Engine::translate(); the active engine
 * comes from settings (or an 'engine' override). This keeps the bulk flow, the
 * editor meta box, and the Test connection button provider-agnostic, and adding
 * a provider means adding one adapter, not touching callers.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Engine
 */
class MetTranslate_Engine {

	/**
	 * Translate text with the selected engine.
	 *
	 * @param string $text      Source text.
	 * @param array  $overrides Optional overrides (engine, api_key, model,
	 *                          writing_rules, target_lang, max_output_tokens,
	 *                          timeout).
	 * @return string|WP_Error
	 */
	public static function translate( $text, $overrides = array() ) {
		$engine = isset( $overrides['engine'] ) ? sanitize_key( $overrides['engine'] ) : MetTranslate_Settings::get_engine();

		switch ( $engine ) {
			case 'mock':
				return MetTranslate_Mock::translate( $text, $overrides );
			case 'claude':
				return MetTranslate_Claude::translate( $text, $overrides );
			case 'groq':
				return MetTranslate_Groq::translate( $text, $overrides );
			case 'gemini':
			default:
				return MetTranslate_Gemini::translate( $text, $overrides );
		}
	}

	/**
	 * Selectable engines and their labels.
	 *
	 * @return array<string,string>
	 */
	public static function engines() {
		return array(
			'gemini' => __( 'Google Gemini', 'mettranslate' ),
			'claude' => __( 'Anthropic Claude', 'mettranslate' ),
			'groq'   => __( 'Groq (free tier)', 'mettranslate' ),
			'mock'   => __( 'Mock — testing, no API', 'mettranslate' ),
		);
	}

	/**
	 * Friendly label for an engine key.
	 *
	 * @param string|null $engine Engine key, or the active one.
	 * @return string
	 */
	public static function label( $engine = null ) {
		$engine = $engine ? $engine : MetTranslate_Settings::get_engine();
		$all    = self::engines();
		return isset( $all[ $engine ] ) ? $all[ $engine ] : $engine;
	}

	/**
	 * Compose the shared translator system instruction from the target language
	 * and writing rules. Used by every real adapter so house style stays
	 * identical across providers.
	 *
	 * @param string $target_lang   Target language name.
	 * @param string $writing_rules Editable house-style rules (multiline).
	 * @return string
	 */
	public static function system_instruction( $target_lang, $writing_rules ) {
		$target_lang   = $target_lang ? $target_lang : 'Bahasa Melayu Malaysia';
		$writing_rules = trim( (string) $writing_rules );

		$instruction = sprintf(
			'You are a professional translator. Translate the user\'s text into %s. Preserve meaning, tone, and any HTML markup. Output only the translation, with no preamble, notes, or quotation marks.',
			$target_lang
		);

		if ( '' !== $writing_rules ) {
			$instruction .= "\n\nFollow these writing rules exactly:\n" . $writing_rules;
		}

		return $instruction;
	}
}
