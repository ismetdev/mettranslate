<?php
/**
 * Shared JSON HTTP helper for every engine.
 *
 * A single POST-with-backoff used by the Gemini, Claude and Groq adapters so
 * retry logic lives in one place. It honours a numeric Retry-After header and
 * caps both the per-wait and the cumulative sleep so a failing call can never
 * pin a PHP worker for long (important on the admin-ajax bulk path).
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
	 * Cap on the total time spent sleeping across all retries, in seconds. Bounds
	 * worst-case wall-clock time held by a single request.
	 */
	const BACKOFF_TOTAL_MAX = 10;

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

		$last_error   = null;
		$slept_total  = 0;

		for ( $attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++ ) {
			$retry_after = null;
			$response    = wp_remote_post( $url, $args );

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

				// Prefer a server-supplied Retry-After when the server gave one.
				$retry_after = self::retry_after_seconds( $response );
			}

			if ( $attempt < self::MAX_ATTEMPTS && $slept_total < self::BACKOFF_TOTAL_MAX ) {
				$wait = null !== $retry_after ? $retry_after : (int) min( self::BACKOFF_MAX, pow( 2, $attempt - 1 ) );
				$wait = (int) min( $wait, self::BACKOFF_TOTAL_MAX - $slept_total );
				if ( $wait > 0 ) {
					sleep( $wait );
					$slept_total += $wait;
				}
			}
		}

		return $last_error ? $last_error : new WP_Error( 'http_error', __( 'The translation API request failed.', 'mettranslate' ) );
	}

	/**
	 * Read and cap a numeric Retry-After header, if present.
	 *
	 * @param array $response wp_remote_* response.
	 * @return int|null Seconds to wait, or null when absent / non-numeric.
	 */
	private static function retry_after_seconds( $response ) {
		$header = wp_remote_retrieve_header( $response, 'retry-after' );
		if ( '' === $header || null === $header || ! is_numeric( $header ) ) {
			return null;
		}
		return (int) min( self::BACKOFF_MAX, max( 0, (int) $header ) );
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
