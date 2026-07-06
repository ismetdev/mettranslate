<?php
/**
 * Gemini API client.
 *
 * A thin, reusable wrapper over the Gemini generateContent REST endpoint.
 * The editable writing rules are injected as the model's system instruction,
 * so output follows house style instead of a literal machine translation.
 *
 * Fully static, like MetTranslate_Settings: it is invoked programmatically
 * (from the admin "Test connection" handler now, and from the editor meta box
 * in Phase 3), not wired to hooks.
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
	 * Max attempts for a single request (initial try + retries).
	 */
	const MAX_ATTEMPTS = 3;

	/**
	 * Base backoff delay in seconds; doubled each retry.
	 */
	const BACKOFF_BASE = 1;

	/**
	 * Cap on any single backoff wait in seconds, so a hostile Retry-After
	 * header can never hang the request for long.
	 */
	const BACKOFF_MAX = 8;

	/**
	 * Translate English text into the configured target language.
	 *
	 * Reads api_key, model, writing_rules and target_lang from settings; any
	 * of these can be overridden per call (used by the Phase 3 editor flow and
	 * for testing).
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
					array( 'text' => self::build_system_instruction( $target_lang, $writing_rules ) ),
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

		$decoded = self::request_with_backoff( $model, $body, $api_key, $timeout );
		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		return self::extract_text( $decoded );
	}

	/**
	 * Compose the system instruction from the target language and writing rules.
	 *
	 * @param string $target_lang   Target language name.
	 * @param string $writing_rules Editable house-style rules (multiline).
	 * @return string
	 */
	private static function build_system_instruction( $target_lang, $writing_rules ) {
		$target_lang   = $target_lang ? $target_lang : 'Bahasa Melayu Malaysia';
		$writing_rules = trim( (string) $writing_rules );

		$instruction  = sprintf(
			'You are a professional translator. Translate the user\'s text into %s. Preserve meaning, tone, and any HTML markup. Output only the translation, with no preamble, notes, or quotation marks.',
			$target_lang
		);

		if ( '' !== $writing_rules ) {
			$instruction .= "\n\nFollow these writing rules exactly:\n" . $writing_rules;
		}

		return $instruction;
	}

	/**
	 * POST to generateContent with retry/backoff on 429 and 503.
	 *
	 * @param string $model   Model id.
	 * @param array  $body    Request body (will be JSON-encoded).
	 * @param string $api_key API key (sent as x-goog-api-key header).
	 * @param int    $timeout Request timeout in seconds.
	 * @return array|WP_Error Decoded JSON body, or WP_Error.
	 */
	private static function request_with_backoff( $model, $body, $api_key, $timeout = self::TIMEOUT ) {
		$url = self::API_BASE . rawurlencode( $model ) . ':generateContent';

		$args = array(
			'timeout' => $timeout > 0 ? $timeout : self::TIMEOUT,
			'headers' => array(
				'Content-Type'    => 'application/json',
				'x-goog-api-key'  => $api_key,
			),
			'body'    => wp_json_encode( $body ),
		);

		$last_error = null;

		for ( $attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++ ) {
			$response = wp_remote_post( $url, $args );

			if ( is_wp_error( $response ) ) {
				// Transport-level failure (DNS, timeout). Retry, then give up.
				$last_error = new WP_Error(
					'http_error',
					sprintf(
						/* translators: %s: transport error message. */
						__( 'Could not reach Gemini: %s', 'mettranslate' ),
						$response->get_error_message()
					)
				);
			} else {
				$code = (int) wp_remote_retrieve_response_code( $response );
				$raw  = wp_remote_retrieve_body( $response );

				if ( 200 === $code ) {
					$decoded = json_decode( $raw, true );
					if ( ! is_array( $decoded ) ) {
						return new WP_Error( 'bad_response', __( 'Gemini returned a response that could not be read.', 'mettranslate' ) );
					}
					return $decoded;
				}

				if ( 429 === $code || 503 === $code ) {
					// Retryable. Remember the error in case retries are exhausted.
					$last_error = self::http_error_from_body( $code, $raw );
				} else {
					// Non-retryable client/server error (400 bad key, 403, etc.).
					return self::http_error_from_body( $code, $raw );
				}

				// If the server told us how long to wait, honour it (capped).
				$retry_after = self::retry_after_seconds( $response );
				if ( $attempt < self::MAX_ATTEMPTS ) {
					self::sleep( null !== $retry_after ? $retry_after : self::backoff_seconds( $attempt ) );
					continue;
				}
			}

			// wp_error transport branch: back off and retry unless this was the last attempt.
			if ( $attempt < self::MAX_ATTEMPTS ) {
				self::sleep( self::backoff_seconds( $attempt ) );
			}
		}

		return $last_error ? $last_error : new WP_Error( 'http_error', __( 'Gemini request failed.', 'mettranslate' ) );
	}

	/**
	 * Turn a non-200 HTTP response into a descriptive WP_Error.
	 *
	 * @param int    $code HTTP status code.
	 * @param string $raw  Raw response body.
	 * @return WP_Error
	 */
	private static function http_error_from_body( $code, $raw ) {
		$message = '';
		$decoded = json_decode( $raw, true );
		if ( is_array( $decoded ) && isset( $decoded['error']['message'] ) ) {
			$message = (string) $decoded['error']['message'];
		}

		if ( 429 === $code ) {
			return new WP_Error(
				'rate_limited',
				$message ? $message : __( 'Rate limit reached (free tier). Wait a moment and try again.', 'mettranslate' )
			);
		}

		if ( '' === $message ) {
			/* translators: %d: HTTP status code. */
			$message = sprintf( __( 'Gemini returned HTTP %d.', 'mettranslate' ), $code );
		}

		return new WP_Error( 'api_error', $message, array( 'status' => $code ) );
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

	/**
	 * Read and cap the Retry-After header, if present.
	 *
	 * @param array $response wp_remote_* response.
	 * @return int|null Seconds to wait, or null if not provided.
	 */
	private static function retry_after_seconds( $response ) {
		$header = wp_remote_retrieve_header( $response, 'retry-after' );
		if ( '' === $header || null === $header ) {
			return null;
		}
		// Retry-After may be a number of seconds; we only handle that form.
		if ( is_numeric( $header ) ) {
			return min( self::BACKOFF_MAX, max( 0, (int) $header ) );
		}
		return null;
	}

	/**
	 * Exponential backoff for a given attempt number, capped.
	 *
	 * @param int $attempt 1-based attempt number.
	 * @return int Seconds.
	 */
	private static function backoff_seconds( $attempt ) {
		$seconds = self::BACKOFF_BASE * pow( 2, $attempt - 1 );
		return (int) min( self::BACKOFF_MAX, $seconds );
	}

	/**
	 * Sleep wrapper, isolated so it is easy to reason about / stub.
	 *
	 * @param int $seconds Seconds to sleep.
	 * @return void
	 */
	private static function sleep( $seconds ) {
		$seconds = (int) $seconds;
		if ( $seconds > 0 ) {
			sleep( $seconds );
		}
	}
}
