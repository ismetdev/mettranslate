<?php
/**
 * Groq engine.
 *
 * Adapter over Groq's OpenAI-compatible chat completions endpoint. Groq has a
 * genuine free tier and is fast. Mirrors the MetTranslate_Gemini public
 * contract: static translate( $text, $overrides ) returning string|WP_Error,
 * with the same house-style system instruction.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Groq
 */
class MetTranslate_Groq {

	const API_URL       = 'https://api.groq.com/openai/v1/chat/completions';
	const TIMEOUT       = 30;
	const DEFAULT_MODEL = 'llama-3.3-70b-versatile';

	/**
	 * Translate text into the configured target language with Groq.
	 *
	 * @param string $text      Source text.
	 * @param array  $overrides Optional overrides.
	 * @return string|WP_Error
	 */
	public static function translate( $text, $overrides = array() ) {
		$api_key       = isset( $overrides['api_key'] ) ? $overrides['api_key'] : MetTranslate_Settings::engine_api_key( 'groq' );
		$model         = isset( $overrides['model'] ) ? $overrides['model'] : MetTranslate_Settings::engine_model( 'groq' );
		$writing_rules = isset( $overrides['writing_rules'] ) ? $overrides['writing_rules'] : MetTranslate_Settings::get( 'writing_rules' );
		$target_lang   = isset( $overrides['target_lang'] ) ? $overrides['target_lang'] : MetTranslate_Settings::get( 'target_lang' );
		$max_tokens    = isset( $overrides['max_output_tokens'] ) ? (int) $overrides['max_output_tokens'] : 2048;
		$timeout       = isset( $overrides['timeout'] ) ? (int) $overrides['timeout'] : self::TIMEOUT;

		$api_key = is_string( $api_key ) ? trim( $api_key ) : '';
		if ( '' === $api_key ) {
			return new WP_Error( 'no_api_key', __( 'No Groq API key is saved. Add one on the Translation Engine tab and save.', 'mettranslate' ) );
		}

		$model = $model ? sanitize_text_field( $model ) : self::DEFAULT_MODEL;
		$text  = is_string( $text ) ? trim( $text ) : '';
		if ( '' === $text ) {
			return new WP_Error( 'empty_input', __( 'Nothing to translate.', 'mettranslate' ) );
		}

		$body = array(
			'model'       => $model,
			'temperature' => 0.2,
			'max_tokens'  => $max_tokens > 0 ? $max_tokens : 2048,
			'messages'    => array(
				array(
					'role'    => 'system',
					'content' => MetTranslate_Engine::system_instruction( $target_lang, $writing_rules ),
				),
				array(
					'role'    => 'user',
					'content' => $text,
				),
			),
		);

		$headers = array(
			'content-type'  => 'application/json',
			'Authorization' => 'Bearer ' . $api_key,
		);

		$decoded = MetTranslate_Http::post_json( self::API_URL, $headers, $body, $timeout, array( 429, 503 ) );
		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		return self::extract_text( $decoded );
	}

	/**
	 * Pull the text out of an OpenAI-style chat completion response.
	 *
	 * @param array $decoded Decoded JSON body.
	 * @return string|WP_Error
	 */
	private static function extract_text( $decoded ) {
		if ( ! isset( $decoded['choices'][0]['message']['content'] ) ) {
			return new WP_Error( 'bad_response', __( 'Groq returned no translation.', 'mettranslate' ) );
		}

		$text = trim( (string) $decoded['choices'][0]['message']['content'] );
		if ( '' === $text ) {
			return new WP_Error( 'bad_response', __( 'Groq returned an empty translation.', 'mettranslate' ) );
		}

		return $text;
	}
}
