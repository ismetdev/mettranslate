<?php
/**
 * Front-end output.
 *
 * Two jobs on single post views:
 *   1. Print reciprocal hreflang tags in the head, so search engines treat the
 *      English post and its Malay translation as language versions.
 *   2. Print a floating language switch in a screen corner, in the style of the
 *      TranslatePress switcher.
 *
 * Both run off the link meta written by the editor meta box, and only when the
 * paired post is published. A [mettranslate_switcher] shortcode renders the
 * same switch inline if needed.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Frontend
 */
class MetTranslate_Frontend {

	/**
	 * Bundled flag files, relative to the plugin URL.
	 */
	const FLAG_EN = 'assets/flags/gb.svg';
	const FLAG_MS = 'assets/flags/my.svg';

	/**
	 * Memoised pair data for the current request.
	 *
	 * @var array|null
	 */
	private $pair = null;

	/**
	 * Whether the pair has been resolved yet this request.
	 *
	 * @var bool
	 */
	private $pair_done = false;

	/**
	 * Wire hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_head', array( $this, 'output_hreflang' ), 1 );
		add_action( 'wp_footer', array( $this, 'output_switch' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_shortcode( 'mettranslate_switcher', array( $this, 'shortcode' ) );
		add_action( 'pre_get_posts', array( $this, 'hide_duplicate_translations' ) );
	}

	/**
	 * Hide the secondary (translation) post of each pair from front-end
	 * listings, so a translated pair shows once instead of twice.
	 *
	 * Only the main query on multi-post listing views is touched: the home/blog
	 * page, archives, search, and feeds. Single post views, the admin, and
	 * secondary queries are left alone, so a hidden post stays fully reachable
	 * by its own URL, the language switch, and hreflang.
	 *
	 * The filter keys on META_IS_TRANSLATION, which is written only on the
	 * secondary post in both translation directions, so NOT EXISTS keeps every
	 * canonical post and drops only its duplicate.
	 *
	 * @param WP_Query $query The query about to run.
	 * @return void
	 */
	public function hide_duplicate_translations( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_singular() ) {
			return;
		}

		$is_listing = $query->is_home()
			|| $query->is_front_page()
			|| $query->is_archive()
			|| $query->is_search()
			|| $query->is_feed();
		if ( ! $is_listing ) {
			return;
		}

		if ( 1 !== (int) MetTranslate_Settings::get( 'enabled' ) ) {
			return;
		}
		if ( 1 !== (int) MetTranslate_Settings::get( 'hide_translations_in_loops' ) ) {
			return;
		}

		$hide_clause = array(
			'key'     => MetTranslate_Settings::META_IS_TRANSLATION,
			'compare' => 'NOT EXISTS',
		);

		// Merge with any meta_query already on the query; never overwrite it.
		$existing = $query->get( 'meta_query' );
		if ( empty( $existing ) ) {
			$meta_query = array( $hide_clause );
		} else {
			$meta_query = array(
				'relation' => 'AND',
				$existing,
				$hide_clause,
			);
		}

