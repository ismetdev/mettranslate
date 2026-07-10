<?php
/**
 * Shared JSON HTTP helper for the non-Gemini engines.
 *
 * A small POST-with-backoff used by the Claude and Groq adapters so they do not
 * each re-implement retry logic. Gemini keeps its own client (it also honours
 * Retry-After); this covers the simpler REST providers.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Http
 */
class MetTranslate_Http {

	const MAX_ATTEMPTS = 3;
	const BACKOFF_MAX  = 8;

	/**
	 * POST a JSON body and return the decoded response, retrying on transient
	 * status codes.
	 *
	 * @param string $url       Endpoint URL.
	 * @param array  $headers   Request headers.
	 * @param array  $body      Body to JSON-encode.
	 * @param int    $timeout   Request timeout in seconds.
	 * @param array  $retryable HTTP codes to retry (default 429/503/529).
	 * @return array|WP_Error Decoded JSON body, or WP_Error.
	 */
	public static function post_json( $url, $headers, $body, $timeout = 30, $retryable = array( 429, 503, 529 ) ) {
		$args = array(
			'timeout' => $timeout > 0 ? $timeout : 30,
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
		);

		$last_error = null;

		for ( $attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++ ) {
			$response = wp_remote_post( $url, $args );

			if ( is_wp_error( $response ) ) {
				$last_error = new WP_Error(
					'http_error',
					sprintf(
						/* translators: %s: transport error message. */
						__( 'Could not reach the translation API: %s', 'mettranslate' ),
						$response->get_error_message()
					)
				);
			} else {
				$code = (int) wp_remote_retrieve_response_code( $response );
				$raw  = wp_remote_retrieve_body( $response );

				if ( $code >= 200 && $code < 300 ) {
					$decoded = json_decode( $raw, true );
					if ( ! is_array( $decoded ) ) {
						return new WP_Error( 'bad_response', __( 'The translation API returned a response that could not be read.', 'mettranslate' ) );
					}
					return $decoded;
				}

				$error = self::error_from_body( $code, $raw );
				if ( ! in_array( $code, $retryable, true ) ) {
					return $error;
				}
				$last_error = $error;
			}

			if ( $attempt < self::MAX_ATTEMPTS ) {
				$seconds = (int) min( self::BACKOFF_MAX, pow( 2, $attempt - 1 ) );
				if ( $seconds > 0 ) {
					sleep( $seconds );
				}
			}
		}

		return $last_error ? $last_error : new WP_Error( 'http_error', __( 'The translation API request failed.', 'mettranslate' ) );
	}

	/**
	 * Build a descriptive WP_Error from a non-2xx JSON body, covering the common
	 * shapes used by OpenAI-compatible and Anthropic APIs.
	 *
	 * @param int    $code HTTP status code.
	 * @param string $raw  Raw response body.
	 * @return WP_Error
	 */
	public static function error_from_body( $code, $raw ) {
		$message = '';
		$decoded = json_decode( $raw, true );

		if ( is_array( $decoded ) ) {
			if ( isset( $decoded['error']['message'] ) ) {
				$message = (string) $decoded['error']['message'];
			} elseif ( isset( $decoded['error'] ) && is_string( $decoded['error'] ) ) {
				$message = $decoded['error'];
			} elseif ( isset( $decoded['message'] ) ) {
				$message = (string) $decoded['message'];
			}
		}

		if ( '' === $message ) {
			/* translators: %d: HTTP status code. */
			$message = sprintf( __( 'The translation API returned HTTP %d.', 'mettranslate' ), $code );
		}

		return new WP_Error( 'api_error', $message, array( 'status' => $code ) );
	}
}
