<?php
/**
 * Settings registry and storage helper.
 *
 * Single source of truth for the settings option: its key, defaults, the
 * tab definitions, and sanitisation. Keeping tab metadata in one array means
 * adding a future module is a one-line change here plus a view partial.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Settings
 */
class MetTranslate_Settings {

	/**
	 * Option key storing all settings as one array.
	 */
	const OPTION_KEY = 'mettranslate_settings';

	/**
	 * WordPress settings group (used by settings_fields / register_setting).
	 */
	const OPTION_GROUP = 'mettranslate_settings_group';

	/**
	 * Link meta keys joining a source post and its translation. Defined here,
	 * on the always-loaded settings class, so both the admin meta box and the
	 * front end can reference one canonical value.
	 */
	const META_TRANSLATION_ID = '_mettranslate_translation_id';
	const META_SOURCE_ID      = '_mettranslate_source_id';
	const META_LANG           = '_mettranslate_lang';
	const META_IS_TRANSLATION = '_mettranslate_is_translation';

	/**
	 * Return the default settings structure.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enabled'                => 1,
			'target_lang'            => 'Bahasa Melayu Malaysia',
			'model'                  => 'gemini-flash-latest',
			'api_key'                => '',
			'writing_rules'          => "No em dash.\nNot verbose.\nSimple corporate English tone, carried into Malay.\nNo bombastic words.\nUse fewer adjectives.",
			'meta_desc_max'          => 150,

			// Front-end language switch.
			'switch_enabled'         => 1,
			'switch_position'        => 'bottom-right',
			'switch_show_flag'       => 1,
			'switch_show_name'       => 1,
			'switch_label_en_on_en'  => 'English',
			'switch_label_ms_on_en'  => 'Malay',
			'switch_label_en_on_ms'  => 'Bahasa Inggeris',
			'switch_label_ms_on_ms'  => 'Bahasa Melayu',

			// hreflang codes for the pair.
			'hreflang_source'        => 'en',
			'hreflang_target'        => 'ms-MY',
		);
	}

	/**
	 * Get all settings merged over defaults, so missing keys are always safe.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback if not set.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::get_all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Tab definitions. Order here is the order rendered.
	 * 'view' is the partial filename (without .php) in admin/views/.
	 *
	 * @return array
	 */
	public static function get_tabs() {
		return array(
			'dashboard'     => array(
				'label' => __( 'Dashboard', 'mettranslate' ),
				'view'  => 'tab-dashboard',
				'icon'  => 'dashicons-chart-bar',
			),
			'general'       => array(
				'label' => __( 'General', 'mettranslate' ),
				'view'  => 'tab-general',
				'icon'  => 'dashicons-admin-settings',
			),
			'rules'         => array(
				'label' => __( 'Translation Rules', 'mettranslate' ),
				'view'  => 'tab-rules',
				'icon'  => 'dashicons-editor-alignleft',
			),
			'switch'        => array(
				'label' => __( 'Language Switch', 'mettranslate' ),
				'view'  => 'tab-switch',
				'icon'  => 'dashicons-flag',
			),
			'api'           => array(
				'label' => __( 'Gemini API', 'mettranslate' ),
				'view'  => 'tab-api',
				'icon'  => 'dashicons-admin-network',
			),
			'import_export' => array(
				'label' => __( 'Import / Export', 'mettranslate' ),
				'view'  => 'tab-import-export',
				'icon'  => 'dashicons-migrate',
			),
			'help'          => array(
				'label' => __( 'Help / About', 'mettranslate' ),
				'view'  => 'tab-help',
				'icon'  => 'dashicons-info',
			),
		);
	}

	/**
	 * Register the setting with WordPress and attach the sanitiser.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Sanitise incoming settings.
	 *
	 * Merges over existing values so a submit from one tab never wipes the
	 * fields belonging to another tab.
	 *
	 * @param mixed $input Raw submitted values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$existing = self::get_all();

		if ( ! is_array( $input ) ) {
			return $existing;
		}

		$out = $existing;

		if ( isset( $input['enabled'] ) ) {
			$out['enabled'] = $input['enabled'] ? 1 : 0;
		} elseif ( isset( $input['_general_submitted'] ) ) {
			// Checkbox absent on a submitted General tab means unchecked.
			$out['enabled'] = 0;
		}

		if ( isset( $input['target_lang'] ) ) {
			$out['target_lang'] = sanitize_text_field( $input['target_lang'] );
		}

		if ( isset( $input['model'] ) ) {
			$out['model'] = sanitize_text_field( $input['model'] );
		}

		if ( isset( $input['api_key'] ) ) {
			// Trim only; keys are opaque. Do not run through text filters that
			// might alter characters.
			$out['api_key'] = trim( wp_unslash( $input['api_key'] ) );
		}

		if ( isset( $input['writing_rules'] ) ) {
			$out['writing_rules'] = sanitize_textarea_field( $input['writing_rules'] );
		}

		if ( isset( $input['meta_desc_max'] ) ) {
			$max = absint( $input['meta_desc_max'] );
			$out['meta_desc_max'] = $max > 0 ? $max : 150;
		}

		// Front-end switch on/off toggles. Absent on a submitted Switch tab
		// means unchecked, using the same hidden-marker trick as the General tab.
		$switch_toggles = array( 'switch_enabled', 'switch_show_flag', 'switch_show_name' );
		foreach ( $switch_toggles as $toggle ) {
			if ( isset( $input[ $toggle ] ) ) {
				$out[ $toggle ] = $input[ $toggle ] ? 1 : 0;
			} elseif ( isset( $input['_switch_submitted'] ) ) {
				$out[ $toggle ] = 0;
			}
		}

		if ( isset( $input['switch_position'] ) ) {
			$allowed              = array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' );
			$position             = sanitize_text_field( $input['switch_position'] );
			$out['switch_position'] = in_array( $position, $allowed, true ) ? $position : 'bottom-right';
		}

		$text_keys = array(
			'switch_label_en_on_en',
			'switch_label_ms_on_en',
			'switch_label_en_on_ms',
			'switch_label_ms_on_ms',
			'hreflang_source',
			'hreflang_target',
		);
		foreach ( $text_keys as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = sanitize_text_field( $input[ $key ] );
			}
		}

		// hreflang codes must not be empty, or the alternate links break.
		if ( '' === trim( (string) $out['hreflang_source'] ) ) {
			$out['hreflang_source'] = 'en';
		}
		if ( '' === trim( (string) $out['hreflang_target'] ) ) {
			$out['hreflang_target'] = 'ms-MY';
		}

		return $out;
	}
}