		$query->set( 'meta_query', $meta_query );
	}

	/**
	 * Resolve the source/translation pair for the current post, or null.
	 *
	 * Returns null unless: this is a single post view, the plugin is enabled,
	 * both posts exist, and both are published.
	 *
	 * @return array|null
	 */
	private function get_pair() {
		if ( $this->pair_done ) {
			return $this->pair;
		}
		$this->pair_done = true;
		$this->pair      = null;

		if ( ! is_singular( 'post' ) ) {
			return null;
		}
		if ( 1 !== (int) MetTranslate_Settings::get( 'enabled' ) ) {
			return null;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return null;
		}

		$is_translation = 1 === (int) get_post_meta( $post->ID, MetTranslate_Settings::META_IS_TRANSLATION, true );

		if ( $is_translation ) {
			$source_id      = (int) get_post_meta( $post->ID, MetTranslate_Settings::META_SOURCE_ID, true );
			$translation_id = $post->ID;
		} else {
			$translation_id = (int) get_post_meta( $post->ID, MetTranslate_Settings::META_TRANSLATION_ID, true );
			$source_id      = $post->ID;
		}

		if ( ! $source_id || ! $translation_id ) {
			return null;
		}

		$source      = get_post( $source_id );
		$translation = get_post( $translation_id );
		if ( ! $source || ! $translation ) {
			return null;
		}

		// Both sides must be published before we cross-link them.
		if ( 'publish' !== get_post_status( $source ) || 'publish' !== get_post_status( $translation ) ) {
			return null;
		}

		$this->pair = array(
			'active'      => $is_translation ? 'target' : 'source',
			'source_url'  => get_permalink( $source ),
			'target_url'  => get_permalink( $translation ),
			'source_code' => (string) MetTranslate_Settings::get( 'hreflang_source' ),
			'target_code' => (string) MetTranslate_Settings::get( 'hreflang_target' ),
		);

		return $this->pair;
	}

	/**
	 * Print reciprocal hreflang link tags. Independent of the visible switch.
	 *
	 * @return void
	 */
	public function output_hreflang() {
		$pair = $this->get_pair();
		if ( ! $pair ) {
			return;
		}

		$source_url  = esc_url( $pair['source_url'] );
		$target_url  = esc_url( $pair['target_url'] );
		$source_code = esc_attr( $pair['source_code'] );
		$target_code = esc_attr( $pair['target_code'] );

		echo "\n";
		printf( '<link rel="alternate" hreflang="%1$s" href="%2$s" />' . "\n", $source_code, $source_url );
		printf( '<link rel="alternate" hreflang="%1$s" href="%2$s" />' . "\n", $target_code, $target_url );
		printf( '<link rel="alternate" hreflang="x-default" href="%s" />' . "\n", $source_url );
	}

	/**
	 * Print the floating switch in the footer.
	 *
	 * @return void
	 */
	public function output_switch() {
		if ( 1 !== (int) MetTranslate_Settings::get( 'switch_enabled' ) ) {
			return;
		}
		echo $this->render_switch(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with escaped parts.
	}

	/**
	 * Shortcode handler. Renders the same switch inline.
	 *
	 * @return string
	 */
	public function shortcode() {
		return $this->render_switch();
	}

	/**
	 * Build the switch markup, or an empty string when there is no pair.
	 *
	 * @return string
	 */
	private function render_switch() {
		$pair = $this->get_pair();
		if ( ! $pair ) {
			return '';
		}

		$show_flag = 1 === (int) MetTranslate_Settings::get( 'switch_show_flag' );
		$show_name = 1 === (int) MetTranslate_Settings::get( 'switch_show_name' );
		// Never render an empty pill: if both are off, fall back to the name.
		if ( ! $show_flag && ! $show_name ) {
			$show_name = true;
		}

		$position     = $this->position_class( (string) MetTranslate_Settings::get( 'switch_position' ) );
		$flag_en      = METTRANSLATE_URL . self::FLAG_EN;
		$flag_ms      = METTRANSLATE_URL . self::FLAG_MS;
		$on_english   = ( 'source' === $pair['active'] );

		if ( $on_english ) {
			$active = array(
				'url'   => $pair['source_url'],
				'flag'  => $flag_en,
				'label' => (string) MetTranslate_Settings::get( 'switch_label_en_on_en' ),
				'code'  => $pair['source_code'],
			);
			$other = array(
				'url'   => $pair['target_url'],
				'flag'  => $flag_ms,
				'label' => (string) MetTranslate_Settings::get( 'switch_label_ms_on_en' ),
				'code'  => $pair['target_code'],
			);
		} else {
			$active = array(
				'url'   => $pair['target_url'],
				'flag'  => $flag_ms,
				'label' => (string) MetTranslate_Settings::get( 'switch_label_ms_on_ms' ),
				'code'  => $pair['target_code'],
			);
			$other = array(
				'url'   => $pair['source_url'],
				'flag'  => $flag_en,
				'label' => (string) MetTranslate_Settings::get( 'switch_label_en_on_ms' ),
				'code'  => $pair['source_code'],
			);
		}

		$items  = $this->render_item( $active, true, $show_flag, $show_name );
		$items .= $this->render_item( $other, false, $show_flag, $show_name );

		return sprintf(
			'<nav class="mtwp-switch %1$s" data-mtwp-switch aria-label="%2$s"><ul class="mtwp-switch-list">%3$s</ul></nav>',
			esc_attr( $position ),
			esc_attr__( 'Language', 'mettranslate' ),
			$items
		);
	}

	/**
	 * Render one switch item (a language link).
	 *
	 * @param array $data      Item data: url, flag, label, code.
	 * @param bool  $is_active Whether this is the current language.
	 * @param bool  $show_flag Show the flag image.
	 * @param bool  $show_name Show the language name.
	 * @return string
	 */
	private function render_item( $data, $is_active, $show_flag, $show_name ) {
		$inner = '';
		if ( $show_flag ) {
			$inner .= sprintf(
				'<img class="mtwp-switch-flag" src="%s" alt="" width="20" height="14" />',
				esc_url( $data['flag'] )
			);
		}
		if ( $show_name ) {
			$inner .= sprintf( '<span class="mtwp-switch-name">%s</span>', esc_html( $data['label'] ) );
		}

		return sprintf(
			'<li class="mtwp-switch-item%1$s"><a class="mtwp-switch-link" href="%2$s" hreflang="%3$s" lang="%3$s"%4$s>%5$s</a></li>',
			$is_active ? ' is-active' : '',
			esc_url( $data['url'] ),
			esc_attr( $data['code'] ),
			$is_active ? ' aria-current="true"' : '',
			$inner
		);
	}

	/**
	 * Map a stored position value to its CSS modifier class.
	 *
	 * @param string $position Stored position.
	 * @return string
	 */
	private function position_class( $position ) {
		$allowed = array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' );
		if ( ! in_array( $position, $allowed, true ) ) {
			$position = 'bottom-right';
		}
		return 'is-' . $position;
	}

	/**
	 * Enqueue the switch styles and script, only where the switch will show.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( 1 !== (int) MetTranslate_Settings::get( 'switch_enabled' ) ) {
			return;
		}
		if ( ! $this->get_pair() ) {
			return;
		}

		wp_enqueue_style(
			'mettranslate-frontend',
			METTRANSLATE_URL . 'assets/css/frontend.css',
			array(),
			METTRANSLATE_VERSION
		);
		wp_enqueue_script(
			'mettranslate-frontend',
			METTRANSLATE_URL . 'assets/js/frontend.js',
			array(),
			METTRANSLATE_VERSION,
			true
		);
	}
}
