<?php
/**
 * Gemini API client.
 *
 * A thin, reusable wrapper over the Gemini generateContent REST endpoint.
 * The editable writing rules are injected as the model's system instruction,
 * so output follows house style instead of a literal machine translation.
 *
 * Fully static, like MetTranslate_Settings: it is invoked programmatically
 * (from the admin "Test connection" handler and the editor meta box), not wired
 * to hooks. HTTP transport, retry/backoff and error shaping are delegated to the
 * shared MetTranslate_Http helper; this adapter only builds the Gemini request
 * body and extracts the translated text.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Gemini
 */
class MetTranslate_Gemini {

	/**
	 * Base URL for the v1beta models endpoint. The model id and ":generateContent"
	 * are appended per request.
	 */
	const API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';

	/**
	 * HTTP request timeout in seconds.
	 */
	const TIMEOUT = 30;

	/**
	 * Translate English text into the configured target language.
	 *
	 * Reads api_key, model, writing_rules and target_lang from settings; any
	 * of these can be overridden per call (used by the editor flow and for
	 * testing).
	 *
	 * @param string $english_text Source text to translate.
	 * @param array  $overrides    Optional overrides: api_key, model,
	 *                             writing_rules, target_lang, max_output_tokens,
	 *                             timeout.
	 * @return string|WP_Error Translated text, or WP_Error on failure.
	 */
	public static function translate( $english_text, $overrides = array() ) {
		$api_key       = isset( $overrides['api_key'] ) ? $overrides['api_key'] : MetTranslate_Settings::get( 'api_key' );
		$model         = isset( $overrides['model'] ) ? $overrides['model'] : MetTranslate_Settings::get( 'model' );
		$writing_rules = isset( $overrides['writing_rules'] ) ? $overrides['writing_rules'] : MetTranslate_Settings::get( 'writing_rules' );
		$target_lang   = isset( $overrides['target_lang'] ) ? $overrides['target_lang'] : MetTranslate_Settings::get( 'target_lang' );
		$max_tokens    = isset( $overrides['max_output_tokens'] ) ? (int) $overrides['max_output_tokens'] : 2048;
		$timeout       = isset( $overrides['timeout'] ) ? (int) $overrides['timeout'] : self::TIMEOUT;

		$api_key = is_string( $api_key ) ? trim( $api_key ) : '';
		if ( '' === $api_key ) {
			return new WP_Error(
				'no_api_key',
				__( 'No Gemini API key is saved. Add one on the Gemini API tab and save.', 'mettranslate' )
			);
		}

		$model = $model ? sanitize_text_field( $model ) : 'gemini-flash-latest';
		$text  = is_string( $english_text ) ? trim( $english_text ) : '';
		if ( '' === $text ) {
			return new WP_Error( 'empty_input', __( 'Nothing to translate.', 'mettranslate' ) );
		}

		$body = array(
			'systemInstruction' => array(
				'parts' => array(
					array( 'text' => MetTranslate_Engine::system_instruction( $target_lang, $writing_rules ) ),
				),
			),
			'contents'          => array(
				array(
					'role'  => 'user',
					'parts' => array(
						array( 'text' => $text ),
					),
				),
			),
			'generationConfig'  => array(
				'temperature'     => 0.2,
				'maxOutputTokens' => $max_tokens > 0 ? $max_tokens : 2048,
			),
		);

		$url     = self::API_BASE . rawurlencode( $model ) . ':generateContent';
		$headers = array(
			'Content-Type'   => 'application/json',
			'x-goog-api-key' => $api_key,
		);

		// Shared transport handles retry/backoff, Retry-After and error shaping.
		$decoded = MetTranslate_Http::post_json( $url, $headers, $body, $timeout, array( 429, 503 ) );
		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		return self::extract_text( $decoded );
	}

	/**
	 * Pull the translated text out of a decoded generateContent response.
	 *
	 * @param array $decoded Decoded JSON body.
	 * @return string|WP_Error
	 */
	private static function extract_text( $decoded ) {
		// Prompt-level block (e.g. safety) with no candidates.
		if ( isset( $decoded['promptFeedback']['blockReason'] ) ) {
			return new WP_Error(
				'blocked',
				sprintf(
					/* translators: %s: block reason from Gemini. */
					__( 'Gemini blocked the request (%s).', 'mettranslate' ),
					sanitize_text_field( $decoded['promptFeedback']['blockReason'] )
				)
			);
		}

		if ( empty( $decoded['candidates'][0]['content']['parts'] ) || ! is_array( $decoded['candidates'][0]['content']['parts'] ) ) {
			return new WP_Error( 'blocked', __( 'Gemini returned no translation. It may have hit a safety filter or the output limit.', 'mettranslate' ) );
		}

		$text = '';
		foreach ( $decoded['candidates'][0]['content']['parts'] as $part ) {
			if ( isset( $part['text'] ) ) {
				$text .= $part['text'];
			}
		}

		$text = trim( $text );
		if ( '' === $text ) {
			return new WP_Error( 'bad_response', __( 'Gemini returned an empty translation.', 'mettranslate' ) );
		}

		return $text;
	}
}
