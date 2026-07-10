<?php
/**
 * Mock translation engine.
 *
 * Returns deterministic stub text with no API call, so the whole bulk and
 * editor flow (create, pair, review list, review page, idempotency) can be
 * verified without any provider quota or cost. The output is clearly marked so
 * nobody mistakes it for a real translation.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Mock
 */
class MetTranslate_Mock {

	/**
	 * Return a marked stub for the given text.
	 *
	 * @param string $text      Source text.
	 * @param array  $overrides Unused; kept for a consistent adapter signature.
	 * @return string|WP_Error
	 */
	public static function translate( $text, $overrides = array() ) {
		unset( $overrides );

		$text = is_string( $text ) ? trim( $text ) : '';
		if ( '' === $text ) {
			return new WP_Error( 'empty_input', __( 'Nothing to translate.', 'mettranslate' ) );
		}

		// Prefixing keeps any HTML valid while making the stub obvious.
		return '[MOCK] ' . $text;
	}
}
