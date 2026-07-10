<?php
/**
 * Anthropic Claude engine.
 *
 * Adapter over the Claude Messages API. Mirrors the MetTranslate_Gemini public
 * contract: static translate( $text, $overrides ) returning string|WP_Error,
 * with the same house-style system instruction. Needs an Anthropic API key
 * (console.anthropic.com), which is separate from a Claude Pro subscription.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Claude
 */
class MetTranslate_Claude {

	const API_URL          = 'https://api.anthropic.com/v1/messages';
	const ANTHROPIC_VERSION = '2023-06-01';
	const TIMEOUT          = 30;
	const DEFAULT_MODEL    = 'claude-haiku-4-5-20251001';

	/**
	 * Translate text into the configured target language with Claude.
	 *
	 * @param string $text      Source text.
	 * @param array  $overrides Optional overrides.
	 * @return string|WP_Error
	 */
	public static function translate( $text, $overrides = array() ) {
		$api_key       = isset( $overrides['api_key'] ) ? $overrides['api_key'] : MetTranslate_Settings::engine_api_key( 'claude' );
		$model         = isset( $overrides['model'] ) ? $overrides['model'] : MetTranslate_Settings::engine_model( 'claude' );
		$writing_rules = isset( $overrides['writing_rules'] ) ? $overrides['writing_rules'] : MetTranslate_Settings::get( 'writing_rules' );
		$target_lang   = isset( $overrides['target_lang'] ) ? $overrides['target_lang'] : MetTranslate_Settings::get( 'target_lang' );
		$max_tokens    = isset( $overrides['max_output_tokens'] ) ? (int) $overrides['max_output_tokens'] : 2048;
		$timeout       = isset( $overrides['timeout'] ) ? (int) $overrides['timeout'] : self::TIMEOUT;

		$api_key = is_string( $api_key ) ? trim( $api_key ) : '';
		if ( '' === $api_key ) {
			return new WP_Error( 'no_api_key', __( 'No Claude API key is saved. Add one on the Translation Engine tab and save.', 'mettranslate' ) );
		}

		$model = $model ? sanitize_text_field( $model ) : self::DEFAULT_MODEL;
		$text  = is_string( $text ) ? trim( $text ) : '';
		if ( '' === $text ) {
			return new WP_Error( 'empty_input', __( 'Nothing to translate.', 'mettranslate' ) );
		}

		$body = array(
			'model'       => $model,
			'max_tokens'  => $max_tokens > 0 ? $max_tokens : 2048,
			'temperature' => 0.2,
			'system'      => MetTranslate_Engine::system_instruction( $target_lang, $writing_rules ),
			'messages'    => array(
				array(
					'role'    => 'user',
					'content' => $text,
				),
			),
		);

		$headers = array(
			'content-type'      => 'application/json',
			'x-api-key'         => $api_key,
			'anthropic-version' => self::ANTHROPIC_VERSION,
		);

		$decoded = MetTranslate_Http::post_json( self::API_URL, $headers, $body, $timeout, array( 429, 503, 529 ) );
		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		return self::extract_text( $decoded );
	}

	/**
	 * Pull the text out of a Claude Messages response.
	 *
	 * @param array $decoded Decoded JSON body.
	 * @return string|WP_Error
	 */
	private static function extract_text( $decoded ) {
		if ( empty( $decoded['content'] ) || ! is_array( $decoded['content'] ) ) {
			return new WP_Error( 'bad_response', __( 'Claude returned no translation.', 'mettranslate' ) );
		}

		$text = '';
		foreach ( $decoded['content'] as $block ) {
			if ( isset( $block['text'] ) ) {
				$text .= $block['text'];
			}
		}

		$text = trim( $text );
		if ( '' === $text ) {
			return new WP_Error( 'bad_response', __( 'Claude returned an empty translation.', 'mettranslate' ) );
		}

		return $text;
	}
}
