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
	 * Review flag set on English posts created by the bulk Malay -> English
	 * flow. 1 = needs review; cleared when the post is reviewed/published.
	 */
	const META_NEEDS_REVIEW = '_mettranslate_needs_review';

	/**
	 * Return the default settings structure.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enabled'                => 1,
			'target_lang'            => 'Bahasa Melayu Malaysia',

			// Hide the secondary (translation) post of each pair from front-end
			// listings (home/blog, archives, search, feeds) so a pair shows once.
			'hide_translations_in_loops' => 1,

			// Active translation engine: gemini | claude | groq | mock.
			'engine'                 => 'gemini',

			// Gemini (kept as api_key/model for backward compatibility).
			'model'                  => 'gemini-2.0-flash-lite',
			'api_key'                => '',

			// Anthropic Claude (separate API account from Claude Pro).
			'claude_api_key'         => '',
			'claude_model'           => 'claude-haiku-4-5-20251001',

			// Groq (free tier, OpenAI-compatible).
			'groq_api_key'           => '',
			'groq_model'             => 'llama-3.3-70b-versatile',
			'writing_rules'          => "No em dash.\nNot verbose.\nSimple corporate English tone, carried into Malay.\nNo bombastic words.\nUse fewer adjectives.",

			// Reverse-direction rules, used by the bulk Malay -> English flow.
			'writing_rules_ms_en'    => "No em dash.\nNot verbose.\nSimple corporate English tone.\nNo bombastic words.\nUse fewer adjectives.",

			// Tag term ID that marks a post as Malay, for bulk detection.
			// 0 = not set. Stored as an ID so renaming the tag never breaks it.
			'malay_tag_id'           => 0,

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
	 * Allowed engine keys.
	 *
	 * @return string[]
	 */
	public static function engines() {
		return array( 'gemini', 'claude', 'groq', 'mock' );
	}

	/**
	 * The active engine, validated against the allowed list.
	 *
	 * @return string
	 */
	public static function get_engine() {
		$engine = self::get( 'engine', 'gemini' );
		return in_array( $engine, self::engines(), true ) ? $engine : 'gemini';
	}

	/**
	 * Engines whose API key may be provided via a wp-config.php constant, mapped
	 * to the constant name and the underlying settings key. Mirrors the existing
	 * METTRANSLATE_GITHUB_TOKEN pattern used by the updater.
	 *
	 * @return array<string,array{constant:string,option:string}>
	 */
	public static function key_constants() {
		return array(
			'gemini' => array(
				'constant' => 'METTRANSLATE_GEMINI_API_KEY',
				'option'   => 'api_key',
			),
			'claude' => array(
				'constant' => 'METTRANSLATE_CLAUDE_API_KEY',
				'option'   => 'claude_api_key',
			),
			'groq'   => array(
				'constant' => 'METTRANSLATE_GROQ_API_KEY',
				'option'   => 'groq_api_key',
			),
		);
	}

	/**
	 * Whether an engine's key is locked by a wp-config.php constant. When true,
	 * the key is read-only in the UI and is never written to the DB or exports.
	 *
	 * @param string $engine Engine key.
	 * @return bool
	 */
	public static function key_is_locked( $engine ) {
		$map = self::key_constants();
		return isset( $map[ $engine ] )
			&& defined( $map[ $engine ]['constant'] )
			&& '' !== trim( (string) constant( $map[ $engine ]['constant'] ) );
	}

	/**
	 * API key for an engine (Gemini reuses the legacy api_key setting).
	 * A wp-config.php constant, when defined and non-empty, takes precedence
	 * over the stored option so keys can be kept out of the database.
	 *
	 * @param string|null $engine Engine key, or the active one.
	 * @return string
	 */
	public static function engine_api_key( $engine = null ) {
		$engine = $engine ? $engine : self::get_engine();

		if ( self::key_is_locked( $engine ) ) {
			$map = self::key_constants();
			return trim( (string) constant( $map[ $engine ]['constant'] ) );
		}

		switch ( $engine ) {
			case 'claude':
				return (string) self::get( 'claude_api_key' );
			case 'groq':
				return (string) self::get( 'groq_api_key' );
			case 'mock':
				return 'mock';
			case 'gemini':
			default:
				return (string) self::get( 'api_key' );
		}
	}

	/**
	 * Model id for an engine (Gemini reuses the legacy model setting).
	 *
	 * @param string|null $engine Engine key, or the active one.
	 * @return string
	 */
	public static function engine_model( $engine = null ) {
		$engine = $engine ? $engine : self::get_engine();
		switch ( $engine ) {
			case 'claude':
				return (string) self::get( 'claude_model' );
			case 'groq':
				return (string) self::get( 'groq_model' );
			case 'mock':
				return 'mock';
			case 'gemini':
			default:
				return (string) self::get( 'model' );
		}
	}

	/**
	 * Whether the engine is usable: mock always is; others need a key.
	 *
	 * @param string|null $engine Engine key, or the active one.
	 * @return bool
	 */
	public static function engine_has_key( $engine = null ) {
		$engine = $engine ? $engine : self::get_engine();
		if ( 'mock' === $engine ) {
			return true;
		}
		return '' !== trim( self::engine_api_key( $engine ) );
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
				'label' => __( 'Translation Engine', 'mettranslate' ),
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

		if ( isset( $input['hide_translations_in_loops'] ) ) {
			$out['hide_translations_in_loops'] = $input['hide_translations_in_loops'] ? 1 : 0;
		} elseif ( isset( $input['_general_submitted'] ) ) {
			// Same hidden-marker trick: absent on a submitted General tab = off.
			$out['hide_translations_in_loops'] = 0;
		}

		if ( isset( $input['target_lang'] ) ) {
			$out['target_lang'] = sanitize_text_field( $input['target_lang'] );
		}

		if ( isset( $input['engine'] ) ) {
			$engine        = sanitize_key( $input['engine'] );
			$out['engine'] = in_array( $engine, self::engines(), true ) ? $engine : 'gemini';
		}

		// A non-empty custom model ID overrides the Gemini dropdown, so a renamed
		// model can be entered without a code change. Clearing it falls back to
		// the dropdown selection.
		if ( isset( $input['model_custom'] ) && '' !== trim( (string) $input['model_custom'] ) ) {
			$out['model'] = sanitize_text_field( $input['model_custom'] );
		} elseif ( isset( $input['model'] ) ) {
			$out['model'] = sanitize_text_field( $input['model'] );
		}

		// Per-engine keys are opaque: trim only. Models are plain identifiers.
		// A key locked by a wp-config.php constant is never written to the DB.
		if ( isset( $input['claude_api_key'] ) && ! self::key_is_locked( 'claude' ) ) {
			$out['claude_api_key'] = trim( wp_unslash( $input['claude_api_key'] ) );
		}
		if ( isset( $input['claude_model'] ) ) {
			$out['claude_model'] = sanitize_text_field( $input['claude_model'] );
		}
		if ( isset( $input['groq_api_key'] ) && ! self::key_is_locked( 'groq' ) ) {
			$out['groq_api_key'] = trim( wp_unslash( $input['groq_api_key'] ) );
		}
		if ( isset( $input['groq_model'] ) ) {
			$out['groq_model'] = sanitize_text_field( $input['groq_model'] );
		}

		if ( isset( $input['api_key'] ) && ! self::key_is_locked( 'gemini' ) ) {
			// Trim only; keys are opaque. Do not run through text filters that
			// might alter characters.
			$out['api_key'] = trim( wp_unslash( $input['api_key'] ) );
		}

		if ( isset( $input['writing_rules'] ) ) {
			$out['writing_rules'] = sanitize_textarea_field( $input['writing_rules'] );
		}

		if ( isset( $input['writing_rules_ms_en'] ) ) {
			$out['writing_rules_ms_en'] = sanitize_textarea_field( $input['writing_rules_ms_en'] );
		}

		if ( isset( $input['malay_tag_id'] ) ) {
			$tag_id = absint( $input['malay_tag_id'] );
			// Keep only a real, existing post tag; anything else resets to unset.
			$out['malay_tag_id'] = ( $tag_id && term_exists( $tag_id, 'post_tag' ) ) ? $tag_id : 0;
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
